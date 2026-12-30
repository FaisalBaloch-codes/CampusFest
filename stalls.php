<?php // Course Term Project version 16122026
require 'lib.php';
$u = user(); if (!$u) { header('Location: auth.php'); exit; }
$admin = $u['role'] === 'admin'; $msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) { http_response_code(403); exit('Session expired.'); }
    try {
        db()->beginTransaction();
        $stall = $admin ? q('SELECT stall_id FROM stall_bookings WHERE id=?', [(int)$_POST['id']])->fetchColumn() : (int)($_POST['stall'] ?? 0);
        q('SELECT id FROM funfair_stalls WHERE id=? FOR UPDATE', [$stall]);   // one holder per stall
        $held = q("SELECT 1 FROM stall_bookings WHERE stall_id=? AND status='Approved'", [$stall])->fetch();
        $s = ($_POST['status'] ?? '') === 'Approved' ? 'Approved' : 'Rejected';
        if ($held && (!$admin || $s === 'Approved')) $msg = 'That stall is already allocated.';
        elseif ($admin) {
            q('UPDATE stall_bookings SET status=? WHERE id=?', [$s, (int)$_POST['id']]);
            q("INSERT INTO notifications(user_id,message) SELECT user_id, ? FROM stall_bookings WHERE id=? AND user_id IS NOT NULL", ["Stall application $s.", (int)$_POST['id']]);
            $msg = "Application $s.";
        } else { q('INSERT INTO stall_bookings(applicant,stall_id,user_id) VALUES(?,?,?)', [$u['name'], $stall, $u['id']]); $msg = 'Application sent.'; }
        db()->commit();
    } catch (PDOException $x) { db()->rollBack(); $msg = 'You already applied for that stall, or it does not exist.'; }
}
$csrf = '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
top('Stall applications'); ?>
<h1>Stall applications</h1><p><?= e($msg) ?></p>
<?php if (!$admin): ?><form method="post" class="panel"><?= $csrf ?><label>Available stall<select name="stall" required><?php foreach (q("SELECT * FROM funfair_stalls s WHERE NOT EXISTS(SELECT 1 FROM stall_bookings b WHERE b.stall_id=s.id AND b.status='Approved')") as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e("{$s['name']}, {$s['type']}, {$s['location']}") ?></option><?php endforeach ?></select></label><button>Apply</button></form><?php endif;
foreach (q('SELECT b.id, b.applicant, b.status, s.name FROM stall_bookings b JOIN funfair_stalls s ON s.id=b.stall_id' . ($admin ? '' : ' WHERE b.user_id=?') . ' ORDER BY b.id DESC', $admin ? [] : [$u['id']]) as $b): ?>
<form method="post" class="card"><?= $csrf ?><input type="hidden" name="id" value="<?= (int)$b['id'] ?>"><?= e("{$b['name']}: {$b['applicant']}, {$b['status']}") ?>
<?php if ($admin && $b['status'] === 'Pending'): ?> <button name="status" value="Approved">Approve</button> <button name="status" value="Rejected">Reject</button><?php endif ?></form><?php endforeach;
bottom();

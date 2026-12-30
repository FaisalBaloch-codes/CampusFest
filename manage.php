<?php // Course Term Project version 16122026
require 'lib.php';
if ((user()['role'] ?? '') !== 'admin') { http_response_code(403); exit('Unauthorized.'); }
$modules = ['Sports' => ['sports','teams','team_members','matches','match_results'], 'Funfair' => ['funfair_stalls','stall_bookings','ticket_types','ticket_bookings'],
 'Annual dinner' => ['dinner_bookings','dinner_guests','dinner_seats'], 'Convocation' => ['convocation_applications','convocation_guests','convocation_seats','certificate_records'],
 'Tech fest' => ['tech_competitions','project_submissions','judges','judging_scores'], 'Seating' => ['seat_allocations'], 'Cultural' => ['cultural_performances','cultural_participants','performance_slots','performance_scores'],
 'General' => ['venues','schedules','announcements','notifications','attendance']];
$t = $_GET['t'] ?? 'sports';
if (!in_array($t, array_merge(...array_values($modules)), true)) $t = 'sports';   // whitelist: safe to place in SQL
$cols = array_filter(q("SHOW COLUMNS FROM $t")->fetchAll(), fn($c) => !in_array($c['Field'], ['id', 'created_at']));
$fk = q('SELECT COLUMN_NAME, REFERENCED_TABLE_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND REFERENCED_TABLE_NAME IS NOT NULL', [$t])->fetchAll(PDO::FETCH_KEY_PAIR);
$id = (int)($_GET['edit'] ?? 0); $err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) exit('Session expired.');
    try {
        if (isset($_POST['delete'])) q("DELETE FROM $t WHERE id=?", [(int)$_POST['delete']]);
        else {
            $names = array_column($cols, 'Field');
            $vals = array_map(fn($n) => trim($_POST[$n] ?? '') === '' ? null : trim($_POST[$n]), $names);
            if ($t === 'performance_slots' && q('SELECT 1 FROM performance_slots WHERE stage=? AND id<>? AND starts_at < DATE_ADD(?, INTERVAL ? MINUTE) AND DATE_ADD(starts_at, INTERVAL duration_minutes MINUTE) > ?',
                [$_POST['stage'], $id, $_POST['starts_at'], (int)$_POST['duration_minutes'], $_POST['starts_at']])->fetch()) throw new PDOException('Stage overlap');
            if ($t === 'seat_allocations' && !q('SELECT 1 FROM events e JOIN registrations r ON r.event_id=e.id WHERE e.id=? AND r.id=? AND ? BETWEEN 1 AND e.capacity', [$_POST['event_id'], $_POST['registration_id'], (int)$_POST['seat_no']])->fetch()) throw new PDOException('Seat outside capacity or wrong event');
            if ($id) q("UPDATE $t SET " . implode(',', array_map(fn($n) => "`$n`=?", $names)) . ' WHERE id=?', [...$vals, $id]);
            else q("INSERT INTO $t(`" . implode('`,`', $names) . '`) VALUES(' . implode(',', array_fill(0, count($names), '?')) . ')', $vals);
        }
        if ($t === 'announcements' && !isset($_POST['delete']) && !empty($_POST['published'])) q("INSERT INTO notifications(user_id,message) SELECT id, CONCAT('Announcement: ', ?) FROM users u WHERE role='student' AND (? IS NULL OR EXISTS(SELECT 1 FROM registrations r WHERE r.user_id=u.id AND r.event_id=?))", [$_POST['title'], $_POST['event_id'] ?: null, $_POST['event_id'] ?: null]);
        header("Location: manage.php?t=$t"); exit;
    } catch (PDOException $x) { error_log($x->getMessage()); $err = 'Not saved. Check required fields, duplicates and linked records.'; }
}
$edit = q("SELECT * FROM $t WHERE id=?", [$id])->fetch() ?: [];
$csrf = '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
top('Manage modules'); ?>
<div class="side"><aside><?php foreach ($modules as $m => $list): ?><details <?= in_array($t, $list) ? 'open' : '' ?>><summary><?= $m ?></summary><?php foreach ($list as $x): ?><a href="?t=<?= $x ?>"><?= ucfirst(str_replace('_', ' ', $x)) ?></a><?php endforeach ?></details><?php endforeach ?></aside>
<section><h1><?= ucfirst(str_replace('_', ' ', $t)) ?></h1><p class="error"><?= e($err) ?></p><div class="scroll"><table><?php foreach (q("SELECT * FROM $t ORDER BY id DESC LIMIT 100") as $r): ?>
<tr><?php foreach ($r as $val): ?><td><?= e($val) ?></td><?php endforeach ?><td><a href="?t=<?= $t ?>&edit=<?= (int)$r['id'] ?>">Edit</a>
<form method="post" action="?t=<?= $t ?>" onsubmit="return confirm('Delete this record?')"><?= $csrf ?><button name="delete" value="<?= (int)$r['id'] ?>">Delete</button></form></td></tr><?php endforeach ?></table></div>
<form method="post" class="panel"><h2><?= $edit ? 'Edit record' : 'Add record' ?></h2><?= $csrf ?>
<?php foreach ($cols as $c): $n = $c['Field']; $val = $edit[$n] ?? $c['Default']; $type = $c['Type']; $req = $c['Null'] === 'NO' ? 'required' : ''; ?><label><?= ucfirst(str_replace('_', ' ', $n)) ?>
<?php if (isset($fk[$n]) || str_starts_with($type, 'enum')):
    if (isset($fk[$n])) { $opts = []; foreach (q("SELECT * FROM `{$fk[$n]}`") as $o) $opts[$o['id']] = $o['id'] . ' ' . ($o['name'] ?? $o['title'] ?? ''); }
    else { preg_match_all("/'([^']*)'/", $type, $found); $opts = array_combine($found[1], $found[1]); } ?>
<select name="<?= $n ?>" <?= $req ?>><?php if (!$req) echo '<option value="">None</option>'; foreach ($opts as $k => $label): ?><option value="<?= e($k) ?>" <?= (string)$k === (string)$val ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach ?></select>
<?php else: ?><input name="<?= $n ?>" <?= $req ?> type="<?= str_contains($type, 'int') || str_starts_with($type, 'decimal') ? 'number' : ($type === 'datetime' ? 'datetime-local' : 'text') ?>" step="any" value="<?= e($val) ?>"><?php endif ?></label><?php endforeach ?>
<button>Save record</button></form></section></div>
<?php bottom();

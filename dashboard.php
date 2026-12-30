<?php // Course Term Project version 16122026
require 'lib.php';
$u = user(); if (!$u) { header('Location: auth.php'); exit; }
$admin = $u['role'] === 'admin';
$rows = q('SELECT r.*, e.title, u.name, u.reg_no FROM registrations r JOIN events e ON e.id=r.event_id JOIN users u ON u.id=r.user_id'
    . ($admin ? '' : ' WHERE r.user_id=?') . ' ORDER BY r.id DESC', $admin ? [] : [$u['id']])->fetchAll();
$view = $_GET['view'] ?? '';
if (!$admin && in_array($view, ['upcoming', 'history'], true)) {
    $ids = q('SELECT id FROM events WHERE event_date ' . ($view === 'upcoming' ? '>=' : '<') . ' CURDATE()')->fetchAll(PDO::FETCH_COLUMN);
    $rows = array_values(array_filter($rows, fn($r) => in_array($r['event_id'], $ids)));
}
$cat = q('SELECT e.id, c.name FROM events e JOIN categories c ON c.id=e.category_id')->fetchAll(PDO::FETCH_KEY_PAIR);
$seatList = q('SELECT registration_id, GROUP_CONCAT(seat_no ORDER BY seat_no) FROM seat_allocations GROUP BY registration_id')->fetchAll(PDO::FETCH_KEY_PAIR);
top('Dashboard'); ?>
<div class="stage"><section class="glass"><h1>Welcome, <?= e($u['name']) ?></h1><h2>Upcoming events</h2><div class="strip">
<?php foreach (array_slice(events('e.event_date>=CURDATE()'), 0, 8) as $v): ?><a class="card" href="event.php?id=<?= (int)$v['id'] ?>"><img src="<?= $v['poster'] ? 'uploads/' . e($v['poster']) : 'assets/images/cat' . min(6, (int)$v['category_id']) . '.jpg' ?>" alt=""><b><?= e($v['title']) ?></b><small><?= e(date('j M Y', strtotime($v['event_date']))) ?></small></a><?php endforeach ?></div></section>
<section class="glass notes"><h2>Notifications</h2><?php $notes = q('SELECT message, created_at FROM notifications WHERE user_id=? ORDER BY id DESC LIMIT 5', [$u['id']])->fetchAll();
foreach ($notes as $n): ?><p><?= e($n['message']) ?><small><?= e($n['created_at']) ?></small></p><?php endforeach; if (!$notes) echo '<p>Nothing new yet.</p>' ?><a href="account.php">See all</a></section></div>
<div class="stats"><?php $count = array_count_values(array_column($rows, 'status'));
$stats = ['Registrations' => count($rows), 'Pending' => $count['Pending'] ?? 0, 'Approved' => $count['Approved'] ?? 0, 'Rejected' => $count['Rejected'] ?? 0];
if ($admin) $stats += ['Students' => q("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn(), 'Events' => q('SELECT COUNT(*) FROM events')->fetchColumn()];
foreach ($stats as $k => $n): ?><div class="card"><strong><?= (int)$n ?></strong><?= $k ?></div><?php endforeach ?></div>
<?php if ($admin): $chart = q('SELECT c.name, COUNT(e.id) FROM categories c LEFT JOIN events e ON e.category_id=c.id GROUP BY c.id, c.name')->fetchAll(PDO::FETCH_KEY_PAIR); ?><h2>Events by category</h2><canvas id="chart" width="900" height="260" data-values="<?= e(json_encode($chart)) ?>"></canvas><?php endif ?>
<h2>Registrations</h2><p><input data-f placeholder="Search registrations" aria-label="Search"><select data-f aria-label="Category"><option value="">All categories</option><?php foreach (array_unique($cat) as $c): ?><option><?= e($c) ?></option><?php endforeach ?></select>
<select data-f aria-label="Status"><option value="">All statuses</option><?php foreach (['Pending','Approved','Rejected','Cancelled','Completed'] as $st): ?><option><?= $st ?></option><?php endforeach ?></select></p>
<div class="scroll"><table><tr><th>Event</th><th>Student</th><th>Details</th><th>Status</th><th></th></tr>
<?php foreach ($rows as $r): ?><tr data-row data-c="<?= e($cat[$r['event_id']]) ?>" data-s="<?= e($r['status']) ?>"><td><?= e($r['title']) ?><br><small><?= e($cat[$r['event_id']]) ?></small></td><td><?= e($r['name']) ?> <?= e($r['reg_no']) ?></td>
<td><?php foreach (json_decode($r['details'], true) as $k => $v) echo e("$k: $v"), '<br>' ?><?= isset($seatList[$r['id']]) ? '<b>Seats ' . e($seatList[$r['id']]) . '</b>' : '' ?></td><td><?= e($r['status']) ?></td><td>
<?php if ($admin && $r['status'] === 'Pending'): foreach (['Approved' => 'Approve', 'Rejected' => 'Reject'] as $s => $label): ?>
<button data-action="status" data-id="<?= (int)$r['id'] ?>" data-status="<?= $s ?>"><?= $label ?></button><?php endforeach;
elseif (!$admin && in_array($r['status'], ['Pending', 'Approved'])): ?><button data-action="cancel" data-id="<?= (int)$r['id'] ?>">Cancel</button><?php endif ?></td></tr><?php endforeach ?></table></div>
<?php if ($admin):
$edit = q('SELECT * FROM events WHERE id=?', [(int)($_GET['edit'] ?? 0)])->fetch() ?: []; ?>
<h2>Manage events</h2><div class="scroll"><table><?php foreach (q('SELECT id,title,event_date,status FROM events ORDER BY event_date') as $v): ?>
<tr><td><?= e($v['title']) ?></td><td><?= e($v['event_date']) ?></td><td><?= e($v['status']) ?></td><td><a href="?edit=<?= (int)$v['id'] ?>#form">Edit</a>
<button data-action="delete" data-id="<?= (int)$v['id'] ?>">Delete</button></td></tr><?php endforeach ?></table></div>
<form id="form" class="ajax panel"><h2><?= $edit ? 'Edit event' : 'Create event' ?></h2><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
<label>Category<select name="category_id"><?php foreach (q('SELECT id,name FROM categories') as $c): ?><option value="<?= (int)$c['id'] ?>" <?= $c['id'] == ($edit['category_id'] ?? 0) ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach ?></select></label>
<?php foreach (['title'=>'text','venue'=>'text','event_date'=>'date','deadline'=>'date','capacity'=>'number','start_time'=>'time','organizer'=>'text','instructions'=>'text'] as $n => $t): ?><label><?= ucfirst(str_replace('_', ' ', $n)) ?><input name="<?= $n ?>" type="<?= $t ?>" value="<?= e($edit[$n] ?? '') ?>" required></label><?php endforeach ?>
<label>Description<textarea name="description" required><?= e($edit['description'] ?? '') ?></textarea></label>
<label>Status<select name="status"><?php foreach (['Draft','Published','Registration Open','Registration Closed','Completed','Cancelled'] as $s): ?><option <?= $s === ($edit['status'] ?? '') ? 'selected' : '' ?>><?= $s ?></option><?php endforeach ?></select></label>
<label>Poster<input type="file" name="poster" accept="image/jpeg,image/png,image/webp"></label><button>Save event</button></form>
<?php endif; bottom();

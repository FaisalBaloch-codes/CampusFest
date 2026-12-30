<?php // Course Term Project version 16122026
require 'lib.php';
$v = events('e.id=?', [(int)($_GET['id'] ?? 0)])[0] ?? null;
if (!$v) { http_response_code(404); exit('Event not found.'); }
top($v['title']); ?>
<div class="grid"><?php card($v) ?><section class="panel"><h1><?= e($v['title']) ?></h1><p><?= e($v['description']) ?></p>
<p>Starts <?= e($v['event_date']) ?> at <?= e(substr($v['start_time'], 0, 5)) ?>. Organizer: <?= e($v['organizer']) ?>.</p><p>Starts in <b data-until="<?= e($v['event_date'] . 'T' . $v['start_time']) ?>"></b></p>
<p><?= e($v['instructions']) ?></p><p><?= (int)$v['seats_left'] ?> of <?= (int)$v['capacity'] ?> seats left.</p>
<?php if ($v['status'] === 'Registration Open' && $v['deadline'] >= date('Y-m-d') && $v['seats_left'] > 0): ?>
<?php if ((user()['role'] ?? '') === 'student'): ?><details><summary>Register</summary><form class="ajax" enctype="multipart/form-data"><input type="hidden" name="action" value="register"><input type="hidden" name="event_id" value="<?= (int)$v['id'] ?>">
<?php foreach (json_decode($v['fields'], true) as [$key, $label, $type]): ?><label><?= e($label) ?><?php $list = ['sport' => 'SELECT name FROM sports', 'activity' => 'SELECT name FROM ticket_types WHERE event_id=' . (int)$v['id'], 'competition' => 'SELECT title FROM tech_competitions WHERE event_id=' . (int)$v['id']][$key] ?? null;
if ($list): ?><select name="d[<?= e($key) ?>]" required><?php foreach (q($list)->fetchAll(PDO::FETCH_COLUMN) as $o): ?><option><?= e($o) ?></option><?php endforeach ?></select>
<?php else: ?><input name="d[<?= e($key) ?>]" type="<?= e($type) ?>" required <?= $type === 'number' ? 'min="0" max="5"' : 'maxlength="200"' ?>><?php endif ?></label><?php endforeach ?>
<?php if ($v['category_id'] == 4): ?><label>Degree document (PDF or image)<input type="file" name="document" accept=".pdf,image/*" required></label><?php elseif ($v['category_id'] == 5): ?><label>Project image (optional)<input type="file" name="image" accept="image/*"></label><label>Project document (PDF, optional)<input type="file" name="document" accept=".pdf"></label><?php elseif ($v['category_id'] == 6): ?><label>Performance image (optional)<input type="file" name="image" accept="image/*"></label><?php endif ?>
<button>Send registration</button></form></details>
<?php elseif (!user()): ?><a class="btn" href="auth.php">Log in to register</a><?php endif; endif ?>
</section></div><h2>Announcements</h2><?php table(q('SELECT title, body FROM announcements WHERE published=1 AND event_id=?', [$v['id']])->fetchAll());
bottom();

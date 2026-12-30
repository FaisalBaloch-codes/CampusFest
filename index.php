<?php // Course Term Project version 16122026
require 'lib.php';
// Required log: one line per main page load
$clean = fn($s) => str_replace(["\r", "\n", "\t"], ' ', $s);
$line = date('Y-m-d H:i:s') . "\t" . $clean(user()['name'] ?? 'Guest') . "\t" . $clean($_SERVER['HTTP_USER_AGENT'] ?? 'unknown') . "\n";
if (file_put_contents(__DIR__ . '/logs/access.log', $line, FILE_APPEND | LOCK_EX) === false) error_log('CampusFest: cannot write access.log');

$cats = q('SELECT c.*, (SELECT COUNT(*) FROM events e WHERE e.category_id=c.id AND e.status<>\'Draft\' AND e.event_date>=CURDATE()) n FROM categories c ORDER BY id')->fetchAll();
top('Home'); ?>
<header class="hero"><div><h1>Experience Every Moment. Celebrate Every Event.</h1>
<p>Your university's ultimate destination for sports, celebrations, innovation, culture, and unforgettable experiences.</p>
<a class="btn" href="#events">Explore events</a> <a class="btn alt" href="auth.php?do=register">Join CampusFest</a></div>
<div class="slides"><?php foreach (array_slice($cats, 0, 6) as $k => $c): ?><figure class="<?= $k ? '' : 'on' ?>"><img src="assets/images/cat<?= (int)$c['id'] ?>.jpg" alt="<?= e($c['name']) ?>"><figcaption><?= e($c['name']) ?></figcaption></figure><?php endforeach ?></div></header>
<h2 id="categories">Categories</h2><div class="grid"><?php foreach ($cats as $c): ?><a class="card" href="category.php?id=<?= (int)$c['id'] ?>"><img src="assets/images/cat<?= min(6, (int)$c['id']) ?>.jpg" alt=""><h3><?= e($c['name']) ?></h3><p><?= (int)$c['n'] ?> upcoming</p></a><?php endforeach ?></div>
<h2 id="events">Upcoming events</h2><p><input id="search" placeholder="Search events" aria-label="Search events">
<select id="filter" aria-label="Category"><option value="">All categories</option><?php foreach ($cats as $c): ?><option><?= e($c['name']) ?></option><?php endforeach ?></select></p>
<div class="grid"><?php foreach (events('e.event_date>=CURDATE()') as $v) card($v) ?></div>
<h2>CampusFest in numbers</h2><div class="stats"><?php foreach (['Events' => "SELECT COUNT(*) FROM events WHERE status<>'Draft'", 'Students' => "SELECT COUNT(*) FROM users WHERE role='student'", 'Registrations' => 'SELECT COUNT(*) FROM registrations'] as $k => $sql): ?><div class="card"><strong data-count><?= (int)q($sql)->fetchColumn() ?></strong><?= $k ?></div><?php endforeach ?></div>
<h2 id="about">How it works</h2><ol><li>Create a student account.</li><li>Pick an event and send your registration.</li><li>Track approval on your dashboard.</li></ol>
<p>One account covers all six kinds of university event, with your registrations in one place.</p>
<h2>Announcements</h2><?php table(q('SELECT title, body FROM announcements WHERE published=1 ORDER BY id DESC LIMIT 5')->fetchAll()) ?>
<h2>Watch CampusFest</h2><video controls preload="metadata" src="assets/promo.mp4">Your browser cannot play this video.</video>
<?php bottom();

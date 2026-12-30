<?php // Course Term Project version 16122026
require __DIR__ . '/config.php';
ini_set('display_errors', '0');
header('X-Frame-Options: DENY'); header('X-Content-Type-Options: nosniff');
session_start(['cookie_secure' => !empty($_SERVER['HTTPS']), 'cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'use_strict_mode' => true]);
if (isset($_SESSION['seen']) && time() - $_SESSION['seen'] > 1800) { session_unset(); session_regenerate_id(true); }
$_SESSION['seen'] = time();
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
function db(): PDO {
    static $p;
    return $p ??= new PDO(DB_DSN, DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]);
}
function q(string $sql, array $args = []): PDOStatement { $s = db()->prepare($sql); $s->execute($args); return $s; }
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
// Read the user from the database each time, so a deleted account loses access at once
function user(): ?array {
    if (empty($_SESSION['uid'])) return null;
    return q('SELECT id,name,email,role FROM users WHERE id=? AND active=1', [$_SESSION['uid']])->fetch() ?: null;
}
function card(array $v): void { ?>
<article class="card" data-cat="<?= e($v['category']) ?>"><img src="<?= $v['poster'] ? 'uploads/' . e($v['poster']) : 'assets/images/cat' . min(6, (int)$v['category_id']) . '.jpg' ?>" alt="" loading="lazy">
<h3><?= e($v['title']) ?></h3><p><?= e($v['category']) ?>, <?= e($v['event_date']) ?>, <?= e($v['venue']) ?></p><p><b class="badge"><?= e($v['status']) ?></b> Register by <?= e($v['deadline']) ?></p>
<a class="btn" href="event.php?id=<?= (int)$v['id'] ?>">View details</a></article><?php }
function events(string $where = '1', array $args = []): array {
    return q("SELECT e.*, c.name category, c.fields, e.capacity - COALESCE((SELECT SUM(seats) FROM registrations r WHERE r.event_id=e.id AND r.status IN ('Pending','Approved')),0) seats_left
        FROM events e JOIN categories c ON c.id=e.category_id WHERE e.status<>'Draft' AND $where ORDER BY e.event_date", $args)->fetchAll(); }
function table(array $rows, string $empty = 'Nothing published yet.'): void {
    if (!$rows) { echo '<p class="card">' . e($empty) . '</p>'; return; }
    echo '<div class="scroll"><table><tr>'; foreach (array_keys($rows[0]) as $k) echo '<th>' . e(ucfirst(str_replace('_', ' ', $k))) . '</th>';
    foreach ($rows as $r) { echo '<tr>'; foreach ($r as $v) echo '<td>' . e($v) . '</td>'; } echo '</table></div>'; }
function top(string $title): void { $u = user(); ?>
<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf" content="<?= e($_SESSION['csrf']) ?>"><title><?= e($title) ?> | CampusFest</title>
<link rel="stylesheet" href="assets/style.css"></head><body class="<?= $u ? 'app' : '' ?>">
<nav><a class="logo" href="index.php">CampusFest</a><button id="menu" aria-label="Menu">Menu</button><span id="links"><a href="index.php">Home</a><a href="index.php#events">Explore events</a><a href="index.php#categories">Categories</a><a href="gallery.php">Gallery</a><?php if ($u): ?><a href="stalls.php">Stalls</a><?php endif ?><a href="index.php#about">About</a><a href="index.php#contact">Contact</a>
<?php if ($u): ?><a href="dashboard.php">Dashboard</a><?php if ($u['role'] === 'admin'): ?><a href="manage.php">Manage modules</a><a href="reports.php">Reports</a><a href="students.php">Students</a><a href="categories.php">Categories admin</a><?php endif ?><?php if ($u['role'] === 'student'): ?><a href="dashboard.php?view=upcoming">Upcoming</a><a href="dashboard.php?view=history">History</a><?php endif ?><a href="account.php">My account</a><a href="auth.php?do=logout&t=<?= e($_SESSION['csrf']) ?>">Log out</a>
<?php else: ?><a href="auth.php">Log in</a><a href="auth.php?do=register">Register</a><?php endif ?></span></nav><main>
<?php }
function bottom(): void { if (!empty($GLOBALS['side'])) echo '</section></div>'; echo '</main><footer id="contact">CampusFest, university term project. Contact your student affairs office.</footer><div id="toast" role="status"></div><script src="assets/app.js"></script></body></html>'; }

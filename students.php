<?php // Course Term Project version 16122026
require 'lib.php';
if ((user()['role'] ?? '') !== 'admin') { http_response_code(403); exit('Unauthorized.'); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) { http_response_code(403); exit('Session expired.'); }
    q("UPDATE users SET name=?, department=?, active=? WHERE id=? AND role='student'",
      [trim((string)$_POST['name']), trim((string)$_POST['department']), empty($_POST['active']) ? 0 : 1, (int)$_POST['id']]);
    header('Location: students.php'); exit;
}
$find = '%' . (string)($_GET['q'] ?? '') . '%';
top('Students'); ?>
<h1>Students</h1><form><input name="q" placeholder="Name or registration number" value="<?= e(trim($find, '%')) ?>"><button>Search</button></form>
<?php foreach (q("SELECT * FROM users WHERE role='student' AND (name LIKE ? OR reg_no LIKE ?) ORDER BY name", [$find, $find]) as $s): ?>
<form method="post" class="panel"><p><?= e("{$s['reg_no']}, {$s['email']}") ?></p><input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
<label>Name<input name="name" value="<?= e($s['name']) ?>" required></label><label>Department<input name="department" value="<?= e($s['department']) ?>" required></label>
<label>Account<select name="active"><option value="1">Active</option><option value="0" <?= $s['active'] ? '' : 'selected' ?>>Deactivated</option></select></label><button>Save student</button></form>
<?php endforeach; bottom();

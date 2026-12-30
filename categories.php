<?php // Course Term Project version 16122026
require 'lib.php';
if ((user()['role'] ?? '') !== 'admin') { http_response_code(403); exit('Unauthorized.'); }
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) { http_response_code(403); exit('Session expired.'); }
    $name = trim((string)($_POST['name'] ?? '')); $id = (int)($_POST['id'] ?? 0);
    try {
        if (isset($_POST['delete'])) { if ($id <= 6) $msg = 'The six core categories cannot be deleted.'; else q('DELETE FROM categories WHERE id=?', [$id]); }
        elseif (strlen($name) < 3 || strlen($name) > 50) $msg = 'Use 3 to 50 characters.';
        elseif ($id) q('UPDATE categories SET name=? WHERE id=?', [$name, $id]);
        else q("INSERT INTO categories(name,fields) VALUES(?,'[]')", [$name]);
    } catch (PDOException $x) { $msg = 'That name is taken, or the category still has events.'; }
}
$csrf = '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
top('Categories'); ?>
<h1>Event categories</h1><p class="error"><?= e($msg) ?></p>
<?php foreach ([...q('SELECT id,name FROM categories ORDER BY id')->fetchAll(), ['id' => 0, 'name' => '']] as $c): ?>
<form method="post" class="panel"><?= $csrf ?><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><label><?= $c['id'] ? 'Name' : 'New category' ?><input name="name" value="<?= e($c['name']) ?>" required></label><button>Save</button>
<?php if ($c['id'] > 6): ?> <button name="delete" value="1">Delete</button><?php endif ?></form><?php endforeach; bottom();

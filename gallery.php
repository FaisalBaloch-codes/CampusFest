<?php // Course Term Project version 16122026
require 'lib.php';
require 'modules.php';
$admin = (user()['role'] ?? '') === 'admin'; $msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$admin || !hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) { http_response_code(403); exit('Unauthorized.'); }
    if (isset($_POST['delete'])) {
        $old = q('SELECT image FROM event_gallery WHERE id=?', [(int)$_POST['delete']])->fetchColumn();
        if ($old) { @unlink(__DIR__ . '/uploads/gallery/' . basename($old)); q('DELETE FROM event_gallery WHERE id=?', [(int)$_POST['delete']]); }
    } elseif (trim((string)($_POST['title'] ?? '')) !== '' && ($img = saveUpload('image', 'gallery', IMAGES))) insert('event_gallery', ['title' => trim($_POST['title']), 'image' => $img]);
    else $msg = 'Add a title and a JPG, PNG or WebP under 2 MB.';
}
$csrf = '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
top('Gallery'); ?>
<h1>Event gallery</h1><p class="error"><?= e($msg) ?></p><div class="grid"><?php foreach (q("SELECT id, title, CONCAT('gallery/', image) path FROM event_gallery
 UNION ALL SELECT 0, title, CONCAT('gallery/', image) FROM cultural_performances WHERE status='Approved' AND image IS NOT NULL
 UNION ALL SELECT 0, title, CONCAT('projects/', image) FROM project_submissions WHERE status='Approved' AND image IS NOT NULL") as $g): ?>
<figure class="card"><a href="uploads/<?= e($g['path']) ?>"><img src="uploads/<?= e($g['path']) ?>" alt="<?= e($g['title']) ?>"></a><figcaption><?= e($g['title']) ?></figcaption>
<?php if ($admin && $g['id']): ?><form method="post" onsubmit="return confirm('Delete this image?')"><?= $csrf ?><button name="delete" value="<?= (int)$g['id'] ?>">Delete</button></form><?php endif ?></figure><?php endforeach ?></div>
<?php if ($admin): ?><form method="post" enctype="multipart/form-data" class="panel"><h2>Add image</h2><?= $csrf ?><label>Title<input name="title" maxlength="120" required></label><label>Image<input type="file" name="image" accept="image/*" required></label><button>Upload</button></form><?php endif;
bottom();

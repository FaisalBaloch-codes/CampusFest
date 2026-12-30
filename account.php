<?php // Course Term Project version 16122026
require 'lib.php';
require 'modules.php';
$u = user(); if (!$u) { header('Location: auth.php'); exit; }
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) exit('Session expired.');
    $do = $_POST['do'] ?? '';
    if ($do === 'read') { q('UPDATE notifications SET is_read=1 WHERE user_id=?', [$u['id']]); $msg = 'Marked as read.'; }
    if ($do === 'profile') {
        $name = trim($_POST['name'] ?? ''); $phone = trim($_POST['phone'] ?? ''); $dept = trim($_POST['department'] ?? '');
        if (!preg_match('/^[\p{L} .\'-]{3,80}$/u', $name) || !preg_match('/^\+?\d{10,15}$/', $phone)) $msg = 'Check your name and phone.';
        elseif (!empty($_FILES['photo']['name']) && !($photo = saveUpload('photo', 'events', IMAGES))) $msg = 'Picture must be JPG, PNG or WebP under 2 MB.';
        else {
            q('UPDATE users SET name=?, phone=?, department=?, photo=COALESCE(?, photo) WHERE id=?', [$name, $phone, $dept, $photo ?? null, $u['id']]);
            $msg = 'Profile saved.';
        }
    }
    if ($do === 'password') {
        $hash = q('SELECT password FROM users WHERE id=?', [$u['id']])->fetchColumn(); $new = $_POST['new'] ?? '';
        if (!password_verify($_POST['old'] ?? '', $hash) || strlen($new) < 8) $msg = 'Current password is wrong, or the new one is under 8 characters.';
        else { q('UPDATE users SET password=? WHERE id=?', [password_hash($new, PASSWORD_DEFAULT), $u['id']]); session_regenerate_id(true); $msg = 'Password changed.'; }
    }
}
$me = q('SELECT * FROM users WHERE id=?', [$u['id']])->fetch();
$csrf = '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
top('My account'); ?>
<h1>My account</h1><p><?= e($msg) ?></p>
<h2>Notifications</h2><?php table(q("SELECT message, created_at received, IF(is_read,'Read','New') state FROM notifications WHERE user_id=? ORDER BY id DESC", [$u['id']])->fetchAll(), 'No notifications yet.') ?>
<form method="post"><?= $csrf ?><button name="do" value="read">Mark all as read</button></form>
<form method="post" enctype="multipart/form-data" class="panel"><h2>Profile</h2><?= $csrf ?><?php if ($me['photo']): ?><img src="uploads/events/<?= e($me['photo']) ?>" alt="Profile picture" width="90"><?php endif ?>
<p><?= e($me['email']) ?> <?= e($me['reg_no']) ?></p><?php foreach (['name' => 'Full name', 'phone' => 'Phone', 'department' => 'Department'] as $n => $l): ?><label><?= $l ?><input name="<?= $n ?>" value="<?= e($me[$n]) ?>" required></label><?php endforeach ?>
<label>Profile picture<input type="file" name="photo" accept="image/*"></label><button name="do" value="profile">Save profile</button></form>
<form method="post" class="panel"><h2>Change password</h2><?= $csrf ?><label>Current password<input type="password" name="old" required></label><label>New password<input type="password" name="new" minlength="8" required></label><button name="do" value="password">Change password</button></form>
<?php bottom();

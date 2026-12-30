<?php // Course Term Project version 16122026
require 'lib.php';
$do = $_GET['do'] ?? 'login'; $err = '';
if ($do === 'logout' && hash_equals($_SESSION['csrf'], (string)($_GET['t'] ?? ''))) { session_destroy(); header('Location: index.php'); exit; }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $p = array_map(fn($v) => is_string($v) ? trim($v) : '', $_POST);
    if (!hash_equals($_SESSION['csrf'], $p['csrf'] ?? '')) $err = 'Session expired. Try again.';
    elseif ($do === 'register') {
        if (!preg_match('/^[\p{L} .\'-]{3,80}$/u', $p['name'] ?? '') || !filter_var($p['email'] ?? '', FILTER_VALIDATE_EMAIL)
            || !preg_match('/^[A-Za-z0-9\/-]{4,30}$/', $p['reg_no'] ?? '') || !preg_match('/^\+?\d{10,15}$/', $p['phone'] ?? '')
            || ($p['department'] ?? '') === '' || (int)($p['semester'] ?? 0) < 1 || (int)$p['semester'] > 12
            || strlen($p['password'] ?? '') < 8 || $p['password'] !== ($p['confirm'] ?? '')) $err = 'Check every field. Passwords need 8 characters and must match.';
        else try {
            q('INSERT INTO users(name,reg_no,email,phone,department,semester,password) VALUES(?,?,?,?,?,?,?)',
              [$p['name'], $p['reg_no'], $p['email'], $p['phone'], $p['department'], $p['semester'], password_hash($p['password'], PASSWORD_DEFAULT)]);
            header('Location: auth.php?done=1'); exit;
        } catch (PDOException $x) { $err = 'That email or registration number is already used.'; }
    } else {
        $who = [strtolower($p['email'] ?? ''), $_SERVER['REMOTE_ADDR'] ?? ''];
        $locked = q('SELECT COUNT(*) FROM login_attempts WHERE email=? AND ip=? AND at > NOW() - INTERVAL 15 MINUTE', $who)->fetchColumn() >= 5;
        $u = $locked ? null : q('SELECT * FROM users WHERE email=?', [$p['email'] ?? ''])->fetch();
        if ($u && $u['active'] && password_verify($p['password'] ?? '', $u['password']) && ($do !== 'admin' || $u['role'] === 'admin')) {
            q('DELETE FROM login_attempts WHERE email=? AND ip=?', $who); session_regenerate_id(true); $_SESSION['uid'] = $u['id']; header('Location: dashboard.php'); exit;
        }
        if (!$locked) q('INSERT INTO login_attempts(email,ip) VALUES(?,?)', $who);
        $err = $locked ? 'Too many failed attempts. Try again in 15 minutes.' : 'Wrong email or password.';
    }
}
$reg = $do === 'register';
top($reg ? 'Register' : 'Log in'); ?>
<form method="post" class="panel validate"><h1><?= $reg ? 'Student registration' : ($do === 'admin' ? 'Admin log in' : 'Log in') ?></h1>
<p class="error"><?= e($err) ?></p><?php if (isset($_GET['done'])) echo '<p>Account created. You can log in.</p>' ?>
<input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
<?php $fields = $reg ? ['name'=>['Full name','text'], 'reg_no'=>['Registration number','text'], 'email'=>['Email','email'], 'phone'=>['Phone','tel'], 'department'=>['Department','text'], 'semester'=>['Semester','number'], 'password'=>['Password','password'], 'confirm'=>['Confirm password','password']]
  : ['email'=>['Email','email'], 'password'=>['Password','password']];
foreach ($fields as $n => [$label, $type]): ?><label><?= $label ?><input name="<?= $n ?>" type="<?= $type ?>" required></label><?php endforeach ?>
<button><?= $reg ? 'Create account' : 'Log in' ?></button></form>
<p><a href="auth.php?do=admin">Admin log in</a></p>
<?php bottom();

<?php // Course Term Project version 16122026
require 'config.php';
// Run once from the command line: php setup.php admin@example.com YourPassword
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
[$email, $pass] = [$argv[1] ?? '', $argv[2] ?? ''];
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 8) exit("Usage: php setup.php email password(8+ characters)\n");
$db = new PDO(DB_DSN, DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->prepare("INSERT INTO users(name,email,password,role) VALUES('Administrator',?,?,'admin')")->execute([$email, password_hash($pass, PASSWORD_DEFAULT)]);
echo "Admin created.\n";

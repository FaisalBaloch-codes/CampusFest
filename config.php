<?php // Course Term Project version 16122026
date_default_timezone_set('Asia/Karachi');
// Railway sets MYSQL_URL; without it these are the XAMPP defaults
$url = parse_url(getenv('MYSQL_URL') ?: 'mysql://root@localhost/campusfest_db');
define('DB_DSN', 'mysql:host=' . $url['host'] . ';port=' . ($url['port'] ?? 3306) . ';dbname=' . ltrim($url['path'], '/') . ';charset=utf8mb4');
define('DB_USER', $url['user']);
define('DB_PASS', $url['pass'] ?? '');
unset($url);

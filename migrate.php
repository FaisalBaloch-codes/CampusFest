<?php // Loads database.sql into an empty database. Railway runs this before each deploy.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require __DIR__ . '/config.php';
$db = new PDO(DB_DSN, DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$tables = $db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
if (in_array('schema_loaded', $tables, true)) exit("Database already loaded.\n");
if ($tables) { fwrite(STDERR, "Database has tables but the load never finished. Check it before deploying.\n"); exit(1); }
$sql = preg_replace('/^\s*(--.*|CREATE DATABASE.*|USE .*)$/m', '', file_get_contents(__DIR__ . '/database.sql'));
foreach (preg_split('/;\s*$/m', $sql) as $statement) if (trim($statement) !== '') $db->exec($statement);
$db->exec('CREATE TABLE schema_loaded(at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)');
echo "Database loaded.\n";

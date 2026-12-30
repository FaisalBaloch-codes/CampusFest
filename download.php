<?php // Course Term Project version 16122026
require 'lib.php';
// Private convocation documents: only the admin or the owner may read them
$u = user();
$row = isset($_GET['project']) ? q('SELECT document, user_id FROM project_submissions WHERE id=? AND document IS NOT NULL', [(int)$_GET['project']])->fetch() : q('SELECT a.document, r.user_id FROM convocation_applications a JOIN registrations r ON r.id=a.registration_id WHERE a.id=?', [(int)($_GET['id'] ?? 0)])->fetch();
if (!$u || !$row || ($u['role'] !== 'admin' && $u['id'] != $row['user_id'])) { http_response_code(403); exit('Unauthorized.'); }
$path = __DIR__ . '/uploads/documents/' . basename($row['document']);
if (!is_file($path)) { http_response_code(404); exit('File not found.'); }
header('Content-Type: ' . mime_content_type($path)); header('Content-Disposition: attachment; filename="' . basename($path) . '"'); header('X-Content-Type-Options: nosniff');
readfile($path);

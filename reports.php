<?php // Course Term Project version 16122026
require 'lib.php';
if ((user()['role'] ?? '') !== 'admin') { http_response_code(403); exit('Unauthorized.'); }
$reports = [
 'events' => ['Registrations by event', 'SELECT e.title event, e.status, COUNT(r.id) registrations FROM events e LEFT JOIN registrations r ON r.event_id=e.id GROUP BY e.id, e.title, e.status'],
 'categories' => ['Participation by category', 'SELECT c.name category, COUNT(r.id) registrations FROM categories c LEFT JOIN events e ON e.category_id=c.id LEFT JOIN registrations r ON r.event_id=e.id GROUP BY c.id, c.name'],
 'students' => ['Student participation', 'SELECT u.name, u.reg_no, e.title event, r.status FROM registrations r JOIN users u ON u.id=r.user_id JOIN events e ON e.id=r.event_id ORDER BY u.name'],
 'attendance' => ['Attendance', 'SELECT e.title event, SUM(a.present) present, COUNT(*) marked FROM attendance a JOIN registrations r ON r.id=a.registration_id JOIN events e ON e.id=r.event_id GROUP BY e.id, e.title']];
$key = $_GET['csv'] ?? '';
if (isset($reports[$key])) {
    header('Content-Type: text/csv; charset=utf-8'); header("Content-Disposition: attachment; filename=\"$key.csv\"");
    $out = fopen('php://output', 'w');
    foreach (q($reports[$key][1])->fetchAll() as $i => $row) {
        if (!$i) fputcsv($out, array_keys($row), ',', '"', '');
        fputcsv($out, array_map(fn($v) => preg_match('/^[=+\-@]/', (string)$v) ? "'$v" : $v, $row), ',', '"', '');   // stop spreadsheet formulas
    }
    exit;
}
top('Reports'); ?>
<h1>Reports</h1><?php foreach ($reports as $k => [$title, $sql]): ?><h2><?= $title ?></h2><p><a href="?csv=<?= $k ?>">Download CSV</a></p><?php table(q($sql)->fetchAll(), 'No records yet.'); endforeach;
$docs = q('SELECT a.id, u.name, a.degree, a.status FROM convocation_applications a JOIN registrations r ON r.id=a.registration_id JOIN users u ON u.id=r.user_id')->fetchAll(); ?>
<h2>Convocation documents</h2><?php foreach ($docs as $d): ?><p><a href="download.php?id=<?= (int)$d['id'] ?>"><?= e("{$d['name']}, {$d['degree']} ({$d['status']})") ?></a></p><?php endforeach;
foreach (q('SELECT id, title FROM project_submissions WHERE document IS NOT NULL') as $d): ?><p><a href="download.php?project=<?= (int)$d['id'] ?>">Project document: <?= e($d['title']) ?></a></p><?php endforeach;
bottom();

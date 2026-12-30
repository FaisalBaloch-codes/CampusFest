<?php // Course Term Project version 16122026
require 'lib.php';
$c = q('SELECT * FROM categories WHERE id=?', [(int)($_GET['id'] ?? 0)])->fetch();
if (!$c) { http_response_code(404); exit('Category not found.'); }
// Each category has its own section: heading, intro, query
$extra = [
1 => ['Match results', 'Teams compete in fixtures. Win 3 points, draw 1.', "SELECT s.name sport, a.name team_a, r.score_a, r.score_b, b.name team_b FROM matches m JOIN sports s ON s.id=m.sport_id JOIN teams a ON a.id=m.team_a_id JOIN teams b ON b.id=m.team_b_id JOIN match_results r ON r.match_id=m.id"],
2 => ['Stalls', 'Food, game and entertainment stalls.', 'SELECT name, type, location FROM funfair_stalls'],
3 => ['Meal and ticket options', 'Choose a meal and request guest seats.', "SELECT t.name, t.price, e.title event FROM ticket_types t JOIN events e ON e.id=t.event_id WHERE e.category_id=3"],
4 => ['Ceremony schedule', 'Apply, wait for verification, then receive your seat.', "SELECT s.title, s.starts_at, v.name venue FROM schedules s JOIN events e ON e.id=s.event_id LEFT JOIN venues v ON v.id=s.venue_id WHERE e.category_id=4"],
5 => ['Project exhibition', 'Approved student projects.', "SELECT title, description FROM project_submissions WHERE status='Approved'"],
6 => ['Performance slots', 'Stage times for approved acts.', "SELECT p.title, p.type, s.stage, s.starts_at FROM performance_slots s JOIN cultural_performances p ON p.id=s.performance_id"]];
[$head, $intro, $sql] = $extra[$c['id']] ?? ['Details', '', 'SELECT name FROM categories WHERE 0'];
top($c['name']); ?>
<header class="hero theme<?= (int)$c['id'] ?>"><div><h1><?= e($c['name']) ?></h1><p><?= e($intro) ?></p></div><img src="assets/images/cat<?= min(6, (int)$c['id']) ?>.jpg" alt=""></header>
<h2>Events</h2><input id="search" placeholder="Search events" aria-label="Search events"><input type="hidden" id="filter">
<div class="grid"><?php $list = events('e.category_id=?', [$c['id']]); foreach ($list as $v) card($v); if (!$list) echo '<p>No events yet.</p>' ?></div>
<h2><?= e($head) ?></h2><?php table(q($sql)->fetchAll());
if ($c['id'] == 1) { echo '<h2>Standings</h2>'; table(q("SELECT t.name team, COUNT(*) played, SUM(CASE WHEN x.f>x.a THEN 3 WHEN x.f=x.a THEN 1 ELSE 0 END) points FROM
 (SELECT m.team_a_id id, r.score_a f, r.score_b a FROM matches m JOIN match_results r ON r.match_id=m.id UNION ALL SELECT m.team_b_id, r.score_b, r.score_a FROM matches m JOIN match_results r ON r.match_id=m.id) x
 JOIN teams t ON t.id=x.id GROUP BY t.id, t.name ORDER BY points DESC")->fetchAll()); }
if ($c['id'] == 5) { echo '<h2>Leaderboard</h2>'; table(q("SELECT p.title project, SUM(j.score) total FROM project_submissions p JOIN judging_scores j ON j.project_id=p.id WHERE p.status='Approved' GROUP BY p.id, p.title ORDER BY total DESC")->fetchAll(), 'No scores yet.'); }
if ($c['id'] == 6) { echo '<h2>Rankings</h2>'; table(q("SELECT p.title performance, SUM(s.score) total FROM cultural_performances p JOIN performance_scores s ON s.performance_id=p.id WHERE p.status='Approved' GROUP BY p.id, p.title ORDER BY total DESC")->fetchAll(), 'No scores yet.'); }
bottom();

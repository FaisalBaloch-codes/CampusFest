<?php // Course Term Project version 16122026
// Copies a student registration into its module tables (runs inside the api.php transaction)
function insert(string $table, array $row): int {
    q("INSERT INTO $table(" . implode(',', array_keys($row)) . ') VALUES(' . implode(',', array_fill(0, count($row), '?')) . ')', array_values($row));
    return (int)db()->lastInsertId();
}
function saveUpload(string $key, string $folder, array $types): ?string {
    $f = $_FILES[$key] ?? null;
    if (!$f || $f['error'] !== 0 || $f['size'] > 2e6) return null;
    $ext = $types[mime_content_type($f['tmp_name'])] ?? null;
    if (!$ext) return null;
    $name = bin2hex(random_bytes(12)) . ".$ext";
    return move_uploaded_file($f['tmp_name'], __DIR__ . "/uploads/$folder/$name") ? $name : null;
}
const IMAGES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
function linkModule(array $ev, array $u, int $rid): void {
    $d = array_map('trim', array_filter((array)($_POST['d'] ?? []), 'is_string')); $eid = $ev['id'];
    // a re-registration after cancelling replaces the old module rows
    foreach (['teams','ticket_bookings','dinner_bookings','convocation_applications','project_submissions','cultural_performances'] as $t) q("DELETE FROM $t WHERE registration_id=?", [$rid]);
    $names = fn($list) => array_unique(array_filter(array_map('trim', explode(',', $list))));
    $find = function (string $sql, array $args, string $msg) { $id = q($sql, $args)->fetchColumn(); if (!$id) out(false, $msg, 422); return $id; };
    switch ((int)$ev['category_id']) {
    case 1:
        $sport = $find('SELECT id FROM sports WHERE name=?', [$d['sport']], 'Choose a listed sport.');
        $team = strcasecmp($d['team'], 'Individual') ? $d['team'] : "{$u['name']} (individual $rid)";
        if (q('SELECT 1 FROM teams WHERE name=?', [$team])->fetch()) out(false, 'That team name is already registered.', 409);
        $tid = insert('teams', ['name' => $team, 'sport_id' => $sport, 'registration_id' => $rid]);
        foreach ($names($d['members']) as $m) insert('team_members', ['name' => $m, 'team_id' => $tid]);
        break;
    case 2:
        $type = q('SELECT * FROM ticket_types WHERE name=? AND event_id=? FOR UPDATE', [$d['activity'], $eid])->fetch();
        if (!$type) out(false, 'Choose a listed ticket.', 422);
        $qty = 1 + (int)$d['extra'];
        $sold = q("SELECT COALESCE(SUM(t.quantity),0) FROM ticket_bookings t LEFT JOIN registrations r ON r.id=t.registration_id WHERE t.ticket_type_id=? AND COALESCE(r.status,'Approved') IN ('Pending','Approved')", [$type['id']])->fetchColumn();
        if ($sold + $qty > $type['quantity']) out(false, 'Not enough tickets left.', 422);
        insert('ticket_bookings', ['quantity' => $qty, 'ticket_type_id' => $type['id'], 'user_id' => $u['id'], 'registration_id' => $rid]);
        break;
    case 3:
        $bid = insert('dinner_bookings', ['meal' => $d['meal'], 'registration_id' => $rid]);
        for ($i = 1; $i <= (int)$d['guests']; $i++) insert('dinner_guests', ['name' => "Guest $i of {$u['name']}", 'booking_id' => $bid]);
        break;
    case 4:
        if (!preg_match('/^20\d\d$/', $d['year'])) out(false, 'Enter a graduation year.', 422);
        $doc = saveUpload('document', 'documents', ['application/pdf' => 'pdf'] + IMAGES) ?? out(false, 'Attach a PDF or image under 2 MB.', 422);
        $dept = q('SELECT department FROM users WHERE id=?', [$u['id']])->fetchColumn();
        $aid = insert('convocation_applications', ['degree' => $d['degree'], 'department' => $dept, 'graduation_year' => $d['year'], 'document' => $doc, 'registration_id' => $rid]);
        for ($i = 1; $i <= (int)$d['guests']; $i++) insert('convocation_guests', ['name' => "Guest $i of {$u['name']}", 'application_id' => $aid]);
        break;
    case 5:
        $comp = $find('SELECT id FROM tech_competitions WHERE title=? AND event_id=?', [$d['competition'], $eid], 'Choose a listed competition.');
        $img = empty($_FILES['image']['name']) ? null : (saveUpload('image', 'projects', IMAGES) ?? out(false, 'Image must be JPG, PNG or WebP under 2 MB.', 422));
        $pdf = empty($_FILES['document']['name']) ? null : (saveUpload('document', 'documents', ['application/pdf' => 'pdf']) ?? out(false, 'Document must be a PDF under 2 MB.', 422));
        insert('project_submissions', ['document' => $pdf, 'members' => $d['members'], 'title' => $d['project'], 'description' => $d['summary'], 'image' => $img, 'competition_id' => $comp, 'user_id' => $u['id'], 'registration_id' => $rid]);
        break;
    case 6:
        $img = empty($_FILES['image']['name']) ? null : (saveUpload('image', 'gallery', IMAGES) ?? out(false, 'Image must be JPG, PNG or WebP under 2 MB.', 422));
        $pid = insert('cultural_performances', ['image' => $img, 'title' => $d['title'], 'type' => $d['act'], 'registration_id' => $rid]);
        foreach ($names($d['participants']) as $n) insert('cultural_participants', ['name' => $n, 'performance_id' => $pid]);
    }
}
// Gives an approved dinner or convocation registration the lowest free seat numbers
function allocateSeats(int $rid): void {
    $r = q('SELECT r.seats, r.event_id, e.capacity, e.category_id FROM registrations r JOIN events e ON e.id=r.event_id WHERE r.id=? FOR UPDATE', [$rid])->fetch();
    if (!in_array($r['category_id'], [3, 4])) return;
    $taken = q('SELECT seat_no FROM seat_allocations WHERE event_id=? FOR UPDATE', [$r['event_id']])->fetchAll(PDO::FETCH_COLUMN);
    $free = array_slice(array_diff(range(1, max(1, $r['capacity'])), $taken), 0, $r['seats']);
    if (count($free) < $r['seats']) out(false, 'Not enough free seats.', 422);
    foreach ($free as $n) insert('seat_allocations', ['event_id' => $r['event_id'], 'seat_no' => $n, 'registration_id' => $rid]);
}

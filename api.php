<?php // Course Term Project version 16122026
require 'lib.php';
require 'modules.php';
header('Content-Type: application/json');
function out(bool $ok, string $msg, int $code = 200): never { http_response_code($code); echo json_encode(compact('ok', 'msg')); exit; }
$u = user();
if (!$u) out(false, 'Session expired. Log in again.', 401);
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals($_SESSION['csrf'], $_SERVER['HTTP_X_CSRF'] ?? '')) out(false, 'Request refused.', 403);
$a = $_POST['action'] ?? ''; $id = (int)($_POST['id'] ?? 0);
$need = fn($role) => $u['role'] === $role || out(false, 'Unauthorized.', 403);
try {
    if ($a === 'register') {
        $need('student'); $eid = (int)($_POST['event_id'] ?? 0);
        db()->beginTransaction();   // row lock stops two students taking the last seat
        $ev = q('SELECT e.*, c.fields FROM events e JOIN categories c ON c.id=e.category_id WHERE e.id=? FOR UPDATE', [$eid])->fetch();
        if (!$ev || $ev['status'] !== 'Registration Open' || $ev['deadline'] < date('Y-m-d')) out(false, 'Registration is closed.', 422);
        $d = []; $seats = 1;
        foreach (json_decode($ev['fields'], true) as [$key, $label, $type]) {
            $val = trim((string)($_POST['d'][$key] ?? ''));
            if ($val === '' || strlen($val) > 200) out(false, "$label is required.", 422);
            if ($type === 'number') { if (!preg_match('/^[0-5]$/', $val)) out(false, "$label must be 0 to 5.", 422); $seats += (int)$val; }
            $d[$label] = $val;
        }
        $used = q("SELECT COALESCE(SUM(seats),0) FROM registrations WHERE event_id=? AND status IN ('Pending','Approved') FOR UPDATE", [$eid])->fetchColumn();
        if ($used + $seats > $ev['capacity']) out(false, 'Not enough seats left.', 422);
        $old = q('SELECT id,status FROM registrations WHERE user_id=? AND event_id=?', [$u['id'], $eid])->fetch();
        if ($old && $old['status'] !== 'Cancelled') out(false, 'You already registered for this event.', 409);
        q("INSERT INTO registrations(user_id,event_id,details,seats) VALUES(?,?,?,?)
           ON DUPLICATE KEY UPDATE details=VALUES(details), seats=VALUES(seats), status='Pending'", [$u['id'], $eid, json_encode($d), $seats]);
        linkModule($ev, $u, (int)q('SELECT id FROM registrations WHERE user_id=? AND event_id=?', [$u['id'], $eid])->fetchColumn());
        db()->commit(); out(true, 'Registration sent for approval.');
    }
    if ($a === 'cancel') {
        $need('student');
        $n = q("UPDATE registrations SET status='Cancelled' WHERE id=? AND user_id=? AND status IN ('Pending','Approved')", [$id, $u['id']])->rowCount();
        if ($n) foreach (['convocation_applications','project_submissions','cultural_performances'] as $t) q("UPDATE $t SET status='Rejected' WHERE registration_id=?", [$id]);
        if ($n) q('DELETE FROM seat_allocations WHERE registration_id=?', [$id]);
        out((bool)$n, $n ? 'Registration cancelled.' : 'Cannot cancel this.', $n ? 200 : 422);
    }
    $need('admin');
    if ($a === 'status') {
        $s = $_POST['status'] ?? ''; if (!in_array($s, ['Approved', 'Rejected'], true)) out(false, 'Bad status.', 422);
        db()->beginTransaction();
        $n = q("UPDATE registrations SET status=? WHERE id=? AND status='Pending'", [$s, $id])->rowCount();
        if ($n) {
            foreach (['convocation_applications','project_submissions','cultural_performances'] as $t) q("UPDATE $t SET status=? WHERE registration_id=?", [$s, $id]);
            q("INSERT INTO notifications(user_id,message) SELECT r.user_id, CONCAT('Registration $s: ', e.title) FROM registrations r JOIN events e ON e.id=r.event_id WHERE r.id=?", [$id]);
        }
        if ($n && $s === 'Approved') allocateSeats($id);
        db()->commit();
        out((bool)$n, $n ? "Registration $s." : 'Only pending registrations can change.', $n ? 200 : 422);
    }
    if ($a === 'delete') {
        if (q('SELECT 1 FROM registrations WHERE event_id=?', [$id])->fetch()) out(false, 'This event has registrations. Set it to Cancelled instead.', 409);
        q('DELETE FROM events WHERE id=?', [$id]); out(true, 'Event deleted.');
    }
    if ($a === 'save') {
        $f = []; foreach (['category_id','title','description','venue','event_date','deadline','capacity','status','start_time','organizer','instructions'] as $k) {
            $f[$k] = trim((string)($_POST[$k] ?? '')); if ($f[$k] === '') out(false, "Fill in $k.", 422); }
        if ((int)$f['capacity'] < 1 || $f['deadline'] > $f['event_date']) out(false, 'Check capacity and dates.', 422);
        if (!empty($_FILES['poster']['name'])) {
            $file = $_FILES['poster'];
            $ext = $file['error'] === 0 && $file['size'] <= 2e6 ? (['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][mime_content_type($file['tmp_name'])] ?? null) : null;
            if (!$ext) out(false, 'Poster must be JPG, PNG or WebP under 2 MB.', 422);
            $f['poster'] = bin2hex(random_bytes(12)) . ".$ext";
            if (!move_uploaded_file($file['tmp_name'], __DIR__ . "/uploads/{$f['poster']}")) out(false, 'Upload failed.', 500);
        }
        $cols = array_keys($f); $vals = array_values($f);   // column names come from the fixed list above
        if ($id) q('UPDATE events SET ' . implode(',', array_map(fn($c) => "$c=?", $cols)) . ' WHERE id=?', [...$vals, $id]);
        else q('INSERT INTO events(' . implode(',', $cols) . ') VALUES(' . implode(',', array_fill(0, count($cols), '?')) . ')', $vals);
        if ($id) q("INSERT INTO notifications(user_id,message) SELECT user_id, CONCAT(?, ?) FROM registrations WHERE event_id=? AND status IN ('Pending','Approved')",
            [$f['status'] === 'Cancelled' ? 'Event cancelled: ' : 'Event updated: ', $f['title'], $id]);
        out(true, $id ? 'Event updated.' : 'Event created.');
    }
    out(false, 'Unknown action.', 400);
} catch (PDOException $x) { error_log($x->getMessage()); out(false, 'Could not save. Check your input.', 500); }

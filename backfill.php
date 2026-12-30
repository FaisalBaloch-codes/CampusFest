<?php // Course Term Project version 16122026
// Run once from the command line: gives seats to registrations approved before seating existed
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require 'lib.php';
require 'modules.php';
function out(bool $ok, string $msg, int $code = 200): never { db()->rollBack(); exit("$msg Stopped.\n"); }
foreach (q("SELECT id FROM registrations r WHERE status='Approved' AND NOT EXISTS(SELECT 1 FROM seat_allocations s WHERE s.registration_id=r.id)")->fetchAll() as $r) {
    db()->beginTransaction(); allocateSeats($r['id']); db()->commit();
}
echo "Seats updated.\n";

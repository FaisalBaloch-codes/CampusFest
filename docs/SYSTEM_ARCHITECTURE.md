# System architecture
Browser -> PHP page or api.php (JSON) -> lib.php -> PDO -> MySQL.
Public: index, category, event. Accounts: auth. Student and admin: dashboard (by role). Admin module records: manage.
Kept from phase 1: flat page layout, `categories` table. One category and one event template replace repeated files.
Specialised tables link to `registrations`. Merged: graduate details into convocation_applications, dinner preferences into dinner_bookings.

Later additions: modules.php copies registrations into module tables; download.php guards documents; account.php, reports.php, students.php.

# CampusFest (phase 1)
PHP, PDO, MySQL, vanilla JS and CSS. No libraries.

## Run in XAMPP
0. Install XAMPP from apachefriends.org. If upgrading from phase 1, drop the old campusfest_db first.
1. Copy this folder to `htdocs/CampusFest`, start Apache and MySQL.
2. In phpMyAdmin, import `database.sql`.
3. In a terminal in the folder: `C:\xampp\php\php.exe setup.php you@example.com YourPassword`
4. Open http://localhost/CampusFest/ . Database login is in `config.php`.

Upgrading from the phases 2-4 ZIP: import `upgrade.sql` once instead of `database.sql`.
Admin login: `auth.php?do=admin`.

Upgrading from the previous ZIP: import `upgrade2.sql` once (from older versions, `upgrade.sql` first). Guides are in docs/.

From the previous ZIP: import `upgrade3.sql` once to keep your data.

## Files
index.php (home, events, access log), auth.php (register, login, logout), dashboard.php (student and admin),
api.php (AJAX, JSON), lib.php (PDO, session, escaping, layout), setup.php (first admin), assets/, uploads/, logs/access.log.

## ER diagram
    Full diagram: docs/DATABASE_DOCUMENTATION.md
    categories 1---* events 1---* registrations *---1 users

## How AJAX works
app.js sends FormData with a CSRF header to api.php, which checks login, role and input, then returns {ok, msg}.

## Official requirements
HTML5 forms and video; external CSS; fetch and DOM; regex validation; PHP uploads and validation; PDO CRUD on events
(registrations: create, read, update); prepared statements; htmlspecialchars; first-line comment; access log
(timestamp, username, user agent); password hashing, sessions, 30 minute timeout.
The comment shares line 1 with `<?php`, because text before that tag would be printed on the page.

## Original roadmap
2: Sports teams, fixtures, scores, standings. Convocation documents, verification, seat numbers.
3: Funfair stalls and tickets; dinner tables; tech judging and gallery; cultural slots and results.
4: Venues with clash checks, announcements, notifications, student profile, user management, attendance, reports, CSV, charts.

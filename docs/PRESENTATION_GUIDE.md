# Presentation guide
**Introduction.** CampusFest manages six kinds of university event in one website.
**Problem.** Separate paper or chat registrations cause duplicates, overbooking and no status tracking.
**Objectives.** One account, online registration, admin approval, capacity limits, reports.
**Technology.** HTML5, CSS3, vanilla JavaScript, PHP, PDO, MySQL. No libraries.

## Architecture
Browser -> PHP page, or fetch() to api.php -> lib.php -> PDO -> MySQL.

## Database
categories 1-* events 1-* registrations *-1 users. Module tables (teams, dinner_bookings, convocation_applications and so on) point to registrations, so one approval covers the whole entry. See DATABASE_DOCUMENTATION.md.

## Modules
- Sports: team and players; admin adds matches and scores; standings are calculated (win 3, draw 1).
- Funfair: ticket booking with a quantity limit; admin records stalls.
- Dinner: meal and guests; admin assigns unique table seats.
- Convocation: private document, admin verifies by approving; seats and certificates are records.
- Tech Fest: project and image; judges' scores add up to a leaderboard.
- Cultural: act and participants; stage slots cannot overlap.

## Code to study
- lib.php: `q()` prepared statements, `e()` escaping, session and timeout.
- api.php: register uses a transaction and `FOR UPDATE` so two people cannot take the last seat.
- modules.php: copies a registration into its module table.
- manage.php: one form built from the table's columns. Table names come from a fixed list.
- index.php (top): writes the access log.

## Demonstration
1. Open the home page, show logs/access.log. 2. Register a student. 3. Register for Sports and Convocation.
4. Log in as admin in a second browser, approve. 5. Show the notification. 6. Try admin pages as the student (403). 7. Download a CSV.

## Viva questions
- Why prepared statements? Input is sent separately from the SQL, so it cannot change the query.
- Why htmlspecialchars? It shows `<script>` as text instead of running it.
- What is CSRF? Another site submitting a form as you; a secret token blocks it.
- How are passwords stored? As password_hash() hashes, checked with password_verify().
- What is a transaction? Several changes that all succeed or all roll back.
- How does the timeout work? Each request stores the time; after 30 idle minutes the session is cleared.
- What does AJAX do here? Sends forms with fetch() and shows the JSON reply without leaving the page first.
- What would you improve? Login attempt limits and dedicated module screens.

## Latest additions
- Login limit (auth.php): 5 failures per email and address in 15 minutes, stored in `login_attempts`, so refreshing does not reset it.
- Seats (modules.php `allocateSeats`): approval takes the lowest free numbers inside a transaction; a unique key stops double booking.
- stalls.php: apply, approve, one holder per stall. gallery.php: image upload. categories.php: category management.
- Judges do not log in; the admin records their scores.

After upgrading old data, run `php backfill.php` once to give seats to earlier approvals.

## Design (black and gold)
assets/style.css: flat 2D theme with stage-light gradients, twinkling dots, gold headings, hover glow and responsive rules.
assets/app.js: AJAX, regex validation, search and filters, password tools, counters, countdown, Canvas chart,
slideshow, scroll fade-in, mouse glow, back-to-top and gallery pop-up. Artwork in assets/images is original.

| PDF requirement | Where | Status |
|---|---|---|
| HTML5 structure and forms | all pages | Implemented, used in browser tests (markup not run through a validator) |
| Multimedia | index.php video | Implemented, playback not tested |
| External own CSS3 | assets/style.css | Implemented and tested |
| Async JavaScript and DOM | assets/app.js, api.php | Tested |
| Regex client validation | app.js `rules` | Implemented, client messages not tested |
| PHP uploads, validation | modules.php | Tested |
| PDO CRUD | manage.php, api.php | Create and delete tested; edit not tested for every table |
| Prepared statements, htmlspecialchars | q(), e() | Injection and XSS samples tested |
| First-line comment | every PHP file, on the `<?php` line | Checked |
| Access log | index.php | Tested on Apache |
| Login, hashing, timeout (bonus) | auth.php, lib.php | Tested |

| Login attempt limit | auth.php | Tested |
| Gallery, project and cultural uploads | gallery.php, modules.php | Gallery and project document tested |

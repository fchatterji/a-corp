# A-corp

Meeting-room reservation website (French UI). Plain PHP 8.4, no framework: bramus/router for routing, PHPAuth for accounts, PDO (SQLite by default, MySQL possible), Bootstrap 3 + jQuery from CDNs.

## Commands
- Install: `composer install`, then `Copy-Item .env.example .env` and `php bin/init-db.php --demo`
- Run / dev server: `php -S localhost:8000 -t public public/index.php` (port 8000; open it in the built-in browser pane, never the user's browser)
- Test: `composer test` (PHPUnit, in-memory SQLite)
- Lint / format: `composer lint` (PHP-CS-Fixer PSR-12 dry run), `composer format`

## Architecture
- `public/index.php`: front controller. `chdir()`s to the repo root, loads `.env`, starts the session, defines every route. Organism-scoped routes call `requireMember($organismId)` (login + membership guard; `'creator'` role for group edit/delete).
- `Controlers/*Controler.php`: read `$_POST`, call services, `include` a view or `redirect()`. Guards: `LoginGuardControler`, `OrganismGuardControler`.
- `Models/*Service.php`: all SQL, with prepared statements. Constructors take an optional `PDO` (tests pass an in-memory SQLite one; default `Connexion::init()`). Services take input arrays, never read superglobals.
- `Models/AuthService.php`: wraps PHPAuth with an array config (tables `users`, `sessions`, `attempts`, `requests`); session cookie `authID`.
- `Tools/Schema.php`: the only schema definition (SQLite and MySQL). `Tools/Connexion.php`: PDO from `DB_DSN`; on SQLite registers `NOW()` for PHPAuth.
- `Views/`, `Partials/`: templates using variables set by the controller (`$organismId`, `$userName`, lists).
- Data model: organism ← membership (userId, role) / salle / setting; reservation (salle, day, startHourId/endHourId → possiblehours, userId, organismId). Deletes cascade from organism and salle.
- Autoloading: Composer classmap over `Controlers/`, `Models/`, `Tools/` plus `Tools/isValidDay.php` and `Tools/helpers.php`. Run `composer dump-autoload` after adding a class.

## Conventions
- PSR-12 for PHP code (templates in `Views/` and `Partials/` are not run through the fixer).
- Escape every value in templates with `e()`; JSON in `<script>` uses `JSON_HEX_*` flags.
- Keep the existing names (`Controler`, `salle`, `organism`, `adress`) and French UI text.
- User id always comes from `AuthService::getUserId()`, never from the request.

## Rules
- Never commit `.env`, `var/*.sqlite` or database dumps with real data.
- PHPMailer is deliberately not installed (`replace` in composer.json, see README Notes): keep PHPAuth e-mail sending disabled.
- Keep the look (Bootstrap 3 layout, `public/CSS/style.css`).
- Commit on `master` (default branch) and push.

# A-corp

A website to manage reservations of meeting rooms (French UI): groups ("organismes"), their rooms ("salles") and a day-by-day booking grid.

## Status

Done (2017 school project), revived in 2026: runs on PHP 8.4 with SQLite, CI green. The original 000webhost deployment and its MySQL database are gone; only the local run path below is maintained.

## Quick start

Needs PHP 8.4+ (with `pdo_sqlite` and `mbstring`) and Composer.

```powershell
composer install
Copy-Item .env.example .env        # then set AUTH_SITE_KEY to a long random string
php bin/init-db.php --demo         # creates var/acorp.sqlite and a demo account (printed)
php -S localhost:8000 -t public public/index.php
```

Then open http://localhost:8000 and log in with the demo account.

## Usage

- Log in or register at `/login` (top right of the navigation bar).
- **Groupes** (`/{id}/organisms`): the groups you belong to. Create a group to become its `creator`; only the creator can rename or delete it. Deleting a group deletes its rooms, reservations and settings.
- **Salles** (`/{id}/salles`): add, edit or delete the group's rooms (name, places, address, image URL). Deleting a room deletes its reservations.
- **Réservations** (`/{id}/reservations/YYYY-MM-DD`): one column per room, one row per half hour from 08:00 to 19:00. Click an empty cell to book; click your own reservation to change or delete it. Use the arrows or the date picker to change day.
- **Paramètres** (`/{id}/settings`): the group's key/value settings.
- Only members of a group can see or change its data; users can only change their own reservations.

`php bin/init-db.php` without `--demo` only creates the tables and time slots.

## Project structure

```
public/        web root: front controller (index.php, routes), CSS, JS, vendored datepicker + jQuery UI
Controlers/    request handlers, login and group-membership guards
Models/        services that talk to the database (PDO, prepared statements) and PHPAuth
Views/         page templates;  Partials/  header, footer, navigation, reservation modals
Tools/         DB connection, schema, isValidDay(), e() / env() / redirect() helpers
bin/init-db.php  creates the schema (SQLite or MySQL) and optional demo data
tests/         PHPUnit tests (in-memory SQLite)
var/           local SQLite database (git-ignored)
```

## Development

```powershell
composer test      # PHPUnit
composer lint      # PHP-CS-Fixer (PSR-12), dry run
composer format    # apply PHP-CS-Fixer fixes
```

Tests cover the services against an in-memory SQLite database: reservation validation and overlap detection, per-group and per-user scoping, cascading deletes, PHPAuth registration/login/logout, date validation and HTML escaping. Templates in `Views/` and `Partials/` are only syntax-checked (`php -l`) in CI.

CI (`.github/workflows/ci.yml`) runs `composer install`, lint and tests on PHP 8.4 for pushes and pull requests to `main`.

## Notes

- Configuration comes from `.env` (see `.env.example`): database DSN, PHPAuth secret key, site URL, cookie flags. MySQL/MariaDB works by setting `DB_DSN` and running `php bin/init-db.php`; only SQLite is tested.
- PHPAuth 1.6 requires PHPMailer 6, and every PHPMailer release before 7.4 has open security advisories (December 2026). The app never sends e-mail (activation and reset mails are disabled in `AuthService`), so `composer.json` declares `replace: phpmailer/phpmailer` and PHPMailer is not installed. Do not enable PHPAuth e-mail features without revisiting this.
- Apache: point the document root at `public/` (the `.htaccess` there rewrites to `index.php`).
- No CSRF tokens: state-changing requests are POST and the session cookies are `SameSite=Lax`.
- The 2017 `localhost.sql` dump (with real user data) and a hosting database password were removed from the tree and purged from git history in 2026; that database and host no longer exist.
- What was broken when revived (2026):
  - `composer install` failed on PHP 8 (PHPAuth 1.1 / zxcvbn-php 0.2 require PHP 5/7); the committed SQL dump did not match the code (no organism/membership/setting tables).
  - PHP 8 fatals: `isValidDay()` passed `false` to `array_sum()`, login redirect used an undefined constant, lower-case class names broke autoloading on Linux.
  - Work-in-progress bugs from the last 2017 commit: login always used user 5's group, `/` and the date picker linked to URLs without a group id, the edit/delete reservation forms posted to `/undefined/...`, group edit/delete forms targeted the wrong group, the overlap check missed bookings inside the new slot.
  - Security: no authorization between groups or users (the reservation owner came from a hidden form field), unescaped output (stored XSS), the whole project directory was web-served, `display_errors` was on, jQuery 3.1.1 / Bootstrap 3.3.7 had known XSS issues (now 3.7.1 / 3.4.1).

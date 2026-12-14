# OWH Time

> DST-correct world clock, timezone converter and meeting planner for global teams.
> Live: [time.onlinewebhub.com](https://time.onlinewebhub.com) · Contact: info@onlinewebhub.com

A PHP 8.2 MVC web application (no Composer, no build step) serving live world
clocks, IANA timezone conversion with shareable permalinks, a 24-hour meeting
planner, and a 320-city / ~400-timezone directory. Guest-first: every tool works
with no account; optional free accounts sync saved clocks and meeting plans.

## Features

- **World Clock** (`/`) — live-ticking clocks (browser `Intl`, server-synced),
  per-city offset/DST/business-indicator, add/remove cities persisted in
  `localStorage`, synced to an account when logged in.
- **Timezone Converter** (`/convert`) — converts a local datetime between any
  IANA zones; DST gaps roll forward and folds resolve to the first occurrence,
  both flagged with warnings. Shareable permalinks, e.g.
  `/convert/2026-06-15T15:00@Asia/Kolkata/to/America/Los_Angeles,Europe/London`
  (URL-encoded `%2F`/`%40`/`%2C` forms accepted too).
- **Meeting Planner** (`/plan`) — 24-column UTC grid anchored to a chosen date
  for 2–8 cities, business/borderline/night/outside shading (default business
  09:00–18:00 local), common-overlap or closest-window callout, top-3 best
  slots, now-line, share URL, save-as-image/print, and saveable short links
  `/plan/{slug}` (90-day expiry).
- **City pages** (`/city/{slug}`) — 320 cities: live time, offset, DST
  schedule, approximate sunrise/sunset, popular conversions, same-timezone
  cities, holidays table, FAQ/Breadcrumb/Place JSON-LD.
- **Timezone pages** (`/timezone/{IANA}`) — all ~419 PHP tzdb identifiers:
  case-insensitive, live offset/abbreviation, DST schedule, cities in zone.
- **Directory & search** (`/cities`, `/search`) — debounced API-backed picker.
- **Accounts (optional)** — register/verify-email/login/logout/forgot-password
  (Argon2id, login rate-limited 5/15 min), `/account` saved clocks (GET+POST)
  and saved plans (delete). Guests use `localStorage`.
- **Admin** (`/admin`, role-gated) — dashboard counts, city create/edit/delete
  (cache invalidated automatically), timezones, analytics from event logs,
  cache clear.
- **JSON API v1** — `/api/v1/now|convert|cities|planner|timezones`,
  60 req/min/IP file-counter rate limit, `422` on unknown timezone/city.
- **SEO** — per-page title/description/canonical/OG/Twitter, JSON-LD, dynamic
  `/sitemap.xml` (generated, `Cache-Control: public, max-age=3600`),
  `robots.txt`, `llms.txt`, Markdown negotiation (`Accept: text/markdown`).

## Tech stack & requirements

| Layer | Choice |
|---|---|
| Language | PHP 8.2+ (`strict_types=1`, PSR-4 `App\`, hand-written autoloader in `config/autoload.php`) |
| Extensions | `intl`, `pdo_mysql`, `mbstring` (Argon2id needs PHP ≥ 7.3 build) |
| Database | MySQL 8 / MariaDB 10.6+ |
| Server | Apache 2.4 + `mod_rewrite` (`.htaccess` front controller + CSP) |
| Frontend | Bootstrap 5.3 + Font Awesome via CDN, vanilla JS, no build step |
| Mail | `mail()` for verify/reset links (debug mode also logs to `storage/logs/mail.log`) |

**Correctness rule:** all timezone math goes through PHP `DateTimeZone` (server)
or `Intl.DateTimeFormat` (browser). Fixed-offset arithmetic is never used for
conversions — that is what makes DST gaps/folds correct.

## Quick start (XAMPP, Windows)

1. Copy the project to `C:\Program Files (x86)\xampp\htdocs\time` (or any
   `htdocs` folder) and start Apache + MySQL in the XAMPP control panel.
2. Create config and a key:

   ```powershell
   Copy-Item .env.example .env
   php -r "echo 'base64:'.base64_encode(random_bytes(32));"
   ```

   Paste the key into `.env` as `APP_KEY`, and set:

   ```ini
   APP_URL=http://localhost/time
   DB_NAME=owhtime
   DB_USER=root
   DB_PASS=<your MySQL password — empty works only if root has no password>
   ```

3. Create and seed the database (adjust credentials):

   ```powershell
   & "C:\xampp\mysql\bin\mysql.exe" -u root -p -e "CREATE DATABASE owhtime CHARACTER SET utf8mb4;"
   & "C:\xampp\mysql\bin\mysql.exe" -u root -p owhtime < database/sql/schema.sql
   & "C:\xampp\mysql\bin\mysql.exe" -u root -p owhtime < database/sql/seed_cities.sql
   & "C:\xampp\mysql\bin\mysql.exe" -u root -p owhtime < database/sql/seed_timezones.sql
   ```

   Expected: `cities = 320`, `timezones = 419`. (City data is optional at
   runtime — `CityRepository` falls back DB → 1 h file cache → PHP data file —
   but the admin/users/plans features need the schema.)
4. Ensure `storage/cache/` and `storage/logs/` are writable by the web server.
5. Open <http://localhost/time>. To make an admin: register, then
   `UPDATE users SET role='admin' WHERE email='you@example.com';`

Full production checklist: see [docs/README.md](docs/README.md).

## Project structure

```
app/controllers/   WorldClock, Converter, Planner, City, Timezone, Search,
                   Sitemap, Account, Admin/, Api/, Auth/
app/services/      TimezoneService (DST parse/convert/permalinks/overlap),
                   PlannerService (24h grid, best slots, closest window),
                   GeoService (flags, approximate sun times), AuthService
app/repositories/  CityRepository (DB → file cache → app/data/cities.php),
                   TimezoneRepository (live PHP tzdb)
app/data/cities.php  Single source of truth: 320 cities (slug, IANA, coords)
app/models/ middleware/ helpers/ views/ (frontend, auth, account, admin, errors)
config/            app.php, time.php (defaults/rate limits), routes.php, autoload.php
database/sql/      schema.sql, seed_cities.sql, seed_timezones.sql (generated)
database/seeders/  generate_seeds.php — regenerates both seed files
templates/         main.php layout (+ admin layout, partials)
public/assets/     css (app.css, time.css), js (clock/converter/planner/time-app)
tests/             run_tests.php (standalone, 36 tests) + TimezoneServiceTest.php (PHPUnit mirror)
storage/           cache/ (cities.json, ratelimit/), logs/ (mail.log in debug)
```

## Routing

Wildcard route syntax `{name:.+}` (dot-wildcard) exists because IANA names
contain `/` (`Asia/Tokyo`); parameters are `rawurldecode`d so both
`/timezone/Asia/Tokyo` and `/timezone/Asia%2FTokyo` resolve. Everything else
keeps the starter `{param}` single-segment syntax.

## Tests

```powershell
php tests/run_tests.php        # 36 passed, 0 failed expected
node --check public/assets/js/clock.js        # repeat for converter/planner/time-app
```

The suite encodes the arithmetically correct expectations where the original
spec examples were inconsistent (documented in `tests/run_tests.php`):

- `2026-03-08 02:30 America/New_York` is inside the spring-forward gap →
  rolls to `03:30 EDT` → `23:30 PST` the previous day (not “1:30 AM PST”).
- IST + PST have **no** common 09:00–18:00 window (IST 03:30–12:30 UTC vs PST
  17:00–02:00 UTC), so the closest-window result is asserted instead.

## Security

CSRF tokens on every POST, PDO prepared statements, Argon2id password hashing,
SHA-256-hashed email/reset tokens with expiry, generic forgot-password
responses (no account enumeration), login + API rate limiting, HMAC-hashed
client IPs in event logs, and a restrictive CSP/shipped security headers in
`.htaccess`. Never commit a real `.env`.

## Troubleshooting

| Symptom | Fix |
|---|---|
| `ERROR 1045 Access denied` | Set `DB_PASS` in `.env` to the actual MySQL password (XAMPP root often has one set). |
| Pages load but links point to the wrong host | `APP_URL` in `.env` must match how the site is served (`http://localhost/time` locally, `https://time.onlinewebhub.com` in production, no trailing path). |
| City edits not visible | Admin edits clear the cache automatically; manually delete `storage/cache/cities.json`. |
| `/plan` returns a short error page | Confirm PHP ≥ 8.2 and run `php -l` on the file; past bug: a controller `view()` method colliding with `BaseController::view()`. |
| Verify/reset mail not arriving | In dev, links are appended to `storage/logs/mail.log`; in production configure SMTP/`mail()` on the host. |
| Stale seed data | Edit `app/data/cities.php`, run `php database/seeders/generate_seeds.php`, re-import the SQL, clear `storage/cache/cities.json`. |

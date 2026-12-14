# OWH Time — Deployment & Operations Runbook

Production target: **time.onlinewebhub.com** (Apache 2.4, PHP 8.2+, MySQL 8/MariaDB 10.6+).
Local dev reference is XAMPP on Windows; paths below use `<site-root>` for the project folder.

## 1. Pre-deployment checklist

- [ ] PHP 8.2+ with `intl`, `pdo_mysql`, `mbstring`; `password_hash` supports `PASSWORD_ARGON2ID`.
- [ ] Apache modules: `mod_rewrite`, `mod_headers`, `mod_expires`, `mod_deflate`.
- [ ] MySQL database created (UTF8MB4): `CREATE DATABASE owhtime CHARACTER SET utf8mb4;`
- [ ] Schema + seeds imported, in order:
  1. `database/sql/schema.sql` (users incl. `role`, `is_active`, verify-token columns; `login_attempts`, `remember_tokens`, `saved_clocks`, `saved_plans`, `conversion_events`, `plan_events`, `holidays`, `timezone_abbreviations`, `cities`, `timezones`)
  2. `database/sql/seed_cities.sql` — expect 320 rows
  3. `database/sql/seed_timezones.sql` — expect ~419 rows (PHP tzdb size varies by version)
- [ ] `.env` copied from `.env.example` with production values (see §2). **Never commit `.env`.**
- [ ] Writable directories: `storage/cache/` (incl. `ratelimit/` counter files), `storage/logs/`.
- [ ] `mail()`/SMTP working — email verification and password-reset links depend on it.

Verify row counts:

```sql
SELECT (SELECT COUNT(*) FROM cities) AS cities,
       (SELECT COUNT(*) FROM timezones) AS timezones;
```

## 2. Production `.env`

```ini
APP_NAME=OWH Time
APP_ENV=production
APP_DEBUG=false
APP_URL=https://time.onlinewebhub.com
APP_KEY=base64:<32 random bytes, generated once and kept stable>

DB_HOST=localhost
DB_PORT=3306
DB_NAME=owhtime
DB_USER=<db user>
DB_PASS=<db password>

SESSION_SECURE=true
```

Notes:

- `APP_URL` has **no path suffix** in production (site is the vhost root). Locally under XAMPP it is `http://localhost/time`. Every canonical, sitemap `<loc>`, permalink and redirect is built from it — a mismatch shows up as links pointing at the wrong host.
- Changing `APP_KEY` invalidates existing sessions/CSRF tokens; rotate only deliberately.
- `APP_DEBUG=false` stops verify/reset links being written to `storage/logs/mail.log`.

## 3. Web server

- Point the vhost document root at the project folder; the shipped `.htaccess`
  is the front controller (pretty URLs, security headers, CSP, asset caching).
  Do **not** add a rewrite for `/sitemap.xml` — it is generated dynamically by
  `SitemapController` (the old static `sitemap.xml` was removed on purpose).
- Query strings are allowed (`/search?q=…`, `/plan?cities=…`, `/api/*`) — an
  earlier blanket 403 on `?` was removed; keep it that way.
- CSP (in `.htaccess`): `default-src 'self'`; scripts/styles only from
  `cdn.jsdelivr.net`, fonts from Google Fonts, images `data:` allowed,
  `connect-src 'self'`. JSON-LD is the only inline script. If you self-host
  Bootstrap/Font Awesome, tighten further.
- Serve HTTPS only; set `SESSION_SECURE=true` (above).

## 4. First admin

1. Register at `/register` and confirm the verification email (or read
   `storage/logs/mail.log` in dev).
2. `UPDATE users SET role='admin' WHERE email='<you>';`
3. Admin lives at `/admin` (dashboard, city CRUD, timezones, analytics,
   cache clear). City saves/deletes call `CityRepository::clearCache()`.

## 5. Operations

| Task | How |
|---|---|
| Regenerate seeds after editing cities | Edit `app/data/cities.php` (single source of truth), run `php database/seeders/generate_seeds.php`, re-import both seed SQL files. |
| Clear city cache manually | Delete `storage/cache/cities.json` (1 h TTL) or use `/admin/cache/clear`. |
| API abuse | 60 req/min/IP enforced by file counters in `storage/cache/ratelimit/`; limits live in `config/time.php` (`rate_limits`). |
| Login brute force | `AuthService` + `login_attempts`: 5 attempts / 15 min per account. |
| Expired saved plans | `/plan/{slug}` returns 404 after `expires_at` (90 days from save). |
| Event analytics | `conversion_events` / `plan_events` (IP stored as HMAC hash, never raw). |
| Sitemap | `GET /sitemap.xml` — dynamic, `Cache-Control: public, max-age=3600`. Resubmit in Search Console after city changes. |

## 6. DST correctness notes (do not regress)

- All conversions use PHP `DateTimeZone` / JS `Intl` — never fixed-offset math.
- **Gap** (spring forward, wall time doesn't exist): rolls forward to first
  valid instant, flagged. *Example:* `2026-03-08 02:30 America/New_York` →
  `03:30 EDT` → `23:30 PST` previous day.
- **Fold** (fall back, wall time ambiguous): first occurrence wins, flagged.
  *Example:* `2026-11-01 01:30 America/New_York` → EDT (UTC−04:00).
- Business overlap uses `[start, end)` at hour granularity on real instants
  converted per-zone. IST+PST genuinely have no common 09–18 window —
  UI shows the closest window instead of inventing one.
- Sunrise/sunset (`GeoService`) is the Almanac algorithm — approximate, and
  labelled as such in the UI.

## 7. Verification after deploy

```powershell
php tests/run_tests.php   # expect: 36 passed, 0 failed
```

Smoke test (replace host): `/`, `/convert`, `/convert/2026-06-15T15:00@Asia/Kolkata/to/America/Los_Angeles,Europe/London`, `/plan?cities=new-york,london,delhi,tokyo&hours_start=9&hours_end=18`, `/city/tokyo`, `/timezone/Asia/Tokyo`, `/cities`, `/search?q=tokyo`, `/sitemap.xml`, `/login`, `/about`, plus `/api/v1/now?tz=Asia/Tokyo`, `/api/v1/convert?…`, `/api/v1/planner?cities=tokyo,london,new-york&start=9&end=18`. Expect 200s, `422` for unknown timezone/city on the API, 404 pages (not 500s) for unknown city/timezone/saved-plan slugs, and 302 → `/login` for `/account` and `/admin` when logged out.

Local dev-server alternative (no Apache): `php -S 127.0.0.1:8099 -t <site-root> <router>` where `<router>` serves real files (non-PHP exists → `return false`) and otherwise requires `index.php`. Note links still use `APP_URL`, so set it to the dev-server origin for click-through testing.

## 8. Troubleshooting quick list

- **1045 Access denied** — `DB_PASS` wrong (common on XAMPP where root has a password).
- **Links point to localhost in production** — `APP_URL` still the dev value.
- **Short 346-byte error page on a route** — PHP fatal (usually a method-signature
  collision); check `storage/logs/` and run `php -l` on the controller.
- **City changes not visible** — stale `storage/cache/cities.json`; clear it.
- **Users can't log in after deploy** — `SESSION_SECURE=true` with plain-HTTP
  testing, or `APP_KEY` changed between deploys.

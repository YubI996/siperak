# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this is

**Siperak** (folder/vhost `arasih`, served at `https://arasih.test`) — a Laravel 9 app for the Bontang city government that manages food-aid recipients (`recipients`), the community groups that cook and deliver for them (`pokmas`), their menus, and QR-code-verified deliveries. UI text, column names and enum values are in Indonesian. `README.md` is the stock Laravel README and has nothing project-specific.

## Database warning — read before running anything that touches the DB

`.env` points at a **remote server database**, not local MySQL. `phpunit.xml` does not override the connection (the sqlite lines are commented out), so tests use that same remote DB too. Do **not** run `migrate`, `migrate:fresh`, `db:seed`, or any test that uses `RefreshDatabase` without first pointing the app at a local database and confirming with the user. This also means the two-account worktree setup in `D:\apps\laragon\CLAUDE.md` must stop and ask the user before creating a `_b` database.

## Commands

Run from the project root, using Laragon's PHP 8.x (see the parent CLAUDE.md for full binary paths).

```powershell
php artisan serve                      # or browse https://arasih.test
npm run dev                            # Vite dev server (Tailwind/Alpine for the Breeze auth pages)
npm run build
php artisan test                       # PHPUnit; see DB warning above
php artisan test --filter=AuthenticationTest
vendor\bin\pint                        # code style (Laravel Pint)
composer dump-autoload                 # needed after editing app/Helpers.php function signatures
```

Laravel 9 under Laragon's active PHP 8.4 prints `Deprecated` notices before headers are sent, so through Apache every page returns 200 with the notices and loses its headers/cookies. Run artisan with `-d error_reporting=0`, and to exercise routes boot the HTTP kernel in a script (`$kernel->handle(Request::create(...))`) instead of trusting responses from `arasih.test`. `bootstrap/cache` may hold stale `config.php`/`routes-v7.php` — run `php artisan optimize:clear` after changing routes or config. `composer dump-autoload` is very slow here; new classes still load through PSR-4 without it.

Both `auto.arasih.test.conf` and `auto.arasih.bontangkota.go.id.conf` set `DocumentRoot` to `public/`. The second one maps the production hostname to this local copy.

The test suite is only the Breeze/stock scaffolding (`tests/Feature/Auth`, `ExampleTest`); there are no tests for the domain code. `ExampleTest` expects `/` to return 200, but `/` redirects to the auth-protected dashboard.

## Architecture

### Domain model and status flow

- Geography is a hierarchy: `Kecamatan` → `Kelurahan` → `Rt`. Recipients and Pokmas each belong to an `Rt`, and scoping by district/sub-district is done with `whereHas('Rts.Kelurahan', ...)` (see `getByKecamatan`/`getByKelurahan` on `Recipient` and `Pokmas`).
- `Recipient` is routed by `slug` (`getRouteKeyName`), not id. The slug is generated with `random_slug()` and is what the QR codes encode.
- `deliveries` is the pivot between `Recipient` and `Menu` (with pivot fields such as `pengantar`, `status`, `dok`, and per-food-group consumption columns). `Menu` belongs to a `Pokmas`; `Pokmas` reaches deliveries through menus (`hasManyThrough`).
- **Two-level status.** `recipients.status_trima` is the current binary state (`Menerima` / `Tidak Menerima`). `histories` is an append-only log of status *requests and decisions* (`Mengantre`, `Mengajukan Penerimaan`, `Mengajukan Penolakan`, `Menerima`, `Ditolak`, …). `RecipientController@upStat` always writes a `History` row, but only updates the recipient's `status_trima` when the actor has an approving role. Dashboard counters in `app/Helpers.php` read "latest history per recipient" via a `MAX(id) GROUP BY recipient` subquery — keep that pattern if you add counters.
- `recipients.status_verif` (`Belum Diverifikasi` / `Diverifikasi`) is a separate verification flag toggled by `upStatVerif` (done by the kecamatan).
- `Anggota` (pokmas members) and `Document` (uploaded files on the `public` disk, downloaded/viewed by `nomor_tanggal`) were added in Nov 2023.

### Roles

Roles are integer `users.role_id` values seeded by `RoleSeeder`: 1 admin_super, 2 walikota, 3 admin1, 4 admin2, 5 kecamatan, 6 kelurahan, 7 pokmas, 8 juru_antar (courier). Authorization is ad hoc:

- Route middleware `role:1,3,4` (`RoleMiddleware`, takes a list of allowed ids) guards some resources in `routes/web.php`.
- Many controllers and the sidebar (`resources/views/vendor/admin/layouts/partials/leftsidebar.blade.php`) also branch on `Auth::user()->role_id` inline. When changing who can do what, check all three places.
- `qr` middleware (`QRMiddleware`): scanning a recipient QR (`penerima/{slug}`) lets a courier (role 8) record a delivery; anyone else is redirected to the recipient's public profile.

### Global helpers

`app/Helpers.php` is autoloaded via `composer.json` `files` and defines global functions used from controllers and Blade: `logit()` (writes an audit row to `logs` — call it after state-changing actions), `random_slug()`, and the dashboard count functions. Some return 0 on exception, so a broken query shows up as a zero on the dashboard rather than an error.

### Uploaded files, QR codes and security headers

- Uploads live on the `public` disk (`storage/app/public`: `foto_ktp`, `foto_kk`, `foto_rumah`, `foto_penerima`, `documents`, `dok_deliv`, `menu`, …) — much of it personal data. `public/.htaccess` forces every `/storage/*` request through Laravel (`StorageController`, route `storage.show`), which requires a logged-in user or a valid signed URL; only `storage/logo/` is public. Existing `asset('storage/...')` URLs keep working. For a link that must open without login use `berkas_url($path, $minutes)` (temporary signed URL). Server-side code (DomPDF, image merging) must read files by disk path or embed them as data URIs — fetching `asset('storage/...')` over HTTP now hits the login redirect.
- `QrCode::format('png')` (simple-qrcode) needs the imagick extension, which isn't installed. Use `qr_png()` from `app/Helpers.php` (GD-based, supports a centre logo). Recipient QR codes encode `route('recipients.scan', $slug)` (`/penerima/{slug}`).
- `App\Http\Middleware\SecurityHeaders` (global) sets HSTS (HTTPS only), CSP, Referrer-Policy, X-Frame-Options, Permissions-Policy. The CSP lists the CDN hosts the views use — add a host there when adding a new CDN library. `CSP_REPORT_ONLY=true` switches it to report-only.
- `app/Exceptions/Handler.php` replaces DB exceptions (`QueryException`/`PDOException`) with a generic page/JSON unless `APP_ENV=local` and `APP_DEBUG=true`. Session cookies default to `secure` (`SESSION_SECURE_COOKIE`).

### Views

- Admin pages extend `admin::layouts.app` — the `admin` view namespace resolves to `resources/views/vendor/admin/` (a DeskApp-style Bootstrap template whose static assets are in `public/admin/`). Pages fill `@section('title')`, `@section('papan-kanan')` (header right side) and the content section.
- Tables are rendered with Yajra DataTables (server-side) plus JSON endpoints in `routes/web.php` (`fetch-penerima`, `fetch-menu`, `api/pokmas`, `api/documents`); cascading Kelurahan/RT dropdowns use `api/fetch-kelurahan` and `api/fetch-rt` (`PilihRTController`).
- QR generation uses `simplesoftwareio/simple-qrcode`; scanning in the browser uses `html5-qrcode`/`qr-scanner`. PDFs use `barryvdh/laravel-dompdf`. Login has reCAPTCHA (`anhskohbo/no-captcha`, keys in `.env`).
- Tailwind/Vite only serve the Breeze auth scaffolding; the admin template does not go through Vite.

### Routes

`routes/web.php` mixes production routes (inside the `auth` group) with unauthenticated development/template routes (`/map`, `/form`, `/scan`, `/table`, `/calendar`, `/dash`, `/form2`, `qrcode`). The JSON `fetch-*`/`api/*` endpoints are also outside the `auth` group. Don't treat the unauthenticated ones as intentional public API without asking.

## Branches

Feature work historically lives on topic branches (`datatble`, `gis`, `scan`, `qr`, `pdf`, `template`, …) with `master` as the main branch. Follow the `a/<topic>` / `b/<topic>` convention from `D:\apps\laragon\CLAUDE.md` for new work.

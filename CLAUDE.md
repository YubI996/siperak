# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this is

**Siperak** (folder/vhost `arasih`, served at `https://arasih.test`) — a Laravel 9 app for the Bontang city government that manages food-aid recipients (`recipients`), the community groups that cook and deliver for them (`pokmas`), their menus, and QR-code-verified deliveries. UI text, column names and enum values are in Indonesian. `README.md` is the stock Laravel README and has nothing project-specific.

## Database warning — read before running anything that touches the DB

`.env` points at a **remote server database**, not local MySQL. Do **not** run `migrate`, `migrate:fresh` or `db:seed` without first pointing the app at a local database and confirming with the user. `phpunit.xml` forces `DB_CONNECTION=sqlite` / `DB_DATABASE=:memory:` with `force="true"`, so `php artisan test` (which uses `RefreshDatabase`) never touches that DB — keep it that way, and run `php artisan config:clear` first so a cached config can't override it. This also means the two-account worktree setup in `D:\apps\laragon\CLAUDE.md` must stop and ask the user before creating a `_b` database.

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

Tests: Breeze auth tests, plus `tests/Feature/Security` (registration closed, removed/locked routes, uploads) and `tests/Feature/Access/PolicyMatrixTest` (who may do what per role and area). `tests/Concerns/BuatData` builds two kecamatan/kelurahan/RT areas (A, B) and users per role. The migration schema differs from what the code writes in places (e.g. `histories.status_trima` has no `Diajukan`, yet `RecipientController@store` writes it), so a test can fail on the schema rather than the code.

## Architecture

### Domain model and status flow

- Geography is a hierarchy: `Kecamatan` → `Kelurahan` → `Rt`. Recipients and Pokmas each belong to an `Rt`, and scoping by district/sub-district is done with `whereHas('Rts.Kelurahan', ...)` (see `getByKecamatan`/`getByKelurahan` on `Recipient` and `Pokmas`).
- `Recipient` is routed by `slug` (`getRouteKeyName`), not id. The slug is generated with `random_slug()` and is what the QR codes encode.
- `deliveries` is the pivot between `Recipient` and `Menu` (with pivot fields such as `pengantar`, `status`, `dok`, and per-food-group consumption columns). `Menu` belongs to a `Pokmas`; `Pokmas` reaches deliveries through menus (`hasManyThrough`).
- **Two-level status.** `recipients.status_trima` is the current binary state (`Menerima` / `Tidak Menerima`). `histories` is an append-only log of status *requests and decisions* (`Mengantre`, `Mengajukan Penerimaan`, `Mengajukan Penolakan`, `Menerima`, `Ditolak`, …). `RecipientController@upStat` always writes a `History` row, but only updates the recipient's `status_trima` when the actor has an approving role. Dashboard counters in `app/Helpers.php` read "latest history per recipient" via a `MAX(id) GROUP BY recipient` subquery — keep that pattern if you add counters.
- `recipients.status_verif` (`Belum Diverifikasi` / `Diverifikasi`) is a separate verification flag toggled by `upStatVerif` (done by the kecamatan).
- `Anggota` (pokmas members) and `Document` (uploaded files on the `public` disk, downloaded/viewed by `nomor_tanggal`) were added in Nov 2023.

### Roles

Roles are integer `users.role_id` values seeded by `RoleSeeder`: 1 admin_super, 2 walikota, 3 admin1, 4 admin2, 5 kecamatan, 6 kelurahan, 7 pokmas, 8 juru_antar (courier). Constants are in `App\Support\Peran`. There is no public registration: accounts are created by the super admin (role 1) through `users` (`UserController`, route `role:1`). Authorization has three layers — when changing who can do what, check all of them:

- Route middleware `role:…` (`RoleMiddleware`) as a coarse fence per module in `routes/web.php` (users 1; documents 1,3; pokmases/anggotas 1,3,4; histories 1,3; scan 1,8).
- Policies (`app/Policies/RecipientPolicy`, `DeliveryPolicy`, `MenuPolicy`, registered in `AuthServiceProvider`) via `$this->authorize()` in every controller action. Kecamatan (5) and kelurahan (6) are limited to recipients in their area (`App\Support\Wilayah`, derived from the user's `rt_id`); pokmas (7) to menus/deliveries of the pokmas they lead (`pokmases.ketua`); couriers (8) to their own deliveries. `DeliveryPolicy::batasi()` applies the same rule to list queries.
- The sidebar (`resources/views/vendor/admin/layouts/partials/leftsidebar.blade.php`) and `recipients/index.blade.php` hide buttons by `role_id`; that is cosmetic only.
- `qr` middleware (`QRMiddleware`): scanning a recipient QR (`penerima/{slug}`) lets a courier (role 8) record a delivery; anyone else is redirected to the recipient's public profile.

### Global helpers

`app/Helpers.php` is autoloaded via `composer.json` `files` and defines global functions used from controllers and Blade: `logit()` (writes an audit row to `logs` — call it after state-changing actions), `random_slug()`, and the dashboard count functions. Some return 0 on exception, so a broken query shows up as a zero on the dashboard rather than an error.

### Uploaded files, QR codes and security headers

- Store uploads only through `App\Support\Unggahan::simpan($file, $folder)` (random UUID name, extension guessed from content) and validate photos with `Unggahan::ATURAN_FOTO` (jpg/jpeg/png/webp — no SVG). `StorageController` serves only JPEG/PNG/WebP/GIF/PDF inline; everything else (old SVGs included) is forced to download, and non-PDF files get `Content-Security-Policy: sandbox`.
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

Everything except `/`, the auth routes and `storage/{path}` is inside the `auth` group, including the JSON endpoints (`fetch-*`, `api/*`). The old development/template routes (`/map`, `/form`, `/table`, `/calendar`, `/dash`, `/form2`) were removed; their views (and the Breeze `layouts/navigation.blade.php` that links to them) still exist but are unrouted. Don't add routes outside `auth` without asking.

## Branches

Feature work historically lives on topic branches (`datatble`, `gis`, `scan`, `qr`, `pdf`, `template`, …) with `master` as the main branch. Follow the `a/<topic>` / `b/<topic>` convention from `D:\apps\laragon\CLAUDE.md` for new work.

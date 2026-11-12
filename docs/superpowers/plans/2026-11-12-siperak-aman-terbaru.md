# Siperak: Pengecekan hingga Update ke Kondisi Aman Terbaru — Rencana Implementasi

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Membawa Siperak dari Laravel 9.52 (EOL, 66 advisory Composer, termasuk 1 critical) ke Laravel 13 dengan dependensi tanpa advisory high/critical, celah akses data pribadi tertutup, dan konfigurasi produksi yang terverifikasi.

**Architecture:** Empat fase yang masing-masing bisa di-deploy sendiri. Fase 0 membangun jaring pengaman (DB lokal + tes karakterisasi) tanpa menyentuh produksi. Fase 1 menutup celah yang sedang terbuka di Laravel 9 dan di-deploy segera. Fase 2 menaikkan framework satu major per langkah (10 → 11 → 12 → 13), dengan seluruh tes hijau di tiap langkah. Fase 3–4 membereskan aset frontend dan konfigurasi server.

**Tech Stack:** Laravel 9.52.16 → 13.x, PHP 8.4 (Laragon 8.2.29 dipakai sementara selama masih Laravel 9/10), MySQL 8, PHPUnit, Vite, Blade + jQuery/DataTables/Leaflet dari CDN, template DeskApp di `public/admin`.

**Spec:** Permintaan pengguna 2026-11-12 ("rencanakan tindakan pengecekan hingga update siperak hingga latest secure state"), ditambah baseline di bawah. Melanjutkan branch `a/keamanan-f1-f5` (commit `e53af76`, perbaikan F1–F5).

## Baseline (diukur 2026-11-12)

| Sumber | Temuan |
|---|---|
| `composer audit` | 66 advisory di 17 paket. **Critical:** `laravel/framework` TokenGuard auth bypass (perbaikan pertama di 10.50.4; **tidak ada patch di 9.x**). High: laravel/framework (CRLF di aturan email, manipulasi environment lewat query string), guzzle, league/commonmark (9× DoS), symfony/http-foundation (bypass otorisasi PATH_INFO, ReDoS), symfony/mime (injeksi header email), symfony/process (Windows), phpunit (dev), symfony/yaml (dev). Medium/low: dompdf 2.0.8 (baca file lokal via SVG), psr7, carbon, flysystem, psysh, mailer, routing. |
| `npm audit` | High: axios 0.27 (SSRF, kebocoran kredensial), brace-expansion, braces, browserslist. Moderate: esbuild (dev server), follow-redirects. |
| CDN di view | Versi tidak seragam: jQuery 3.5.1/3.6.0/3.6.1, DataTables 1.10.21/1.11.5/1.12.1, Bootstrap 5.0.2, Leaflet 1.8.0. `apexcharts` dan `sweetalert2@11` tidak di-pin. Tidak ada SRI. |
| Paket tak terawat | `simplesoftwareio/simple-qrcode` rilis terakhir 2021-02 (memaksa bacon-qr-code ^2). |
| **Celah aktif di kode** | (1) `POST /register` terbuka untuk publik dan membuat user dengan `role_id = 2` (walikota). Role itu lolos `$role <= 4` di `RecipientController@index`, sehingga bisa melihat semua penerima terverifikasi (NIK, penyakit, foto KTP/KK). (2) `GET /table` tanpa login menampilkan email semua user. (3) Resource `recipients`, `deliveries`, `menus`, `documents`, `anggotas` tidak punya cek role per aksi: user login mana pun bisa mengubah atau menghapus data penerima. (4) Upload foto menerima SVG (stored XSS). Nama berkas diambil dari klien, dan dokumen dengan `nama_berkas` sama saling menimpa. (5) Rute JSON `api/pokmas`, `fetch-penerima`, `fetch-menu`, `api/fetch-kelurahan`, `api/fetch-rt`, serta rute dev `/map /form /scan /calendar /dash /form2` berada di luar `auth`. |
| Lingkungan | `.env` lokal menunjuk ke DB produksi (remote). `phpunit.xml` tidak meng-override DB. Tiga migrasi lama diedit di tempat (`bc58cb9`), sehingga skema produksi bisa berbeda dari migrasi. |

Versi terbaru (Packagist, 2026-11-12): laravel/framework 13.42.0 (PHP ^8.3), yajra/laravel-datatables-oracle 13.3.1 (^13), barryvdh/laravel-dompdf 3.1.2 (^9–^13), laravel/sanctum 4.4.0 (^11–^13), anhskohbo/no-captcha 3.8.0 (sampai ^13), laravel/helpers 1.9.0, laravel/tinker 3.1.0, spatie/laravel-ignition 2.13.0 (PHP ^8.4, Laravel ^13), nunomaduro/collision 8.9.6.

## Global Constraints

- Jangan pernah menulis ke DB produksi dari mesin dev. Semua migrasi, seeder, dan tes memakai DB lokal `siperak` / `siperak_test` (root, tanpa password).
- Data pribadi penerima (nama, NIK, alamat, penyakit, foto) tidak boleh masuk log, commit, fixture, atau catatan kerja. Fixture memakai Faker.
- Target akhir: `laravel/framework ^13`, PHP produksi ≥ 8.3 (disarankan 8.4), `composer audit` dan `npm audit --omit=dev` tanpa temuan high/critical.
- Satu major Laravel per commit/PR. Seluruh suite tes harus hijau sebelum lanjut ke major berikutnya.
- Ikuti aturan dua akun di `D:\apps\laragon\CLAUDE.md`: branch `a/<topik>`, klaim di `.claude/KOORDINASI.md` sebelum menyentuh `composer.json`, migrasi, rute, atau `config/`, dan integrasi ke `master` hanya lewat fast-forward.
- Bahasa UI dan pesan error: Indonesia.

## Review Focus

1. **Akun liar yang sudah terdaftar** lewat `/register` tetap punya akses walaupun rutenya ditutup. Diharapkan: akun-akun itu teridentifikasi dan dinonaktifkan (Task 1.1, langkah audit).
2. **Berkas lama di `storage/app/public`** (nama berspasi seperti `FOTO RESMI--compressed_….jpg`, SVG yang sudah terlanjur diunggah) tetap harus bisa dibuka dengan aman setelah aturan upload diperketat. Diharapkan: tetap tersaji, dan SVG dikirim sebagai attachment dengan `CSP: sandbox` (tes di Task 1.4).
3. **Carbon 3** (datang di Laravel 11) mengubah `diffIn*` menjadi float dan bertanda, sehingga statistik umur (`avg_age()`, `Recipient::getAge()`) bisa berubah diam-diam. Diharapkan: angka sama seperti di Laravel 9 (tes di Task 0.3, dijaga di Task 2.2).
4. **Skema produksi berbeda dari migrasi** karena migrasi diedit di tempat, sehingga `migrate` saat deploy gagal atau mengubah data. Diharapkan: diff skema dan `migrate --pretend` ditinjau sebelum deploy (Task 0.2, Task 1.6).
5. **TLS diakhiri di reverse proxy**: cookie `secure` + `isSecure()` false menyebabkan login berputar dan HSTS tidak terkirim. Diharapkan: `TrustProxies` dikonfigurasi lewat env dan dites (Task 4.1).

---

## Fase 0 — Pengecekan & jaring pengaman (produksi tidak disentuh)

### Task 0.1: Inventaris produksi

**Files:**
- Create: `docs/keamanan/inventaris-produksi.md` (tanpa rahasia)

- [ ] **Step 1:** Tanyakan ke pengguna, lalu isi tabel: host/OS, web server (Apache atau Nginx — menentukan apakah aturan `public/.htaccess` berlaku), versi PHP + ekstensi (`gd`, `imagick`, `intl`, `pdo_mysql`), cara deploy (git pull/FTP/lainnya), branch/commit yang sedang live, keberadaan reverse proxy/TLS terminator, jadwal backup DB + `storage/`, dan versi MySQL produksi.
- [ ] **Step 2:** Dengan izin pengguna, ambil header produksi: `curl -sI https://siperak.bontangkota.go.id/login`. Catat HSTS/CSP/`Set-Cookie` dan status `GET /register` serta `GET /table` (hanya kode status; jangan simpan body).
- [ ] **Step 3:** Keputusan yang dicatat: versi PHP target produksi (≥ 8.3 wajib untuk Laravel 13). Kalau server belum bisa naik PHP, Fase 2 berhenti di Laravel 12 (PHP ^8.2) dan hal itu dicatat sebagai risiko.
- [ ] **Step 4:** Commit `docs: inventaris produksi siperak`.

### Task 0.2: DB lokal terisolasi + diff skema

**Files:**
- Modify: `.env` (lokal, tidak di-commit): `DB_HOST=127.0.0.1`, `DB_DATABASE=siperak`, `DB_USERNAME=root`, `DB_PASSWORD=`
- Modify: `phpunit.xml`: `<env name="DB_DATABASE" value="siperak_test"/>`, `<env name="DB_HOST" value="127.0.0.1"/>`, `<env name="DB_USERNAME" value="root"/>`, `<env name="DB_PASSWORD" value=""/>`
- Create: `docs/keamanan/diff-skema.md`

- [ ] **Step 1:** Ganti PHP Laragon ke 8.2.29 lewat tray (Laravel 9 tidak mendukung 8.4; notice Deprecated merusak header di Apache). Verifikasi: `php -v` → 8.2.29.
- [ ] **Step 2:** `mysql -u root -e "CREATE DATABASE siperak; CREATE DATABASE siperak_test;"` lalu `php artisan migrate --seed`. Expected: semua migrasi dan seeder sukses, dan `https://arasih.test/login` tampil tanpa notice.
- [ ] **Step 3:** Minta pengguna menjalankan `mysqldump --no-data` dari produksi (atau mengizinkan Anda menjalankannya dengan user read-only). Bandingkan dengan `mysqldump --no-data -u root siperak`, lalu tulis perbedaannya (tabel/kolom/enum/index) di `diff-skema.md`. Setiap perbedaan diselesaikan dengan **migrasi baru**, bukan dengan mengedit migrasi lama.
- [ ] **Step 4:** Commit `test: pakai DB lokal siperak_test untuk phpunit` (hanya `phpunit.xml` + `docs/`).

### Task 0.3: Tes karakterisasi (jaring pengaman upgrade)

Tes ini harus hijau di Laravel 9 sekarang, dan tetap hijau di setiap langkah Fase 2. Semua memakai `RefreshDatabase` + factory yang sudah ada (`UserFactory`, `RecipientFactory`, `RtFactory`, …) dan `RoleSeeder`.

**Files:**
- Modify: `tests/Feature/ExampleTest.php` → `test_root_redirects_guest_to_login`: `get('/')` → `assertRedirect(route('login'))` (dengan mengikuti redirect `home2`).
- Create: `tests/Feature/Security/StorageAccessTest.php`
- Create: `tests/Feature/Security/DocumentRoutesTest.php`
- Create: `tests/Feature/Security/SecurityHeadersTest.php`
- Create: `tests/Feature/Security/DatabaseErrorTest.php`
- Create: `tests/Feature/Access/RoleAccessTest.php`
- Create: `tests/Feature/Access/RecipientScopeTest.php`
- Create: `tests/Feature/Qr/QrCardTest.php`
- Create: `tests/Feature/Qr/DeliveryScanTest.php`
- Create: `tests/Unit/AgeStatsTest.php`
- Create: `tests/Concerns/ActsAsRole.php` — trait `actingAsRole(int $roleId, array $attrs = []): User`

- [ ] **Step 1: StorageAccessTest** (pakai `Storage::fake('public')`, isi `documents/a.pdf`, `logo/logo-bontang.png`, `foto_penerima/FOTO RESMI--x.jpg`):
  - `guest_is_redirected_to_login_for_private_file` → `get('/storage/documents/a.pdf')->assertRedirect(route('login'))`
  - `logo_is_public` → 200, `Cache-Control` berisi `public`
  - `valid_signed_url_serves_file` → `get(berkas_url('documents/a.pdf'))->assertOk()`
  - `tampered_or_expired_signature_is_rejected` → redirect ke login
  - `path_traversal_returns_404` → `/storage/logo/../documents/a.pdf` → 404
  - `logged_in_user_gets_private_no_store` → 200, `Cache-Control` berisi `private` dan `no-store`
  - `filename_with_spaces_is_served` → `/storage/foto_penerima/FOTO%20RESMI--x.jpg` 200 untuk user login
- [ ] **Step 2: DocumentRoutesTest** — guest ke `api/documents`, `documents/view/x`, `documents/download/x` → redirect login. User login + dokumen ada → `documents/view/{nomor}` 200 dengan `Content-Type` dari berkas.
- [ ] **Step 3: SecurityHeadersTest** — `get('https://arasih.test/login')`: ada `Strict-Transport-Security`, `Content-Security-Policy` (berisi `frame-ancestors 'self'` dan `https://www.google.com`), `Referrer-Policy: strict-origin-when-cross-origin`, `X-Frame-Options: SAMEORIGIN`. Lewat `http://` tidak ada HSTS. Cookie `XSRF-TOKEN` dan sesi `isSecure() === true`. Dengan `config(['app.csp_report_only' => true])` header-nya berganti menjadi `-Report-Only`.
- [ ] **Step 4: DatabaseErrorTest** — `app()['env'] = 'production'`, `config(['app.debug' => false])`, dan rute uji yang melempar `QueryException`. HTML: status 500, `assertSee('Terjadi gangguan pada basis data')`, `assertDontSee('SQLSTATE')`. JSON (`getJson`): `{"success": false}` dengan status 500.
- [ ] **Step 5: RoleAccessTest** — data provider role 1..8: `GET /pokmases` dan `GET /users` → 200 untuk 1, 3, 4, dan 403 untuk sisanya. `POST /update-status` → diizinkan untuk 1, 3, 6.
- [ ] **Step 6: RecipientScopeTest** — dua kecamatan, masing-masing satu penerima terverifikasi. Role 5 dengan `rt_id` di kecamatan A hanya melihat penerima A di `GET /recipients` (`assertViewHas('penerima', fn ($p) => $p->pluck('id')->all() === [$a->id])`). Role 6 hanya melihat kelurahannya. Role 8 → `penerima === false`.
- [ ] **Step 7: QrCardTest** — admin `GET /recipients/qr/{slug}` → 200, `Content-Type: application/pdf`, body diawali `%PDF`. Slug tak dikenal → 404.
- [ ] **Step 8: DeliveryScanTest** — role 8 `GET /penerima/{slug}` → 200 dengan view `deliveries.create`. Role 3 → redirect ke `recipients.profil`. Guest → redirect login.
- [ ] **Step 9: AgeStatsTest** — penerima ber-`bd` tetap (mis. 1950-06-15, 1980-01-01) dengan `Carbon::setTestNow('2026-11-12')`. `avg_age()` dan `getAge()` harus sama dengan nilai yang dihitung di Laravel 9 (catat angka aktualnya saat tes pertama kali dijalankan, lalu pakai sebagai ekspektasi).
- [ ] **Step 10:** `php artisan test` → semua hijau di Laravel 9. Tes yang gagal karena bug lama ditandai `markTestIncomplete` dengan alasan, lalu dikerjakan di Fase 1.
- [ ] **Step 11:** Commit `test: tes karakterisasi keamanan, akses role, QR`.

---

## Fase 1 — Tutup celah aktif di Laravel 9 (deploy segera)

### Task 1.1: Tutup pendaftaran publik

**Keputusan pengguna (wajib sebelum mulai):** (a) hapus `register` sepenuhnya; akun dibuat admin lewat `users` (direkomendasikan, karena `UserController` sudah ada), atau (b) tetap buka dengan role baru "menunggu persetujuan" tanpa akses data.

**Files:**
- Modify: `routes/auth.php` (hapus rute `register`)
- Delete: `app/Http/Controllers/Auth/RegisteredUserController.php`, `resources/views/auth/register.blade.php` (opsi a)
- Delete: `tests/Feature/Auth/RegistrationTest.php` (opsi a; diganti tes di bawah)
- Test: `tests/Feature/Security/RegistrationClosedTest.php`

- [ ] **Step 1: Tes gagal** — `get('/register')->assertNotFound()`; `post('/register', [...data valid...])->assertNotFound()` dan `assertDatabaseCount('users', 0)`.
- [ ] **Step 2:** `php artisan test --filter=RegistrationClosedTest` → FAIL (200/302).
- [ ] **Step 3:** Terapkan opsi yang dipilih. Hapus tautan "Register" dari layout login bila ada.
- [ ] **Step 4:** Tes → PASS, lalu jalankan seluruh suite.
- [ ] **Step 5: Audit akun (oleh pengguna di produksi, jangan dari mesin dev):** `SELECT id, created_at, role_id FROM users WHERE role_id = 2 ORDER BY created_at;`. Pengguna menilai mana yang bukan akun walikota yang sah, lalu menonaktifkannya (reset password / hapus). Jangan menyalin email atau nama ke catatan.
- [ ] **Step 6:** Commit `keamanan: tutup pendaftaran akun publik`.

### Task 1.2: Rute dev & JSON publik

**Files:**
- Modify: `routes/web.php`
- Test: `tests/Feature/Security/PublicRoutesTest.php`

- [ ] **Step 1:** Cek pemakaian tiap rute: `grep -rn "route('map')\|route('form')\|route('scan')\|route('datatable')\|route('calendar')\|route('dash')\|route('form2')\|/scan\|fetch-penerima\|fetch-menu\|api/fetch-\|api.pokmas" resources/views`. Rute yang ditautkan dari sidebar dipindah ke grup `auth`; sisanya dihapus.
- [ ] **Step 2: Tes gagal** — data provider `['/table', '/map', '/form', '/calendar', '/dash', '/form2', '/api/pokmas', '/fetch-penerima', '/fetch-menu']`: guest → `assertStatus` 302 ke login atau 404. `post('/api/fetch-kelurahan')` dan `post('/api/fetch-rt')` sebagai guest → 302/419/404, bukan 200.
- [ ] **Step 3:** Hapus `/table`, `/form`, `/form2`, `/calendar`, `/dash` (dan `/map` bila tidak ditautkan). Pindahkan `scan` (bila dipakai juru antar), `fetch-*`, `api/pokmas`, `api/fetch-kelurahan`, `api/fetch-rt` ke grup `auth`.
- [ ] **Step 4:** Tes → PASS, seluruh suite hijau.
- [ ] **Step 5:** Commit `keamanan: hapus rute dev, rute JSON wajib login`.

### Task 1.3: Otorisasi per aksi (Policy)

**Keputusan pengguna (wajib):** setujui atau koreksi matriks berikut, yang diturunkan dari cek `role_id` yang sudah ada dan dari sidebar:

| Resource | view | create/update | delete | catatan |
|---|---|---|---|---|
| Recipient | 1–4, 7 (semua terverifikasi); 5 kecamatannya; 6 kelurahannya | 1, 3, 4, 5, 6 (dalam wilayahnya) | 1, 3 | `upStatVerif`: 1, 5 |
| Delivery | 1–4, 7, 8 | 7, 8 | 1, 3 | |
| Menu | 1–4, 7 | 7 (pokmas miliknya), 1, 3 | 1, 3, 7 (miliknya) | |
| Document, Anggota | 1–4 | 1, 3, 4 | 1, 3 | |

**Files:**
- Create: `app/Policies/RecipientPolicy.php`, `DeliveryPolicy.php`, `MenuPolicy.php`, `DocumentPolicy.php`, `AnggotaPolicy.php` — metode `viewAny, view, create, update, delete(User $user, Model $m): bool`
- Create: `app/Support/Wilayah.php` — `Wilayah::mencakup(User $user, Recipient $r): bool` (kecamatan/kelurahan user vs `Rts.Kelurahan` penerima), dipakai policy dan menggantikan `getByKecamatan/getByKelurahan`
- Modify: `app/Providers/AuthServiceProvider.php` (`$policies`)
- Modify: controller terkait: `$this->authorize(...)` di tiap aksi (`destroy` memakai `Recipient::where('slug', …)->firstOrFail()` lalu `authorize('delete', $rec)`)
- Test: `tests/Feature/Access/PolicyMatrixTest.php`

- [ ] **Step 1: Tes gagal** — data provider dari matriks yang disetujui: untuk tiap (resource, aksi, role) ditegaskan 2xx/3xx untuk role yang diizinkan dan 403 untuk sisanya. Kasus wajib: role 7 `DELETE /recipients/{slug}` → 403 dan record masih ada; role 5 `PUT /recipients/{slug}` untuk penerima kecamatan lain → 403.
- [ ] **Step 2:** Jalankan → FAIL.
- [ ] **Step 3:** Implementasikan policy + `authorize`. `RoleMiddleware` tetap dipakai untuk pengecekan kasar di rute.
- [ ] **Step 4:** Tes → PASS, seluruh suite hijau (RecipientScopeTest harus tetap sama).
- [ ] **Step 5:** Commit `keamanan: policy per aksi untuk penerima, pengantaran, menu, dokumen, anggota`.

### Task 1.4: Upload aman

**Files:**
- Create: `app/Support/Unggahan.php` — `Unggahan::simpan(UploadedFile $f, string $folder): string` (nama `Str::uuid().'.'.$f->extension()`, ekstensi hasil tebakan isi file, bukan dari klien; mengembalikan path relatif)
- Modify: `RecipientController` (store/update), `DeliveryController`, `MenuController`, `DocumentController` (store/update) agar memakai `Unggahan::simpan`
- Modify: `app/Http/Requests/UpdateRecipientRequest.php`, aturan validasi di `RecipientController@store` → `image|mimes:jpg,jpeg,png,webp|max:5120` (tanpa `svg`, `tiff`, `bmp`)
- Modify: `app/Http/Controllers/StorageController.php` — header `Content-Security-Policy: sandbox` di semua respons berkas, dan `Content-Disposition: attachment` untuk tipe selain `image/jpeg|png|webp|gif` dan `application/pdf`
- Test: `tests/Feature/Security/UploadTest.php`

- [ ] **Step 1: Tes gagal:**
  - `svg_photo_is_rejected` → `UploadedFile::fake()->create('x.svg', 1, 'image/svg+xml')` → error validasi `foto_penerima`
  - `two_documents_with_same_name_do_not_overwrite` → dua kali store `nama_berkas` sama → dua file berbeda di `Storage::disk('public')->files('documents')`
  - `stored_name_ignores_client_name` → upload `../../evil.php.jpg` → path tersimpan cocok `/^documents\/[0-9a-f-]{36}\.(jpg|jpeg|pdf)$/`
  - `legacy_svg_is_served_as_attachment_with_sandbox` → berkas `foto_penerima/lama.svg` di fake disk → `Content-Disposition` attachment, `Content-Security-Policy: sandbox`
- [ ] **Step 2:** Jalankan → FAIL.
- [ ] **Step 3:** Implementasi.
- [ ] **Step 4:** Tes → PASS, seluruh suite hijau.
- [ ] **Step 5:** Commit `keamanan: nama berkas acak, tolak SVG, sajikan berkas dalam sandbox`.

### Task 1.5: Patch dependensi dalam batas Laravel 9

**Files:** Modify: `composer.json` (`barryvdh/laravel-dompdf: ^3.1`), `composer.lock`

- [ ] **Step 1:** Klaim `composer.json`/`composer.lock` di papan koordinasi.
- [ ] **Step 2:** `composer require barryvdh/laravel-dompdf:^3.1 -W`, lalu `composer update -W` (minor/patch saja; constraint Laravel tetap ^9).
- [ ] **Step 3:** `composer audit --locked`. Expected: advisory dompdf, guzzle, psr7, commonmark, symfony/*, carbon, flysystem, psysh hilang. Yang tersisa hanya `laravel/framework` (butuh ≥10.50.4) dan mungkin paket dev. Catat sisanya.
- [ ] **Step 4:** `php artisan test` hijau, ditambah cek manual cetak kartu QR (PDF tampil, QR terbaca kamera ponsel).
- [ ] **Step 5:** Commit `deps: patch keamanan dalam Laravel 9 (dompdf 3, guzzle, symfony, commonmark)`.

### Task 1.6: Deploy Fase 1

- [ ] **Step 1:** Rebase `a/keamanan-f1-f5` ke `master`, seluruh suite hijau, lalu `git fetch . a/keamanan-f1-f5:master`.
- [ ] **Step 2 (pengguna/operator):** Backup DB + `storage/app/public` produksi, dan pastikan restore-nya bisa jalan.
- [ ] **Step 3:** Di produksi, set `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, `CSP_REPORT_ONLY=true`. Jalankan `php artisan migrate --pretend` dan tinjau hasilnya terhadap `diff-skema.md` sebelum `migrate`. Lalu `php artisan optimize:clear && php artisan optimize`.
- [ ] **Step 4:** Verifikasi produksi: `curl -sI …/login` (HSTS, CSP-Report-Only, cookie `secure`). `/register` → 404. `/table` → 404. `/storage/foto_ktp/x.jpg` tanpa login → 302 ke login. Bila web server Nginx, tambahkan `location ^~ /storage/ { try_files /index.php?$query_string; }` (atau yang setara) dan uji ulang.
- [ ] **Step 5:** Setelah 2–3 hari tanpa pelanggaran CSP di konsol (cek halaman peta, dashboard, DataTables, login + reCAPTCHA, pemindai QR), set `CSP_REPORT_ONLY=false`.
- [ ] **Step 6:** Catat kerja + tandai baris papan koordinasi selesai.

---

## Fase 2 — Upgrade framework 9 → 13

Pola tiap major (Task 2.1–2.4): (1) `composer why-not laravel/framework ^N` untuk mencari paket penghambat; (2) ubah constraint di bawah; (3) `composer update -W`; (4) terapkan perubahan wajib dari panduan resmi `https://laravel.com/docs/N.x/upgrade` (hanya bagian berdampak *High/Medium* yang relevan dengan kode ini); (5) `php artisan optimize:clear && php artisan test`; (6) smoke test manual (Lampiran A); (7) commit `upgrade: laravel N`. Jangan pindah ke skeleton aplikasi baru (`bootstrap/app.php` gaya Laravel 11), karena struktur lama tetap didukung sampai Laravel 13.

### Task 2.0: Ganti simple-qrcode dengan bacon-qr-code ^3

**Files:**
- Modify: `composer.json` (hapus `simplesoftwareio/simple-qrcode`, tambah `bacon/bacon-qr-code: ^3.0`)
- Modify: `app/Helpers.php` — `qr_png()` tetap dengan signature yang sama; hapus `QrIt()` (tidak dipakai) dan `use SimpleSoftwareIO\…`
- Modify: `app/Http/Controllers/RecipientController.php` (hapus `use SimpleSoftwareIO\QrCode\Facades\QrCode`), `config/app.php` (alias `QrCode` bila ada)
- Test: `tests/Unit/QrPngTest.php`

- [ ] **Step 1: Tes** — `qr_png('https://contoh.test/penerima/abc', 400)`: diawali `"\x89PNG"`, `getimagesizefromstring` = 400×400. Dengan logo fixture: tetap 400×400. QrCardTest tetap hijau.
- [ ] **Step 2:** `grep -rn "QrCode::\|SimpleSoftwareIO\|QrIt(" app resources config` → harus kosong setelah perubahan (kecuali `* copy.php`, yang dihapus bersama).
- [ ] **Step 3:** Ganti paket; `qr_png()` memakai `BaconQrCode\Encoder\Encoder::encode()` (cek signature di bacon 3 dan sesuaikan bila berubah).
- [ ] **Step 4:** Seluruh suite hijau. Decode satu PNG hasil dengan pembaca QR (ponsel) → URL `/penerima/{slug}`.
- [ ] **Step 5:** Commit `deps: ganti simple-qrcode (tak terawat) dengan bacon-qr-code 3`.

### Task 2.1: Laravel 10 (menutup advisory critical)

- [ ] Constraint: `php ^8.1`, `laravel/framework ^10.50.4`, `laravel/sanctum ^3.3`, `yajra/laravel-datatables-oracle ^10`, `laravel/tinker ^2.9`, `nunomaduro/collision ^7`, `spatie/laravel-ignition ^2`, `phpunit/phpunit ^10.5`. Hapus `laravel/breeze` (scaffold sudah dipublikasikan) dan `laravel/sail` bila tidak dipakai.
- [ ] Perubahan kode yang diketahui: `Kernel::$routeMiddleware` → `$middlewareAliases`; `phpunit.xml` dimigrasi (`vendor/bin/phpunit --migrate-configuration`); `minimum-stability` tetap `stable`.
- [ ] `composer audit --locked`: advisory critical TokenGuard hilang.
- [ ] Tes hijau + Lampiran A → commit.

### Task 2.2: Laravel 11

- [ ] Constraint: `php ^8.2`, `laravel/framework ^11`, `laravel/sanctum ^4`, `yajra/laravel-datatables-oracle ^11`, `nunomaduro/collision ^8`, `phpunit/phpunit ^11`. Ganti PHP Laragon ke 8.4.7.
- [ ] Carbon 3: jalankan `AgeStatsTest`. Bila gagal, perbaiki `avg_age()`/`getAge()` (`(int) floor(abs(...))` atau `->age`) sampai angkanya sama dengan baseline.
- [ ] Tes hijau + Lampiran A → commit.

### Task 2.3: Laravel 12

- [ ] Constraint: `laravel/framework ^12`, `yajra/laravel-datatables-oracle ^12`. Tes hijau + Lampiran A → commit.

### Task 2.4: Laravel 13

- [ ] Prasyarat: PHP produksi ≥ 8.3 (dari Task 0.1). Kalau belum, berhenti di Task 2.3 dan catat.
- [ ] Constraint: `php ^8.3`, `laravel/framework ^13`, `yajra/laravel-datatables-oracle ^13`, `spatie/laravel-ignition ^2.13` (dev; butuh PHP 8.4, hapus bila PHP lokal < 8.4).
- [ ] `composer audit --locked` → tanpa high/critical. Tes hijau + Lampiran A → commit.
- [ ] Deploy (ulangi Task 1.6 Step 2–4, tanpa langkah CSP).

---

## Fase 3 — Frontend

### Task 3.1: Paket npm

**Files:** Modify: `package.json`, `package-lock.json`

- [ ] Hapus dependensi yang tidak diimpor `resources/js` (cek `html5-qrcode`, `qr-scanner`, `animate.css` dengan `grep -rn` di `resources/js resources/views`). Naikkan `axios` ke ^1 terbaru, dan `vite` + `laravel-vite-plugin` ke pasangan terbaru yang kompatibel.
- [ ] `npm audit --omit=dev` → 0 high/critical. `npm run build` sukses, dan halaman login tampil dengan CSS/JS dari `public/build`.
- [ ] Commit `deps(js): axios 1, vite terbaru`.

### Task 3.2: Library CDN → self-host + versi seragam

**Keputusan pengguna:** self-host di `public/vendor/` (direkomendasikan; CSP bisa dipersempit ke `'self'`) atau tetap CDN dengan pin versi + SRI.

**Files:**
- Create: `public/vendor/{jquery,bootstrap,leaflet,datatables,apexcharts,sweetalert2,highcharts}/…`
- Modify: view yang memuat CDN (lihat `grep -rn "unpkg.com\|cdn.jsdelivr\|code.jquery\|cdn.datatables\|ajax.googleapis\|code.highcharts" resources/views`)
- Modify: `app/Http/Middleware/SecurityHeaders.php` (hapus host CDN yang tidak lagi dipakai)

- [ ] Satukan versi: jQuery 3.7.x, Bootstrap 5.3.x, Leaflet 1.9.x, DataTables versi terbaru **dalam major 1.x** (2.x mengubah API dan dikerjakan terpisah bila perlu), plus apexcharts/sweetalert2 dengan versi persis.
- [ ] Hapus view mati (`* copy.php`, `dashboard2lama.blade.php`, `aplikasi/form.blade copy.php`) setelah dipastikan tidak dirujuk.
- [ ] SecurityHeadersTest diperbarui: `script-src` tidak lagi memuat host yang dihapus.
- [ ] Lampiran A + cek konsol browser tanpa pelanggaran CSP → commit.

### Task 3.3: Library bawaan template `public/admin/vendors`

- [ ] `npx retire --path public/admin --outputformat json > docs/keamanan/retire-admin.json` (jalankan dari luar folder proyek atau via `npx` ke scratchpad).
- [ ] Ganti file library yang rentan dengan versi terbaru di major yang sama. Lampiran A → commit.

---

## Fase 4 — Server & operasional

### Task 4.1: Konfigurasi produksi

**Files:**
- Modify: `app/Http/Middleware/TrustProxies.php` — `$proxies = env('TRUSTED_PROXIES')` (dipisah koma), header default
- Modify: `.env.example` (`TRUSTED_PROXIES=`, `LOG_LEVEL=warning`)
- Test: `tests/Feature/Security/TrustedProxyTest.php` — dengan `TRUSTED_PROXIES=10.0.0.1`, request dari `REMOTE_ADDR=10.0.0.1` dengan `X-Forwarded-Proto: https` mendapat HSTS dan cookie `secure`. Dari IP lain tanpa TLS: tanpa HSTS.

- [ ] Tes gagal → implementasi → tes hijau → commit.
- [ ] Checklist server (operator): `expose_php=Off`, `display_errors=Off`, docroot = `public/`, `storage/` dan `bootstrap/cache` writable hanya oleh user web, TLS ≥ 1.2, `APP_KEY` unik di produksi, cron/queue bila ada.

### Task 4.2: Basis data & kredensial

- [ ] Mesin dev tidak lagi memakai DB produksi (dikunci oleh Task 0.2). **Keputusan pengguna:** ganti password user DB produksi `siperak`, karena kredensialnya pernah tersimpan di `.env` mesin dev (direkomendasikan), dan batasi user itu ke host aplikasi saja.
- [ ] User DB aplikasi hanya punya hak `SELECT/INSERT/UPDATE/DELETE` pada skema `siperak`. Migrasi dijalankan dengan user terpisah saat deploy.

### Task 4.3: Pemeliharaan berkelanjutan

- [ ] Aktifkan Dependabot (composer + npm) di repo `YubI996/siperak` lewat `.github/dependabot.yml` (mingguan), atau jadwalkan `composer audit && npm audit --omit=dev` bulanan di catatan kerja.
- [ ] Tambahkan `composer audit --locked` dan `php artisan test` ke checklist deploy di `CLAUDE.md`.

---

## Lampiran A — Smoke test manual per rilis

Login (dengan reCAPTCHA) → dashboard (grafik tampil) → daftar penerima (DataTables, filter kecamatan) → tambah penerima dengan foto → foto tampil → cetak kartu QR (PDF, QR terbaca ponsel) → login sebagai juru antar → pindai QR → catat pengantaran dengan foto → menu (foto tampil) → dokumen (unggah, lihat, unduh) → peta (tile tampil) → logout. Konsol browser: tanpa error JS dan tanpa pelanggaran CSP.

# SABANA — Ringkasan Menyeluruh

Dokumen ini adalah jawaban atas seluruh pertanyaan yang dibahas selama sesi
audit dan refactor: keamanan (OWASP Top 10), bug, refactor P0–P2, piramida
pengujian, cakupan E2E per fitur & role, serta evaluasi UI/UX, WCAG, SEO,
dan tampilan mobile/desktop.

| Info | Isi |
|---|---|
| Aplikasi | SABANA — Sistem Informasi Bantuan Sosial Kalimantan Selatan |
| Stack | Laravel 13 (Octane/FrankenPHP), Vue 3 + TypeScript, PostgreSQL, Redis, Elasticsearch, FastAPI (OCR/NLP) |
| Status | Semua fase P0–P2 selesai dan ter-commit; working tree bersih |

---

## 1. Keamanan — Pemetaan OWASP Top 10 (2021)

### A01:2021 — Broken Access Control

| Temuan | Dampak | Status |
|---|---|---|
| IDOR pengajuan warga: `show`/`showById`/`update`/`downloadReceipt` tidak memeriksa pemilik | Warga mana pun bisa membaca/mengubah/mengunduh pengajuan warga lain | ✅ Diperbaiki — semua query submission warga kini discope `citizen_id`, objek orang lain membalas 404 |
| BFLA admin: verifikasi, penyaluran, dashboard, evaluasi, 9 laporan PDF, data warga, akun admin tanpa scope wilayah | Admin desa bisa menyetujui/menyalurkan/mengunduh laporan se-provinsi | ✅ Diperbaiki — satu kelas `AdminRegionScope` ditegakkan di semua jalur itu + `ensureSameRegion` pada kelola akun |
| Kebocoran PII `GET /auth/prefill-registration?nik=` tanpa autentikasi | Enumerasi nama, KK, dan WhatsApp dari NIK mana pun | ✅ Diperbaiki — endpoint hanya mengembalikan NIK + nomor WA ter-mask |
| Pre-hijack akun: re-registrasi pasca-OTP kedaluwarsa menimpa WA/PIN/nama/KK | Pengambilan alih identitas sebelum verifikasi | ✅ Diperbaiki — re-register wajib mencocokkan KK + nama; identitas tidak pernah ditimpa |

### A02:2021 — Cryptographic Failures

| Temuan | Status |
|---|---|
| PIN warga & password admin disimpan bcrypt (`Hash::make`/`Hash::check`) | ✅ Sudah benar sejak awal |
| OTP disimpan sebagai hash dengan masa berlaku + cooldown | ✅ Sudah benar |
| Password demo `AdminSeeder` diketahui publik | ⚠️ Dimigasi: wajib dari `ADMIN_INITIAL_PASSWORD` di production (fail-fast), fallback hanya development; password tidak lagi dicetak ke log. **Sisa risiko:** fallback development tetap ada demi kenyamanan lokal |
| Token sesi di `localStorage` frontend | ⚠️ **Belum diperbaiki** — risiko pencurian token bila ada XSS. Mitigasi saat ini: CSP ketat + bebas `v-html`. Langkah lanjutan yang disarankan: cookie `HttpOnly` + CSRF, atau token umur pendek + refresh rotation |

### A03:2021 — Injection

| Temuan | Status |
|---|---|
| `orderByRaw` menyisipkan ID hasil cache ke string SQL di daftar verifikasi | ✅ Diperbaiki — placeholder terparameterisasi, ID divalidasi `Str::isUuid()`, scope wilayah diterapkan ulang pada hasil cache |
| Pencarian warga fallback memakai `LIKE` (MySQL-ism) | ✅ Diperbaiki — PostgreSQL `ilike` dengan scope wilayah |

### A04:2021 — Insecure Design

| Temuan | Status |
|---|---|
| Race condition kuota: `count()` tanpa lock saat approve | ✅ Diperbaiki — baris program dikunci (`lockForUpdate`) sebelum hitung; dibuktikan test concurrency dua proses |
| Definisi kuota berbeda antara submit (`ACTIVE_STATUSES`) dan approve (`QUOTA_STATUSES`) | ✅ Disatukan ke satu definisi `QUOTA_STATUSES` |
| Upload hanya divalidasi ukuran | ✅ MIME JPG/PNG/PDF + batas 2MB di FormRequest dan di handler storage |
| Wilayah pengajuan hanya dicek panjang string | ✅ Dicek keberadaan + konsistensi hierarki (kabupaten → kecamatan → desa) |
| Rate limiting tidak merata | ✅ Submit, registrasi/prefill, lupa/reset PIN, penyaluran, verifikasi, laporan, reset kartu PIN kini terjadwal throttle |

### A05:2021 — Security Misconfiguration

| Temuan | Status |
|---|---|
| `APP_DEBUG=true` sebagai default `.env.example` | ✅ Diubah ke `false` |
| DomPDF `isPhpEnabled=true` pada 9 laporan | ✅ Dimatikan |
| CORS ML service `allow_origins=["*"]` | ✅ Dibatasi `ALLOWED_ORIGINS`, method & header spesifik |
| Default token ML `"sabana-local-token"` | ✅ OCR, NLP, dan `AiAnalysisService` menolak start di production tanpa token non-default |
| Header keamanan respons frontend | ✅ CSP, `X-Content-Type-Options`, `X-Frame-Options DENY`, `Referrer-Policy`, `Permissions-Policy`, HSTS terpasang di Nginx |
| **Sisa:** CSP hanya di frontend Nginx; header untuk respons API JSON belum diseragamkan di backend | ⚠️ Rencana lanjutan |

### A06:2021 — Vulnerable and Outdated Components

| Temuan | Status |
|---|---|
| 96 advisory Composer (termasuk critical di framework) | ✅ `composer update`: framework 13.5 → 13.46, audit kini **bersih** |
| 22 kerentanan NPM (1 critical, 13 high) | ✅ `npm audit fix`: high/critical bersih, tersisa 7 moderate di tooling dev |
| Gerbang CI | ✅ `composer audit --locked` dan `npm audit --audit-level=high` wajib lulus; Dependabot mingguan untuk npm/composer/pip/GitHub Actions |

### A07:2021 — Identification and Authentication Failures

| Temuan | Status |
|---|---|
| Brute force PIN 6 digit | ✅ Rate limit per NIK + per IP di service; throttle route untuk lupa/reset PIN |
| Reset PIN/password oleh admin mengembalikan plaintext | ✅ PIN baru hanya dikirim via WhatsApp ke pemilik; reset password admin dibatasi hierarki role **dan** wilayah yang sama |
| Dead code cek `trashed()` saat login admin | ✅ Dihapus secara aman: login memakai pencarian ketat sehingga akun terhapus mendapat pesan generik yang sama dengan NIK salah (mencegah enumerasi akun) |
| Sesi idle tidak konsisten (warga 3 mnt, admin 30 mnt) | ✅ Diseragamkan **30 menit** + peringatan 60 detik |
| **Sisa:** belum ada MFA untuk akun admin; belum ada lockout progresif selain rate limit | ⚠️ Rencana lanjutan yang disarankan |

### A08:2021 — Software and Data Integrity Failures

| Temuan | Status |
|---|---|
| Satu submission bisa punya banyak disbursement di DB | ✅ Index `unique` + pemeriksaan dalam transaksi berlock |
| Status bebas teks berisiko typo | ✅ Check constraint status submission/evaluasi + foreign key wilayah `evaluation_logs` |
| Skor SMART salah skala bila konfigurasi bobot tidak lengkap | ✅ Dinormalisasi terhadap bobot yang benar-benar diproses; input tanpa data dilewati |
| Mutation testing | ✅ Infection terpasang (lihat Bagian 3) |
| **Sisa:** belum ada verifikasi integritas rantai pasok (signing artefak) | ⚠️ Di luar cakupan saat ini |

### A09:2021 — Security Logging and Monitoring Failures

| Temuan | Status |
|---|---|
| Aksi admin tercatat di `activity_logs`/`citizen_registration_logs` | ✅ Sudah ada sejak awal |
| Health check terjadwal | ✅ `sabana:health-check` per jam (DB, Redis, Elasticsearch, outbox basi, failed jobs) dengan exit code untuk pemantau eksternal |
| Sentry backend + frontend | ✅ Terpasang, **opsional via DSN** (`SENTRY_LARABACK_DSN` / `VITE_SENTRY_DSN`), `send_default_pii=false`. **Sisa:** DSN production belum diisi siapa pun — sampai diisi, error hanya terlihat di log |
| **Sisa:** alerting aktif (pager/on-call), correlation ID per request | ⚠️ Rencana lanjutan |

### A10:2021 — Server-Side Request Forgery (SSRF)

| Temuan | Status |
|---|---|
| Service OCR mengunduh URL gambar dari input | ✅ Whitelist domain publik saja (`res.cloudinary.com`, `storage.googleapis.com`, `s3.amazonaws.com`); `localhost`/host internal **dihapus** dari whitelist |
| Ukuran unduhan hanya dari header `Content-Length` | ✅ Dibatasi byte absolut saat streaming (5MB) |
| OCR/NLP tanpa autentikasi antar-service | ✅ Header `X-Internal-Token` wajib; production fail-fast tanpa token non-default |

### Di luar OWASP Top 10, tetapi sudah dikerjakan

- **Information disclosure**: pesan exception internal tidak lagi dikembalikan (`DomainException` adalah satu-satunya yang boleh tampil; sisanya 500 generik + `report()`); ML service mengembalikan pesan generik.
- **Secret scanning & SAST di CI**: workflow `security.yml` menjalankan gitleaks + CodeQL (JS/TS & Python).
- **Kebocoran sesi antar-test terisolasi**, test hermetic (tidak memanggil Cloudinary asli).

---

## 2. Bug & refactor yang sudah diperbaiki (P0–P2)

Urutan commit di stack branch (dari `main`):

### P0 — Keamanan darurat (`fix/security-hardening-p0`)

- IDOR submission warga, kebocoran PII prefill, pre-hijack registrasi.
- DomPDF `isPhpEnabled` mati, `APP_DEBUG=false`, throttle endpoint sensitif.
- CSP + security headers Nginx; hapus `v-html` terakhir (ikon beranda).
- Update dependensi (Composer 96 advisory → 0; NPM high/critical → 0) + gate audit CI.
- `AdminSeeder`: password dari env, fail-fast di production, tidak dicetak ke log.
- Token internal ML fail-fast di production.

### P1 — Arsitektur (`refactor/architecture-p1`)

- Enum domain: `SubmissionStatus` (termasuk definisi kuota tunggal `quotaValues()`, `activeValues()`, dan peta transisi `allowedTargets()`), `AdminRole`.
- Constraint DB: unique disbursement per submission, check status, FK wilayah evaluasi.
- Pagination riwayat warga di SQL (dulu: seluruh riwayat dimuat ke memori lalu di-`forPage`).
- Queue side-effect menjadi **transactional outbox** untuk jalur utama (submit/update/cancel, verifikasi, penyaluran, evaluasi): event ditulis dalam transaksi domain, processor terjadwal tiap menit dengan retry/backoff. Menyusul: OTP/auth + otomasi program (sudah dimigrasi di sesi P2).
- State machine ditegakkan: `assertCanTransitionTo()` di verifikasi, penyaluran, evaluasi.
- Envelope API disatukan `{success, message, data}` lewat middleware normalisasi, lalu key legacy `status` dihapus langsung dari controller.

### P2 — Testing & observability (`refactor/p2-observability`)

- Test concurrency dua proses asli untuk race kuota (fork + lock baris program lintas koneksi).
- `pytest` untuk ML (24 test) setelah ekstraksi `ocr_utils` murni dan lazy-load EasyOCR.
- Coverage gates CI: backend terukur **70,7%** → gate `--min=68`; frontend **72,9%** statements → gate 70/73/65/55.
- Sentry opsional (backend + frontend), health-check terjadwal.
- Visual regression Playwright (beranda, login, register — Chromium).
- Mutation testing Infection ter-scope: **258 mutant, 258 killed, MSI 100%** untuk enum domain, SMART, region scope, dan history builder.
- E2E diperluas dan test socket yang flaky dibikin hermetic (storage mock, nomor WhatsApp unik per-run, isolasi event outbox per test).

### Bug logika yang ditemukan & diperbaiki sepanjang jalan

- Kuota memakai dua definisi status berbeda (submit vs approve).
- Skor SMART tidak dinormalisasi ulang dan kriteria `cost` bernilai 0 justru terbaik.
- Accessor `submissions_count` menimpa `withCount()` dan cache-nya tidak pernah diinvalidasi (dihapus).
- `Cache::tags()` tidak kompatibel dengan `CACHE_STORE=database` bawaan `.env.example` (default kini `redis`).
- `cancelSubmission` menghapus file Cloudinary di dalam transaksi (kini lewat event outbox `storage.delete`).
- `update()` warga memakai `$request->all()` tanpa FormRequest (kini `UpdateAssistanceRequest` + validasi wilayah/MIME).
- `per_page` riwayat tanpa batas (kini maks. 50, di-service dan di-controller).
- Label form tidak terasosiasi `for/id` (bukan bug fungsi, tetapi bug aksesibilitas — diperbaiki, dan E2E kini mengujinya).
- Path AI-change di `ProgramService` mengirim ID submission sebagai ID evidence (selalu no-op; kini per-evidence yang benar).
- Transisi `completed → revoked` untuk revoke pasca-evaluasi belum terpetakan (ditambahkan eksplisit).
- Test concurrency sempat menggantung karena `lock_timeout` tidak menginterupsi tunggu `transactionid` — pola test yang benar sekarang memakai fork dua proses.

---

## 3. Piramida pengujian — apakah test sudah sesuai ketentuan?

Struktur repositori memang mengikuti piramida modern. Berikut pemetaan persisnya terhadap 4 tingkatan yang dibahas:

### Level 1 — Unit Test (logika, algoritma, modul murni)

- **Backend**: 152 file di `tests/Unit/**` — service, repository, model, request rule,
  job, DTO. Banyak file disusun eksplisit per blok: *boundary, equivalence
  partitioning, edge case, null/empty, happy & sad path* (bukan hanya happy path).
- **Frontend**: spec untuk util (`errorHandler`), composable (termasuk
  `useIdleTimeout` dengan timer palsu), dan service — tanpa DB/render.

Catatan jujur: sebagian test berlabel "Unit" tetap menyentuh database
(`RefreshDatabase`), jadi penamaan foldernya tidak murni 100%.

### Level 2 — Component Test (UI terisolasi)

- ±60 spec `.vue` dengan `@vue/test-utils`: props & rendering, interaksi
  (klik/isi), dan reaktivitas state lokal — termasuk verifikasi bahwa pesan
  modal **di-escape** (bukan `v-html`) dan guard sesi.

### Level 3 — Integration Test (API, database, server)

Di `tests/Feature/**` dan `tests/Feature/Integration/**`, mencakup:

- kontrak/skema JSON dan envelope,
- security & authorization (IDOR warga, scope regional admin, 401/403/404),
- *concurrency* sungguhan: dua proses paralel merebut 1 slot kuota,
- *idempotency*: retry submit dengan key sama hanya membuat 1 submission,
- integritas data & transisi status (pending → validated → completed, dll.),
- rate limiting (429 untuk forgot-pin, login, throttle rute),
- error handling & rollback transaksi,
- constraint DB (unique disbursement, check status, FK wilayah),
- processor outbox (dispatch, retry/backoff, failed permanen).

### Level 4 — E2E (Playwright, browser sungguhan)

**36 test dalam 13 spec**, jalan di Chromium + WebKit + Mobile Chrome +
Mobile Safari (WebKit hanya terverifikasi di CI — di host lokal kekurangan
library sistem). Mencakup autentikasi warga & admin, guard otorisasi,
pengajuan bantuan lengkap, riwayat/kwitansi, revisi, verifikasi admin,
penyaluran, halaman evaluasi, pencarian warga, modal akun/program, unduh
laporan PDF, halaman SPK/aktivitas/profil, form kontak publik, OTP
(salah & benar), aksesibilitas dasar + submit keyboard, dan visual regression.

**Yang belum ada di E2E** (sengaja dicatat, bukan terlupa):

- Role admin selain `super_admin` di browser (`regency_admin`,
  `district_admin`, `village_officer`) — perilaku regionalnya terbukti di
  integration test backend, bukan E2E.
- Registrasi berhasil penuh & reset PIN penuh (butuh mock WhatsApp).
- CRUD program penuh (+banner, close/reopen/duplicate), penyaluran bulk,
  unvalidate/bulk-complete, setujui evaluasi, buat warga oleh admin +
  kartu akses PDF, CRUD akun admin sungguhan, ganti password admin,
  drill-down dashboard kabupaten/kecamatan/desa, ubah profil oleh admin.
- Beberapa halaman baru disentuh smoke test ("bisa dibuka"), bukan alur penuh.

### Di luar piramida (non-fungsional, sesuai catatan ketentuan)

- Performance/concurrency/throughput: `FrankenPHPRobustnessTest` dan test
  infrastruktur Redis/FrankenPHP — sengaja di grup `infrastructure` dan
  di-exclude dari CI harian.
- Mutation testing: Infection (258/258 killed pada scope terpilih), jalan
  mingguan/manual.

### Angka ringkas

| Suite | Hasil terakhir terverifikasi |
|---|---|
| Backend (PHPUnit/Pest) | **1716 passed**, 14 skipped |
| Frontend (Vitest) | **1547 passed**, 1 skipped |
| ML (pytest) | **24 passed** |
| E2E Chromium | **33 passed** (+3 visual terpisah) |
| E2E Mobile Chrome | **30 passed** (sebelum penambahan OTP/evaluasi) |
| Mutation (Infection) | **258/258 killed, MSI 100%** |
| Coverage | Backend 70,7% · Frontend 72,9% statements |

---

## 4. UI/UX — seperti "AI slop"? WCAG? SEO? Mobile & desktop?

### Kesan pertama: campuran

**Halaman publik cenderung template-ish** — emoji sebagai ikon
(🛡️ 🎯 💬), blob gradien dekoratif, kartu kaca, label mikro uppercase
ber-spacing lebar (158 kemunculan pola `tracking-widest`), sudut membulat
besar diulang-ulang, dan copy hero yang generik. Itu ciri khas halaman
template/AI-generated.

**Dashboard warga & portal admin tidak terasa seperti slop**: kontennya
spesifik-domain (NIK, KK, kuota, verifikasi berjenjang), bahasanya bahasa
dinas yang nyata, dan tampilannya utilitarian rapat seperti aplikasi
pemerintah sungguhan. Palet hijau `#1B4332/#2D6A4F` + emas `#D4A373`
konsisten di seluruh aplikasi dan menjadi identitas — bukan gradien ungu
generik.

### WCAG — belum lolos penuh

Sudah baik: `lang="id"`, label form terasosiasi `for/id`, mayoritas gambar
ber-`alt`, form login bisa disubmit penuh via keyboard (teruji E2E).

Belum lolos:

- **Kontras emas `#D4A373` di atas putih hanya 2,26:1** — gagal AA bahkan
  untuk teks besar (butuh 3:1), dipakai 193× sebagai teks (label & harga).
  Warna teks lain aman: `#6B705C` = 5,13:1, `#8B5E3C` = 5,18:1.
- **325 kemunculan teks 8–10px** (`text-[8px]/[9px]/[10px]`) — tidak ada
  angka minimum di WCAG, tetapi tidak terbaca praktis dan menyulitkan zoom 200%.
- **Modal tanpa focus-trap dan tanpa Escape**; `focus-visible` baru 36×
  melawan `outline-none` 109×.
- Sebagian target sentuh kecil (pagination ±28px; ideal ≥44px).

### SEO — belum bagus

- `<title>` generik "SABANA.ID"; **tidak ada** meta description, Open Graph,
  Twitter card, canonical, `robots.txt`, maupun sitemap.
- SPA yang dirender klien: konten halaman publik tidak hadir di HTML awal,
  sehingga crawling lebih lemah daripada halaman ter-render server/prerender.
- Sudah benar: `lang="id"`, meta viewport, favicon.

### Mobile & desktop

- **Desktop**: nyaman — admin/dashboard rapat dan terbaca; keluhannya
  terutama label mirko 8–10px.
- **Mobile**: fungsional — grid runtuh dengan benar, sidebar hamburger
  ber-`aria-expanded`, E2E Mobile Chrome lulus — tetapi teks mikro sulit
  dibaca tanpa pinch-zoom dan sebagian target sentuh kecil.

### Rencana perbaikan UI/UX (urut prioritas)

1. **Token warna teks**: gelapkan emas khusus teks hingga ≥4,5:1; emas
   terang hanya untuk dekorasi/aksen besar.
2. **Lantai ukuran teks**: ≥12px untuk label, ≥14px untuk isi; hapus kelas
   `text-[8px]/[9px]` secara bertahap.
3. **Fokus modal**: trap + Escape + kembalikan fokus; standarisasi
   `focus-visible` tunggal.
4. **SEO dasar**: meta description, OG/Twitter, canonical, `robots.txt`,
   sitemap; pertimbangkan prerender untuk halaman publik.
5. **Audit axe di E2E** (desktop + viewport mobile) dan baseline visual
   untuk viewport mobile.

---

## 5. Sisa pekerjaan yang disarankan (di luar yang sudah selesai)

| Prioritas | Item | Alasan |
|---|---|---|
| Tinggi | Isi DSN Sentry production + alerting eksternal | Sampai diisi, monitoring hanya ada di log server |
| Tinggi | MFA untuk akun admin | Role admin mengakses PII massal; belum ada lapisan kedua |
| Tinggi | Cookie `HttpOnly` untuk sesi web (evaluasi) | Menutup risiko token `localStorage` |
| Sedang | DAST baseline (OWASP ZAP) terjadwal di CI | Melengkapi SAST (CodeQL) + secret scan yang sudah jalan |
| Sedang | E2E role regional + CRUD admin penuh | Menutup celah browser yang dicatat di Bagian 3 |
| Sedang | Perbaikan WCAG Bagian 4 (kontras, teks mikro, fokus modal) | Syarat aksesibilitas layanan publik |
| Sedang | SEO dasar + prerender halaman publik | Visibilitas publik masih lemah |
| Rendah | Perluas scope mutation testing & coverage ratchet | Naikkan MSI/coverage dari modul inti ke service lain secara bertahap |
| Rendah | Migrasi outbox untuk sisa dispatch lama (sudah terdokumentasi) | Konsistensi pola, bukan lubang aktif |

---

*Dokumen ringkasan ini disusun dari audit kode dan seluruh sesi implementasi
P0–P2. Detail temuan per file:baris ada di `docs/ARCHITECTURE.md` dan dokumen
analisis terpisah di `~/.opencode/plan/2026-12-09-sabana-analisis-menyeluruh.md`.*

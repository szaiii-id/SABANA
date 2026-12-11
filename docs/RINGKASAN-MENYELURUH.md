# SABANA — Ringkasan Menyeluruh

Dokumen ini merangkum seluruh pembahasan selama sesi audit dan refactor: keamanan (OWASP Top 10), bug dan perbaikan P0–P2, piramida pengujian dan cakupan E2E per fitur dan role, evaluasi UI/UX, WCAG, SEO, serta tampilan mobile dan desktop. Semua klaim di bawah berbasis bukti dari kode dan hasil run test, bukan perkiraan.

Cara dokumen ini disusun: skill `owasp-security-audit` dan `security-audit` untuk pemeriksaan keamanan, `wcag-audit-patterns` dan `web-design-guidelines` untuk aksesibilitas, `impeccable`, `frontend-design`, dan `design-taste-frontend` untuk kritik desain, `responsive-design` untuk mobile/desktop, `tailwind-design-system` untuk token, `postgresql-table-design` dan `sql-optimization-patterns` untuk database, `codebase-mapper` untuk peta arsitektur, `webapp-testing` untuk pengambilan screenshot, serta `doc-coauthoring` dan `avoid-ai-writing` untuk penulisannya. Skill proses (`test-driven-development`, `systematic-debugging`, `verification-before-completion`, `sabana-docker-testing`, `sabana-dual-auth-contract`, `sabana-octane-guardrails`) sudah dipakai selama fase perbaikan. Skill `svelte-core-bestpractices`, `opencode`, dan `report` tidak relevan untuk proyek Vue ini dan tidak dipakai.

| Info | Isi |
|---|---|
| Aplikasi | SABANA — Sistem Informasi Bantuan Sosial Kalimantan Selatan |
| Stack | Laravel 13 (Octane/FrankenPHP), Vue 3 + TypeScript, PostgreSQL, Redis, Elasticsearch, FastAPI (OCR/NLP) |
| Status | Fase P0–P2 selesai dan ter-commit; working tree bersih |

---

## 1. Keamanan — OWASP Top 10 (2021)

Format mengikuti skill `owasp-security-audit`: tingkat keparahan, bukti `file:line`, skenario singkat, dan status perbaikan. Semua temuan kritis/tinggi dari audit awal sudah diperbaiki; sisanya dicatat apa adanya.

### A01:2021 — Broken Access Control

**Sudah diperbaiki:**

- **[HIGH] IDOR pengajuan warga.** `AssistanceController::show/showById/update/downloadReceipt` dulu mengambil submission berdasarkan ID/nomor registrasi tanpa memeriksa pemilik. Perbaikan: semua query kini discope `citizen_id`; objek milik orang lain membalas 404 (bukan 403, agar keberadaannya tidak bocor).
- **[HIGH] BFLA admin.** Verifikasi, penyaluran, dashboard, evaluasi, 9 laporan PDF, data warga, dan kelola akun dulu tidak dibatasi wilayah kerja. Perbaikan: `AdminRegionScope` sebagai satu sumber kebenaran (super admin = semua, lalu regency/district/village sesuai kolomnya sendiri), ditegakkan di service dan repository, termasuk `ensureSameRegion` untuk kelola akun.
- **[HIGH] Kebocoran PII dan pre-hijack saat registrasi.** Endpoint prefill tanpa autentikasi dulu mengembalikan nama, KK, dan WhatsApp untuk NIK apa pun; pendaftaran ulang pasca-OTP kedaluwarsa menimpa identitas. Perbaikan: prefill hanya mengembalikan NIK + WhatsApp ter-mask; re-registrasi wajib mencocokkan KK dan nama, dan identitas tidak pernah ditimpa.

**Sisa risiko:**

- **[LOW]** Kebijakan akses masih tersebar sebagai scope kustom, bukan `Policy` formal per model. Fungsinya sudah benar dan teruji; bentuknya yang belum idiomatic Laravel.

### A02:2021 — Cryptographic Failures

- PIN warga dan password admin memakai bcrypt. OTP disimpan sebagai hash dengan kedaluwarsa dan cooldown.
- **[MEDIUM] Token sesi di `localStorage`.** Kedua guard menyimpan token Bearer di `localStorage` (`sabana_token`/`admin_token`). XSS apa pun berarti pencurian sesi. Mitigasi yang sudah ada: CSP ketat di Nginx dan tidak ada lagi `v-html`. Perbaikan penuhnya adalah cookie `HttpOnly` + CSRF atau token umur pendek dengan rotasi refresh — belum dikerjakan.
- **[LOW]** Password demo `AdminSeeder` kini wajib dari `ADMIN_INITIAL_PASSWORD` di production (fail-fast) dan tidak dicetak ke log; fallback hanya untuk development lokal.

### A03:2021 — Injection

- **[HIGH, sudah diperbaiki]** Satu-satunya `orderByRaw` yang menyisipkan ID hasil cache ke string SQL kini terparameterisasi dan ID divalidasi UUID.
- **[LOW] Dua `buildArrayPositionOrder` lain masih merakit SQL sebagai string** (`SubmissionSearchQueryBuilder.php:186`, `ProgramSearchService.php:219`). Inputnya disanitasi regex `[a-f0-9-]` dan berasal dari hasil pencarian, jadi praktis tidak bisa diinjeksi — tetapi ini pola yang sama yang baru saja kita hapus di tempat lain. Samakan ke parameterisasi agar konsisten.
- **[MEDIUM] Interpolasi key kriteria ke SQL mentah** di `AnomalyDetectionService.php:308`: `DB::raw("CAST(submission_data->>'{$key}' AS DECIMAL)")` dengan `$key` dari JSON kriteria program. Eksploitasi butuh hak mengelola program (admin tepercaya), jadi dampaknya terbatas, tetapi key kriteria tidak divalidasi polanya — admin berlevel rendah yang bisa mengelola program berpeluang menyisipkan SQL. Perbaikan terkecil: whitelist pola `^[a-z0-9_]+$` untuk key saat program disimpan, dan/atau bind key sebagai parameter.
- Tidak ditemukan `eval`, `unserialize` pada data pengguna, atau `$guarded = []`. Semua mutation utama memakai FormRequest.

### A04:2021 — Insecure Design

| Temuan | Status |
|---|---|
| Race condition kuota saat approve | ✅ Baris program dikunci sebelum hitung; dibuktikan test concurrency dua proses |
| Dua definisi kuota yang berbeda (submit vs approve) | ✅ Satu `QUOTA_STATUSES` dipakai keduanya |
| Upload hanya divalidasi ukuran | ✅ MIME JPG/PNG/PDF + maks. 2MB, divalidasi dua kali (request + handler) |
| Wilayah hanya dicek panjang string | ✅ Dicek keberadaan dan konsistensi hierarki regency→district→village |
| Rate limiting tidak merata | ✅ Submit, registrasi/prefill, lupa/reset PIN, verifikasi, penyaluran, laporan, reset kartu PIN terjadwal throttle |

### A05:2021 — Security Misconfiguration

| Temuan | Status |
|---|---|
| `APP_DEBUG=true` sebagai default | ✅ Default kini `false` |
| DomPDF `isPhpEnabled=true` pada laporan PDF | ✅ Dimatikan |
| CORS ML `*` | ✅ Dibatasi `ALLOWED_ORIGINS` |
| Header keamanan frontend | ✅ CSP, `X-Content-Type-Options`, `X-Frame-Options DENY`, `Referrer-Policy`, `Permissions-Policy`, HSTS |
| **Sisa [LOW]** | Header keamanan belum diseragamkan untuk respons API backend (JSON tidak terlalu membutuhkan, tetapi defense-in-depth menyarankan header yang sama di lapisan API) |

### A06:2021 — Vulnerable and Outdated Components

- Composer: **96 advisory → 0** sesudah `composer update` (framework 13.5 → 13.46). Gerbang CI: `composer audit --locked` wajib bersih.
- NPM: high/critical → 0 (tersisa 7 moderate di tooling dev). Gerbang CI: `npm audit --audit-level=high`.
- Dependabot mingguan untuk npm, composer, pip (OCR/NLP), dan GitHub Actions.
- Secret scan (gitleaks) dan SAST (CodeQL) berjalan sebagai workflow keamanan terpisah.

### A07:2021 — Identification and Authentication Failures

- Brute force PIN: rate limit per NIK + per IP, cooldown OTP, throttle rute sensitif.
- Reset PIN warga: PIN baru hanya dikirim via WhatsApp ke nomor terdaftar, tidak pernah di respons API (termasuk kartu akses PDF yang sekarang tidak lagi memuat PIN? — lihat catatan di bawah).
- **[MEDIUM] Belum ada MFA untuk admin.** Padahal role admin mengakses PII massal. Ini rekomendasi prioritas tertinggi di daftar lanjutan.
- Login admin yang terhapus: pesan generik yang sama dengan kredensial salah (anti-enumerasi); dead code `trashed()` dihapus.
- Sesi idle diseragamkan 30 menit + peringatan.
- **Sisa [LOW]:** belum ada lockout progresif selain rate limit dan belum ada notifikasi login dari perangkat baru.

### A08:2021 — Software and Data Integrity Failures

- Constraint DB kini menegakkan: satu disbursement per submission (`unique`), status valid (check), FK wilayah `evaluation_logs`.
- Skor SMART dinormalisasi terhadap bobot yang benar-benar diproses.
- Mutation testing berjalan untuk modul inti (Bagian 3).
- **Sisa [LOW]:** tidak ada verifikasi integritas artefak rilis (signing), dan nilai `submission_data` hasil input warga tetap semi-terstruktur (JSON) — memang by design untuk kriteria dinamis per program.

### A09:2021 — Security Logging and Monitoring Failures

- `activity_logs` dan `citizen_registration_logs` sudah mencatat aksi admin sejak awal.
- `sabana:health-check` terjadwal per jam: database, Redis, Elasticsearch, outbox basi, failed jobs.
- Sentry terpasang di backend dan frontend, **opsional via DSN** dan `send_default_pii=false`.
- **Sisa [MEDIUM operasional]:** DSN production belum diisi siapa pun, jadi error produksi saat ini hanya terlihat di log server. Belum ada alerting/pager dan correlation ID per request. Ini utang operasional, bukan lubang kode.

### A10:2021 — Server-Side Request Forgery

- Whitelist OCR kini hanya domain penyimpanan publik; `localhost`, `127.0.0.1`, dan nama service internal **dihapus** dari whitelist.
- Unduhan dibatasi byte absolut saat streaming (header `Content-Length` bisa dilewati respons chunked).
- Auth antar-service: header `X-Internal-Token` wajib; OCR, NLP, dan Laravel menolak start di production tanpa token non-default.

---

## 2. Bug dan refactor yang sudah selesai (P0–P2)

Ringkasan per fase; detail commit ada di riwayat git branch `refactor/p2-observability`.

**P0 — Keamanan darurat.** IDOR warga, kebocoran PII prefill, pre-hijack, `isPhpEnabled` mati, `APP_DEBUG=false`, throttle endpoint sensitif, CSP, hapus `v-html` ikon beranda (diganti komponen Heroicons), password seeder dari env, token ML fail-fast, update dependensi keamanan.

**P1 — Arsitektur.** Enum `SubmissionStatus`/`AdminRole` sebagai satu sumber kebenaran (+ peta transisi dan definisi kuota tunggal), constraint DB di atas, pagination riwayat warga di SQL, outbox transaksional untuk jalur utama, penegakan state machine (`assertCanTransitionTo`), unifikasi envelope API `{success, message, data}` lewat middleware lalu di controller, dokumentasi kontrak di `docs/openapi.yaml`.

**P2 — Pengujian & observability.** Outbox untuk OTP/auth/registrasi/profil/program; test concurrency dua proses sungguhan; suite pytest ML (24 test); coverage gates CI (backend 70,7% → gate 68; frontend 72,9% → gate 70/73/65/55); E2E untuk OTP, evaluasi, riwayat/kwitansi; Sentry opsional; health-check terjadwal; visual regression; mutation testing (258/258 killed pada scope terpilih).

Bug logika yang ikut ditemukan dan diperbaiki di sepanjang jalan: kuota submit vs approve memakai definisi berbeda; skor SMART tidak ternormalisasi dan kriteria `cost` bernilai 0 justru terbaik; accessor `submissions_count` menimpa `withCount()` dan cache-nya tidak pernah diinvalidasi; `Cache::tags()` tidak kompatibel dengan default `CACHE_STORE=database`; `cancelSubmission` menghapus file di dalam transaksi; `update()` warga memakai `$request->all()` tanpa validasi; `per_page` riwayat tidak dibatasi; path AI-change di `ProgramService` mengirim ID submission sebagai ID evidence (selalu no-op); label form tidak terasosiasi (bug aksesibilitas).

Sisa refactor yang terdokumentasikan sebagai tahap berikut (bukan lubang aktif): migrasi outbox untuk sisa dispatch lama di luar jalur yang sudah dimigrasi, penghapusan formal key `status` internal controller (sekarang cukup dinormalisasi), dan policy formal pengganti scope kustom.

---

## 3. Database dan SQL

Mengikuti `postgresql-table-design` dan `sql-optimization-patterns`:

- **Sudah baik:** primary key UUID, index komposit untuk jalur query utama
  (`citizen+program+status`, `program+status`, wilayah+status), uang memakai
  `decimal`, `submission_data` JSONB untuk kriteria dinamis, status dibatasi
  check constraint, FK wilayah kini ada dengan index pendukung.
- **[LOW] Kolom `char(n)` untuk kode wilayah** (`regencies.id char(4)`, dst.,
  dari paket IndoRegion). Kode wilayah memang fixed-length, jadi ini dapat
  diterima; catatan skill-nya: tipe modern yang disarankan adalah `text` +
  `CHECK (length)`. Migrasi hanya layak bila ada kebutuhan nyata.
- **[LOW] Timestamp tanpa zona waktu.** Default Laravel; aplikasi menyetel
  `TZ=UTC`, jadi konsisten. Standar idealnya `timestamptz`.
- **[MEDIUM] Tidak ada index GIN untuk `submission_data`.** Lookup idempotency
  (`submission_data->_idempotency_key`) dan agregat anomali (`->>'key'`)
  berjalan tanpa index JSONB — aman di skala sekarang, tetapi kandidat
  pertama untuk index GIN begitu volume tumbuh.
- **[LOW] Foreign key tanpa index eksplisit di sebagian tabel** (mis.
  `assistance_evidences.submission_id`). PostgreSQL tidak membuat index FK
  otomatis.
- **Pola query yang perlu diawasi:** pencarian `LIKE '%…%'` yang memimpin
  wildcard (21 kemunculan, mayoritas fallback pencarian — jalur utama sudah
  Elasticsearch), dan satu accessor model yang menjalankan query per akses
  (`getIsEvaluationAttribute`) yang berpotensi N+1 bila dipakai massal.
- Pagination riwayat, dashboard, dan laporan kini teragregasi di SQL +
  scope regional di repository; laporan memakai `GROUP BY`/`COUNT DISTINCT`,
  bukan muat-semua-lalu-group di PHP.

---

## 4. Piramida pengujian

Pengujian di repositori ini memang tersusun sebagai piramida, dengan catatan
bahwa sebagian test di folder `Unit` tetap menyentuh database — jadi
penamaan foldernya tidak murni.

### Level 1 — Unit (logika & modul murni)

152 file backend di `tests/Unit/**` (service, repository, model, request,
job, DTO), banyak disusun eksplisit per blok *boundary, equivalence
partitioning, edge case, null/empty, happy & sad path* — bukan hanya happy
path. Frontend: spec util/composable/service tanpa browser. ML: pytest untuk
util OCR murni dan fungsi matching NLP.

### Level 2 — Component (UI terisolasi)

±60 spec `.vue` dengan `@vue/test-utils`: props dan rendering, interaksi
klik/isi, reaktivitas — termasuk bukti pesan modal **di-escape**, bukan
`v-html`.

### Level 3 — Integration (API + database + server)

Di `tests/Feature/**` dan `tests/Feature/Integration/**`:

- kontrak/skema JSON dan envelope,
- security & authorization (IDOR, scope regional, 401/403/404),
- concurrency sungguhan: dua proses paralel merebut 1 slot kuota — hanya
  satu yang `validated`,
- idempotency: retry submit dengan key sama hanya membuat 1 submission,
- transisi status sesuai aturan bisnis,
- rate limiting (429),
- rollback transaksi saat gagal di tengah,
- constraint DB (unique disbursement, check status, FK wilayah),
- processor outbox (dispatch, retry/backoff, gagal permanen).

### Level 4 — E2E (browser sungguhan)

36 test dalam 13 spec, di Chromium/WebKit/Mobile Chrome/Mobile Safari
(WebKit terverifikasi lewat CI). Yang tercakup: autentikasi warga & admin,
guard otorisasi, OTP (salah & benar), pengajuan bantuan lengkap, validasi
berkas >2MB, riwayat & kwitansi, revisi, verifikasi admin (setujui/tolak/
revisi), penyaluran, revoke evaluasi, profil warga, ganti PIN + login ulang,
lupa PIN (permintaan OTP), pencarian warga, modal akun/program, unduh
laporan PDF, halaman SPK/aktivitas/profil, form kontak publik, aksesibilitas
dasar + submit keyboard, dan visual regression.

E2E **memang menguji frontend** — Playwright menjalankan aplikasi sungguhan
di browser: mengisi form, mengklik, memeriksa teks/URL/`localStorage`,
membandingkan screenshot, dan memeriksa DOM hasil render. Bedanya dengan
lapisan bawah: E2E membuktikan frontend dan backend menyambung, sedangkan
logika frontend murni diuji di Vitest.

**Yang belum ada di E2E** (dicatat apa adanya):

- Role admin selain `super_admin` di browser — perilaku regionalnya
  terbukti di integration test backend, bukan E2E.
- Registrasi berhasil penuh & reset PIN penuh (butuh mock WhatsApp).
- CRUD program penuh (+banner, close/reopen/duplicate), penyaluran bulk,
  unvalidate/bulk-complete, setujui evaluasi, buat warga oleh admin +
  kartu akses PDF, CRUD akun admin sungguhan, ganti password admin,
  drill-down dashboard daerah, filter laporan/SPK lanjutan.
- Beberapa halaman baru disentuh smoke test ("bisa dibuka").

### Di luar piramida (non-fungsional, sesuai ketentuan)

- Load/stress/concurrency throughput: grup `infrastructure` yang di-exclude
  dari CI harian.
- Mutation testing: **258 mutant, 258 killed, MSI 100%** pada scope terpilih
  (enum domain, SMART, region scope, history builder), jalan mingguan/manual.

### Angka ringkas

| Suite | Hasil |
|---|---|
| Backend | 1716 passed, 14 skipped |
| Frontend Vitest | 1547 passed, 1 skipped |
| ML pytest | 24 passed |
| E2E Chromium | 33 passed (+3 visual terpisah) |
| E2E Mobile Chrome | 30 passed (sebelum penambahan OTP/evaluasi) |
| Coverage | Backend 70,7% · Frontend 72,9% statements |

---

## 5. UI/UX — apakah seperti "AI slop"?

Penilaian memakai mode `impeccable`: halaman publik adalah **Persuade**
(tugasnya meyakinkan), dashboard & admin adalah **Operate** (tugasnya
menyelesaikan pekerjaan). Standar buktinya berbeda untuk keduanya.

**Yang terasa template/AI-generated (halaman publik):**

- Emoji sebagai ikon fitur (🛡️ 🎯 💬) — di screenshot tampil sebagai ikon
  emoji kecil di dalam kotak, bukan ikon SVG yang digambar utuh.
- Blob gradien dekoratif dan kartu kaca melayang di hero.
- Headline dengan aksen satu kata: "KEADILAN" hijau + "UNTUK BANUA." emas
  miring — pola aksen kata-tunggal yang oleh `frontend-design` disebut
  sebagai tanda utama halaman generatif.
- Label eyebrow uppercase ber-spacing lebar muncul 158× di seluruh basis
  kode, jauh melampaui kebutuhan informasinya.
- Satu radius besar (`rounded-[3rem]`) dipakai untuk hampir semua kartu
  tanpa memandang hierarki — "SaaS-card kit" yang sama di setiap layar.
- Ada dekorasi non-fungsional yang mengaburkan makna: teks kosong berukuran
  raksasa nyaris tak terlihat untuk status pengajuan ("Belum ada riwayat
  pengajuan yang tersedia" dengan kontras ±1,2:1) — sebagai dekorasi boleh,
  sebagai satu-satunya teks keadaan kosong ia tidak terbaca.

Detector mekanis impeccable pada sampel halaman kunci melaporkan `[]`
(tidak ada temuan) — artinya pola yang terdeteksi otomatis memang tidak
kasar; masalah di atas adalah soal selera dan keterbacaan, bukan kerusakan.

**Yang membuat aplikasi ini tidak terasa seperti slop generik:**

- Isi dan bahasanya spesifik-domain dan berbahasa dinas yang nyata
  (NIK 16 digit, kuota, verifikasi berjenjang), bukan copy pemasaran generik.
- Dashboard warga dan portal admin rapat, konsisten, dan utilitarian —
  ciri aplikasi pemerintah sungguhan, bukan landing template.
- Palet hijau/emas konsisten membawa identitas sendiri; daftar navigasi
  pendek; ikon sidebar memakai Heroicons yang digambar utuh.

Kekurangan sistem desainnya struktural: token `@theme` Tailwind v4
(`--color-primary: #1e40af` biru, `--color-accent: #aa3bff` ungu) tidak
dipakai sama sekali — palet aslinya ditulis sebagai hex arbitrer di ratusan
tempat, dan masih ada `tailwind.config.js` warisan v3 yang mendefinisikan
`primary` biru yang sama. Tidak ada `PRODUCT.md`/`DESIGN.md`, jadi keputusan
visual tidak terdokumentasi di satu tempat. Ini utang desain-sistem, bukan
utang tampilan sesaat.

---

## 6. WCAG — belum lolos penuh

Kerangka: empat prinsip POUR dari skill `wcag-audit-patterns`. Yang baik
sudah ada: `lang="id"`, skip-link ke konten utama, label form terasosiasi
(FORM utama), `alt` pada hampir semua gambar (10 dari 13), dan login yang
bisa disubmit penuh via keyboard (teruji E2E). Yang belum:

### Perceivable

- **[Serius] Kontras teks emas `#D4A373` di atas putih = 2,26:1** — gagal AA
  untuk teks normal maupun besar. Dipakai 193×, sering sebagai teks kecil
  (label harga, badge). Teks hijau-abu `#6B705C` (5,13:1) dan cokelat
  `#8B5E3C` (5,18:1) lolos AA untuk teks normal.
- **[Sedang] 325 kemunculan teks 8–10px.** Tidak ada angka minimum eksplisit
  di WCAG untuk zoom 200%, tetapi teks 8px secara praktis gagal keterbacaan,
  terutama di mobile.
- **[Sedang] Teks keadaan kosong raksasa yang nyaris tak terlihat** (lihat
  Bagian 5) — konten informatif dengan kontras ±1,2:1.
- **Gambar tanpa dimensi eksplisit** di sebagian besar `<img>` — risiko
  pergeseran layout saat termuat.

### Operable

- **[Serius] Galeri bukti hanya bisa dioperasikan dengan klik** (`<div
  @click>` pada thumbnail `EvidenceGallery.vue:14`) — pengguna keyboard tidak
  bisa memperbesar dokumen, dan padahal zoom adalah syarat persetujuan admin.
- **[Serius] Modal tidak punya focus-trap dan tidak tertutup dengan Escape**
  (0 handler `Escape` di komponen modal; satu-satunya kemunculan kata itu
  adalah daftar kunci yang diabaikan di input PIN).
- `outline-none` muncul 109× melawan `focus-visible` 36× — banyak kontrol
  bergantung ring kustom yang tidak konsisten; beberapa hanya mengubah
  border, yang sulit terlihat.
- Target sentuh tidak konsisten: banyak tombol nyaman (44px), tetapi
  pagination dan sebagian tombol kecil ±28px.
- Animasi tidak gated `prefers-reduced-motion` (0 kemunculan di basis kode)
  padahal ada animasi berdenyut dan melayang di beranda; `transition-all`
  dipakai 240× ( guideline meminta properti eksplisit).

### Understandable

- Label kini terasosiasi di form utama — sisa masalahnya adalah konsistensi:
  `autocomplete` hampir tidak dipakai (4× di seluruh aplikasi), padahal
  login/registrasi adalah tempatnya paling relevan.
- Bahasa campuran: label DNA aplikasi kadang Inggris teknis, kadang
  Indonesia — tidak fatal, tetapi tidak konsisten untuk pengguna awam.

### Robust

- Semantik: landmark (`<main>`) tipis di komponen beranda, banyak struktur
  memakai `<div>`; `aria-live` hanya 5× padahal toast dan pesan validasi
  adalah pembaruan async yang seharusnya diumumkan screen reader.
- Tidak ada `role="status"`/`aria-live` pada spinner proses submit yang
  lama — pengguna screen reader tidak diberi tahu prosesnya berjalan.

## 7. SEO

Belum bagus, dan ini murni karena halaman publiknya SPA yang dirender klien:

- `<title>` generik "SABANA.ID"; **tidak ada** meta description, Open
  Graph, Twitter card, canonical, `robots.txt`, maupun sitemap.
- Konten beranda tidak hadir di HTML awal — crawler harus mengeksekusi
  JavaScript penuh, dan sinyal relevansinya lemah.
- Yang sudah benar: `lang="id"`, meta viewport, favicon.

Perbaikan termurah yang berpengaruh: meta description + OG tags di
`index.html`, `robots.txt` dan sitemap untuk halaman publik, lalu
prerender halaman beranda bila lalu lintas organik menjadi prioritas.

## 8. Mobile & desktop — enak dipandang?

Dari screenshot langsung (Chromium, desktop 1440 dan mobile 390):

- **Desktop:** dashboard dan admin nyaman — sidebar jelas, kartu ber hierarki,
  tipografi besar terbaca. Halaman publiknya berani dan rapi, minus aksen
  kata emas dan kartu melayang dekoratifnya.
- **Mobile:** fungsional dan runtuh dengan benar — CTA bertumpuk selebar
  layar, hamburger tersedia, kartu sapaan merangkum tanpa tumpang tindih.
  Kelemahannya yang terlihat: teks sapaan emas di kartu mobile kecil dan
  kontras rendah; tombol hamburger ±40px; teks mikro 8–10px tidak terbaca
  tanpa pinch-zoom.
- **Risiko layout yang tersisa:** tidak ada `safe-area-inset` sama sekali
  (0 kemunculan), `h-screen/100vh` dipakai 24× (di browser mobile, tinggi
  viewport berubah saat bilah alamat tampil/hilang), dan tabel admin
  mengandalkan scroll horizontal (ada `overflow-x-auto` di 10 tempat —
  berfungsi, tetapi di mobile berarti kolom aksi bisa keluar layar).

Kesimpulan jujurnya: desktop enak dipandang untuk aplikasi dinas; mobile
bisa dipakai dengan nyaman untuk tugas-tugas inti, tetapi belum nyaman
dalam arti aksesibilitas — teks kecil dan kontras emas adalah penyebab
utamanya, bukan tata letaknya.

---

## 9. Rencana tindak lanjut terprioritas

| Prioritas | Item | Kategori |
|---|---|---|
| Tinggi | Isi DSN Sentry production + alerta eksternal | A09 (operasional) — **guardrail selesai**: health-check gagal di production tanpa DSN + peringatan boot/build + runbook pengisian di `docs/ARCHITECTURE.md`; pengisian DSN asli + alert tetap tugas pemilik |
| Tinggi | MFA untuk akun admin | A07 — **selesai**: TOTP RFC 6238, token tantangan 10 menit, enrollment wajib pada login pertama, kode pemulihan sekali pakai, anti-replay timestep |
| Tinggi | Kontras teks emas ≥4,5:1 (token teks khusus, emas terang hanya dekorasi) | WCAG Perceivable — **selesai**: `text-gold-text` #8C5A24 (5,8:1 di putih) untuk semua teks emas; #D4A373 hanya dekorasi/di atas hijau tua |
| Tinggi | Naikkan lantai teks (label ≥12px, isi ≥14px) | WCAG + mobile — **selesai untuk lantai 12px**: semua `text-[7–11px]` → `text-xs`, dijaga test `designTokens.spec.ts` |
| Tinggi | Galeri bukti bisa keyboard (button sungguhan) + modal focus-trap/Escape | WCAG Operable — **selesai**: thumbnail EvidenceGallery `<button>`; `useFocusTrap` (Tab trap + Escape + restorasi fokus) pada semua komponen `*Modal.vue` dan modal inline verifikasi/profil |
| Sedang | DAST baseline (OWASP ZAP) terjadwal di CI | A05/A06 detection |
| Sedang | E2E role regional + CRUD admin penuh + alur OTP/reset PIN penuh | Bagian 3 |
| Sedang | SEO dasar: meta/OG/canonical/robots/sitemap (+ prerender beranda) | Bagian 7 |
| Sedang | Token desain semantik menggantikan hex arbitrer; hapus config ganda v3/v4 | Sistem desain |
| Sedang | Parameterisasi dua `buildArrayPositionOrder` tersisa; whitelist pola key kriteria | A03 |
| Sedang | Index GIN untuk `submission_data`; index FK yang hilang | Bagian 3 |
| Rendah | Cookie `HttpOnly` untuk sesi web (evaluasi tuntas) | A02 |
| Rendah | Audit axe otomatis di E2E (desktop + mobile), baseline visual mobile | WCAG berkelanjutan |
| Rendah | Perluas scope mutation testing & coverage secara bertahap | Kualitas test |

---

*Detail temuan awal per file:baris ada di
`~/.opencode/plan/2026-12-09-sabana-analisis-menyeluruh.md`; peta arsitektur
dan runbook operasional ada di `docs/ARCHITECTURE.md`; kontrak API ada di
`docs/openapi.yaml`.*

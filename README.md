<p align="center">
  <img src="docs/images/banner.jpg" alt="SABANA — Sarana Bantuan Anak Banua" width="100%">
</p>

<h1 align="center">SABANA</h1>

<p align="center">
  <b>Sarana Bantuan Anak Banua</b><br>
  Bantuan sosial Kalimantan Selatan yang transparan, terverifikasi, dan tepat sasaran.
</p>

<p align="center">
  <a href="https://github.com/szaiii-id/SABANA/actions/workflows/ci.yml"><img src="https://img.shields.io/github/actions/workflow/status/szaiii-id/SABANA/ci.yml?branch=main&amp;label=CI" alt="CI"></a>
  <a href="https://github.com/szaiii-id/SABANA/actions/workflows/security.yml"><img src="https://img.shields.io/github/actions/workflow/status/szaiii-id/SABANA/security.yml?branch=main&amp;label=security" alt="Security"></a>
  <img src="https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white" alt="Laravel 13">
  <img src="https://img.shields.io/badge/Vue-3-42B883?logo=vue.js&logoColor=white" alt="Vue 3">
  <img src="https://img.shields.io/badge/PostgreSQL-15-4169E1?logo=postgresql&logoColor=white" alt="PostgreSQL 15">
  <img src="https://img.shields.io/badge/FastAPI-009688?logo=fastapi&logoColor=white" alt="FastAPI">
</p>

<p align="center">
  <a href="#demo">Demo</a> ·
  <a href="#mulai-cepat">Mulai cepat</a> ·
  <a href="#fitur">Fitur</a> ·
  <a href="#alur-bantuan">Alur bantuan</a> ·
  <a href="#arsitektur">Arsitektur</a> ·
  <a href="#pengembangan">Pengembangan</a> ·
  <a href="#pengujian">Pengujian</a> ·
  <a href="#keamanan">Keamanan</a>
</p>

Warga mengajukan bantuan dari ponsel. Berkas KTP/KK dibaca OCR, isian dicocokkan NLP, petugas memutuskan dengan skor **SPK SMART**, lalu bantuan disalurkan tunai atau transfer lengkap dengan bukti. Setiap aksi admin tercatat di log untuk audit.

## Kenapa SABANA

- **Satu pintu untuk warga dan petugas.** Warga mengajukan sendiri; petugas memverifikasi, menyalurkan, dan mengevaluasi dari satu dashboard.
- **Verifikasi berlapis.** OCR membaca dokumen, NLP mencocokkan isian, dan skor SMART membantu petugas memprioritaskan — keputusan akhir tetap di tangan manusia.
- **Transparan dan bisa diaudit.** Status pengajuan, alasan penolakan, bukti penyaluran, dan log aktivitas tersimpan dan bisa ditelusuri.

## Demo

**Alur warga** — dashboard, pilih program, lalu riwayat dan bukti penyaluran.

![Alur warga di SABANA](docs/images/demo-warga.gif)

**Alur petugas** — dashboard operasional, antrean verifikasi, dan penyaluran bantuan.

![Alur petugas di SABANA](docs/images/demo-admin.gif)

<sub>Direkam dari aplikasi lokal dengan data demo `E2eSeeder`.</sub>

## Tampilan

<table>
  <tr>
    <td align="center" valign="middle" width="75%">
      <img src="docs/images/beranda-desktop.jpg" alt="Beranda SABANA di desktop" width="100%"><br>
      <sub>Beranda — desktop</sub>
    </td>
    <td align="center" valign="middle" width="25%">
      <img src="docs/images/beranda-mobile.jpg" alt="Beranda SABANA di mobile" width="100%"><br>
      <sub>Beranda — mobile</sub>
    </td>
  </tr>
</table>

Tampilan mobile memakai navigasi bawah dan drawer untuk tugas harian warga dan petugas. Rincian keputusan desainnya ada di [docs/ANALISIS-REDESIGN-MOBILE.md](docs/ANALISIS-REDESIGN-MOBILE.md).

### Warga

<table>
  <tr>
    <td align="center" valign="middle" width="75%">
      <img src="docs/images/fitur-dashboard-warga.jpg" alt="Dashboard warga di desktop" width="100%"><br>
      <sub>Dashboard warga — desktop</sub>
    </td>
    <td align="center" valign="middle" width="25%">
      <img src="docs/images/fitur-mobile-dashboard.jpg" alt="Dashboard warga di mobile" width="100%"><br>
      <sub>Dashboard warga — mobile</sub>
    </td>
  </tr>
  <tr>
    <td align="center" valign="middle" width="75%">
      <img src="docs/images/fitur-pilih-program.jpg" alt="Memilih program bantuan" width="100%"><br>
      <sub>Memilih program bantuan — desktop</sub>
    </td>
    <td align="center" valign="middle" width="25%">
      <img src="docs/images/fitur-mobile-riwayat.jpg" alt="Riwayat pengajuan di mobile" width="100%"><br>
      <sub>Riwayat &amp; bukti penyaluran — mobile</sub>
    </td>
  </tr>
</table>

### Petugas dan admin

<table>
  <tr>
    <td align="center" valign="middle" width="75%">
      <img src="docs/images/fitur-admin-verifikasi.jpg" alt="Antrean verifikasi admin di desktop" width="100%"><br>
      <sub>Antrean verifikasi — desktop</sub>
    </td>
    <td align="center" valign="middle" width="25%">
      <img src="docs/images/fitur-mobile-verifikasi.jpg" alt="Antrean verifikasi di mobile" width="100%"><br>
      <sub>Antrean verifikasi — mobile</sub>
    </td>
  </tr>
  <tr>
    <td align="center" valign="middle" width="75%">
      <img src="docs/images/fitur-admin-penyaluran.jpg" alt="Penyaluran bantuan di desktop" width="100%"><br>
      <sub>Penyaluran bantuan — desktop</sub>
    </td>
    <td align="center" valign="middle" width="25%">
      <img src="docs/images/fitur-mobile-penyaluran.jpg" alt="Penyaluran bantuan di mobile" width="100%"><br>
      <sub>Penyaluran bantuan — mobile</sub>
    </td>
  </tr>
</table>

<sub>Seluruh screenshot dan animasi memakai data demo dari seeder pengembangan (`E2eSeeder`), bukan data warga asli.</sub>

## Mulai cepat

Butuh Docker. Tidak perlu PHP, Node, atau Python di mesin host untuk menjalankan stack penuh.

```bash
git clone https://github.com/szaiii-id/SABANA.git
cd SABANA

cp .env.example .env
cp backend/.env.example backend/.env
cp frontend/.env.example frontend/.env

# Isi kredensial di .env (root) terlebih dahulu — contoh di bawah.
# Lalu buat application key dan jalankan semua service.
docker compose run --rm --no-deps backend php artisan key:generate
docker compose up -d --build

# Sekali saja: agar berkas unggahan lokal bisa diakses lewat public disk.
docker compose exec backend php artisan storage:link
```

Pantau log dengan `docker compose logs -f`. Untuk menghentikan stack, jalankan `docker compose down`.

Isi `.env` di root sebelum menjalankan Compose:

```dotenv
DB_USER=sabana
DB_PASSWORD=ganti-dengan-rahasia-kuat
DB_NAME=sabana_db
ES_PASSWORD=ganti-dengan-rahasia-kuat
REDIS_PASSWORD=ganti-dengan-rahasia-kuat
SEED_ON_BOOT=true
```

Setelah naik, alamat layanannya:

| Layanan | URL |
|---|---|
| Portal warga | http://localhost/ |
| Portal admin | http://localhost/sabana-center-63/login |
| API | http://localhost:8000/api/v1 |
| Health check | http://localhost:8000/up · `GET /health` di `sabana_ocr:5001` dan `sabana_nlp:5002` (dalam jaringan Compose) |

**Akun admin pertama.** `DatabaseSeeder` membuat super admin dengan NIP `199001012020011001` dan kata sandi default `SabanaKalsel63!` (lihat `AdminSeeder::DEFAULT_PASSWORD`). Isi `ADMIN_INITIAL_PASSWORD` di `backend/.env` bila ingin memakai kata sandi sendiri. Akun ini hanya untuk pengembangan — jangan dipakai di produksi.

**Ingin data demo lengkap?** Untuk mencoba alur warga, program, dan pengajuan seperti di screenshot:

```bash
docker compose exec backend php artisan db:seed --class=E2eSeeder --force
```

`E2eSeeder` tidak berjalan di produksi dan memakai akun/kata sandi pengembangan.

Dua hal yang sering menjebak:

- `PORTAL_INTERNAL_PREFIX` di `backend/.env` harus sama dengan `VITE_ADMIN_PORTAL_PREFIX` di `frontend/.env`. Defaultnya sudah `sabana-center-63`; jika salah satu diubah, ubah yang lain juga atau login admin dan semua panggilan API admin akan gagal.
- Seeder berjalan otomatis saat stack menyala (`backend_init`). Set `SEED_ON_BOOT=false` di `.env` root untuk melewatinya. Seeder bawaan hanya membuat wilayah dan admin demo.

## Fitur

### Warga

- Mendaftar dengan NIK/KK dan verifikasi OTP lewat WhatsApp.
- Masuk dengan PIN, mengganti PIN, dan memulihkan PIN lewat WhatsApp.
- Melihat program yang sedang dibuka dan mengajukan bantuan dalam tiga langkah: pilih program dan wilayah, lengkapi data, unggah berkas.
- Memantau status pengajuan, menerima permintaan revisi, dan mengunduh bukti penyaluran dalam PDF.
- Mengubah profil dan mengirim laporan atau aspirasi.

### Petugas dan admin

- Dashboard sesuai wilayah kerja: super admin, kabupaten, kecamatan, atau desa.
- Mengelola program, kuota, banner, tutup/buka, dan duplikasi program.
- Memverifikasi pengajuan: setujui, tolak dengan alasan, minta revisi per dokumen, atau selesaikan massal.
- Melihat breakdown skor SPK SMART sebelum memutuskan.
- Menyalurkan bantuan tunai/transfer, satu per satu atau massal.
- Menjalankan evaluasi berkala penerima, lalu menyetujui atau mencabut statusnya.
- Mencetak sembilan jenis laporan PDF, membaca log aktivitas, dan mengelola akun admin.
- Mendaftarkan warga yang tidak punya perangkat sendiri, termasuk mencetak kartu akses/PIN.

### Di belakang layar

- Login warga dan admin memakai guard Sanctum yang terpisah: `api` untuk warga dan `admin-api` untuk admin.
- Admin wajib MFA TOTP.
- Berkas KTP/KK dibaca OCR (EasyOCR) dan isian dicocokkan NLP (RapidFuzz).
- Antrean verifikasi dicari lewat Elasticsearch; cache dan queue memakai Redis.
- Notifikasi keluar lewat WhatsApp (Fonnte) dan email (Brevo).
- Aksi sensitif (setujui, tolak, salurkan) selalu lewat modal konfirmasi.

## Alur bantuan

```mermaid
flowchart LR
    A[Daftar & verifikasi OTP] --> B[Ajukan bantuan]
    B --> C[Verifikasi petugas<br/>OCR · NLP · SMART]
    C --> D[Salurkan & simpan bukti]
    D --> E[Evaluasi berkala]
```

1. **Daftar & verifikasi** — warga membuat akun; OTP dikirim ke WhatsApp.
2. **Ajukan** — pilih program dan wilayah, isi data, unggah KTP/KK.
3. **Verifikasi** — OCR/NLP memeriksa berkas; petugas melihat skor SPK SMART sebelum memutuskan.
4. **Salurkan** — bantuan tunai/transfer dicatat, bukti bisa diunduh warga. Evaluasi berikutnya dijadwalkan berkala.

## Arsitektur

Satu `docker-compose.yml` menjalankan sepuluh service. Frontend Vue disajikan nginx di `:80` dan memanggil API Laravel di `:8000`; dua layanan Python menangani OCR dan NLP secara terpisah supaya kegagalan model tidak menjatuhkan API.

```mermaid
flowchart LR
    Warga[Portal Warga<br/>Vue 3 SPA]
    Admin[Portal Admin<br/>prefix rahasia]
    Nginx[Nginx :80]
    API[Laravel 13 API :8000<br/>Octane / FrankenPHP]
    PG[(PostgreSQL)]
    ES[(Elasticsearch)]
    Redis[(Redis)]
    OCR[OCR :5001<br/>FastAPI + EasyOCR]
    NLP[NLP :5002<br/>FastAPI + RapidFuzz]
    WA[Fonnte WhatsApp]
    Mail[Brevo Email]

    Warga --> Nginx
    Admin --> Nginx
    Nginx --> API
    API --> PG
    API --> ES
    API --> Redis
    API --> OCR
    API --> NLP
    API --> WA
    API --> Mail
```

Backend memakai pola berlapis Controller → Service → Repository. Kontrak pencarian (`SearchEngineInterface`) dan penyimpanan berkas (`FileStorageInterface`) di-bind di `AppServiceProvider`, jadi logika domain tidak menumpuk di controller. Detail routing, guard, dan aturan repo ada di [AGENTS.md](AGENTS.md); catatan arsitektur lebih lengkap ada di [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md).

## Teknologi

| Lapisan | Isi |
|---|---|
| Backend | PHP 8.3+, Laravel 13, FrankenPHP/Octane, Sanctum |
| Frontend | Vue 3, TypeScript, Vite, Tailwind CSS v4, Heroicons |
| ML | Python, FastAPI, EasyOCR, RapidFuzz |
| Data | PostgreSQL 15, Elasticsearch 8, Redis 7 |
| Infrastruktur | Docker Compose, Nginx |
| Kualitas | PHPUnit, Pest, Vitest, Playwright, Pint, GitHub Actions, CodeQL, gitleaks |

## Struktur repo

```
backend/                 API Laravel. Ini aplikasi Composer yang sesungguhnya;
                         composer.json di root hanya untuk dev-test.
frontend/                SPA Vue untuk warga dan admin, dengan dua klien API terpisah.
machine-learning/ocr/    FastAPI + EasyOCR, port 5001.
machine-learning/nlp/    FastAPI + RapidFuzz, port 5002.
docs/                    Arsitektur, kontrak API, analisis mobile, dan gambar README.
```

## Pengembangan

Backend hanya dites dan diformat di dalam container, karena `phpunit.xml` sengaja mem-pin PostgreSQL (`sabana_test`) dan menolak database selain `*_test`:

```bash
docker compose exec backend php artisan test
docker compose exec backend vendor/bin/pint --test
```

Frontend bisa dikembangkan langsung di host:

```bash
cd frontend
cp .env.example .env    # sekali saja, jika belum ada
npm install
npm run dev             # Vite di :5173, API tetap ke :8000
npm run typecheck       # build produksi tidak menjalankannya otomatis
npx vitest run          # sekali jalan; npm run test:unit adalah mode watch
```

Variabel frontend yang dipakai: `VITE_API_BASE_URL` (klien warga), `VITE_API_URL` (klien admin), dan `VITE_ADMIN_PORTAL_PREFIX` (harus sama dengan prefix portal di backend).

## Pengujian

| Kebutuhan | Perintah |
|---|---|
| Backend | `docker compose exec backend php artisan test` |
| Format PHP | `docker compose exec backend vendor/bin/pint --test` |
| Frontend | `cd frontend && npm run typecheck && npx vitest run` |
| E2E | Seed `E2eSeeder`, nyalakan backend, lalu `cd frontend && npm run test:e2e` |
| ML | Cek `GET /health` di `sabana_ocr:5001` dan `sabana_nlp:5002` dari dalam jaringan Compose |

Untuk E2E, jeda queue worker dulu agar OTP tidak benar-benar terkirim, lalu flush setelah selesai:

```bash
docker compose pause queue_worker
(cd frontend && npm run test:e2e)
docker compose exec backend php artisan queue:flush redis
docker compose unpause queue_worker
```

Akun E2E dan variabel lingkungannya tertulis di [frontend/e2e/README.md](frontend/e2e/README.md). CI menjalankan backend test, typecheck, unit test, build, dan E2E Chromium/WebKit/mobile di setiap pull request; workflow keamanan menjalankan CodeQL dan gitleaks.

## Keamanan

- File `.env` dan kredensial asli tidak pernah masuk git. Pakai `.env.example` sebagai templat.
- Seeder demo (`AdminSeeder`, `E2eSeeder`) berisi akun dan kata sandi pengembangan. Jangan dipakai di produksi, dan jangan menambahkan kredensial asli ke repo.
- Prefix portal admin sifatnya penyamaran alamat, bukan kontrol akses. Login admin tetap dilindungi kata sandi dan MFA TOTP.
- Sesi memakai cookie HttpOnly. Token tidak pernah dibaca JavaScript di browser.
- Unggahan dibatasi MIME dan ukuran; PDF tidak menjalankan PHP. Endpoint sensitif memakai rate limit.
- CI menjalankan audit dependensi, CodeQL, dan gitleaks.

## Dokumentasi

| Dokumen | Isi |
|---|---|
| [AGENTS.md](AGENTS.md) | Aturan repo, routing, dan gotcha pengujian |
| [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) | Arsitektur, runbook, dan piramida pengujian |
| [docs/openapi.yaml](docs/openapi.yaml) | Kontrak API |
| [docs/ANALISIS-REDESIGN-MOBILE.md](docs/ANALISIS-REDESIGN-MOBILE.md) | Analisis dan keputusan redesign mobile |
| [docs/RINGKASAN-MENYELURUH.md](docs/RINGKASAN-MENYELURUH.md) | Ringkasan audit keamanan, UI/UX, dan pengujian |

## Kontribusi

Jangan commit langsung ke `main`. Buat branch terfokus (`feat/…`, `fix/…`, `refactor/…`, `chore/…`, `docs/…`) dari `main` terbaru, jalankan pemeriksaan yang relevan (backend test dan Pint untuk perubahan backend; typecheck dan Vitest untuk frontend), lalu buka pull request. `main` hanya berubah lewat merge.

## Lisensi

Belum ditentukan. Untuk pertanyaan penggunaan, hubungi pemilik repositori.

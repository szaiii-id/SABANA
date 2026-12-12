<p align="center">
  <img src="docs/images/banner.jpg" alt="SABANA — Sarana Bantuan Anak Banua" width="100%">
</p>

# SABANA

**Keadilan untuk Banua.** SABANA adalah sistem penyaluran bantuan sosial untuk Kalimantan Selatan: warga mendaftar dan mengajukan bantuan dari ponsel, berkas diverifikasi AI dan petugas, keputusan memakai skor SPK SMART, lalu bantuan disalurkan tunai atau transfer dengan bukti serah-terima. Setiap aksi admin tercatat di log untuk audit.

[![CI](https://img.shields.io/github/actions/workflow/status/szaiii-id/SABANA/ci.yml?branch=main)](https://github.com/szaiii-id/SABANA/actions/workflows/ci.yml)
[![Security](https://img.shields.io/github/actions/workflow/status/szaiii-id/SABANA/security.yml?branch=main)](https://github.com/szaiii-id/SABANA/actions/workflows/security.yml)
![Stack](https://img.shields.io/badge/Laravel%2013%20·%20Vue%203%20·%20PostgreSQL%20·%20FastAPI-1B4332)

**Isi:** [Tampilan](#tampilan) · [Mulai cepat](#mulai-cepat) · [Fitur](#fitur) · [Arsitektur](#arsitektur) · [Pengembangan](#pengembangan) · [Pengujian](#pengujian) · [Keamanan](#keamanan) · [Kontribusi](#kontribusi)

## Tampilan

<table>
  <tr>
    <td align="center" width="68%">
      <img src="docs/images/beranda-desktop.jpg" alt="Beranda SABANA di desktop" width="100%"><br>
      <sub>Beranda di desktop</sub>
    </td>
    <td align="center" width="32%">
      <img src="docs/images/beranda-mobile.jpg" alt="Beranda SABANA di mobile" width="100%"><br>
      <sub>Beranda di mobile</sub>
    </td>
  </tr>
</table>

Tampilan mobile memakai navigasi bawah dan drawer untuk tugas harian warga dan petugas. Rinciannya ada di [docs/ANALISIS-REDESIGN-MOBILE.md](docs/ANALISIS-REDESIGN-MOBILE.md).

### Fitur dalam gambar

**Warga** — dashboard dengan status pengajuan terbaru, memilih program bantuan, dan riwayat dengan bukti penyaluran. Versi mobile memakai bottom navigation untuk tugas yang paling sering dibuka.

<table>
  <tr>
    <td align="center" width="50%">
      <img src="docs/images/fitur-dashboard-warga.jpg" alt="Dashboard warga di desktop" width="100%"><br>
      <sub>Dashboard warga — desktop</sub>
    </td>
    <td align="center" width="50%">
      <img src="docs/images/fitur-mobile-dashboard.jpg" alt="Dashboard warga di mobile" width="100%"><br>
      <sub>Dashboard warga — mobile</sub>
    </td>
  </tr>
  <tr>
    <td align="center" width="50%">
      <img src="docs/images/fitur-pilih-program.jpg" alt="Memilih program bantuan" width="100%"><br>
      <sub>Memilih program bantuan — desktop</sub>
    </td>
    <td align="center" width="50%">
      <img src="docs/images/fitur-mobile-riwayat.jpg" alt="Riwayat pengajuan di mobile" width="100%"><br>
      <sub>Riwayat &amp; bukti penyaluran — mobile</sub>
    </td>
  </tr>
</table>

**Admin dan petugas** — antrean verifikasi dengan skor SMART dan pencarian wilayah, lalu penyaluran tunai/transfer. Di mobile antrean tampil sebagai kartu, bukan tabel yang harus digeser.

<table>
  <tr>
    <td align="center" width="50%">
      <img src="docs/images/fitur-admin-verifikasi.jpg" alt="Antrean verifikasi admin di desktop" width="100%"><br>
      <sub>Antrean verifikasi — desktop</sub>
    </td>
    <td align="center" width="50%">
      <img src="docs/images/fitur-mobile-verifikasi.jpg" alt="Antrean verifikasi di mobile" width="100%"><br>
      <sub>Antrean verifikasi — mobile</sub>
    </td>
  </tr>
  <tr>
    <td align="center" width="50%">
      <img src="docs/images/fitur-admin-penyaluran.jpg" alt="Penyaluran bantuan di desktop" width="100%"><br>
      <sub>Penyaluran bantuan — desktop</sub>
    </td>
    <td align="center" width="50%">
      <img src="docs/images/fitur-mobile-penyaluran.jpg" alt="Penyaluran bantuan di mobile" width="100%"><br>
      <sub>Penyaluran bantuan — mobile</sub>
    </td>
  </tr>
</table>

<sub>Seluruh screenshot memakai data demo dari seeder pengembangan (`E2eSeeder`), bukan data warga asli.</sub>

## Mulai cepat

Butuh Docker. Tidak perlu PHP, Node, atau Python di mesin host untuk menjalankan stack penuh.

```bash
git clone https://github.com/szaiii-id/SABANA.git
cd SABANA
cp .env.example .env        # bila ada; jika tidak, buat dari variabel di bawah
cp backend/.env.example backend/.env
docker compose up --build
```

Isi `.env` di root sebelum menjalankan Compose:

```dotenv
DB_USER=sabana
DB_PASSWORD=ganti-dengan-rahasia-kuat
DB_NAME=sabana_db
ES_PASSWORD=ganti-dengan-rahasia-kuat
REDIS_PASSWORD=ganti-dengan-rahasia-kuat
PORTAL_INTERNAL_PREFIX=sabana-center-63
```

Dua hal yang sering menjebak:

- `PORTAL_INTERNAL_PREFIX` harus sama dengan `VITE_ADMIN_PORTAL_PREFIX` di `frontend/.env`. Jika beda, login admin dan semua panggilan API admin akan gagal.
- Seeder jalan otomatis saat stack menyala (`backend_init`). Set `SEED_ON_BOOT=false` di `.env` root untuk melewatinya. Seeder bawaan hanya membuat wilayah dan admin demo.

Setelah naik, alamat layanannya:

| Layanan | URL |
|---|---|
| Portal warga | http://localhost/ |
| Portal admin | http://localhost/&lt;PORTAL_INTERNAL_PREFIX&gt;/ |
| API | http://localhost:8000/api/v1 |
| Health check | http://localhost:8000/up · http://localhost:5001/health · http://localhost:5002/health |

## Fitur

**Untuk warga:** melihat program bantuan yang sedang dibuka, mengajukan bantuan dalam tiga langkah (pilih program dan wilayah, lengkapi data, unggah berkas), memantau status sampai bukti penyaluran keluar, mengubah profil dan PIN, serta mengirim laporan atau aspirasi.

**Untuk admin dan petugas:** mengelola program dan kuota, memverifikasi pengajuan (setujui, tolak dengan alasan, atau minta revisi per dokumen), melihat breakdown skor SMART sebelum memutuskan, menyalurkan bantuan tunai/transfer, menjalankan evaluasi berkala penerima, mencetak laporan PDF, membaca log aktivitas, dan mendaftarkan warga yang tidak punya perangkat sendiri.

**Di belakang layar:** login warga dan admin memakai guard Sanctum yang terpisah, admin wajib MFA TOTP, berkas KTP/KK dibaca OCR, teks isian dicocokkan NLP, antrean verifikasi dicari lewat Elasticsearch, dan notifikasi keluar lewat WhatsApp (Fonnte) dan email (Brevo). Aksi sensitif (setujui, tolak, salurkan) selalu lewat modal konfirmasi.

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

Backend memakai pola berlapis Controller → Service → Repository. Kontrak pencarian (`SearchEngineInterface`) dan penyimpanan berkas (`FileStorageInterface`) di-bind di `AppServiceProvider`, jadi logika domain tidak menumpuk di controller. Detail routing dan guard ada di [AGENTS.md](AGENTS.md).

## Teknologi

| Lapisan | Isi |
|---|---|
| Backend | PHP 8.3+, Laravel 13, FrankenPHP/Octane, Sanctum |
| Frontend | Vue 3, TypeScript, Vite, Tailwind CSS v4, Heroicons |
| ML | Python, FastAPI, EasyOCR, RapidFuzz |
| Data | PostgreSQL, Elasticsearch, Redis |
| Infrastruktur | Docker Compose, Nginx |
| Kualitas | PHPUnit, Vitest, Playwright, Pint, GitHub Actions, CodeQL, gitleaks |

## Struktur repo

```
backend/        API Laravel. Ini aplikasi Composer yang sesungguhnya;
                composer.json di root hanya untuk dev-test.
frontend/       SPA Vue untuk warga dan admin, dengan dua klien API terpisah.
machine-learning/ocr/   FastAPI + EasyOCR, port 5001
machine-learning/nlp/   FastAPI + RapidFuzz, port 5002
docs/           Analisis redesign mobile dan gambar README.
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
npm install
npm run dev            # Vite di :5173, API tetap ke :8000
npm run typecheck      # build produksi tidak menjalankannya otomatis
npx vitest run         # sekali jalan; npm run test:unit adalah mode watch
```

Variabel frontend yang wajib ada: `VITE_API_URL` (dipakai klien admin) dan `VITE_ADMIN_PORTAL_PREFIX` (harus sama dengan prefix portal di backend).

## Pengujian

| Kebutuhan | Perintah |
|---|---|
| Backend | `docker compose exec backend php artisan test` |
| Format PHP | `docker compose exec backend vendor/bin/pint --test` |
| Frontend | `cd frontend && npm run typecheck && npx vitest run` |
| E2E | Seed `E2eSeeder`, nyalakan backend, lalu `cd frontend && npm run test:e2e` |
| ML | Cek `GET /health` di `:5001` dan `:5002` |

Akun E2E dan variabel lingkungannya tertulis di [frontend/e2e/README.md](frontend/e2e/README.md). CI menjalankan backend test, typecheck, unit test, build, dan E2E Chromium/WebKit/mobile di setiap pull request; workflow keamanan menjalankan CodeQL dan gitleaks.

## Keamanan

- File `.env` dan kredensial asli tidak pernah masuk git. Pakai `.env.example` sebagai templat.
- Seeder demo (`AdminSeeder`, `E2eSeeder`) berisi akun dan kata sandi pengembangan. Jangan dipakai di produksi, dan jangan menambahkan kredensial asli ke repo.
- Prefix portal admin sifatnya penyamaran alamat, bukan kontrol akses. Login admin tetap dilindungi kata sandi dan MFA TOTP.
- Sesi memakai cookie HttpOnly. Token tidak pernah dibaca JavaScript di browser.

## Kontribusi

Jangan commit langsung ke `main`. Buat branch terfokus (`feat/…`, `fix/…`, `refactor/…`, `chore/…`, `docs/…`) dari `main` terbaru, jalankan pemeriksaan yang relevan (backend test dan Pint untuk perubahan backend; typecheck dan Vitest untuk frontend), lalu buka pull request. `main` hanya berubah lewat merge.

Panduan lengkap, termasuk gotcha pengujian dan aturan routing, ada di [AGENTS.md](AGENTS.md). Catatan arsitektur ada di [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md).

## Lisensi

Belum ditentukan. Untuk pertanyaan penggunaan, hubungi pemilik repositori.

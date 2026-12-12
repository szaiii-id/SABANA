<p align="center">
  <img src="frontend/public/og-image.png" alt="SABANA — Sarana Bantuan Anak Banua" width="100%">
</p>

<h1 align="center">SABANA</h1>
<p align="center"><strong>Sarana Bantuan Anak Banua</strong></p>
<p align="center">
  Platform e-government penyaluran bantuan sosial Kalimantan Selatan yang transparan,
  terverifikasi AI, dan tepat sasaran.
</p>
<p align="center">
  <a href="https://github.com/szaiii-id/SABANA/actions/workflows/ci.yml"><img alt="CI" src="https://img.shields.io/github/actions/workflow/status/szaiii-id/SABANA/ci.yml?branch=main"></a>
  <a href="https://github.com/szaiii-id/SABANA/actions/workflows/security.yml"><img alt="Security" src="https://img.shields.io/github/actions/workflow/status/szaiii-id/SABANA/security.yml?branch=main"></a>
  <img alt="Stack" src="https://img.shields.io/badge/stack-Laravel%20·%20Vue%203%20·%20PostgreSQL%20·%20FastAPI-1B4332">
</p>

---

## Tentang SABANA

SABANA adalah aplikasi e-government untuk pemerintah Kalimantan Selatan (Banua) yang menangani penyaluran bantuan sosial secara transparan — dari pendaftaran warga, verifikasi berjenjang berbasis AI, keputusan SPK (SMART), penyaluran tunai/transfer, sampai evaluasi berkala dan audit aktivitas. Tujuannya mengurangi salah-sasar bantuan melalui verifikasi dokumen terstruktur, skor kelayakan yang dapat dijelaskan, dan jejak audit yang lengkap.

SABANA berjalan sebagai satu stack Docker: frontend Vue/nginx di `:80`, backend Laravel/Octane di `:8000`, PostgreSQL, Redis, Elasticsearch, queue worker, scheduler, serta dua layanan machine learning (OCR `:5001` dan NLP `:5002`).

## Fitur Utama

| Warga | Admin / Petugas | Sistem |
|---|---|---|
| Katalog program bantuan aktif | Manajemen program (CRUD, kuota, dokumen wajib) | Autentikasi ganda Sanctum (warga vs admin) + MFA TOTP admin |
| Pengajuan bantuan 3 langkah dengan unggah berkas | Verifikasi berjenjang: setujui / tolak / minta revisi | OCR KTP/KK (EasyOCR) dan NLP (RapidFuzz) atas berkas |
| Pelacakan status & riwayat pengajuan | SPK SMART dengan breakdown skor yang dapat diaudit | Pencarian Elasticsearch untuk antrean verifikasi |
| Bukti penyaluran & surat registrasi digital | Penyaluran tunai/transfer + konfirmasi tanda terima | Notifikasi WhatsApp (Fonnte) dan email transaksional (Brevo) |
| Profil, keamanan PIN, reset PIN via OTP | Evaluasi berkala penerima bantuan | Role-based access: super, kabupaten, kecamatan, desa |
| Lapor/aspirasi warga terintegrasi | Laporan PDF, log aktivitas, kelola akun | Audit log seluruh aksi admin |

## Tampilan

<table>
  <tr>
    <td align="center" width="68%">
      <img src="docs/images/beranda-desktop.jpg" alt="Beranda SABANA di desktop" width="100%"><br>
      <sub>Beranda — desktop</sub>
    </td>
    <td align="center" width="32%">
      <img src="docs/images/beranda-mobile.jpg" alt="Beranda SABANA di mobile" width="100%"><br>
      <sub>Beranda — mobile</sub>
    </td>
  </tr>
</table>

> Redesign mobile (drawer, bottom navigation, kartu antrean, dan perbaikan kontras/tipografi) didokumentasikan di [docs/ANALISIS-REDESIGN-MOBILE.md](docs/ANALISIS-REDESIGN-MOBILE.md).

## Arsitektur

```mermaid
flowchart LR
    Warga[Portal Warga<br/>Vue 3 SPA]
    Admin[Portal Admin<br/>prefix rahasia]
    Nginx[Nginx :80]
    API[Laravel 13 API :8000<br/>Octane / FrankenPHP]
    PG[(PostgreSQL)]
    ES[(Elasticsearch)]
    Redis[(Redis)]
    OCR[OCR Service :5001<br/>FastAPI + EasyOCR]
    NLP[NLP Service :5002<br/>FastAPI + RapidFuzz]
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

Backend mengikuti pola **Controller → Service → Repository** dengan kontrak yang di-bind di `AppServiceProvider` — pencarian melalui `SearchEngineInterface`, penyimpanan berkas melalui `FileStorageInterface`. Frontend memakai dua klien axios terpisah sesuai guard: token warga (`sabana_token`) dan token admin (`admin_token`, base URL menyertakan prefix portal).

## Teknologi

| Lapisan | Teknologi |
|---|---|
| Backend | PHP 8.3+, Laravel 13, FrankenPHP/Octane, Sanctum |
| Frontend | Vue 3 + TypeScript, Vite, Tailwind CSS v4, Heroicons, Chart.js |
| Machine learning | Python, FastAPI, EasyOCR, RapidFuzz |
| Data & antrean | PostgreSQL, Elasticsearch, Redis |
| Infrastruktur | Docker Compose (10 service), Nginx |
| Kualitas | PHPUnit/Pest, Vitest, Playwright E2E, Pint, GitHub Actions CI + CodeQL + gitleaks |

## Struktur Repositori

```
.
├── backend/                 # Laravel 13 REST API (aplikasi Composer yang sesungguhnya)
├── frontend/                # Vue 3 + Vite SPA (warga + admin)
├── machine-learning/
│   ├── ocr/                 # FastAPI + EasyOCR (:5001)
│   └── nlp/                 # FastAPI + RapidFuzz (:5002)
├── docs/
│   ├── ANALISIS-REDESIGN-MOBILE.md
│   └── images/
├── docker-compose.yml       # Full stack: frontend, backend, DB, cache, ML
└── AGENTS.md                # Panduan kontributor & agen (perintah, gotcha)
```

## Memulai

### Prasyarat

- Docker + Docker Compose
- Git

### 1. Konfigurasi lingkungan

Buat `.env` di root repositori (dibaca `docker-compose.yml`):

```dotenv
DB_USER=sabana
DB_PASSWORD=ganti-dengan-rahasia-kuat
DB_NAME=sabana_db
ES_PASSWORD=ganti-dengan-rahasia-kuat
REDIS_PASSWORD=ganti-dengan-rahasia-kuat
PORTAL_INTERNAL_PREFIX=sabana-center-63
SEED_ON_BOOT=true
```

- `PORTAL_INTERNAL_PREFIX` adalah prefix URL portal admin. Nilainya **wajib sama** dengan `VITE_ADMIN_PORTAL_PREFIX` di frontend.
- `SEED_ON_BOOT=false` melewati migrate+seed otomatis saat stack menyala.

Salin contoh env backend, lalu sesuaikan:

```bash
cp backend/.env.example backend/.env
cp frontend/.env.example frontend/.env
```

Frontend membutuhkan minimal:

```dotenv
VITE_API_URL=http://localhost:8000
VITE_ADMIN_PORTAL_PREFIX=sabana-center-63
```

### 2. Jalankan full stack

```bash
docker compose up --build
```

Saat pertama kali menyala, `backend_init` menjalankan migrasi dan seeding (idempoten). Seeder bawaan hanya mengisi wilayah dan admin demo — lihat catatan keamanan di bawah.

| Layanan | URL |
|---|---|
| Frontend (nginx) | http://localhost/ |
| Portal admin | http://localhost/&lt;PORTAL_INTERNAL_PREFIX&gt;/ |
| API | http://localhost:8000/api/v1 |
| Health check backend | http://localhost:8000/up |
| OCR | http://localhost:5001/health |
| NLP | http://localhost:5002/health |

## Pengembangan Lokal

```bash
# Backend (di dalam container; PostgreSQL wajib karena phpunit.xml mem-pin postgres)
docker compose exec backend php artisan test
docker compose exec backend vendor/bin/pint --test

# Frontend
cd frontend
npm install
npm run dev          # Vite di :5173
npm run typecheck
npx vitest run       # CI-style, sekali jalan (npm run test:unit adalah watch mode)
npm run build        # build produksi; typecheck dijalankan terpisah
```

Perintah lengkap, gotcha lingkungan (kebijakan `_test`, queue worker, prefix portal, dsb.) ada di [AGENTS.md](AGENTS.md).

## Pengujian

| Jenis | Perintah |
|---|---|
| Backend | `docker compose exec backend php artisan test` |
| Backend format | `docker compose exec backend vendor/bin/pint` |
| Frontend typecheck | `cd frontend && npm run typecheck` |
| Frontend unit | `cd frontend && npx vitest run` |
| Frontend E2E | seed `E2eSeeder`, lalu `cd frontend && npm run test:e2e` (detail: [frontend/e2e/README.md](frontend/e2e/README.md)) |
| ML service | `GET /health` di `:5001` / `:5002` |

CI (`.github/workflows/ci.yml`) menjalankan lint, typecheck, unit, build, backend test, dan E2E Chromium/WebKit/mobile pada setiap pull request dan push ke `main`; workflow keamanan menjalankan CodeQL dan gitleaks.

## Keamanan

- **Jangan pernah commit file `.env`, kredensial, atau output build.** Salin dari `.env.example`.
- Seeder demo (`AdminSeeder`, `E2eSeeder`) berisi data dan kata sandi pengembangan — **jangan gunakan di produksi** dan jangan commit kredensial asli.
- Prefix portal admin (`PORTAL_INTERNAL_PREFIX`) adalah lapisan obscurity, bukan pengganti autentikasi — login admin tetap dilindungi MFA TOTP.
- Sesi memakai cookie HttpOnly (Sanctum stateful); frontend tidak pernah melihat bearer token di JavaScript.

## Kontribusi

1. Jangan commit langsung ke `main`. Buat branch terfokus: `feat/<scope>`, `fix/<scope>`, `refactor/<scope>`, `chore/<scope>`, `docs/<scope>`.
2. Branch dari `main` terbaru, satu perubahan per branch.
3. Jalankan pemeriksaan yang relevan (backend test + Pint di container, frontend typecheck + Vitest).
4. Buka pull request; `main` hanya diperbarui melalui merge.

## Dokumentasi Tambahan

- [AGENTS.md](AGENTS.md) — panduan agen/kontributor: perintah, arsitektur routing, gotcha pengujian
- [docs/ANALISIS-REDESIGN-MOBILE.md](docs/ANALISIS-REDESIGN-MOBILE.md) — analisis redesign mobile (responsif, persepsi visual, tata letak)
- [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) — catatan arsitektur
- [frontend/e2e/README.md](frontend/e2e/README.md) — akun E2E dan variabel lingkungan

## Lisensi

Belum ditentukan. Hubungi pemilik repositori untuk pertanyaan lisensi dan penggunaan.

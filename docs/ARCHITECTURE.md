# SABANA — Arsitektur & Runbook

Dokumen ini menjelaskan bentuk sistem saat ini dan prosedur operasionalnya. Untuk daftar temuan dan alasan refactor, lihat file analisis terpisah di `~/.opencode/plan/2026-12-09-sabana-analisis-menyeluruh.md`.

## 1. Topologi

| Service | Teknologi | Akses | Catatan |
|---|---|---|---|
| `frontend` | Vue 3 + Vite + Nginx | `:80` | SPA warga & admin |
| `backend` | Laravel 13 + Octane/FrankenPHP | `:8000` | REST API `/api/v1` |
| `backend_init` | Laravel CLI | — | `migrate --force`, lalu `db:seed --force` kecuali `SEED_ON_BOOT=false` |
| `postgres` | PostgreSQL 15 | internal | `sabana_test` untuk test |
| `redis` | Redis 7 | internal | cache, queue, rate limiter, lock |
| `sabana_search` | Elasticsearch 8 | internal | indeks warga & submission |
| `queue_worker` | Laravel queue worker | — | job AI, notifikasi, indexing |
| `scheduler` | Laravel scheduler | — | evaluasi & status program |
| `ocr_service` | FastAPI + EasyOCR | `:5001` internal | butuh `X-Internal-Token` |
| `nlp_service` | FastAPI + RapidFuzz | `:5002` internal | butuh `X-Internal-Token` |

## 2. Autentikasi

- Dua guard Sanctum yang **tidak boleh dicampur**:
  - `api` → `Citizen`, token `sabana_token`, prefix `/api/v1/citizen`.
  - `admin-api` → `Admin`, token `admin_token`, ability `admin`, prefix `/api/v1/<PORTAL_INTERNAL_PREFIX>`.
- `PORTAL_INTERNAL_PREFIX` (backend) harus sama dengan `VITE_ADMIN_PORTAL_PREFIX` (frontend).
- Frontend memakai satu abstraksi sesi: `frontend/src/lib/session.ts`.
- Guard router hanya untuk UX; backend tetap otoritatif.
- Idle timeout seragam 30 menit untuk warga dan admin, dengan peringatan 60 detik; gunakan `frontend/src/lib/session.ts` untuk membersihkan sesi.
- Login admin sengaja memakai pencarian NIP yang ketat: akun yang di-soft-delete tidak ditemukan dan mendapat pesan generik yang sama dengan NIP salah (mencegah enumerasi akun).
- **MFA admin (TOTP, RFC 6238)** wajib secara default (`ADMIN_MFA_REQUIRED`, kill-switch rollout): password yang benar hanya menghasilkan token tantangan `mfa-challenge` berumur 10 menit (ability bukan `admin`), bukan token penuh. Admin yang belum terdaftar wajib enroll pada login pertama (rahasia tersimpan terenkripsi, kode diverifikasi sebelum aktif, 8 kode pemulihan bcrypt sekali pakai); admin terdaftar memverifikasi kode — timestep yang sudah dipakai tidak bisa direplay (`totp_last_counter`). Token penuh ability `admin` (12 jam) terbit hanya setelah faktor kedua lolos. Nonaktifkan dari halaman profil admin (butuh kata sandi + kode). Sisi frontend menyimpan token tantangan hanya di memori selama handshake login. Akun hasil `AdminSeeder` sengaja belum terdaftar agar enrollment pertama terjadi pada login sungguhan; `E2eSeeder` mendaftarkan akun E2E dengan rahasia dev deterministik (`E2E_ADMIN_TOTP_SECRET`).

## 3. Model domain & integritas data

- Status submission adalah `App\Enums\SubmissionStatus` (string persisten tidak berubah); konstanta model lama dipertahankan sebagai alias.
- Satu definisi kuota (`QUOTA_STATUSES`) dipakai submit dan approve; guard mengunci baris program sebelum menghitung.
- Database menegakkan: satu disbursement per submission (`unique`), check constraint status submission/evaluasi yang valid, dan foreign key wilayah pada `evaluation_logs` (baris yatim dinull-kan saat migrasi).
- Transisi status yang diizinkan dinyatakan di `SubmissionStatus::allowedTargets()`.
- Riwayat warga dipaginasi per program di SQL (`paginateHistoryPrograms`), bukan dimuat seluruhnya ke memori.
- Kontrak API didokumentasikan di `docs/openapi.yaml`. Semua respons memakai satu envelope `{ success, message, data }`; `NormalizeApiEnvelope` middleware menerjemahkan envelope lama (`status: 'success'|'error'`) di lapisan HTTP, dan renderer exception langsung memakai bentuk kanonis.
- Outbox pattern diterapkan untuk jalur utama: submit/update pengajuan, verifikasi, penyaluran, evaluasi, dan pembatalan (hapus storage). Event ditulis dalam transaksi domain yang sama ke `outbox_events`; `ProcessOutboxEventsJob` (terjadwal tiap menit) mengklaim event jatuh tempo, men-dispatch job yang ada, dan mencatat retry/backoff hingga `failed`. Jalur OTP/auth dan otomasi program masih memakai dispatch `afterCommit()` — migrasi berikutnya, bukan campuran diam-diam tanpa pemilik.

## 4. Otorisasi wilayah admin

`App\Services\Admin\AdminRegionScope` adalah satu-satunya sumber kebenaran:

| Role | Jangkauan |
|---|---|
| `super_admin` | semua wilayah |
| `regency_admin` | `regency_id` sendiri |
| `district_admin` | `district_id` sendiri |
| `village_officer` | `village_id` sendiri |

Diterapkan pada:

- detail & seluruh aksi verifikasi (termasuk bulk complete),
- penyaluran,
- seluruh endpoint dashboard,
- persetujuan/penolakan evaluasi,
- kesembilan laporan PDF,
- pencarian/daftar warga serta detail/reset PIN warga,
- pengelolaan akun admin (`ensureSameRegion`).

Error lintas wilayah → `403`. Objek yang bukan milik warga → `404` (tidak membocorkan keberadaan).

## 5. Validasi & error

- Semua mutation warga memakai FormRequest:
  - `StoreAssistanceRequest`, `UpdateAssistanceRequest`.
  - Rule bersama: `ValidatesRegionHierarchy`, `ValidatesEvidenceFiles`.
  - Wilayah wajib ada di tabel dan konsisten (kecamatan → kabupaten, desa → kecamatan).
  - Bukti hanya JPG/PNG/PDF, maksimal 2MB; divalidasi ulang di `SubmissionFileHandler`.
- `App\Exceptions\DomainException` adalah **satu-satunya** exception yang pesannya boleh dikembalikan ke klien.
- Exception tak terduga dilaporkan dan dirender sebagai 500 generik oleh `bootstrap/app.php`.
- `ModelNotFoundException` → 404 JSON; `AuthenticationException` → 401; HTTP exception lain mempertahankan statusnya.

## 6. Kuota & perhitungan

- `AssistanceSubmission::QUOTA_STATUSES` dipakai baik saat submit maupun approve.
- `VerificationGuard` mengunci baris program (`lockForUpdate`) sebelum menghitung kuota.
- `SmartCalculationService` menormalkan skor terhadap total bobot yang benar-benar diproses; input tanpa data dilewati, bukan dianggap 0.

## 7. Cache & pencarian

- `CACHE_STORE=redis` wajib karena `Cache::tags()` dipakai di verifikasi, evaluasi, dan pencarian warga.
- `withCount('submissions')` dipakai langsung; accessor count yang basi sudah dihapus.
- Pencarian warga oleh admin non-super-admin memakai query PostgreSQL (`ilike`) yang discope; Elasticsearch hanya dipakai untuk super admin.

## 8. Service AI

- Backend mengirim header `X-Internal-Token` dari `config('services.*.internal_token')`.
- Nilai default lokal: `sabana-local-token`; set `INTERNAL_API_TOKEN` di produksi.
- `ALLOWED_ORIGINS` membatasi CORS.
- Whitelist URL OCR hanya host penyimpanan publik; tidak ada `localhost`/service internal.
- Batas: OCR 5MB ter-stream, `field_labels` maksimal 50, teks NLP maksimal 50.000 karakter, field maksimal 100.

## 9. Variabel lingkungan penting

| Variabel | Tempat | Fungsi |
|---|---|---|
| `PORTAL_INTERNAL_PREFIX` | root/backend | prefix rute admin |
| `VITE_ADMIN_PORTAL_PREFIX` | frontend | harus sama |
| `VITE_API_BASE_URL` | frontend | base URL klien warga |
| `VITE_API_URL` | frontend | base URL klien admin |
| `CACHE_STORE` | backend | `redis` |
| `INTERNAL_API_TOKEN` | backend + ML | shared secret |
| `ALLOWED_ORIGINS` | ML | CORS |
| `SEED_ON_BOOT` | root | `false` untuk hanya migrasi |

## 10. Runbook

### Menjalankan test

```bash
# Backend (container, PostgreSQL *_test)
docker compose run --rm --no-deps backend php artisan test --exclude-group=infrastructure
docker compose run --rm --no-deps backend vendor/bin/pint --test

# Frontend
cd frontend && npm run typecheck
cd frontend && npx vitest run
cd frontend && npm run build
```

Gunakan `--no-deps` agar kompos tidak menjalankan ulang `backend_init` yang melakukan seed.

### Startup

```bash
cp .env.example .env
# isi DB_USER, DB_PASSWORD, DB_NAME, ES_PASSWORD, REDIS_PASSWORD
docker compose up --build
```

Seeder bersifat idempoten; gunakan `SEED_ON_BOOT=false` bila hanya ingin migrasi.

### Health check

```bash
docker compose ps
curl -s http://localhost:8000/up
docker compose run --rm --no-deps backend curl -s http://sabana_ocr:5001/health
docker compose run --rm --no-deps backend curl -s http://sabana_nlp:5002/health
```

### Reindex Elasticsearch

```bash
docker compose exec backend php artisan sabana:reindex   # bila command tersedia
# atau kirim ulang IndexCitizenJob / SubmissionIndexingJob lewat queue
```

### Sentry production (wajib diisi pemilik)

Error reporting bersifat opsional secara kode, tetapi **wajib secara operasional di production**:
`sabana:health-check` terjadwal gagal bila `APP_ENV=production` tanpa DSN, dan
`AppServiceProvider` mencatat peringatan saat worker boot. DSN adalah nilai per-proyek
Sentry — tidak pernah di-commit; pemilik mengisinya di environment deployment:

1. Buat dua proyek Sentry (atau satu proyek dengan dua DSN terpisah): backend (Laravel)
   dan frontend (Vue). Salin DSN masing-masing.
2. Backend: isi `SENTRY_LARABACK_DSN` di `backend/.env` production, lalu restart worker
   (`docker compose restart backend queue_worker scheduler`) atau `octane:reload`.
3. Frontend: isi `VITE_SENTRY_DSN` **sebelum `npm run build`** — nilainya tertanam pada
   bundle saat build time. Build production tanpa nilai ini mencetak peringatan konsol
   `[SABANA] VITE_SENTRY_DSN is not set ...`.
4. Verifikasi: picu satu error uji terkontrol (mis. `report(new \RuntimeException('sentry probe'))`
   lewat tinker) dan pastikan event muncul di Sentry backend; muat ulang frontend dan
   picu error konsol untuk proyek frontend.
5. Aktifkan alert eksternal di Sentry: issue baru pertama kali, dan lonjakan error
   (mis. >10 event/10 menit) ke kanal yang dipantau on-call. `send_default_pii=false`
   sudah disetel di kedua sisi, jadi alert tidak membawa PII.

### Observasi yang disarankan

- Job gagal: pantau tabel `failed_jobs` dan log `queue_worker`.
- 5xx: log `backend` + response generik (detail hanya di log).
- Latency OCR/NLP: catat waktu di `AnalyzeEvidenceJob`.
- Queue backlog: `docker compose exec backend php artisan queue:monitor redis`.

## 11. Piramida pengujian

| Level | Cakupan di repositori |
|---|---|
| Unit | `tests/Unit/**` (PHP) dan spec `src/**/__test__` untuk util/composable/service murni; blok BVA, equivalence, edge, happy/negative tersedia |
| Component | Spec `.vue` dengan `@vue/test-utils` untuk props, event, dan reaktivitas |
| Integration | `tests/Feature/**` + `tests/Feature/Integration/**`: kontrak JSON, otorisasi, race kuota (lock nyata), idempotency submit, transisi status, rate limit, rollback |
| E2E | `frontend/e2e/**` dengan Playwright: auth, otorisasi, registrasi/OTP (batas UI), lupa/ganti PIN, profil, alur pengajuan + revisi + riwayat/kwitansi, seluruh modul admin (verifikasi, penyaluran, evaluasi, warga, akun, program, laporan, SPK, aktivitas, profil), a11y/keyboard, dan form kontak publik |
| Non-fungsional | `tests/Feature/FrankenPHPRobustnessTest` dan `tests/Feature/Infrastructure/**` — di luar piramida, dijalankan terpisah di staging |

Playwright dijalankan pada Chromium, WebKit, Mobile Chrome, dan Mobile Safari. CI menginstal browser `chromium webkit`.

## 12. Alur pengajuan (ringkas)

```
register → OTP (WA) → verified
submit → quota lock → simpan submission + evidence → job (OCR/NLP, SMART, index)
verify → validated → disburse → completed
evaluasi 6 bulan → evaluation_pending → submission baru → approve/revoke
```

Setiap transisi dicatat di `submission_verifications` / `evaluation_logs` dan `activity_logs`.

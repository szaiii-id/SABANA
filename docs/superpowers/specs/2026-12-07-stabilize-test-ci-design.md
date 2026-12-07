# Stabilize Test & CI for SABANA — Design

**Date:** 2026-12-07

## Intent

SABANA belum siap rilis dan test suite-nya belum bisa dipercaya: CI merah, spec frontend diduplikasi, test backend bergantung pada infra yang tidak ada di runner. Sebelum refactor modularisasi dan perbaikan mobile, kita butuh safety net yang hijau dan jujur.

## Goals

- `npm run typecheck`, `npx vitest run`, `npm run build`, `php artisan test --exclude-group=infrastructure`, dan `npx playwright test` lolos dari checkout bersih.
- Satu lokasi kanonik per target test frontend; tidak ada pasangan `__test__`/`__tests__` yang menduplikasi komponen yang sama.
- Test yang butuh Elasticsearch / FrankenPHP / hostname docker diberi group `infrastructure` dan tidak dijalankan di CI harian.
- Tidak ada test yang dihapus hanya untuk membuat CI hijau; test yang salah diperbaiki agar tetap menangkap bug.

## Non-goals

- Refactor arsitektur besar, penghapusan file duplikat source, dan perbaikan mobile (phase berikutnya).
- Menambah cakupan test baru di luar perbaikan yang diperlukan untuk hijau.
- Performance/load testing.

## Constraints

- Backend test wajib dijalankan di container `backend` (phpunit.xml memakai `DB_HOST=postgres`, `RefreshDatabase`, tanpa SQLite).
- Frontend: Node 22, Vitest 4, `@vue/test-utils`, Playwright 1.65.
- Setiap perubahan lewat branch; tidak commit langsung ke `main`.
- `date-fns`, `chart.js`, `vue-chartjs`, `laravel-vite-plugin` tidak dihapus di phase ini (pembersihan dependency masuk phase refactor).

## Approaches

1. **Stabilize first (chosen).** Perbaiki grouping test backend, perbaiki test stale, satukan spec frontend, lalu pastikan CI hijau. Trade-off: butuh waktu sebelum perbaikan fitur terlihat, tapi refactor berikutnya punya jaring pengaman.
2. **Modularize first.** Ekstrak god service/composable dengan characterization test sambil CI merah. Ditolak: terlalu berisiko untuk aplikasi yang belum selesai.
3. **Rewrite besar.** Ditolak: paling disruptif dan tidak sesuai kondisi aplikasi.

## Design

### Backend
- Tambahkan `#[Group('infrastructure')]` / `@group infrastructure` pada test yang membutuhkan Elasticsearch, FrankenPHP, atau hostname container.
- Perbaiki test yang benar-benar salah: `StoreProgramRequestTest` (quota nullable & all-valid), `AssistanceRepositoryTest` (UUID dipakai sebagai array offset).
- Tambah langkah `vendor/bin/pint --test` di job `backend` CI.

### Frontend
- Pilih satu direktori kanonik per target. Untuk 13 pasangan, `__test__` (83 file, mayoritas hijau) tetap dipakai; `__tests__` yang stale diperbaiki atau dialihkan ke `__test__` bila memang duplikat. Tidak ada penghapusan test tanpa porting kasus unik.
- Perbaiki 33 kegagalan: mock/router injection, localStorage fixture, teks lokal, jumlah argumen `downloadPdf`, dan validasi `useProgramForm`.
- Pertahankan E2E yang sudah hijau.

### CI & docs
- Job `frontend`, `backend`, `e2e` harus hijau; artifact Playwright tetap diunggah saat gagal.
- Perbarui `AGENTS.md` dan skill `sabana-docker-testing` agar tidak menyebut "Pest 4" dan tidak claiming chart.js hanya ada di root.

## Review focus

- Test yang butuh infra eksternal tidak boleh lolos hanya karena di-skip diam-diam.
- Perubahan ekspektasi teks harus mencerminkan UI yang benar, bukan sekadar membuat assertion hijau.
- `downloadPdf` harus dipanggil dengan signature aktual (1 argumen).
- Rate limiting tidak boleh membuat E2E flaky saat dijalankan berulang.

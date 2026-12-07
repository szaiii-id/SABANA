# Shared UI & Mobile Responsiveness — Design

**Date:** 2026-12-07

## Intent

SABANA saat ini memiliki layout dashboard yang mengunci sidebar 260px di semua lebar layar dan navbar publik tanpa menu mobile. Ini menyulitkan pengguna warga/pegawai di handphone. Phase ini membuat struktur layout responsif dan mengurangi duplikasi komponen UI, dengan jaring pengaman test yang sudah hijau.

## Goals

- Kedua dashboard (warga & admin) bisa dipakai di layar < 768px: sidebar bisa dibuka/tutup, konten tidak terpotong.
- Navbar publik punya menu hamburger yang berfungsi.
- Tidak ada perubahan pada logika bisnis, rute, atau kontrak API.

## Non-goals

- Refactor god service backend.
- Menyatukan `errorHandler.ts` warga/admin (semantiknya memang berbeda dan banyak test yang bergantung pada path masing-masing).
- Perubahan besar pada halaman auth.

## Constraints

- Tailwind CSS 4, Vue 3.5 Composition API.
- Semua test harus tetap hijau: Vitest, Playwright, Pest, Pint.
- Perubahan lewat branch `refactor/shared-ui-and-mobile`.

## Approaches

1. **Responsive layout + dedupe ringan (chosen).** Ubah grid menjadi mobile-first, tambahkan toggle sidebar, tambahkan hamburger navbar. Risiko rendah, manfaat langsung terlihat.
2. **Rewrite seluruh layout system.** Terlalu besar dan berisiko mengganggu test komponen.
3. **Hanya CSS media query.** Tidak cukup karena sidebar butuh state buka/tutup.

## Design

- `src/layouts/DashboardLayout.vue`: `sidebarOpen` ref, tombol toggle `lg:hidden`, grid `grid-cols-1 lg:grid-cols-[260px_1fr]`.
- `src/admin/layouts/AdminDashboardLayout.vue`: pola sama dengan breakpoint `lg`.
- `src/components/layout/Navbar.vue`: `menuOpen` ref, tombol `md:hidden`, panel menu di bawah nav, padding responsif.
- Tutup otomatis menu/sidebar saat navigasi router untuk menghindari menu menggantung.

## Review focus

- Sidebar tidak boleh menghalangi konten di mobile.
- Toggle harus punya `aria-label` dan `aria-expanded`.
- Test yang mem-mount layout/navbar harus tetap lulus.

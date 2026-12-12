# Analisis Redesign Mobile SABANA

**Status:** Analisis — perbaikan mobile pada dokumen ini telah diimplementasikan di branch `feat/mobile-redesign` (drawer + bottom nav, kartu mobile verifikasi, sticky action bar wizard, kontras/tipografi, emoji → Heroicons). Desktop tidak diubah.

> **Addendum putaran 2 (13 Des 2026, branch `feat/mobile-polish-round2`):** seluruh tabel admin menjadi kartu di mobile (matriks SPK tetap scroll dengan hint), skala teks mobile diturunkan di landing/dashboard/SPK, header Evaluasi dan kartu Riwayat ditata ulang, layar sukses diperkecil proporsinya dengan kode lacak satu baris, navbar mobile memakai pola hamburger-kiri/logo-tengah/aksi-kanan, badge dekoratif tanpa fungsi dihapus, permukaan konten mobile menjadi 1 box, dan label workspace admin kini Bahasa Indonesia.
**Tanggal:** 12 Desember 2026
**Cakupan:** Tampilan mobile (`< lg`). Desktop/laptop dipertahankan apa adanya, kecuali penggantian emoji menjadi ikon yang justru membuat desktop lebih konsisten.
**Bukti visual:** 62 screenshot mobile di `docs/screenshots/mobile/` (Pixel-width, full-page) dan 59 screenshot laptop di `docs/screenshots/laptop/`.
**Metode:** Skill Impeccable (`critique` + `audit` + `adapt` + `typeset` + `layout`), Responsive Design, Web Interface Guidelines, dan WCAG Audit Patterns. Critique Impeccable dijalankan dual-agent: Assessment A (review desain) dan Assessment B (detector + bukti screenshot) secara terpisah.

---

## Ringkasan eksekutif

Mobile SABANA saat ini bukan dirancang mobile-first, melainkan **desktop yang ditumpuk vertikal**. Fondasi visualnya sudah bagus: palet hijau-utama `#1B4332`, hijau-terang `#2D6A4F`, emas `#D4A373`, emas-teks `#8C5A24`, dan krem `#FAF6F0` (`frontend/src/style.css`) konsisten di semua permukaan, dan ikon garis Heroicons sudah menjadi bahasa visual di banyak komponen.

Masalahnya ada di tiga lapis yang harus diperbaiki sekaligus:

1. **Responsif** — sejumlah elemen overflow/terpotong di lebar HP.
2. **Persepsi mata manusia** — yang pertama terlihat oleh mata sering bukan aksi utama; tipografi ALL-CAPS ber-spasi lebar dan italic display melelahkan; beberapa pasangan warna gagal kontras secara terukur.
3. **Tata letak (layout)** — urutan baca terbalik, pengelompokan ditambal kartu bersarang, semua rata tengah, ritme datar, aksi utama jauh dari jangkauan jempol, dan topologi desktop (tabel, filter terbuka, modal tengah) dipaksakan ke layar sentuh.

**Skor kesehatan desain mobile (Impeccable critique, Nielsen): 14/40 — Poor.**
**Skor audit teknis pendukung: 7/20 — Poor** (Accessibility 1, Performance 1, Theming 2, Responsive 1, Implementation Integrity 2).

Desktop yang dinilai baik oleh pemilik produk akan jauh lebih tinggi; skor ini khusus mobile.

## Skor heuristik Nielsen (mobile keseluruhan)

Mode: landing = Persuade; dashboard/wizard/admin = Operate. Semua 10 heuristik berlaku, maksimum 40.

| # | Heuristic | Skor | Isu kunci |
|---|---|---|---|
| 1 | Visibility of System Status | 2 | Stepper dan countdown OTP bagus; kolom Skor/Status/Aksi tabel tak terlihat di mobile |
| 2 | Match System / Real World | 2 | Bahasa Indonesia alami untuk warga; admin bocor Inggris dari nama route (“WORKSPACE DISBURSEMENTS”, “PENDING”), tanggal `mm/dd/yyyy` |
| 3 | User Control and Freedom | 2 | Ada Kembali/Batal; tidak ada draft wizard, tidak ada undo Setujui/Tolak/Salurkan |
| 4 | Consistency and Standards | 1 | “KELUAR” pill vs “Keluar”+ikon; status EN vs ID; emoji vs Heroicons |
| 5 | Error Prevention | 1 | Konfirmasi penyaluran bagus; foto KTP >2MB/blur baru ditolak belakangan |
| 6 | Recognition Rather Than Recall | 1 | 6 menu warga dan 12 menu admin tersembunyi di hamburger; Step 3 tidak merangkum Step 1–2 |
| 7 | Flexibility and Efficiency | 1 | Bulk-action verifikasi tak terjangkau di mobile; tidak ada shortcut/draft/filter tersimpan |
| 8 | Aesthetic and Minimalist Design | 1 | Blob beranimasi 15–18 detik di semua layout Operate + kartu setengah kosong |
| 9 | Error Recovery | 2 | Error inline per field bagus; pesan generik tetap dilempar ke atas, batas 2MB tanpa jalur kompres |
| 10 | Help and Documentation | 1 | Tidak ada contoh foto berkas yang benar, penjelasan Skor SMART, atau bantuan kontekstual |
| **Total** | | **14/40** | **Poor — major overhaul mobile diperlukan** |

**Cognitive load: 6 dari 8 checklist gagal** (hanya Grouping yang lolos). Decision point dengan >4 opsi terlihat: sidebar admin 12 item (`32-admin-menu-mobile.png`), menu warga 6 item (`12-dashboard-warga-menu.png`), 4 kontrol filter + tabel sekaligus di antrean verifikasi (`36-admin-verifikasi.png`).

**Perjalanan emosional:** puncak awal di landing → login (`01` → `03-…png`: janji kuat, lalu form tenang yang disiplin). Lembah terdalam ada di dua tempat: OTP (`07-verify-otp.png` — nomor ter-masking menimbulkan ragu, tombol tampak mati, countdown tanpa jalan keluar) dan unggah berkas (`17-…png` — dropzone raksasa, batas 2MB, tombol kirim terpotong). Akhir terbaik ada di modal konfirmasi penyaluran (`47-…png`).

---

## Temuan P0 — rusak secara responsif

### P0-1. Tombol kirim final warga terpotong dan menimpa “Kembali”

- **Di mana:** `17-ajukan-langkah3-berkas.png`; penyebab di source `frontend/src/components/assistance/AssistanceStep3.vue:62-68` — footer `justify-between` tanpa wrap/gap dengan tombol `px-16 py-6` dan `tracking-[0.4em]`.
- **Dampak:** satu-satunya jalan menyelesaikan pengajuan secara fisik tidak muat; tap bisa mengenai area yang salah.
- **Fix:** sticky bottom action bar mobile — “Kirim Pengajuan” full-width (min-height 52px), “Kembali” sebagai tombol di atasnya. Uji pada 360px dengan font-scale sistem 1.3.

### P0-2. Header admin overflow — identitas dan “Keluar” hilang

- **Di mana:** `31-`, `36-`, `38-`, `46-`, `47-admin-*.png`; penyebab `frontend/src/admin/components/layout/AdminNavbar.vue:2,12-37` — flex `px-8` tanpa `min-w-0`/`truncate`.
- **Dampak:** nama/role admin menjadi 4 baris, tombol “Keluar” keluar layar (terlihat “Kelua…”). Elemen keamanan justru yang terpotong, di setiap layar admin mobile.
- **Fix:** header mobile ringkas — route aktif satu baris (truncate) + avatar; nama/role/Keluar pindah ke sheet profil.

### P0-3. Tabel verifikasi menyembunyikan aksi utama

- **Di mana:** `36-admin-verifikasi.png`; `frontend/src/admin/components/verification/VerificationTable.vue:24-48` memakai `overflow-x-auto` dengan 6–7 kolom.
- **Dampak:** hanya “WARGA” dan “PROGRAM” terbaca; Skor SMART, Status, dan tombol Detail terpotong di luar layar tanpa indikasi geser.
- **Fix:** di bawah breakpoint tabel, render sebagai daftar kartu (nama + NIK menonjol, badge status, rekomendasi ringkas, tombol Detail full-width ≥44px). Tabel hanya untuk layar lebar.

---

## Temuan P1 — beban nyata di mata dan tangan manusia

### P1-1. Upload berkas tidak dirancang untuk kamera HP nyata

- Dropzone `h-72` (288px) per dokumen (`AssistanceStep3.vue:34`) menelan layar; label “Ganti Berkas” hanya muncul saat hover (`AssistanceStep3.vue:41-44`) — tidak ada hover di sentuhan/keyboard/screen reader.
- Batas 2MB ditolak setelah file dipilih (`AssistanceStep3.vue:146-150`) tanpa kompres otomatis; foto KTP dari HP murah hampir selalu >2MB atau miring/blur.
- Teks “MAKS. 2MB” dan “Boleh Kosong” memakai `#DEB887` di atas krem.
- **Fix:** kompres di klien + progres kecil; tombol Ganti/Hapus selalu terlihat; contoh mini “foto yang diterima vs ditolak”; dropzone kosong ±160px di mobile; warna teks ke token `gold-text`.

### P1-2. Detail verifikasi: keputusan mendahului bukti

- Di `38-admin-verifikasi-detail.png`, blok AKSI (Setujui/Tolak/Revisi) muncul *sebelum* DOKUMEN BUKTI; tombol “Rincian” menimpa tepi kartu Skor SMART.
- Petugas didorong menyetujui sebelum memeriksa — pagar “periksa semua dokumen” ada, tetapi urutan ruang melawannya.
- **Fix:** susun ulang bukti-first: checklist dokumen → preview → sticky action bar; Setujui nonaktif sampai semua dokumen wajib terverifikasi, dengan alasan yang terjangkar (“2 dokumen belum diperiksa”).

### P1-3. Kartu penyaluran tertimpa tombolnya sendiri

- Di `46-admin-penyaluran.png`, tombol “Salurkan” menutup NIK, nominal (“Rp / 500.000” pecah dua baris), dan teks metode (“Tunai”) di setiap kartu.
- Modal konfirmasi (`47-…png`) adalah pola yang sudah bagus, tetapi belum menampilkan NIP + desa/akun tujuan sebagai pengaman salah orang.
- **Fix:** tombol turun ke baris bawah full-width; konfirmasi tambahkan NIP, desa, dan catatan bukti serah untuk tunai.

---

## Sudut pandang mata manusia (persepsi visual)

### Pandangan pertama 3 detik (squint test)

Buramkan screenshot dan tanya: apa yang paling menonjol? Jawabannya sering salah:

- **Landing (`01-beranda.png`)** — mata membaca poster “KEADILAN / UNTUK / BANUA.” satu kata per baris; CTA tenggelam di bawah fold; tidak ada wajah manusia, foto kantor desa, atau bukti nyata. Dalam 3 detik pertama, mata tidak menemukan alasan percaya.
- **Dashboard warga (`11-…png`)** — titik fokus adalah teks kosong raksasa italic “Belum ada riwayat pengajuan yang tersedia.”, bukan tombol “MULAI DAFTAR BARU”. Hierarki terbalik.
- **Step 3 (`17-…png`)** — dropzone kosong paling dominan; tombol kirim terpotong. Di momen komitmen tertinggi, mata menangkap ruang kosong.
- **Admin (`31/36-…png`)** — mata membaca word-salad “WORKSPACE / E2E Super Admin SUPER ADMIN” yang bertumpuk; perhatian habis di header sebelum sampai tugas.

### Tipografi yang melelahkan

- **ALL-CAPS + letter-spacing 0,2–0,4em di label dan tombol.** Manusia membaca dari bentuk kata; spasi lebar antar huruf merusak bentuk itu. “KIRIM PENGAJUAN” dan “MASUK KE LAYANAN” harus dibaca per huruf — lambat terutama bagi lansia dan pembaca huruf rendah.
- **Italic black untuk kalimat penting** (empty state, sapaan) menurunkan keterbacaan bagi low-vision.
- **Heading pecah per kata** di hero mobile (“PROGRAM / BANTUAN / TEPAT / SASARAN.”) — perlu `text-wrap: balance`.
- **Angka tidak punya jangkar:** “Rp / 500.000” pecah baris, NIK dan angka tabel rata tengah, menghilangkan rel baca kiri. Perlu `tabular-nums` + rata kiri.
- Seksinya Login warga adalah pengecualian yang baik: satu kolom, `inputmode="numeric"`, floating label, `aria-invalid` + `aria-describedby` per field (`Login.vue:127-207`). Standar ini harus menular ke wizard.

### Kontras terukur

Rasio dihitung dari token aktual di `frontend/src/style.css`:

| Pasangan | Rasio | Vonis |
|---|---|---|
| `#DEB887` (“MAKS. 2MB”, “Boleh Kosong”) di krem `#FDF8F1` | **1,76:1** | Gagal total untuk teks 12px (butuh 4,5:1) |
| Putih di `emerald-500` (ujung terang gradien tombol Setujui) | **2,54:1** | Keputusan uang; teks nyaris tak terbaca, lebih buruk saat disabled `opacity-40` |
| Putih di `emerald-600` | 3,77:1 | Masih di bawah 4,5:1 untuk teks kecil |
| Hint amber “periksa dokumen” di `amber-50` | 3,07:1 | Di bawah ambang teks kecil |
| `sage` `#6B705C` di krem | 4,76:1 | Lolos tipis di atas kertas; di bawah matahari layar HP murah praktis hilang |
| `gold-text` `#8C5A24` di krem | 5,41:1 | Lolos AA; sebagai label 12px ALL-CAPS terasa tipis |
| Putih di `primary-light` `#2D6A4F` | 6,39:1 | Baik |
| Putih di `primary` `#1B4332` | 11,08:1 | Sangat baik |
| Emas `#D4A373` di `primary` (display besar) | 4,90:1 | Lolos untuk teks besar |

Palet pastel krem–sand–gold elegan di dalam ruangan, tetapi rentang luminansinya sempit: di luar ruangan, batas kartu dan teks sekunder lenyap. Untuk layanan publik, keterbacaan di bawah matahari lebih penting daripada kelembutan. Selain itu makna skor yang hanya mengandalkan warna hijau→merah (`VerificationTable.vue:199-205`) gagal bagi pengguna buta warna — selalu pasangkan teks label.

### Kepercayaan dan rasa

- Bantuan publik dinilai dari wajah manusia dan bukti nyata. Landing tanpa foto warga/kantor desa berizin, kartu program berikon kubus generik — mata tidak menemukan “ini untuk saya”.
- Sapaan ceria acak (`DashboardNavbar.vue:49-74`, dipilih `Math.random()` per mount) muncul juga di tengah wizard (`13-…png`, `17-…png`) — nada santai di momen cemas terasa tidak memahami.
- Empty-state selebratoris raksasa untuk warga yang belum punya riwayat terasa membingungkan, bukan membantu.
- Bentuk pill super-lembut + blob pastel memberi rasa fintech/fashion; untuk uang bantuan, persepsi “serius dan aman” lebih penting. Identitas hijau–emas dipertahankan; kelucuan bentuk dikurangi di permukaan Operate.

---

## Sudut pandang tata letak (layout)

Prinsip yang dipakai: *squint test*, grouping, rhythm, struktur, density, adaptation, extremes (Impeccable `layout`), plus kaidah responsive mobile-first, container, fluid, dan touch target 44px.

### Masalah tata letak sistemik

1. **Urutan baca terbalik.** Grid mobile `DashboardLayout.vue:9` menyusun logo → navbar sapaan → sidebar → konten. Menu terbuka menyisip sebelum konten dan mendorong tugas utama ke bawah fold (`12-dashboard-warga-menu.png`). Urutan visual juga tidak sama dengan urutan DOM/fokus — pengguna keyboard/screen reader “membaca” halaman dalam urutan berbeda dengan yang dilihat mata.
2. **Pengelompokan ditambal kartu, bukan kedekatan.** Kartu di dalam kartu di dalam kartu (`DashboardLayout.vue:39` → kartu halaman → kartu isi). Item terkait terpisah oleh blok Aksi (detail verifikasi), sementara yang tidak terkait digabung (sapaan + KELUAR).
3. **Semua rata tengah.** Header wizard, judul langkah, label dokumen, sel tabel — rata tengah menghilangkan rel baca kiri dan memaksa mata mencari titik awal baru di setiap baris.
4. **Ritme datar.** Satu nilai spacing diulang sampai semua elemen berbobot sama; tidak ada kadens pengelompokan. Sebaliknya ruang mati besar muncul di tempat salah: kartu “Data Saya” (`11-…png`) ikon di atas, teks jauh di bawah, tengah kosong; kartu ringkasan admin berisi angka 0 tetap sebesar kartu berisi data.
5. **Aksi utama jauh dari jempol.** Hamburger kanan-atas, “Kembali” teks kecil, tombol kirim mengambang — semuanya di zona sulit jangkau satu tangan. Pola mobile yang benar adalah *thumb zone*: aksi primer di bawah dan sticky.
6. **Header tidak sticky.** Logo + hamburger ikut scroll hilang; saat wizard panjang atau antrean digulir, konteks posisi dan jalan keluar lenyap. Stepper wizard juga tidak menempel.
7. **Topologi desktop dipaksa ke mobile.** Tabel 6–7 kolom, filter 4 kontrol terbuka permanen sebelum hasil pertama, modal tengah dengan ruang mati di sisi — struktur ini menjawab pertanyaan desktop, bukan tugas petugas lapangan satu tangan.
8. **Duplikasi dan truncation tanpa desain.** Status “DISALURKAN” muncul tiga kali dalam satu kartu riwayat (`24-riwayat.png`); judul terpotong “Program Bantuan E…”, eyebrow gradasi terpotong “RESM …” — layout kalah oleh konten, bukan pemotongan yang disengaja.

### Tata letak usulan per layar

**Dashboard warga** — header satu baris ringkas (sticky), kartu status horizontal ringkas (angka + label + panah), CTA “Ajukan Bantuan” tepat di bawahnya, grid aksi cepat 2 kolom (Data Saya / Lapor / Keamanan / Riwayat), bottom navigation untuk tugas utama. Sapaan acak satu baris saja, bukan kartu penuh.

**Wizard pengajuan bantuan** — stepper mini sticky (“Langkah 2 dari 3” + progress bar + nama program); ringkasan pilihan langkah sebelumnya selalu terlihat (menghapus beban ingat); daftar dokumen ringkas; action bar sticky bawah: “Kembali” di kiri, tombol utama `flex-1 min-w-0`. Berlaku untuk ketiga langkah dan halaman edit revisi.

**Riwayat & detail pengajuan warga** — kartu: baris atas ikon + judul (wrap 2 baris) + pill status **sekali**; baris meta (tanggal, metode); timeline horizontal 3 titik berlabel; footer aksi Bukti/Detail sejajar. Menghilangkan duplikasi status dan tombol panah `>` tanpa label.

**Antrean verifikasi admin** — kolom pencarian sticky; tombol “Filter” membuka bottom sheet, filter aktif menjadi chip yang bisa dihapus; hasil daftar kartu (nama + NIK menonjol, pill status, skor/rekomendasi ringkas, Detail full-width ≥44px); bulk-action tetap di desktop. Kontrol sort diberi label teks, bukan hanya glif `⇅`.

**Detail verifikasi admin** — bukti-first: checklist dokumen + preview dulu, info ringkas (program/skor/lokasi) sesudahnya atau dapat diciutkan, lalu sticky action bar bawah (Setujui primer solid kontras cukup, Tolak/Revisi sekunder, alasan nonaktif tepat di atas tombol). Grid info detail 1 kolom di mobile agar lokasi tidak wrap 4 baris dan “Rincian” tidak terjepit.

**Penyaluran** — kartu: nama/NIK/pill status → meta program·nominal·metode sebaris → checkbox + tombol “Salurkan” baris bawah. Konfirmasi mempertahankan pola yang sudah baik, ditambah NIP, desa, dan catatan bukti serah untuk tunai.

**Dashboard admin** — metrik menjadi grid 2×2 ringkas; tab “Per Kabupaten/Kecamatan/Desa” menjadi segment control scroll horizontal satu baris, bukan wrap 2 baris.

**Landing (Persuade)** — hero dipadatkan agar CTA terlihat tanpa scroll jauh, `text-wrap: balance`, bukti manusiawi (foto warga/kantor desa berizin), daftar program menjadi kartu horizontal snap-scroll, CTA “Masuk/Daftar” sticky setelah hero terlewat.

**Modal form panjang admin (program/akun/pendaftaran)** — bottom sheet `max-h-[92dvh]` dengan header/footer sticky, field satu kolom ≥44px, label tanggal Indonesia. Modal konfirmasi pendek tetap tengah.

### Aturan ruang mobile yang diusulkan

- Padding kontainer luar 12–16px; maksimal **2 lapis kartu bersarang**; radius konten ±20px di mobile (desktop tidak berubah).
- Teks **start-aligned** secara default; center hanya untuk dialog, empty-state, dan hero Persuade.
- Ritme spacing bertingkat 8 / 12 / 16 / 24 — sempit untuk item sekelompok, longgar antar kelompok.
- Header, stepper, dan action bar bersifat sticky dengan `env(safe-area-inset-*)`; drawer/bottom-sheet diletakkan di akhir DOM agar urutan fokus mengikuti urutan visual.
- Aksi primer selalu di zona jempol bawah; semua target sentuh ≥44px, termasuk tombol teks “Kembali” dan chip filter.
- Breakpoint diseragamkan berdasarkan konten: mobile `< lg`, desktop `≥ lg` (saat ini admin mencampur `md` dan `lg`).

---

## Ikon: hapus emoji, pakai ikon yang sudah ada

Disepakati: semua emoji yang tampil ke user diganti ikon. Project sudah memasang `@heroicons/vue` dan ikon garisnya sudah dipakai di sidebar, riwayat, detail, dan banyak komponen lain — **tidak perlu gambar/PNG baru** (PNG dari screenshot akan blur dan tidak konsisten).

**Standar ikon:** Heroicons 24 outline, 24px dengan stroke 2 di mobile (stroke tipis 1,5 hilang di layar murah/cahaya terang), di dalam chip berwarna bila menjadi penanda kategori; ikon asing selalu ditemani label teks.

**Inventaris emoji UI (22 kemunculan di 12 file, terverifikasi):**

| File | Emoji | Pengganti |
|---|---|---|
| `components/home/HeroSection.vue:53,78` | 🛡️ 🎯 | `ShieldCheckIcon`, `FlagIcon` |
| `components/home/KontakSection.vue:64,74` | 💬 ✉️ | `ChatBubbleLeftEllipsisIcon`, `EnvelopeIcon` |
| `components/home/TentangSection.vue:76` | ⚖️ (`text-9xl`) | `ScaleIcon` ukuran wajar |
| `components/assistance/AssistanceStep3.vue:26,57` | ⚠ | `ExclamationTriangleIcon` inline |
| `components/assistance/fields/TabDataDiri.vue:22` | ⚠ | `ExclamationTriangleIcon` inline |
| `pages/auth/Register.vue:24,57` | ✎ ⚠ | `PencilSquareIcon`, `ExclamationTriangleIcon` |
| `pages/auth/ResetPin.vue:27` | ⚠️ | `ExclamationTriangleIcon` |
| `admin/components/verification/detail/EvidenceGallery.vue:51` | ⚠ | `ExclamationTriangleIcon` inline |
| `admin/components/verification/VerificationActions.vue:150` | ✏️ (prefix label) | Hapus dari string label; ikon di komponen bila perlu |
| `admin/components/program/criteria/InputDataSection.vue:88,95,167,174` | ⚠ 💡 | `ExclamationTriangleIcon`, `LightBulbIcon` |
| `admin/components/program/criteria/DokumenWajibSection.vue:44,68,86,87` | 🔴 🟢 | `<span>` dot berwarna + teks “Wajib/Opsional” |
| `admin/pages/reports/Index.vue:53` | 📊 | `ChartBarIcon` inline |

Di luar UI masih ada emoji di komentar kode dan test (`✅`, `❌`) — tidak tampil ke user; pembersihan menyeluruh bersifat opsional. Test `TabDataDiri.spec.ts:96` yang meng-assert karakter `⚠` perlu diperbarui.

Detector Impeccable (Assessment B) menemukan 3 hal lain: `side-tab` yang benar di banner error `Assistance.vue:201`, `animate-bounce` yang benar di overlay `Assistance.vue:195`, dan 1 false positive (`border-b-2` di `SmartScoreBreakdown.vue:9` sebenarnya divider header modal).

---

## Persona red flags (ringkas)

- **Casey — pengguna mobile terinterupsi:** hamburger kanan-atas di luar zona jempol; wizard tanpa draft sehingga berkas hilang saat unmount (`AssistanceStep3.vue:134-138`) dan idle-logout 30 menit (`DashboardLayout.vue:76-83`) dapat memotong pengisian; admin harus geser horizontal lalu vertikal untuk satu keputusan; blob 15 detik dan tekstur eksternal `transparenttextures.com` (`LandingLayout.vue:8`) membebani CPU/koneksi lambat.
- **Jordan — warga pertama kali:** Step 1 tidak menjawab “saya berhak yang mana?” (`13-…png`); Step 3 tanpa petunjuk foto; istilah “SPK”, “Skor SMART”, “Tidak mendeteksi kemiripan” tanpa penjelasan (`38-…png`); sapaan ceria acak di momen cemas.
- **Sam — pengguna aksesibilitas:** “Ganti Berkas” hover-only (`AssistanceStep3.vue:41-44`); sel tabel `td @click` tanpa keyboard (`VerificationTable.vue:94-119`); kontras `#DEB887` gagal AA; makna skor hanya warna; nol penanganan `prefers-reduced-motion` di seluruh `frontend/src`; target kecil (pagination `px-3 py-1.5`, checkbox 20px). Nilai plus yang harus dipertahankan: hamburger `aria-expanded`, Login dengan `aria-invalid`/`aria-describedby`.

---

## Rencana implementasi bertahap

Shell dan pola responsif hanya memakai class mobile (`< lg`) agar desktop tidak berubah.

1. **Fondasi shell mobile** — drawer overlay warga/admin (bukan sidebar inline), bottom navigation tugas utama, header ringkas sticky warga dan admin, safe-area, kunci scroll saat drawer/sheet terbuka, urutan DOM mengikuti urutan visual.
2. **Perbaikan P0** — footer wizard menjadi sticky action bar; header admin dipadatkan; tabel verifikasi menjadi daftar kartu di mobile.
3. **Pola tata letak** — tabel→kartu untuk pendaftaran warga, penyaluran, evaluasi, log aktivitas, akun, SPK; filter menjadi bottom sheet + chip aktif; modal form panjang menjadi bottom sheet dengan footer sticky; detail verifikasi bukti-first dengan sticky action bar.
4. **Persepsi & tipografi** — perbaiki pasangan kontras gagal; label sentence case; tracking tombol ≤0,08em; italic hanya display Persuade; heading `text-wrap: balance`; angka `tabular-nums` rata kiri; ikon mobile 24px/stroke 2; matikan animasi blob di mobile dan hormati `prefers-reduced-motion`.
5. **Emoji → Heroicons** sesuai tabel inventaris + pembaruan test terkait.
6. **Bukti manusiawi landing** — foto warga/kantor desa asli berizin menggantikan ikon kubus placeholder; ikon kategori program yang bermakna.

Pemetaan perintah Impeccable: P0 dan shell → `$impeccable adapt`; tabel/detail/kartu → `$impeccable layout`; tipografi → `$impeccable typeset`; upload berkas dan error recovery → `$impeccable harden`; penutup → `$impeccable polish`.

## Kriteria verifikasi hasil

- Capture ulang mobile pada 360px, 390px, dan 430px untuk halaman kunci; bandingkan sebelum/sesudah.
- Tidak ada horizontal scroll: `document.scrollWidth <= innerWidth` di semua rute.
- Squint test: hierarki tetap terbaca dari screenshot yang diburamkan — satu titik fokus per layar.
- 5-second test ke pengguna awam/lansia: “klik apa?”, “sedang di langkah berapa?”.
- Tes persepsi nyata: brightness 30%, cahaya terang luar ruangan, zoom 200%, font-scale sistem 1.3, cetak grayscale.
- Audit aksesibilitas: kontras AA terukur, keyboard-only untuk alur verifikasi dan ganti berkas, target sentuh ≥44px, `prefers-reduced-motion`.
- Unit test + E2E project mobile tetap hijau.

## Keputusan yang masih terbuka

1. Bottom navigation untuk warga dan admin — disetujui?
2. Tabel admin di mobile menjadi daftar kartu (rekomendasi) atau tetap scroll horizontal?
3. Emoji yang dibersihkan: hanya UI (22 kemunculan) atau sekalian komentar kode/test?
4. Cakupan: P0 saja, P0+P1, atau semua termasuk landing dan bottom-nav?
5. Urutan pengerjaan: overflow dulu, shell dulu, atau perjalanan berkas kamera-first dulu?

## Appendix — temuan Web Interface Guidelines (terverifikasi)

```text
## frontend/src/components/assistance/AssistanceStep3.vue
AssistanceStep3.vue:41 - hover-only affordance → always-visible control
AssistanceStep3.vue:29,52 - #DEB887 text 12px < 4.5:1 contrast
AssistanceStep3.vue:65 - fixed px-16 padding → horizontal overflow

## frontend/src/admin/components/layout/AdminNavbar.vue
AdminNavbar.vue:2 - flex without min-w-0/truncate → text overflow

## frontend/src/admin/components/verification/VerificationTable.vue
VerificationTable.vue:94-119 - td @click without keyboard handler

## frontend/src/admin/components/program/criteria/InputDataSection.vue
InputDataSection.vue:40,43 - edit/delete buttons invisible until hover

## layouts (Dashboard/Landing/Auth/Admin)
*-Layout.vue - animate-blob infinite, no prefers-reduced-motion

## frontend/src/pages/auth/Login.vue
Login.vue:127-207 - ✓ pass (aria-invalid, describedby, inputmode)
```

**Catatan run:** PRODUCT.md/DESIGN.md belum ada di project; disarankan `$impeccable init` kapan pun siap, tetapi tidak memblokir analisis maupun redesign mobile ini.

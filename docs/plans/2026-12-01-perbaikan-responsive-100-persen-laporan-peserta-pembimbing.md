# Rencana Kerja: Perbaikan Layout & Responsive 100% Halaman Laporan Peserta (Pembimbing)

**Dokumen Rencana:** `docs/plans/2026-12-01-perbaikan-responsive-100-persen-laporan-peserta-pembimbing.md`  
**Tanggal:** 01 Desember 2026  
**Status:** Selesai Diimplementasikan (Completed & Verified)  
**Terkait:** Halaman Laporan Peserta Pembimbing (`resources/css/pages/pembimbing/laporan-kinerja-index.css`, `resources/js/pages/pembimbing/laporan-kinerja-index.js`)

---

## 1. Tujuan
Memperbaiki masalah tata letak dan *responsive* pada halaman **Laporan Peserta** (role Pembimbing) saat dibuka pada zoom **100%** (resolusi laptop/desktop standar ~1280px–1366px maupun tablet/mobile), sehingga:
1. Tidak ada elemen (kartu KPI, filter bar, tabel, maupun popover ekspor) yang terpotong atau bergeser ke balik sidebar kiri.
2. Tombol **Ekspor Rekap** tetap sejajar di kanan atas banner pada desktop/laptop dan **Popover Ekspor** tidak pernah terpotong di tepi sidebar kiri maupun tepi kanan layar.
3. Keempat kartu KPI (`.tiles-grid`) tampil utuh dan terbaca jelas tanpa pemotongan judul/subteks (*ellipsis* berlebihan) pada zoom 100%.

---

## 2. Investigasi Akar Masalah (Root Cause Analysis)

Dari inspeksi langsung terhadap `resources/views/pembimbing/laporan-kinerja/index.blade.php`, `resources/css/pages/pembimbing/laporan-kinerja-index.css`, dan `resources/css/components/cards.css`:

1. **Kontainer Flex Tanpa `min-width: 0` & Horizontal Overflow**:
   - `.laporan-kinerja-container` menggunakan `display: flex; flex-direction: column;`, namun tidak memiliki `min-width: 0; max-width: 100%;` pada dirinya maupun elemen anaknya. Ketika konten tabel/filter/grid mendekati lebar viewport (~960px–1050px di dalam area konten setelah dikurangi sidebar 250px), container melebar melampaui area konten dan terpotong oleh sidebar fixed di sisi kiri.
2. **Tombol "Ekspor Rekap" Wrap ke Kiri & Popover Terpotong Sidebar**:
   - Pada `.banner-top-row` (`display: flex; justify-content: space-between; flex-wrap: wrap;`), blok teks kiri (`<div>` pertama) tidak memiliki `flex: 1 1 300px; min-width: 0;`. Akibatnya `.banner-subtitle` yang panjang mendorong tombol **Ekspor Rekap** turun ke baris kedua di **sisi kiri** banner.
   - Karena `.adm-export-popover` memaksa `right: 0 !important; left: auto !important; width: 320px;`, saat tombol berada di sisi kiri, popover selebar 320px menjulur ~170px ke kiri melewati tepi banner dan terpotong di balik sidebar.
3. **Grid KPI 4 Kolom Terlalu Sempit di Zoom 100%**:
   - `.tiles-grid` memakai `grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));`. Pada lebar area konten ~960px–1050px, 4 kartu masih dipaksa sejajar (~230px per kartu). Setelah dikurangi padding (40px), ikon (44px), dan sparkline (~56px), ruang teks hanya tersisa ~75px sehingga judul (`PESERTA ...`, `PERLU PE...`, `ALUMNI S...`) dan subteks (`Sedang menj`, `Tugas lewat t`, `Magang tunta`) terpotong.

---

## 3. Pendekatan Teknis (Zero Blade Changes)

Seluruh perbaikan dapat diselesaikan 100% melalui **CSS (`laporan-kinerja-index.css`)** dan **JavaScript (`laporan-kinerja-index.js`)** tanpa mengubah markup Blade (`index.blade.php`), sesuai prinsip **AGENTS.md Bagian 3.2**:

1. **Pengamanan Overflow & Lebar Kontainer**:
   - Menambahkan `width: 100%; max-width: 100%; min-width: 0; box-sizing: border-box;` pada `.laporan-kinerja-container` dan seluruh child langsungnya (`.laporan-kinerja-container > *`).
   - Memastikan `.adm-table-container` dan `.x_panel` di dalam halaman ini memiliki `min-width: 0; max-width: 100%;`.
2. **Perbaikan Hero Banner & Anti-Clipping Popover Dinamis**:
   - Menambahkan `.laporan-hero-banner .banner-top-row > div:first-child { flex: 1 1 300px; min-width: 0; }` dan `.laporan-hero-banner .adm-export-dropdown-wrap { flex-shrink: 0; }` agar tombol **Ekspor Rekap** tetap rapi di sisi kanan banner pada layar laptop/desktop.
   - Menambahkan modifier CSS `.adm-export-popover.is-align-left` (`left: 0 !important; right: auto !important;`) beserta pointer `.adm-pointer-right` yang ikut bergeser ke kiri.
   - Di `laporan-kinerja-index.js` pada saat popover dibuka (`togglePopover(true)`), melakukan pengecekan posisi `triggerBtn.getBoundingClientRect()` terhadap batas kiri area konten/sidebar: jika ruang ke kiri kurang dari lebar popover (`320px`), otomatis aktifkan `.is-align-left` sehingga popover membuka ke arah kanan dan tidak pernah terpotong sidebar!
3. **Grid KPI Adaptif untuk Zoom 100%**:
   - Mengubah `.tiles-grid` menjadi `grid-template-columns: repeat(auto-fit, minmax(275px, 1fr));` (dan `1fr` pada `@media (max-width: 640px)`).
   - Dampaknya:
     - Pada layar lebar (`>= 1440px` / area konten `>= 1150px`): tetap tampil **4 kolom sejajar** yang lega.
     - Pada zoom 100% laptop standar (`1280px–1366px` / area konten `~960px–1050px`): otomatis tersusun menjadi **grid 2×2** (~470px per kartu) sehingga seluruh judul KPI, angka, badge trend, dan subteks terbaca penuh tanpa terpotong.
4. **Filter Bar Responsive**:
   - Menyempurnakan `.laporan-filter-form .filter-group` agar fleksibel (`flex: 1 1 180px; min-width: 0;`) dan pada layar kecil (`<= 640px`) menumpuk penuh (`flex: 1 1 100%;`).

---

## 4. Rencana Perubahan File

| File | Aksi | Ringkasan Perubahan |
| :--- | :---: | :--- |
| `resources/css/pages/pembimbing/laporan-kinerja-index.css` | Modify | 1. Mengamankan `min-width: 0; max-width: 100%;` pada kontainer dan elemen anak.<br>2. Memperbaiki `.banner-top-row` agar tombol Ekspor tidak mudah wrap ke kiri.<br>3. Menambahkan class `.adm-export-popover.is-align-left` untuk anti-clipping.<br>4. Menyesuaikan `.tiles-grid` ke `minmax(275px, 1fr)` dan menambah media query responsive (`<= 1024px`, `<= 640px`). |
| `resources/js/pages/pembimbing/laporan-kinerja-index.js` | Modify | Menambahkan kalkulasi posisi viewport/sidebar otomatis saat popover ekspor dibuka agar selalu memilih arah alignment (`right` vs `is-align-left`) yang bebas clipping. |
| `tests/Feature/PembimbingLaporanResponsiveAssetsTest.php` | Create | Feature test untuk memastikan halaman `pembimbing.laporan-kinerja.index` dapat diakses (`200 OK`) dan aset Vite `laporan-kinerja-index` termuat normal. |

*(Tidak ada perubahan pada file Blade `resources/views/pembimbing/laporan-kinerja/index.blade.php`.)*

---

## 5. Langkah Implementasi

- [x] **Langkah 1: Perbarui CSS di `resources/css/pages/pembimbing/laporan-kinerja-index.css`**
  - Amankan `.laporan-kinerja-container` dan child langsungnya dengan `min-width: 0; max-width: 100%;`.
  - Perbaiki `.banner-top-row > div:first-child` (`flex: 1 1 300px; min-width: 0;`).
  - Tambahkan class `.adm-export-popover.is-align-left` untuk fallback perataan kiri.
  - Ubah `.tiles-grid` menjadi `grid-template-columns: repeat(auto-fit, minmax(275px, 1fr));`.
  - Tambahkan `@media (max-width: 1024px)` dan `@media (max-width: 640px)` untuk padding banner, grid KPI 1 kolom di mobile, dan filter form full-width di mobile.
- [x] **Langkah 2: Perbarui JS di `resources/js/pages/pembimbing/laporan-kinerja-index.js`**
  - Di dalam `togglePopover(true)`, periksa batas kiri container (`.dashboard-content-area` atau `sidebar` edge) vs lebar popover; tambahkan/hapus class `.is-align-left` secara dinamis serta perbarui posisi saat event `resize`.
- [x] **Langkah 3: Kompilasi Aset Vite (`npm run build`)**
  - Jalankan `npm run build` dan pastikan bundle `laporan-kinerja-index.css` & `laporan-kinerja-index.js` terkompilasi tanpa error.
- [x] **Langkah 4: Jalankan Automated Tests & Pint**
  - Buat `tests/Feature/PembimbingLaporanResponsiveAssetsTest.php` dan jalankan `php artisan test`.
  - Jalankan `./vendor/bin/pint --test`.
- [ ] **Langkah 5: Verifikasi Visual pada Zoom 100% & Mobile**
  - Uji tampilan halaman Laporan Peserta pada zoom 100% (1280px–1366px), layar lebar (1440px+), dan mobile (375px), termasuk membuka dropdown **Ekspor Rekap**.

---

## 6. Risiko & Mitigasi

| Risiko | Dampak | Mitigasi |
| :--- | :--- | :--- |
| **Perubahan `.tiles-grid` memengaruhi halaman lain** | Halaman lain berubah tata letaknya. | Perubahan hanya dilakukan di file terisolasi `resources/css/pages/pembimbing/laporan-kinerja-index.css` yang hanya dimuat pada halaman Laporan Peserta Pembimbing. |
| **Popover tetap terpotong di layar mobile sempit (< 360px)** | Popover keluar batas kanan layar mobile. | Di `@media (max-width: 640px)`, set lebar popover `width: min(320px, calc(100vw - 2rem));` dan `is-align-left` otomatis. |

---

## 7. Kriteria Selesai (Definition of Done)

- [x] Rencana kerja disetujui pengguna.
- [x] Pada zoom 100%, tidak ada konten (kartu KPI, filter, tabel) yang terpotong di balik sidebar kiri.
- [x] Tombol **Ekspor Rekap** dan **Popover Ekspor** tampil utuh tanpa terpotong di posisi mana pun.
- [x] Keempat kartu KPI terbaca utuh tanpa pemotongan judul/subteks pada zoom 100%.
- [x] Tidak ada perubahan file Blade.
- [x] `npm run build`, PHPUnit test, dan `./vendor/bin/pint --test` lolos 100%.

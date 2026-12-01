# Plan: Perbaikan Dark Mode Surat Selesai Magang (Administrasi) & Tombol Dark Mode Sidebar Peserta

**Tanggal**: 2026-12-01  
**Target Modul**: Admin — Surat Selesai Magang (`/admin/surat-selesai`) & Layout Portal Peserta (`/peserta/*`)

---

## 1. Tujuan

1. Memperbaiki tampilan **dark mode** pada halaman **Surat Selesai Magang** di modul Administrasi (`resources/css/pages/admin/surat-selesai-index.css`) agar seluruh elemen UI (tab kategori, toolbar filter, panel daftar, kartu master, empty state, badge, modal, dan workspace Tier 2 individu/tim) menggunakan token dark mode MagKom (`--dm-*`) dengan kontras teks yang terbaca jelas (WCAG 2.1 AA).
2. Memperbaiki tombol **toggle dark mode** (`#sidebarThemeToggleBtn` / `[data-action="toggle-theme-quick"]`) pada sidebar portal **Peserta** agar dapat diklik, langsung mengganti tema `data-theme` (`light`/`dark`), memperbarui ikon & `aria-pressed`, serta menyimpan preferensi tema.

---

## 2. Asumsi & Pertanyaan Terbuka

### Asumsi Kerja
- **Root Cause #1 (Admin Surat Selesai Magang)**: File `resources/css/pages/admin/surat-selesai-index.css` (1.572 baris) saat ini belum memiliki satu pun aturan `[data-theme="dark"]`. Akibatnya, saat tema gelap aktif, warna teks yang diwarisi dari layout dashboard menjadi terang sementara latar belakang komponen (`.adm-category-nav-bar`, `.adm-category-nav-item.active`, `.adm-filter-toolbar`, `.adm-panel-container`, `.adm-empty-state`, dll.) tetap putih (`#FFFFFF` / `#F1F5F9`).
- **Root Cause #2 (Tombol Dark Mode Sidebar Peserta)**: Pada `resources/js/layouts/dashboard.js` (baris 248–251), global click listener sengaja melakukan `return` lebih awal untuk rute `/peserta/*` karena interaksi layout peserta ditangani mandiri oleh `resources/js/layouts/peserta-layout.js`. Namun, `peserta-layout.js` belum memiliki handler untuk `[data-action="toggle-theme-quick"]` yang ada pada tombol `#sidebarThemeToggleBtn` di `resources/views/layouts/peserta.blade.php`.
- Perubahan CSS pada `surat-selesai-index.css` dapat dilakukan sepenuhnya di `resources/css/` tanpa menyentuh file Blade `admin/surat-selesai/index.blade.php`.
- Sesuai aturan proyek (`.agents/rules/AGENTS.md` §3.3), perubahan pada `resources/views/layouts/peserta.blade.php` memerlukan persetujuan eksplisit pengguna.

### Pertanyaan Terbuka
1. Apakah Anda menyetujui penambahan atribut `data-preferensi-url` pada tag `<body>` di `resources/views/layouts/peserta.blade.php` agar klik tombol dark mode di sidebar peserta juga menyinkronkan preferensi tema ke database melalui rute `peserta.pengaturan.preferensi.update`?

---

## 3. Pendekatan Teknis

### A. Perbaikan Dark Mode Admin Surat Selesai Magang
- **Opsi 1 (Terpilih)**: Menambahkan blok aturan `[data-theme="dark"]` di `resources/css/pages/admin/surat-selesai-index.css` menggunakan CSS custom properties dark mode yang sudah tersedia di `resources/css/base/variables.css` (`--dm-surface`, `--dm-canvas`, `--dm-navy-deep`, `--dm-border`, `--dm-text-main`, `--dm-text-title`, `--dm-text-muted`, `--dm-shadow`, `--dm-hero-gradient`, `--periwinkle-400`), selaras dengan pola di `resources/css/pages/admin/pendaftaran-index.css`.
  - *Kelebihan*: Zero Blade changes, konsisten 100% dengan halaman admin lain, terisolasi di satu file CSS, mudah dirawat.
  - *Kekurangan*: Perlu mencakup semua 7 section di `surat-selesai-index.css` (KPI cards, category tabs, pill tabs, filter toolbar, Tier 1 panel & cards/empty state, Tier 2 workspace & dropzone/modals, serta tabel anggota kelompok).
- **Opsi 2**: Menggunakan override generik di `reset.css` / `dashboard.css`.
  - *Kelebihan*: Cepat.
  - *Kekurangan*: Berisiko merusak styling halaman lain dan melanggar prinsip scoped CSS di `.agents/rules/AGENTS.md` §4.

### B. Perbaikan Tombol Dark Mode Sidebar Peserta
- **Opsi 1 (Terpilih)**: Menambahkan handler `[data-action="toggle-theme-quick"]` di `resources/js/layouts/peserta-layout.js` yang memanggil `togglePortalThemeQuick()` (di-import dari `./dashboard.js`) dan menambahkan `data-preferensi-url` pada `<body>` di `resources/views/layouts/peserta.blade.php`.
  - *Kelebihan*: Menggunakan satu sumber logika (`togglePortalThemeQuick` & `applyPortalTheme`) tanpa duplikasi kode, memperbarui `data-theme`, `aria-pressed`, `title`, `localStorage`, sekaligus persistensi ke server.
  - *Kekurangan*: Membutuhkan 1 baris perubahan atribut HTML pada `resources/views/layouts/peserta.blade.php` (memerlukan persetujuan user).
- **Opsi 2 (Zero Blade Edit)**: Menambahkan handler `[data-action="toggle-theme-quick"]` di `resources/js/layouts/peserta-layout.js` tanpa mengubah `peserta.blade.php`.
  - *Kelebihan*: Tidak menyentuh Blade sama sekali.
  - *Kekurangan*: Perubahan tema hanya tersimpan di `localStorage` browser dan tidak tersinkron ke endpoint `peserta.pengaturan.preferensi.update`.

---

## 4. Perubahan File

| File | Aksi | Ringkasan Perubahan |
| :--- | :--- | :--- |
| `resources/css/pages/admin/surat-selesai-index.css` | Modify | Menambahkan rule `[data-theme="dark"]` untuk seluruh komponen halaman Surat Selesai Magang Admin (KPI cards, category nav tabs, segmented pill tabs, filter toolbar, Tier 1 panel/cards/empty state, Tier 2 workspace/upload/preview/modals, dan tabel anggota tim). |
| `resources/js/layouts/peserta-layout.js` | Modify | Mengimpor `togglePortalThemeQuick` dari `./dashboard` dan menambahkan cabang handler `[data-action="toggle-theme-quick"]` pada event delegation `click` di dalam layout peserta. |
| `resources/views/layouts/peserta.blade.php` | Modify *(Butuh Persetujuan)* | Menambahkan atribut `data-preferensi-url="{{ Route::has('peserta.pengaturan.preferensi.update') ? route('peserta.pengaturan.preferensi.update') : '' }}"` pada tag `<body>` agar sinkronisasi preferensi tema ke backend berjalan. |

---

## 5. Langkah Implementasi

### Fase 1: Persiapan & Perbaikan Dark Mode Admin Surat Selesai Magang
- [ ] Audit seluruh selector warna statis (`#FFFFFF`, `#F8FAFC`, `#F1F5F9`, `#E2E8F0`, `#0F172A`, `#1E293B`, `#475569`, `#64748B`, `#003566`, `#01347C`, dll.) pada `resources/css/pages/admin/surat-selesai-index.css` di seluruh section (1 s/d 6).
- [ ] Tambahkan blok `[data-theme="dark"]` di `resources/css/pages/admin/surat-selesai-index.css` menggunakan token `--dm-*` untuk:
  - Hero banner & KPI cards (`.adm-hero-banner`, `.adm-tile-count-grid .tile_stats_inner`).
  - Category navigation bar & item aktif/hover/badge (`.adm-category-nav-bar`, `.adm-category-nav-item`, `.adm-category-nav-badge`, `.surat-category-pill`).
  - Segmented pill tabs toolbar (`.adm-pill-tabs`, `.adm-pill-tab`, `.adm-pill-count`).
  - Filter toolbar, label, input, select, dan tombol reset (`.adm-filter-toolbar`, `.adm-filter-label`, `.adm-input-search`, `.adm-select`, `.adm-btn-reset`).
  - Tier 1 panel container, header, judul/subjudul, master card, badge status, tombol aksi, dan empty state (`.adm-panel-container`, `.adm-panel-header`, `.adm-master-card`, `.adm-empty-state`, dll.).
  - Tier 2 focused workspace: kartu profil/biodata, ringkasan penempatan, form/dropzone unggah surat selesai, pratinjau dokumen, tombol kelola/hapus, modal konfirmasi/pratinjau, serta tabel khusus anggota kelompok (section 6).

### Fase 2: Perbaikan Tombol Dark Mode Sidebar Peserta
- [ ] *(Setelah persetujuan user)* Tambahkan atribut `data-preferensi-url` pada tag `<body>` di `resources/views/layouts/peserta.blade.php` mengarah ke `route('peserta.pengaturan.preferensi.update')`.
- [ ] Di `resources/js/layouts/peserta-layout.js`, import `togglePortalThemeQuick` dari `./dashboard.js` dan tambahkan pengecekan `e.target.closest('[data-action="toggle-theme-quick"]')` di dalam `document.addEventListener('click', ...)` agar memanggil `e.preventDefault(); togglePortalThemeQuick(); return;`.

### Fase 3: Build & Verifikasi
- [ ] Jalankan `npm run build` untuk memastikan bundle Vite terkompilasi tanpa error.
- [ ] Jalankan `php artisan test` untuk test terkait layout/admin/peserta (jika ada) dan pastikan tidak ada regresi.
- [ ] Verifikasi visual di browser pada mode terang & gelap:
  - Halaman `/admin/surat-selesai` (tab Semua, Peserta Individu, Tim, kondisi kosong & berisi data, serta Tier 2 workspace).
  - Portal `/peserta/*` (klik `#sidebarThemeToggleBtn` di sidebar desktop & mobile drawer, cek perubahan `data-theme`, ikon bulan/matahari, `aria-pressed`, dan persistensi setelah reload).
- [ ] Jalankan `graphify update .` jika ada perubahan file kode sesuai aturan repositori.

---

## 6. Strategi Testing

- **Asset Build Check**:
  - `npm run build` harus selesai dengan exit code 0 tanpa warning/error CSS atau JS module resolution.
- **Automated Tests (PHPUnit)**:
  - Jalankan suite test terkait admin surat selesai dan peserta layout (`php artisan test --filter=SuratSelesai` dan test layout/peserta terkait) menggunakan konfigurasi testing terisolasi.
- **Manual / Browser Verification**:
  - **Happy Path (Admin)**: Aktifkan dark mode → buka `/admin/surat-selesai` → verifikasi tab kategori, filter card, daftar surat selesai, empty state, dan workspace unggah memiliki background gelap (`--dm-surface` / `--dm-canvas`) dan teks kontras tinggi yang terbaca jelas.
  - **Happy Path (Peserta)**: Login sebagai peserta → klik tombol `#sidebarThemeToggleBtn` di footer sidebar → verifikasi `html[data-theme]` berganti antara `light` dan `dark`, ikon berubah, `aria-pressed` diperbarui, `localStorage.magkom_theme` tersimpan, dan request `POST /peserta/pengaturan/preferensi` berhasil (200 OK).
  - **Regression Check**: Pastikan halaman admin lain (`/admin/pendaftaran`, `/admin/penempatan`) dan interaksi sidebar peserta lain (collapse sidebar, locked feature toast, profile dropdown) tetap berjalan normal.

---

## 7. Risiko & Mitigasi

| Risiko | Dampak | Mitigasi |
| :--- | :--- | :--- |
| Kontras warna teks/badge kurang jelas di dark mode pada salah satu state (hover, active, disabled, atau modal) | Teks sulit dibaca (gagal WCAG 2.1 AA) | Gunakan token standar `--dm-text-title`, `--dm-text-main`, `--dm-text-muted` dan cek setiap state pada Tier 1 & Tier 2. |
| Perubahan `surat-selesai-index.css` memengaruhi halaman lain | Regresi visual di halaman admin lain | Seluruh selector di `surat-selesai-index.css` hanya dimuat di `admin/surat-selesai/index.blade.php`; hindari global selector. |
| Circular/side-effect import antara `peserta-layout.js` dan `dashboard.js` | Listener ganda atau error bundling Vite | `dashboard.js` dan `peserta-layout.js` sudah sama-sama di-import di `app.js` dan memiliki guard `^\/peserta($|\/)` pada listener masing-masing; impor `togglePortalThemeQuick` aman karena hanya fungsi murni + `fetch`. |
| Perubahan file Blade `layouts/peserta.blade.php` melanggar aturan jika tanpa izin | Pelanggaran aturan repo | Minta persetujuan eksplisit user terlebih dahulu sebelum menyentuh `peserta.blade.php` (atau gunakan Opsi 2 jika user memilih tanpa edit Blade). |

---

## 8. Kriteria Selesai (Definition of Done)

- [ ] Seluruh komponen di `/admin/surat-selesai` tampil rapi dan terbaca jelas pada light mode maupun dark mode.
- [ ] Tombol dark mode di sidebar peserta (`#sidebarThemeToggleBtn`) responsif saat diklik dan mengubah tema secara langsung serta persisten.
- [ ] `npm run build` berhasil tanpa error.
- [ ] PHPUnit test terkait lulus tanpa regresi.
- [ ] Verifikasi visual desktop & mobile pada dark mode selesai dilakukan.

---

## Saran Lanjutan (Di Luar Scope Utama)
- Mengaudit halaman `/peserta/selesai-magang` (`resources/views/peserta/selesai-magang/index.blade.php` & `resources/css/pages/peserta/selesai-magang.css`) pada mode gelap untuk memastikan kartu yang menggunakan inline `style` (`#FFFFFF`, `#003566`, `#EFF6FF`) juga memiliki kontras optimal di dark mode.

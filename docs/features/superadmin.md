# Dokumentasi Fitur: Tata Kelola SuperAdmin & Pusat Sistem

| Informasi | Keterangan |
|---|---|
| Status | Verified |
| Terakhir Diverifikasi | 2026-12-08 |
| Modul Sistem | `konfigurasi.parameter`, `staf.manajemen`, `sistem.cadangan-database`, `sistem.telemetri-kesehatan`, `keamanan.audit-trail`, `cms.site-editor`, `kuota.kran-kontrol`, `arsip.peserta` |
| Rute Terkait | `/superadmin/dashboard`, `/superadmin/dashboard/toggle-kran`, `/superadmin/pengaturan`, `/superadmin/role`, `/superadmin/staf`, `/superadmin/backup/*`, `/superadmin/audit-log/*`, `/superadmin/site-editor/*`, `/superadmin/arsip-peserta/*`, `/superadmin/keamanan/2fa/*` |
| Referensi Implementasi | `app/Http/Controllers/SuperAdmin/`, `app/Services/BackupDatabaseService.php`, `app/Services/PermissionService.php` |

---

## 1. Overview
Modul SuperAdmin adalah command center tata kelola sistem tingkat tinggi pada MAGKOM. Modul ini menyediakan kontrol eksekutif penuh terhadap konfigurasi parameter operasional aplikasi, pengelolaan matriks perizinan dinamis (*Dynamic RBAC Matrix* 13 modul), administrasi akun staf pegawai (Admin dan Pembimbing), pusat pencadangan dan pemulihan darurat basis data (*disaster recovery*), inspeksi jejak audit forensik 4 kanal stream, telemetri kesehatan server & 4 aksi diagnostik, arsip peserta (read-only), serta pengelolaan landing page publik melalui **Visual Site Editor** (`/superadmin/site-editor` dengan studio inspector `540px`, topbar ringkas, modal konfirmasi publish/rollback, dan sinkronisasi hero slides). Pengelolaan master data (`bidang`, `bulan`, `jurusan`) dan jalur khusus (`slot-khusus`, `peserta-khusus`) telah dipindahkan ke modul Administrasi (`/admin/*`), sementara rute lama di `/superadmin/*` dipertahankan sebagai redirect kompatibilitas dan label pemisah submenu administrasi dirapikan.

---

## 2. Business Context
Sistem kedinasan membutuhkan fleksibilitas konfigurasi tanpa harus melakukan re-deploy atau perubahan kode program di setiap penyesuaian aturan tahunan (seperti perubahan batas kuota bulanan, rasio pembimbing, atau toleransi SLA). Di sisi lain, kepatuhan audit forensik dan kesiapan pemulihan bencana (*Disaster Recovery*) merupakan mandat wajib regulasi pemerintah daerah.

---

## 3. User Roles
- **SuperAdmin**: Memiliki wewenang tata kelola sistem tertinggi.
- **Batasan Khusus (Prinsip Emas #2)**: Pada ranah bimbingan teknis (penerbitan tugas mentee, penilaian tugas, dan validasi logbook kegiatan), SuperAdmin berstatus **Read-Only mutlak** dan dicegah oleh middleware `EnsureSuperAdminReadOnly` agar tidak mengintervensi wewenang profesional pembimbing lapangan.

---

## 4. Preconditions
- Pengguna terotentikasi dengan peran `superadmin`.
- Akun berstatus aktif dan telah mengganti kata sandi awal jika pertama kali login.

---

## 5. Workflow
```mermaid
flowchart TD
    A["SuperAdmin Masuk ke /superadmin/dashboard"] --> B["Cockpit Eksekutif: Metrik Server, Kuota & Integritas Sistem"]
    
    B --> C{"Pusat Tata Kelola"}

    subgraph KelolaParameter ["1. Parameter Operasional & Media Landing (BR-15)"]
        C --> D["Buka /superadmin/pengaturan"]
        D --> E["Sesuaikan Batas Kuota, Rasio Bimbingan, SLA, Batas H-3, Masa Tenggang"]
        E --> F["Simpan -> Validasi Nilai & Cache Pengaturan Diperbarui Otomatis"]
        D --> EA["Kelola Foto Hero Banner & Berkas Panduan PDF Landing Page"]
        EA --> EB["Unggah Berkas Baru atau Reset ke Bawaan Sistem via Modal Konfirmasi"]
    end

    subgraph DynamicRbac ["2. Dynamic RBAC Matrix (13 Modul)"]
        C --> G["Buka /superadmin/role"]
        G --> H["Tinjau Matriks Matriks Wewenang 4 Peran terhadap 13 Modul Definitif"]
        H --> I["Klik Sakelar Toggle -> RolePermission Diperbarui Seketika via AJAX"]
    end

    subgraph KelolaStaf ["3. Manajemen Akun Pegawai"]
        C --> J["Buka /superadmin/staf"]
        J --> K["Tambah Akun Staf Baru (Admin / Pembimbing)"]
        K --> L["Sistem Menghasilkan password_awal Acak, Menandai must_change_password & Menyediakan Modal Salin Kredensial"]
    end

    subgraph DisasterRecovery ["4. Pusat Cadangan Basis Data (Backup)"]
        C --> M["Buka /superadmin/backup"]
        M --> N["Klik 'Buat Cadangan Baru' -> BackupDatabaseService Eksekusi Dump .sql.gz"]
        N --> O["Sistem Menghitung Hash Forensik SHA-256 & Menampilkan Ukuran File"]
        O --> P{"Kebutuhan Darurat?"}
        P -- "Unduh" --> Q["Unduh Berkas .sql.gz ke Penyimpanan Eksternal Aman"]
        P -- "Restore" --> R["Prosedur Pemulihan Darurat (Restore Basis Data)"]
    end

    subgraph ForensikAudit ["5. Jejak Audit Trail 4 Kanal (BR-14)"]
        C --> S["Buka /superadmin/audit-log"]
        S --> T["Filter Kanal: auth | aksi | service | akses_data"]
        T --> U["Inspeksi Perubahan data_lama vs data_baru (Kredensial Tersanitasi)"]
        U --> V["Ekspor Rekap Jejak Audit ke CSV / Excel"]
    end

    subgraph SiteEditor ["6. Visual Site Editor Kanvas Super-Minimalis (BR-22)"]
        C --> W["Buka /superadmin/site-editor"]
        W --> X["Muat Pratinjau Kanvas WYSIWYG Iframe (/preview/landing)"]
        X --> Y["Klik Langsung Elemen/Section pada Kanvas (Click-to-Edit)"]
        Y --> Z["Inspector Kanan Otomatis Terbuka & Form Terfokus"]
        Z --> AA["Simpan Draf -> Pratinjau Multi-Device -> Terbitkan ke Publik"]
    end

    subgraph KranToggle ["7. Sakelar Kran Darurat Kuota Publik"]
        C --> AB["Buka Cockpit /superadmin/dashboard"]
        AB --> AC["Klik Sakelar #sa-toggle-kran (Buka / Tutup / Otomatis)"]
        AC --> AD["Kirim AJAX POST /superadmin/dashboard/toggle-kran"]
        AD --> AE["Mutasi Kolom override_status pada Tabel bulan_magang"]
        AE --> AF["AuditService Catat Mutasi ke Kanal service"]
    end
```

---

## 6. Business Rules
- **BR-02 (Slot Khusus Kemitraan)**: Kuota slot khusus kemitraan instansi dikelola terpisah dari kuota umum dan tidak memotong formasi publik (*zero quota leakage*).
- **BR-14 (Audit Trail Append-Only)**: Seluruh mutasi data dicatat ke `audit_log` dengan penyensoran rekursif kata sandi/token. Tabel bersifat read-only bagi aplikasi (dilarang update/delete).
- **BR-15 (12 Parameter Baku)**: Nilai parameter divalidasi dengan batas bawah dan batas atas yang masuk akal pada `PredikatBatasValidationTest`.
- **BR-22 (Canvas Site Editor Super-Minimalis & Click-to-Edit Flow)**: Modul Visual Site Editor (`/superadmin/site-editor`) dirampingkan secara arsitektural menjadi editor blok super-minimalis yang berfokus pada pengubahan langsung teks, gambar, dan urutan blok tanpa kompleksitas antarmuka yang berlebihan:
  - **Penghapusan Inserter Drawer**: Laci Inserter (`_inserter.blade.php`), tombol `+` di Topbar (`#btn-toggle-inserter`), serta tombol `+` melayang antar-blok di kanvas (`.wp-canvas-add-handle`) dihapus permanen. Seluruh struktur seksi landing page kedinasan bersifat terstandardisasi (Hero, Informasi, Kuota, Tahapan, FAQ, Footer, Kebijakan Privasi).
  - **Pola Interaksi Click-to-Edit & Studio Inspector**: Mengklik elemen/section mana pun pada iframe kanvas pratinjau secara instan mengaktifkan blok (chip badge `BLOK: [NAMA_SEKSI]`) dan otomatis membuka panel Inspector kanan ("Pengaturan Blok") selebar `540px` dengan tipografi studio yang diperjelas, topbar kontrol yang dirampingkan, serta subtab inspector terfokus tanpa pemisah tombol publish yang berlebihan.
  - **Integrasi Media Library**: Penggantian latar gambar hero banner atau berkas panduan PDF dilakukan langsung melalui tombol "Ganti Gambar" di panel Inspector kanan yang terhubung ke Modal Media Library (`_media_modal.blade.php`).
  - **Integritas Draf & Terbit**: Sistem mempertahankan alur simpan draf (`saveDraft`), pratinjau responsif (Desktop, Tablet, Mobile tanpa *corner clipping* bezel), penerbitan atomik (`publish`), dan pemulihan riwayat versi sebelumnya (*rollback*).
- **BR-23 (Sakelar Kran Darurat Kuota Publik)**: SuperAdmin memiliki hak eksekutif untuk menutup atau membuka seluruh kran penerimaan pendaftaran magang secara instan melalui sakelar `#sa-toggle-kran`:
  - **Nilai Override**: Mendukung nilai enum `tersedia` (buka paksa), `tutup` (tutup darurat), atau `otomatis` (`null`, mengikuti kalkulasi kalender `tgl_buka` dan `tgl_tutup`).
  - **Efek Seketika**: Mutasi langsung diterapkan ke model `BulanMagang` aktif atau spesifik ID tanpa perlu migrasi/deploy ulang.
  - **Jejak Audit Forensik**: Setiap perubahan status kran wajib dicatat ke tabel `audit_log` pada kanal `service` dengan deskripsi aksi `Mengubah status kran darurat kuota magang`.

---

## 7. Technical Implementation
- **Controller Utama**:
  - `SuperAdmin\DashboardController`: Metrik telemetri, utilisasi server, agregasi data riil via `SuperAdminExecutiveMetricsService`, kontrol kran darurat (`toggleKran`), rotasi tema gelap (Bento Navy), dan lokalisasi dwibahasa.
  - `SuperAdmin\PengaturanController`: Pengelolaan parameter operasional terpusat, pengunggahan foto hero banner landing page (`landing_hero_image`), pengunggahan berkas panduan PDF resmi (`landing_panduan_pdf`), aksi reset ke default bawaan sistem (`resetHeroImage`, `resetPanduanPdf`), dan integrasi audit log.
  - `SuperAdmin\RoleController`: Antarmuka visual matriks perizinan dinamis.
  - `SuperAdmin\StafController`: Pembuatan akun pegawai, penyimpanan `password_awal`, dan reset kredensial acak dengan modal salin instan.
  - `SuperAdmin\BackupController`: Manajemen snapshot basis data `.sql.gz`.
  - `SuperAdmin\AuditLogController`: Penelusuran dan ekspor log audit forensik dengan normalisasi kanal stream.
  - `SuperAdmin\LandingCmsSiteEditorController`: Pengendali editor blok visual kanvas super-minimalis (`index`, `saveDraft`, `publish`, `rollback`, `uploadMedia`).
- **Arsitektur Frontend Terdedikasi**:
  - `resources/js/pages/superadmin/pengaturan.js`: Modul JavaScript untuk validasi ukuran file client-side, pratinjau instan foto hero banner, dan pengelolaan modal konfirmasi reset hero & panduan PDF.
  - `resources/css/pages/superadmin/pengaturan.css`: Stylesheet terdedikasi untuk visual card konfigurasi hero banner, preview thumbnail responsif, dan status berkas panduan.
  - `resources/js/pages/superadmin/site-editor/editor-app.js`: Koordinator utama state editor, menangani auto-open Inspector saat `onBlockSelected`, penataan ulang blok (Naik/Turun), dan sinkronisasi payload draf JSON.
  - `resources/js/pages/superadmin/site-editor/canvas-bridge.js`: Jembatan komunikasi `postMessage` dua arah antara shell editor utama dan iframe kanvas.
  - `resources/js/pages/public/landing-canvas-runtime.js`: Runtime interaktivitas di dalam iframe kanvas untuk menangani seleksi elemen klik, floating action toolbar, dan visual highlights tanpa elemen DOM inserter.
  - `resources/css/pages/superadmin/site-editor.css`: Stylesheet terdedikasi untuk canvas viewport, floating toolbar, dan panel inspector kanan tanpa stylesheet mati inserter.
- **Service Utama**:
  - `BackupDatabaseService`: Menjalankan `mysqldump`, kompresi Gzip on-the-fly, kalkulasi hash SHA-256, dan retensi FIFO maksimal 30 arsip cadangan.
  - `PermissionService`: Memastikan ke-13 modul sistem terdaftar di database secara transaksional dan idempotent.
  - `SecuritySweepService`: Memindai integritas berkas, status debug production, dan hak akses storage privat.

---

## 8. Database Interaction
- Membaca dan memperbarui tabel `pengaturan` (dengan pembersihan cache otomatis pada event model `booted`).
- Menulis tabel `permissions` dan `role_permissions`.
- Menulis dan memperbarui tabel `users` (kolom `password_awal`, `must_change_password`, `is_active`).
- Membaca tabel `audit_log` secara read-only dengan indeks komposit teroptimasi (`user_id, tipe, created_at`).
- Mengelola data master pada tabel `bidang`, `jurusan`, `bulan_magang`, dan `slot_khusus`.

---

## 9. Validation and Authorization
- **Middleware**: Dilindungi oleh `auth`, `role:superadmin`, dan `EnsureSuperAdminReadOnly`.
- **Validasi Nilai Parameter**: Memeriksa batasan nilai minimum dan maksimum (misal: `kuota_umum_maks_per_bulan` minimal 1, `maks_peserta_aktif_per_pembimbing` minimal 1).

---

## 10. Error Handling
- Prosedur backup memeriksa sisa ruang disk bebas (minimal 500 MB tersisa) sebelum mengizinkan pembuatan dump baru untuk mencegah kondisi kehabisan ruang disk server (*disk exhaustion*).
- Prosedur pemulihan data (*restore*) memverifikasi integritas format arsip Gzip sebelum mengeksekusi impor SQL.

---

## 11. Testing
- `Tests\Feature\SuperAdminLandingContentSettingsTest`: Menguji otorisasi, unggah foto hero banner, reset hero ke default, unggah berkas PDF panduan, validasi MIME/ekstensi, dan reset panduan ke generator otomatis.
- `Tests\Feature\SuperAdminStafCredentialCopyTest`: Menguji penyimpanan `password_awal`, modal salin kredensial pegawai, dan otorisasi SuperAdmin.
- `Tests\Feature\SuperAdminAuditLogDetailTest`: Menguji normalisasi kanal logbook, filter kanal, dan detail penelusuran audit log.
- `Tests\Feature\SuperAdminUnifiedDashboardFeaturesTest`: Menguji otorisasi kran toggle, mutasi status ketersediaan, pencatatan jejak audit forensik, dan validasi enum target status.
- `Tests\Feature\SuperAdminRolePermissionTest`: Menguji isolasi hak akses matriks izin dinamis dan kepatuhan guard read-only.
- `Tests\Feature\PredikatBatasValidationTest`: Menguji batas validasi nilai parameter operasional aplikasi.
- `Tests\Feature\BackupDatabaseTest`: Menguji pembuatan arsip cadangan, kompresi Gzip, hash SHA-256, dan retensi 30 berkas.
- `Tests\Feature\LandingPage\SiteEditorResponsiveCanvasTest`: Menguji tata letak responsif kanvas pratinjau Site Editor pada viewport desktop, tablet, dan mobile.

---

## 12. Limitations
- SuperAdmin tidak dapat menghapus atau menyunting baris riwayat audit trail (prinsip integritas hukum kedinasan).
- SuperAdmin tidak dapat menerbitkan tugas bimbingan atas namanya sendiri.

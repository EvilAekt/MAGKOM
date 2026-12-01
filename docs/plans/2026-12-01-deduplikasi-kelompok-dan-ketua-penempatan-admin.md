# Rencana Kerja: Perbaikan Deduplikasi Baris Kelompok & Nama Ketua pada Data Penempatan Peserta

**Dokumen Rencana:** `docs/plans/2026-12-01-deduplikasi-kelompok-dan-ketua-penempatan-admin.md`  
**Tanggal:** 01 Desember 2026  
**Status:** Selesai Diimplementasikan (Completed & Verified)  
**Terkait:** Halaman Data Penempatan Peserta (`app/Queries/Admin/Penempatan/PenempatanIndexQuery.php`, `resources/views/admin/penempatan/index.blade.php`)

---

## 1. Tujuan
Memperbaiki logika query dan tampilan pada tab **Sudah Ditempatkan** di halaman **Data Penempatan Peserta** (Admin) agar:
1. Satu pendaftaran kelompok/tim yang sudah ditempatkan hanya ditampilkan **1 baris representatif** (tidak duplikat sebanyak jumlah anggota tim).
2. Nama **Ketua** yang ditampilkan pada baris kelompok selalu merujuk pada **Ketua Tim yang sebenarnya** (bukan nama anggota lain yang kebetulan memiliki record penempatan).
3. Jumlah badge pada tab **Sudah Ditempatkan** dan kategori **Tim** konsisten dengan jumlah baris unik kelompok yang ditampilkan.

---

## 2. Investigasi Akar Masalah (Root Cause Analysis)

Dari inspeksi pada `AssignPesertaAction.php`, `PenempatanIndexQuery.php`, dan `resources/views/admin/penempatan/index.blade.php`:

1. **Penyebab Tampil 2+ Baris untuk Satu Kelompok**:
   - Saat Admin menempatkan pendaftaran kelompok (`AssignPesertaAction::execute()`), sistem memang membuat **1 record `Penempatan` per orang** (1 record untuk Ketua + N record untuk setiap Anggota), dan seluruh record tersebut berbagi **`pendaftaran_id` yang sama**.
   - Namun pada `PenempatanIndexQuery::buildQuery()` (baris 20–27), query langsung mengambil semua baris `Penempatan` tanpa menyaring atau mengelompokkan berdasarkan `pendaftaran_id` untuk tipe kelompok. Akibatnya, 1 kelompok beranggotakan 2 orang tampil sebagai **2 baris kelompok**, dan kelompok beranggotakan 3 orang tampil sebagai **3 baris kelompok**.
2. **Penyebab Nama Ketua Muncul Lebih dari 1 / Salah**:
   - Pada `resources/views/admin/penempatan/index.blade.php` (baris 471 & 491), tampilan `Ketua: ...` mengambil nilai dari `$p->peserta?->nama` (pemilik baris penempatan tersebut):
     ```blade
     $cleanPesertaNama = str_replace(' (Peserta Magang)', '', (string) ($p->peserta?->nama ?? '-'));
     ...
     Ketua: {{ $cleanPesertaNama }}{{ $anggotaCount > 0 ? ' • ' . $anggotaCount . ' Anggota' : '' }}
     ```
   - Karena baris milik anggota juga ditampilkan, baris anggota tersebut melabeli dirinya sendiri sebagai `Ketua: <Nama Anggota>`, sehingga terlihat seolah-olah satu kelompok memiliki 2 ketua yang berbeda.

---

## 3. Pendekatan Teknis & Evaluasi Opsi

### Evaluasi Opsi:
- **Opsi 1: Filter Baris Representatif di `PenempatanIndexQuery` + Resolusi Nama Ketua Eksplisit di View (Direkomendasikan)**
  - *Cara kerja*:
    1. Pada `PenempatanIndexQuery`, tambahkan scope/filter agar untuk pendaftaran kelompok (`pendaftaran.tipe = 'kelompok'` atau `pendaftaran.kelompok_magang_id IS NOT NULL`), hanya **1 baris representatif** per `pendaftaran_id` yang diambil:
       - Prioritaskan baris milik Ketua (`penempatan.peserta_id = pendaftaran.user_id`), atau jika tidak ada, baris dengan `id` terkecil (`ORDER BY CASE WHEN p2.peserta_id = pendaftaran.user_id THEN 0 ELSE 1 END, p2.id ASC LIMIT 1`).
       - Penempatan individu atau manual tanpa pendaftaran tetap ditampilkan seluruhnya.
    2. Tambahkan eager loading `'pendaftaran.kelompokMagang.ketua'` dan `'pendaftaran.user'` di `PenempatanIndexQuery::buildQuery()`.
    3. Perluas pencarian (`q`) agar tetap mencocokkan nama/NIM anggota tim (`pendaftaran.kelompokMagang.anggota`) meskipun baris anggota tidak ditampilkan terpisah.
    4. Gunakan scope representatif yang sama pada `PenempatanIndexQuery::getCategoryCounts()` agar angka badge tab **Sudah Ditempatkan** dan **Tim** sinkron dengan jumlah baris tabel.
    5. Pada `resources/views/admin/penempatan/index.blade.php` (baris 469–495), resolusikan nama ketua secara eksplisit dari `$kelompokData?->ketua?->nama ?? $p->pendaftaran?->user?->nama ?? $cleanPesertaNama`.
  - *Kelebihan*: Tidak mengubah skema database atau relasi per-peserta di `Penempatan` (sehingga modul Pembimbing, Logbook, Tugas, dan Surat Selesai tetap berjalan normal), kompatibel dengan MySQL & SQLite, dan tetap mendukung paginasi Laravel `LengthAwarePaginator`.
  - *Kekurangan*: Memerlukan penyesuaian kecil pada ekspresi PHP/Blade di `index.blade.php` (memerlukan persetujuan pengguna sesuai AGENTS.md 3.3).

- **Opsi 2: `GROUP BY` di Query Utama**
  - *Kelebihan*: Ringkas di SQL.
  - *Kekurangan*: `ONLY_FULL_GROUP_BY` di MySQL 8.4 akan menolak kolom non-agregat pada `SELECT *`, dan `paginate()` pada query `GROUP BY` sering menghasilkan total count yang tidak akurat.

**Rekomendasi:** **Opsi 1**.

---

## 4. Analisis Kebutuhan Perubahan Blade (Patuhi AGENTS.md Bagian 3.3)

1. **Alasan Perubahan**: `resources/views/admin/penempatan/index.blade.php` (baris 469–492) saat ini menggunakan `$p->peserta?->nama` sebagai label `Ketua: ...` untuk baris kelompok. Diperlukan penyesuaian ekspresi Blade agar mengambil nama dari `$kelompokData?->ketua?->nama ?? $p->pendaftaran?->user?->nama` (ketua sebenarnya).
2. **File yang Perlu Diubah**: `resources/views/admin/penempatan/index.blade.php` (baris 469–495).
3. **Persetujuan**: Perubahan ini diajukan secara eksplisit kepada pengguna dalam rencana kerja ini sebelum kode diubah.

---

## 5. Rencana Perubahan File

| File | Aksi | Ringkasan Perubahan |
| :--- | :---: | :--- |
| `app/Queries/Admin/Penempatan/PenempatanIndexQuery.php` | Modify | 1. Eager-load `pendaftaran.kelompokMagang.ketua` dan `pendaftaran.user`.<br>2. Tambahkan helper/scope deduplikasi baris kelompok (1 baris representatif per `pendaftaran_id`, prioritas Ketua).<br>3. Tambahkan pencarian ke `pendaftaran.kelompokMagang.anggota`.<br>4. Terapkan scope yang sama pada `getCategoryCounts()`. |
| `resources/views/admin/penempatan/index.blade.php` | Modify | Resolusikan nama ketua tim secara eksplisit (`$kelompokData?->ketua?->nama ?? $p->pendaftaran?->user?->nama`) untuk label `Ketua: ...` dan nama institusi ketua tim. |
| `tests/Feature/AdminPenempatanKelompokDeduplicationTest.php` | Create | Feature test memverifikasi: 1 tim berisi 1 Ketua + 2 Anggota yang sudah ditempatkan hanya tampil **1 baris** di tab Sudah Ditempatkan dengan nama **Ketua** yang tepat (bukan nama anggota), badge counter tepat, dan pencarian nama anggota tetap menemukan baris tim tersebut. |

---

## 6. Langkah Implementasi

- [x] **Langkah 1: Perbarui `app/Queries/Admin/Penempatan/PenempatanIndexQuery.php`**
  - Tambahkan eager loading `'pendaftaran.kelompokMagang.ketua'` dan `'pendaftaran.user'`.
  - Terapkan filter representatif untuk pendaftaran kelompok pada `buildQuery()` dan `getCategoryCounts()`:
    - Baris individu / `pendaftaran_id IS NULL` tetap tampil semua.
    - Baris kelompok hanya tampil 1 per `pendaftaran_id` (baris Ketua `peserta_id = pendaftaran.user_id`, fallback ke `MIN(id)`).
  - Tambahkan kondisi `orWhereHas('pendaftaran.kelompokMagang.anggota', ...)` pada pencarian `q`.
- [x] **Langkah 2: Perbarui `resources/views/admin/penempatan/index.blade.php` (Setelah Izin)**
  - Resolusikan `$ketuaNama` dari `$kelompokData?->ketua?->nama ?? $p->pendaftaran?->user?->nama ?? $cleanPesertaNama` (dibersihkan dari suffix `' (Peserta Magang)'`) dan tampilkan sebagai `Ketua: {{ $ketuaNama }}`.
- [x] **Langkah 3: Buat & Jalankan Test Suite + Pint**
  - Buat `tests/Feature/AdminPenempatanKelompokDeduplicationTest.php` dan jalankan seluruh test Penempatan terkait (`AdminPenempatanKelompokDeduplicationTest`, `AdminPenempatanDuaTahapFeatureTest`, `AdminPenempatanKonektivitasEndToEndTest`).
  - Jalankan `./vendor/bin/pint --test`.

---

## 7. Risiko & Mitigasi

| Risiko | Dampak | Mitigasi |
| :--- | :--- | :--- |
| **Anggota tim tidak bisa dicari di kolom Search** | Admin mencari nama anggota di tab Sudah Ditempatkan namun tidak muncul. | Menambahkan `orWhereHas('pendaftaran.kelompokMagang.anggota', ...)` pada `PenempatanIndexQuery::buildQuery()`. |
| **Compatibility query MySQL 8.4 vs SQLite test** | Query berjalan di test namun gagal di MySQL atau sebaliknya. | Menggunakan `whereRaw` / `whereIn` standar SQL (tanpa `ONLY_FULL_GROUP_BY` issue) dan memverifikasi di test + server lokal MySQL. |
| **Regresi pada test Penempatan existing** | Test existing gagal karena perubahan jumlah count. | Menjalankan seluruh `tests/Feature/AdminPenempatan*.php` setelah perubahan. |

---

## 8. Kriteria Selesai (Definition of Done)

- [x] Rencana kerja disetujui pengguna.
- [x] Satu kelompok yang sudah ditempatkan hanya tampil **1 baris** di daftar **Sudah Ditempatkan** (bukan 2+ baris).
- [x] Label `Ketua: ...` selalu menampilkan nama Ketua Tim yang sebenarnya.
- [x] Pencarian nama/NIM anggota tim tetap menampilkan baris kelompoknya.
- [x] Seluruh test Penempatan & `./vendor/bin/pint --test` lolos 100%.

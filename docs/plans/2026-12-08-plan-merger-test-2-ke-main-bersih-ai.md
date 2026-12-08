# Rencana Kerja: Merger `test-2` → `main` (Main Bersih dari AI)

> Status: **DRAFT — menunggu persetujuan user.** Belum ada perubahan Git/kode yang dilakukan.
> Tanggal: 2026-12-08 · Basis data: `git fetch origin` per 2026-12-08 14:42 WIB

---

## 1. Tujuan

1. Semua perubahan produk di `test-2` (33 commit: feat, fix, perf, refactor, style, test, chore, docs) masuk ke `main`.
2. Dokumentasi produk di `main` diperbarui (CHANGELOG, README, `docs/features`, `docs/architecture`, `docs/operations`).
3. **`main` = produk jadi, bersih dari artefak AI** — tidak ada file AI di tree *maupun* di riwayat commit `main`.
4. **`test-2` = ruang kerja** — boleh "kotor", artefak AI (`.agents/`, `docs/plans/`, dll.) tetap ada dan tidak hilang.
5. Terbentuk **alur rutin** yang bisa diulang setiap kali `test-2` siap dipromosikan ke `main`.

---

## 2. Kondisi Saat Ini (hasil investigasi)

| Item | Temuan |
| :--- | :--- |
| `test-2` lokal vs `origin/test-2` | Identik (0 ahead / 0 behind) |
| Commit `test-2` belum di `main` | 33 commit (+3 sudah setara via PR #47/#48) |
| Commit `main` belum di `test-2` | ~20 commit (PR #47 cleanup, PR #48 role-bugs + `PenempatanPolicy::viewAny`, README/CI, `ff072e3` purge AI) |
| Merge-base | `b51759d` (2026-11-25) |
| Konflik bila di-merge | **7 file**: `README.md`, `app/Policies/PenempatanPolicy.php`, `docs/architecture/frontend.md`, `docs/features/administration.md`, `docs/features/registration.md`, `resources/css/app.css`, `run.bat` |
| ⚠️ Bahaya merge `main` → `test-2` mentah | `main` menghapus **~1001 file** sejak merge-base (mayoritas artefak AI). Merge biasa akan **ikut menghapus `.agents/`, `docs/plans/`, `docs/wiki/` dari `test-2`**. |
| `.gitignore` | Sama di kedua branch; sudah meng-ignore `.agents/`, `AGENTS.md`, `GEMINI.md`, `skills-lock.json` (di `test-2` file tsb di-*force add*) |
| Working tree lokal | 1 file untracked: `database/seeders/CompleteAllTypesSeeder.php` |

### 2.1 Daftar Path Artefak AI (TIDAK boleh masuk `main`)

```
.agents/                                   (194 file)
AGENTS.md
GEMINI.md
skills-lock.json
FONT_AUDIT_REPORT.md
docs/plans/                                (756 file)
docs/wiki/                                 (13 file, termasuk project-rules & CODEBASE_GRAPH_REPORT)
docs/tooling/TOOLING.md                    (inventaris MCP/skill AI)
docs/screenshots/responsive-audit/         (10 screenshot audit)
docs/development/screenshots/darkmode/     (5 screenshot audit)
docs/development/bahasa-audit.txt
docs/development/darkmode-audit.txt
(+ pengaman: CLAUDE.md, .mcp.json, graphify-out/, .claude/, .cursor/ bila suatu saat muncul)
```

### 2.2 Yang MASUK `main` (produk)

- Semua perubahan di `app/`, `resources/`, `routes/`, `database/` (termasuk migration baru `2026_12_01_180000_add_foto_to_kelompok_magang_table.php` dan 4 seeder demo), `lang/`, `tests/` (9 test baru + 20 modifikasi), `public/images/*.webp` (7 file), `scripts/check-asset-budget.mjs`, `.github/workflows/performance-budget.yml`, `vite.config.js`, `run.bat`, `docker/`.
- Docs produk: `docs/operations/performance-release-checklist.md` + modifikasi di `docs/architecture`, `docs/features`, `docs/development/development-guide.md`, `docs/operations/*`, `docs/reports/performance/*`, `README.md`.

---

## 3. Pendekatan Teknis

### Opsi yang dibandingkan

| Opsi | Cara | Kelebihan | Kekurangan |
| :--- | :--- | :--- | :--- |
| **A. Merge langsung + commit hapus AI** | `git merge test-2` ke `main`, lalu `git rm` artefak AI | Cepat, riwayat commit lengkap | ❌ Riwayat `main` berisi ~970 file AI (bisa di-*checkout* dari history). ❌ Setiap merge `main` → `test-2` berikutnya akan **menghapus AI dari `test-2`**. |
| **B. Cherry-pick 33 commit** | Cherry-pick satu per satu lalu buang file AI | Riwayat granular | ❌ Commit `test-2` banyak yang mencampur kode + `docs/plans`; 33× resolusi konflik; rawan salah. |
| **C. Promosi via release branch tersaring** ✅ | Sinkron `main` → `test-2` dulu (AI dipertahankan), lalu buat `release/*` dari `main` dan terapkan **diff `main..test-2` tanpa path AI** sebagai 1 commit rilis → PR ke `main` | ✅ `main` tidak pernah menyentuh file AI (tree & history bersih). ✅ `test-2` tetap utuh. ✅ Bisa diulang tiap rilis. ✅ Lewat PR + CI. | Riwayat granular 33 commit tidak ikut ke `main` (diringkas di pesan commit + CHANGELOG). |

**Rekomendasi: Opsi C.** Satu-satunya opsi yang memenuhi "main bersih" + "test-2 tetap kotor" sekaligus tanpa saling merusak di sinkronisasi berikutnya.

```mermaid
flowchart LR
    T2["test-2 (ruang kerja + AI)"] -->|"Fase 1: merge main → test-2<br/>AI dipulihkan"| T2s["test-2 tersinkron"]
    T2s -->|"Fase 2: update docs produk"| T2d["test-2 + docs baru"]
    M["main"] -->|"Fase 3: branch"| R["release/2026-12-08-sync-test-2"]
    T2d -->|"diff tanpa path AI"| R
    R -->|"PR + CI hijau"| M2["main (produk bersih)"]
    M2 -->|"Fase 4: merge balik (no-op)"| T2f["test-2"]
```

---

## 4. Asumsi & Pertanyaan Terbuka

**Asumsi kerja:**
1. Daftar path di §2.1 adalah definisi "artefak AI". Screenshot/txt audit dianggap artefak kerja AI → tidak masuk `main`.
2. `main` menerima perubahan lewat **Pull Request** (pola PR #47/#48), bukan push langsung.
3. Tidak ada *force push* ke branch mana pun.
4. Tidak ada rewrite history `main` yang sudah ada.

**Pertanyaan terbuka (perlu jawaban user):**
1. File untracked `database/seeders/CompleteAllTypesSeeder.php` — ikut dibawa (commit di `test-2` dulu) atau dibiarkan?
2. Jejak AI kecil yang **sudah ada di `main` saat ini** — ikut dibersihkan juga?
   - Komentar `Sesuai Aturan AGENTS.md` di 4 `resources/css/pages/*/profil-show.css` + `resources/js/pages/peserta/profil-show.js`
   - Referensi `docs/plans/...` di 7 file `docs/reports/**`
   - `scripts/setup-branch-protection.mjs` & `setup-github-projects.mjs` membaca `~/.gemini/antigravity/mcp_config.json`
   - Entri `.agents/`, `AGENTS.md`, `GEMINI.md` di `.gitignore` / `.gitattributes` / `.semgrepignore` (saran: **biarkan**, justru berfungsi sebagai pengaman)
3. Metode merge PR: **Merge commit** (saran — release branch hanya 1 commit, riwayat tetap rapi) atau **Squash**?

---

## 5. Perubahan File

| File / Area | Aksi | Ringkasan |
| :--- | :--- | :--- |
| `app/Policies/PenempatanPolicy.php` | Modify (resolve konflik) | Gabungkan `viewAny` dari `main` + perubahan `test-2` |
| `resources/css/app.css` | Modify (resolve konflik) | Ambil struktur split MAG-PERF-005 dari `test-2`, porting tambahan dari `main` ke entry yang sesuai |
| `README.md`, `run.bat` | Modify (resolve konflik) | Gabungkan header/badge `main` + konten `test-2` |
| `docs/architecture/frontend.md`, `docs/features/administration.md`, `docs/features/registration.md` | Modify (resolve konflik + update) | Gabungkan & sinkron fitur terbaru |
| `CHANGELOG.md` | Modify | Tambah entri `[1.4.0] - 2026-12-08` (Ditambahkan / Diubah / Diperbaiki / Performa / Dihapus) |
| `docs/features/participants.md`, `mentors.md`, `placement.md`, `public-portal.md`, `superadmin.md` | Modify | Logbook read-only pasca selesai, filter tugas individu, aktivasi anggota tim, foto tim, nama tim di profil mentee, site-editor baru, istilah "Tim" |
| `docs/architecture/frontend.md`, `docs/development/testing.md`, `docs/operations/deployment.md` | Modify | Entry Vite baru (core/role shell/page), jumlah test, budget CI, cache nginx, migration baru |
| `docs/README.md` | Modify | Indeks docs: tambah `performance-release-checklist.md` |
| Semua path §2.1 | — | **Tidak disentuh di `test-2`, tidak pernah masuk `main`** |

> Blade: tidak ada perubahan Blade baru oleh rencana ini selain yang **sudah ada** di commit `test-2` (mis. `admin/penempatan/antrean-show.blade.php`) dan hasil resolusi konflik bila ada.

---

## 6. Langkah Implementasi

### Fase 0 — Persiapan & Backup (non-destruktif)
- [ ] `git status --short` → putuskan nasib `CompleteAllTypesSeeder.php` (Pertanyaan #1)
- [ ] `git fetch origin --prune`
- [ ] Buat tag backup lokal: `git tag backup/main-20261208 origin/main` dan `git tag backup/test-2-20261208 origin/test-2`
- [ ] Simpan daftar path AI (§2.1) ke file kerja **di `test-2` saja**: `docs/plans/release-ai-paths.txt` (dipakai ulang tiap rilis)

### Fase 1 — Sinkron `main` → `test-2` (AI dipertahankan)
- [ ] `git checkout test-2`
- [ ] `git merge --no-ff --no-commit origin/main`
- [ ] Pulihkan file AI yang terhapus oleh merge: daftar `git diff --cached --name-only --diff-filter=D` → untuk setiap path yang cocok §2.1 jalankan `git checkout HEAD -- <path>`
- [ ] Review sisa penghapusan non-AI (harus hanya hasil chore cleanup yang memang sudah dihapus juga di `test-2`)
- [ ] Resolve 7 konflik (lihat §5), terutama `PenempatanPolicy.php` (pertahankan `viewAny`) dan `resources/css/app.css` (struktur split `test-2`)
- [ ] Cek duplikasi logika `fix(roles)`: versi `main` (`bddcd31`) vs `test-2` (`36f31cc`) — pastikan tidak ada method/guard ganda
- [ ] Verifikasi AI masih utuh: `git diff --name-only --diff-filter=D HEAD` tidak memuat path §2.1
- [ ] Jalankan Quality Gate (§7) di `test-2`
- [ ] Commit: `merge: sync main into test-2 and preserve workspace artifacts`
- [ ] Push `test-2` (normal push, tanpa force) — **hanya setelah izin user**

### Fase 2 — Update Dokumentasi Produk (di `test-2`)
- [ ] Tulis entri `CHANGELOG.md` `[1.4.0]` dari 33 commit (dikelompokkan per tipe)
- [ ] Update `docs/features/*.md`, `docs/architecture/frontend.md`, `docs/development/testing.md`, `docs/operations/deployment.md`, `docs/README.md`, `README.md` sesuai §5
- [ ] Pastikan docs produk **tidak menautkan** ke `docs/plans/`, `docs/wiki/`, `.agents/` (link mati di `main`)
- [ ] Commit: `docs: update product documentation for v1.4.0`

### Fase 3 — Promosi ke `main` via release branch tersaring
- [ ] `git checkout -b release/2026-12-08-sync-test-2 origin/main`
- [ ] Terapkan diff produk saja:
  ```powershell
  git diff --binary origin/main test-2 -- . `
    ':(exclude).agents' ':(exclude)AGENTS.md' ':(exclude)GEMINI.md' ':(exclude)skills-lock.json' `
    ':(exclude)FONT_AUDIT_REPORT.md' ':(exclude)docs/plans' ':(exclude)docs/wiki' `
    ':(exclude)docs/tooling/TOOLING.md' ':(exclude)docs/screenshots/responsive-audit' `
    ':(exclude)docs/development/screenshots/darkmode' ':(exclude)docs/development/*-audit.txt' `
    | git apply --index --binary
  ```
- [ ] **Gerbang kebersihan AI** (wajib kosong):
  - `git diff --cached --name-only | Select-String -Pattern '^(\.agents/|AGENTS\.md|GEMINI\.md|skills-lock|FONT_AUDIT|docs/(plans|wiki)/|docs/tooling/TOOLING)'`
  - `git ls-files | Select-String -Pattern '<pola yang sama>'`
- [ ] Verifikasi kelengkapan: `git diff --name-only HEAD test-2` (setelah commit) **hanya** menampilkan path §2.1
- [ ] Jalankan Quality Gate (§7) di release branch
- [ ] Commit: `release: promote test-2 features to main (v1.4.0)` — body berisi daftar ringkas 33 commit per tipe
- [ ] Push release branch & buka PR ke `main` — **hanya setelah izin user**
- [ ] Tunggu CI (quality gate, CodeQL, gitleaks, performance-budget) hijau → merge PR (metode sesuai Pertanyaan #3)

### Fase 4 — Pasca-merge
- [ ] `git checkout test-2; git merge origin/main` → harus nyaris no-op; verifikasi tidak ada file AI terhapus
- [ ] `git diff --name-only origin/main test-2` = hanya path §2.1 ✅
- [ ] (Opsional) tag rilis `v1.4.0` di `main`
- [ ] ⚠️ Deploy: migration baru `add_foto_to_kelompok_magang_table` perlu `php artisan migrate` di server (aditif, bukan destruktif — tetap backup DB dulu)
- [ ] Hapus branch release setelah merge (opsional)

### Alur Rutin Berikutnya (setiap rilis)
1. Kerja harian + AI di `test-2`.
2. Saat siap rilis: ulangi **Fase 1 → 4** (sinkron `main` → `test-2`, update docs, release branch tersaring, PR).
3. Jangan pernah `git merge test-2` langsung ke `main`.

---

## 7. Strategi Testing / Quality Gate

Dijalankan di **Fase 1 (test-2)** dan **Fase 3 (release branch)**, dengan PHP 8.3 aktual dan database testing terisolasi:

| Gate | Command | Kriteria |
| :--- | :--- | :--- |
| Feature + Unit test | `php artisan test` | Semua lulus, termasuk 9 test baru (`AdminPenempatanKelompokDeduplicationTest`, `TimAnggotaLoginBiodataDanPenempatanTest`, `PesertaProfilFotoTimTest`, dll.) |
| Static analysis | `./vendor/bin/phpstan analyse --memory-limit=1G` | 0 error baru |
| Format | `./vendor/bin/pint --test` | Lulus |
| Build aset | `npm run build` (output `public/build/` tidak di-commit) | Sukses, `node scripts/check-asset-budget.mjs` lulus |
| Migration | `php artisan migrate:fresh --seed` di DB testing | Sukses, migration foto kelompok jalan |
| Smoke manual (4 role) | Login Admin, Pembimbing, Peserta (individu & tim), SuperAdmin | Dashboard, penempatan, logbook PDF, dark mode, site-editor normal |
| Sad path | Akses lintas role → 403; SuperAdmin tetap read-only | `PenempatanPolicy::viewAny` & guard read-only tetap jalan |

---

## 8. Risiko & Mitigasi

| Risiko | Dampak | Mitigasi |
| :--- | :--- | :--- |
| ⚠️ Merge `main` → `test-2` menghapus ~1001 file AI | Ruang kerja AI hilang | `--no-commit` + pulihkan path §2.1 sebelum commit; tag backup |
| Konflik `resources/css/app.css` (split CSS vs perubahan `main`) | Styling hilang/dobel | Ambil struktur `test-2`, porting rule `main` ke entry yang tepat; `npm run build` + cek visual |
| `fix(roles)` versi berbeda di dua branch | Logika ganda / regresi role | Diff manual `bddcd31` vs `36f31cc`, jalankan test role & policy |
| File produk tertinggal karena salah exclude | Fitur tidak lengkap di `main` | Cek `git diff --name-only release test-2` = hanya path AI |
| File AI ikut masuk `main` | `main` tidak bersih | Gerbang kebersihan AI wajib kosong sebelum commit + review PR |
| Migration baru di production | Error deploy jika lupa migrate | Catat di CHANGELOG & deployment.md; backup DB sebelum migrate |
| Riwayat 33 commit tidak granular di `main` | Sulit `git blame` per fitur | Riwayat granular tetap ada di `test-2`; body commit rilis + CHANGELOG berisi daftar lengkap |

---

## 9. Definition of Done

- [ ] `origin/main` memuat seluruh perubahan produk dari `test-2`
- [ ] `git ls-files` di `main` tidak memuat satu pun path §2.1, dan riwayat `main` tidak pernah menambah path tsb
- [ ] `test-2` masih memiliki `.agents/`, `docs/plans/`, `docs/wiki/`, `AGENTS.md`, `GEMINI.md`, dll.
- [ ] `git diff --name-only origin/main origin/test-2` hanya berisi path artefak AI
- [ ] CHANGELOG `[1.4.0]` + docs produk ter-update tanpa link ke artefak AI
- [ ] Semua Quality Gate §7 lulus dan CI PR hijau
- [ ] Tidak ada force push, tidak ada operasi Git destruktif

---

## 10. Saran Lanjutan (di luar scope)

1. **CI guard di `main`**: workflow kecil yang gagal bila PR ke `main` memuat path §2.1 — mencegah kebocoran AI permanen.
2. **Branch protection `main`**: wajib PR + CI hijau, larang push langsung.
3. **Script promosi** (`scripts/promote-to-main.ps1` disimpan di `test-2`) untuk mengotomasi Fase 3.
4. Rapikan branch remote lama (`merge/sync-test-2-*`, dependabot usang) setelah rilis.

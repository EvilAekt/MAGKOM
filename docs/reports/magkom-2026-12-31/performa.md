# Pengukuran Chromium lokal

Playwright dengan Chrome, simulasi Android 390 × 844, DPR 2, unduh 1,6 Mbps, latensi 150 ms. Tiga konteks baru per halaman, kunjungan ulang dalam konteks yang sama. Median tiap metrik dihitung terpisah. Pengamatan sampai tiga detik setelah jaringan tenang dan LCP awal. Lebar 360, 412 dan desktop 1440 diuji untuk tampilan tanpa pembatasan jaringan. Bukti 390 peserta diambil ulang tanpa pembatasan jaringan untuk menghindari artefak tangkapan layar.

HTML dirender dari Laravel lokal dengan data sintetis, koneksi tiruan tanpa PDO, cache dan sesi array, peserta fiktif di memori, kuota kosong, pengaturan standar, CAPTCHA lokal yang disajikan ulang dan polling kosong. Versi awal berasal dari 25a707b dengan build lokal awal. Versi baru memakai build Vite terisolasi. WebP dokumentasi yang rusak di disk dipulihkan persis dari 25a707b sebelum kedua pengukuran. Server uji loopback mengompresi HTML, CSS, JS dan SVG statis, menyimpan aset statis 30 hari dan menonaktifkan cache HTML. Akses eksternal diblokir, termasuk font Google dan layanan CAPTCHA eksternal.

Angka mencerminkan kunjungan awal tanpa scroll. Foto pada slide lanjutan dapat diunduh ketika dibuka. Durasi tidak mencakup waktu backend nyata, CMS produksi, data pengguna atau transfer font eksternal. Nilai transfer berasal dari Resource Timing transferSize, termasuk perkiraan header Chromium. Jumlah permintaan hanya menghitung transfer nonnol. CLS adalah jumlah pergeseran tanpa input pada jendela pengamatan. [Data tiga ulangan](pengukuran.json).

| Halaman | Tahap | Kunjungan | Byte | Permintaan | Load ms | LCP ms | CLS |
|---|---|---|---:|---:|---:|---:|---:|
| / | Sebelum | Awal | 293786 | 9 | 855 | 692 | 0 |
| / | Sebelum | Ulang | 16701 | 1 | 294 | 224 | 0 |
| / | Sesudah | Awal | 138967 | 7 | 637 | 636 | 0 |
| / | Sesudah | Ulang | 16665 | 1 | 300 | 220 | 0 |
| /register | Sebelum | Awal | 599736 | 9 | 2419 | 520 | 0 |
| /register | Sebelum | Ulang | 15889 | 2 | 405 | 216 | 0 |
| /register | Sesudah | Awal | 131120 | 8 | 647 | 468 | 0 |
| /register | Sesudah | Ulang | 16029 | 2 | 406 | 212 | 0 |
| /peserta/pendaftaran | Sebelum | Awal | 300223 | 19 | 1078 | 924 | 0 |
| /peserta/pendaftaran | Sebelum | Ulang | 7851 | 2 | 218 | 220 | 0 |
| /peserta/pendaftaran | Sesudah | Awal | 208050 | 17 | 1051 | 916 | 0 |
| /peserta/pendaftaran | Sesudah | Ulang | 7739 | 2 | 215 | 216 | 0 |

## Transfer awal menurut jenis, dalam byte

| Halaman | Tahap | Gambar | Font lokal | CSS | JS | Video | HTML dan lainnya |
|---|---|---:|---:|---:|---:|---:|---:|
| / | Sebelum | 251500 | 0 | 16576 | 9009 | 0 | 16701 |
| / | Sesudah | 96717 | 0 | 16576 | 9009 | 0 | 16665 |
| /register | Sebelum | 570479 | 0 | 5870 | 12504 | 0 | 10883 |
| /register | Sesudah | 101723 | 0 | 5870 | 12504 | 0 | 11023 |
| /peserta/pendaftaran | Sebelum | 186718 | 0 | 61855 | 43799 | 0 | 7851 |
| /peserta/pendaftaran | Sesudah | 96717 | 0 | 61855 | 41739 | 0 | 7739 |

## Tampilan

| Halaman | Lebar | Awal | Akhir |
|---|---:|---|---|
| / | 360 | [Sebelum](bukti/before-home360.png) | [Sesudah](bukti/after-home360.png) |
| / | 390 | [Sebelum](bukti/before-home390.png) | [Sesudah](bukti/after-home390.png) |
| / | 412 | [Sebelum](bukti/before-home412.png) | [Sesudah](bukti/after-home412.png) |
| / | 1440 | [Sebelum](bukti/before-home1440.png) | [Sesudah](bukti/after-home1440.png) |
| /register | 360 | [Sebelum](bukti/before-register360.png) | [Sesudah](bukti/after-register360.png) |
| /register | 390 | [Sebelum](bukti/before-register390.png) | [Sesudah](bukti/after-register390.png) |
| /register | 412 | [Sebelum](bukti/before-register412.png) | [Sesudah](bukti/after-register412.png) |
| /register | 1440 | [Sebelum](bukti/before-register1440.png) | [Sesudah](bukti/after-register1440.png) |
| /peserta/pendaftaran | 360 | [Sebelum](bukti/before-peserta360.png) | [Sesudah](bukti/after-peserta360.png) |
| /peserta/pendaftaran | 390 | [Sebelum](bukti/before-peserta390.png) | [Sesudah](bukti/after-peserta390.png) |
| /peserta/pendaftaran | 412 | [Sebelum](bukti/before-peserta412.png) | [Sesudah](bukti/after-peserta412.png) |
| /peserta/pendaftaran | 1440 | [Sebelum](bukti/before-peserta1440.png) | [Sesudah](bukti/after-peserta1440.png) |

## Sepuluh transfer terbesar atau semua jika kurang dari sepuluh

### / • Sebelum

1. `/favicon.ico` — 90001 B
2. `/favicon.png` — 90001 B
3. `/images/hero_dokumentasi_diskominfo.webp` — 64782 B
4. `/` — 16701 B
5. `/build/assets/landing-BDSLDK4m.css` — 11776 B
6. `/build/assets/landing-D7lWKAwH.js` — 9009 B
7. `/images/logo-sleman-152.webp` — 6716 B
8. `/css/landing-faq-redesign.css` — 2630 B
9. `/build/assets/landing-faq-BuXIRvtZ.css` — 2170 B

### / • Sesudah

1. `/favicon.ico` — 90001 B
2. `/` — 16665 B
3. `/build/assets/landing-BDSLDK4m.css` — 11776 B
4. `/build/assets/landing-D7lWKAwH.js` — 9009 B
5. `/images/logo-sleman-152.webp` — 6716 B
6. `/css/landing-faq-redesign.css` — 2630 B
7. `/build/assets/landing-faq-BuXIRvtZ.css` — 2170 B

### /register • Sebelum

1. `/images/logo-sleman.png` — 385471 B
2. `/favicon.ico` — 90001 B
3. `/favicon.png` — 90001 B
4. `/register` — 10883 B
5. `/build/assets/auth-depth-DVoumL8t.js` — 10253 B
6. `/build/assets/auth-depth-DAhdiTLz.css` — 5870 B
7. `/captcha/image` — 5006 B
8. `/js/theme-init.js` — 1328 B
9. `/build/assets/password-strength-1boh9Zl1.js` — 923 B

### /register • Sesudah

1. `/favicon.ico` — 90001 B
2. `/register` — 11023 B
3. `/build/assets/auth-depth-DVoumL8t.js` — 10253 B
4. `/images/logo-sleman-152.webp` — 6716 B
5. `/build/assets/auth-depth-DAhdiTLz.css` — 5870 B
6. `/captcha/image` — 5006 B
7. `/js/theme-init.js` — 1328 B
8. `/build/assets/password-strength-1boh9Zl1.js` — 923 B

### /peserta/pendaftaran • Sebelum

1. `/favicon.ico` — 90001 B
2. `/favicon.png` — 90001 B
3. `/build/assets/peserta-shell-Dt-f_xja.css` — 29055 B
4. `/build/assets/app-DK5f9isL.js` — 20599 B
5. `/build/assets/app-DeDMtdXf.css` — 17016 B
6. `/css/gentelella-theme.css` — 11660 B
7. `/peserta/pendaftaran` — 7538 B
8. `/images/logo-sleman-152.webp` — 6716 B
9. `/js/realtime-sse.js` — 5943 B
10. `/build/assets/dashboard-C3nAPjI8.js` — 5687 B

### /peserta/pendaftaran • Sesudah

1. `/favicon.ico` — 90001 B
2. `/build/assets/peserta-shell-Dt-f_xja.css` — 29055 B
3. `/build/assets/app-DK5f9isL.js` — 20599 B
4. `/build/assets/app-DeDMtdXf.css` — 17016 B
5. `/css/gentelella-theme.css` — 11660 B
6. `/peserta/pendaftaran` — 7426 B
7. `/images/logo-sleman-152.webp` — 6716 B
8. `/js/realtime-sse.js` — 5943 B
9. `/build/assets/dashboard-C3nAPjI8.js` — 5687 B
10. `/build/assets/pendaftaran-index-B7SW1s7t.css` — 4124 B

# Audit dependensi MAGKOM • 31 Desember 2026

## Prioritas DevOps

1. Prioritaskan [CVE-2026-142612](https://github.com/laravel/framework/security/advisories/GHSA-8h64-cpq2-9h2g) pada Laravel 10.50.3. Pemrosesan JSON oleh middleware global dapat mengganggu ketersediaan sebelum autentikasi. Minta DevOps mengevaluasi batas request dan mitigasi resmi tanpa mengubah konfigurasi di sini.
2. Periksa isolasi server pengembangan [Vite](https://github.com/advisories/GHSA-p4f5-76q4-ffq7). Versi terkunci cocok dengan advisori kritis saat server terekspos jaringan. Kandidat cabang 6 adalah 6.4.6. Aset hasil build tidak menjalankan server pengembangan.
3. Tinjau dua kecocokan kritis PHP. Konfigurasi lokal memakai guard web session dan rute API Sanctum. Batas perbaikan khusus advisori ini adalah 10.50.4 pada cabang 10, sementara advisori lain tetap perlu ditangani. Penggunaan guard token bawaan yang disebut PKSA-b41t-wbzk-9q51 belum terbukti. Bridge PSR-7 berasal dari Sentry. Penggunaan UriSigner dan HttpCache yang relevan dengan PKSA-q25n-5mw6-kn7b juga belum terbukti.
4. Prioritaskan pemeriksaan unggahan, email, validasi dan HTTP. Symfony HTTP Foundation 6.4.53 sesuai rentang ^6.4 Laravel, termasuk [FileBag untuk unggahan](https://symfony.com/cve-2026-149603) dan [UriSigner](https://symfony.com/cve-2026-149628). Tinjau komponen Symfony terkait bersama. Periksa Axios secara terpisah di bawah.
5. Diskusikan [masa dukungan Laravel 10](https://laravel.com/docs/10.x/releases#support-policy) dengan DevOps. Dukungan keamanan berakhir 4 Februari 2025. Tunda keputusan upgrade serta perubahan mayor Carbon, Serializable Closure dan Dompdf.

## Axios di MAGKOM

Pencocokan ulang [advisori repositori Axios](https://github.com/axios/axios/security/advisories) menambah 20 ID di luar hasil npm. Versi yang sudah memenuhi batas perbaikan dikeluarkan. MAGKOM memanggil window.axios.post dari dashboard peserta dan pembimbing. Periksa URL tujuan, serialisasi formulir dan proteksi XSRF pada browser. Penggunaan [adapter Node](https://github.com/axios/axios/security/advisories/GHSA-vwp8-gcp6-rrjw) tidak ditemukan di jalur ini. Penggunaan eksplisit [adapter Fetch](https://github.com/axios/axios/security/advisories/GHSA-5gxj-9r28-x6r4) dengan maxContentLength dan URL data dari pengguna juga belum terbukti. Advisori Fetch terakhir belum mencantumkan perbaikan. 1.22.0 dan 1.23.0 hanya kandidat parsial. Jangan menganggap hasil kosong npm sebagai jaminan seluruh advisori tertutup.

## Cakupan dan batas

[Packagist](https://packagist.org/apidoc#list-security-advisories) mengembalikan entri untuk seluruh 133 nama Composer. Sebanyak 167 entri npm termasuk platform opsional diperiksa lewat [npm Bulk Advisory](https://docs.npmjs.com/cli/v10/commands/npm-audit#bulk-advisory-endpoint). Hanya nama package publik dan versi yang diperlukan untuk permintaan tersebut. Rentang stabil Packagist dinormalisasi untuk perbandingan semver. Tidak ada perubahan instalasi, uji eksploitasi atau akses produksi.

Ada 155 kecocokan pada 24 package, terdiri dari 3 kritis, 34 tinggi, 93 sedang termasuk moderate dan 25 rendah. Tingkat risiko mengikuti sumber. Keterpaparan nyata bergantung pada jalur eksekusi. [Inventaris](inventaris.csv) mencakup package tanpa kecocokan, termasuk Tailwind, GSAP, Sanctum dan Socialite. [Daftar advisori](advisori.csv) memuat ID, versi, rentang, tingkat, dan tautan per temuan.

Kandidat di bawah adalah rilis stabil yang tersedia di registri di luar rentang temuan, dengan prioritas cabang minor yang sama. Pemeriksaan ulang npm Bulk Advisory untuk Axios 1.22.0 dan 1.23.0, Vite 6.4.6 serta postcss-selector-parser 6.1.6 tidak menghasilkan kecocokan saat audit. Versi terpasang 133 package Composer dan 117 npm sesuai lockfile. Sebanyak 50 entri npm opsional tidak terpasang. Verifikasi ulang advisori, persyaratan PHP dan Node, resolusi transitif serta pengujian integrasi sebelum memutuskan pembaruan. Composer CLI tidak tersedia untuk validasi solver.

| Package | Versi | Lingkup | Jumlah | Kandidat evaluasi | Relevansi dan batas |
|---|---|---|---:|---|---|
| dompdf/dompdf | 2.0.8 | app / transitive | 6 | 3.1.6 | Pembuatan PDF. Wrapper 2.x mengunci ^2.0.7, perlu evaluasi wrapper bersama DevOps. |
| egulias/email-validator | 4.0.4 | app / transitive | 3 | 4.0.6 | Validasi email dan pengiriman surat. Rentang Laravel mengizinkan 4.x. |
| guzzlehttp/guzzle | 7.15.5 | app / direct | 6 | 7.19.1 | Klien HTTP termasuk Socialite dan Turnstile. Tetap di 7.x. |
| guzzlehttp/psr7 | 2.13.1 | app / transitive | 1 | 2.13.4 | Pesan HTTP Guzzle. Uji bersama Guzzle. |
| laravel/framework | 10.50.3 | app / direct | 36 | 12.77.0 | Upgrade besar ditunda. Tidak ditemukan kandidat 10.x yang menutup semua kecocokan. |
| laravel/serializable-closure | 1.3.7 | app / transitive | 1 | 2.0.16 | Serialisasi closure. Laravel 10 mengunci ^1.3, kandidat 2.x terhalang. |
| league/commonmark | 2.10.3 | app / transitive | 5 | 2.12.0 | Markdown. Verifikasi sumber isi dinamis sebelum perenderan. |
| masterminds/html5 | 2.11.0 | app / transitive | 10 | 2.13.1 | Pemrosesan HTML pada jalur PDF. Periksa bersama Dompdf. |
| nesbot/carbon | 2.73.0 | app / transitive | 4 | 3.17.0 | Tanggal dan periode magang. Laravel 10 mengunci ^2.67, kandidat 3.x terhalang. |
| nette/utils | 4.1.5 | app / transitive | 1 | 4.1.7 | Utilitas transitif Nette. Periksa pemrosesan konfigurasi. |
| phpseclib/phpseclib | 4.0.2 | app / transitive | 17 | 4.0.5 | Transitif Socialite. Verifikasi jalur provider autentikasi yang aktif. |
| symfony/error-handler | 6.4.47 | app / transitive | 1 | 6.4.53 | Penanganan galat. Uji respons tanpa debug. |
| symfony/http-foundation | 6.4.47 | app / transitive | 12 | 6.4.53 | Pemrosesan permintaan dan berkas. Prioritaskan karena ada unggahan peserta. |
| symfony/http-kernel | 6.4.47 | app / transitive | 9 | 6.4.53 | Pemrosesan HTTP. Uji middleware dan respons. |
| symfony/mailer | 6.4.46 | app / transitive | 1 | 6.4.53 | Pengiriman surel. Periksa alur verifikasi akun. |
| symfony/mime | 6.4.46 | app / transitive | 6 | 6.4.53 | MIME dan lampiran. Uji surat dan berkas. |
| symfony/psr-http-message-bridge | 7.4.21 | app / transitive | 2 | 7.4.27 | Transitif Sentry. Konfirmasi pemakaian konversi PSR-7 dan cache HTTP. |
| symfony/routing | 6.4.47 | app / transitive | 6 | 6.4.53 | Pencocokan rute. Uji URL bertanda tangan. |
| vlucas/phpdotenv | 5.7.0 | app / transitive | 2 | 5.8.1 | Pembacaan konfigurasi. Periksa saat bootstrap terisolasi. |
| laravel/pint | 1.30.4 | dev / direct | 1 | 1.30.7 | Formatter khusus pengembangan. Periksa CI. |
| symfony/yaml | 7.4.20 | dev / transitive | 1 | 7.4.23 | Transitif Laravel Sail. Periksa sumber YAML untuk tooling. |
| axios | 1.20.0 | app / direct | 22 | 1.23.0 parsial | Klien browser. Kandidat parsial, evaluasi 1.23.0 sesuai batas ^1.20.0 dan catatan Fetch. |
| postcss-selector-parser | 6.1.5 | dev / transitive | 1 | 6.1.6 | Parser selector CSS pada build. Uji keluaran Tailwind. |
| vite | 6.4.5 | dev / direct | 1 | 6.4.6 | Server pengembangan. Batasi ke loopback dan uji kompatibilitas plugin Vite. |

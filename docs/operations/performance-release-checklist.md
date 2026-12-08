# MAGKOM Performance Release & Staging Sign-Off Checklist

Dokumen ini melengkapi gate `MAG-PERF-017`, `MAG-PERF-018`, dan `MAG-PERF-019`.

## 1. Pre-Merge CI Gate (`MAG-PERF-018`)
- [x] `npm run build` sukses tanpa error.
- [x] `node scripts/check-asset-budget.mjs` lolos untuk seluruh entry core & shell (`app.css`, `dashboard-shell.css`, `peserta-shell.css`, `app.js`, `app-layout.js`, `dashboard-shell.js`, `peserta-shell.js`).
- [x] `./vendor/bin/pint --test`, `./vendor/bin/phpstan analyse --memory-limit=1G`, dan `php artisan test` lolos.

## 2. Staging Verification (`MAG-PERF-014`, `MAG-PERF-015`, `MAG-PERF-019`)
- [ ] Deploy branch ke staging dengan Nginx (`docker/nginx.conf` / `docs/operations/nginx-performance-optimization.conf`).
- [ ] Verifikasi header HTTP dengan `curl -I`:
  - `/build/assets/*` mengembalikan `Cache-Control: public, max-age=31536000, immutable` dan `Content-Encoding: gzip` (untuk CSS/JS).
  - `/images/*` dan `/css/*` mengembalikan `Cache-Control: public, max-age=2592000, stale-while-revalidate=86400`.
- [ ] Jalankan load test HTTP paralel nyata di staging (bukan produksi):
  ```bash
  k6 run -e BASE_URL=https://staging.magkom.example -e PROFILE=steady tests/load/k6-magkom-staging.js
  ```
- [ ] Verifikasi `REALTIME_SSE_ENABLED=false` (atau kapasitas worker PHP-FPM jika SSE diaktifkan) tidak memicu worker starvation / HTTP 504.
- [ ] Uji perangkat fisik Android kelas bawah + throttling Slow 4G pada rute publik dan seluruh role (`peserta`, `pembimbing`, `admin`, `superadmin`).

## 3. Privacy-Safe Field CWV Monitoring (`MAG-PERF-017`)
- [ ] Sebelum mengaktifkan RUM (`web-vitals`) di produksi, pastikan persetujuan kebijakan privasi:
  - Hanya kirim metrik agregat (`route_name`, `device_class`, `lcp_ms`, `inp_ms`, `cls`, `ttfb_ms`).
  - **Dilarang** mengirim PII, nilai form, token, query string sensitif, atau IP mentah.
  - Tetapkan sampling rate (mis. 10%–20%) dan retensi data (mis. 30–90 hari) untuk laporan p75 mobile vs desktop.

## 4. Rollback Plan
- Kembalikan ke commit baseline `test-2` (`a6c0842b`) atau tag rilis sebelumnya jika ditemukan regresi pada staging/canary.

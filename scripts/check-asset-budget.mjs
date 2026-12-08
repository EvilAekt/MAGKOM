import fs from 'node:fs';
import path from 'node:path';
import zlib from 'node:zlib';

const manifestPath = path.resolve('public/build/manifest.json');
if (!fs.existsSync(manifestPath)) {
    console.error('ERROR: public/build/manifest.json not found. Run `npm run build` first.');
    process.exit(1);
}

const manifest = JSON.parse(fs.readFileSync(manifestPath, 'utf8'));

// Deterministic gzipped byte budgets (based on MAG-PERF-005/006 post-optimization baseline + ~15% headroom)
const BUDGETS_GZIP_BYTES = {
    'resources/css/app.css': 22 * 1024,
    'resources/css/layouts/dashboard-shell.css': 36 * 1024,
    'resources/css/layouts/peserta-shell.css': 34 * 1024,
    'resources/js/app.js': 25 * 1024,
    'resources/js/layouts/app-layout.js': 3 * 1024,
    'resources/js/layouts/dashboard-shell.js': 6 * 1024,
    'resources/js/layouts/peserta-shell.js': 3 * 1024,
};

let failed = false;

for (const [entryKey, maxGzipBytes] of Object.entries(BUDGETS_GZIP_BYTES)) {
    const entry = manifest[entryKey];
    if (!entry) {
        console.error(`FAIL: Missing Vite manifest entry "${entryKey}"`);
        failed = true;
        continue;
    }

    const assetPath = path.resolve('public/build', entry.file);
    if (!fs.existsSync(assetPath)) {
        console.error(`FAIL: Missing built asset file "${assetPath}"`);
        failed = true;
        continue;
    }

    const raw = fs.readFileSync(assetPath);
    const gzipBytes = zlib.gzipSync(raw).length;
    const status = gzipBytes <= maxGzipBytes ? 'PASS' : 'FAIL';
    console.log(`${status}: ${entryKey} -> ${(gzipBytes / 1024).toFixed(2)} kB gzip (budget ${(maxGzipBytes / 1024).toFixed(2)} kB)`);

    if (gzipBytes > maxGzipBytes) {
        failed = true;
    }
}

if (failed) {
    console.error('\nPerformance asset budget exceeded. Review bundle imports before merging.');
    process.exit(1);
}

console.log('\nAll Vite asset budgets passed.');

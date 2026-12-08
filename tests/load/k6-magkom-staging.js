import http from 'k6/http';
import { check, sleep } from 'k6';

/**
 * MAGKOM — Real Concurrent HTTP Load Test (Staging / Local Nginx+PHP-FPM)
 *
 * Usage:
 *   k6 run -e BASE_URL=http://127.0.0.1:8080 tests/load/k6-magkom-staging.js
 *   k6 run -e BASE_URL=https://staging.magkom.example -e PROFILE=steady tests/load/k6-magkom-staging.js
 *
 * NEVER run stress profiles against production without explicit authorization.
 */

const BASE_URL = __ENV.BASE_URL || 'http://127.0.0.1:8080';
const PROFILE = __ENV.PROFILE || 'smoke';

const PROFILES = {
    smoke: {
        executor: 'constant-vus',
        vus: 5,
        duration: '30s',
    },
    ramp_up: {
        executor: 'ramping-vus',
        startVUs: 1,
        stages: [
            { duration: '30s', target: 15 },
            { duration: '1m', target: 30 },
            { duration: '30s', target: 0 },
        ],
    },
    steady: {
        executor: 'constant-vus',
        vus: 25,
        duration: '2m',
    },
    stress: {
        executor: 'ramping-vus',
        startVUs: 5,
        stages: [
            { duration: '30s', target: 25 },
            { duration: '1m', target: 50 },
            { duration: '30s', target: 100 },
            { duration: '30s', target: 0 },
        ],
    },
};

export const options = {
    scenarios: {
        magkom_http: PROFILES[PROFILE] || PROFILES.smoke,
    },
    thresholds: {
        http_req_failed: ['rate<0.01'],
        'http_req_duration{route:landing}': ['p(95)<800', 'p(99)<1500'],
        'http_req_duration{route:panduan_alur}': ['p(95)<800', 'p(99)<1500'],
        'http_req_duration{route:login}': ['p(95)<600'],
        'http_req_duration{route:health}': ['p(95)<250'],
    },
};

export default function () {
    const resLanding = http.get(`${BASE_URL}/`, { tags: { route: 'landing' } });
    check(resLanding, {
        'landing status 200': (r) => r.status === 200,
    });

    const resAlur = http.get(`${BASE_URL}/panduan-alur`, { tags: { route: 'panduan_alur' } });
    check(resAlur, {
        'panduan-alur status 200': (r) => r.status === 200,
    });

    const resLogin = http.get(`${BASE_URL}/login`, { tags: { route: 'login' } });
    check(resLogin, {
        'login status 200': (r) => r.status === 200,
    });

    const resHealth = http.get(`${BASE_URL}/health`, { tags: { route: 'health' } });
    check(resHealth, {
        'health status 200': (r) => r.status === 200,
    });

    sleep(1);
}

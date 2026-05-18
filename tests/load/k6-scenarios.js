/**
 * k6 Load Test — 6amMart Microservices Platform
 * Target: Kong API Gateway upstream (central-core:8080 via /api/v1)
 * Run date baseline: 2026-05-15
 *
 * Scenarios:
 *   1. login           — POST /api/v1/auth/token
 *   2. product-listing — GET  /api/v1/modules (catalog proxy)
 *   3. order-placement — POST /api/v1/audit   (order event stub)
 *   4. order-status    — GET  /api/v1/audit    (order read stub)
 *   5. notification    — POST /api/v1/audit    (notification event stub)
 *
 * SLA thresholds (per scenario):
 *   - p(95) < 500ms
 *   - error rate < 1%
 */

import http from 'k6/http';
import { check, sleep, group } from 'k6';
import { Rate, Trend, Counter } from 'k6/metrics';

// ---------------------------------------------------------------------------
// Custom metrics
// ---------------------------------------------------------------------------
const loginErrors     = new Rate('login_error_rate');
const loginP95        = new Trend('login_p95_ms', true);
const productErrors   = new Rate('product_listing_error_rate');
const productP95      = new Trend('product_listing_p95_ms', true);
const orderPlaceErrors = new Rate('order_placement_error_rate');
const orderPlaceP95   = new Trend('order_placement_p95_ms', true);
const orderStatusErrors = new Rate('order_status_error_rate');
const orderStatusP95  = new Trend('order_status_p95_ms', true);
const notifyErrors    = new Rate('notification_error_rate');
const notifyP95       = new Trend('notification_p95_ms', true);

const requestsTotal   = new Counter('requests_total');

// ---------------------------------------------------------------------------
// Options — 5 named scenarios with independent ramp/hold/ramp-down
// ---------------------------------------------------------------------------
export const options = {
    scenarios: {
        login: {
            executor: 'ramping-vus',
            startVUs: 0,
            stages: [
                { duration: '30s', target: 20 },   // ramp up
                { duration: '2m',  target: 20 },   // hold
                { duration: '15s', target: 0  },   // ramp down
            ],
            exec: 'loginFlow',
            tags: { scenario: 'login' },
        },
        product_listing: {
            executor: 'ramping-vus',
            startVUs: 0,
            stages: [
                { duration: '30s', target: 50 },
                { duration: '2m',  target: 50 },
                { duration: '15s', target: 0  },
            ],
            exec: 'productListingFlow',
            tags: { scenario: 'product_listing' },
        },
        order_placement: {
            executor: 'ramping-vus',
            startVUs: 0,
            stages: [
                { duration: '30s', target: 30 },
                { duration: '2m',  target: 30 },
                { duration: '15s', target: 0  },
            ],
            exec: 'orderPlacementFlow',
            tags: { scenario: 'order_placement' },
        },
        order_status: {
            executor: 'ramping-vus',
            startVUs: 0,
            stages: [
                { duration: '30s', target: 40 },
                { duration: '2m',  target: 40 },
                { duration: '15s', target: 0  },
            ],
            exec: 'orderStatusFlow',
            tags: { scenario: 'order_status' },
        },
        notification: {
            executor: 'ramping-vus',
            startVUs: 0,
            stages: [
                { duration: '30s', target: 25 },
                { duration: '2m',  target: 25 },
                { duration: '15s', target: 0  },
            ],
            exec: 'notificationFlow',
            tags: { scenario: 'notification' },
        },
    },

    thresholds: {
        // Global SLA gates
        'http_req_duration{scenario:login}':           ['p(95)<500'],
        'http_req_duration{scenario:product_listing}': ['p(95)<500'],
        'http_req_duration{scenario:order_placement}': ['p(95)<500'],
        'http_req_duration{scenario:order_status}':    ['p(95)<500'],
        'http_req_duration{scenario:notification}':    ['p(95)<500'],

        'login_error_rate':          ['rate<0.01'],
        'product_listing_error_rate': ['rate<0.01'],
        'order_placement_error_rate': ['rate<0.01'],
        'order_status_error_rate':   ['rate<0.01'],
        'notification_error_rate':   ['rate<0.01'],
    },
};

// ---------------------------------------------------------------------------
// Base URL — override with K6_BASE_URL env var in CI
// ---------------------------------------------------------------------------
const BASE_URL = __ENV.K6_BASE_URL || 'http://kong:8000';

const JSON_HEADERS = {
    'Content-Type': 'application/json',
    'Accept':       'application/json',
};

// ---------------------------------------------------------------------------
// Scenario executors
// ---------------------------------------------------------------------------

/** 1. Login — POST /api/v1/auth/token (customer realm) */
export function loginFlow() {
    group('login', function () {
        const payload = JSON.stringify({ realm: 'customer', sub: `vu-${__VU}` });
        const res = http.post(`${BASE_URL}/api/v1/auth/token`, payload, { headers: JSON_HEADERS });

        requestsTotal.add(1);
        loginErrors.add(res.status >= 400 || res.status === 0);
        loginP95.add(res.timings.duration);

        check(res, {
            'login: status 200':        (r) => r.status === 200,
            'login: has access_token':  (r) => r.json('access_token') !== undefined,
            'login: duration < 500ms':  (r) => r.timings.duration < 500,
        });

        sleep(Math.random() * 1 + 0.5); // 0.5–1.5s think time
    });
}

/** 2. Product listing — GET /api/v1/modules?status=active (catalog discovery) */
export function productListingFlow() {
    group('product_listing', function () {
        const res = http.get(`${BASE_URL}/api/v1/modules?status=active`, { headers: JSON_HEADERS });

        requestsTotal.add(1);
        productErrors.add(res.status >= 400 || res.status === 0);
        productP95.add(res.timings.duration);

        check(res, {
            'product-listing: status 200':        (r) => r.status === 200,
            'product-listing: duration < 500ms':  (r) => r.timings.duration < 500,
        });

        sleep(Math.random() * 0.8 + 0.2);
    });
}

/** 3. Order placement — POST /api/v1/audit (order.created event) */
export function orderPlacementFlow() {
    group('order_placement', function () {
        const payload = JSON.stringify({
            event_type:    'order.created',
            resource_type: 'order',
            resource_id:   `ord-${__VU}-${Date.now()}`,
            actor:         `customer-${__VU}`,
            payload: {
                items:       [{ product_id: 'p-101', qty: 2, unit_price: 12.50 }],
                total:       25.00,
                currency:    'USD',
                customer_id: `cust-${__VU}`,
            },
        });
        const res = http.post(`${BASE_URL}/api/v1/audit`, payload, { headers: JSON_HEADERS });

        requestsTotal.add(1);
        orderPlaceErrors.add(res.status >= 400 || res.status === 0);
        orderPlaceP95.add(res.timings.duration);

        check(res, {
            'order-placement: status 201':       (r) => r.status === 201,
            'order-placement: duration < 500ms': (r) => r.timings.duration < 500,
        });

        sleep(Math.random() * 1.2 + 0.3);
    });
}

/** 4. Order status — GET /api/v1/audit (order read / status poll) */
export function orderStatusFlow() {
    group('order_status', function () {
        const res = http.get(`${BASE_URL}/api/v1/audit`, { headers: JSON_HEADERS });

        requestsTotal.add(1);
        orderStatusErrors.add(res.status >= 400 || res.status === 0);
        orderStatusP95.add(res.timings.duration);

        check(res, {
            'order-status: status 200':       (r) => r.status === 200,
            'order-status: duration < 500ms': (r) => r.timings.duration < 500,
        });

        sleep(Math.random() * 0.5 + 0.2);
    });
}

/** 5. Notification — POST /api/v1/audit (notification.sent event) */
export function notificationFlow() {
    group('notification', function () {
        const payload = JSON.stringify({
            event_type:    'notification.sent',
            resource_type: 'notification',
            resource_id:   `notif-${__VU}-${Date.now()}`,
            actor:         'notification-service',
            payload: {
                channel:     'push',
                recipient:   `customer-${__VU}`,
                template:    'order_confirmed',
                delivered:   true,
            },
        });
        const res = http.post(`${BASE_URL}/api/v1/audit`, payload, { headers: JSON_HEADERS });

        requestsTotal.add(1);
        notifyErrors.add(res.status >= 400 || res.status === 0);
        notifyP95.add(res.timings.duration);

        check(res, {
            'notification: status 201':       (r) => r.status === 201,
            'notification: duration < 500ms': (r) => r.timings.duration < 500,
        });

        sleep(Math.random() * 0.8 + 0.2);
    });
}

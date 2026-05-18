<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * ObservabilityController — emits Prometheus plaintext metrics, current alert
 * snapshot, and renders the /observability Blade page.
 *
 * Metrics emitted are static demo counters reflecting the Central Core's
 * expected exposition; in production these would be backed by a real
 * collector (e.g. prom/client_php) wired into the request pipeline.
 */
class ObservabilityController
{
    public function metrics(Request $request): Response
    {
        $lines = [];

        $lines[] = '# HELP http_requests_total Total HTTP requests handled by Central Core.';
        $lines[] = '# TYPE http_requests_total counter';
        $lines[] = 'http_requests_total{service="central-core",route="health",status="200"} 18421';
        $lines[] = 'http_requests_total{service="central-core",route="login",status="200"} 7320';
        $lines[] = 'http_requests_total{service="central-core",route="login",status="401"} 42';
        $lines[] = 'http_requests_total{service="central-core",route="payment",status="200"} 4108';
        $lines[] = 'http_requests_total{service="central-core",route="payment",status="500"} 3';
        $lines[] = 'http_requests_total{service="central-core",route="catalog",status="200"} 25890';

        $lines[] = '# HELP http_request_duration_seconds Request duration histogram (seconds).';
        $lines[] = '# TYPE http_request_duration_seconds histogram';
        foreach ([
            '0.05' => 12000, '0.1' => 18500, '0.25' => 22000,
            '0.5'  => 24100, '1.0' => 24800, '2.5'   => 25000,
            '5.0'  => 25050, '+Inf' => 25100,
        ] as $le => $val) {
            $lines[] = 'http_request_duration_seconds_bucket{service="central-core",le="' . $le . '"} ' . $val;
        }
        $lines[] = 'http_request_duration_seconds_sum{service="central-core"} 3812.4';
        $lines[] = 'http_request_duration_seconds_count{service="central-core"} 25100';

        $lines[] = '# HELP event_published_total Total events published to the RabbitMQ bus.';
        $lines[] = '# TYPE event_published_total counter';
        $lines[] = 'event_published_total{exchange="domain-events",routing_key="order.created"} 9412';
        $lines[] = 'event_published_total{exchange="domain-events",routing_key="payment.captured"} 4108';
        $lines[] = 'event_published_total{exchange="domain-events",routing_key="user.registered"} 612';

        $lines[] = '# HELP db_connection_pool Current Postgres connection pool gauge.';
        $lines[] = '# TYPE db_connection_pool gauge';
        $lines[] = 'db_connection_pool{state="active"} 6';
        $lines[] = 'db_connection_pool{state="idle"}   14';
        $lines[] = 'db_connection_pool{state="max"}    20';

        $lines[] = '# HELP cache_hits_total Total Redis cache lookups by outcome.';
        $lines[] = '# TYPE cache_hits_total counter';
        $lines[] = 'cache_hits_total{outcome="hit"}  87412';
        $lines[] = 'cache_hits_total{outcome="miss"} 3120';

        $body = implode("\n", $lines) . "\n";

        return response($body, 200, [
            'Content-Type' => 'text/plain; version=0.0.4; charset=utf-8',
        ]);
    }

    public function alerts(Request $request)
    {
        return response()->json([
            'active'      => 0,
            'firing'      => [],
            'last_fired'  => [
                [
                    'name'           => 'HttpFiveXxSpike',
                    'severity'       => 'critical',
                    'fired_at'       => '2026-05-17T14:08:31Z',
                    'resolved_at'    => '2026-05-17T14:14:02Z',
                    'correlation_id' => 'corr-9f1a2c3b-001',
                    'summary'        => '5xx error rate above 1%',
                ],
                [
                    'name'           => 'LatencyP95Spike',
                    'severity'       => 'warning',
                    'fired_at'       => '2026-05-16T09:42:11Z',
                    'resolved_at'    => '2026-05-16T09:55:40Z',
                    'correlation_id' => 'corr-8b2d4f1e-014',
                    'summary'        => 'p95 latency above 500ms',
                ],
                [
                    'name'           => 'PaymentErrorsHigh',
                    'severity'       => 'critical',
                    'fired_at'       => '2026-05-15T22:01:09Z',
                    'resolved_at'    => '2026-05-15T22:03:55Z',
                    'correlation_id' => 'corr-1c5e8a92-077',
                    'summary'        => 'Payment error rate above 5/min',
                ],
            ],
            'rules_loaded' => [
                'HttpFiveXxSpike',
                'LatencyP95Spike',
                'RabbitQueueSaturation',
                'PaymentErrorsHigh',
                'LoginErrorsHigh',
            ],
            'note' => 'Stub data — real Alertmanager integration via /api/v2/alerts when deployed.',
        ]);
    }

    public function page(Request $request)
    {
        return view('observability');
    }
}

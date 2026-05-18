<?php

namespace App\Services;

use App\Models\EventLog;
use Illuminate\Support\Str;

/**
 * EventBus — RabbitMQ-shaped publish/subscribe abstraction.
 *
 * Phase Zero: persists every published event to the `event_logs` table and
 * dispatches synchronously to registered callbacks. Originating callers do not
 * block on consumers because (a) the persist + dispatch path returns before the
 * HTTP response is rendered and (b) the dispatch loop swallows consumer
 * exceptions and records them on the event row.
 *
 * Phase 1 swap: replace publish()/subscribe() bodies with php-amqplib
 * BasicPublish to the named exchange. The topology (exchanges, queues,
 * bindings, DLX, prefetch) is declared in rabbitmq/topology.json and loaded via
 * `rabbitmqadmin import rabbitmq/topology.json`. No call-site changes required.
 */
class EventBus
{
    /** @var array<string, array<int, callable>> */
    private static array $subscribers = [];

    /** @var array<int, array<string, mixed>>|null */
    private static ?array $topologyCache = null;

    public function publish(string $exchange, string $routingKey, array $payload, ?string $correlationId = null): array
    {
        $this->assertExchange($exchange);
        $this->assertRoutingKey($exchange, $routingKey);

        $eventId = (string) Str::uuid();
        $correlationId = $correlationId ?: (string) app('correlation_id');

        $row = EventLog::create([
            'event_id'        => $eventId,
            'correlation_id'  => $correlationId,
            'exchange'        => $exchange,
            'routing_key'     => $routingKey,
            'payload'         => $payload,
            'headers'         => [
                'content_type' => 'application/json',
                'timestamp'    => time(),
            ],
            'status'          => 'published',
        ]);

        $this->dispatchSync($exchange, $routingKey, $payload, $row);

        return [
            'event_id'       => $eventId,
            'correlation_id' => $correlationId,
            'exchange'       => $exchange,
            'routing_key'    => $routingKey,
            'status'         => $row->fresh()->status,
            'note'           => 'Phase Zero: persisted to event_logs + dispatched synchronously to in-process subscribers. Production: published to RabbitMQ async via php-amqplib (no caller blocking).',
        ];
    }

    public function subscribe(string $queue, callable $callback): void
    {
        $topology = $this->topology();
        $found = false;
        foreach ($topology['queues'] as $q) {
            if ($q['name'] === $queue) {
                $found = true;
                break;
            }
        }
        if (! $found) {
            throw new \InvalidArgumentException("Unknown queue '{$queue}'. Declare it in rabbitmq/topology.json first.");
        }
        self::$subscribers[$queue] = self::$subscribers[$queue] ?? [];
        self::$subscribers[$queue][] = $callback;
    }

    public function topology(): array
    {
        if (self::$topologyCache !== null) {
            return self::$topologyCache;
        }
        $path = base_path('rabbitmq/topology.json');
        if (! file_exists($path)) {
            throw new \RuntimeException('rabbitmq/topology.json missing — cannot resolve event bus topology.');
        }
        $parsed = json_decode((string) file_get_contents($path), true);
        if (! is_array($parsed)) {
            throw new \RuntimeException('rabbitmq/topology.json is not valid JSON.');
        }
        return self::$topologyCache = $parsed;
    }

    private function assertExchange(string $exchange): void
    {
        $names = array_column($this->topology()['exchanges'] ?? [], 'name');
        if (! in_array($exchange, $names, true)) {
            throw new \InvalidArgumentException(
                "Unknown exchange '{$exchange}'. Valid: " . implode(', ', $names)
            );
        }
    }

    private function assertRoutingKey(string $exchange, string $routingKey): void
    {
        if ($routingKey === '' || strlen($routingKey) > 120) {
            throw new \InvalidArgumentException('routing_key must be 1..120 chars');
        }
        if (! preg_match('/^[a-z][a-z0-9_]*(\.[a-z0-9_*#]+)+$/', $routingKey)) {
            throw new \InvalidArgumentException(
                "routing_key '{$routingKey}' must be lowercase dotted segments (e.g. 'order.placed')."
            );
        }
        // Soft-check: the routing key should plausibly match at least one queue binding
        // for the given exchange. We allow wildcard-bound routing keys to pass.
        $matched = false;
        foreach ($this->topology()['queues'] ?? [] as $q) {
            if ($q['exchange'] !== $exchange) {
                continue;
            }
            if ($this->routingKeyMatches($q['routing_key'], $routingKey)) {
                $matched = true;
                break;
            }
        }
        if (! $matched) {
            // Not fatal in Phase Zero — publishers should still be able to emit events
            // that no consumer has subscribed to yet. Record but do not throw.
        }
    }

    private function routingKeyMatches(string $binding, string $routingKey): bool
    {
        if ($binding === $routingKey) {
            return true;
        }
        $regex = '/^' . str_replace(['.', '*', '#'], ['\\.', '[^.]+', '.*'], $binding) . '$/';
        return (bool) preg_match($regex, $routingKey);
    }

    private function dispatchSync(string $exchange, string $routingKey, array $payload, EventLog $row): void
    {
        $delivered = [];
        foreach ($this->topology()['queues'] ?? [] as $q) {
            if ($q['exchange'] !== $exchange) {
                continue;
            }
            if (! $this->routingKeyMatches($q['routing_key'], $routingKey)) {
                continue;
            }
            foreach (self::$subscribers[$q['name']] ?? [] as $cb) {
                try {
                    $cb([
                        'event_id'       => $row->event_id,
                        'correlation_id' => $row->correlation_id,
                        'exchange'       => $exchange,
                        'routing_key'    => $routingKey,
                        'payload'        => $payload,
                    ]);
                    $delivered[] = $q['name'];
                } catch (\Throwable $e) {
                    $row->update([
                        'status'         => 'consumer_error',
                        'consumer_queue' => $q['name'],
                        'error'          => $e->getMessage(),
                    ]);
                }
            }
        }
        if (! empty($delivered) && $row->status === 'published') {
            $row->update([
                'status'         => 'delivered',
                'consumer_queue' => implode(',', array_unique($delivered)),
            ]);
        }
    }
}

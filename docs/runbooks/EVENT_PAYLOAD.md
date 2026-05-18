# Event Payload Runbook

Audience: developers publishing or consuming RabbitMQ events; operators triaging stuck queues.
Goal: A single canonical envelope format for every event flowing through the 6amMart event bus, with worked examples for each event type.

## 1. Envelope

Every message published to any exchange MUST conform to this envelope:

```
{
    "event_id":      "01HXYZ...",
    "event_type":    "order.created",
    "event_version": 1,
    "occurred_at":   "2026-05-18T10:14:22.481Z",
    "producer":      "module-orders",
    "correlation_id":"f47ac10b-58cc-4372-a567-0e02b2c3d479",
    "trace_id":      "4bf92f3577b34da6a3ce929d0e0e4736",
    "tenant_id":     "vendor-9182",
    "actor": {
        "type": "user",
        "id":   "kc-user-uuid",
        "realm":"customer"
    },
    "payload": {
        "...": "..."
    }
}
```

Rules:

- event_id MUST be a ULID; consumers MUST treat duplicates with the same event_id as idempotent no-ops.
- event_type MUST be aggregate.past-tense-verb (e.g. payment.captured, not capture.payment).
- event_version MUST increment when payload shape changes incompatibly.
- occurred_at is the business event time, not the publish time.
- correlation_id MUST be forwarded from the inbound HTTP request that triggered this event (Kong sets X-Correlation-ID).
- trace_id MUST be the W3C trace context if present.

## 2. Topology summary

See rabbitmq/topology.yaml for the authoritative definition. High level:

- Exchange events.topic (topic) -- the primary event bus. Routing key = event_type.
- Exchange events.dlx (fanout) -- dead-letter for failed messages.
- One queue per consumer per event pattern. Naming: module.event_pattern (e.g. module-notifications.order.*).

## 3. Worked examples

### 3.1 order.created

```
{
    "event_id": "01HXYZABCDEF",
    "event_type": "order.created",
    "event_version": 1,
    "occurred_at": "2026-05-18T10:14:22.481Z",
    "producer": "module-orders",
    "correlation_id": "f47ac10b-58cc-4372-a567-0e02b2c3d479",
    "trace_id": "4bf92f3577b34da6a3ce929d0e0e4736",
    "tenant_id": "vendor-9182",
    "actor": { "type": "user", "id": "kc-user-uuid", "realm": "customer" },
    "payload": {
        "order_id": "ord_01HXYZ",
        "customer_id": "cust_01HABC",
        "items": [
            { "product_id": "prod_01HDEF", "quantity": 2, "unit_price_cents": 1499 }
        ],
        "total_cents": 2998,
        "currency": "USD",
        "delivery_address_id": "addr_01HGHI"
    }
}
```

### 3.2 payment.captured

```
{
    "event_id": "01HXYZGHIJKL",
    "event_type": "payment.captured",
    "event_version": 1,
    "occurred_at": "2026-05-18T10:14:25.012Z",
    "producer": "module-payments",
    "correlation_id": "f47ac10b-58cc-4372-a567-0e02b2c3d479",
    "trace_id": "4bf92f3577b34da6a3ce929d0e0e4736",
    "payload": {
        "payment_id": "pay_01HXYZ",
        "order_id": "ord_01HXYZ",
        "amount_cents": 2998,
        "currency": "USD",
        "provider": "stripe",
        "provider_charge_id": "ch_3O..."
    }
}
```

### 3.3 delivery.assigned

```
{
    "event_id": "01HXYZMNOPQR",
    "event_type": "delivery.assigned",
    "event_version": 1,
    "occurred_at": "2026-05-18T10:14:40.221Z",
    "producer": "module-delivery",
    "correlation_id": "f47ac10b-58cc-4372-a567-0e02b2c3d479",
    "payload": {
        "delivery_id": "del_01HXYZ",
        "order_id": "ord_01HXYZ",
        "courier_id": "cou_01HJKL",
        "eta_iso": "2026-05-18T10:54:00Z"
    }
}
```

### 3.4 module.heartbeat.missed

Emitted by central-core itself when a module misses its heartbeat grace:

```
{
    "event_id": "01HXYZSTUVWX",
    "event_type": "module.heartbeat.missed",
    "event_version": 1,
    "occurred_at": "2026-05-18T10:15:30.000Z",
    "producer": "central-core",
    "payload": {
        "module_slug": "module-notifications",
        "last_heartbeat_at": "2026-05-18T10:14:25.000Z",
        "grace_seconds": 60
    }
}
```

## 4. Failure handling

A consumer that throws on a message MUST nack with requeue=false. RabbitMQ routes the message to events.dlx. The dead-letter consumer in central-core writes a row to audit_logs with event_type=event.dead_lettered for operator visibility. See INCIDENT_RESPONSE.md section Stuck queue for triage.

## 5. Versioning policy

- Additive field changes -> no version bump (consumers must ignore unknown fields).
- Removing or renaming fields -> bump event_version. Producers publish both old and new versions for one release cycle, then drop the old.
- Routing-key changes -> always a new event_type.

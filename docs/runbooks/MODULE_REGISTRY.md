# Module Registry Runbook

Audience: developers adding a new microservice; operators investigating registry inconsistencies.
Goal: A documented protocol for registering, deregistering, and heart-beating modules so the central registry always reflects the live topology.

## 1. Concepts

A module is a deployable microservice (e.g. module-products, module-orders). The central-core Laravel app maintains the registry in the modules table and exposes it at:

- GET /api/v1/modules -- list all modules
- POST /api/v1/modules -- register a new module
- DELETE /api/v1/modules/{slug} -- deregister
- POST /api/v1/modules/{slug}/heartbeat -- liveness ping
- GET /registry -- HTML dashboard

A module is healthy if its last heartbeat is within module.heartbeat_grace_seconds (default 60s). Past grace -> degraded. No heartbeat for 5 minutes -> down.

## 2. Register a new module

The first deploy of a service triggers a one-shot registration. The recommended pattern is a startup task in the service itself:

```
curl -fsS -X POST https://central-core/api/v1/modules \
    -H "Authorization: Bearer $SERVICE_TOKEN" \
    -H "Content-Type: application/json" \
    -d '{
        "slug": "module-products",
        "name": "Products Module",
        "version": "1.4.7",
        "base_url": "https://module-products-xyz.a.run.app",
        "health_path": "/health",
        "owns_tables": ["products", "product_variants", "categories"],
        "heartbeat_grace_seconds": 60
    }'
```

The response includes the module UUID. Save it; subsequent heartbeats reference it.

Registration is idempotent on slug -- re-posting the same slug refreshes version, base_url, and the other mutable fields.

## 3. Heartbeat contract

Each module must POST a heartbeat every 30 seconds:

```
curl -fsS -X POST https://central-core/api/v1/modules/module-products/heartbeat \
    -H "Authorization: Bearer $SERVICE_TOKEN" \
    -H "Content-Type: application/json" \
    -d '{
        "status": "ok",
        "uptime_seconds": 3742,
        "queue_lag_seconds": 0.4,
        "version": "1.4.7"
    }'
```

status is one of ok, degraded, down. The registry refreshes last_heartbeat_at and the cached status; the aggregate /api/v1/health/aggregate endpoint reads from this cache.

Heartbeat payload fields are advisory except status. Missing fields are accepted; unknown fields are stored verbatim in the meta JSON column.

## 4. Deregister

When a service is decommissioned permanently:

```
curl -fsS -X DELETE https://central-core/api/v1/modules/module-legacy-foo \
    -H "Authorization: Bearer $ADMIN_TOKEN"
```

Returns 204. The row is soft-deleted -- the registry keeps history for audit. To restore, POST the same slug back.

For temporary outages (e.g. planned maintenance), do NOT deregister. Send a heartbeat with status: degraded and a meta.reason field; the dashboard surfaces the reason verbatim.

## 5. Operator playbook

| Symptom                                  | Likely cause                                  | Action                                                                  |
| ---------------------------------------- | --------------------------------------------- | ----------------------------------------------------------------------- |
| Module shows down at /registry           | Missed more than 5 min of heartbeats           | Check the service logs in Cloud Logging; if running, restart the heartbeat task. |
| Module shows degraded                    | Heartbeat status=degraded with meta.reason     | Read meta.reason; coordinate with the owning team.                       |
| Two modules with the same owns_tables    | Registration drift after a refactor            | Whichever module is current keeps the table; the other must drop ownership in its next deploy. |
| 404 on heartbeat                         | Module was deregistered                        | Re-register before resuming heartbeats.                                  |

## 6. Schema reference

```
modules table fields:
    slug                       string, unique
    name                       string
    version                    semver
    base_url                   string
    health_path                string, default /health
    owns_tables                json array
    heartbeat_grace_seconds    int, default 60
    last_heartbeat_at          timestamp
    status                     enum ok | degraded | down
    meta                       json
```

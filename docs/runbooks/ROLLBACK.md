# Deployment Rollback Runbook (F31)

Audience: on-call operators and release engineers.
Goal: Revert any service to its previous stable revision without data loss when a deployment introduces a critical defect.

This runbook covers all three deployment surfaces in the 6amMart microservices platform:

1. Cloud Run services -- the Laravel Central Core and each module-* microservice.
2. Database migrations -- Laravel schema changes applied via the artisan migrate CLI.
3. Kong API Gateway -- declarative route configuration loaded into Kong.

The deployment history table (deployments) records every rollout. The dashboard at /rollback and the API at GET /api/v1/deployments expose this history; POST /api/v1/deployments/{id}/rollback flips the live pointer and writes a deployment.rolled_back audit log.

---

## 1. Cloud Run revision rollback

Each Cloud Run service keeps the last N revisions. Rolling back means shifting 100% of traffic back to the prior healthy revision.

```bash
# 1. Identify the previous good revision (status=live before current).
gcloud run revisions list --service=central-core --region=europe-west1 --format='value(metadata.name)'

# 2. Shift 100% of traffic back to it.
gcloud run services update-traffic central-core --region=europe-west1 --to-revisions=central-core-00042-abc=100

# 3. Verify.
curl -fsS https://central-core-<hash>.a.run.app/health
```

Repeat for any module that shipped in the bad release (module-ai, module-rental, module-tax, etc.).

Rollback time budget: under 60 seconds per service.

---

## 2. Database migration rollback

Laravel migrations are append-only and reversible via down(). Never drop tables manually -- always go through the artisan rollback CLI so audit and schema_migrations stay consistent.

```bash
# Rollback only the latest batch (safest default).
docker compose exec central-core ./artisan-wrapper migrate:rollback --step=1

# Or rollback the last N migrations in a batch.
docker compose exec central-core ./artisan-wrapper migrate:rollback --step=3

# Verify schema state.
docker compose exec central-core ./artisan-wrapper migrate:status
```

Data-loss avoidance:

- Migrations that add columns: rollback is non-destructive.
- Migrations that drop columns: the down() method must re-create them. Inspect the migration file before running rollback. If the original column held data that the rollback would discard, take a pg_dump snapshot first.
- Migrations that change types: rollback uses change() which preserves data when types are compatible.
- For destructive forward migrations (column drop, table drop), the supersession pattern is preferred: write a new migration that re-adds and back-fills, rather than rolling back. The decision is documented per-migration.

Backup before any non-trivial rollback:

```bash
docker compose exec postgres pg_dump -U central centralcore > backup-pre-rollback-$(date +%Y%m%d-%H%M%S).sql
```

---

## 3. Kong API Gateway rollback

Kong is loaded declaratively from kong/kong.declarative.yml. Every change to that file is committed and tagged. To roll back:

```bash
# 1. Check out the previous tagged config.
git checkout kong-v1.4.2 -- kong/kong.declarative.yml

# 2. Re-load Kong with the previous config.
docker compose exec kong kong config db_import /kong/kong.declarative.yml

# 3. Reload Kong workers.
docker compose exec kong kong reload

# 4. Verify routes resolve correctly.
curl -fsS http://localhost:8001/routes | jq '.data[].paths'
```

If Kong is run in DB-less mode (Phase 0), the same file is mounted into the container; restart Kong after restoring the file:

```bash
git checkout kong-v1.4.2 -- kong/kong.declarative.yml
docker compose restart kong
```

---

## 4. Documented rollback procedure for the operator

This is the canonical playbook when a deployment introduces a critical defect.

1. Detect. Alert fires (health probe, error rate, customer report). Confirm the bad revision in /audit?category=system and /rollback.
2. Decide. If the regression is in application code, perform a Cloud Run revision rollback (section 1). If it is in schema, perform a migration rollback (section 2). If it is in routing, perform a Kong rollback (section 3). A deployment that combines all three is rolled back in reverse order: Kong, then Cloud Run, then migration.
3. Execute via API. Operator hits POST /api/v1/deployments/{id}/rollback with the target deployment id (the previous live revision). This:
   - flips the target row to status=live,
   - flips the current row to status=rolled-back,
   - writes an audit log entry: event_category=system, event_type=deployment.rolled_back.
4. Verify. Check /health, /ready, and one critical user journey. Confirm /api/v1/deployments shows the expected live row and rolled-back row.
5. Post-mortem. Open an incident ticket linking the rolled-back deployment id and the audit log correlation id.

---

## 5. Rollback verification checklist

- [ ] /health returns 200 on every affected service.
- [ ] /api/v1/modules lists all modules as healthy.
- [ ] /api/v1/deployments shows the expected live row.
- [ ] /api/v1/audit?category=system shows the deployment.rolled_back entry with the correlation id.
- [ ] One synthetic transaction succeeds (place a demo order, mint a demo JWT).
- [ ] Database row counts match the pre-deployment baseline (no orphaned writes).

If any item fails, escalate -- do not attempt a second rollback without engineering review.

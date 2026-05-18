# Runbook: MySQL -> PostgreSQL Migration (Verification + Rollback)

> Audience: Operator on-call rotation.
> Scope: Contractor-owned VERIFICATION steps + emergency rollback to MySQL.
> Migration execution itself is owned by the data-platform team (FAQ #8).

## 1. Pre-flight (Phase A)

1. Confirm `migration_audit` table exists:
   ```bash
   curl -sf http://central-core:8080/api/v1/migration/data/status | jq '.total_tables'
   # expected: 27
   ```
2. Confirm both DSNs resolve from the Core host:
   - `mysql -h $MYSQL_HOST -u $MYSQL_USER -p$MYSQL_PASS -e "SELECT 1"`
   - `psql "$PG_DSN" -c "SELECT 1"`

## 2. Dry-run verification

```bash
python3 tools/migration/verify_row_counts.py --dry-run --out /tmp/dry.json
jq '.total_tables, .drifted' /tmp/dry.json   # 27, 0
```

## 3. Live verification (Phase B)

```bash
curl -X POST http://central-core:8080/api/v1/migration/data/verify | jq '.drifted'
# 0 = pass, any other value = drift -> escalate
```

Open the dashboard:
```
http://central-core:8080/migration/data
```
Every row green = ready for cut-over.

## 4. Cut-over checklist (Phase C)

- [ ] Source team confirms MySQL frozen (`SHOW VARIABLES LIKE 'read_only'` = ON).
- [ ] Last `POST /api/v1/migration/data/verify` returns `drifted = 0`.
- [ ] `migration_audit.last_verified_at` is within 5 min of NOW.
- [ ] Kong route weights updated: `pg_core = 100`, `mysql_core = 0`.

## 5. Rollback to MySQL (emergency)

Triggered if Phase D traffic flip reveals data-loss in PG.

1. Flip Kong route weights back: `mysql_core = 100`, `pg_core = 0`.
2. Re-enable MySQL writes: `SET GLOBAL read_only = OFF;`.
3. Stop the verification cron to prevent it overwriting `migration_audit`:
   ```bash
   docker compose exec cron crontab -r
   ```
4. Notify data-platform team with the diff:
   ```bash
   curl -X POST http://central-core:8080/api/v1/migration/data/verify > /tmp/diff.json
   ```
5. Postmortem template: `docs/runbooks/INCIDENT_RESPONSE.md`.

## 6. Decommission (Phase E)

After 7 days of green verification:
```bash
docker compose -f docker-compose.production.yml stop mysql
docker compose -f docker-compose.production.yml rm -f mysql
```

Archive the final snapshot to cold storage; retain for 90 days.

## 7. Troubleshooting

| Symptom | Likely cause | Action |
|---------|--------------|--------|
| `drifted > 0` on a single table | Late-arriving writes in MySQL | Re-run verify after 5 min |
| `status_code = 500` from verify endpoint | `migration_audit` table missing | Run `php artisan migrate --force` inside the Core container |
| All tables show `mysql_rows = -1` | MYSQL_DSN unreachable | Check VPC / security group |
| Dashboard shows stale `last_verified_at` | Cron not running | `docker compose logs cron` |

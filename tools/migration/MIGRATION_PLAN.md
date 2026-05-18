# MySQL -> PostgreSQL Data Migration Plan

> Source: FAQ #8 - the MySQL->PG migration is owned by a separate team.
> This document captures the **contractor's verification & reconciliation plan**
> around their execution: snapshot -> cut-over -> dual-write window -> traffic
> flip -> MySQL decommission.

## Phases

### Phase A - Snapshot (T-7d to T-1d)
- Source team produces full logical dump of MySQL (mysqldump or AWS DMS task).
- Snapshot loaded into PostgreSQL `sixammart` schema.
- Contractor runs `tools/migration/verify_row_counts.py --dry-run` to confirm
  expected 27-table inventory, then a live pass once credentials land.
- Contractor runs `tools/migration/compare_schemas.sql` against both engines
  and diffs columns, indexes, foreign keys.

### Phase B - Dual-Write Window (T-1d to T+0d)
- Central Core temporarily writes to BOTH MySQL and PG (feature flag
  `DUAL_WRITE_ENABLED=true`) so reconciliation captures in-flight rows.
- `POST /api/v1/migration/data/verify` runs every 15 min in cron and persists
  results in `migration_audit`.
- Acceptance: 3 consecutive verification passes report `drifted = 0` across
  all 27 tables.

### Phase C - Cut-over (T+0d)
- Source team freezes MySQL writes (read-only mode).
- Contractor triggers a final `POST /api/v1/migration/data/verify`.
- All 27 tables must report `matched = true`. Drift -> ABORT, see ROLLBACK.

### Phase D - Traffic Flip (T+0d to T+1d)
- Kong gateway routes traffic to PG-backed Core. MySQL remains warm but
  read-only as a fallback for 24 h.
- `GET /api/v1/migration/data/status` dashboard at `/migration/data` is the
  operator's single pane of glass.

### Phase E - MySQL Decommission (T+7d)
- 7-day soak: verification cron stays green.
- Source team revokes MySQL credentials.
- `compose down mysql` and archive snapshot to cold storage.

## Verification Cadence
| Phase | Frequency | Tooling |
|-------|-----------|---------|
| A     | once      | `verify_row_counts.py --dry-run`, then live |
| B     | every 15m | `POST /api/v1/migration/data/verify` (cron) |
| C     | final     | manual operator trigger |
| D     | hourly    | dashboard auto-refresh |
| E     | daily     | dashboard auto-refresh |

## Acceptance Criteria
1. All 27 tables in `migration_audit` show `matched = true`.
2. Last verification timestamp is within 1 h of cut-over.
3. No component in Central Core reads from or writes to MySQL after Phase D.
4. Rollback path documented & rehearsed (see `docs/runbooks/MYSQL_TO_PG.md`).

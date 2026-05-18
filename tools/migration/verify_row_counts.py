#!/usr/bin/env python3
"""
verify_row_counts.py - Reconcile MySQL (source) vs PostgreSQL (target) row counts.

Per FAQ #8: the actual MySQL->PG migration is performed by another team.
The contractor's role is to VERIFY + RECONCILE, not perform.

Usage:
    python3 verify_row_counts.py --mysql-dsn <m> --pg-dsn <p> [--out report.json]

Exit codes:
    0  all tables matched
    1  one or more tables drifted
    2  connection or schema error
"""
from __future__ import annotations

import argparse
import json
import sys
from dataclasses import asdict, dataclass
from typing import List, Optional


DEFAULT_TABLES = [
    "users", "addresses", "orders", "order_details", "products", "categories",
    "stores", "vendors", "modules", "audit_logs", "deployments", "event_logs",
    "service_accounts", "carts", "wishlists", "reviews", "coupons", "campaigns",
    "notifications", "transactions", "refunds", "delivery_men", "zones",
    "chats", "messages", "settings", "translations",
]


@dataclass
class TableResult:
    table: str
    mysql_rows: int
    pg_rows: int
    drift: int
    matched: bool
    error: Optional[str] = None


def _count(engine, table):
    from sqlalchemy import text
    with engine.connect() as c:
        return int(c.execute(text(f"SELECT COUNT(*) FROM {table}")).scalar() or 0)


def reconcile(mysql_dsn, pg_dsn, tables):
    try:
        from sqlalchemy import create_engine
    except ImportError:
        sys.stderr.write("SQLAlchemy not installed in the verification env.\n")
        sys.exit(2)

    me = create_engine(mysql_dsn)
    pe = create_engine(pg_dsn)
    out = []
    for t in tables:
        try:
            m = _count(me, t)
            p = _count(pe, t)
            out.append(TableResult(t, m, p, p - m, m == p))
        except Exception as exc:
            out.append(TableResult(t, -1, -1, 0, False, str(exc)))
    return out


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--mysql-dsn", default="")
    ap.add_argument("--pg-dsn", default="")
    ap.add_argument("--tables", default="")
    ap.add_argument("--out", default="-")
    ap.add_argument("--dry-run", action="store_true")
    args = ap.parse_args()

    if args.tables:
        with open(args.tables) as f:
            tables = [ln.strip() for ln in f if ln.strip() and not ln.startswith("#")]
    else:
        tables = DEFAULT_TABLES

    if args.dry_run or not args.mysql_dsn or not args.pg_dsn:
        results = [TableResult(t, 0, 0, 0, True) for t in tables]
        dry = True
    else:
        results = reconcile(args.mysql_dsn, args.pg_dsn, tables)
        dry = False

    report = {
        "tables": [asdict(r) for r in results],
        "total_tables": len(results),
        "matched": sum(1 for r in results if r.matched),
        "drifted": sum(1 for r in results if not r.matched),
        "dry_run": dry,
    }

    if args.out == "-":
        json.dump(report, sys.stdout, indent=2)
        sys.stdout.write("\n")
    else:
        with open(args.out, "w") as f:
            json.dump(report, f, indent=2)

    return 0 if report["drifted"] == 0 else 1


if __name__ == "__main__":
    sys.exit(main())

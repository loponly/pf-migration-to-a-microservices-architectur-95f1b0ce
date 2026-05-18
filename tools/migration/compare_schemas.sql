-- compare_schemas.sql
-- Schema diff queries: columns, indexes, foreign keys.
-- Run each block against MySQL information_schema then PostgreSQL.
-- Row-count reconciliation lives in tools/migration/verify_row_counts.py.

-- ==========================================================================
-- 1. COLUMNS
-- ==========================================================================

-- MySQL (commented; runs against information_schema):
-- SELECT table_name, column_name, ordinal_position, is_nullable,
--        data_type, column_type, column_default
--   FROM information_schema.columns
--  WHERE table_schema = DATABASE()
--  ORDER BY table_name, ordinal_position;

-- PostgreSQL:
SELECT table_name, column_name, ordinal_position, is_nullable,
       data_type, udt_name, column_default
  FROM information_schema.columns
 WHERE table_schema = 'public'
 ORDER BY table_name, ordinal_position;

-- ==========================================================================
-- 2. INDEXES
-- ==========================================================================

-- MySQL:
-- SELECT table_name, index_name, non_unique,
--        GROUP_CONCAT(column_name ORDER BY seq_in_index) AS cols
--   FROM information_schema.statistics
--  WHERE table_schema = DATABASE()
--  GROUP BY table_name, index_name, non_unique
--  ORDER BY table_name, index_name;

-- PostgreSQL:
SELECT t.relname AS table_name,
       i.relname AS index_name,
       NOT ix.indisunique AS non_unique,
       array_to_string(array_agg(a.attname ORDER BY array_position(ix.indkey, a.attnum)), ',') AS cols
  FROM pg_class t
  JOIN pg_index ix ON t.oid = ix.indrelid
  JOIN pg_class i  ON i.oid = ix.indexrelid
  JOIN pg_attribute a ON a.attrelid = t.oid AND a.attnum = ANY(ix.indkey)
  JOIN pg_namespace n ON n.oid = t.relnamespace
 WHERE n.nspname = 'public' AND t.relkind = 'r'
 GROUP BY t.relname, i.relname, ix.indisunique
 ORDER BY t.relname, i.relname;

-- ==========================================================================
-- 3. FOREIGN KEYS
-- ==========================================================================

-- PostgreSQL:
SELECT tc.table_name,
       tc.constraint_name,
       kcu.column_name,
       ccu.table_name  AS referenced_table_name,
       ccu.column_name AS referenced_column_name
  FROM information_schema.table_constraints tc
  JOIN information_schema.key_column_usage kcu
    ON tc.constraint_name = kcu.constraint_name
   AND tc.table_schema   = kcu.table_schema
  JOIN information_schema.constraint_column_usage ccu
    ON ccu.constraint_name = tc.constraint_name
   AND ccu.table_schema    = tc.table_schema
 WHERE tc.constraint_type = 'FOREIGN KEY'
   AND tc.table_schema    = 'public'
 ORDER BY tc.table_name, tc.constraint_name;

-- ==========================================================================
-- 4. ROW COUNTS (sanity check)
-- ==========================================================================

-- PostgreSQL:
SELECT relname AS table_name, n_live_tup AS estimated_rows
  FROM pg_stat_user_tables
 ORDER BY relname;

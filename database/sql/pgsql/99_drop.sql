-- Reversa de la capa PostgreSQL (down de la migración de extras).
DROP TRIGGER IF EXISTS teacher_profiles_audit ON teacher_profiles;
DROP TRIGGER IF EXISTS student_profiles_audit ON student_profiles;
DROP TRIGGER IF EXISTS student_careers_audit ON student_careers;
DROP TRIGGER IF EXISTS career_coordinators_audit ON career_coordinators;
DROP TRIGGER IF EXISTS department_heads_audit ON department_heads;
DROP MATERIALIZED VIEW IF EXISTS mv_offer_stats;
DROP VIEW IF EXISTS v_teacher_kpis;
DROP FUNCTION IF EXISTS fn_ensure_month_partition(text, date);
DROP POLICY IF EXISTS audit_logs_select ON audit_logs;
DROP POLICY IF EXISTS audit_logs_insert ON audit_logs;
ALTER TABLE audit_logs NO FORCE ROW LEVEL SECURITY;
ALTER TABLE audit_logs DISABLE ROW LEVEL SECURITY;
DROP FUNCTION IF EXISTS fn_block_closed_period() CASCADE;
DROP FUNCTION IF EXISTS fn_block_delete() CASCADE;
DROP FUNCTION IF EXISTS fn_block_mutation() CASCADE;
DROP FUNCTION IF EXISTS fn_audit_row() CASCADE;
DROP FUNCTION IF EXISTS fn_audit_department(jsonb);
ALTER TABLE section_schedules DROP CONSTRAINT IF EXISTS section_schedules_classroom_no_overlap;

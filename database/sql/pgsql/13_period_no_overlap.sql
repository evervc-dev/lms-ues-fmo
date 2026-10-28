-- H-03 (informe de QA del rol Administrador, caso P-04): dos períodos académicos no pueden cruzar sus fechas,
-- sea cual sea su estado. Se usa daterange(start_date, end_date), que es semiabierto «[inicio, fin)»: así el
-- período que empieza justo el día en que termina el anterior comparte el borde sin solaparse de verdad.
-- Necesita btree_gist (00_extensions.sql). Idempotente: DROP CONSTRAINT IF EXISTS antes de crearla.

ALTER TABLE academic_periods DROP CONSTRAINT IF EXISTS academic_periods_no_overlap;
ALTER TABLE academic_periods
    ADD CONSTRAINT academic_periods_no_overlap
    EXCLUDE USING gist (daterange(start_date, end_date) WITH &&);

-- Cosechas conjuntas: misma campaña y fecha de cierre en varios olivares a la vez.
ALTER TABLE cosechas
    ADD COLUMN grupo_comun_id CHAR(32) NULL AFTER explotacion_id,
    ADD COLUMN reparto VARCHAR(20) NULL AFTER notas;

CREATE INDEX idx_cosechas_grupo ON cosechas (grupo_comun_id);

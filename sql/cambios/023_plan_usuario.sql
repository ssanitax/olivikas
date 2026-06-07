-- Plan de contabilidad por usuario: pro (actual) o basico (año natural, todo conjunto, pagos a medias).
ALTER TABLE usuarios
    ADD COLUMN plan VARCHAR(10) NOT NULL DEFAULT 'pro' AFTER es_admin;

UPDATE usuarios SET plan = 'pro' WHERE plan IS NULL OR plan = '';

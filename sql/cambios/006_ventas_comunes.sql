-- 006 — Ventas conjuntas (kg de varios olivares, se venden juntos)
USE olivikas;

ALTER TABLE liquidaciones
  MODIFY explotacion_id CHAR(32) NULL;

ALTER TABLE liquidaciones
  MODIFY cosecha_id CHAR(32) NULL;

ALTER TABLE liquidaciones
  ADD COLUMN anio SMALLINT NULL AFTER cosecha_id;

CREATE TABLE IF NOT EXISTS liquidacion_olivares (
    liquidacion_id CHAR(32) NOT NULL,
    explotacion_id CHAR(32) NOT NULL,
    PRIMARY KEY (liquidacion_id, explotacion_id),
    KEY idx_lo_explotacion (explotacion_id),
    CONSTRAINT fk_lo_liquidacion FOREIGN KEY (liquidacion_id) REFERENCES liquidaciones (id) ON DELETE CASCADE,
    CONSTRAINT fk_lo_explotacion FOREIGN KEY (explotacion_id) REFERENCES explotaciones (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

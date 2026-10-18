-- 005 — Gastos comunes (factura junta) repartidos entre olivares
USE olivikas;

ALTER TABLE gastos
  MODIFY explotacion_id CHAR(32) NULL;

ALTER TABLE gastos
  ADD COLUMN reparto VARCHAR(20) NULL AFTER pagado_por_usuario_id;

CREATE TABLE IF NOT EXISTS gasto_olivares (
    gasto_id CHAR(32) NOT NULL,
    explotacion_id CHAR(32) NOT NULL,
    PRIMARY KEY (gasto_id, explotacion_id),
    KEY idx_go_explotacion (explotacion_id),
    CONSTRAINT fk_go_gasto FOREIGN KEY (gasto_id) REFERENCES gastos (id) ON DELETE CASCADE,
    CONSTRAINT fk_go_explotacion FOREIGN KEY (explotacion_id) REFERENCES explotaciones (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

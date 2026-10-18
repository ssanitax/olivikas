-- Subvenciones comunes repartidas entre olivares según número de olivas.
ALTER TABLE subvenciones
  MODIFY explotacion_id CHAR(32) NULL;

CREATE TABLE IF NOT EXISTS subvencion_olivares (
    subvencion_id CHAR(32) NOT NULL,
    explotacion_id CHAR(32) NOT NULL,
    PRIMARY KEY (subvencion_id, explotacion_id),
    KEY idx_so_explotacion (explotacion_id),
    CONSTRAINT fk_so_subvencion FOREIGN KEY (subvencion_id) REFERENCES subvenciones (id) ON DELETE CASCADE,
    CONSTRAINT fk_so_explotacion FOREIGN KEY (explotacion_id) REFERENCES explotaciones (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

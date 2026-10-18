-- Subvenciones / ayudas recibidas por olivar (ingreso).
CREATE TABLE subvenciones (
    id CHAR(32) NOT NULL PRIMARY KEY,
    explotacion_id CHAR(32) NOT NULL,
    descripcion VARCHAR(500) NOT NULL,
    importe DECIMAL(12,2) NOT NULL,
    fecha DATE NOT NULL,
    notas TEXT NULL,
    archivo_pdf VARCHAR(255) NULL,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_subvenciones_explotacion (explotacion_id),
    CONSTRAINT fk_subvenciones_explotacion FOREIGN KEY (explotacion_id) REFERENCES explotaciones (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 010 — Valor catastral por olivar y año (se actualiza cada ejercicio)
USE olivikas;

CREATE TABLE valores_catastrales (
    id CHAR(32) NOT NULL PRIMARY KEY,
    explotacion_id CHAR(32) NOT NULL,
    anio SMALLINT NOT NULL,
    valor DECIMAL(14,2) NOT NULL,
    notas TEXT NULL,
    UNIQUE KEY uk_vc_explotacion_anio (explotacion_id, anio),
    KEY idx_vc_explotacion (explotacion_id),
    CONSTRAINT fk_vc_explotacion FOREIGN KEY (explotacion_id) REFERENCES explotaciones (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

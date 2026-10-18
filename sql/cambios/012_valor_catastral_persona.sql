-- 012 — Valor catastral por dueño (el del olivar sigue siendo el 100 % de la finca)
USE olivikas;

CREATE TABLE valores_catastrales_persona (
    valor_catastral_id CHAR(32) NOT NULL,
    usuario_id CHAR(32) NOT NULL,
    valor DECIMAL(14,2) NOT NULL,
    PRIMARY KEY (valor_catastral_id, usuario_id),
    KEY idx_vcp_usuario (usuario_id),
    CONSTRAINT fk_vcp_vc FOREIGN KEY (valor_catastral_id) REFERENCES valores_catastrales (id) ON DELETE CASCADE,
    CONSTRAINT fk_vcp_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

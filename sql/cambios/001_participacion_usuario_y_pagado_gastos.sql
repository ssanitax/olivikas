-- 001 — Participación global en usuarios + quién pagó cada gasto
-- Saltar si ya tienes usuarios.participacion y gastos.pagado_por_usuario_id

USE olivikas;

ALTER TABLE usuarios
    ADD COLUMN participacion DECIMAL(5,2) NOT NULL DEFAULT 100.00 AFTER es_admin;

ALTER TABLE gastos
    ADD COLUMN pagado_por_usuario_id CHAR(32) NULL AFTER notas;

ALTER TABLE gastos
    ADD KEY idx_gastos_pagado_por (pagado_por_usuario_id);

ALTER TABLE gastos
    ADD CONSTRAINT fk_gastos_pagado_por
    FOREIGN KEY (pagado_por_usuario_id) REFERENCES usuarios (id) ON DELETE SET NULL;

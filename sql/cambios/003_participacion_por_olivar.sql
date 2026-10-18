-- 003 — El % es por olivar (usuario_explotacion), no por usuario global
-- Si falla "Duplicate column participacion" en usuario_explotacion, ya está aplicado.

USE olivikas;

ALTER TABLE usuario_explotacion
    ADD COLUMN participacion DECIMAL(5,2) NOT NULL DEFAULT 100.00 AFTER explotacion_id;

-- Si aplicaste el 001 y tenías usuarios.participacion, descomenta las dos líneas siguientes:
-- UPDATE usuario_explotacion ue INNER JOIN usuarios u ON u.id = ue.usuario_id SET ue.participacion = u.participacion WHERE u.participacion < 100;
-- ALTER TABLE usuarios DROP COLUMN participacion;

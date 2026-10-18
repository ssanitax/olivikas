-- 002 — Login con usuario + contraseña en texto plano (sin email ni hash)
-- Saltar si la tabla ya tiene columnas usuario y password
-- Tras esto, reescribe contraseñas o vuelve a crear usuarios

USE olivikas;

ALTER TABLE usuarios CHANGE COLUMN email usuario VARCHAR(255) NOT NULL;

ALTER TABLE usuarios DROP INDEX uk_usuarios_email;

ALTER TABLE usuarios ADD UNIQUE KEY uk_usuarios_usuario (usuario);

ALTER TABLE usuarios CHANGE COLUMN password_hash password VARCHAR(255) NOT NULL;

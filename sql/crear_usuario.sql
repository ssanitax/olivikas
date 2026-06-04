-- Usuario dedicado para la aplicación Olivikas
-- Ejecutar como root en phpMyAdmin o: mysql -u root -p < sql/crear_usuario.sql

CREATE DATABASE IF NOT EXISTS olivikas
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

-- Contraseña de la app (debe coincidir con config.php)
CREATE USER IF NOT EXISTS 'adminolivikas'@'localhost'
  IDENTIFIED BY 'Olivikas_Adm1n_2026';

GRANT ALL PRIVILEGES ON olivikas.* TO 'adminolivikas'@'localhost';

FLUSH PRIVILEGES;

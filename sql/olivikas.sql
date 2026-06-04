-- Base de datos Olivikas (MySQL / MariaDB)
-- Ejecutar en phpMyAdmin o: mysql -u root -p < sql/olivikas.sql

CREATE DATABASE IF NOT EXISTS olivikas
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE olivikas;

CREATE TABLE IF NOT EXISTS usuarios (
    id CHAR(32) NOT NULL PRIMARY KEY,
    email VARCHAR(255) NOT NULL,
    nombre VARCHAR(255) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    es_admin TINYINT(1) NOT NULL DEFAULT 0,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_usuarios_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS explotaciones (
    id CHAR(32) NOT NULL PRIMARY KEY,
    nombre VARCHAR(255) NOT NULL,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS usuario_explotacion (
    usuario_id CHAR(32) NOT NULL,
    explotacion_id CHAR(32) NOT NULL,
    participacion DECIMAL(5,2) NOT NULL DEFAULT 100.00,
    PRIMARY KEY (usuario_id, explotacion_id),
    CONSTRAINT fk_ue_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE,
    CONSTRAINT fk_ue_explotacion FOREIGN KEY (explotacion_id) REFERENCES explotaciones (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS gastos (
    id CHAR(32) NOT NULL PRIMARY KEY,
    explotacion_id CHAR(32) NOT NULL,
    descripcion VARCHAR(500) NOT NULL,
    importe DECIMAL(12,2) NOT NULL,
    fecha DATE NOT NULL,
    categoria VARCHAR(100) NULL,
    notas TEXT NULL,
    KEY idx_gastos_explotacion (explotacion_id),
    CONSTRAINT fk_gastos_explotacion FOREIGN KEY (explotacion_id) REFERENCES explotaciones (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cosechas (
    id CHAR(32) NOT NULL PRIMARY KEY,
    explotacion_id CHAR(32) NOT NULL,
    anio SMALLINT NOT NULL,
    kilos DECIMAL(12,2) NOT NULL,
    fecha_registro DATE NOT NULL,
    notas TEXT NULL,
    UNIQUE KEY uk_cosechas_explotacion_anio (explotacion_id, anio),
    KEY idx_cosechas_explotacion (explotacion_id),
    CONSTRAINT fk_cosechas_explotacion FOREIGN KEY (explotacion_id) REFERENCES explotaciones (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS liquidaciones (
    id CHAR(32) NOT NULL PRIMARY KEY,
    explotacion_id CHAR(32) NOT NULL,
    cosecha_id CHAR(32) NOT NULL,
    kilos DECIMAL(12,2) NOT NULL,
    precio_por_kilo DECIMAL(12,4) NOT NULL,
    fecha DATE NOT NULL,
    notas TEXT NULL,
    KEY idx_liquidaciones_explotacion (explotacion_id),
    KEY idx_liquidaciones_cosecha (cosecha_id),
    CONSTRAINT fk_liquidaciones_explotacion FOREIGN KEY (explotacion_id) REFERENCES explotaciones (id) ON DELETE CASCADE,
    CONSTRAINT fk_liquidaciones_cosecha FOREIGN KEY (cosecha_id) REFERENCES cosechas (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

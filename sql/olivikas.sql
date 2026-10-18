-- =============================================================================
-- Olivikas — ESQUEMA COMPLETO ACTUAL (borra y recrea la base)
-- =============================================================================
-- Ejecutar como root: mysql -u root -p < sql/olivikas.sql
--
-- Si la base YA EXISTE y solo quieres actualizar, NO uses este archivo:
-- aplica los scripts numerados en sql/cambios/ (ver sql/cambios/LEEME.md).
--
-- Incluye: tablas + usuario MySQL adminolivikas.
-- Instalador web: solo crea tu usuario; los olivares los das de alta después,
-- eligiendo socios y % en cada olivar.
-- =============================================================================

DROP DATABASE IF EXISTS olivikas;

CREATE DATABASE olivikas
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE olivikas;

-- -----------------------------------------------------------------------------
-- Tablas de la aplicación
-- -----------------------------------------------------------------------------

CREATE TABLE usuarios (
    id CHAR(32) NOT NULL PRIMARY KEY,
    usuario VARCHAR(255) NOT NULL,
    nombre VARCHAR(255) NOT NULL,
    password VARCHAR(255) NOT NULL,
    es_admin TINYINT(1) NOT NULL DEFAULT 0,
    plan VARCHAR(10) NOT NULL DEFAULT 'pro',
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_usuarios_usuario (usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE explotaciones (
    id CHAR(32) NOT NULL PRIMARY KEY,
    nombre VARCHAR(255) NOT NULL,
    mote VARCHAR(120) NULL,
    enlace_cartografia VARCHAR(1000) NULL,
    superficie_m2 DECIMAL(12,2) NULL,
    num_olivas INT UNSIGNED NULL,
    referencia_catastral VARCHAR(30) NULL,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE usuario_explotacion (
    usuario_id CHAR(32) NOT NULL,
    explotacion_id CHAR(32) NOT NULL,
    participacion DECIMAL(5,2) NOT NULL DEFAULT 100.00,
    PRIMARY KEY (usuario_id, explotacion_id),
    CONSTRAINT fk_ue_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE,
    CONSTRAINT fk_ue_explotacion FOREIGN KEY (explotacion_id) REFERENCES explotaciones (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE gastos (
    id CHAR(32) NOT NULL PRIMARY KEY,
    explotacion_id CHAR(32) NULL,
    descripcion VARCHAR(500) NOT NULL,
    importe DECIMAL(12,2) NOT NULL,
    fecha DATE NOT NULL,
    categoria VARCHAR(100) NULL,
    notas TEXT NULL,
    archivo_pdf VARCHAR(255) NULL,
    pagado_por_usuario_id CHAR(32) NULL,
    pago_cada_uno TINYINT(1) NOT NULL DEFAULT 0,
    reparto VARCHAR(20) NULL,
    KEY idx_gastos_explotacion (explotacion_id),
    KEY idx_gastos_pagado_por (pagado_por_usuario_id),
    CONSTRAINT fk_gastos_explotacion FOREIGN KEY (explotacion_id) REFERENCES explotaciones (id) ON DELETE CASCADE,
    CONSTRAINT fk_gastos_pagado_por FOREIGN KEY (pagado_por_usuario_id) REFERENCES usuarios (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE gasto_olivares (
    gasto_id CHAR(32) NOT NULL,
    explotacion_id CHAR(32) NOT NULL,
    PRIMARY KEY (gasto_id, explotacion_id),
    KEY idx_go_explotacion (explotacion_id),
    CONSTRAINT fk_go_gasto FOREIGN KEY (gasto_id) REFERENCES gastos (id) ON DELETE CASCADE,
    CONSTRAINT fk_go_explotacion FOREIGN KEY (explotacion_id) REFERENCES explotaciones (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cosechas (
    id CHAR(32) NOT NULL PRIMARY KEY,
    explotacion_id CHAR(32) NOT NULL,
    grupo_comun_id CHAR(32) NULL,
    anio SMALLINT NOT NULL,
    kilos DECIMAL(12,2) NULL,
    litros_aceite DECIMAL(12,2) NULL,
    fecha_registro DATE NOT NULL,
    notas TEXT NULL,
    reparto VARCHAR(20) NULL,
    UNIQUE KEY uk_cosechas_explotacion_anio (explotacion_id, anio),
    KEY idx_cosechas_explotacion (explotacion_id),
    KEY idx_cosechas_grupo (grupo_comun_id),
    CONSTRAINT fk_cosechas_explotacion FOREIGN KEY (explotacion_id) REFERENCES explotaciones (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

CREATE TABLE valores_catastrales_persona (
    valor_catastral_id CHAR(32) NOT NULL,
    usuario_id CHAR(32) NOT NULL,
    valor DECIMAL(14,2) NOT NULL,
    PRIMARY KEY (valor_catastral_id, usuario_id),
    KEY idx_vcp_usuario (usuario_id),
    CONSTRAINT fk_vcp_vc FOREIGN KEY (valor_catastral_id) REFERENCES valores_catastrales (id) ON DELETE CASCADE,
    CONSTRAINT fk_vcp_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE liquidaciones (
    id CHAR(32) NOT NULL PRIMARY KEY,
    explotacion_id CHAR(32) NULL,
    cosecha_id CHAR(32) NULL,
    anio SMALLINT NULL,
    kilos DECIMAL(12,2) NULL,
    precio_por_kilo DECIMAL(12,4) NULL,
    importe_total DECIMAL(12,2) NULL,
    fecha DATE NOT NULL,
    notas TEXT NULL,
    reparto VARCHAR(20) NULL,
    KEY idx_liquidaciones_explotacion (explotacion_id),
    KEY idx_liquidaciones_cosecha (cosecha_id),
    KEY idx_liquidaciones_anio (anio),
    CONSTRAINT fk_liquidaciones_explotacion FOREIGN KEY (explotacion_id) REFERENCES explotaciones (id) ON DELETE CASCADE,
    CONSTRAINT fk_liquidaciones_cosecha FOREIGN KEY (cosecha_id) REFERENCES cosechas (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE liquidacion_olivares (
    liquidacion_id CHAR(32) NOT NULL,
    explotacion_id CHAR(32) NOT NULL,
    PRIMARY KEY (liquidacion_id, explotacion_id),
    KEY idx_lo_explotacion (explotacion_id),
    CONSTRAINT fk_lo_liquidacion FOREIGN KEY (liquidacion_id) REFERENCES liquidaciones (id) ON DELETE CASCADE,
    CONSTRAINT fk_lo_explotacion FOREIGN KEY (explotacion_id) REFERENCES explotaciones (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE subvenciones (
    id CHAR(32) NOT NULL PRIMARY KEY,
    explotacion_id CHAR(32) NULL,
    descripcion VARCHAR(500) NOT NULL,
    importe DECIMAL(12,2) NOT NULL,
    fecha DATE NOT NULL,
    notas TEXT NULL,
    archivo_pdf VARCHAR(255) NULL,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_subvenciones_explotacion (explotacion_id),
    CONSTRAINT fk_subvenciones_explotacion FOREIGN KEY (explotacion_id) REFERENCES explotaciones (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE subvencion_olivares (
    subvencion_id CHAR(32) NOT NULL,
    explotacion_id CHAR(32) NOT NULL,
    PRIMARY KEY (subvencion_id, explotacion_id),
    KEY idx_so_explotacion (explotacion_id),
    CONSTRAINT fk_so_subvencion FOREIGN KEY (subvencion_id) REFERENCES subvenciones (id) ON DELETE CASCADE,
    CONSTRAINT fk_so_explotacion FOREIGN KEY (explotacion_id) REFERENCES explotaciones (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Usuario MySQL de la aplicación (debe coincidir con config.php)
-- -----------------------------------------------------------------------------

CREATE USER IF NOT EXISTS 'adminolivikas'@'localhost'
  IDENTIFIED BY 'Olivikas_Adm1n_2026';

GRANT ALL PRIVILEGES ON olivikas.* TO 'adminolivikas'@'localhost';

FLUSH PRIVILEGES;

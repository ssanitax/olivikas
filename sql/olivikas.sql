-- Olivikas — esquema SQLite (versión 2)
-- La aplicación lo carga sola cuando la base está vacía (PRAGMA user_version = 0).
-- Los cambios posteriores van en sql/migraciones/ (ver LEEME.md de esa carpeta).

CREATE TABLE IF NOT EXISTS usuarios (
    id TEXT NOT NULL PRIMARY KEY,
    usuario TEXT NOT NULL UNIQUE,
    nombre TEXT NOT NULL,
    password TEXT NOT NULL,
    es_admin INTEGER NOT NULL DEFAULT 0,
    creado_en TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS explotaciones (
    id TEXT NOT NULL PRIMARY KEY,
    nombre TEXT NOT NULL,
    mote TEXT NULL,
    enlace_cartografia TEXT NULL,
    superficie_m2 REAL NULL,
    num_olivas INTEGER NULL,
    referencia_catastral TEXT NULL,
    -- Referencia SIGPAC (visor gratuito del Ministerio): provincia, municipio, polígono, parcela y recinto
    sigpac_provincia INTEGER NULL,
    sigpac_municipio INTEGER NULL,
    sigpac_poligono INTEGER NULL,
    sigpac_parcela INTEGER NULL,
    sigpac_recinto INTEGER NULL,
    -- Cómo se reparte entre dueños: 'porcentaje' u 'olivas'
    modo_reparto TEXT NOT NULL DEFAULT 'porcentaje',
    creado_en TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS usuario_explotacion (
    usuario_id TEXT NOT NULL,
    explotacion_id TEXT NOT NULL,
    participacion REAL NOT NULL DEFAULT 100,
    -- Olivas de este dueño; solo se usa si el olivar se reparte por olivas
    olivas INTEGER NULL,
    PRIMARY KEY (usuario_id, explotacion_id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE,
    FOREIGN KEY (explotacion_id) REFERENCES explotaciones (id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS gastos (
    id TEXT NOT NULL PRIMARY KEY,
    explotacion_id TEXT NULL,
    descripcion TEXT NOT NULL,
    importe REAL NOT NULL,
    fecha TEXT NOT NULL,
    categoria TEXT NULL,
    notas TEXT NULL,
    archivo_pdf TEXT NULL,
    pagado_por_usuario_id TEXT NULL,
    pago_cada_uno INTEGER NOT NULL DEFAULT 0,
    reparto TEXT NULL,
    FOREIGN KEY (explotacion_id) REFERENCES explotaciones (id) ON DELETE CASCADE,
    FOREIGN KEY (pagado_por_usuario_id) REFERENCES usuarios (id) ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_gastos_explotacion ON gastos (explotacion_id);
CREATE INDEX IF NOT EXISTS idx_gastos_pagado_por ON gastos (pagado_por_usuario_id);

CREATE TABLE IF NOT EXISTS gasto_olivares (
    gasto_id TEXT NOT NULL,
    explotacion_id TEXT NOT NULL,
    PRIMARY KEY (gasto_id, explotacion_id),
    FOREIGN KEY (gasto_id) REFERENCES gastos (id) ON DELETE CASCADE,
    FOREIGN KEY (explotacion_id) REFERENCES explotaciones (id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_go_explotacion ON gasto_olivares (explotacion_id);

CREATE TABLE IF NOT EXISTS cosechas (
    id TEXT NOT NULL PRIMARY KEY,
    explotacion_id TEXT NOT NULL,
    grupo_comun_id TEXT NULL,
    anio INTEGER NOT NULL,
    kilos REAL NULL,
    litros_aceite REAL NULL,
    -- Rendimiento graso en % (opcional): kg de aceite por cada 100 kg de aceituna
    rendimiento REAL NULL,
    fecha_registro TEXT NOT NULL,
    notas TEXT NULL,
    reparto TEXT NULL,
    UNIQUE (explotacion_id, anio),
    FOREIGN KEY (explotacion_id) REFERENCES explotaciones (id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_cosechas_explotacion ON cosechas (explotacion_id);
CREATE INDEX IF NOT EXISTS idx_cosechas_grupo ON cosechas (grupo_comun_id);

CREATE TABLE IF NOT EXISTS valores_catastrales (
    id TEXT NOT NULL PRIMARY KEY,
    explotacion_id TEXT NOT NULL,
    anio INTEGER NOT NULL,
    valor REAL NOT NULL,
    notas TEXT NULL,
    UNIQUE (explotacion_id, anio),
    FOREIGN KEY (explotacion_id) REFERENCES explotaciones (id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_vc_explotacion ON valores_catastrales (explotacion_id);

CREATE TABLE IF NOT EXISTS valores_catastrales_persona (
    valor_catastral_id TEXT NOT NULL,
    usuario_id TEXT NOT NULL,
    valor REAL NOT NULL,
    PRIMARY KEY (valor_catastral_id, usuario_id),
    FOREIGN KEY (valor_catastral_id) REFERENCES valores_catastrales (id) ON DELETE CASCADE,
    FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_vcp_usuario ON valores_catastrales_persona (usuario_id);

CREATE TABLE IF NOT EXISTS liquidaciones (
    id TEXT NOT NULL PRIMARY KEY,
    explotacion_id TEXT NULL,
    cosecha_id TEXT NULL,
    anio INTEGER NULL,
    kilos REAL NULL,
    precio_por_kilo REAL NULL,
    importe_total REAL NULL,
    fecha TEXT NOT NULL,
    notas TEXT NULL,
    reparto TEXT NULL,
    FOREIGN KEY (explotacion_id) REFERENCES explotaciones (id) ON DELETE CASCADE,
    FOREIGN KEY (cosecha_id) REFERENCES cosechas (id) ON DELETE RESTRICT
);

CREATE INDEX IF NOT EXISTS idx_liquidaciones_explotacion ON liquidaciones (explotacion_id);
CREATE INDEX IF NOT EXISTS idx_liquidaciones_cosecha ON liquidaciones (cosecha_id);
CREATE INDEX IF NOT EXISTS idx_liquidaciones_anio ON liquidaciones (anio);

CREATE TABLE IF NOT EXISTS liquidacion_olivares (
    liquidacion_id TEXT NOT NULL,
    explotacion_id TEXT NOT NULL,
    PRIMARY KEY (liquidacion_id, explotacion_id),
    FOREIGN KEY (liquidacion_id) REFERENCES liquidaciones (id) ON DELETE CASCADE,
    FOREIGN KEY (explotacion_id) REFERENCES explotaciones (id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_lo_explotacion ON liquidacion_olivares (explotacion_id);

CREATE TABLE IF NOT EXISTS subvenciones (
    id TEXT NOT NULL PRIMARY KEY,
    explotacion_id TEXT NULL,
    descripcion TEXT NOT NULL,
    importe REAL NOT NULL,
    fecha TEXT NOT NULL,
    notas TEXT NULL,
    archivo_pdf TEXT NULL,
    creado_en TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (explotacion_id) REFERENCES explotaciones (id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_subvenciones_explotacion ON subvenciones (explotacion_id);

CREATE TABLE IF NOT EXISTS subvencion_olivares (
    subvencion_id TEXT NOT NULL,
    explotacion_id TEXT NOT NULL,
    PRIMARY KEY (subvencion_id, explotacion_id),
    FOREIGN KEY (subvencion_id) REFERENCES subvenciones (id) ON DELETE CASCADE,
    FOREIGN KEY (explotacion_id) REFERENCES explotaciones (id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_so_explotacion ON subvencion_olivares (explotacion_id);

CREATE TABLE IF NOT EXISTS parametros (
    clave TEXT NOT NULL PRIMARY KEY,
    valor TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS incidencias (
    id TEXT NOT NULL PRIMARY KEY,
    usuario_id TEXT NULL,
    titulo TEXT NOT NULL,
    detalle TEXT NULL,
    estado TEXT NOT NULL DEFAULT 'abierta',
    solucion TEXT NULL,
    creada_en TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    resuelta_en TEXT NULL,
    FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_incidencias_estado ON incidencias (estado);

CREATE TABLE IF NOT EXISTS operaciones (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    usuario_id TEXT NULL,
    accion TEXT NOT NULL,
    detalle TEXT NULL,
    creada_en TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS errores (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    mensaje TEXT NOT NULL,
    creada_en TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE VIEW IF NOT EXISTS v_gastos AS
SELECT g.id, g.fecha, COALESCE(e.nombre, '(común)') AS olivar,
       COALESCE(g.categoria, '') AS categoria, g.descripcion, g.importe
FROM gastos g
LEFT JOIN explotaciones e ON e.id = g.explotacion_id;

CREATE VIEW IF NOT EXISTS v_cosechas AS
SELECT c.id, e.nombre AS olivar, c.anio, c.kilos, c.litros_aceite, c.fecha_registro
FROM cosechas c
INNER JOIN explotaciones e ON e.id = c.explotacion_id;

CREATE VIEW IF NOT EXISTS v_liquidaciones AS
SELECT l.id, l.fecha, COALESCE(e.nombre, '(común)') AS olivar, l.anio, l.kilos, l.importe_total
FROM liquidaciones l
LEFT JOIN explotaciones e ON e.id = l.explotacion_id;

CREATE VIEW IF NOT EXISTS v_subvenciones AS
SELECT s.id, s.fecha, COALESCE(e.nombre, '(común)') AS olivar, s.descripcion, s.importe
FROM subvenciones s
LEFT JOIN explotaciones e ON e.id = s.explotacion_id;

CREATE VIEW IF NOT EXISTS v_gastos_por_anio AS
SELECT substr(fecha, 1, 4) AS anio,
       COALESCE(NULLIF(categoria, ''), 'Sin categoría') AS categoria,
       ROUND(SUM(importe), 2) AS importe,
       COUNT(*) AS movimientos
FROM gastos
GROUP BY substr(fecha, 1, 4), COALESCE(NULLIF(categoria, ''), 'Sin categoría');

CREATE VIEW IF NOT EXISTS v_cosecha_por_olivar AS
SELECT e.nombre AS olivar, c.anio,
       ROUND(SUM(COALESCE(c.kilos, 0)), 2) AS kilos,
       ROUND(SUM(COALESCE(c.litros_aceite, 0)), 2) AS litros
FROM cosechas c
INNER JOIN explotaciones e ON e.id = c.explotacion_id
GROUP BY e.nombre, c.anio;

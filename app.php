<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';

if (PHP_SAPI !== 'cli' && realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) === realpath(__FILE__)) {
    http_response_code(403);
    exit;
}

// --- utilidades.php ---

function generarId(): string
{
    return bin2hex(random_bytes(16));
}

function esc(?string $texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}

function formatearEuro(float $importe): string
{
    return number_format($importe, 2, ',', '.') . ' €';
}

/** @return list<string> */
function categoriasGasto(): array
{
    return ['', 'Labores', 'Fertilizantes', 'Fitosanitarios', 'Regadíos', 'Maquinaria', 'Seguros', 'Cuotas', 'Otros'];
}

function normalizarRepartoGastoComun(string $reparto): string
{
    return match ($reparto) {
        'igual', 'olivas' => $reparto,
        default => 'kilos',
    };
}

function normalizarPlanUsuario(string $plan): string
{
    return $plan === 'basico' ? 'basico' : 'pro';
}

function planUsuarioActivo(): string
{
    return normalizarPlanUsuario((string) ($_SESSION['plan'] ?? 'pro'));
}

function esPlanPro(): bool
{
    return planUsuarioActivo() === 'pro';
}

function esPlanBasico(): bool
{
    return !esPlanPro();
}

/** En plan básico los socios se asumen siempre al 50 %. */
function participacionPlanBasico(): float
{
    return 50.0;
}

function etiquetaPlanUsuario(string $plan): string
{
    return normalizarPlanUsuario($plan) === 'basico' ? 'Básico' : 'Pro';
}

/** @return list<string> */
function olivarIdsConjuntoUsuario(string $usuarioId): array
{
    return array_column(explotacionesDelUsuario($usuarioId), 'id');
}

/**
 * @param list<string> $olivarIds
 * @return list<string>
 */
function olivaresConjuntoSegunPlan(string $usuarioId, array $olivarIds): array
{
    if (!esPlanBasico()) {
        return array_values(array_unique($olivarIds));
    }

    return olivarIdsConjuntoUsuario($usuarioId);
}

function participacionContableUsuario(string $usuarioId, string $olivarId, bool $soloMiParte): float
{
    if (!$soloMiParte) {
        return 100.0;
    }
    if (esPlanBasico()) {
        return participacionPlanBasico();
    }

    return participacionEnOlivar($usuarioId, $olivarId);
}

/** @return list<string> */
function paginasSoloPlanPro(): array
{
    return ['gastos', 'subvenciones', 'cosechas', 'liquidaciones'];
}

function equivalentePlanBasico(string $paginaPro): ?string
{
    return match ($paginaPro) {
        'gastos' => 'gastos_comunes',
        'subvenciones' => 'subvenciones_comunes',
        'liquidaciones' => 'liquidaciones_comunes',
        default => null,
    };
}

/** @return list<string> */
function paginasBloqueadasPlanBasico(): array
{
    return ['cosechas', 'cosechas_comunes'];
}

function normalizarRepartoCosechaComun(string $reparto): string
{
    return match ($reparto) {
        'igual' => 'igual',
        default => 'olivas',
    };
}

function etiquetaRepartoCosechaComun(string $reparto): string
{
    return match (normalizarRepartoCosechaComun($reparto)) {
        'igual' => 'a partes iguales',
        default => 'por olivas',
    };
}

function normalizarRepartoVentaComun(string $reparto): string
{
    return match ($reparto) {
        'igual', 'kilos' => $reparto,
        default => 'olivas',
    };
}

function etiquetaRepartoVentaComun(string $reparto): string
{
    return match (normalizarRepartoVentaComun($reparto)) {
        'igual' => 'a partes iguales',
        'kilos' => 'por kg de cosecha',
        default => 'por olivas',
    };
}

/**
 * @param list<string> $olivarIds
 */
function factorRepartoComunEnOlivar(string $reparto, array $olivarIds, string $explotacionId, ?int $anio = null): float
{
    if (!in_array($explotacionId, $olivarIds, true)) {
        return 0.0;
    }

    $n = count($olivarIds);
    if ($n === 0) {
        return 0.0;
    }

    $reparto = normalizarRepartoVentaComun($reparto);

    if ($reparto === 'igual') {
        return 1.0 / $n;
    }

    if ($reparto === 'olivas') {
        $olivasPorOlivar = [];
        $sumaOlivas = 0;
        foreach ($olivarIds as $oid) {
            $olivas = numOlivasDeExplotacion($oid);
            $olivasPorOlivar[$oid] = $olivas;
            $sumaOlivas += $olivas;
        }
        if ($sumaOlivas <= 0) {
            return 1.0 / $n;
        }

        return $olivasPorOlivar[$explotacionId] / $sumaOlivas;
    }

    if ($anio === null) {
        return factorRepartoComunEnOlivar('olivas', $olivarIds, $explotacionId, null);
    }

    $kilosPorOlivar = [];
    $sumaKilos = 0.0;
    foreach ($olivarIds as $oid) {
        $kg = kilosCosechaOlivarEnEjercicio($oid, $anio);
        $kilosPorOlivar[$oid] = $kg;
        $sumaKilos += $kg;
    }

    if ($sumaKilos <= 0) {
        return factorRepartoComunEnOlivar('olivas', $olivarIds, $explotacionId, null);
    }

    return $kilosPorOlivar[$explotacionId] / $sumaKilos;
}

function etiquetaRepartoGastoComun(string $reparto): string
{
    return match ($reparto) {
        'igual' => 'igual',
        'olivas' => 'por olivas',
        default => 'por kg',
    };
}

function numOlivasDeExplotacion(string $explotacionId): int
{
    $bd = obtenerConexion();
    $stmt = $bd->prepare('SELECT num_olivas FROM explotaciones WHERE id = ?');
    $stmt->execute([$explotacionId]);
    $fila = $stmt->fetch();
    if (!$fila || ($fila['num_olivas'] ?? null) === null || $fila['num_olivas'] === '') {
        return 0;
    }

    return (int) $fila['num_olivas'];
}

function formatearKg(float $kilos): string
{
    return number_format($kilos, 0, ',', '.') . ' kg';
}

function formatearLitros(?float $litros): string
{
    if ($litros === null || $litros <= 0) {
        return '—';
    }

    $decimales = fmod($litros, 1.0) === 0.0 ? 0 : 2;

    return number_format($litros, $decimales, ',', '.') . ' L';
}

function formatearLitrosCampo(?float $litros): string
{
    if ($litros === null || $litros <= 0) {
        return '';
    }

    $decimales = fmod($litros, 1.0) === 0.0 ? 0 : 2;

    return number_format($litros, $decimales, ',', '.');
}

function parseLitrosAceite(string $valor): ?float
{
    $valor = trim(str_replace(' ', '', $valor));
    if ($valor === '') {
        return null;
    }

    if (str_contains($valor, ',')) {
        $valor = str_replace('.', '', $valor);
        $valor = str_replace(',', '.', $valor);
    } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $valor)) {
        $valor = str_replace('.', '', $valor);
    }

    if (!is_numeric($valor)) {
        throw new RuntimeException('Los litros de aceite no son un número válido.');
    }

    $litros = (float) $valor;
    if ($litros <= 0) {
        throw new RuntimeException('Los litros de aceite deben ser mayor que 0.');
    }

    return $litros;
}

function parseKilosCosecha(string $valor): ?float
{
    $valor = trim(str_replace(' ', '', $valor));
    if ($valor === '') {
        return null;
    }

    if (str_contains($valor, ',')) {
        $valor = str_replace('.', '', $valor);
        $valor = str_replace(',', '.', $valor);
    } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $valor)) {
        $valor = str_replace('.', '', $valor);
    }

    if (!is_numeric($valor)) {
        throw new RuntimeException('Los kilos no son un número válido.');
    }

    $kilos = (float) $valor;
    if ($kilos <= 0) {
        throw new RuntimeException('Los kilos deben ser mayor que 0.');
    }

    return $kilos;
}

function parseImporteEuro(string $valor): float
{
    $valor = trim(str_replace(' ', '', $valor));
    if ($valor === '') {
        throw new RuntimeException('El importe no puede estar vacío.');
    }

    if (str_contains($valor, ',')) {
        $valor = str_replace('.', '', $valor);
        $valor = str_replace(',', '.', $valor);
    } elseif (preg_match('/^\d{1,3}(\.\d{3})+(\.\d+)?$/', $valor)) {
        $partes = explode('.', $valor);
        $decimales = array_pop($partes);
        $valor = implode('', $partes) . (is_numeric($decimales) && strlen($decimales) <= 2 ? '.' . $decimales : '');
    }

    if (!is_numeric($valor)) {
        throw new RuntimeException('El importe no es un número válido.');
    }

    $importe = (float) $valor;
    if ($importe <= 0) {
        throw new RuntimeException('El importe debe ser mayor que 0.');
    }

    return $importe;
}

/**
 * @return array{kilos: ?float, precioPorKilo: ?float, importeTotal: float}
 */
function datosVentaDesdePost(string $kilosRaw, string $modoPrecio, string $precioPorKiloRaw, string $importeTotalRaw): array
{
    $kilos = parseKilosCosecha($kilosRaw);

    if ($modoPrecio === 'total') {
        $importe = parseImporteEuro($importeTotalRaw);
        if ($kilos !== null && $kilos > 0) {
            return [
                'kilos' => $kilos,
                'precioPorKilo' => round($importe / $kilos, 4),
                'importeTotal' => round($importe, 2),
            ];
        }

        return [
            'kilos' => null,
            'precioPorKilo' => null,
            'importeTotal' => round($importe, 2),
        ];
    }

    $precio = parseImporteEuro($precioPorKiloRaw);
    if ($kilos === null || $kilos <= 0) {
        throw new RuntimeException('Si indicas precio por kg, también necesitas los kilos (o usa importe total).');
    }

    return [
        'kilos' => $kilos,
        'precioPorKilo' => round($precio, 4),
        'importeTotal' => round($kilos * $precio, 2),
    ];
}

function formatearImporteCampo(float $importe): string
{
    return number_format($importe, 2, ',', '.');
}

function formatearSuperficieM2(?float $metros): string
{
    if ($metros === null || $metros <= 0) {
        return '—';
    }

    return number_format($metros, 0, ',', '.') . ' m²';
}

function formatearOlivas(?int $cantidad): string
{
    if ($cantidad === null || $cantidad <= 0) {
        return '—';
    }

    return number_format($cantidad, 0, ',', '.') . ' olivas';
}

function formatearSuperficieM2Campo(?float $metros): string
{
    if ($metros === null || $metros <= 0) {
        return '';
    }

    $decimales = fmod($metros, 1.0) === 0.0 ? 0 : 2;

    return number_format($metros, $decimales, ',', '.');
}

function parseMoteOlivar(string $mote): ?string
{
    $mote = trim($mote);
    if ($mote === '') {
        return null;
    }
    if (mb_strlen($mote) > 120) {
        throw new RuntimeException('El mote no puede superar 120 caracteres.');
    }

    return $mote;
}

function moteOlivarLimpio(?string $mote): ?string
{
    $mote = trim((string) $mote);

    return $mote !== '' ? $mote : null;
}

function etiquetaOlivarLista(string $nombre, ?string $mote): string
{
    $mote = moteOlivarLimpio($mote);
    if ($mote === null) {
        return $nombre;
    }

    return $nombre . ' (' . $mote . ')';
}

function parseSuperficieM2(string $valor): ?float
{
    $valor = trim(str_replace(' ', '', $valor));
    if ($valor === '') {
        return null;
    }

    if (str_contains($valor, ',')) {
        $valor = str_replace('.', '', $valor);
        $valor = str_replace(',', '.', $valor);
    } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $valor)) {
        $valor = str_replace('.', '', $valor);
    }

    if (!is_numeric($valor)) {
        throw new RuntimeException('Los m² no son un número válido.');
    }

    $metros = (float) $valor;
    if ($metros <= 0) {
        throw new RuntimeException('Los m² deben ser mayor que 0.');
    }

    return $metros;
}

function parseNumOlivas(string $valor): ?int
{
    $valor = trim($valor);
    if ($valor === '') {
        return null;
    }
    $cantidad = (int) $valor;
    if ($cantidad <= 0) {
        throw new RuntimeException('El número de olivas debe ser mayor que 0.');
    }

    return $cantidad;
}

function parseReferenciaCatastral(string $valor): ?string
{
    $valor = strtoupper(preg_replace('/\s+/', '', trim($valor)) ?? '');
    if ($valor === '') {
        return null;
    }
    if (strlen($valor) < 10 || strlen($valor) > 30) {
        throw new RuntimeException('La referencia catastral debe tener entre 10 y 30 caracteres.');
    }

    return $valor;
}

function formatearFecha(string $fechaIso): string
{
    $marca = strtotime($fechaIso);
    if ($marca === false) {
        return $fechaIso;
    }
    $meses = [
        1 => 'ene', 2 => 'feb', 3 => 'mar', 4 => 'abr', 5 => 'may', 6 => 'jun',
        7 => 'jul', 8 => 'ago', 9 => 'sep', 10 => 'oct', 11 => 'nov', 12 => 'dic',
    ];
    $dia = (int) date('j', $marca);
    $mes = $meses[(int) date('n', $marca)];
    $anio = date('Y', $marca);

    return "{$dia} {$mes} {$anio}";
}

function ponerMensaje(string $tipo, string $texto): void
{
    $_SESSION['mensaje'] = ['tipo' => $tipo, 'texto' => $texto];
}

function tomarMensaje(): ?array
{
    if (!isset($_SESSION['mensaje'])) {
        return null;
    }
    $mensaje = $_SESSION['mensaje'];
    unset($_SESSION['mensaje']);

    return $mensaje;
}

function redirigir(string $ruta): never
{
    header('Location: ' . $ruta);
    exit;
}

function url(string $pagina, array $params = []): string
{
    $params = array_merge(['p' => $pagina], $params);

    return 'index.php?' . http_build_query($params);
}

// --- base_datos.php ---


function obtenerConexion(): PDO
{
    static $conexion = null;
    if ($conexion !== null) {
        return $conexion;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        BD_HOST,
        BD_PUERTO,
        BD_NOMBRE,
        BD_CHARSET,
    );

    try {
        $conexion = new PDO($dsn, BD_USUARIO, BD_PASSWORD, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $e) {
        throw new RuntimeException(
            'No se pudo conectar a MySQL (base de datos «' . BD_NOMBRE . '»). '
            . 'Crea la base en phpMyAdmin o ejecuta sql/olivikas.sql. '
            . 'Revisa config.local.php. Detalle: ' . $e->getMessage(),
            0,
            $e,
        );
    }

    inicializarEsquema($conexion);

    return $conexion;
}

function inicializarEsquema(PDO $bd): void
{
    $bd->exec(<<<'SQL'
        CREATE TABLE IF NOT EXISTS usuarios (
            id CHAR(32) NOT NULL PRIMARY KEY,
            usuario VARCHAR(255) NOT NULL,
            nombre VARCHAR(255) NOT NULL,
            password VARCHAR(255) NOT NULL,
            es_admin TINYINT(1) NOT NULL DEFAULT 0,
            plan VARCHAR(10) NOT NULL DEFAULT 'pro',
            creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uk_usuarios_usuario (usuario)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

        CREATE TABLE IF NOT EXISTS explotaciones (
            id CHAR(32) NOT NULL PRIMARY KEY,
            nombre VARCHAR(255) NOT NULL,
            mote VARCHAR(120) NULL,
            enlace_cartografia VARCHAR(1000) NULL,
            superficie_m2 DECIMAL(12,2) NULL,
            num_olivas INT UNSIGNED NULL,
            referencia_catastral VARCHAR(30) NULL,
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

        CREATE TABLE IF NOT EXISTS gasto_olivares (
            gasto_id CHAR(32) NOT NULL,
            explotacion_id CHAR(32) NOT NULL,
            PRIMARY KEY (gasto_id, explotacion_id),
            KEY idx_go_explotacion (explotacion_id),
            CONSTRAINT fk_go_gasto FOREIGN KEY (gasto_id) REFERENCES gastos (id) ON DELETE CASCADE,
            CONSTRAINT fk_go_explotacion FOREIGN KEY (explotacion_id) REFERENCES explotaciones (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

        CREATE TABLE IF NOT EXISTS cosechas (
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

        CREATE TABLE IF NOT EXISTS liquidaciones (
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

        CREATE TABLE IF NOT EXISTS liquidacion_olivares (
            liquidacion_id CHAR(32) NOT NULL,
            explotacion_id CHAR(32) NOT NULL,
            PRIMARY KEY (liquidacion_id, explotacion_id),
            KEY idx_lo_explotacion (explotacion_id),
            CONSTRAINT fk_lo_liquidacion FOREIGN KEY (liquidacion_id) REFERENCES liquidaciones (id) ON DELETE CASCADE,
            CONSTRAINT fk_lo_explotacion FOREIGN KEY (explotacion_id) REFERENCES explotaciones (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL);

    migrarGastosComunes($bd);
    migrarVentasComunes($bd);
    migrarCartografiaOlivar($bd);
    migrarSuperficieOlivas($bd);
    migrarReferenciaCatastral($bd);
    migrarMoteOlivar($bd);
    migrarGastoPdf($bd);
    migrarSubvenciones($bd);
    migrarPagoCadaUno($bd);
    migrarLitrosAceiteCosecha($bd);
    migrarSubvencionesComunes($bd);
    migrarCosechaKilosOpcional($bd);
    migrarVentaKilosOpcional($bd);
    migrarCosechasComunes($bd);
    migrarVentaRepartoOlivas($bd);
    migrarPlanUsuario($bd);
    migrarValorCatastralPersona($bd);
}

function migrarVentaKilosOpcional(PDO $bd): void
{
    $tiene = $bd->query("SHOW COLUMNS FROM liquidaciones LIKE 'importe_total'")->fetch();
    if ($tiene) {
        return;
    }

    $bd->exec('ALTER TABLE liquidaciones MODIFY kilos DECIMAL(12,2) NULL');
    $bd->exec('ALTER TABLE liquidaciones MODIFY precio_por_kilo DECIMAL(12,4) NULL');
    $bd->exec('ALTER TABLE liquidaciones ADD COLUMN importe_total DECIMAL(12,2) NULL AFTER precio_por_kilo');
    $bd->exec(
        'UPDATE liquidaciones SET importe_total = ROUND(kilos * precio_por_kilo, 2)
         WHERE importe_total IS NULL AND kilos IS NOT NULL AND precio_por_kilo IS NOT NULL',
    );
}

function migrarCosechaKilosOpcional(PDO $bd): void
{
    $stmt = $bd->query('SHOW COLUMNS FROM cosechas LIKE \'kilos\'');
    $fila = $stmt->fetch();
    if (!$fila || strtoupper((string) $fila['Null']) === 'YES') {
        return;
    }

    $bd->exec('ALTER TABLE cosechas MODIFY kilos DECIMAL(12,2) NULL');
}

function migrarCosechasComunes(PDO $bd): void
{
    $tiene = $bd->query("SHOW COLUMNS FROM cosechas LIKE 'grupo_comun_id'")->fetch();
    if ($tiene) {
        return;
    }

    $bd->exec('ALTER TABLE cosechas ADD COLUMN grupo_comun_id CHAR(32) NULL AFTER explotacion_id');
    $bd->exec('ALTER TABLE cosechas ADD COLUMN reparto VARCHAR(20) NULL AFTER notas');
    $bd->exec('CREATE INDEX idx_cosechas_grupo ON cosechas (grupo_comun_id)');
}

function migrarVentaRepartoOlivas(PDO $bd): void
{
    $tiene = $bd->query("SHOW COLUMNS FROM liquidaciones LIKE 'reparto'")->fetch();
    if ($tiene) {
        return;
    }

    $bd->exec('ALTER TABLE liquidaciones ADD COLUMN reparto VARCHAR(20) NULL AFTER notas');
}

function migrarPlanUsuario(PDO $bd): void
{
    $tiene = $bd->query("SHOW COLUMNS FROM usuarios LIKE 'plan'")->fetch();
    if ($tiene) {
        return;
    }

    $bd->exec("ALTER TABLE usuarios ADD COLUMN plan VARCHAR(10) NOT NULL DEFAULT 'pro' AFTER es_admin");
    $bd->exec("UPDATE usuarios SET plan = 'pro' WHERE plan IS NULL OR plan = ''");
}

function migrarSubvencionesComunes(PDO $bd): void
{
    $tiene = $bd->query("SHOW TABLES LIKE 'subvencion_olivares'")->fetch();
    if ($tiene) {
        return;
    }

    $bd->exec('ALTER TABLE subvenciones MODIFY explotacion_id CHAR(32) NULL');
    $bd->exec(<<<'SQL'
        CREATE TABLE subvencion_olivares (
            subvencion_id CHAR(32) NOT NULL,
            explotacion_id CHAR(32) NOT NULL,
            PRIMARY KEY (subvencion_id, explotacion_id),
            KEY idx_so_explotacion (explotacion_id),
            CONSTRAINT fk_so_subvencion FOREIGN KEY (subvencion_id) REFERENCES subvenciones (id) ON DELETE CASCADE,
            CONSTRAINT fk_so_explotacion FOREIGN KEY (explotacion_id) REFERENCES explotaciones (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL);
}

function migrarLitrosAceiteCosecha(PDO $bd): void
{
    $tiene = $bd->query("SHOW COLUMNS FROM cosechas LIKE 'litros_aceite'")->fetch();
    if ($tiene) {
        return;
    }

    $bd->exec('ALTER TABLE cosechas ADD COLUMN litros_aceite DECIMAL(12,2) NULL AFTER kilos');
}

function migrarPagoCadaUno(PDO $bd): void
{
    $tiene = $bd->query("SHOW COLUMNS FROM gastos LIKE 'pago_cada_uno'")->fetch();
    if ($tiene) {
        return;
    }

    $bd->exec('ALTER TABLE gastos ADD COLUMN pago_cada_uno TINYINT(1) NOT NULL DEFAULT 0 AFTER pagado_por_usuario_id');
}

function migrarSubvenciones(PDO $bd): void
{
    $tiene = $bd->query("SHOW TABLES LIKE 'subvenciones'")->fetch();
    if ($tiene) {
        return;
    }

    $bd->exec(<<<'SQL'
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL);
}

function migrarGastoPdf(PDO $bd): void
{
    $tiene = $bd->query("SHOW COLUMNS FROM gastos LIKE 'archivo_pdf'")->fetch();
    if ($tiene) {
        return;
    }

    $bd->exec('ALTER TABLE gastos ADD COLUMN archivo_pdf VARCHAR(255) NULL AFTER notas');
}

function migrarMoteOlivar(PDO $bd): void
{
    $tiene = $bd->query("SHOW COLUMNS FROM explotaciones LIKE 'mote'")->fetch();
    if ($tiene) {
        return;
    }

    $bd->exec('ALTER TABLE explotaciones ADD COLUMN mote VARCHAR(120) NULL AFTER nombre');
}

function migrarValorCatastralPersona(PDO $bd): void
{
    $tiene = $bd->query("SHOW TABLES LIKE 'valores_catastrales_persona'")->fetch();
    if ($tiene) {
        return;
    }

    $bd->exec(<<<'SQL'
        CREATE TABLE valores_catastrales_persona (
            valor_catastral_id CHAR(32) NOT NULL,
            usuario_id CHAR(32) NOT NULL,
            valor DECIMAL(14,2) NOT NULL,
            PRIMARY KEY (valor_catastral_id, usuario_id),
            KEY idx_vcp_usuario (usuario_id),
            CONSTRAINT fk_vcp_vc FOREIGN KEY (valor_catastral_id) REFERENCES valores_catastrales (id) ON DELETE CASCADE,
            CONSTRAINT fk_vcp_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL);
}

function migrarReferenciaCatastral(PDO $bd): void
{
    $tiene = $bd->query("SHOW COLUMNS FROM explotaciones LIKE 'referencia_catastral'")->fetch();
    if ($tiene) {
        return;
    }

    $bd->exec('ALTER TABLE explotaciones ADD COLUMN referencia_catastral VARCHAR(30) NULL AFTER num_olivas');
}

function migrarSuperficieOlivas(PDO $bd): void
{
    $tiene = $bd->query("SHOW COLUMNS FROM explotaciones LIKE 'superficie_m2'")->fetch();
    if ($tiene) {
        return;
    }

    $despues = $bd->query("SHOW COLUMNS FROM explotaciones LIKE 'enlace_como_llegar'")->fetch()
        ? 'enlace_como_llegar'
        : 'enlace_cartografia';
    $bd->exec('ALTER TABLE explotaciones ADD COLUMN superficie_m2 DECIMAL(12,2) NULL AFTER ' . $despues);
    $bd->exec('ALTER TABLE explotaciones ADD COLUMN num_olivas INT UNSIGNED NULL AFTER superficie_m2');
}

function migrarCartografiaOlivar(PDO $bd): void
{
    $tiene = $bd->query("SHOW COLUMNS FROM explotaciones LIKE 'enlace_cartografia'")->fetch();
    if ($tiene) {
        return;
    }

    $bd->exec('ALTER TABLE explotaciones ADD COLUMN enlace_cartografia VARCHAR(1000) NULL AFTER nombre');
}

function migrarVentasComunes(PDO $bd): void
{
    $tieneAnio = $bd->query("SHOW COLUMNS FROM liquidaciones LIKE 'anio'")->fetch();
    if ($tieneAnio) {
        return;
    }

    $bd->exec('ALTER TABLE liquidaciones MODIFY explotacion_id CHAR(32) NULL');
    $bd->exec('ALTER TABLE liquidaciones MODIFY cosecha_id CHAR(32) NULL');
    $bd->exec('ALTER TABLE liquidaciones ADD COLUMN anio SMALLINT NULL AFTER cosecha_id');
    $bd->exec(<<<'SQL'
        CREATE TABLE IF NOT EXISTS liquidacion_olivares (
            liquidacion_id CHAR(32) NOT NULL,
            explotacion_id CHAR(32) NOT NULL,
            PRIMARY KEY (liquidacion_id, explotacion_id),
            KEY idx_lo_explotacion (explotacion_id),
            CONSTRAINT fk_lo_liquidacion FOREIGN KEY (liquidacion_id) REFERENCES liquidaciones (id) ON DELETE CASCADE,
            CONSTRAINT fk_lo_explotacion FOREIGN KEY (explotacion_id) REFERENCES explotaciones (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL);
}

function migrarGastosComunes(PDO $bd): void
{
    $tieneReparto = $bd->query("SHOW COLUMNS FROM gastos LIKE 'reparto'")->fetch();
    if ($tieneReparto) {
        return;
    }

    $bd->exec('ALTER TABLE gastos MODIFY explotacion_id CHAR(32) NULL');
    $bd->exec('ALTER TABLE gastos ADD COLUMN reparto VARCHAR(20) NULL AFTER pagado_por_usuario_id');
    $bd->exec(<<<'SQL'
        CREATE TABLE IF NOT EXISTS gasto_olivares (
            gasto_id CHAR(32) NOT NULL,
            explotacion_id CHAR(32) NOT NULL,
            PRIMARY KEY (gasto_id, explotacion_id),
            KEY idx_go_explotacion (explotacion_id),
            CONSTRAINT fk_go_gasto FOREIGN KEY (gasto_id) REFERENCES gastos (id) ON DELETE CASCADE,
            CONSTRAINT fk_go_explotacion FOREIGN KEY (explotacion_id) REFERENCES explotaciones (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL);
}

function hayUsuarios(): bool
{
    $bd = obtenerConexion();
    $total = (int) $bd->query('SELECT COUNT(*) FROM usuarios')->fetchColumn();

    return $total > 0;
}

// --- autenticacion.php ---


function exigirInstalacionPendiente(): void
{
    if (!hayUsuarios()) {
        redirigir(url('instalador'));
    }
}

function procesarCambioExplotacion(): void
{
    if (
        $_SERVER['REQUEST_METHOD'] === 'POST'
        && ($_POST['accion'] ?? '') === 'cambiar_explotacion'
        && !empty($_POST['explotacion_id'])
    ) {
        if (cambiarExplotacion((string) $_POST['explotacion_id'])) {
            ponerMensaje('ok', 'Olivar activo actualizado.');
        }
        $pagina = (string) ($_POST['redirigir'] ?? 'resumen');
        redirigir(url($pagina));
    }
}

function exigirUsuario(): void
{
    exigirInstalacionPendiente();
    procesarCambioExplotacion();
    procesarVistaBalance();
    if (empty($_SESSION['usuario_id'])) {
        redirigir(url('login'));
    }
    cargarPlanEnSesion();
    cargarParticipacionEnSesion();
}

function cargarPlanEnSesion(): void
{
    if (empty($_SESSION['usuario_id'])) {
        unset($_SESSION['plan']);

        return;
    }
    if (!empty($_SESSION['plan'])) {
        return;
    }
    $bd = obtenerConexion();
    $stmt = $bd->prepare('SELECT plan FROM usuarios WHERE id = ?');
    $stmt->execute([(string) $_SESSION['usuario_id']]);
    $plan = $stmt->fetchColumn();
    $_SESSION['plan'] = normalizarPlanUsuario($plan !== false ? (string) $plan : 'pro');
}

function procesarVistaBalance(): void
{
    $vista = $_GET['vista'] ?? $_POST['vista'] ?? null;
    if (is_string($vista) && in_array($vista, ['total', 'mio'], true)) {
        $_SESSION['vista_balance'] = $vista;
    }
}

function vistaBalanceActiva(): string
{
    return $_SESSION['vista_balance'] ?? 'total';
}

function esVistaMiParte(): bool
{
    return vistaBalanceActiva() === 'mio';
}

function urlConVista(string $pagina, array $params = []): string
{
    if (in_array($pagina, ['olivares', 'resumen', 'gastos', 'subvenciones', 'cosechas', 'liquidaciones'], true)) {
        $params['vista'] = vistaBalanceActiva();
    }

    return url($pagina, $params);
}

function asignarPrimerOlivarSiFalta(): void
{
    if (!empty($_SESSION['explotacion_id'])) {
        return;
    }
    $olivares = explotacionesDelUsuario((string) $_SESSION['usuario_id']);
    if (count($olivares) > 0) {
        $_SESSION['explotacion_id'] = $olivares[0]['id'];
    }
    cargarParticipacionEnSesion();
}

function exigirSesion(): void
{
    exigirUsuario();
    if (esPlanBasico()) {
        return;
    }
    asignarPrimerOlivarSiFalta();
    if (empty($_SESSION['explotacion_id'])) {
        ponerMensaje('error', 'Elige un olivar para continuar.');
        redirigir(url('olivares'));
    }
}

function exigirAdmin(): void
{
    exigirSesion();
    if (empty($_SESSION['es_admin'])) {
        ponerMensaje('error', 'No tienes permiso para acceder a esa página.');
        redirigir(url('resumen'));
    }
}

function usuarioActual(): ?array
{
    if (empty($_SESSION['usuario_id'])) {
        return null;
    }

    $bd = obtenerConexion();
    $stmt = $bd->prepare('SELECT id, usuario, nombre, es_admin, plan FROM usuarios WHERE id = ?');
    $stmt->execute([$_SESSION['usuario_id']]);
    $fila = $stmt->fetch();

    return $fila ?: null;
}

function explotacionActiva(): ?array
{
    if (empty($_SESSION['explotacion_id'])) {
        return null;
    }

    $bd = obtenerConexion();
    $stmt = $bd->prepare(
        'SELECT id, nombre, mote, enlace_cartografia, superficie_m2, num_olivas, referencia_catastral
         FROM explotaciones WHERE id = ?',
    );
    $stmt->execute([$_SESSION['explotacion_id']]);
    $fila = $stmt->fetch();
    if (!$fila) {
        return null;
    }

    return $fila;
}

function explotacionesDelUsuario(string $usuarioId): array
{
    $bd = obtenerConexion();
    $stmt = $bd->prepare(
        'SELECT e.id, e.nombre, e.mote, e.enlace_cartografia, e.superficie_m2, e.num_olivas, e.referencia_catastral, ue.participacion
         FROM explotaciones e
         INNER JOIN usuario_explotacion ue ON ue.explotacion_id = e.id
         WHERE ue.usuario_id = ?
         ORDER BY e.nombre',
    );
    $stmt->execute([$usuarioId]);

    return $stmt->fetchAll();
}

function participacionEnOlivar(string $usuarioId, string $explotacionId): float
{
    $bd = obtenerConexion();
    $stmt = $bd->prepare(
        'SELECT participacion FROM usuario_explotacion
         WHERE usuario_id = ? AND explotacion_id = ?',
    );
    $stmt->execute([$usuarioId, $explotacionId]);
    $fila = $stmt->fetch();

    return $fila ? (float) $fila['participacion'] : 100.0;
}

function cargarParticipacionEnSesion(): void
{
    if (empty($_SESSION['usuario_id']) || empty($_SESSION['explotacion_id'])) {
        unset($_SESSION['participacion']);

        return;
    }
    $_SESSION['participacion'] = participacionEnOlivar(
        (string) $_SESSION['usuario_id'],
        (string) $_SESSION['explotacion_id'],
    );
}

function participacionActiva(): float
{
    return (float) ($_SESSION['participacion'] ?? 100);
}

function parteCorrespondiente(float $importe, ?float $participacion = null): float
{
    $p = $participacion ?? participacionActiva();

    return $importe * ($p / 100);
}

function passwordUsuarioValido(string $password, string $almacenado): bool
{
    if ($almacenado !== '' && str_starts_with($almacenado, '$')) {
        return password_verify($password, $almacenado);
    }

    return hash_equals($almacenado, $password);
}

function guardarPasswordUsuario(string $usuarioId, string $passwordPlano): void
{
    $hash = password_hash($passwordPlano, PASSWORD_DEFAULT);
    $bd = obtenerConexion();
    $bd->prepare('UPDATE usuarios SET password = ? WHERE id = ?')->execute([$hash, $usuarioId]);
}

function loginEstaBloqueado(): bool
{
    return time() < (int) ($_SESSION['login_bloqueo_hasta'] ?? 0);
}

function segundosRestantesBloqueoLogin(): int
{
    return max(0, (int) ($_SESSION['login_bloqueo_hasta'] ?? 0) - time());
}

function registrarFalloLogin(): void
{
    $fallos = (int) ($_SESSION['login_fallos'] ?? 0) + 1;
    $_SESSION['login_fallos'] = $fallos;
    if ($fallos >= 5) {
        $_SESSION['login_bloqueo_hasta'] = time() + 300;
    }
}

function limpiarFallosLogin(): void
{
    unset($_SESSION['login_fallos'], $_SESSION['login_bloqueo_hasta']);
}

function iniciarSesion(string $usuarioLogin, string $password): bool
{
    if (loginEstaBloqueado()) {
        return false;
    }

    $bd = obtenerConexion();
    $stmt = $bd->prepare('SELECT * FROM usuarios WHERE usuario = ?');
    $stmt->execute([trim($usuarioLogin)]);
    $usuario = $stmt->fetch();

    if (!$usuario) {
        registrarFalloLogin();

        return false;
    }

    $almacenado = (string) $usuario['password'];
    if (!passwordUsuarioValido($password, $almacenado)) {
        registrarFalloLogin();

        return false;
    }

    if ($almacenado === '' || !str_starts_with($almacenado, '$')) {
        guardarPasswordUsuario((string) $usuario['id'], $password);
    }

    limpiarFallosLogin();
    session_regenerate_id(true);

    $_SESSION['usuario_id'] = $usuario['id'];
    $_SESSION['usuario_nombre'] = $usuario['nombre'];
    $_SESSION['es_admin'] = (int) $usuario['es_admin'] === 1;
    $_SESSION['plan'] = normalizarPlanUsuario((string) ($usuario['plan'] ?? 'pro'));
    unset($_SESSION['explotacion_id'], $_SESSION['participacion']);

    $explotaciones = explotacionesDelUsuario($usuario['id']);
    if (count($explotaciones) > 0) {
        $_SESSION['explotacion_id'] = $explotaciones[0]['id'];
    }
    cargarParticipacionEnSesion();

    return true;
}

function cerrarSesion(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            (bool) $params['secure'],
            (bool) $params['httponly'],
        );
    }
    session_destroy();
}

function cambiarExplotacion(string $explotacionId): bool
{
    if (empty($_SESSION['usuario_id'])) {
        return false;
    }

    $bd = obtenerConexion();
    $stmt = $bd->prepare(
        'SELECT 1 FROM usuario_explotacion
         WHERE usuario_id = ? AND explotacion_id = ?',
    );
    $stmt->execute([$_SESSION['usuario_id'], $explotacionId]);
    if (!$stmt->fetch()) {
        return false;
    }

    $_SESSION['explotacion_id'] = $explotacionId;
    cargarParticipacionEnSesion();

    return true;
}

function crearUsuario(
    string $nombre,
    string $usuarioLogin,
    string $password,
    bool $esAdmin = false,
    string $plan = 'basico',
): string {
    $bd = obtenerConexion();
    $id = generarId();
    $stmt = $bd->prepare(
        'INSERT INTO usuarios (id, usuario, nombre, password, es_admin, plan)
         VALUES (?, ?, ?, ?, ?, ?)',
    );
    $stmt->execute([
        $id,
        trim($usuarioLogin),
        trim($nombre),
        password_hash($password, PASSWORD_DEFAULT),
        $esAdmin ? 1 : 0,
        normalizarPlanUsuario($plan),
    ]);

    return $id;
}

function actualizarPlanUsuario(string $usuarioId, string $plan): void
{
    $bd = obtenerConexion();
    $bd->prepare('UPDATE usuarios SET plan = ? WHERE id = ?')->execute([
        normalizarPlanUsuario($plan),
        $usuarioId,
    ]);
}

function normalizarEnlaceOlivar(string $url, string $tipo = 'enlace'): ?string
{
    $url = trim($url);
    if ($url === '') {
        return null;
    }
    if (!preg_match('#^https?://#i', $url)) {
        $url = 'https://' . $url;
    }
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        throw new RuntimeException('El ' . $tipo . ' no es válido.');
    }

    return $url;
}

function normalizarEnlaceCartografia(string $url): ?string
{
    return normalizarEnlaceOlivar($url, 'enlace de cartografía');
}

function crearExplotacion(
    string $nombre,
    ?string $enlaceCartografia = null,
    ?float $superficieM2 = null,
    ?int $numOlivas = null,
    ?string $referenciaCatastral = null,
    ?string $mote = null,
): string {
    $bd = obtenerConexion();
    $id = generarId();
    $cartografia = ($enlaceCartografia !== null && trim($enlaceCartografia) !== '')
        ? normalizarEnlaceCartografia($enlaceCartografia)
        : null;
    $bd->prepare(
        'INSERT INTO explotaciones (id, nombre, mote, enlace_cartografia, superficie_m2, num_olivas, referencia_catastral)
         VALUES (?, ?, ?, ?, ?, ?, ?)',
    )->execute([$id, trim($nombre), $mote, $cartografia, $superficieM2, $numOlivas, $referenciaCatastral]);

    return $id;
}

function renombrarExplotacion(string $explotacionId, string $nombre): void
{
    $nombre = trim($nombre);
    if ($nombre === '') {
        throw new RuntimeException('El nombre del olivar no puede estar vacío.');
    }

    $bd = obtenerConexion();
    $stmt = $bd->prepare('UPDATE explotaciones SET nombre = ? WHERE id = ?');
    $stmt->execute([$nombre, $explotacionId]);
    if ($stmt->rowCount() === 0) {
        $existe = $bd->prepare('SELECT 1 FROM explotaciones WHERE id = ?');
        $existe->execute([$explotacionId]);
        if (!$existe->fetch()) {
            throw new RuntimeException('Olivar no encontrado.');
        }
    }
}

function actualizarCartografiaOlivar(string $explotacionId, string $enlaceCartografia): void
{
    $enlace = trim($enlaceCartografia) === ''
        ? null
        : normalizarEnlaceCartografia($enlaceCartografia);
    $bd = obtenerConexion();
    $stmt = $bd->prepare('UPDATE explotaciones SET enlace_cartografia = ? WHERE id = ?');
    $stmt->execute([$enlace, $explotacionId]);
    if ($stmt->rowCount() === 0) {
        $existe = $bd->prepare('SELECT 1 FROM explotaciones WHERE id = ?');
        $existe->execute([$explotacionId]);
        if (!$existe->fetch()) {
            throw new RuntimeException('Olivar no encontrado.');
        }
    }
}

function actualizarReferenciaCatastralOlivar(string $explotacionId, string $referenciaCatastral): void
{
    $referencia = parseReferenciaCatastral($referenciaCatastral);
    $bd = obtenerConexion();
    $stmt = $bd->prepare('UPDATE explotaciones SET referencia_catastral = ? WHERE id = ?');
    $stmt->execute([$referencia, $explotacionId]);
    if ($stmt->rowCount() === 0) {
        $existe = $bd->prepare('SELECT 1 FROM explotaciones WHERE id = ?');
        $existe->execute([$explotacionId]);
        if (!$existe->fetch()) {
            throw new RuntimeException('Olivar no encontrado.');
        }
    }
}

function actualizarSuperficieOlivasOlivar(
    string $explotacionId,
    string $superficieM2,
    string $numOlivas,
): void {
    $metros = parseSuperficieM2($superficieM2);
    $olivas = parseNumOlivas($numOlivas);
    $bd = obtenerConexion();
    $stmt = $bd->prepare(
        'UPDATE explotaciones SET superficie_m2 = ?, num_olivas = ? WHERE id = ?',
    );
    $stmt->execute([$metros, $olivas, $explotacionId]);
    if ($stmt->rowCount() === 0) {
        $existe = $bd->prepare('SELECT 1 FROM explotaciones WHERE id = ?');
        $existe->execute([$explotacionId]);
        if (!$existe->fetch()) {
            throw new RuntimeException('Olivar no encontrado.');
        }
    }
}

function actualizarDatosOlivar(
    string $explotacionId,
    string $nombre,
    string $enlaceCartografia,
    string $referenciaCatastral,
    string $superficieM2,
    string $numOlivas,
    string $mote = '',
): void {
    $nombre = trim($nombre);
    if ($nombre === '') {
        throw new RuntimeException('El nombre del olivar no puede estar vacío.');
    }

    $enlace = trim($enlaceCartografia) === ''
        ? null
        : normalizarEnlaceCartografia($enlaceCartografia);
    $referencia = parseReferenciaCatastral($referenciaCatastral);
    $metros = parseSuperficieM2($superficieM2);
    $olivas = parseNumOlivas($numOlivas);
    $moteLimpio = parseMoteOlivar($mote);

    $bd = obtenerConexion();
    $stmt = $bd->prepare(
        'UPDATE explotaciones
         SET nombre = ?, mote = ?, enlace_cartografia = ?, referencia_catastral = ?, superficie_m2 = ?, num_olivas = ?
         WHERE id = ?',
    );
    $stmt->execute([$nombre, $moteLimpio, $enlace, $referencia, $metros, $olivas, $explotacionId]);
    if ($stmt->rowCount() === 0) {
        $existe = $bd->prepare('SELECT 1 FROM explotaciones WHERE id = ?');
        $existe->execute([$explotacionId]);
        if (!$existe->fetch()) {
            throw new RuntimeException('Olivar no encontrado.');
        }
    }
}

function vincularUsuarioExplotacion(
    string $usuarioId,
    string $explotacionId,
    float $participacion = 100,
): void {
    $participacion = max(1.0, min(100.0, $participacion));
    $bd = obtenerConexion();
    $bd->prepare(
        'INSERT INTO usuario_explotacion (usuario_id, explotacion_id, participacion)
         VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE participacion = VALUES(participacion)',
    )->execute([$usuarioId, $explotacionId, $participacion]);
}

/** @param list<array{usuario_id: string, participacion: float}> $propietarios */
function actualizarPropietariosOlivar(string $explotacionId, array $propietarios): void
{
    if (count($propietarios) === 0) {
        throw new RuntimeException('Marca al menos un usuario con acceso al olivar.');
    }

    $bd = obtenerConexion();
    $existe = $bd->prepare('SELECT 1 FROM explotaciones WHERE id = ?');
    $existe->execute([$explotacionId]);
    if (!$existe->fetch()) {
        throw new RuntimeException('Olivar no encontrado.');
    }

    $ids = array_map(fn (array $p) => (string) $p['usuario_id'], $propietarios);
    $marcadores = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $bd->prepare(
        "DELETE FROM usuario_explotacion WHERE explotacion_id = ? AND usuario_id NOT IN ($marcadores)",
    );
    $stmt->execute(array_merge([$explotacionId], $ids));

    foreach ($propietarios as $propietario) {
        vincularUsuarioExplotacion(
            (string) $propietario['usuario_id'],
            $explotacionId,
            max(1.0, min(100.0, (float) $propietario['participacion'])),
        );
    }
}

/** @return list<array{id: string, nombre: string, usuario: string}> */
function listarUsuariosExcepto(string $exceptoUsuarioId): array
{
    $bd = obtenerConexion();
    $stmt = $bd->prepare(
        'SELECT id, nombre, usuario FROM usuarios WHERE id <> ? ORDER BY nombre',
    );
    $stmt->execute([$exceptoUsuarioId]);

    return $stmt->fetchAll();
}

/** @return list<array{id: string, nombre: string}> */
function copropietariosDelOlivar(string $explotacionId, string $exceptoUsuarioId): array
{
    $bd = obtenerConexion();
    $stmt = $bd->prepare(
        'SELECT u.id, u.nombre
         FROM usuario_explotacion ue
         INNER JOIN usuarios u ON u.id = ue.usuario_id
         WHERE ue.explotacion_id = ? AND u.id <> ?
         ORDER BY u.nombre',
    );
    $stmt->execute([$explotacionId, $exceptoUsuarioId]);

    return $stmt->fetchAll();
}

function nombreUsuario(string $usuarioId): ?string
{
    $bd = obtenerConexion();
    $stmt = $bd->prepare('SELECT nombre FROM usuarios WHERE id = ?');
    $stmt->execute([$usuarioId]);
    $fila = $stmt->fetch();

    return $fila ? (string) $fila['nombre'] : null;
}

function listarUsuarios(): array
{
    $bd = obtenerConexion();

    return $bd->query(
        'SELECT id, usuario, nombre, es_admin, plan FROM usuarios ORDER BY nombre',
    )->fetchAll();
}

function listarExplotaciones(): array
{
    $bd = obtenerConexion();

    return $bd->query(
        'SELECT id, nombre, mote, enlace_cartografia, superficie_m2, num_olivas, referencia_catastral
         FROM explotaciones ORDER BY nombre',
    )->fetchAll();
}

function miembrosDeExplotacion(string $explotacionId): array
{
    $bd = obtenerConexion();
    $stmt = $bd->prepare(
        'SELECT u.id, u.nombre, u.usuario, ue.participacion
         FROM usuario_explotacion ue
         INNER JOIN usuarios u ON u.id = ue.usuario_id
         WHERE ue.explotacion_id = ?
         ORDER BY u.nombre',
    );
    $stmt->execute([$explotacionId]);

    return $stmt->fetchAll();
}

function urlTrasLogin(): string
{
    return url(esPlanBasico() ? 'resumen' : 'olivares');
}

function entrarOlivar(string $explotacionId): void
{
    if (!cambiarExplotacion($explotacionId)) {
        throw new RuntimeException('No tienes acceso a ese olivar.');
    }
}

/**
 * Solo el administrador crea olivares y asigna usuarios con su % en cada uno.
 *
 * @param list<array{usuario_id: string, participacion: float}> $propietarios
 */
function crearOlivarComoAdmin(
    string $nombre,
    array $propietarios,
    ?string $enlaceCartografia = null,
    ?float $superficieM2 = null,
    ?int $numOlivas = null,
    ?string $referenciaCatastral = null,
    ?string $mote = null,
): string {
    $nombre = trim($nombre);
    if ($nombre === '') {
        throw new RuntimeException('Escribe un nombre para el olivar.');
    }
    if (count($propietarios) === 0) {
        throw new RuntimeException('Marca al menos un usuario con acceso al olivar.');
    }

    $id = crearExplotacion($nombre, $enlaceCartografia, $superficieM2, $numOlivas, $referenciaCatastral, $mote);
    foreach ($propietarios as $propietario) {
        if (empty($propietario['usuario_id'])) {
            continue;
        }
        vincularUsuarioExplotacion(
            (string) $propietario['usuario_id'],
            $id,
            max(1.0, min(100.0, (float) $propietario['participacion'])),
        );
    }

    return $id;
}

/** @return list<array{usuario_id: string, participacion: float}> */
function propietariosDesdePost(array $asignar, array $partes): array
{
    $propietarios = [];
    if (!is_array($asignar)) {
        return $propietarios;
    }
    if (!is_array($partes)) {
        $partes = [];
    }
    foreach ($asignar as $usuarioId) {
        $usuarioId = (string) $usuarioId;
        if ($usuarioId === '') {
            continue;
        }
        $propietarios[] = [
            'usuario_id' => $usuarioId,
            'participacion' => (float) ($partes[$usuarioId] ?? 100),
        ];
    }

    return $propietarios;
}

/** @return array{totalBeneficio: float, totalIngresos: float, totalVentas: float, totalSubvenciones: float, totalGastos: float, kilosPendientesTotal: float, totalOlivas: ?int} */
function resumenGlobalParaUsuario(string $usuarioId, bool $soloMiParte = false): array
{
    $totalBeneficio = 0.0;
    $totalIngresos = 0.0;
    $totalVentas = 0.0;
    $totalSubvenciones = 0.0;
    $totalGastos = 0.0;
    $kilosPendientesTotal = 0.0;
    $totalOlivas = 0;
    $hayOlivas = false;

    foreach (explotacionesDelUsuario($usuarioId) as $olivar) {
        $resumen = calcularResumen(leerAlmacenDe((string) $olivar['id']));
        $pct = participacionContableUsuario($usuarioId, (string) $olivar['id'], $soloMiParte);
        $factor = $pct / 100;
        $totalBeneficio += $resumen['totalBeneficio'] * $factor;
        $totalIngresos += $resumen['totalIngresos'] * $factor;
        $totalVentas += $resumen['totalVentas'] * $factor;
        $totalSubvenciones += $resumen['totalSubvenciones'] * $factor;
        $totalGastos += $resumen['totalGastos'] * $factor;
        if (esPlanPro()) {
            $kilosPendientesTotal += $resumen['kilosPendientesTotal'] * $factor;
        }
        if (($olivar['num_olivas'] ?? null) !== null && $olivar['num_olivas'] !== '') {
            $totalOlivas += (int) $olivar['num_olivas'];
            $hayOlivas = true;
        }
    }

    return [
        'totalBeneficio' => $totalBeneficio,
        'totalIngresos' => $totalIngresos,
        'totalVentas' => $totalVentas,
        'totalSubvenciones' => $totalSubvenciones,
        'totalGastos' => $totalGastos,
        'kilosPendientesTotal' => $kilosPendientesTotal,
        'totalOlivas' => $hayOlivas ? $totalOlivas : null,
    ];
}

/**
 * Resumen por ejercicio sumando todos los olivares del usuario.
 *
 * @return array{
 *     olivares: list<array{id: string, nombre: string}>,
 *     porAnio: list<array>,
 *     numOlivares: int
 * }
 */
function resumenPorAnioTodosOlivares(string $usuarioId, bool $soloMiParte = false): array
{
    $olivares = explotacionesDelUsuario($usuarioId);
    $aniosSet = [];
    $datosPorOlivar = [];

    foreach ($olivares as $olivar) {
        $resumen = calcularResumen(leerAlmacenDe((string) $olivar['id']));
        $pct = participacionContableUsuario($usuarioId, (string) $olivar['id'], $soloMiParte);
        $factor = $pct / 100;
        $porAnioOlivar = [];

        foreach ($resumen['porAnio'] as $fila) {
            $anio = (int) $fila['anio'];
            $aniosSet[$anio] = true;
            $kilosCosecha = esPlanPro() ? (float) $fila['kilosCosecha'] : 0.0;
            $litrosAceite = esPlanPro() && ($fila['litrosAceite'] ?? null) !== null
                ? (float) $fila['litrosAceite']
                : null;

            $porAnioOlivar[$anio] = [
                'ingresosVentas' => (float) $fila['ingresosVentas'] * $factor,
                'subvenciones' => (float) $fila['subvenciones'] * $factor,
                'gastos' => (float) $fila['gastos'] * $factor,
                'beneficio' => (float) $fila['beneficio'] * $factor,
                'kilosCosecha' => esPlanPro() ? $kilosCosecha * $factor : 0.0,
                'litrosAceite' => $litrosAceite !== null ? $litrosAceite * $factor : null,
                'kilosLiquidados' => esPlanPro() ? (float) $fila['kilosLiquidados'] * $factor : 0.0,
                'kilosPendientes' => esPlanPro() ? (float) $fila['kilosPendientes'] * $factor : 0.0,
                'valorCatastral' => $fila['valorCatastral'] !== null ? (float) $fila['valorCatastral'] : null,
            ];
        }

        $datosPorOlivar[] = [
            'id' => (string) $olivar['id'],
            'nombre' => etiquetaOlivarLista((string) $olivar['nombre'], $olivar['mote'] ?? null),
            'porAnio' => $porAnioOlivar,
        ];
    }

    $anios = array_keys($aniosSet);
    rsort($anios, SORT_NUMERIC);

    $porAnio = [];
    foreach ($anios as $anio) {
        $totales = [
            'anio' => $anio,
            'fechaCierre' => null,
            'kilosCosecha' => 0.0,
            'litrosAceite' => 0.0,
            'tieneLitros' => false,
            'kilosLiquidados' => 0.0,
            'kilosPendientes' => 0.0,
            'valorCatastral' => 0.0,
            'tieneValorCatastral' => false,
            'ingresosVentas' => 0.0,
            'subvenciones' => 0.0,
            'gastos' => 0.0,
            'beneficio' => 0.0,
            'desglose' => [],
        ];

        foreach ($datosPorOlivar as $datoOlivar) {
            if (!isset($datoOlivar['porAnio'][$anio])) {
                continue;
            }
            $fila = $datoOlivar['porAnio'][$anio];
            $totales['ingresosVentas'] += $fila['ingresosVentas'];
            $totales['subvenciones'] += $fila['subvenciones'];
            $totales['gastos'] += $fila['gastos'];
            $totales['beneficio'] += $fila['beneficio'];
            if (esPlanPro()) {
                $totales['kilosCosecha'] += $fila['kilosCosecha'];
                $totales['kilosLiquidados'] += $fila['kilosLiquidados'];
                $totales['kilosPendientes'] += $fila['kilosPendientes'];
            }
            if (esPlanPro() && $fila['litrosAceite'] !== null) {
                $totales['litrosAceite'] += $fila['litrosAceite'];
                $totales['tieneLitros'] = true;
            }
            if ($fila['valorCatastral'] !== null) {
                $totales['valorCatastral'] += $fila['valorCatastral'];
                $totales['tieneValorCatastral'] = true;
            }
            $totales['desglose'][] = [
                'id' => $datoOlivar['id'],
                'nombre' => $datoOlivar['nombre'],
                'beneficio' => $fila['beneficio'],
            ];
        }

        $totales['litrosAceite'] = esPlanPro() && $totales['tieneLitros'] ? $totales['litrosAceite'] : null;
        $totales['rendimientoLitrosKg'] = esPlanPro()
            && $totales['litrosAceite'] !== null
            && $totales['kilosCosecha'] > 0
            ? $totales['litrosAceite'] / $totales['kilosCosecha']
            : null;
        $totales['valorCatastral'] = $totales['tieneValorCatastral'] ? $totales['valorCatastral'] : null;
        $totales['numOlivares'] = count($totales['desglose']);
        unset($totales['tieneLitros'], $totales['tieneValorCatastral']);

        $porAnio[] = $totales;
    }

    return [
        'olivares' => array_map(
            fn (array $o) => ['id' => $o['id'], 'nombre' => $o['nombre']],
            $datosPorOlivar,
        ),
        'porAnio' => $porAnio,
        'numOlivares' => count($olivares),
    ];
}

/**
 * Cuánto has adelantado en gastos frente a tu mitad (copropiedad).
 *
 * @return array{totalGastos: float, teCorrespondePagar: float, hasPagado: float, saldo: float, copropietarios: list<array{id: string, nombre: string}>}|null
 */
function saldoPagosGastosParaUsuario(string $usuarioId): ?array
{
    $totalGastos = 0.0;
    $hasPagado = 0.0;
    $teCorrespondePagar = 0.0;
    $hayCopropiedad = false;
    $otrosIds = [];

    foreach (explotacionesDelUsuario($usuarioId) as $olivar) {
        $pct = esPlanBasico() ? participacionPlanBasico() : (float) $olivar['participacion'];
        if ($pct < 100) {
            $hayCopropiedad = true;
        }
        foreach (copropietariosDelOlivar((string) $olivar['id'], $usuarioId) as $otro) {
            $otrosIds[(string) $otro['id']] = (string) $otro['nombre'];
        }
        foreach (leerAlmacenDe((string) $olivar['id'])['gastos'] as $gasto) {
            if (!empty($gasto['esParteComun'])) {
                continue;
            }
            $importe = (float) $gasto['importe'];
            $totalGastos += $importe;
            $teCorrespondePagar += $importe * ($pct / 100);
            $hasPagado += importePagadoPorUsuarioEnGasto($gasto, $usuarioId, $pct);
        }
    }

    foreach (gastosComunesVisiblesParaUsuario($usuarioId) as $gasto) {
        $importe = (float) $gasto['importe'];
        $totalGastos += $importe;
        $teCorrespondePagar += importeTeCorrespondeGastoComun($gasto, $usuarioId);
        $hasPagado += importePagadoPorUsuarioEnGasto($gasto, $usuarioId, 100.0);
    }

    if (!$hayCopropiedad) {
        return null;
    }

    $copropietarios = [];
    foreach ($otrosIds as $id => $nombre) {
        $copropietarios[] = ['id' => $id, 'nombre' => $nombre];
    }

    return [
        'totalGastos' => $totalGastos,
        'teCorrespondePagar' => $teCorrespondePagar,
        'hasPagado' => $hasPagado,
        'saldo' => $hasPagado - $teCorrespondePagar,
        'copropietarios' => $copropietarios,
    ];
}

/** @return list<array{id: string, nombre: string, participacion: float, beneficio: float, beneficioMio: float, kilosPendientes: float, activo: bool, compartido: bool}> */
function olivaresConResumenParaUsuario(string $usuarioId, bool $soloMiParte = false): array
{
    $resultado = [];
    foreach (explotacionesDelUsuario($usuarioId) as $olivar) {
        $almacen = leerAlmacenDe((string) $olivar['id']);
        $resumen = calcularResumen($almacen);
        $ultimoCatastro = ultimoValorCatastral($almacen);
        $pct = (float) $olivar['participacion'];
        $beneficio = $resumen['totalBeneficio'];
        $resultado[] = [
            'id' => $olivar['id'],
            'nombre' => $olivar['nombre'],
            'mote' => moteOlivarLimpio($olivar['mote'] ?? null),
            'enlaceCartografia' => $olivar['enlace_cartografia'] ?? null,
            'superficieM2' => ($olivar['superficie_m2'] ?? null) !== null && $olivar['superficie_m2'] !== ''
                ? (float) $olivar['superficie_m2'] : null,
            'numOlivas' => ($olivar['num_olivas'] ?? null) !== null && $olivar['num_olivas'] !== ''
                ? (int) $olivar['num_olivas'] : null,
            'referenciaCatastral' => ($olivar['referencia_catastral'] ?? null) !== null
                && trim((string) $olivar['referencia_catastral']) !== ''
                ? (string) $olivar['referencia_catastral'] : null,
            'participacion' => $pct,
            'beneficio' => $beneficio,
            'beneficioMio' => parteCorrespondiente($beneficio, $pct),
            'kilosPendientes' => esPlanPro() ? $resumen['kilosPendientesTotal'] : 0.0,
            'valorCatastral' => $ultimoCatastro !== null ? (float) $ultimoCatastro['valor'] : null,
            'anioValorCatastral' => $ultimoCatastro !== null ? (int) $ultimoCatastro['anio'] : null,
            'activo' => ($_SESSION['explotacion_id'] ?? '') === $olivar['id'],
            'compartido' => $pct < 100,
        ];
    }

    return $resultado;
}

function importeSegunVista(float $importeTotal, float $participacionOlivar): float
{
    if (!esVistaMiParte()) {
        return $importeTotal;
    }

    if (esPlanBasico()) {
        return parteCorrespondiente($importeTotal, participacionPlanBasico());
    }

    return parteCorrespondiente($importeTotal, $participacionOlivar);
}

// --- datos.php ---


function idExplotacionActiva(): string
{
    if (empty($_SESSION['explotacion_id'])) {
        throw new RuntimeException('No hay explotación activa en la sesión.');
    }

    return (string) $_SESSION['explotacion_id'];
}

function filaAGasto(array $fila, array $olivarIds = []): array
{
    $esComun = ($fila['explotacion_id'] ?? null) === null || ($fila['explotacion_id'] ?? '') === '';

    return [
        'id' => $fila['id'],
        'descripcion' => $fila['descripcion'],
        'importe' => (float) $fila['importe'],
        'fecha' => $fila['fecha'],
        'categoria' => $fila['categoria'],
        'notas' => $fila['notas'],
        'archivoPdf' => !empty($fila['archivo_pdf']) ? (string) $fila['archivo_pdf'] : null,
        'pagadoPorUsuarioId' => $fila['pagado_por_usuario_id'] ?? null,
        'pagoCadaUno' => !empty($fila['pago_cada_uno']),
        'esComun' => $esComun,
        'reparto' => $esComun ? ($fila['reparto'] ?? 'kilos') : null,
        'olivarIds' => $olivarIds,
        'importeTotalComun' => $esComun ? (float) $fila['importe'] : null,
    ];
}

function pagoGastoDesdePost(string $modoPago): array
{
    if ($modoPago === 'cada_uno') {
        return ['pagadoPorUsuarioId' => null, 'pagoCadaUno' => true];
    }
    if ($modoPago === '') {
        return ['pagadoPorUsuarioId' => null, 'pagoCadaUno' => false];
    }

    return ['pagadoPorUsuarioId' => $modoPago, 'pagoCadaUno' => false];
}

function modoPagoGastoFormulario(?array $gasto): string
{
    if ($gasto === null) {
        return '';
    }
    if (!empty($gasto['pagoCadaUno'])) {
        return 'cada_uno';
    }
    if (!empty($gasto['pagadoPorUsuarioId'])) {
        return (string) $gasto['pagadoPorUsuarioId'];
    }

    return '';
}

function etiquetaPagoGasto(array $gasto): ?string
{
    if (!empty($gasto['pagoCadaUno'])) {
        return 'Cada uno lo suyo';
    }
    if (!empty($gasto['pagadoPorUsuarioId'])) {
        return nombreUsuario((string) $gasto['pagadoPorUsuarioId']) ?? '?';
    }

    return null;
}

function importePagadoPorUsuarioEnGasto(array $gasto, string $usuarioId, float $participacionOlivar): float
{
    if (!empty($gasto['pagoCadaUno'])) {
        if (!empty($gasto['esComun']) && empty($gasto['esParteComun'])) {
            return importeTeCorrespondeGastoComun($gasto, $usuarioId);
        }

        return (float) $gasto['importe'] * ($participacionOlivar / 100);
    }
    if (($gasto['pagadoPorUsuarioId'] ?? '') === $usuarioId) {
        return (float) $gasto['importe'];
    }

    return 0.0;
}

function directorioGastosPdf(): string
{
    $dir = __DIR__ . '/datos/gastos';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    return $dir;
}

function rutaAbsolutaPdfGasto(string $gastoId): string
{
    return directorioGastosPdf() . '/' . $gastoId . '.pdf';
}

function guardarPdfGasto(string $gastoId, array $archivo): void
{
    $error = (int) ($archivo['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error === UPLOAD_ERR_NO_FILE) {
        return;
    }
    if ($error !== UPLOAD_ERR_OK) {
        throw new RuntimeException('No se pudo subir el PDF.');
    }

    $maxBytes = 10 * 1024 * 1024;
    if ((int) ($archivo['size'] ?? 0) > $maxBytes) {
        throw new RuntimeException('El PDF no puede superar 10 MB.');
    }

    $tmp = (string) ($archivo['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        throw new RuntimeException('No se pudo subir el PDF.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmp);
    if ($mime !== 'application/pdf') {
        throw new RuntimeException('Solo se permiten archivos PDF.');
    }

    $nombreOriginal = basename((string) ($archivo['name'] ?? 'factura.pdf'));
    $nombreOriginal = preg_replace('/[^\w.\- ]/u', '_', $nombreOriginal) ?: 'factura.pdf';
    if (mb_strlen($nombreOriginal) > 200) {
        $nombreOriginal = mb_substr($nombreOriginal, 0, 200);
    }

    $destino = rutaAbsolutaPdfGasto($gastoId);
    if (!move_uploaded_file($tmp, $destino)) {
        throw new RuntimeException('No se pudo guardar el PDF.');
    }

    $bd = obtenerConexion();
    $bd->prepare('UPDATE gastos SET archivo_pdf = ? WHERE id = ?')->execute([$nombreOriginal, $gastoId]);
}

function eliminarPdfGasto(string $gastoId): void
{
    $ruta = rutaAbsolutaPdfGasto($gastoId);
    if (is_file($ruta)) {
        unlink($ruta);
    }

    $bd = obtenerConexion();
    $bd->prepare('UPDATE gastos SET archivo_pdf = NULL WHERE id = ?')->execute([$gastoId]);
}

function procesarPdfGastoDesdePost(string $gastoId): void
{
    if (!empty($_POST['quitar_pdf'])) {
        eliminarPdfGasto($gastoId);

        return;
    }

    if (!empty($_FILES['pdf']['tmp_name'])) {
        guardarPdfGasto($gastoId, $_FILES['pdf']);
    }
}

function usuarioPuedeVerPdfGasto(string $gastoId, string $usuarioId): bool
{
    $bd = obtenerConexion();
    $stmt = $bd->prepare('SELECT explotacion_id, archivo_pdf FROM gastos WHERE id = ?');
    $stmt->execute([$gastoId]);
    $fila = $stmt->fetch();
    if (!$fila || empty($fila['archivo_pdf'])) {
        return false;
    }

    if (($fila['explotacion_id'] ?? null) !== null && $fila['explotacion_id'] !== '') {
        return usuarioTieneAccesoOlivar($usuarioId, (string) $fila['explotacion_id']);
    }

    return buscarGastoComun($gastoId, $usuarioId) !== null;
}

function servirPdfGasto(string $gastoId): void
{
    if (!preg_match('/^[a-f0-9]{32}$/', $gastoId)) {
        http_response_code(404);
        exit;
    }

    $usuarioId = (string) ($_SESSION['usuario_id'] ?? '');
    if ($usuarioId === '' || !usuarioPuedeVerPdfGasto($gastoId, $usuarioId)) {
        http_response_code(403);
        exit;
    }

    $bd = obtenerConexion();
    $stmt = $bd->prepare('SELECT archivo_pdf FROM gastos WHERE id = ?');
    $stmt->execute([$gastoId]);
    $fila = $stmt->fetch();
    if (!$fila || empty($fila['archivo_pdf'])) {
        http_response_code(404);
        exit;
    }

    $ruta = rutaAbsolutaPdfGasto($gastoId);
    if (!is_readable($ruta)) {
        http_response_code(404);
        exit;
    }

    $nombre = (string) $fila['archivo_pdf'];
    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="' . str_replace('"', '', $nombre) . '"');
    header('Content-Length: ' . (string) filesize($ruta));
    readfile($ruta);
    exit;
}

/** @return list<string> */
function olivarIdsDeGastoComun(string $gastoId): array
{
    $bd = obtenerConexion();
    $stmt = $bd->prepare(
        'SELECT explotacion_id FROM gasto_olivares WHERE gasto_id = ? ORDER BY explotacion_id',
    );
    $stmt->execute([$gastoId]);

    return array_column($stmt->fetchAll(), 'explotacion_id');
}

function usuarioTieneAccesoOlivar(string $usuarioId, string $explotacionId): bool
{
    $bd = obtenerConexion();
    $stmt = $bd->prepare(
        'SELECT 1 FROM usuario_explotacion WHERE usuario_id = ? AND explotacion_id = ?',
    );
    $stmt->execute([$usuarioId, $explotacionId]);

    return (bool) $stmt->fetch();
}

function minimoOlivaresConjunto(): int
{
    return esPlanBasico() ? 1 : 2;
}

/** @param list<string> $olivarIds */
function validarOlivaresParaGastoComun(string $usuarioId, array $olivarIds): void
{
    if (count($olivarIds) < minimoOlivaresConjunto()) {
        throw new RuntimeException(
            esPlanBasico()
                ? 'Necesitas al menos un olivar asignado.'
                : 'Marca al menos dos olivares para una factura común.',
        );
    }
    foreach ($olivarIds as $olivarId) {
        if (!usuarioTieneAccesoOlivar($usuarioId, $olivarId)) {
            throw new RuntimeException('No tienes acceso a uno de los olivares seleccionados.');
        }
    }
}

/** @return list<array> */
function gastosComunesVisiblesParaUsuario(string $usuarioId): array
{
    $bd = obtenerConexion();
    $stmt = $bd->prepare(
        'SELECT DISTINCT g.*
         FROM gastos g
         INNER JOIN gasto_olivares go ON go.gasto_id = g.id
         INNER JOIN usuario_explotacion ue ON ue.explotacion_id = go.explotacion_id
         WHERE g.explotacion_id IS NULL AND ue.usuario_id = ?
         ORDER BY g.fecha DESC',
    );
    $stmt->execute([$usuarioId]);
    $resultado = [];
    foreach ($stmt->fetchAll() as $fila) {
        $resultado[] = filaAGasto($fila, olivarIdsDeGastoComun((string) $fila['id']));
    }

    return $resultado;
}

function buscarGastoComun(string $id, string $usuarioId): ?array
{
    foreach (gastosComunesVisiblesParaUsuario($usuarioId) as $gasto) {
        if ($gasto['id'] === $id) {
            return $gasto;
        }
    }

    return null;
}

/** @return list<string> */
function olivarIdsDeSubvencionComun(string $subvencionId): array
{
    $bd = obtenerConexion();
    $stmt = $bd->prepare(
        'SELECT explotacion_id FROM subvencion_olivares WHERE subvencion_id = ? ORDER BY explotacion_id',
    );
    $stmt->execute([$subvencionId]);

    return array_column($stmt->fetchAll(), 'explotacion_id');
}

/** @param list<string> $olivarIds */
function validarOlivaresParaSubvencionComun(string $usuarioId, array $olivarIds): void
{
    if (count($olivarIds) < minimoOlivaresConjunto()) {
        throw new RuntimeException(
            esPlanBasico()
                ? 'Necesitas al menos un olivar asignado.'
                : 'Marca al menos dos olivares para una subvención común.',
        );
    }
    foreach ($olivarIds as $olivarId) {
        if (!usuarioTieneAccesoOlivar($usuarioId, $olivarId)) {
            throw new RuntimeException('No tienes acceso a uno de los olivares seleccionados.');
        }
    }
}

/** @return list<array> */
function subvencionesComunesVisiblesParaUsuario(string $usuarioId): array
{
    $bd = obtenerConexion();
    $stmt = $bd->prepare(
        'SELECT DISTINCT s.*
         FROM subvenciones s
         INNER JOIN subvencion_olivares so ON so.subvencion_id = s.id
         INNER JOIN usuario_explotacion ue ON ue.explotacion_id = so.explotacion_id
         WHERE s.explotacion_id IS NULL AND ue.usuario_id = ?
         ORDER BY s.fecha DESC',
    );
    $stmt->execute([$usuarioId]);
    $resultado = [];
    foreach ($stmt->fetchAll() as $fila) {
        $resultado[] = filaASubvencion($fila, olivarIdsDeSubvencionComun((string) $fila['id']));
    }

    return $resultado;
}

function buscarSubvencionComun(string $id, string $usuarioId): ?array
{
    foreach (subvencionesComunesVisiblesParaUsuario($usuarioId) as $subvencion) {
        if ($subvencion['id'] === $id) {
            return $subvencion;
        }
    }

    return null;
}

/**
 * Cuánto de una subvención común se imputa a un olivar (reparto por olivas).
 */
function importeSubvencionComunEnOlivar(array $subvencionComun, string $explotacionId, int $ejercicio): float
{
    if (empty($subvencionComun['esComun']) || !in_array($explotacionId, $subvencionComun['olivarIds'], true)) {
        return 0.0;
    }

    $cosechas = cosechasDeExplotacion($explotacionId);
    if (ejercicioDeFechaGasto((string) $subvencionComun['fecha'], $cosechas) !== $ejercicio) {
        return 0.0;
    }

    $importe = (float) $subvencionComun['importe'];
    $olivares = $subvencionComun['olivarIds'];
    $olivasPorOlivar = [];
    $sumaOlivas = 0;
    foreach ($olivares as $oid) {
        $olivas = numOlivasDeExplotacion($oid);
        $olivasPorOlivar[$oid] = $olivas;
        $sumaOlivas += $olivas;
    }
    if ($sumaOlivas <= 0) {
        return $importe / count($olivares);
    }

    return $importe * ($olivasPorOlivar[$explotacionId] / $sumaOlivas);
}

/** @return list<array> */
function partesSubvencionesComunesEnOlivar(string $explotacionId): array
{
    $bd = obtenerConexion();
    $stmt = $bd->prepare(
        'SELECT s.* FROM subvenciones s
         INNER JOIN subvencion_olivares so ON so.subvencion_id = s.id
         WHERE s.explotacion_id IS NULL AND so.explotacion_id = ?
         ORDER BY s.fecha DESC',
    );
    $stmt->execute([$explotacionId]);
    $partes = [];
    foreach ($stmt->fetchAll() as $fila) {
        $subvencion = filaASubvencion($fila, olivarIdsDeSubvencionComun((string) $fila['id']));
        $ejercicio = ejercicioDeFechaGasto(
            (string) $subvencion['fecha'],
            cosechasDeExplotacion($explotacionId),
        );
        $parte = importeSubvencionComunEnOlivar($subvencion, $explotacionId, $ejercicio);
        if ($parte <= 0) {
            continue;
        }
        $partes[] = [
            'id' => $subvencion['id'] . '-parte',
            'subvencionComunId' => $subvencion['id'],
            'descripcion' => $subvencion['descripcion'],
            'importe' => $parte,
            'fecha' => $subvencion['fecha'],
            'notas' => $subvencion['notas'],
            'archivoPdf' => $subvencion['archivoPdf'],
            'esComun' => true,
            'esParteComun' => true,
            'importeTotalComun' => (float) $subvencion['importe'],
            'olivarIds' => $subvencion['olivarIds'],
        ];
    }

    return $partes;
}

/**
 * Cuánto del gasto común se imputa a un olivar en un ejercicio (reparto por kg, olivas o partes iguales).
 */
function importeGastoComunEnOlivar(array $gastoComun, string $explotacionId, int $ejercicio): float
{
    if (empty($gastoComun['esComun']) || !in_array($explotacionId, $gastoComun['olivarIds'], true)) {
        return 0.0;
    }

    $cosechas = cosechasDeExplotacion($explotacionId);
    if (ejercicioDeFechaGasto((string) $gastoComun['fecha'], $cosechas) !== $ejercicio) {
        return 0.0;
    }

    $importe = (float) $gastoComun['importe'];
    $olivares = $gastoComun['olivarIds'];
    $reparto = $gastoComun['reparto'] ?? 'kilos';

    if ($reparto === 'igual') {
        return $importe / count($olivares);
    }

    if ($reparto === 'olivas') {
        $olivasPorOlivar = [];
        $sumaOlivas = 0;
        foreach ($olivares as $oid) {
            $olivas = numOlivasDeExplotacion($oid);
            $olivasPorOlivar[$oid] = $olivas;
            $sumaOlivas += $olivas;
        }
        if ($sumaOlivas <= 0) {
            return $importe / count($olivares);
        }

        return $importe * ($olivasPorOlivar[$explotacionId] / $sumaOlivas);
    }

    $kilosPorOlivar = [];
    $sumaKilos = 0.0;
    foreach ($olivares as $oid) {
        $kg = kilosCosechaOlivarEnEjercicio($oid, $ejercicio);
        $kilosPorOlivar[$oid] = $kg;
        $sumaKilos += $kg;
    }

    if ($sumaKilos <= 0) {
        return $importe / count($olivares);
    }

    return $importe * ($kilosPorOlivar[$explotacionId] / $sumaKilos);
}

function importeTeCorrespondeGastoComun(array $gastoComun, string $usuarioId): float
{
    $total = 0.0;
    foreach ($gastoComun['olivarIds'] as $olivarId) {
        $pct = esPlanBasico() ? participacionPlanBasico() : participacionEnOlivar($usuarioId, $olivarId);
        if ($pct <= 0) {
            continue;
        }
        $ejercicio = ejercicioDeFechaGasto(
            (string) $gastoComun['fecha'],
            cosechasDeExplotacion($olivarId),
        );
        $parteOlivar = importeGastoComunEnOlivar($gastoComun, $olivarId, $ejercicio);
        $total += $parteOlivar * ($pct / 100);
    }

    return $total;
}

/** @return list<array> */
function partesGastosComunesEnOlivar(string $explotacionId): array
{
    $bd = obtenerConexion();
    $stmt = $bd->prepare(
        'SELECT g.* FROM gastos g
         INNER JOIN gasto_olivares go ON go.gasto_id = g.id
         WHERE g.explotacion_id IS NULL AND go.explotacion_id = ?
         ORDER BY g.fecha DESC',
    );
    $stmt->execute([$explotacionId]);
    $partes = [];
    foreach ($stmt->fetchAll() as $fila) {
        $gasto = filaAGasto($fila, olivarIdsDeGastoComun((string) $fila['id']));
        $ejercicio = ejercicioDeFechaGasto(
            (string) $gasto['fecha'],
            cosechasDeExplotacion($explotacionId),
        );
        $parte = importeGastoComunEnOlivar($gasto, $explotacionId, $ejercicio);
        if ($parte <= 0) {
            continue;
        }
        $partes[] = [
            'id' => $gasto['id'] . '-parte',
            'gastoComunId' => $gasto['id'],
            'descripcion' => $gasto['descripcion'],
            'importe' => $parte,
            'fecha' => $gasto['fecha'],
            'categoria' => $gasto['categoria'],
            'notas' => $gasto['notas'],
            'archivoPdf' => $gasto['archivoPdf'],
            'pagadoPorUsuarioId' => $gasto['pagadoPorUsuarioId'],
            'pagoCadaUno' => $gasto['pagoCadaUno'],
            'esComun' => true,
            'esParteComun' => true,
            'importeTotalComun' => (float) $gasto['importe'],
            'reparto' => $gasto['reparto'],
            'olivarIds' => $gasto['olivarIds'],
        ];
    }

    return $partes;
}

function filaACosecha(array $fila): array
{
    return [
        'id' => $fila['id'],
        'anio' => (int) $fila['anio'],
        'kilos' => isset($fila['kilos']) && $fila['kilos'] !== null
            ? (float) $fila['kilos']
            : null,
        'litrosAceite' => isset($fila['litros_aceite']) && $fila['litros_aceite'] !== null
            ? (float) $fila['litros_aceite']
            : null,
        'fechaRegistro' => $fila['fecha_registro'],
        'notas' => $fila['notas'],
        'grupoComunId' => !empty($fila['grupo_comun_id']) ? (string) $fila['grupo_comun_id'] : null,
        'reparto' => !empty($fila['reparto']) ? (string) $fila['reparto'] : null,
    ];
}

/** Cosechas de un olivar (sin gastos/subvenciones comunes; evita recursión con leerAlmacenDe). */
function cosechasDeExplotacion(string $explotacionId): array
{
    $bd = obtenerConexion();
    $stmt = $bd->prepare(
        'SELECT * FROM cosechas WHERE explotacion_id = ? ORDER BY anio DESC',
    );
    $stmt->execute([$explotacionId]);

    return array_map('filaACosecha', $stmt->fetchAll());
}

function kilosCosechaOlivarEnEjercicio(string $explotacionId, int $ejercicio): float
{
    foreach (cosechasDeExplotacion($explotacionId) as $cosecha) {
        if ((int) $cosecha['anio'] === $ejercicio && ($cosecha['kilos'] ?? null) !== null) {
            return (float) $cosecha['kilos'];
        }
    }

    return 0.0;
}

/** @param list<array{usuarioId: string, nombre: string, participacion: float, valor: float}> $partes */
function filaAValorCatastral(array $fila, array $partes = []): array
{
    return [
        'id' => $fila['id'],
        'anio' => (int) $fila['anio'],
        'valor' => (float) $fila['valor'],
        'notas' => $fila['notas'],
        'partes' => $partes,
    ];
}

/** @param list<array<string, mixed>> $registros */
function adjuntarPartesValoresCatastrales(array $registros): array
{
    if ($registros === []) {
        return [];
    }

    $bd = obtenerConexion();
    $ids = array_column($registros, 'id');
    $marcadores = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $bd->prepare(
        "SELECT vcp.valor_catastral_id, vcp.usuario_id, vcp.valor, u.nombre, ue.participacion
         FROM valores_catastrales_persona vcp
         INNER JOIN valores_catastrales vc ON vc.id = vcp.valor_catastral_id
         INNER JOIN usuarios u ON u.id = vcp.usuario_id
         INNER JOIN usuario_explotacion ue ON ue.usuario_id = vcp.usuario_id AND ue.explotacion_id = vc.explotacion_id
         WHERE vcp.valor_catastral_id IN ($marcadores)
         ORDER BY u.nombre",
    );
    $stmt->execute($ids);

    $partesPorRegistro = [];
    foreach ($stmt->fetchAll() as $fila) {
        $partesPorRegistro[$fila['valor_catastral_id']][] = [
            'usuarioId' => (string) $fila['usuario_id'],
            'nombre' => (string) $fila['nombre'],
            'participacion' => (float) $fila['participacion'],
            'valor' => (float) $fila['valor'],
        ];
    }

    $resultado = [];
    foreach ($registros as $fila) {
        $resultado[] = filaAValorCatastral(
            $fila,
            $partesPorRegistro[$fila['id']] ?? [],
        );
    }

    return $resultado;
}

function filaALiquidacion(array $fila, array $olivarIds = []): array
{
    $esComun = ($fila['explotacion_id'] ?? null) === null || ($fila['explotacion_id'] ?? '') === '';
    $kilos = isset($fila['kilos']) && $fila['kilos'] !== null ? (float) $fila['kilos'] : null;
    $precioPorKilo = isset($fila['precio_por_kilo']) && $fila['precio_por_kilo'] !== null
        ? (float) $fila['precio_por_kilo']
        : null;
    $importeTotal = isset($fila['importe_total']) && $fila['importe_total'] !== null
        ? (float) $fila['importe_total']
        : null;
    if ($importeTotal === null && $kilos !== null && $precioPorKilo !== null) {
        $importeTotal = round($kilos * $precioPorKilo, 2);
    }

    return [
        'id' => $fila['id'],
        'cosechaId' => $fila['cosecha_id'] ?? null,
        'anio' => isset($fila['anio']) ? (int) $fila['anio'] : null,
        'kilos' => $kilos,
        'precioPorKilo' => $precioPorKilo,
        'importeTotal' => $importeTotal,
        'fecha' => $fila['fecha'],
        'notas' => $fila['notas'],
        'esComun' => $esComun,
        'olivarIds' => $olivarIds,
        'reparto' => $esComun ? normalizarRepartoVentaComun((string) ($fila['reparto'] ?? 'olivas')) : null,
        'kilosTotalesComun' => $esComun ? $kilos : null,
    ];
}

/** @param list<string> $olivarIds */
function olivaresCoinciden(array $olivarIds, array $otrosIds): bool
{
    $a = array_values($olivarIds);
    $b = array_values($otrosIds);
    sort($a);
    sort($b);

    return $a === $b;
}

/** @return list<string> */
function olivarIdsDeLiquidacionComun(string $liquidacionId): array
{
    $bd = obtenerConexion();
    $stmt = $bd->prepare(
        'SELECT explotacion_id FROM liquidacion_olivares WHERE liquidacion_id = ? ORDER BY explotacion_id',
    );
    $stmt->execute([$liquidacionId]);

    return array_column($stmt->fetchAll(), 'explotacion_id');
}

/** @param list<string> $olivarIds */
function validarOlivaresParaVentaComun(string $usuarioId, array $olivarIds): void
{
    if (count($olivarIds) < minimoOlivaresConjunto()) {
        throw new RuntimeException(
            esPlanBasico()
                ? 'Necesitas al menos un olivar asignado.'
                : 'Marca al menos un olivar en la liquidación.',
        );
    }
    foreach ($olivarIds as $olivarId) {
        if (!usuarioTieneAccesoOlivar($usuarioId, $olivarId)) {
            throw new RuntimeException('No tienes acceso a uno de los olivares seleccionados.');
        }
    }
}

/** @param list<string> $olivarIds */
function kilosCosechaPoolEjercicio(int $anio, array $olivarIds): float
{
    $total = 0.0;
    foreach ($olivarIds as $olivarId) {
        $total += kilosCosechaOlivarEnEjercicio($olivarId, $anio);
    }

    return $total;
}

/** @param list<string> $olivarIds */
function kilosVendidosPoolEjercicio(int $anio, array $olivarIds, ?string $excluirId = null): float
{
    $bd = obtenerConexion();
    $stmt = $bd->query(
        'SELECT id, anio, kilos FROM liquidaciones WHERE explotacion_id IS NULL AND anio IS NOT NULL',
    );
    $vendidos = 0.0;
    foreach ($stmt->fetchAll() as $fila) {
        if ((int) $fila['anio'] !== $anio) {
            continue;
        }
        if ($excluirId !== null && (string) $fila['id'] === $excluirId) {
            continue;
        }
        $ids = olivarIdsDeLiquidacionComun((string) $fila['id']);
        if (olivaresCoinciden($olivarIds, $ids)) {
            $kg = $fila['kilos'] ?? null;
            if ($kg !== null && $kg !== '') {
                $vendidos += (float) $kg;
            }
        }
    }

    return $vendidos;
}

/** @param list<string> $olivarIds */
function kilosDisponiblesVentaComun(int $anio, array $olivarIds, ?string $excluirId = null): float
{
    $pool = kilosCosechaPoolEjercicio($anio, $olivarIds);
    if ($pool <= 0) {
        return 0.0;
    }

    return max(0.0, $pool - kilosVendidosPoolEjercicio($anio, $olivarIds, $excluirId));
}

function kilosLiquidacionComunEnOlivar(array $liquidacionComun, string $explotacionId): float
{
    if (empty($liquidacionComun['esComun']) || !in_array($explotacionId, $liquidacionComun['olivarIds'], true)) {
        return 0.0;
    }

    $kilosVenta = $liquidacionComun['kilos'] ?? null;
    if ($kilosVenta === null || $kilosVenta <= 0) {
        return 0.0;
    }

    $anio = (int) $liquidacionComun['anio'];
    $reparto = normalizarRepartoVentaComun((string) ($liquidacionComun['reparto'] ?? 'olivas'));
    $factor = factorRepartoComunEnOlivar($reparto, $liquidacionComun['olivarIds'], $explotacionId, $anio);

    return (float) $kilosVenta * $factor;
}

function importeLiquidacionComunEnOlivar(array $liquidacionComun, string $explotacionId): float
{
    if (empty($liquidacionComun['esComun']) || !in_array($explotacionId, $liquidacionComun['olivarIds'], true)) {
        return 0.0;
    }

    $ingresoTotal = ingresoDeLiquidacion($liquidacionComun);
    if ($ingresoTotal <= 0) {
        return 0.0;
    }

    $anio = (int) $liquidacionComun['anio'];
    $reparto = normalizarRepartoVentaComun((string) ($liquidacionComun['reparto'] ?? 'olivas'));
    $factor = factorRepartoComunEnOlivar($reparto, $liquidacionComun['olivarIds'], $explotacionId, $anio);
    if ($factor <= 0) {
        return 0.0;
    }

    return round($ingresoTotal * $factor, 2);
}

/** @return list<array> */
function partesLiquidacionesComunesEnOlivar(string $explotacionId): array
{
    $bd = obtenerConexion();
    $stmt = $bd->prepare(
        'SELECT l.* FROM liquidaciones l
         INNER JOIN liquidacion_olivares lo ON lo.liquidacion_id = l.id
         WHERE l.explotacion_id IS NULL AND lo.explotacion_id = ?
         ORDER BY l.fecha DESC',
    );
    $stmt->execute([$explotacionId]);
    $partes = [];
    foreach ($stmt->fetchAll() as $fila) {
        $liquidacion = filaALiquidacion($fila, olivarIdsDeLiquidacionComun((string) $fila['id']));
        $parteKilos = kilosLiquidacionComunEnOlivar($liquidacion, $explotacionId);
        $parteImporte = importeLiquidacionComunEnOlivar($liquidacion, $explotacionId);
        if ($parteImporte <= 0) {
            continue;
        }
        $partes[] = [
            'id' => $liquidacion['id'] . '-parte',
            'liquidacionComunId' => $liquidacion['id'],
            'cosechaId' => null,
            'anio' => anioContableDeVentaComun($liquidacion),
            'kilos' => $parteKilos,
            'precioPorKilo' => $liquidacion['precioPorKilo'],
            'importeTotal' => $parteImporte,
            'fecha' => $liquidacion['fecha'],
            'notas' => $liquidacion['notas'],
            'esComun' => true,
            'esParteComun' => true,
            'kilosTotalesComun' => $liquidacion['kilos'],
            'olivarIds' => $liquidacion['olivarIds'],
        ];
    }

    return $partes;
}

/** @return list<array> */
function liquidacionesComunesVisiblesParaUsuario(string $usuarioId): array
{
    $bd = obtenerConexion();
    $stmt = $bd->prepare(
        'SELECT DISTINCT l.*
         FROM liquidaciones l
         INNER JOIN liquidacion_olivares lo ON lo.liquidacion_id = l.id
         INNER JOIN usuario_explotacion ue ON ue.explotacion_id = lo.explotacion_id
         WHERE l.explotacion_id IS NULL AND ue.usuario_id = ?
         ORDER BY l.fecha DESC',
    );
    $stmt->execute([$usuarioId]);
    $resultado = [];
    foreach ($stmt->fetchAll() as $fila) {
        $resultado[] = filaALiquidacion($fila, olivarIdsDeLiquidacionComun((string) $fila['id']));
    }

    return $resultado;
}

function buscarLiquidacionComun(string $id, string $usuarioId): ?array
{
    foreach (liquidacionesComunesVisiblesParaUsuario($usuarioId) as $liquidacion) {
        if ($liquidacion['id'] === $id) {
            return $liquidacion;
        }
    }

    return null;
}

/** @return list<int> */
function ejerciciosConCosechaParaUsuario(string $usuarioId): array
{
    $anios = [];
    foreach (explotacionesDelUsuario($usuarioId) as $olivar) {
        foreach (cosechasDeExplotacion((string) $olivar['id']) as $cosecha) {
            $anios[(int) $cosecha['anio']] = true;
        }
    }
    $lista = array_keys($anios);
    rsort($lista);

    return $lista;
}

function anioCalendarioDeFecha(string $fecha): int
{
    $ts = strtotime(substr($fecha, 0, 10));

    return $ts !== false ? (int) date('Y', $ts) : (int) date('Y');
}

/** Año contable de una venta conjunta (calendario en plan básico). */
function anioContableDeVentaComun(array $liquidacion): int
{
    if (esPlanBasico()) {
        return anioCalendarioDeFecha((string) $liquidacion['fecha']);
    }

    return (int) ($liquidacion['anio'] ?? 0);
}

/** @return list<int> */
function ejerciciosFormularioUsuario(string $usuarioId): array
{
    $anios = [];
    if (esPlanBasico()) {
        $actual = (int) date('Y');
        for ($a = $actual; $a >= $actual - 15; $a--) {
            $anios[$a] = true;
        }
        foreach (liquidacionesComunesVisiblesParaUsuario($usuarioId) as $venta) {
            $anios[anioContableDeVentaComun($venta)] = true;
        }
    } else {
        foreach (ejerciciosConCosechaParaUsuario($usuarioId) as $anio) {
            $anios[$anio] = true;
        }
    }
    $lista = array_keys($anios);
    rsort($lista, SORT_NUMERIC);

    return $lista;
}

/** @param list<string> $olivarIds */
function guardarOlivaresDeLiquidacionComun(string $liquidacionId, array $olivarIds): void
{
    $bd = obtenerConexion();
    $bd->prepare('DELETE FROM liquidacion_olivares WHERE liquidacion_id = ?')->execute([$liquidacionId]);
    $stmt = $bd->prepare(
        'INSERT INTO liquidacion_olivares (liquidacion_id, explotacion_id) VALUES (?, ?)',
    );
    foreach ($olivarIds as $olivarId) {
        $stmt->execute([$liquidacionId, $olivarId]);
    }
}

/**
 * @param array{anio: int, kilos: ?float, precioPorKilo: ?float, importeTotal: float, fecha: string, notas?: ?string, reparto?: string, olivarIds: list<string>, id?: string} $liquidacion
 */
function guardarLiquidacionComun(array $liquidacion, string $usuarioId): void
{
    $liquidacion['olivarIds'] = olivaresConjuntoSegunPlan($usuarioId, $liquidacion['olivarIds']);
    if (esPlanBasico()) {
        $liquidacion['reparto'] = 'olivas';
        $liquidacion['anio'] = anioCalendarioDeFecha((string) $liquidacion['fecha']);
        $liquidacion['kilos'] = null;
        $liquidacion['precioPorKilo'] = null;
    }
    validarOlivaresParaVentaComun($usuarioId, $liquidacion['olivarIds']);
    $anio = (int) $liquidacion['anio'];
    $kilosVenta = $liquidacion['kilos'] ?? null;
    $reparto = normalizarRepartoVentaComun($liquidacion['reparto'] ?? 'olivas');

    if (!esPlanBasico() && $kilosVenta !== null && $kilosVenta > 0) {
        if (kilosCosechaPoolEjercicio($anio, $liquidacion['olivarIds']) <= 0) {
            throw new RuntimeException('No hay cosecha registrada para ese ejercicio en los olivares elegidos.');
        }

        $excluir = !empty($liquidacion['id']) ? (string) $liquidacion['id'] : null;
        $disponibles = kilosDisponiblesVentaComun($anio, $liquidacion['olivarIds'], $excluir);
        if ($kilosVenta > $disponibles + 0.001) {
            throw new RuntimeException(sprintf(
                'Solo quedan %s kg por liquidar en el ejercicio %d (liquidación conjunta).',
                number_format($disponibles, 0, ',', '.'),
                $anio,
            ));
        }
    }

    $bd = obtenerConexion();
    if (!empty($liquidacion['id'])) {
        $existente = buscarLiquidacionComun((string) $liquidacion['id'], $usuarioId);
        if ($existente === null) {
            throw new RuntimeException('Liquidación conjunta no encontrada.');
        }
        $bd->prepare(
            'UPDATE liquidaciones SET anio = ?, kilos = ?, precio_por_kilo = ?, importe_total = ?, fecha = ?, notas = ?, reparto = ?
             WHERE id = ? AND explotacion_id IS NULL',
        )->execute([
            $anio,
            $liquidacion['kilos'],
            $liquidacion['precioPorKilo'],
            $liquidacion['importeTotal'],
            $liquidacion['fecha'],
            $liquidacion['notas'] ?? null,
            $reparto,
            $liquidacion['id'],
        ]);
        guardarOlivaresDeLiquidacionComun((string) $liquidacion['id'], $liquidacion['olivarIds']);

        return;
    }

    $id = generarId();
    $bd->prepare(
        'INSERT INTO liquidaciones (id, explotacion_id, cosecha_id, anio, kilos, precio_por_kilo, importe_total, fecha, notas, reparto)
         VALUES (?, NULL, NULL, ?, ?, ?, ?, ?, ?, ?)',
    )->execute([
        $id,
        $anio,
        $liquidacion['kilos'],
        $liquidacion['precioPorKilo'],
        $liquidacion['importeTotal'],
        $liquidacion['fecha'],
        $liquidacion['notas'] ?? null,
        $reparto,
    ]);
    guardarOlivaresDeLiquidacionComun($id, $liquidacion['olivarIds']);
}

function borrarLiquidacionComun(string $id, string $usuarioId): bool
{
    if (buscarLiquidacionComun($id, $usuarioId) === null) {
        return false;
    }
    $bd = obtenerConexion();
    $stmt = $bd->prepare('DELETE FROM liquidaciones WHERE id = ? AND explotacion_id IS NULL');
    $stmt->execute([$id]);

    return $stmt->rowCount() > 0;
}

/** @return array{gastos: array, cosechas: array, liquidaciones: array, valoresCatastrales: array, subvenciones: array} */
function leerAlmacenDe(string $explotacionId): array
{
    $bd = obtenerConexion();

    $stmtGastos = $bd->prepare(
        'SELECT * FROM gastos WHERE explotacion_id = ? ORDER BY fecha DESC',
    );
    $stmtGastos->execute([$explotacionId]);
    $gastos = array_map('filaAGasto', $stmtGastos->fetchAll());
    $gastos = array_merge($gastos, partesGastosComunesEnOlivar($explotacionId));
    usort(
        $gastos,
        fn ($a, $b) => strcmp((string) $b['fecha'], (string) $a['fecha']),
    );

    $stmtSubvenciones = $bd->prepare(
        'SELECT * FROM subvenciones WHERE explotacion_id = ? ORDER BY fecha DESC',
    );
    $stmtSubvenciones->execute([$explotacionId]);
    $subvenciones = array_map('filaASubvencion', $stmtSubvenciones->fetchAll());
    $subvenciones = array_merge($subvenciones, partesSubvencionesComunesEnOlivar($explotacionId));
    usort(
        $subvenciones,
        fn ($a, $b) => strcmp((string) $b['fecha'], (string) $a['fecha']),
    );

    $cosechas = cosechasDeExplotacion($explotacionId);

    $stmtCatastro = $bd->prepare(
        'SELECT * FROM valores_catastrales WHERE explotacion_id = ? ORDER BY anio DESC',
    );
    $stmtCatastro->execute([$explotacionId]);
    $valoresCatastrales = adjuntarPartesValoresCatastrales($stmtCatastro->fetchAll());

    $stmtLiq = $bd->prepare(
        'SELECT * FROM liquidaciones WHERE explotacion_id = ? ORDER BY fecha DESC',
    );
    $stmtLiq->execute([$explotacionId]);
    $liquidaciones = array_map('filaALiquidacion', $stmtLiq->fetchAll());
    $liquidaciones = array_merge($liquidaciones, partesLiquidacionesComunesEnOlivar($explotacionId));
    usort(
        $liquidaciones,
        fn ($a, $b) => strcmp((string) $b['fecha'], (string) $a['fecha']),
    );

    return [
        'gastos' => $gastos,
        'subvenciones' => $subvenciones,
        'cosechas' => $cosechas,
        'liquidaciones' => $liquidaciones,
        'valoresCatastrales' => $valoresCatastrales,
    ];
}

function leerAlmacen(): array
{
    return leerAlmacenDe(idExplotacionActiva());
}

function añadirGasto(array $gasto): array
{
    $explotacionId = idExplotacionActiva();
    $bd = obtenerConexion();
    $bd->prepare(
        'INSERT INTO gastos (id, explotacion_id, descripcion, importe, fecha, categoria, notas, pagado_por_usuario_id, pago_cada_uno)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
    )->execute([
        $gasto['id'],
        $explotacionId,
        $gasto['descripcion'],
        $gasto['importe'],
        $gasto['fecha'],
        $gasto['categoria'] ?? null,
        $gasto['notas'] ?? null,
        $gasto['pagadoPorUsuarioId'] ?? null,
        !empty($gasto['pagoCadaUno']) ? 1 : 0,
    ]);

    return $gasto;
}

function actualizarGasto(array $gasto): bool
{
    $explotacionId = idExplotacionActiva();
    $bd = obtenerConexion();
    $stmt = $bd->prepare(
        'UPDATE gastos SET descripcion = ?, importe = ?, fecha = ?, categoria = ?, notas = ?, pagado_por_usuario_id = ?, pago_cada_uno = ?
         WHERE id = ? AND explotacion_id = ?',
    );
    $stmt->execute([
        $gasto['descripcion'],
        $gasto['importe'],
        $gasto['fecha'],
        $gasto['categoria'] ?? null,
        $gasto['notas'] ?? null,
        $gasto['pagadoPorUsuarioId'] ?? null,
        !empty($gasto['pagoCadaUno']) ? 1 : 0,
        $gasto['id'],
        $explotacionId,
    ]);

    return $stmt->rowCount() > 0;
}

function borrarGasto(string $id): bool
{
    eliminarPdfGasto($id);
    $bd = obtenerConexion();
    $stmt = $bd->prepare('DELETE FROM gastos WHERE id = ? AND explotacion_id = ?');
    $stmt->execute([$id, idExplotacionActiva()]);

    return $stmt->rowCount() > 0;
}

function filaASubvencion(array $fila, array $olivarIds = []): array
{
    $esComun = ($fila['explotacion_id'] ?? null) === null || ($fila['explotacion_id'] ?? '') === '';

    return [
        'id' => $fila['id'],
        'descripcion' => $fila['descripcion'],
        'importe' => (float) $fila['importe'],
        'fecha' => $fila['fecha'],
        'notas' => $fila['notas'],
        'archivoPdf' => !empty($fila['archivo_pdf']) ? (string) $fila['archivo_pdf'] : null,
        'esComun' => $esComun,
        'olivarIds' => $olivarIds,
        'importeTotalComun' => $esComun ? (float) $fila['importe'] : null,
    ];
}

function añadirSubvencion(array $subvencion): array
{
    $explotacionId = idExplotacionActiva();
    $bd = obtenerConexion();
    $bd->prepare(
        'INSERT INTO subvenciones (id, explotacion_id, descripcion, importe, fecha, notas)
         VALUES (?, ?, ?, ?, ?, ?)',
    )->execute([
        $subvencion['id'],
        $explotacionId,
        $subvencion['descripcion'],
        $subvencion['importe'],
        $subvencion['fecha'],
        $subvencion['notas'] ?? null,
    ]);

    return $subvencion;
}

function actualizarSubvencion(array $subvencion): bool
{
    $explotacionId = idExplotacionActiva();
    $bd = obtenerConexion();
    $stmt = $bd->prepare(
        'UPDATE subvenciones SET descripcion = ?, importe = ?, fecha = ?, notas = ?
         WHERE id = ? AND explotacion_id = ?',
    );
    $stmt->execute([
        $subvencion['descripcion'],
        $subvencion['importe'],
        $subvencion['fecha'],
        $subvencion['notas'] ?? null,
        $subvencion['id'],
        $explotacionId,
    ]);

    return $stmt->rowCount() > 0;
}

function borrarSubvencion(string $id): bool
{
    eliminarPdfSubvencion($id);
    $bd = obtenerConexion();
    $stmt = $bd->prepare('DELETE FROM subvenciones WHERE id = ? AND explotacion_id = ?');
    $stmt->execute([$id, idExplotacionActiva()]);

    return $stmt->rowCount() > 0;
}

/** @param list<string> $olivarIds */
function guardarOlivaresDeSubvencionComun(string $subvencionId, array $olivarIds): void
{
    $bd = obtenerConexion();
    $bd->prepare('DELETE FROM subvencion_olivares WHERE subvencion_id = ?')->execute([$subvencionId]);
    $stmt = $bd->prepare(
        'INSERT INTO subvencion_olivares (subvencion_id, explotacion_id) VALUES (?, ?)',
    );
    foreach ($olivarIds as $olivarId) {
        $stmt->execute([$subvencionId, $olivarId]);
    }
}

/**
 * @param array{descripcion: string, importe: float, fecha: string, notas?: ?string, olivarIds: list<string>, id?: string} $subvencion
 */
function guardarSubvencionComun(array $subvencion, string $usuarioId): string
{
    $subvencion['olivarIds'] = olivaresConjuntoSegunPlan($usuarioId, $subvencion['olivarIds']);
    if (esPlanBasico()) {
        $subvencion['descripcion'] = 'Subvención';
    }
    validarOlivaresParaSubvencionComun($usuarioId, $subvencion['olivarIds']);
    $bd = obtenerConexion();

    if (!empty($subvencion['id'])) {
        $existente = buscarSubvencionComun((string) $subvencion['id'], $usuarioId);
        if ($existente !== null) {
            $bd->prepare(
                'UPDATE subvenciones SET descripcion = ?, importe = ?, fecha = ?, notas = ?
                 WHERE id = ? AND explotacion_id IS NULL',
            )->execute([
                $subvencion['descripcion'],
                $subvencion['importe'],
                $subvencion['fecha'],
                $subvencion['notas'] ?? null,
                $subvencion['id'],
            ]);
            guardarOlivaresDeSubvencionComun((string) $subvencion['id'], $subvencion['olivarIds']);

            return (string) $subvencion['id'];
        }
    }

    $id = generarId();
    $bd->prepare(
        'INSERT INTO subvenciones (id, explotacion_id, descripcion, importe, fecha, notas)
         VALUES (?, NULL, ?, ?, ?, ?)',
    )->execute([
        $id,
        $subvencion['descripcion'],
        $subvencion['importe'],
        $subvencion['fecha'],
        $subvencion['notas'] ?? null,
    ]);
    guardarOlivaresDeSubvencionComun($id, $subvencion['olivarIds']);

    return $id;
}

function borrarSubvencionComun(string $id, string $usuarioId): bool
{
    if (buscarSubvencionComun($id, $usuarioId) === null) {
        return false;
    }
    eliminarPdfSubvencion($id);
    $bd = obtenerConexion();
    $stmt = $bd->prepare('DELETE FROM subvenciones WHERE id = ? AND explotacion_id IS NULL');
    $stmt->execute([$id]);

    return $stmt->rowCount() > 0;
}

function buscarSubvencion(string $id, ?array $almacen = null): ?array
{
    if ($almacen !== null) {
        foreach ($almacen['subvenciones'] as $subvencion) {
            if ($subvencion['id'] === $id) {
                return $subvencion;
            }
        }

        return null;
    }

    $bd = obtenerConexion();
    $stmt = $bd->prepare(
        'SELECT * FROM subvenciones WHERE id = ? AND explotacion_id = ?',
    );
    $stmt->execute([$id, idExplotacionActiva()]);
    $fila = $stmt->fetch();

    return $fila ? filaASubvencion($fila) : null;
}

function directorioSubvencionesPdf(): string
{
    $dir = __DIR__ . '/datos/subvenciones';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    return $dir;
}

function rutaAbsolutaPdfSubvencion(string $subvencionId): string
{
    return directorioSubvencionesPdf() . '/' . $subvencionId . '.pdf';
}

function guardarPdfSubvencion(string $subvencionId, array $archivo): void
{
    $error = (int) ($archivo['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error === UPLOAD_ERR_NO_FILE) {
        return;
    }
    if ($error !== UPLOAD_ERR_OK) {
        throw new RuntimeException('No se pudo subir el PDF.');
    }

    $maxBytes = 10 * 1024 * 1024;
    if ((int) ($archivo['size'] ?? 0) > $maxBytes) {
        throw new RuntimeException('El PDF no puede superar 10 MB.');
    }

    $tmp = (string) ($archivo['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        throw new RuntimeException('No se pudo subir el PDF.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmp);
    if ($mime !== 'application/pdf') {
        throw new RuntimeException('Solo se permiten archivos PDF.');
    }

    $nombreOriginal = basename((string) ($archivo['name'] ?? 'subvencion.pdf'));
    $nombreOriginal = preg_replace('/[^\w.\- ]/u', '_', $nombreOriginal) ?: 'subvencion.pdf';
    if (mb_strlen($nombreOriginal) > 200) {
        $nombreOriginal = mb_substr($nombreOriginal, 0, 200);
    }

    $destino = rutaAbsolutaPdfSubvencion($subvencionId);
    if (!move_uploaded_file($tmp, $destino)) {
        throw new RuntimeException('No se pudo guardar el PDF.');
    }

    $bd = obtenerConexion();
    $bd->prepare('UPDATE subvenciones SET archivo_pdf = ? WHERE id = ?')->execute([$nombreOriginal, $subvencionId]);
}

function eliminarPdfSubvencion(string $subvencionId): void
{
    $ruta = rutaAbsolutaPdfSubvencion($subvencionId);
    if (is_file($ruta)) {
        unlink($ruta);
    }

    $bd = obtenerConexion();
    $bd->prepare('UPDATE subvenciones SET archivo_pdf = NULL WHERE id = ?')->execute([$subvencionId]);
}

function procesarPdfSubvencionDesdePost(string $subvencionId): void
{
    if (!empty($_POST['quitar_pdf'])) {
        eliminarPdfSubvencion($subvencionId);

        return;
    }

    if (!empty($_FILES['pdf']['tmp_name'])) {
        guardarPdfSubvencion($subvencionId, $_FILES['pdf']);
    }
}

function usuarioPuedeVerPdfSubvencion(string $subvencionId, string $usuarioId): bool
{
    $bd = obtenerConexion();
    $stmt = $bd->prepare('SELECT explotacion_id, archivo_pdf FROM subvenciones WHERE id = ?');
    $stmt->execute([$subvencionId]);
    $fila = $stmt->fetch();
    if (!$fila || empty($fila['archivo_pdf'])) {
        return false;
    }

    if (($fila['explotacion_id'] ?? null) !== null && $fila['explotacion_id'] !== '') {
        return usuarioTieneAccesoOlivar($usuarioId, (string) $fila['explotacion_id']);
    }

    return buscarSubvencionComun($subvencionId, $usuarioId) !== null;
}

function servirPdfSubvencion(string $subvencionId): void
{
    if (!preg_match('/^[a-f0-9]{32}$/', $subvencionId)) {
        http_response_code(404);
        exit;
    }

    $usuarioId = (string) ($_SESSION['usuario_id'] ?? '');
    if ($usuarioId === '' || !usuarioPuedeVerPdfSubvencion($subvencionId, $usuarioId)) {
        http_response_code(403);
        exit;
    }

    $bd = obtenerConexion();
    $stmt = $bd->prepare('SELECT archivo_pdf FROM subvenciones WHERE id = ?');
    $stmt->execute([$subvencionId]);
    $fila = $stmt->fetch();
    if (!$fila || empty($fila['archivo_pdf'])) {
        http_response_code(404);
        exit;
    }

    $ruta = rutaAbsolutaPdfSubvencion($subvencionId);
    if (!is_readable($ruta)) {
        http_response_code(404);
        exit;
    }

    $nombre = (string) $fila['archivo_pdf'];
    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="' . str_replace('"', '', $nombre) . '"');
    header('Content-Length: ' . (string) filesize($ruta));
    readfile($ruta);
    exit;
}

/** @param list<string> $olivarIds */
function guardarOlivaresDeGastoComun(string $gastoId, array $olivarIds): void
{
    $bd = obtenerConexion();
    $bd->prepare('DELETE FROM gasto_olivares WHERE gasto_id = ?')->execute([$gastoId]);
    $stmt = $bd->prepare(
        'INSERT INTO gasto_olivares (gasto_id, explotacion_id) VALUES (?, ?)',
    );
    foreach ($olivarIds as $olivarId) {
        $stmt->execute([$gastoId, $olivarId]);
    }
}

/**
 * @param array{descripcion: string, importe: float, fecha: string, categoria?: ?string, notas?: ?string, pagadoPorUsuarioId?: ?string, reparto: string, olivarIds: list<string>, id?: string} $gasto
 */
function guardarGastoComun(array $gasto, string $usuarioId): string
{
    $gasto['olivarIds'] = olivaresConjuntoSegunPlan($usuarioId, $gasto['olivarIds']);
    if (esPlanBasico()) {
        $gasto['reparto'] = 'olivas';
        $gasto['pagoCadaUno'] = true;
        $gasto['pagadoPorUsuarioId'] = null;
        $gasto['categoria'] = null;
    }
    validarOlivaresParaGastoComun($usuarioId, $gasto['olivarIds']);
    $reparto = normalizarRepartoGastoComun($gasto['reparto']);
    $bd = obtenerConexion();

    if (!empty($gasto['id'])) {
        $existente = buscarGastoComun((string) $gasto['id'], $usuarioId);
        if ($existente !== null) {
            $bd->prepare(
                'UPDATE gastos SET descripcion = ?, importe = ?, fecha = ?, categoria = ?, notas = ?, pagado_por_usuario_id = ?, pago_cada_uno = ?, reparto = ?
                 WHERE id = ? AND explotacion_id IS NULL',
            )->execute([
                $gasto['descripcion'],
                $gasto['importe'],
                $gasto['fecha'],
                $gasto['categoria'] ?? null,
                $gasto['notas'] ?? null,
                $gasto['pagadoPorUsuarioId'] ?? null,
                !empty($gasto['pagoCadaUno']) ? 1 : 0,
                $reparto,
                $gasto['id'],
            ]);
            guardarOlivaresDeGastoComun((string) $gasto['id'], $gasto['olivarIds']);

            return (string) $gasto['id'];
        }
    }

    $id = generarId();
    $bd->prepare(
        'INSERT INTO gastos (id, explotacion_id, descripcion, importe, fecha, categoria, notas, pagado_por_usuario_id, pago_cada_uno, reparto)
         VALUES (?, NULL, ?, ?, ?, ?, ?, ?, ?, ?)',
    )->execute([
        $id,
        $gasto['descripcion'],
        $gasto['importe'],
        $gasto['fecha'],
        $gasto['categoria'] ?? null,
        $gasto['notas'] ?? null,
        $gasto['pagadoPorUsuarioId'] ?? null,
        !empty($gasto['pagoCadaUno']) ? 1 : 0,
        $reparto,
    ]);
    guardarOlivaresDeGastoComun($id, $gasto['olivarIds']);

    return $id;
}

function borrarGastoComun(string $id, string $usuarioId): bool
{
    if (buscarGastoComun($id, $usuarioId) === null) {
        return false;
    }
    eliminarPdfGasto($id);
    $bd = obtenerConexion();
    $stmt = $bd->prepare('DELETE FROM gastos WHERE id = ? AND explotacion_id IS NULL');
    $stmt->execute([$id]);

    return $stmt->rowCount() > 0;
}

/** @param list<string> $olivarIds */
function validarOlivaresParaCosechaComun(string $usuarioId, array $olivarIds): void
{
    if (count($olivarIds) < minimoOlivaresConjunto()) {
        throw new RuntimeException(
            esPlanBasico()
                ? 'Necesitas al menos un olivar asignado.'
                : 'Marca al menos dos olivares para una cosecha conjunta.',
        );
    }
    foreach ($olivarIds as $olivarId) {
        if (!usuarioTieneAccesoOlivar($usuarioId, $olivarId)) {
            throw new RuntimeException('No tienes acceso a uno de los olivares seleccionados.');
        }
    }
}

/**
 * @param list<string> $olivarIds
 * @return array<string, ?float>
 */
function repartirValorCosechaComun(?float $total, string $reparto, array $olivarIds): array
{
    $partes = [];
    foreach ($olivarIds as $olivarId) {
        $partes[$olivarId] = null;
    }

    if ($total === null) {
        return $partes;
    }

    $reparto = normalizarRepartoCosechaComun($reparto);
    $n = count($olivarIds);
    if ($n === 0) {
        return $partes;
    }

    if ($reparto === 'igual') {
        $cada = round($total / $n, 2);
        $asignado = 0.0;
        foreach ($olivarIds as $i => $olivarId) {
            if ($i === $n - 1) {
                $partes[$olivarId] = round($total - $asignado, 2);
            } else {
                $partes[$olivarId] = $cada;
                $asignado += $cada;
            }
        }

        return $partes;
    }

    $olivasPorOlivar = [];
    $sumaOlivas = 0;
    foreach ($olivarIds as $olivarId) {
        $olivas = numOlivasDeExplotacion($olivarId);
        $olivasPorOlivar[$olivarId] = $olivas;
        $sumaOlivas += $olivas;
    }

    if ($sumaOlivas <= 0) {
        return repartirValorCosechaComun($total, 'igual', $olivarIds);
    }

    $asignado = 0.0;
    $ultimo = $olivarIds[$n - 1];
    foreach ($olivarIds as $olivarId) {
        if ($olivarId === $ultimo) {
            $partes[$olivarId] = round($total - $asignado, 2);
            continue;
        }
        $parte = round($total * ($olivasPorOlivar[$olivarId] / $sumaOlivas), 2);
        $partes[$olivarId] = $parte;
        $asignado += $parte;
    }

    return $partes;
}

function comprobarCosechaAnioLibre(string $olivarId, int $anio, ?string $excluirGrupoId = null): void
{
    $conflicto = cosechaExistenteEnOlivar($olivarId, $anio);
    if ($conflicto === null) {
        return;
    }

    $grupoExistente = $conflicto['grupoComunId'];
    if ($grupoExistente === null) {
        return;
    }

    if ($excluirGrupoId !== null && $excluirGrupoId !== '' && $grupoExistente === $excluirGrupoId) {
        return;
    }

    $nombreOlivar = etiquetaOlivarDesdeId($olivarId);
    throw new RuntimeException(
        'Ya existe otra cosecha conjunta para el año ' . $anio . ' en «' . $nombreOlivar . '».',
    );
}

/** @return array{id: string, grupoComunId: ?string}|null */
function cosechaExistenteEnOlivar(string $olivarId, int $anio): ?array
{
    $bd = obtenerConexion();
    $stmt = $bd->prepare(
        'SELECT id, grupo_comun_id FROM cosechas WHERE explotacion_id = ? AND anio = ?',
    );
    $stmt->execute([$olivarId, $anio]);
    $fila = $stmt->fetch();
    if (!$fila) {
        return null;
    }

    return [
        'id' => (string) $fila['id'],
        'grupoComunId' => !empty($fila['grupo_comun_id']) ? (string) $fila['grupo_comun_id'] : null,
    ];
}

function etiquetaOlivarDesdeId(string $olivarId): string
{
    $bd = obtenerConexion();
    $stmt = $bd->prepare('SELECT nombre, mote FROM explotaciones WHERE id = ?');
    $stmt->execute([$olivarId]);
    $fila = $stmt->fetch();
    if (!$fila) {
        return $olivarId;
    }

    return etiquetaOlivarLista((string) $fila['nombre'], $fila['mote'] ?? null);
}

/** @param list<string> $olivarIds */
function grupoComunCosechaEnOlivares(array $olivarIds, int $anio): ?string
{
    if ($olivarIds === []) {
        return null;
    }

    $grupos = [];
    foreach ($olivarIds as $olivarId) {
        $existente = cosechaExistenteEnOlivar($olivarId, $anio);
        if ($existente === null || $existente['grupoComunId'] === null) {
            continue;
        }
        $grupos[$existente['grupoComunId']] = true;
    }

    if ($grupos === []) {
        return null;
    }

    if (count($grupos) > 1) {
        throw new RuntimeException(
            'Los olivares seleccionados ya pertenecen a cosechas conjuntas distintas para el año ' . $anio . '.',
        );
    }

    return (string) array_key_first($grupos);
}

function exigirPuedeBorrarCosechaOlivar(string $cosechaId, string $olivarId): void
{
    $bd = obtenerConexion();

    $stmt = $bd->prepare(
        'SELECT 1 FROM liquidaciones WHERE cosecha_id = ? AND explotacion_id = ?',
    );
    $stmt->execute([$cosechaId, $olivarId]);
    if ($stmt->fetch()) {
        throw new RuntimeException('No se puede borrar: tiene liquidaciones asociadas.');
    }

    $stmt = $bd->prepare(
        'SELECT anio FROM cosechas WHERE id = ? AND explotacion_id = ?',
    );
    $stmt->execute([$cosechaId, $olivarId]);
    $anio = $stmt->fetchColumn();
    if ($anio === false) {
        return;
    }

    $stmt = $bd->prepare(
        'SELECT 1 FROM liquidaciones l
         INNER JOIN liquidacion_olivares lo ON lo.liquidacion_id = l.id
         WHERE l.explotacion_id IS NULL AND l.anio = ? AND lo.explotacion_id = ?',
    );
    $stmt->execute([(int) $anio, $olivarId]);
    if ($stmt->fetch()) {
        throw new RuntimeException('No se puede borrar: hay liquidaciones conjuntas de ese ejercicio.');
    }
}

/** @return list<array> */
function cosechasComunesVisiblesParaUsuario(string $usuarioId): array
{
    $bd = obtenerConexion();
    $stmt = $bd->prepare(
        'SELECT c.*
         FROM cosechas c
         INNER JOIN usuario_explotacion ue ON ue.explotacion_id = c.explotacion_id
         WHERE c.grupo_comun_id IS NOT NULL AND ue.usuario_id = ?
         ORDER BY c.anio DESC, c.fecha_registro DESC',
    );
    $stmt->execute([$usuarioId]);

    $grupos = [];
    foreach ($stmt->fetchAll() as $fila) {
        $grupoId = (string) $fila['grupo_comun_id'];
        if (!isset($grupos[$grupoId])) {
            $grupos[$grupoId] = [
                'id' => $grupoId,
                'anio' => (int) $fila['anio'],
                'fechaRegistro' => (string) $fila['fecha_registro'],
                'notas' => $fila['notas'],
                'reparto' => normalizarRepartoCosechaComun((string) ($fila['reparto'] ?? 'olivas')),
                'olivarIds' => [],
                'partes' => [],
            ];
        }
        $olivarId = (string) $fila['explotacion_id'];
        $grupos[$grupoId]['olivarIds'][] = $olivarId;
        $grupos[$grupoId]['partes'][$olivarId] = [
            'cosechaId' => (string) $fila['id'],
            'kilos' => isset($fila['kilos']) && $fila['kilos'] !== null ? (float) $fila['kilos'] : null,
            'litrosAceite' => isset($fila['litros_aceite']) && $fila['litros_aceite'] !== null
                ? (float) $fila['litros_aceite']
                : null,
        ];
    }

    $resultado = [];
    foreach ($grupos as $grupo) {
        sort($grupo['olivarIds']);
        $kilosTotal = null;
        $litrosTotal = null;
        $hayKilos = false;
        $hayLitros = false;
        foreach ($grupo['partes'] as $parte) {
            if ($parte['kilos'] !== null) {
                $hayKilos = true;
                $kilosTotal = ($kilosTotal ?? 0.0) + $parte['kilos'];
            }
            if ($parte['litrosAceite'] !== null) {
                $hayLitros = true;
                $litrosTotal = ($litrosTotal ?? 0.0) + $parte['litrosAceite'];
            }
        }
        $grupo['kilosTotal'] = $hayKilos ? $kilosTotal : null;
        $grupo['litrosAceiteTotal'] = $hayLitros ? $litrosTotal : null;
        $resultado[] = $grupo;
    }

    usort(
        $resultado,
        fn ($a, $b) => ($b['anio'] <=> $a['anio']) ?: strcmp($b['fechaRegistro'], $a['fechaRegistro']),
    );

    return $resultado;
}

function buscarCosechaComun(string $grupoId, string $usuarioId): ?array
{
    foreach (cosechasComunesVisiblesParaUsuario($usuarioId) as $grupo) {
        if ($grupo['id'] === $grupoId) {
            return $grupo;
        }
    }

    return null;
}

/**
 * @param array{
 *     anio: int,
 *     fechaRegistro: string,
 *     kilos?: ?float,
 *     litrosAceite?: ?float,
 *     notas?: ?string,
 *     reparto: string,
 *     olivarIds: list<string>,
 *     id?: string
 * } $cosecha
 */
function guardarCosechaComun(array $cosecha, string $usuarioId): string
{
    $cosecha['olivarIds'] = olivaresConjuntoSegunPlan($usuarioId, $cosecha['olivarIds']);
    if (esPlanBasico()) {
        $cosecha['reparto'] = 'olivas';
        $cosecha['kilos'] = null;
        $cosecha['litrosAceite'] = null;
    }
    validarOlivaresParaCosechaComun($usuarioId, $cosecha['olivarIds']);

    $anio = (int) $cosecha['anio'];
    $fechaRegistro = (string) $cosecha['fechaRegistro'];
    $notas = $cosecha['notas'] ?? null;
    $reparto = normalizarRepartoCosechaComun($cosecha['reparto'] ?? 'olivas');
    $olivarIds = array_values(array_unique($cosecha['olivarIds']));
    sort($olivarIds);

    $kilosPartes = repartirValorCosechaComun($cosecha['kilos'] ?? null, $reparto, $olivarIds);
    $litrosPartes = repartirValorCosechaComun($cosecha['litrosAceite'] ?? null, $reparto, $olivarIds);

    if (!empty($cosecha['id'])) {
        $grupoId = (string) $cosecha['id'];
        if (buscarCosechaComun($grupoId, $usuarioId) === null) {
            throw new RuntimeException('Cosecha conjunta no encontrada.');
        }
    } else {
        $grupoExistente = grupoComunCosechaEnOlivares($olivarIds, $anio);
        $grupoId = $grupoExistente ?? generarId();
    }

    foreach ($olivarIds as $olivarId) {
        comprobarCosechaAnioLibre($olivarId, $anio, $grupoId);
    }

    $bd = obtenerConexion();
    $bd->beginTransaction();

    try {
        $existentesPorOlivar = [];
        $stmt = $bd->prepare('SELECT id, explotacion_id FROM cosechas WHERE grupo_comun_id = ?');
        $stmt->execute([$grupoId]);
        foreach ($stmt->fetchAll() as $fila) {
            $existentesPorOlivar[(string) $fila['explotacion_id']] = (string) $fila['id'];
        }

        foreach ($olivarIds as $olivarId) {
            if (isset($existentesPorOlivar[$olivarId])) {
                continue;
            }
            $sueltas = cosechaExistenteEnOlivar($olivarId, $anio);
            if ($sueltas !== null && $sueltas['grupoComunId'] === null) {
                $existentesPorOlivar[$olivarId] = $sueltas['id'];
            }
        }

        foreach ($existentesPorOlivar as $olivarId => $cosechaId) {
            if (!in_array($olivarId, $olivarIds, true)) {
                exigirPuedeBorrarCosechaOlivar($cosechaId, $olivarId);
                $bd->prepare('DELETE FROM cosechas WHERE id = ?')->execute([$cosechaId]);
            }
        }

        $insert = $bd->prepare(
            'INSERT INTO cosechas (id, explotacion_id, grupo_comun_id, anio, kilos, litros_aceite, fecha_registro, notas, reparto)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
        );
        $update = $bd->prepare(
            'UPDATE cosechas SET explotacion_id = ?, grupo_comun_id = ?, anio = ?, kilos = ?, litros_aceite = ?, fecha_registro = ?, notas = ?, reparto = ?
             WHERE id = ?',
        );
        $updateSinGrupo = $bd->prepare(
            'UPDATE cosechas SET anio = ?, kilos = ?, litros_aceite = ?, fecha_registro = ?, notas = ?, reparto = ?
             WHERE id = ?',
        );

        foreach ($olivarIds as $olivarId) {
            $kilos = $kilosPartes[$olivarId];
            $litros = $litrosPartes[$olivarId];
            if (isset($existentesPorOlivar[$olivarId])) {
                $cosechaId = $existentesPorOlivar[$olivarId];
                $yaEnGrupo = false;
                $stmtGrupo = $bd->prepare('SELECT grupo_comun_id FROM cosechas WHERE id = ?');
                $stmtGrupo->execute([$cosechaId]);
                $grupoActual = $stmtGrupo->fetchColumn();
                if ($grupoActual !== false && $grupoActual !== null && (string) $grupoActual === $grupoId) {
                    $yaEnGrupo = true;
                }

                if ($yaEnGrupo) {
                    $updateSinGrupo->execute([
                        $anio,
                        $kilos,
                        $litros,
                        $fechaRegistro,
                        $notas,
                        $reparto,
                        $cosechaId,
                    ]);
                } else {
                    $update->execute([
                        $olivarId,
                        $grupoId,
                        $anio,
                        $kilos,
                        $litros,
                        $fechaRegistro,
                        $notas,
                        $reparto,
                        $cosechaId,
                    ]);
                }
                continue;
            }

            $insert->execute([
                generarId(),
                $olivarId,
                $grupoId,
                $anio,
                $kilos,
                $litros,
                $fechaRegistro,
                $notas,
                $reparto,
            ]);
        }

        $bd->commit();
    } catch (Throwable $e) {
        $bd->rollBack();
        throw $e;
    }

    return $grupoId;
}

function borrarCosechaComun(string $grupoId, string $usuarioId): bool
{
    $grupo = buscarCosechaComun($grupoId, $usuarioId);
    if ($grupo === null) {
        return false;
    }

    foreach ($grupo['partes'] as $olivarId => $parte) {
        exigirPuedeBorrarCosechaOlivar($parte['cosechaId'], (string) $olivarId);
    }

    $bd = obtenerConexion();
    $stmt = $bd->prepare('DELETE FROM cosechas WHERE grupo_comun_id = ?');
    $stmt->execute([$grupoId]);

    return $stmt->rowCount() > 0;
}

function añadirCosecha(array $cosecha): array
{
    $explotacionId = idExplotacionActiva();
    $bd = obtenerConexion();

    $stmt = $bd->prepare('SELECT 1 FROM cosechas WHERE explotacion_id = ? AND anio = ?');
    $stmt->execute([$explotacionId, (int) $cosecha['anio']]);
    if ($stmt->fetch()) {
        throw new RuntimeException(
            'Ya existe una cosecha para el año ' . $cosecha['anio'],
        );
    }

    $bd->prepare(
        'INSERT INTO cosechas (id, explotacion_id, anio, kilos, litros_aceite, fecha_registro, notas)
         VALUES (?, ?, ?, ?, ?, ?, ?)',
    )->execute([
        $cosecha['id'],
        $explotacionId,
        (int) $cosecha['anio'],
        $cosecha['kilos'] ?? null,
        $cosecha['litrosAceite'] ?? null,
        $cosecha['fechaRegistro'],
        $cosecha['notas'] ?? null,
    ]);

    return $cosecha;
}

function actualizarCosecha(array $cosecha): bool
{
    $explotacionId = idExplotacionActiva();
    $bd = obtenerConexion();

    $stmt = $bd->prepare('SELECT grupo_comun_id FROM cosechas WHERE id = ? AND explotacion_id = ?');
    $stmt->execute([$cosecha['id'], $explotacionId]);
    $grupoComunId = $stmt->fetchColumn();
    if ($grupoComunId !== false && $grupoComunId !== null && $grupoComunId !== '') {
        throw new RuntimeException(
            'Esta cosecha forma parte de una cosecha conjunta. Edítala desde Cosechas conjuntas.',
        );
    }

    $stmt = $bd->prepare(
        'SELECT 1 FROM cosechas WHERE explotacion_id = ? AND anio = ? AND id != ?',
    );
    $stmt->execute([$explotacionId, (int) $cosecha['anio'], $cosecha['id']]);
    if ($stmt->fetch()) {
        throw new RuntimeException(
            'Ya existe una cosecha para el año ' . $cosecha['anio'],
        );
    }

    $stmt = $bd->prepare(
        'UPDATE cosechas SET anio = ?, kilos = ?, litros_aceite = ?, fecha_registro = ?, notas = ?
         WHERE id = ? AND explotacion_id = ?',
    );
    $stmt->execute([
        (int) $cosecha['anio'],
        $cosecha['kilos'] ?? null,
        $cosecha['litrosAceite'] ?? null,
        $cosecha['fechaRegistro'],
        $cosecha['notas'] ?? null,
        $cosecha['id'],
        $explotacionId,
    ]);

    return $stmt->rowCount() > 0;
}

function borrarCosecha(string $id): bool
{
    $explotacionId = idExplotacionActiva();
    $bd = obtenerConexion();

    $stmt = $bd->prepare('SELECT grupo_comun_id FROM cosechas WHERE id = ? AND explotacion_id = ?');
    $stmt->execute([$id, $explotacionId]);
    $grupoComunId = $stmt->fetchColumn();
    if ($grupoComunId !== false && $grupoComunId !== null && $grupoComunId !== '') {
        throw new RuntimeException(
            'Esta cosecha forma parte de una cosecha conjunta. Bórrala desde Cosechas conjuntas.',
        );
    }

    exigirPuedeBorrarCosechaOlivar($id, $explotacionId);

    $stmt = $bd->prepare('DELETE FROM cosechas WHERE id = ? AND explotacion_id = ?');
    $stmt->execute([$id, $explotacionId]);

    return $stmt->rowCount() > 0;
}

function añadirValorCatastral(array $registro, ?string $explotacionId = null): array
{
    $explotacionId = $explotacionId ?? idExplotacionActiva();
    $bd = obtenerConexion();

    $stmt = $bd->prepare(
        'SELECT 1 FROM valores_catastrales WHERE explotacion_id = ? AND anio = ?',
    );
    $stmt->execute([$explotacionId, (int) $registro['anio']]);
    if ($stmt->fetch()) {
        throw new RuntimeException(
            'Ya existe un valor catastral para el año ' . $registro['anio'],
        );
    }

    $bd->prepare(
        'INSERT INTO valores_catastrales (id, explotacion_id, anio, valor, notas)
         VALUES (?, ?, ?, ?, ?)',
    )->execute([
        $registro['id'],
        $explotacionId,
        (int) $registro['anio'],
        $registro['valor'],
        $registro['notas'] ?? null,
    ]);

    if (!empty($registro['partes'])) {
        guardarPartesValorCatastral((string) $registro['id'], $registro['partes']);
    }

    return $registro;
}

function actualizarValorCatastral(array $registro, ?string $explotacionId = null): bool
{
    $explotacionId = $explotacionId ?? idExplotacionActiva();
    $bd = obtenerConexion();

    $stmt = $bd->prepare(
        'SELECT 1 FROM valores_catastrales WHERE explotacion_id = ? AND anio = ? AND id != ?',
    );
    $stmt->execute([$explotacionId, (int) $registro['anio'], $registro['id']]);
    if ($stmt->fetch()) {
        throw new RuntimeException(
            'Ya existe un valor catastral para el año ' . $registro['anio'],
        );
    }

    $stmt = $bd->prepare(
        'UPDATE valores_catastrales SET anio = ?, valor = ?, notas = ?
         WHERE id = ? AND explotacion_id = ?',
    );
    $stmt->execute([
        (int) $registro['anio'],
        $registro['valor'],
        $registro['notas'] ?? null,
        $registro['id'],
        $explotacionId,
    ]);

    if (!empty($registro['partes'])) {
        guardarPartesValorCatastral((string) $registro['id'], $registro['partes']);
    }

    if ($stmt->rowCount() > 0) {
        return true;
    }

    $existe = $bd->prepare(
        'SELECT 1 FROM valores_catastrales WHERE id = ? AND explotacion_id = ?',
    );
    $existe->execute([$registro['id'], $explotacionId]);

    return (bool) $existe->fetch();
}

/** @param list<array{usuario_id: string, valor: float}> $partes */
function guardarPartesValorCatastral(string $valorCatastralId, array $partes): void
{
    $bd = obtenerConexion();
    $bd->prepare('DELETE FROM valores_catastrales_persona WHERE valor_catastral_id = ?')
        ->execute([$valorCatastralId]);

    $stmt = $bd->prepare(
        'INSERT INTO valores_catastrales_persona (valor_catastral_id, usuario_id, valor)
         VALUES (?, ?, ?)',
    );
    foreach ($partes as $parte) {
        if (empty($parte['usuario_id']) || (float) ($parte['valor'] ?? 0) <= 0) {
            continue;
        }
        $stmt->execute([
            $valorCatastralId,
            (string) $parte['usuario_id'],
            (float) $parte['valor'],
        ]);
    }
}

/**
 * @param list<array{id: string, nombre: string, participacion: float}> $miembros
 * @return list<array{usuario_id: string, valor: float}>
 */
function partesValorCatastralDesdePost(array $valoresPost, array $miembros, float $valorTotal): array
{
    $partes = [];
    foreach ($miembros as $miembro) {
        $usuarioId = (string) $miembro['id'];
        $raw = trim(str_replace(',', '.', (string) ($valoresPost[$usuarioId] ?? '')));
        if ($raw === '') {
            $valor = parteCorrespondiente($valorTotal, (float) $miembro['participacion']);
        } else {
            $valor = (float) $raw;
            if ($valor <= 0) {
                throw new RuntimeException(
                    'El valor de ' . $miembro['nombre'] . ' debe ser mayor que 0.',
                );
            }
        }
        $partes[] = [
            'usuario_id' => $usuarioId,
            'valor' => $valor,
        ];
    }

    return $partes;
}

function valorCatastralPersonalUltimo(array $almacen, string $usuarioId, float $participacion): ?array
{
    $ultimo = ultimoValorCatastral($almacen);
    if ($ultimo === null) {
        return null;
    }

    return [
        'anio' => (int) $ultimo['anio'],
        'valor' => valorCatastralParteEnRegistro($ultimo, $usuarioId, $participacion),
        'valorTotal' => (float) $ultimo['valor'],
    ];
}

function borrarValorCatastral(string $id, ?string $explotacionId = null): bool
{
    $explotacionId = $explotacionId ?? idExplotacionActiva();
    $bd = obtenerConexion();
    $stmt = $bd->prepare(
        'DELETE FROM valores_catastrales WHERE id = ? AND explotacion_id = ?',
    );
    $stmt->execute([$id, $explotacionId]);

    return $stmt->rowCount() > 0;
}

/** @return list<array{id: string, nombre: string, referenciaCatastral: ?string, valores: array, evolucion: array, ultimo: ?array, puntos: list<array{etiqueta: string, valor: float}>}> */
function olivaresDatosCatastro(string $usuarioId): array
{
    $resultado = [];
    foreach (explotacionesDelUsuario($usuarioId) as $olivar) {
        $almacen = leerAlmacenDe((string) $olivar['id']);
        $valores = $almacen['valoresCatastrales'];
        $evolucion = evolucionCatastroPorAnio($valores);
        $resultado[] = [
            'id' => (string) $olivar['id'],
            'nombre' => (string) $olivar['nombre'],
            'mote' => moteOlivarLimpio($olivar['mote'] ?? null),
            'referenciaCatastral' => ($olivar['referencia_catastral'] ?? null) !== null
                && trim((string) $olivar['referencia_catastral']) !== ''
                ? (string) $olivar['referencia_catastral']
                : null,
            'valores' => $valores,
            'evolucion' => $evolucion,
            'ultimo' => ultimoValorCatastral($almacen),
            'puntos' => array_map(
                fn (array $fila) => ['etiqueta' => (string) $fila['anio'], 'valor' => $fila['valor']],
                $evolucion,
            ),
        ];
    }

    return $resultado;
}

function buscarValorCatastralEnOlivar(string $explotacionId, string $id): ?array
{
    $almacen = leerAlmacenDe($explotacionId);

    return buscarValorCatastral($id, $almacen);
}

function añadirLiquidacion(array $liquidacion): array
{
    $explotacionId = idExplotacionActiva();
    $bd = obtenerConexion();

    $cosecha = buscarCosecha($liquidacion['cosechaId']);
    if ($cosecha === null) {
        throw new RuntimeException('Cosecha no encontrada');
    }

    $almacen = leerAlmacen();
    $yaLiquidados = 0.0;
    foreach ($almacen['liquidaciones'] as $l) {
        if ($l['cosechaId'] === $liquidacion['cosechaId']) {
            $yaLiquidados += (float) $l['kilos'];
        }
    }

    $kilosNuevos = $liquidacion['kilos'] ?? null;
    $topeKilos = $cosecha['kilos'] ?? null;
    if ($topeKilos !== null && $kilosNuevos !== null && $kilosNuevos > 0) {
        if ($yaLiquidados + (float) $kilosNuevos > (float) $topeKilos) {
            throw new RuntimeException(sprintf(
                'Solo quedan %.0f kg por liquidar de %d',
                max(0, (float) $topeKilos - $yaLiquidados),
                $cosecha['anio'],
            ));
        }
    }

    $importeTotal = $liquidacion['importeTotal'] ?? null;
    if ($importeTotal === null && $kilosNuevos !== null && ($liquidacion['precioPorKilo'] ?? null) !== null) {
        $importeTotal = round((float) $kilosNuevos * (float) $liquidacion['precioPorKilo'], 2);
    }

    $bd->prepare(
        'INSERT INTO liquidaciones (id, explotacion_id, cosecha_id, kilos, precio_por_kilo, importe_total, fecha, notas)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
    )->execute([
        $liquidacion['id'],
        $explotacionId,
        $liquidacion['cosechaId'],
        $kilosNuevos,
        $liquidacion['precioPorKilo'] ?? null,
        $importeTotal,
        $liquidacion['fecha'],
        $liquidacion['notas'] ?? null,
    ]);

    return $liquidacion;
}

function actualizarLiquidacion(array $liquidacion): bool
{
    $explotacionId = idExplotacionActiva();
    $cosecha = buscarCosecha($liquidacion['cosechaId']);
    if ($cosecha === null) {
        return false;
    }

    $almacen = leerAlmacen();
    $otras = 0.0;
    foreach ($almacen['liquidaciones'] as $l) {
        if (
            $l['cosechaId'] === $liquidacion['cosechaId']
            && $l['id'] !== $liquidacion['id']
        ) {
            $otras += (float) $l['kilos'];
        }
    }

    $topeKilos = $cosecha['kilos'] ?? null;
    $kilosNuevos = $liquidacion['kilos'] ?? null;
    if ($topeKilos !== null && $kilosNuevos !== null && $kilosNuevos > 0) {
        if ($otras + (float) $kilosNuevos > (float) $topeKilos) {
            throw new RuntimeException(sprintf(
                'Solo quedan %.0f kg por liquidar de %d',
                max(0, (float) $topeKilos - $otras),
                $cosecha['anio'],
            ));
        }
    }

    $importeTotal = $liquidacion['importeTotal'] ?? null;
    if ($importeTotal === null && $kilosNuevos !== null && ($liquidacion['precioPorKilo'] ?? null) !== null) {
        $importeTotal = round((float) $kilosNuevos * (float) $liquidacion['precioPorKilo'], 2);
    }

    $bd = obtenerConexion();
    $stmt = $bd->prepare(
        'UPDATE liquidaciones SET cosecha_id = ?, kilos = ?, precio_por_kilo = ?, importe_total = ?, fecha = ?, notas = ?
         WHERE id = ? AND explotacion_id = ?',
    );
    $stmt->execute([
        $liquidacion['cosechaId'],
        $kilosNuevos,
        $liquidacion['precioPorKilo'] ?? null,
        $importeTotal,
        $liquidacion['fecha'],
        $liquidacion['notas'] ?? null,
        $liquidacion['id'],
        $explotacionId,
    ]);

    return $stmt->rowCount() > 0;
}

function borrarLiquidacion(string $id): bool
{
    $bd = obtenerConexion();
    $stmt = $bd->prepare(
        'DELETE FROM liquidaciones WHERE id = ? AND explotacion_id = ?',
    );
    $stmt->execute([$id, idExplotacionActiva()]);

    return $stmt->rowCount() > 0;
}

function buscarGasto(string $id, ?array $almacen = null): ?array
{
    if ($almacen !== null) {
        foreach ($almacen['gastos'] as $gasto) {
            if ($gasto['id'] === $id || ($gasto['gastoComunId'] ?? '') === $id) {
                return !empty($gasto['esParteComun']) ? null : $gasto;
            }
        }

        return null;
    }

    $bd = obtenerConexion();
    $stmt = $bd->prepare(
        'SELECT * FROM gastos WHERE id = ? AND explotacion_id = ?',
    );
    $stmt->execute([$id, idExplotacionActiva()]);
    $fila = $stmt->fetch();

    return $fila ? filaAGasto($fila) : null;
}

function buscarCosecha(string $id, ?array $almacen = null): ?array
{
    if ($almacen !== null) {
        foreach ($almacen['cosechas'] as $cosecha) {
            if ($cosecha['id'] === $id) {
                return $cosecha;
            }
        }

        return null;
    }

    $bd = obtenerConexion();
    $stmt = $bd->prepare(
        'SELECT * FROM cosechas WHERE id = ? AND explotacion_id = ?',
    );
    $stmt->execute([$id, idExplotacionActiva()]);
    $fila = $stmt->fetch();

    return $fila ? filaACosecha($fila) : null;
}

function buscarValorCatastral(string $id, ?array $almacen = null): ?array
{
    if ($almacen !== null) {
        foreach ($almacen['valoresCatastrales'] as $registro) {
            if ($registro['id'] === $id) {
                return $registro;
            }
        }

        return null;
    }

    $bd = obtenerConexion();
    $stmt = $bd->prepare(
        'SELECT * FROM valores_catastrales WHERE id = ? AND explotacion_id = ?',
    );
    $stmt->execute([$id, idExplotacionActiva()]);
    $fila = $stmt->fetch();

    if (!$fila) {
        return null;
    }

    return adjuntarPartesValoresCatastrales([$fila])[0];
}

function valorCatastralParteEnRegistro(array $registro, string $usuarioId, float $participacion): float
{
    foreach ($registro['partes'] ?? [] as $parte) {
        if (($parte['usuarioId'] ?? '') === $usuarioId) {
            return (float) $parte['valor'];
        }
    }

    return parteCorrespondiente((float) $registro['valor'], $participacion);
}

/**
 * @param list<array{id: string, nombre: string, participacion: float}> $miembros
 * @return list<array{nombre: string, puntos: list<array{etiqueta: string, valor: float}>}>
 */
function seriesCatastroPorDueños(array $evolucionOlivar, array $miembros, array $almacen): array
{
    $series = [];
    foreach ($miembros as $miembro) {
        $puntos = [];
        foreach ($evolucionOlivar as $fila) {
            $registro = buscarValorCatastral((string) $fila['id'], $almacen) ?? $fila;
            $puntos[] = [
                'etiqueta' => (string) $fila['anio'],
                'valor' => valorCatastralParteEnRegistro(
                    $registro,
                    (string) $miembro['id'],
                    (float) $miembro['participacion'],
                ),
            ];
        }
        if (count($puntos) > 0) {
            $series[] = [
                'nombre' => (string) $miembro['nombre'],
                'puntos' => $puntos,
            ];
        }
    }

    return $series;
}

/** @return list<array{etiqueta: string, valor: float}> */
function puntosCatastroPersonalUsuario(
    array $evolucionOlivar,
    array $almacen,
    string $usuarioId,
    float $participacion,
): array {
    $puntos = [];
    foreach ($evolucionOlivar as $fila) {
        $registro = buscarValorCatastral((string) $fila['id'], $almacen) ?? $fila;
        $puntos[] = [
            'etiqueta' => (string) $fila['anio'],
            'valor' => valorCatastralParteEnRegistro($registro, $usuarioId, $participacion),
        ];
    }

    return $puntos;
}

function valorCatastralDeAnio(int $anio, array $almacen): ?float
{
    foreach ($almacen['valoresCatastrales'] as $registro) {
        if ((int) $registro['anio'] === $anio) {
            return (float) $registro['valor'];
        }
    }

    return null;
}

function ultimoValorCatastral(array $almacen): ?array
{
    if (count($almacen['valoresCatastrales']) === 0) {
        return null;
    }

    return $almacen['valoresCatastrales'][0];
}

function formatearVariacionCatastro(?float $variacion, ?float $pct): string
{
    if ($variacion === null) {
        return '—';
    }

    $signo = $variacion > 0 ? '+' : '';
    $texto = $signo . formatearEuro($variacion);
    if ($pct !== null) {
        $signoPct = $pct > 0 ? '+' : '';
        $texto .= ' (' . $signoPct . number_format($pct, 1, ',', '.') . ' %)';
    }

    return $texto;
}

/** @return list<array{anio: int, valor: float, id: string, notas: ?string, variacion: ?float, variacionPct: ?float}> */
function evolucionCatastroPorAnio(array $valoresCatastrales): array
{
    $copia = $valoresCatastrales;
    usort($copia, fn (array $a, array $b) => (int) $a['anio'] <=> (int) $b['anio']);

    $resultado = [];
    $anterior = null;
    foreach ($copia as $registro) {
        $valor = (float) $registro['valor'];
        $variacion = $anterior !== null ? $valor - $anterior : null;
        $variacionPct = ($anterior !== null && $anterior > 0)
            ? ($variacion / $anterior) * 100
            : null;
        $resultado[] = [
            'anio' => (int) $registro['anio'],
            'valor' => $valor,
            'id' => (string) $registro['id'],
            'notas' => $registro['notas'] ?? null,
            'partes' => $registro['partes'] ?? [],
            'variacion' => $variacion,
            'variacionPct' => $variacionPct,
        ];
        $anterior = $valor;
    }

    return $resultado;
}

/**
 * @return array{
 *     olivares: list<array{id: string, nombre: string}>,
 *     porAnio: list<array{
 *         anio: int,
 *         total: float,
 *         numOlivares: int,
 *         desglose: list<array{id: string, nombre: string, valor: float}>,
 *         variacion: ?float,
 *         variacionPct: ?float
 *     }>,
 *     totalActual: float,
 *     totalPersonalActual: float,
 *     seriesPorOlivar: list<array{id: string, nombre: string, puntos: list<array{etiqueta: string, valor: float}>}>
 * }
 */
function resumenCatastroTodosOlivares(string $usuarioId): array
{
    $olivares = explotacionesDelUsuario($usuarioId);
    $porOlivar = [];
    $aniosSet = [];

    foreach ($olivares as $olivar) {
        $almacen = leerAlmacenDe((string) $olivar['id']);
        $porAnioOlivar = [];
        foreach ($almacen['valoresCatastrales'] as $registro) {
            $anio = (int) $registro['anio'];
            $porAnioOlivar[$anio] = (float) $registro['valor'];
            $aniosSet[$anio] = true;
        }
        $porOlivar[] = [
            'id' => (string) $olivar['id'],
            'nombre' => (string) $olivar['nombre'],
            'mote' => moteOlivarLimpio($olivar['mote'] ?? null),
            'porAnio' => $porAnioOlivar,
            'ultimo' => ultimoValorCatastral($almacen),
        ];
    }

    $anios = array_keys($aniosSet);
    sort($anios, SORT_NUMERIC);

    $porAnio = [];
    $totalAnterior = null;
    foreach ($anios as $anio) {
        $desglose = [];
        $total = 0.0;
        foreach ($porOlivar as $datoOlivar) {
            if (!isset($datoOlivar['porAnio'][$anio])) {
                continue;
            }
            $valor = (float) $datoOlivar['porAnio'][$anio];
            $desglose[] = [
                'id' => $datoOlivar['id'],
                'nombre' => $datoOlivar['nombre'],
                'valor' => $valor,
            ];
            $total += $valor;
        }

        $variacion = $totalAnterior !== null ? $total - $totalAnterior : null;
        $variacionPct = ($totalAnterior !== null && $totalAnterior > 0)
            ? ($variacion / $totalAnterior) * 100
            : null;

        $porAnio[] = [
            'anio' => $anio,
            'total' => $total,
            'numOlivares' => count($desglose),
            'desglose' => $desglose,
            'variacion' => $variacion,
            'variacionPct' => $variacionPct,
        ];
        $totalAnterior = $total;
    }

    $totalActual = 0.0;
    $totalPersonalActual = 0.0;
    $seriesPorOlivar = [];
    foreach ($porOlivar as $datoOlivar) {
        if ($datoOlivar['ultimo'] !== null) {
            $totalActual += (float) $datoOlivar['ultimo']['valor'];
            $pct = participacionEnOlivar($usuarioId, $datoOlivar['id']);
            $totalPersonalActual += valorCatastralParteEnRegistro($datoOlivar['ultimo'], $usuarioId, $pct);
        }

        $puntos = [];
        foreach ($datoOlivar['porAnio'] as $anio => $valor) {
            $puntos[] = ['etiqueta' => (string) $anio, 'valor' => (float) $valor];
        }
        usort($puntos, fn (array $a, array $b) => (int) $a['etiqueta'] <=> (int) $b['etiqueta']);
        if (count($puntos) >= 1) {
            $seriesPorOlivar[] = [
                'id' => $datoOlivar['id'],
                'nombre' => etiquetaOlivarLista($datoOlivar['nombre'], $datoOlivar['mote'] ?? null),
                'puntos' => $puntos,
            ];
        }
    }

    return [
        'olivares' => array_map(
            fn (array $o) => [
                'id' => $o['id'],
                'nombre' => etiquetaOlivarLista($o['nombre'], $o['mote'] ?? null),
            ],
            $porOlivar,
        ),
        'porAnio' => $porAnio,
        'totalActual' => $totalActual,
        'totalPersonalActual' => $totalPersonalActual,
        'seriesPorOlivar' => $seriesPorOlivar,
        'numOlivares' => count($olivares),
    ];
}

function buscarLiquidacion(string $id, ?array $almacen = null): ?array
{
    if ($almacen !== null) {
        foreach ($almacen['liquidaciones'] as $liquidacion) {
            if ($liquidacion['id'] === $id || ($liquidacion['liquidacionComunId'] ?? '') === $id) {
                return !empty($liquidacion['esParteComun']) ? null : $liquidacion;
            }
        }

        return null;
    }

    $bd = obtenerConexion();
    $stmt = $bd->prepare(
        'SELECT * FROM liquidaciones WHERE id = ? AND explotacion_id = ?',
    );
    $stmt->execute([$id, idExplotacionActiva()]);
    $fila = $stmt->fetch();

    return $fila ? filaALiquidacion($fila) : null;
}

// --- calculos.php ---


function ingresoDeLiquidacion(array $liquidacion): float
{
    if (isset($liquidacion['importeTotal']) && $liquidacion['importeTotal'] !== null) {
        return (float) $liquidacion['importeTotal'];
    }

    $kilos = $liquidacion['kilos'] ?? null;
    $precio = $liquidacion['precioPorKilo'] ?? null;
    if ($kilos === null || $precio === null || $kilos <= 0) {
        return 0.0;
    }

    return (float) $kilos * (float) $precio;
}

/**
 * Ejercicio (campaña) del gasto según cierres de cosecha.
 * Al registrar los kg se cierra la campaña: gastos con fecha posterior van al ejercicio siguiente.
 */
function ejercicioDeFechaGasto(string $fechaGasto, array $cosechas): int
{
    $fecha = substr($fechaGasto, 0, 10);
    $ts = strtotime($fecha);
    if ($ts === false) {
        return (int) date('Y');
    }

    if (esPlanBasico()) {
        return (int) date('Y', $ts);
    }

    if (count($cosechas) === 0) {
        return (int) date('Y', $ts);
    }

    $ordenadas = $cosechas;
    usort(
        $ordenadas,
        fn ($a, $b) => strcmp((string) $a['fechaRegistro'], (string) $b['fechaRegistro']),
    );

    $ejercicioSiguiente = (int) $ordenadas[0]['anio'];
    foreach ($ordenadas as $cosecha) {
        $cierre = strtotime(substr((string) $cosecha['fechaRegistro'], 0, 10));
        if ($cierre === false) {
            continue;
        }
        if ($ts > $cierre) {
            $ejercicioSiguiente = (int) $cosecha['anio'] + 1;
        } else {
            return (int) $cosecha['anio'];
        }
    }

    return $ejercicioSiguiente;
}

function calcularResumen(array $almacen): array
{
    $anios = [];

    foreach ($almacen['cosechas'] as $cosecha) {
        $anios[(int) $cosecha['anio']] = true;
    }
    foreach ($almacen['valoresCatastrales'] as $registro) {
        $anios[(int) $registro['anio']] = true;
    }
    foreach ($almacen['gastos'] as $gasto) {
        $anios[ejercicioDeFechaGasto($gasto['fecha'], $almacen['cosechas'])] = true;
    }
    foreach ($almacen['subvenciones'] as $subvencion) {
        $anios[ejercicioDeFechaGasto($subvencion['fecha'], $almacen['cosechas'])] = true;
    }
    foreach ($almacen['liquidaciones'] as $liquidacion) {
        if (!empty($liquidacion['esParteComun'])) {
            $anios[anioContableDeVentaComun($liquidacion)] = true;
            continue;
        }
        $cosecha = buscarCosecha((string) ($liquidacion['cosechaId'] ?? ''), $almacen);
        if ($cosecha !== null) {
            $anios[(int) $cosecha['anio']] = true;
        } elseif (!empty($liquidacion['anio'])) {
            $anios[(int) $liquidacion['anio']] = true;
        } else {
            $anios[(int) date('Y', strtotime($liquidacion['fecha']))] = true;
        }
    }

    $listaAnios = array_keys($anios);
    rsort($listaAnios);

    $porAnio = [];
    foreach ($listaAnios as $anio) {
        $porAnio[] = resumenDeAnio($anio, $almacen);
    }

    $totalIngresos = array_sum(array_column($porAnio, 'ingresos'));
    $totalGastos = array_sum(array_column($porAnio, 'gastos'));
    $totalVentas = array_sum(array_column($porAnio, 'ingresosVentas'));
    $totalSubvenciones = array_sum(array_column($porAnio, 'subvenciones'));

    return [
        'porAnio' => $porAnio,
        'totalIngresos' => $totalIngresos,
        'totalVentas' => $totalVentas,
        'totalSubvenciones' => $totalSubvenciones,
        'totalGastos' => $totalGastos,
        'totalBeneficio' => $totalIngresos - $totalGastos,
        'kilosCosechaTotal' => array_sum(array_column($porAnio, 'kilosCosecha')),
        'kilosLiquidadosTotal' => array_sum(array_column($porAnio, 'kilosLiquidados')),
        'kilosPendientesTotal' => array_sum(array_column($porAnio, 'kilosPendientes')),
    ];
}

function resumenDeAnio(int $anio, array $almacen): array
{
    $cosecha = null;
    foreach ($almacen['cosechas'] as $c) {
        if ((int) $c['anio'] === $anio) {
            $cosecha = $c;
            break;
        }
    }

    $liquidacionesDelAnio = liquidacionesDeCosecha($anio, $almacen);
    $gastosDelAnio = gastosDeAnio($anio, $almacen);
    $subvencionesDelAnio = subvencionesDeAnio($anio, $almacen);

    $kilosCosecha = $cosecha !== null && ($cosecha['kilos'] ?? null) !== null
        ? (float) $cosecha['kilos']
        : 0.0;
    $litrosAceite = $cosecha !== null && ($cosecha['litrosAceite'] ?? null) !== null
        ? (float) $cosecha['litrosAceite']
        : null;
    $kilosLiquidados = 0.0;
    $ingresosVentas = 0.0;
    foreach ($liquidacionesDelAnio as $liquidacion) {
        $kg = $liquidacion['kilos'] ?? null;
        if ($kg !== null) {
            $kilosLiquidados += (float) $kg;
        }
        $ingresosVentas += ingresoDeLiquidacion($liquidacion);
    }

    $subvenciones = 0.0;
    foreach ($subvencionesDelAnio as $subvencion) {
        $subvenciones += (float) $subvencion['importe'];
    }

    $gastos = 0.0;
    foreach ($gastosDelAnio as $gasto) {
        $gastos += (float) $gasto['importe'];
    }

    $ingresos = $ingresosVentas + $subvenciones;

    return [
        'anio' => $anio,
        'fechaCierre' => $cosecha !== null ? (string) $cosecha['fechaRegistro'] : null,
        'kilosCosecha' => $kilosCosecha,
        'litrosAceite' => $litrosAceite,
        'rendimientoLitrosKg' => $litrosAceite !== null && $kilosCosecha > 0
            ? $litrosAceite / $kilosCosecha
            : null,
        'kilosLiquidados' => $kilosLiquidados,
        'kilosPendientes' => max(0, $kilosCosecha - $kilosLiquidados),
        'ingresosVentas' => $ingresosVentas,
        'subvenciones' => $subvenciones,
        'ingresos' => $ingresos,
        'gastos' => $gastos,
        'beneficio' => $ingresos - $gastos,
        'precioMedioKg' => $kilosLiquidados > 0 ? $ingresosVentas / $kilosLiquidados : null,
        'valorCatastral' => valorCatastralDeAnio($anio, $almacen),
    ];
}

function liquidacionesDeCosecha(int $anio, array $almacen): array
{
    $resultado = [];
    foreach ($almacen['liquidaciones'] as $liquidacion) {
        if (!empty($liquidacion['esParteComun'])) {
            if (anioContableDeVentaComun($liquidacion) === $anio) {
                $resultado[] = $liquidacion;
            }
            continue;
        }
        $cosecha = buscarCosecha((string) ($liquidacion['cosechaId'] ?? ''), $almacen);
        if ($cosecha !== null && (int) $cosecha['anio'] === $anio) {
            $resultado[] = $liquidacion;
        }
    }

    return $resultado;
}

function gastosDeAnio(int $anio, array $almacen): array
{
    $resultado = [];
    foreach ($almacen['gastos'] as $gasto) {
        if (!empty($gasto['esParteComun'])) {
            $ejercicio = ejercicioDeFechaGasto($gasto['fecha'], $almacen['cosechas']);
            if ($ejercicio === $anio) {
                $resultado[] = $gasto;
            }
            continue;
        }
        if (ejercicioDeFechaGasto($gasto['fecha'], $almacen['cosechas']) === $anio) {
            $resultado[] = $gasto;
        }
    }

    return $resultado;
}

function subvencionesDeAnio(int $anio, array $almacen): array
{
    $resultado = [];
    foreach ($almacen['subvenciones'] as $subvencion) {
        if (ejercicioDeFechaGasto($subvencion['fecha'], $almacen['cosechas']) === $anio) {
            $resultado[] = $subvencion;
        }
    }

    return $resultado;
}

function kilosLiquidadosCosecha(array $cosecha, array $liquidaciones, ?string $excluirId = null): float
{
    $liquidados = 0.0;
    foreach ($liquidaciones as $liquidacion) {
        if ($excluirId !== null && (
            $liquidacion['id'] === $excluirId
            || ($liquidacion['liquidacionComunId'] ?? '') === $excluirId
        )) {
            continue;
        }
        if (!empty($liquidacion['esParteComun'])) {
            if ((int) ($liquidacion['anio'] ?? 0) === (int) $cosecha['anio']) {
                $kg = $liquidacion['kilos'] ?? null;
                if ($kg !== null) {
                    $liquidados += (float) $kg;
                }
            }
            continue;
        }
        if (($liquidacion['cosechaId'] ?? '') === $cosecha['id']) {
            $kg = $liquidacion['kilos'] ?? null;
            if ($kg !== null) {
                $liquidados += (float) $kg;
            }
        }
    }

    return $liquidados;
}

function kilosPendientesCosecha(array $cosecha, array $liquidaciones, ?string $excluirId = null): float
{
    $topeKilos = $cosecha['kilos'] ?? null;
    if ($topeKilos === null) {
        return 0.0;
    }

    return max(0, (float) $topeKilos - kilosLiquidadosCosecha($cosecha, $liquidaciones, $excluirId));
}

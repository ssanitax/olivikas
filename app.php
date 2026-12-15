<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';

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

/** @return list<string> */
function olivarIdsConjuntoUsuario(string $usuarioId): array
{
    return array_column(explotacionesDelUsuario($usuarioId), 'id');
}

/** % que se aplica a los importes de un olivar: el del dueño en «Mi parte», 100 en «Todo el olivar». */
function participacionContableUsuario(string $usuarioId, string $olivarId, bool $soloMiParte): float
{
    return $soloMiParte ? participacionEnOlivar($usuarioId, $olivarId) : 100.0;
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

/** Rendimiento graso en % (opcional): kg de aceite por cada 100 kg de aceituna. Lo da la almazara. */
function parseRendimientoGraso(string $valor): ?float
{
    $valor = str_replace(['%', ' '], '', trim($valor));
    if ($valor === '') {
        return null;
    }
    $valor = str_replace(',', '.', $valor);
    if (!is_numeric($valor) || (float) $valor <= 0 || (float) $valor > 40) {
        throw new RuntimeException('El rendimiento graso es un porcentaje entre 0 y 40 (lo normal es entre 15 y 25).');
    }

    return round((float) $valor, 2);
}

function formatearRendimientoGraso(float $rendimiento): string
{
    return rtrim(rtrim(number_format($rendimiento, 2, ',', '.'), '0'), ',') . ' %';
}

/** Hectáreas a partir de los m² guardados en el olivar. */
function hectareasDeM2(?float $m2): ?float
{
    return $m2 !== null && $m2 > 0 ? $m2 / 10000 : null;
}

/**
 * Lo que cuesta producir: gastos repartidos entre los kilos recogidos y entre las hectáreas.
 * El margen es lo que queda (ingresos − gastos), también por kilo y por hectárea.
 *
 * @return array{costeKg: ?float, costeHa: ?float, margenKg: ?float, margenHa: ?float}
 */
function indicadoresRentabilidad(float $gastos, float $beneficio, float $kilos, ?float $superficieM2): array
{
    $ha = hectareasDeM2($superficieM2);

    return [
        'costeKg' => $kilos > 0 ? $gastos / $kilos : null,
        'costeHa' => $ha !== null ? $gastos / $ha : null,
        'margenKg' => $kilos > 0 ? $beneficio / $kilos : null,
        'margenHa' => $ha !== null ? $beneficio / $ha : null,
    ];
}

function formatearEuroPorKg(?float $valor): string
{
    return $valor === null ? '—' : number_format($valor, 2, ',', '.') . ' €/kg';
}

function formatearEuroPorHa(?float $valor): string
{
    return $valor === null ? '—' : number_format($valor, 0, ',', '.') . ' €/ha';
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
    if ($tipo === 'error') {
        registrarError($texto);
    }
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

    $ruta = BD_RUTA;
    $directorio = dirname($ruta);
    if (!is_dir($directorio) && !mkdir($directorio, 0775, true) && !is_dir($directorio)) {
        throw new RuntimeException('No se pudo crear la carpeta de la base de datos.');
    }

    try {
        $conexion = new PDO('sqlite:' . $ruta, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    } catch (PDOException $e) {
        throw new RuntimeException(
            'No se pudo abrir la base SQLite («' . $ruta . '»). Detalle: ' . $e->getMessage(),
            0,
            $e,
        );
    }

    $conexion->exec('PRAGMA foreign_keys = ON');
    inicializarEsquema($conexion);

    return $conexion;
}

/**
 * Versión del esquema guardada dentro del propio archivo SQLite (PRAGMA user_version).
 * - Base nueva (versión 0): se carga sql/olivikas.sql (esquema completo) y queda en la última versión.
 * - Base anterior a este sistema (tiene tablas pero versión 0): cuenta como versión 1.
 * - Después se aplican en orden sql/migraciones/NNN_*.sql con NNN mayor que la versión guardada.
 * Así el esquema no se relee en cada petición y una base vieja recibe las columnas nuevas.
 */
function inicializarEsquema(PDO $bd): void
{
    $version = (int) $bd->query('PRAGMA user_version')->fetchColumn();

    $yaTieneTablas = (bool) $bd->query("SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = 'usuarios'")->fetchColumn();
    if ($version === 0 && $yaTieneTablas) {
        // Base creada antes de que existieran las versiones: equivale a la versión 1.
        $bd->exec('PRAGMA user_version = 1');
        $version = 1;
    }

    if ($version === 0) {
        $sql = file_get_contents(RAIZ_PROYECTO . '/sql/olivikas.sql');
        if ($sql === false) {
            throw new RuntimeException('No se encuentra sql/olivikas.sql.');
        }
        $bd->beginTransaction();
        ejecutarScript($bd, $sql);
        // olivikas.sql ya incluye todas las migraciones: la base nueva nace en la última versión.
        $version = max(1, ...array_keys(migracionesPendientes(0)));
        $bd->exec('PRAGMA user_version = ' . $version);
        $bd->commit();
    }

    foreach (migracionesPendientes($version) as $numero => $archivo) {
        $sql = file_get_contents($archivo);
        if ($sql === false) {
            throw new RuntimeException('No se puede leer ' . basename($archivo) . '.');
        }
        $bd->beginTransaction();
        try {
            ejecutarScript($bd, $sql);
            $bd->exec('PRAGMA user_version = ' . $numero);
            $bd->commit();
        } catch (Throwable $e) {
            $bd->rollBack();
            throw new RuntimeException('Falló la migración ' . basename($archivo) . ': ' . $e->getMessage(), 0, $e);
        }
    }
}

/** @return array<int, string> número de versión => ruta del archivo, en orden */
function migracionesPendientes(int $versionActual): array
{
    $pendientes = [];
    foreach (glob(RAIZ_PROYECTO . '/sql/migraciones/*.sql') ?: [] as $archivo) {
        if (preg_match('/^(\d+)_/', basename($archivo), $m) && (int) $m[1] > $versionActual) {
            $pendientes[(int) $m[1]] = $archivo;
        }
    }
    ksort($pendientes);

    return $pendientes;
}

function ejecutarScript(PDO $bd, string $sql): void
{
    $sinComentarios = preg_replace('/--.*$/m', '', $sql);
    foreach (explode(';', (string) $sinComentarios) as $sentencia) {
        $sentencia = trim($sentencia);
        if ($sentencia !== '') {
            $bd->exec($sentencia);
        }
    }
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
        $_SERVER['REQUEST_METHOD'] !== 'POST'
        || ($_POST['accion'] ?? '') !== 'cambiar_explotacion'
        || empty($_POST['explotacion_id'])
    ) {
        return;
    }

    $elegido = (string) $_POST['explotacion_id'];
    if ($elegido === 'todos') {
        $_SESSION['ver_todos'] = true;
    } elseif (cambiarExplotacion($elegido)) {
        $_SESSION['ver_todos'] = false;
    }

    $pagina = (string) ($_POST['redirigir'] ?? 'resumen');
    redirigir(url($pagina));
}

function viendoTodosLosOlivares(): bool
{
    if (!isset($_SESSION['ver_todos'])) {
        return true;
    }

    return (bool) $_SESSION['ver_todos'];
}

function idOlivarEnVista(): ?string
{
    if (viendoTodosLosOlivares()) {
        return null;
    }
    $id = (string) ($_SESSION['explotacion_id'] ?? '');

    return $id !== '' ? $id : null;
}

function exigirUsuario(): void
{
    exigirInstalacionPendiente();
    procesarCambioExplotacion();
    procesarVistaBalance();
    if (empty($_SESSION['usuario_id'])) {
        redirigir(url('login'));
    }
    cargarParticipacionEnSesion();
}

/** «Todo el olivar» o «Mi parte»: se elige con ?vista=total|mio y se recuerda en la sesión. */
function procesarVistaBalance(): void
{
    $pedida = $_GET['vista'] ?? null;
    if ($pedida === 'mio' || $pedida === 'total') {
        $_SESSION['vista_balance'] = $pedida;
    }
}

function vistaBalanceActiva(): string
{
    return ($_SESSION['vista_balance'] ?? 'total') === 'mio' ? 'mio' : 'total';
}

function esVistaMiParte(): bool
{
    return vistaBalanceActiva() === 'mio';
}

function urlConVista(string $pagina, array $params = []): string
{
    if (in_array($pagina, ['olivares', 'resumen', 'gastos', 'subvenciones', 'cosechas', 'liquidaciones', 'panel', 'informes', 'extraccion'], true)) {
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
    asignarPrimerOlivarSiFalta();
    if (empty($_SESSION['explotacion_id'])) {
        ponerMensaje('error', 'Elige un olivar para continuar.');
        redirigir(url('olivares'));
    }
}

function exigirAdmin(): void
{
    exigirUsuario();
    if (empty($_SESSION['es_admin'])) {
        ponerMensaje('error', 'No tienes permiso para acceder a esa página.');
        redirigir(url('olivares'));
    }
}

function usuarioActual(): ?array
{
    if (empty($_SESSION['usuario_id'])) {
        return null;
    }

    $bd = obtenerConexion();
    $stmt = $bd->prepare('SELECT id, usuario, nombre, es_admin FROM usuarios WHERE id = ?');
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
        'SELECT * FROM explotaciones WHERE id = ?',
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
        'SELECT e.*, ue.participacion, ue.olivas AS olivas_dueno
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

/** % del usuario en el olivar en el que está. */
function participacionActiva(): float
{
    return (float) ($_SESSION['participacion'] ?? 100.0);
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
    abrirSesionDeUsuario($usuario);

    return true;
}

/** @param array<string, mixed> $usuario */
function abrirSesionDeUsuario(array $usuario): void
{
    session_regenerate_id(true);

    $_SESSION['usuario_id'] = $usuario['id'];
    $_SESSION['usuario_nombre'] = $usuario['nombre'];
    $_SESSION['es_admin'] = (int) $usuario['es_admin'] === 1;
    unset($_SESSION['explotacion_id'], $_SESSION['participacion'], $_SESSION['ver_todos']);

    $explotaciones = explotacionesDelUsuario((string) $usuario['id']);
    if (count($explotaciones) > 0) {
        $_SESSION['explotacion_id'] = $explotaciones[0]['id'];
    }
    cargarParticipacionEnSesion();
    registrarOperacion('entrada', (string) $usuario['usuario']);
}

function entrarComoUsuario(string $usuarioId): bool
{
    $bd = obtenerConexion();
    $stmt = $bd->prepare('SELECT * FROM usuarios WHERE id = ?');
    $stmt->execute([$usuarioId]);
    $usuario = $stmt->fetch();
    if (!$usuario) {
        return false;
    }

    abrirSesionDeUsuario($usuario);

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

/** Sin contraseña (cadena vacía) también vale: de momento se entra eligiendo la persona. */
function crearUsuario(
    string $nombre,
    string $usuarioLogin,
    string $password = '',
    bool $esAdmin = false,
): string {
    $usuarioLogin = trim($usuarioLogin);
    if ($usuarioLogin === '') {
        throw new RuntimeException('Escribe el nombre de usuario.');
    }
    $bd = obtenerConexion();
    $existe = $bd->prepare('SELECT 1 FROM usuarios WHERE usuario = ?');
    $existe->execute([$usuarioLogin]);
    if ($existe->fetch()) {
        throw new RuntimeException('Ya hay alguien con el usuario «' . $usuarioLogin . '».');
    }
    $id = generarId();
    $stmt = $bd->prepare(
        'INSERT INTO usuarios (id, usuario, nombre, password, es_admin)
         VALUES (?, ?, ?, ?, ?)',
    );
    $stmt->execute([
        $id,
        $usuarioLogin,
        trim($nombre) !== '' ? trim($nombre) : $usuarioLogin,
        $password !== '' ? password_hash($password, PASSWORD_DEFAULT) : '',
        $esAdmin ? 1 : 0,
    ]);
    registrarOperacion('alta_usuario', $usuarioLogin);

    return $id;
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

/** Los cinco números que identifican un recinto en SIGPAC, en el orden en que se escriben. */
const CAMPOS_SIGPAC = [
    'provincia' => 'Provincia',
    'municipio' => 'Municipio',
    'poligono' => 'Polígono',
    'parcela' => 'Parcela',
    'recinto' => 'Recinto',
];

/**
 * Lee la referencia SIGPAC del formulario. O se deja toda vacía o se rellenan los cinco números.
 *
 * @param array<string, mixed> $post
 * @return array<string, ?int> provincia, municipio, poligono, parcela, recinto
 */
function sigpacDesdePost(array $post): array
{
    $valores = [];
    $rellenos = 0;
    foreach (CAMPOS_SIGPAC as $clave => $etiqueta) {
        $texto = trim((string) ($post['sigpac_' . $clave] ?? ''));
        if ($texto === '') {
            $valores[$clave] = null;
            continue;
        }
        if (!ctype_digit($texto) || strlen($texto) > 6) {
            throw new RuntimeException('SIGPAC: «' . $etiqueta . '» es un número sin letras ni puntos.');
        }
        $valores[$clave] = (int) $texto;
        $rellenos++;
    }
    if ($rellenos !== 0 && $rellenos !== count(CAMPOS_SIGPAC)) {
        throw new RuntimeException('SIGPAC: rellena los cinco números (provincia, municipio, polígono, parcela y recinto) o déjalos todos vacíos.');
    }
    if ($valores['provincia'] !== null && ($valores['provincia'] < 1 || $valores['provincia'] > 52)) {
        throw new RuntimeException('SIGPAC: la provincia es un número del 1 al 52 (Jaén es 23, Córdoba 14).');
    }

    return $valores;
}

/** @param array<string, ?int> $sigpac */
function guardarSigpacOlivar(string $explotacionId, array $sigpac): void
{
    obtenerConexion()->prepare(
        'UPDATE explotaciones
         SET sigpac_provincia = ?, sigpac_municipio = ?, sigpac_poligono = ?, sigpac_parcela = ?, sigpac_recinto = ?
         WHERE id = ?',
    )->execute([
        $sigpac['provincia'] ?? null,
        $sigpac['municipio'] ?? null,
        $sigpac['poligono'] ?? null,
        $sigpac['parcela'] ?? null,
        $sigpac['recinto'] ?? null,
        $explotacionId,
    ]);
}

/** @param array<string, mixed> $olivar fila de explotaciones */
function olivarTieneSigpac(array $olivar): bool
{
    foreach (array_keys(CAMPOS_SIGPAC) as $clave) {
        if (($olivar['sigpac_' . $clave] ?? null) === null || $olivar['sigpac_' . $clave] === '') {
            return false;
        }
    }

    return true;
}

/** «23-900-1-1-1»: provincia-municipio-polígono-parcela-recinto. */
function textoSigpac(array $olivar): ?string
{
    if (!olivarTieneSigpac($olivar)) {
        return null;
    }

    return implode('-', array_map(static fn (string $clave): string => (string) (int) $olivar['sigpac_' . $clave], array_keys(CAMPOS_SIGPAC)));
}

/**
 * Enlace al visor SIGPAC del Ministerio (gratuito, sin registro) centrado en el recinto.
 * Agregado y zona van a 0, que es lo habitual; los parámetros no están documentados oficialmente.
 */
function enlaceVisorSigpac(array $olivar): ?string
{
    if (!olivarTieneSigpac($olivar)) {
        return null;
    }

    return 'https://sigpac.mapa.gob.es/fega/visor/?' . http_build_query([
        'provincia' => (int) $olivar['sigpac_provincia'],
        'municipio' => (int) $olivar['sigpac_municipio'],
        'agregado' => 0,
        'zona' => 0,
        'poligono' => (int) $olivar['sigpac_poligono'],
        'parcela' => (int) $olivar['sigpac_parcela'],
        'recinto' => (int) $olivar['sigpac_recinto'],
    ]);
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
    ?int $olivas = null,
): void {
    $bd = obtenerConexion();
    $bd->prepare(
        'INSERT INTO usuario_explotacion (usuario_id, explotacion_id, participacion, olivas)
         VALUES (?, ?, ?, ?)
         ON CONFLICT(usuario_id, explotacion_id)
         DO UPDATE SET participacion = excluded.participacion, olivas = excluded.olivas',
    )->execute([$usuarioId, $explotacionId, $participacion, $olivas]);
}

/** 33,333… → «33,33 %»; 60 → «60 %». */
function formatearPorcentajeDueno(float $porcentaje): string
{
    return rtrim(rtrim(number_format($porcentaje, 2, ',', '.'), '0'), ',') . ' %';
}

function normalizarModoReparto(string $modo): string
{
    return $modo === 'olivas' ? 'olivas' : 'porcentaje';
}

/** Margen admitido al sumar los %: 33,33 + 33,33 + 33,33 = 99,99 vale; 99,9 no. */
const TOLERANCIA_SUMA_PORCENTAJES = 0.05;

/**
 * Convierte lo que escribe el administrador en el % exacto de cada dueño.
 *
 * - Un solo dueño: 100 %.
 * - Por olivas: el % sale de olivas del dueño / total de olivas (un tercio queda como un tercio exacto).
 * - Por porcentaje: hasta dos decimales y tienen que sumar 100 (con el margen de arriba).
 *   Después se ajustan en proporción para que la suma guardada sea 100 exacto y no se pierdan céntimos.
 *
 * @param list<string> $usuarioIds
 * @param array<string, mixed> $porcentajes lo tecleado, por id de usuario
 * @param array<string, mixed> $olivas lo tecleado, por id de usuario
 * @param list<string> $soloVen de los marcados, quiénes solo miran: entran con 0 % y no cuentan en el reparto
 * @return list<array{usuario_id: string, participacion: float, olivas: ?int}>
 */
function calcularRepartoDuenos(string $modo, array $usuarioIds, array $porcentajes, array $olivas, array $soloVen = []): array
{
    $limpiar = static fn (array $ids): array => array_values(array_unique(array_filter(array_map('strval', $ids), static fn (string $id): bool => $id !== '')));
    $marcados = $limpiar($usuarioIds);
    $soloVen = array_values(array_intersect($limpiar($soloVen), $marcados));
    $usuarioIds = array_values(array_diff($marcados, $soloVen));
    if (count($usuarioIds) === 0) {
        throw new RuntimeException(
            count($soloVen) > 0
                ? 'Tiene que haber al menos un dueño: no pueden estar todos en «solo ver».'
                : 'Marca al menos un dueño para el olivar.',
        );
    }

    $reparto = calcularRepartoEntreDuenos(normalizarModoReparto($modo), $usuarioIds, $porcentajes, $olivas);
    foreach ($soloVen as $id) {
        $reparto[] = ['usuario_id' => $id, 'participacion' => 0.0, 'olivas' => null];
    }

    return $reparto;
}

/**
 * @param list<string> $usuarioIds solo los dueños
 * @param array<string, mixed> $porcentajes
 * @param array<string, mixed> $olivas
 * @return list<array{usuario_id: string, participacion: float, olivas: ?int}>
 */
function calcularRepartoEntreDuenos(string $modo, array $usuarioIds, array $porcentajes, array $olivas): array
{

    if ($modo === 'olivas') {
        $cuenta = [];
        foreach ($usuarioIds as $id) {
            $texto = trim((string) ($olivas[$id] ?? ''));
            if ($texto === '' || !ctype_digit($texto) || (int) $texto < 1) {
                throw new RuntimeException('Escribe cuántas olivas tiene cada dueño (número entero, al menos 1).');
            }
            $cuenta[$id] = (int) $texto;
        }
        $total = array_sum($cuenta);
        $reparto = [];
        foreach ($cuenta as $id => $n) {
            $reparto[] = ['usuario_id' => $id, 'participacion' => $n * 100 / $total, 'olivas' => $n];
        }

        return $reparto;
    }

    if (count($usuarioIds) === 1) {
        return [['usuario_id' => $usuarioIds[0], 'participacion' => 100.0, 'olivas' => null]];
    }

    $partes = [];
    foreach ($usuarioIds as $id) {
        $texto = str_replace(',', '.', trim((string) ($porcentajes[$id] ?? '')));
        if ($texto === '' || !preg_match('/^\d{1,3}(\.\d{1,2})?$/', $texto) || (float) $texto <= 0) {
            throw new RuntimeException('Escribe el porcentaje de cada dueño: mayor que 0 y con dos decimales como mucho.');
        }
        $partes[$id] = (float) $texto;
    }
    $suma = array_sum($partes);
    if (abs($suma - 100) > TOLERANCIA_SUMA_PORCENTAJES) {
        throw new RuntimeException(
            'Los porcentajes suman ' . number_format($suma, 2, ',', '.') . ' y tienen que sumar 100. '
            . 'Si son partes que no salen redondas (tercios, por ejemplo), usa el reparto por olivas o pon 33,33 / 33,33 / 33,34.',
        );
    }
    $reparto = [];
    foreach ($partes as $id => $parte) {
        $reparto[] = ['usuario_id' => $id, 'participacion' => $parte * 100 / $suma, 'olivas' => null];
    }

    return $reparto;
}

/** @param list<array{usuario_id: string, participacion: float, olivas?: ?int}> $propietarios */
function actualizarPropietariosOlivar(string $explotacionId, array $propietarios, string $modo = 'porcentaje'): void
{
    if (count($propietarios) === 0) {
        throw new RuntimeException('Marca al menos un dueño para el olivar.');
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
            (float) $propietario['participacion'],
            $propietario['olivas'] ?? null,
        );
    }
    guardarModoRepartoOlivar($explotacionId, $modo, $propietarios);
}

/**
 * Guarda cómo se reparte el olivar. Por olivas, el total de olivas del olivar es la suma de las de sus dueños.
 *
 * @param list<array{usuario_id: string, participacion: float, olivas?: ?int}> $propietarios
 */
function guardarModoRepartoOlivar(string $explotacionId, string $modo, array $propietarios): void
{
    $modo = normalizarModoReparto($modo);
    $bd = obtenerConexion();
    $bd->prepare('UPDATE explotaciones SET modo_reparto = ? WHERE id = ?')->execute([$modo, $explotacionId]);
    if ($modo === 'olivas') {
        $total = array_sum(array_map(static fn (array $p): int => (int) ($p['olivas'] ?? 0), $propietarios));
        $bd->prepare('UPDATE explotaciones SET num_olivas = ? WHERE id = ?')->execute([$total, $explotacionId]);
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
         WHERE ue.explotacion_id = ? AND u.id <> ? AND ue.participacion > 0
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
        'SELECT id, usuario, nombre, es_admin FROM usuarios ORDER BY nombre',
    )->fetchAll();
}

function listarExplotaciones(): array
{
    $bd = obtenerConexion();

    return $bd->query(
        'SELECT * FROM explotaciones ORDER BY nombre',
    )->fetchAll();
}

function miembrosDeExplotacion(string $explotacionId): array
{
    $bd = obtenerConexion();
    $stmt = $bd->prepare(
        'SELECT u.id, u.nombre, u.usuario, ue.participacion, ue.olivas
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
    return url('olivares');
}

function entrarOlivar(string $explotacionId): void
{
    if (!cambiarExplotacion($explotacionId)) {
        throw new RuntimeException('No tienes acceso a ese olivar.');
    }
    $_SESSION['ver_todos'] = false;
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
    string $modoReparto = 'porcentaje',
): string {
    $nombre = trim($nombre);
    if ($nombre === '') {
        throw new RuntimeException('Escribe un nombre para el olivar.');
    }
    if (count($propietarios) === 0) {
        throw new RuntimeException('Marca al menos un dueño para el olivar.');
    }

    $id = crearExplotacion($nombre, $enlaceCartografia, $superficieM2, $numOlivas, $referenciaCatastral, $mote);
    actualizarPropietariosOlivar($id, $propietarios, $modoReparto);

    registrarOperacion('alta_olivar', $nombre);

    return $id;
}

/**
 * Dueños marcados en el formulario de Administración, con su % ya calculado.
 *
 * @return list<array{usuario_id: string, participacion: float, olivas: ?int}>
 */
function propietariosDesdePost(mixed $asignar, mixed $partes, mixed $modo = 'porcentaje', mixed $olivas = [], mixed $soloVen = []): array
{
    return calcularRepartoDuenos(
        is_string($modo) ? $modo : 'porcentaje',
        is_array($asignar) ? $asignar : [],
        is_array($partes) ? $partes : [],
        is_array($olivas) ? $olivas : [],
        is_array($soloVen) ? $soloVen : [],
    );
}

/** @return array{totalBeneficio: float, totalIngresos: float, totalVentas: float, totalSubvenciones: float, totalGastos: float, kilosPendientesTotal: float, totalOlivas: ?int} */
function resumenGlobalParaUsuario(string $usuarioId, bool $soloMiParte = false, ?string $soloOlivarId = null): array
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
        if ($soloOlivarId !== null && (string) $olivar['id'] !== $soloOlivarId) {
            continue;
        }
        $resumen = calcularResumen(leerAlmacenDe((string) $olivar['id']));
        $pct = participacionContableUsuario($usuarioId, (string) $olivar['id'], $soloMiParte);
        $factor = $pct / 100;
        $totalBeneficio += $resumen['totalBeneficio'] * $factor;
        $totalIngresos += $resumen['totalIngresos'] * $factor;
        $totalVentas += $resumen['totalVentas'] * $factor;
        $totalSubvenciones += $resumen['totalSubvenciones'] * $factor;
        $totalGastos += $resumen['totalGastos'] * $factor;
        $kilosPendientesTotal += $resumen['kilosPendientesTotal'] * $factor;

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
function resumenPorAnioTodosOlivares(string $usuarioId, bool $soloMiParte = false, ?string $soloOlivarId = null): array
{
    $olivares = explotacionesDelUsuario($usuarioId);
    if ($soloOlivarId !== null) {
        $olivares = array_values(array_filter(
            $olivares,
            static fn (array $olivar): bool => (string) $olivar['id'] === $soloOlivarId,
        ));
    }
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
            $kilosCosecha = (float) $fila['kilosCosecha'];
            $litrosAceite = ($fila['litrosAceite'] ?? null) !== null
                ? (float) $fila['litrosAceite']
                : null;

            $porAnioOlivar[$anio] = [
                'ingresosVentas' => (float) $fila['ingresosVentas'] * $factor,
                'subvenciones' => (float) $fila['subvenciones'] * $factor,
                'gastos' => (float) $fila['gastos'] * $factor,
                'beneficio' => (float) $fila['beneficio'] * $factor,
                'kilosCosecha' => $kilosCosecha * $factor,
                'litrosAceite' => $litrosAceite !== null ? $litrosAceite * $factor : null,
                'kilosLiquidados' => (float) $fila['kilosLiquidados'] * $factor,
                'kilosPendientes' => (float) $fila['kilosPendientes'] * $factor,
                'valorCatastral' => $fila['valorCatastral'] !== null ? (float) $fila['valorCatastral'] : null,
                'fechaCierre' => !empty($fila['fechaCierre']) ? substr((string) $fila['fechaCierre'], 0, 10) : null,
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
            'fechaCierreMin' => null,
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
            $totales['kilosCosecha'] += $fila['kilosCosecha'];
            $totales['kilosLiquidados'] += $fila['kilosLiquidados'];
            $totales['kilosPendientes'] += $fila['kilosPendientes'];

            if ($fila['litrosAceite'] !== null) {
                $totales['litrosAceite'] += $fila['litrosAceite'];
                $totales['tieneLitros'] = true;
            }
            if ($fila['valorCatastral'] !== null) {
                $totales['valorCatastral'] += $fila['valorCatastral'];
                $totales['tieneValorCatastral'] = true;
            }
            if (!empty($fila['fechaCierre'])) {
                $cierre = (string) $fila['fechaCierre'];
                if ($totales['fechaCierre'] === null || $cierre > $totales['fechaCierre']) {
                    $totales['fechaCierre'] = $cierre;
                }
                if ($totales['fechaCierreMin'] === null || $cierre < $totales['fechaCierreMin']) {
                    $totales['fechaCierreMin'] = $cierre;
                }
            }
            $totales['desglose'][] = [
                'id' => $datoOlivar['id'],
                'nombre' => $datoOlivar['nombre'],
                'beneficio' => $fila['beneficio'],
                'ingresosVentas' => $fila['ingresosVentas'],
                'subvenciones' => $fila['subvenciones'],
                'gastos' => $fila['gastos'],
                'kilosCosecha' => $fila['kilosCosecha'],
                'kilosLiquidados' => $fila['kilosLiquidados'],
                'kilosPendientes' => $fila['kilosPendientes'],
                'litrosAceite' => $fila['litrosAceite'],
            ];
        }

        $totales['litrosAceite'] = $totales['tieneLitros'] ? $totales['litrosAceite'] : null;
        $totales['rendimientoLitrosKg'] = $totales['litrosAceite'] !== null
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
        $pct = (float) $olivar['participacion'];
        if ($pct > 0 && $pct < 100) {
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
            'kilosPendientes' => $resumen['kilosPendientesTotal'],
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

/** Está asignado al olivar pero con 0 %: lo ve todo y no puede cambiar nada. */
function usuarioSoloVeOlivar(string $usuarioId, string $explotacionId): bool
{
    $stmt = obtenerConexion()->prepare(
        'SELECT participacion FROM usuario_explotacion WHERE usuario_id = ? AND explotacion_id = ?',
    );
    $stmt->execute([$usuarioId, $explotacionId]);
    $participacion = $stmt->fetchColumn();

    return $participacion !== false && (float) $participacion <= 0;
}

/**
 * Corta cualquier alta, cambio o borrado en un olivar que el usuario solo puede mirar.
 *
 * @param iterable<string> $olivarIds
 */
function exigirPuedeEditarOlivares(string $usuarioId, iterable $olivarIds): void
{
    foreach ($olivarIds as $olivarId) {
        if (usuarioSoloVeOlivar($usuarioId, (string) $olivarId)) {
            $stmt = obtenerConexion()->prepare('SELECT nombre FROM explotaciones WHERE id = ?');
            $stmt->execute([(string) $olivarId]);
            throw new RuntimeException(
                'En «' . (string) $stmt->fetchColumn() . '» solo puedes mirar: no eres dueño, así que no puedes añadir, cambiar ni borrar nada.',
            );
        }
    }
}

/** @param list<string> $olivarIds */
function validarOlivaresParaGastoComun(string $usuarioId, array $olivarIds): void
{
    if (count($olivarIds) < 1) {
        throw new RuntimeException('Elige al menos un olivar. Puede ser uno solo o varios.');
    }
    foreach ($olivarIds as $olivarId) {
        if (!usuarioTieneAccesoOlivar($usuarioId, $olivarId)) {
            throw new RuntimeException('No tienes acceso a uno de los olivares seleccionados.');
        }
        exigirPuedeEditarOlivares($usuarioId, [$olivarId]);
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
    if (count($olivarIds) < 2) {
        throw new RuntimeException(
            'Marca al menos dos olivares para una subvención común.',
        );
    }
    foreach ($olivarIds as $olivarId) {
        if (!usuarioTieneAccesoOlivar($usuarioId, $olivarId)) {
            throw new RuntimeException('No tienes acceso a uno de los olivares seleccionados.');
        }
        exigirPuedeEditarOlivares($usuarioId, [$olivarId]);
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
        $pct = participacionEnOlivar($usuarioId, $olivarId);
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
        'rendimiento' => isset($fila['rendimiento']) && $fila['rendimiento'] !== null
            ? (float) $fila['rendimiento']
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
    if (count($olivarIds) < 2) {
        throw new RuntimeException(
            'Marca al menos un olivar en la liquidación.',
        );
    }
    foreach ($olivarIds as $olivarId) {
        if (!usuarioTieneAccesoOlivar($usuarioId, $olivarId)) {
            throw new RuntimeException('No tienes acceso a uno de los olivares seleccionados.');
        }
        exigirPuedeEditarOlivares($usuarioId, [$olivarId]);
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
            'anio' => (int) ($liquidacion['anio'] ?? 0),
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

/** @return list<int> */
function ejerciciosFormularioUsuario(string $usuarioId): array
{
    $anios = [];
    foreach (ejerciciosConCosechaParaUsuario($usuarioId) as $anio) {
        $anios[$anio] = true;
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
    $liquidacion['olivarIds'] = array_values(array_unique($liquidacion['olivarIds']));
    validarOlivaresParaVentaComun($usuarioId, $liquidacion['olivarIds']);
    $anio = (int) $liquidacion['anio'];
    $kilosVenta = $liquidacion['kilos'] ?? null;
    $reparto = normalizarRepartoVentaComun($liquidacion['reparto'] ?? 'olivas');

    if ($kilosVenta !== null && $kilosVenta > 0) {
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
    $registro = buscarLiquidacionComun($id, $usuarioId);
    if ($registro === null) {
        return false;
    }
    exigirPuedeEditarOlivares($usuarioId, $registro['olivarIds'] ?? []);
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
    $subvencion['olivarIds'] = array_values(array_unique($subvencion['olivarIds']));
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
    $registro = buscarSubvencionComun($id, $usuarioId);
    if ($registro === null) {
        return false;
    }
    exigirPuedeEditarOlivares($usuarioId, $registro['olivarIds'] ?? []);
    eliminarPdfSubvencion($id);
    $bd = obtenerConexion();
    $stmt = $bd->prepare('DELETE FROM subvenciones WHERE id = ? AND explotacion_id IS NULL');
    $stmt->execute([$id]);

    return $stmt->rowCount() > 0;
}

/**
 * Subvenciones del usuario, de un olivar o repartidas entre varios.
 *
 * @return list<array<string, mixed>>
 */
function subvencionesVisiblesParaUsuario(string $usuarioId): array
{
    $bd = obtenerConexion();
    $stmt = $bd->prepare(
        'SELECT DISTINCT s.*
         FROM subvenciones s
         INNER JOIN usuario_explotacion ue ON ue.explotacion_id = s.explotacion_id
         WHERE ue.usuario_id = ?
         ORDER BY s.fecha DESC',
    );
    $stmt->execute([$usuarioId]);

    $resultado = [];
    $vistas = [];
    foreach ($stmt->fetchAll() as $fila) {
        $id = (string) $fila['id'];
        $vistas[$id] = true;
        $subvencion = filaASubvencion($fila);
        $subvencion['olivarIds'] = [(string) $fila['explotacion_id']];
        $resultado[] = $subvencion;
    }

    foreach (subvencionesComunesVisiblesParaUsuario($usuarioId) as $subvencion) {
        if (isset($vistas[$subvencion['id']])) {
            continue;
        }
        $resultado[] = $subvencion;
    }

    usort(
        $resultado,
        fn ($a, $b) => strcmp((string) $b['fecha'], (string) $a['fecha']),
    );

    return $resultado;
}

function buscarSubvencionDelUsuario(string $id, string $usuarioId): ?array
{
    foreach (subvencionesVisiblesParaUsuario($usuarioId) as $subvencion) {
        if ($subvencion['id'] === $id) {
            return $subvencion;
        }
    }

    return null;
}

/**
 * Una ayuda entra en las cosechas (olivares) que se marquen.
 * Con una, el importe es de ese olivar. Con varias, se reparte por olivas.
 *
 * @param array{descripcion: string, importe: float, fecha: string, notas?: ?string, olivarIds: list<string>, id?: string} $subvencion
 */
function guardarSubvencionEnOlivares(array $subvencion, string $usuarioId): string
{
    $olivarIds = array_values(array_unique(array_map('strval', $subvencion['olivarIds'])));
    sort($olivarIds);
    if ($olivarIds === []) {
        throw new RuntimeException('Marca al menos una cosecha a la que entra esta ayuda.');
    }
    foreach ($olivarIds as $olivarId) {
        if (!usuarioTieneAccesoOlivar($usuarioId, $olivarId)) {
            throw new RuntimeException('No tienes acceso a uno de los olivares seleccionados.');
        }
        exigirPuedeEditarOlivares($usuarioId, [$olivarId]);
    }

    $id = (string) ($subvencion['id'] ?? '');
    if ($id !== '' && buscarSubvencionDelUsuario($id, $usuarioId) === null) {
        throw new RuntimeException('Subvención no encontrada.');
    }

    $bd = obtenerConexion();
    if (count($olivarIds) === 1) {
        $olivarId = $olivarIds[0];
        if ($id === '') {
            $id = generarId();
            $bd->prepare(
                'INSERT INTO subvenciones (id, explotacion_id, descripcion, importe, fecha, notas)
                 VALUES (?, ?, ?, ?, ?, ?)',
            )->execute([
                $id,
                $olivarId,
                $subvencion['descripcion'],
                $subvencion['importe'],
                $subvencion['fecha'],
                $subvencion['notas'] ?? null,
            ]);

            return $id;
        }

        $bd->prepare(
            'UPDATE subvenciones
             SET explotacion_id = ?, descripcion = ?, importe = ?, fecha = ?, notas = ?
             WHERE id = ?',
        )->execute([
            $olivarId,
            $subvencion['descripcion'],
            $subvencion['importe'],
            $subvencion['fecha'],
            $subvencion['notas'] ?? null,
            $id,
        ]);
        $bd->prepare('DELETE FROM subvencion_olivares WHERE subvencion_id = ?')->execute([$id]);

        return $id;
    }

    if ($id === '') {
        return guardarSubvencionComun([
            'descripcion' => $subvencion['descripcion'],
            'importe' => $subvencion['importe'],
            'fecha' => $subvencion['fecha'],
            'notas' => $subvencion['notas'] ?? null,
            'olivarIds' => $olivarIds,
        ], $usuarioId);
    }

    $bd->prepare(
        'UPDATE subvenciones
         SET explotacion_id = NULL, descripcion = ?, importe = ?, fecha = ?, notas = ?
         WHERE id = ?',
    )->execute([
        $subvencion['descripcion'],
        $subvencion['importe'],
        $subvencion['fecha'],
        $subvencion['notas'] ?? null,
        $id,
    ]);
    guardarOlivaresDeSubvencionComun($id, $olivarIds);

    return $id;
}

function borrarSubvencionDelUsuario(string $id, string $usuarioId): void
{
    $subvencion = buscarSubvencionDelUsuario($id, $usuarioId);
    if ($subvencion === null) {
        throw new RuntimeException('Subvención no encontrada.');
    }
    exigirPuedeEditarOlivares($usuarioId, $subvencion['olivarIds'] ?? []);
    if (!empty($subvencion['esComun'])) {
        if (!borrarSubvencionComun($id, $usuarioId)) {
            throw new RuntimeException('No se pudo borrar.');
        }

        return;
    }

    eliminarPdfSubvencion($id);
    $bd = obtenerConexion();
    $stmt = $bd->prepare('DELETE FROM subvenciones WHERE id = ? AND explotacion_id = ?');
    $stmt->execute([$id, $subvencion['olivarIds'][0]]);
    if ($stmt->rowCount() < 1) {
        throw new RuntimeException('No se pudo borrar.');
    }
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
    $gasto['olivarIds'] = array_values(array_unique($gasto['olivarIds']));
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
    $registro = buscarGastoComun($id, $usuarioId);
    if ($registro === null) {
        return false;
    }
    exigirPuedeEditarOlivares($usuarioId, $registro['olivarIds'] ?? []);
    eliminarPdfGasto($id);
    $bd = obtenerConexion();
    $stmt = $bd->prepare('DELETE FROM gastos WHERE id = ? AND explotacion_id IS NULL');
    $stmt->execute([$id]);

    return $stmt->rowCount() > 0;
}

/** @param list<string> $olivarIds */
function validarOlivaresParaCosechaComun(string $usuarioId, array $olivarIds): void
{
    if (count($olivarIds) < 2) {
        throw new RuntimeException(
            'Marca al menos dos olivares para una cosecha conjunta.',
        );
    }
    foreach ($olivarIds as $olivarId) {
        if (!usuarioTieneAccesoOlivar($usuarioId, $olivarId)) {
            throw new RuntimeException('No tienes acceso a uno de los olivares seleccionados.');
        }
        exigirPuedeEditarOlivares($usuarioId, [$olivarId]);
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
    $cosecha['olivarIds'] = array_values(array_unique($cosecha['olivarIds']));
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

    exigirPuedeEditarOlivares($usuarioId, array_map('strval', array_keys($grupo['partes'])));
    foreach ($grupo['partes'] as $olivarId => $parte) {
        exigirPuedeBorrarCosechaOlivar($parte['cosechaId'], (string) $olivarId);
    }

    $bd = obtenerConexion();
    $stmt = $bd->prepare('DELETE FROM cosechas WHERE grupo_comun_id = ?');
    $stmt->execute([$grupoId]);

    return $stmt->rowCount() > 0;
}

/** @return list<array<string, mixed>> */
function cosechasDelUsuario(string $usuarioId): array
{
    $bd = obtenerConexion();
    $stmt = $bd->prepare(
        'SELECT c.*, e.nombre, e.mote
         FROM cosechas c
         INNER JOIN explotaciones e ON e.id = c.explotacion_id
         INNER JOIN usuario_explotacion ue ON ue.explotacion_id = c.explotacion_id
         WHERE ue.usuario_id = ?
         ORDER BY c.anio DESC, e.nombre',
    );
    $stmt->execute([$usuarioId]);

    $filas = [];
    foreach ($stmt->fetchAll() as $fila) {
        $cosecha = filaACosecha($fila);
        $cosecha['explotacionId'] = (string) $fila['explotacion_id'];
        $cosecha['nombreOlivar'] = (string) $fila['nombre'];
        $cosecha['moteOlivar'] = $fila['mote'] !== null && $fila['mote'] !== '' ? (string) $fila['mote'] : null;
        $filas[] = $cosecha;
    }

    return $filas;
}

/**
 * Cosechas del usuario agrupadas por ejercicio (año de campaña).
 *
 * @return list<array{anio: int, fechaRegistro: string, notas: ?string, partes: list<array<string, mixed>>}>
 */
function ejerciciosCosechaDelUsuario(string $usuarioId): array
{
    $ejercicios = [];
    foreach (cosechasDelUsuario($usuarioId) as $cosecha) {
        $anio = (int) $cosecha['anio'];
        if (!isset($ejercicios[$anio])) {
            $ejercicios[$anio] = [
                'anio' => $anio,
                'fechaRegistro' => (string) $cosecha['fechaRegistro'],
                'notas' => $cosecha['notas'],
                'partes' => [],
            ];
        }
        $ejercicios[$anio]['partes'][] = $cosecha;
    }

    return array_values($ejercicios);
}

function anioCosechaVisible(string $referencia, string $usuarioId): ?int
{
    if (preg_match('/^\d{4}$/', $referencia) === 1) {
        return (int) $referencia;
    }

    $bd = obtenerConexion();
    $stmt = $bd->prepare(
        'SELECT c.anio
         FROM cosechas c
         INNER JOIN usuario_explotacion ue ON ue.explotacion_id = c.explotacion_id
         WHERE ue.usuario_id = ? AND (c.id = ? OR c.grupo_comun_id = ?)
         LIMIT 1',
    );
    $stmt->execute([$usuarioId, $referencia, $referencia]);
    $anio = $stmt->fetchColumn();

    return $anio === false ? null : (int) $anio;
}

/**
 * Un ejercicio, con las cosechas (olivares) que se marquen.
 * Una sola cosecha queda suelta; varias comparten cierre y grupo.
 *
 * @param array<string, array{kilos: ?float, litrosAceite: ?float, rendimiento?: ?float}> $porOlivar
 */
function guardarEjercicioCosechas(
    int $anio,
    string $fechaRegistro,
    ?string $notas,
    array $porOlivar,
    string $usuarioId,
    ?int $anioAnterior = null,
): void {
    if ($anio < 2000 || $fechaRegistro === '') {
        throw new RuntimeException('Año y fecha de cierre son obligatorios.');
    }

    $olivarIds = array_values(array_unique(array_map('strval', array_keys($porOlivar))));
    sort($olivarIds);
    if ($olivarIds === []) {
        throw new RuntimeException('Marca al menos una cosecha: cada olivar marcado entra en este ejercicio.');
    }
    foreach ($olivarIds as $olivarId) {
        if (!usuarioTieneAccesoOlivar($usuarioId, $olivarId)) {
            throw new RuntimeException('No tienes acceso a uno de los olivares seleccionados.');
        }
        exigirPuedeEditarOlivares($usuarioId, [$olivarId]);
    }

    $anioOrigen = $anioAnterior !== null && $anioAnterior >= 2000 ? $anioAnterior : $anio;
    $bd = obtenerConexion();
    $stmt = $bd->prepare(
        'SELECT c.*
         FROM cosechas c
         INNER JOIN usuario_explotacion ue ON ue.explotacion_id = c.explotacion_id
         WHERE ue.usuario_id = ? AND c.anio = ?',
    );
    $stmt->execute([$usuarioId, $anioOrigen]);
    $existentes = [];
    foreach ($stmt->fetchAll() as $fila) {
        $existentes[(string) $fila['explotacion_id']] = $fila;
    }

    if ($anioAnterior === null && $existentes !== []) {
        throw new RuntimeException('Ese ejercicio ya tiene cosechas. Ábrelo en la lista para cambiar cuáles entran.');
    }

    if ($anio !== $anioOrigen) {
        foreach ($olivarIds as $olivarId) {
            $ocupada = cosechaExistenteEnOlivar($olivarId, $anio);
            $previa = isset($existentes[$olivarId]) ? (string) $existentes[$olivarId]['id'] : null;
            if ($ocupada !== null && $ocupada['id'] !== $previa) {
                throw new RuntimeException(
                    'Ya existe una cosecha del año ' . $anio . ' en «' . etiquetaOlivarDesdeId($olivarId) . '».',
                );
            }
        }
    }

    $gruposPrevios = [];
    foreach ($olivarIds as $olivarId) {
        if (!isset($existentes[$olivarId]) || empty($existentes[$olivarId]['grupo_comun_id'])) {
            continue;
        }
        $gruposPrevios[(string) $existentes[$olivarId]['grupo_comun_id']] = true;
    }
    $grupoId = count($olivarIds) < 2
        ? null
        : (count($gruposPrevios) === 1 ? (string) array_key_first($gruposPrevios) : generarId());

    $bd->beginTransaction();
    try {
        foreach ($existentes as $olivarId => $fila) {
            if (in_array((string) $olivarId, $olivarIds, true)) {
                continue;
            }
            exigirPuedeBorrarCosechaOlivar((string) $fila['id'], (string) $olivarId);
            $bd->prepare('DELETE FROM cosechas WHERE id = ?')->execute([(string) $fila['id']]);
        }

        $insert = $bd->prepare(
            'INSERT INTO cosechas (id, explotacion_id, grupo_comun_id, anio, kilos, litros_aceite, rendimiento, fecha_registro, notas, reparto)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NULL)',
        );
        $update = $bd->prepare(
            'UPDATE cosechas
             SET grupo_comun_id = ?, anio = ?, kilos = ?, litros_aceite = ?, rendimiento = ?, fecha_registro = ?, notas = ?, reparto = NULL
             WHERE id = ?',
        );

        foreach ($olivarIds as $olivarId) {
            $kilos = $porOlivar[$olivarId]['kilos'] ?? null;
            $litros = $porOlivar[$olivarId]['litrosAceite'] ?? null;
            $rendimiento = $porOlivar[$olivarId]['rendimiento'] ?? null;
            if (isset($existentes[$olivarId])) {
                $update->execute([
                    $grupoId,
                    $anio,
                    $kilos,
                    $litros,
                    $rendimiento,
                    $fechaRegistro,
                    $notas,
                    (string) $existentes[$olivarId]['id'],
                ]);
                continue;
            }
            $insert->execute([
                generarId(),
                $olivarId,
                $grupoId,
                $anio,
                $kilos,
                $litros,
                $rendimiento,
                $fechaRegistro,
                $notas,
            ]);
        }

        $revisar = $gruposPrevios;
        if ($grupoId !== null) {
            $revisar[$grupoId] = true;
        }
        $contar = $bd->prepare('SELECT COUNT(*) FROM cosechas WHERE grupo_comun_id = ?');
        $soltar = $bd->prepare('UPDATE cosechas SET grupo_comun_id = NULL WHERE grupo_comun_id = ?');
        foreach (array_keys($revisar) as $grupo) {
            $contar->execute([$grupo]);
            if ((int) $contar->fetchColumn() === 1) {
                $soltar->execute([$grupo]);
            }
        }

        $bd->commit();
    } catch (Throwable $e) {
        if ($bd->inTransaction()) {
            $bd->rollBack();
        }
        throw $e;
    }
}

function borrarEjercicioCosechas(int $anio, string $usuarioId): void
{
    $bd = obtenerConexion();
    $stmt = $bd->prepare(
        'SELECT c.id, c.explotacion_id
         FROM cosechas c
         INNER JOIN usuario_explotacion ue ON ue.explotacion_id = c.explotacion_id
         WHERE ue.usuario_id = ? AND c.anio = ?',
    );
    $stmt->execute([$usuarioId, $anio]);
    $filas = $stmt->fetchAll();
    if ($filas === []) {
        throw new RuntimeException('No hay cosechas en ese ejercicio.');
    }
    exigirPuedeEditarOlivares($usuarioId, array_map('strval', array_column($filas, 'explotacion_id')));

    foreach ($filas as $fila) {
        exigirPuedeBorrarCosechaOlivar((string) $fila['id'], (string) $fila['explotacion_id']);
    }

    $borrar = $bd->prepare('DELETE FROM cosechas WHERE id = ?');
    foreach ($filas as $fila) {
        $borrar->execute([(string) $fila['id']]);
    }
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
            'Esta cosecha forma parte de un ejercicio con varias cosechas. Edítala desde Cosechas.',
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
            'Esta cosecha forma parte de un ejercicio con varias cosechas. Bórrala desde Cosechas.',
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
            $anios[(int) ($liquidacion['anio'] ?? 0)] = true;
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
        'rendimientoGraso' => $cosecha !== null ? ($cosecha['rendimiento'] ?? null) : null,
        'costeKg' => $kilosCosecha > 0 ? $gastos / $kilosCosecha : null,
        'margenKg' => $kilosCosecha > 0 ? ($ingresos - $gastos) / $kilosCosecha : null,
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
            if ((int) ($liquidacion['anio'] ?? 0) === $anio) {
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


require_once __DIR__ . '/graficas.php';

/**
 * Estudio de una campaña: de dónde sale el dinero, qué movió el beneficio,
 * cómo queda la cosecha, el gasto y cada finca frente al resto.
 *
 * @param array<string, mixed> $m
 * @param array<string, mixed>|null $anterior
 * @param array<string, ?float> $media
 * @param list<array<string, mixed>> $otrosCerrados
 * @param array<string, array{olivas: ?int, m2: ?float}> $fichas
 * @return array<string, mixed>
 */
function estudioDeCampana(array $m, ?array $anterior, array $media, array $otrosCerrados, array $fichas): array
{
    $euro = static fn (float $n): string => formatearEuro($n);
    $firmado = static function (float $n): string {
        if (abs($n) < 0.5) {
            return formatearEuro(0);
        }

        return ($n > 0 ? '+' : '−') . formatearEuro(abs($n));
    };
    $pctTxt = static function (float $n): string {
        return number_format($n, 0, ',', '.') . ' %';
    };
    $mediaDe = static function (array $lista, callable $valor): ?float {
        $nums = [];
        foreach ($lista as $item) {
            $n = $valor($item);
            if ($n === null) {
                continue;
            }
            $nums[] = (float) $n;
        }
        if ($nums === []) {
            return null;
        }

        return array_sum($nums) / count($nums);
    };
    $olivasDe = static function (array $camp) use ($fichas): int {
        $suma = 0;
        foreach ($camp['desglose'] ?? [] as $parte) {
            $suma += (int) ($fichas[(string) $parte['id']]['olivas'] ?? 0);
        }

        return $suma;
    };

    $ingresos = (float) $m['ingresos'];
    $margen = $ingresos > 0 ? $m['beneficio'] / $ingresos * 100 : null;
    $cobertura = $m['gastos'] > 0 ? $m['ventas'] / $m['gastos'] * 100 : null;
    $pesoAyudas = $ingresos > 0 ? $m['ayudas'] / $ingresos * 100 : null;
    $beneficioKg = $m['kg'] > 0 ? $m['beneficio'] / $m['kg'] : null;
    $gastoKg = $m['kg'] > 0 ? $m['gastos'] / $m['kg'] : null;
    $olivas = $olivasDe($m);
    $kgPorOliva = $olivas > 0 && $m['kg'] > 0 ? $m['kg'] / $olivas : null;
    $litros100 = $m['rendimiento'] !== null ? (float) $m['rendimiento'] * 100 : null;
    $euroLitro = ($m['litros'] ?? null) !== null && (float) $m['litros'] > 0 ? $m['ventas'] / (float) $m['litros'] : null;

    $mediaMargen = $mediaDe($otrosCerrados, static fn (array $c): ?float => $c['ingresos'] > 0 ? $c['beneficio'] / $c['ingresos'] * 100 : null);
    $mediaCobertura = $mediaDe($otrosCerrados, static fn (array $c): ?float => $c['gastos'] > 0 ? $c['ventas'] / $c['gastos'] * 100 : null);
    $mediaPeso = $mediaDe($otrosCerrados, static fn (array $c): ?float => $c['ingresos'] > 0 ? $c['ayudas'] / $c['ingresos'] * 100 : null);
    $mediaBenefKg = $mediaDe($otrosCerrados, static fn (array $c): ?float => $c['kg'] > 0 ? $c['beneficio'] / $c['kg'] : null);
    $mediaGastoKg = $mediaDe($otrosCerrados, static fn (array $c): ?float => $c['kg'] > 0 ? $c['gastos'] / $c['kg'] : null);
    $mediaKgOliva = $mediaDe($otrosCerrados, static function (array $c) use ($olivasDe): ?float {
        $ol = $olivasDe($c);

        return $ol > 0 && $c['kg'] > 0 ? $c['kg'] / $ol : null;
    });
    $mediaLitros100 = $media['rendimiento'] !== null ? (float) $media['rendimiento'] * 100 : null;

    $frente = static function (float $valor, ?float $base, string $unidad = '%'): string {
        if ($base === null) {
            return '';
        }
        if ($unidad === 'pp' && abs($valor - $base) < 0.5) {
            return 'En la media';
        }
        if ($unidad !== 'pp' && abs($base) >= 0.0001 && abs(($valor - $base) / abs($base)) < 0.01) {
            return 'En la media';
        }
        if ($unidad === 'pp') {
            $delta = $valor - $base;

            return ($delta > 0 ? '+' : '−') . number_format(abs($delta), 0, ',', '.') . ' puntos frente a la media';
        }
        $pct = ($valor - $base) / abs($base) * 100;

        return ($pct > 0 ? '+' : '') . number_format($pct, 0, ',', '.') . ' % frente a la media';
    };

    $ratios = [];
    if ($margen !== null) {
        $ratios[] = ['etiqueta' => 'Margen', 'valor' => $pctTxt($margen), 'nota' => 'Beneficio sobre todo lo que entra. ' . $frente($margen, $mediaMargen, 'pp')];
    }
    if ($cobertura !== null) {
        $notaCobertura = $cobertura >= 100
            ? 'La venta cubre el gasto por sí sola. '
            : 'Del gasto. El resto lo ponen las ayudas o queda en pérdida. ';
        $ratios[] = ['etiqueta' => 'La venta cubre', 'valor' => $pctTxt($cobertura), 'nota' => $notaCobertura . $frente($cobertura, $mediaCobertura, 'pp')];
    }
    if ($pesoAyudas !== null) {
        $ratios[] = ['etiqueta' => 'Peso de las ayudas', 'valor' => $pctTxt($pesoAyudas), 'nota' => 'De los ingresos. ' . $frente($pesoAyudas, $mediaPeso, 'pp')];
    }
    if ($beneficioKg !== null) {
        $ratios[] = ['etiqueta' => 'Beneficio por kg', 'valor' => $euro($beneficioKg), 'nota' => 'Sobre lo cosechado, no solo lo vendido. ' . $frente($beneficioKg, $mediaBenefKg)];
    }
    if ($gastoKg !== null) {
        $ratios[] = ['etiqueta' => 'Gasto por kg', 'valor' => $euro($gastoKg), 'nota' => 'Lo que cuesta cada kilo cosechado. ' . $frente($gastoKg, $mediaGastoKg)];
    }
    if ($litros100 !== null) {
        $ratios[] = ['etiqueta' => 'Aceite', 'valor' => number_format($litros100, 1, ',', '.') . ' L', 'nota' => 'Litros por cada 100 kg. ' . ($mediaLitros100 !== null ? 'Media ' . number_format($mediaLitros100, 1, ',', '.') . ' L.' : '')];
    }
    if ($kgPorOliva !== null) {
        $ratios[] = ['etiqueta' => 'Kg por oliva', 'valor' => number_format($kgPorOliva, 1, ',', '.'), 'nota' => $mediaKgOliva !== null ? $frente($kgPorOliva, $mediaKgOliva) : 'Cosecha repartida entre las olivas de las fincas del año.'];
    }
    if ($euroLitro !== null && $m['ventas'] >= 0.5) {
        $ratios[] = ['etiqueta' => 'Venta por litro', 'valor' => $euro($euroLitro), 'nota' => 'Lo cobrado por la aceituna dividido entre los litros de aceite.'];
    }

    $bloques = [];
    $dinero = 'Entraron ' . $euro($ingresos) . ': ' . $euro($m['ventas']) . ' de aceituna y ' . $euro($m['ayudas']) . ' de ayudas.';
    if ($pesoAyudas !== null) {
        $dinero .= ' Las ayudas son el ' . $pctTxt($pesoAyudas) . ' de los ingresos.';
    }
    if ($cobertura !== null) {
        $sinAyudas = $m['ventas'] - $m['gastos'];
        $dinero .= ' La venta cubre el ' . $pctTxt($cobertura) . ' del gasto.';
        if ($sinAyudas >= 0) {
            $dinero .= ' Sin las ayudas, la aceituna aún dejaría ' . $euro($sinAyudas) . '.';
        } else {
            $dinero .= ' Sin las ayudas, el año quedaría en ' . $euro($sinAyudas) . '.';
        }
    }
    if ($margen !== null && $mediaMargen !== null) {
        $dinero .= ' El margen es del ' . $pctTxt($margen) . ', frente al ' . $pctTxt($mediaMargen) . ' de media en las otras campañas cerradas.';
    }
    $bloques[] = ['titulo' => 'De dónde sale el dinero', 'texto' => $dinero];

    $puente = [];
    if ($anterior !== null) {
        $deltaVenta = $m['ventas'] - $anterior['ventas'];
        $deltaAyuda = $m['ayudas'] - $anterior['ayudas'];
        $deltaGasto = $m['gastos'] - $anterior['gastos'];
        $deltaBenef = $m['beneficio'] - $anterior['beneficio'];
        $detalleVenta = 'Cambia lo cobrado por la aceituna.';
        if ($m['precio'] !== null && $anterior['precio'] !== null) {
            $efectoPrecio = ($m['precio'] - $anterior['precio']) * $m['kgLiq'];
            $efectoKilos = ($m['kgLiq'] - $anterior['kgLiq']) * $anterior['precio'];
            $detalleVenta = 'El precio ' . ($efectoPrecio >= 0 ? 'aporta ' : 'resta ') . $euro(abs($efectoPrecio))
                . ' y los kilos vendidos ' . ($efectoKilos >= 0 ? 'aportan ' : 'restan ') . $euro(abs($efectoKilos)) . '.';
        } elseif ($m['abierta'] && $m['kgLiq'] <= 0) {
            $detalleVenta = 'Este año todavía no hay kilos vendidos con los que comparar el precio.';
        }
        $puente[] = ['concepto' => 'Venta de aceituna', 'efecto' => $firmado($deltaVenta), 'detalle' => $detalleVenta];
        $puente[] = ['concepto' => 'Ayudas', 'efecto' => $firmado($deltaAyuda), 'detalle' => $deltaAyuda >= 0 ? 'Entran más ayudas que en ' . $anterior['anio'] . '.' : 'Entran menos ayudas que en ' . $anterior['anio'] . '.'];
        $puente[] = [
            'concepto' => 'Gastos',
            'efecto' => $firmado(-$deltaGasto),
            'detalle' => 'El gasto ' . ($deltaGasto >= 0 ? 'sube ' : 'baja ') . $euro(abs($deltaGasto)) . ', y eso ' . ($deltaGasto >= 0 ? 'resta' : 'suma') . ' beneficio.',
        ];
        $puente[] = ['concepto' => 'Beneficio', 'efecto' => $firmado($deltaBenef), 'detalle' => 'Suma de los tres efectos. Debe coincidir con la diferencia entre los dos años.'];

        $mayor = null;
        foreach ([['la venta', $deltaVenta], ['las ayudas', $deltaAyuda], ['el gasto', -$deltaGasto]] as $pieza) {
            if ($mayor === null || abs($pieza[1]) > abs($mayor[1])) {
                $mayor = $pieza;
            }
        }
        $movio = ($m['abierta'] ? 'En las cuentas, sin la aceituna que falta por vender, el beneficio ' : 'Frente a ' . $anterior['anio'] . ', el beneficio ')
            . ($deltaBenef >= 0 ? 'sube ' : 'baja ') . $euro(abs($deltaBenef))
            . ($m['abierta'] ? ' respecto a ' . $anterior['anio'] . '.' : '.');
        if ($mayor !== null && abs($mayor[1]) >= 1) {
            $verboMueve = str_starts_with((string) $mayor[0], 'las ') ? 'son' : 'es';
            $movio .= ' Lo que más lo mueve ' . $verboMueve . ' ' . $mayor[0] . ' (' . $firmado($mayor[1]) . ').';
        }
        if ($m['precio'] !== null && $anterior['precio'] !== null) {
            $movio .= ' ' . $detalleVenta;
        } elseif ($m['kgLiq'] <= 0) {
            $movio .= ' La venta cae en las cuentas porque este año todavía no se ha cobrado aceituna.';
        }
        $bloques[] = ['titulo' => 'Qué movió el beneficio', 'texto' => $movio];
    }

    $cosecha = 'Se cosecharon ' . formatearKg($m['kg']) . '.';
    if ($media['kg'] !== null && $m['kg'] > 0) {
        $cosecha .= ' La media de las otras campañas cerradas es ' . formatearKg($media['kg']) . ' (' . $frente($m['kg'], $media['kg']) . ').';
    }
    if ($anterior !== null) {
        $cosecha .= ' En ' . $anterior['anio'] . ' fueron ' . formatearKg($anterior['kg']) . '.';
    }
    if ($litros100 !== null) {
        $cosecha .= ' De cada 100 kg salieron ' . number_format($litros100, 1, ',', '.') . ' litros de aceite';
        if ($mediaLitros100 !== null) {
            $cosecha .= ' (media ' . number_format($mediaLitros100, 1, ',', '.') . ' L)';
        }
        $cosecha .= '.';
    }
    if ($kgPorOliva !== null) {
        $cosecha .= ' Toca a ' . number_format($kgPorOliva, 1, ',', '.') . ' kg por oliva';
        if ($mediaKgOliva !== null) {
            $cosecha .= ' (media ' . number_format($mediaKgOliva, 1, ',', '.') . ')';
        }
        $cosecha .= '.';
    }
    if ($m['kg'] > 0) {
        $cosecha .= ' Se ha vendido el ' . $pctTxt($m['kgLiq'] / $m['kg'] * 100) . ' de la cosecha.';
    }
    if ($m['abierta'] && $m['kgPend'] > 0 && $media['precio'] !== null) {
        $valorMedia = $m['kgPend'] * $media['precio'];
        $cosecha .= ' Lo pendiente, al precio medio de las campañas cerradas (' . $euro($media['precio']) . '/kg), valdría ' . $euro($valorMedia) . ' y el año quedaría cerca de ' . $euro($m['beneficio'] + $valorMedia) . '.';
        $ultimo = null;
        foreach ($otrosCerrados as $cerrado) {
            if ($cerrado['precio'] === null) {
                continue;
            }
            if ($ultimo === null || $cerrado['anio'] > $ultimo['anio']) {
                $ultimo = $cerrado;
            }
        }
        if ($ultimo !== null) {
            $valorUltimo = $m['kgPend'] * $ultimo['precio'];
            $cosecha .= ' Al precio de ' . $ultimo['anio'] . ' (' . $euro($ultimo['precio']) . '/kg) valdría ' . $euro($valorUltimo) . ' y el año quedaría cerca de ' . $euro($m['beneficio'] + $valorUltimo) . '.';
        }
        if ($media['beneficio'] !== null) {
            $falta = $media['beneficio'] - $m['ayudas'] + $m['gastos'] - $m['ventas'];
            $precioMeta = $falta / $m['kgPend'];
            if ($precioMeta <= 0) {
                $cosecha .= ' Aunque no se vendiera nada más, el beneficio contable ya está por encima de la media.';
            } else {
                $cosecha .= ' Para igualar el beneficio medio (' . $euro($media['beneficio']) . '), lo que queda tendría que cobrarse a ' . $euro($precioMeta) . '/kg.';
            }
        }
    }
    if ($m['kg'] > 0) {
        $bloques[] = ['titulo' => 'La cosecha', 'texto' => $cosecha];
    }

    $nombresCat = array_keys($m['categorias']);
    if ($anterior !== null) {
        $nombresCat = array_values(array_unique(array_merge($nombresCat, array_keys($anterior['categorias']))));
    }
    foreach ($otrosCerrados as $cerrado) {
        $nombresCat = array_values(array_unique(array_merge($nombresCat, array_keys($cerrado['categorias']))));
    }
    $partidas = [];
    $sumaPartidas = array_sum($m['categorias']);
    foreach ($nombresCat as $nombre) {
        $importe = (float) ($m['categorias'][$nombre] ?? 0);
        $antImporte = $anterior !== null ? (float) ($anterior['categorias'][$nombre] ?? 0) : 0.0;
        if ($importe <= 0 && $antImporte <= 0) {
            continue;
        }
        $sumaOtros = 0.0;
        foreach ($otrosCerrados as $cerrado) {
            $sumaOtros += (float) ($cerrado['categorias'][$nombre] ?? 0);
        }
        $mediaCat = $otrosCerrados !== [] ? $sumaOtros / count($otrosCerrados) : null;
        $antCat = $anterior !== null ? (float) ($anterior['categorias'][$nombre] ?? 0) : null;
        $partidas[] = [
            'nombre' => (string) $nombre,
            'importe' => $euro($importe),
            'importeNum' => $importe,
            'parte' => $sumaPartidas > 0 ? $pctTxt($importe / $sumaPartidas * 100) : '—',
            'anterior' => $antCat === null ? '—' : $euro($antCat),
            'delta' => $antCat === null ? '—' : $firmado($importe - $antCat),
            'media' => $mediaCat === null ? '—' : $euro($mediaCat),
        ];
    }
    usort($partidas, static fn (array $a, array $b): int => $b['importeNum'] <=> $a['importeNum']);

    $gastoTxt = 'Los gastos suman ' . $euro($m['gastos']) . '.';
    if ($gastoKg !== null) {
        $gastoTxt .= ' Sale a ' . $euro($gastoKg) . ' por kilo cosechado';
        if ($mediaGastoKg !== null) {
            $gastoTxt .= ' (media ' . $euro($mediaGastoKg) . ')';
        }
        $gastoTxt .= '.';
    }
    if ($partidas !== [] && $partidas[0]['importeNum'] > 0 && $sumaPartidas > 0) {
        $gastoTxt .= ' La partida mayor es ' . $partidas[0]['nombre'] . ', ' . $partidas[0]['importe'] . ' (' . $partidas[0]['parte'] . ').';
    }
    if ($anterior !== null && $partidas !== []) {
        $subeMas = null;
        $bajaMas = null;
        foreach ($partidas as $partida) {
            if ($partida['delta'] === '—') {
                continue;
            }
            $ant = (float) ($anterior['categorias'][$partida['nombre']] ?? 0);
            $delta = $partida['importeNum'] - $ant;
            if ($subeMas === null || $delta > $subeMas['delta']) {
                $subeMas = ['nombre' => $partida['nombre'], 'delta' => $delta];
            }
            if ($bajaMas === null || $delta < $bajaMas['delta']) {
                $bajaMas = ['nombre' => $partida['nombre'], 'delta' => $delta];
            }
        }
        if ($subeMas !== null && $subeMas['delta'] >= 50) {
            $gastoTxt .= ' Lo que más sube respecto a ' . $anterior['anio'] . ' es ' . $subeMas['nombre'] . ' (' . $firmado($subeMas['delta']) . ').';
        }
        if ($bajaMas !== null && $bajaMas['delta'] <= -50 && ($subeMas === null || $bajaMas['nombre'] !== $subeMas['nombre'])) {
            $gastoTxt .= ' Lo que más baja es ' . $bajaMas['nombre'] . ' (' . $firmado($bajaMas['delta']) . ').';
        }
    }
    if ($m['gastos'] > 0) {
        $bloques[] = ['titulo' => 'El gasto', 'texto' => $gastoTxt];
    }

    $fincas = [];
    $desglose = $m['desglose'];
    $beneficioTotal = 0.0;
    foreach ($desglose as $parte) {
        $beneficioTotal += (float) $parte['beneficio'];
    }
    foreach ($desglose as $parte) {
        $kgF = (float) ($parte['kilosCosecha'] ?? 0);
        $olivasF = (int) ($fichas[(string) $parte['id']]['olivas'] ?? 0);
        $gastosF = (float) ($parte['gastos'] ?? 0);
        $benefF = (float) $parte['beneficio'];
        $pendF = (float) ($parte['kilosPendientes'] ?? max(0, $kgF - (float) ($parte['kilosLiquidados'] ?? 0)));
        $parteBenef = abs($beneficioTotal) >= 1 ? $benefF / $beneficioTotal * 100 : null;
        $fincas[] = [
            'nombre' => (string) $parte['nombre'],
            'beneficio' => $euro($benefF),
            'beneficioNum' => $benefF,
            'ventas' => $euro((float) ($parte['ingresosVentas'] ?? 0)),
            'ayudas' => $euro((float) ($parte['subvenciones'] ?? 0)),
            'gastos' => $euro($gastosF),
            'kilos' => formatearKg($kgF),
            'pendientes' => formatearKg($pendF),
            'beneficioKg' => $kgF > 0 ? $euro($benefF / $kgF) : '—',
            'gastoKg' => $kgF > 0 ? $euro($gastosF / $kgF) : '—',
            'kgPorOliva' => $olivasF > 0 && $kgF > 0 ? number_format($kgF / $olivasF, 1, ',', '.') : '—',
            'parte' => $parteBenef === null ? '—' : $pctTxt($parteBenef),
            'tono' => $benefF < 0 ? 'mal' : '',
        ];
    }
    usort($fincas, static fn (array $a, array $b): int => $b['beneficioNum'] <=> $a['beneficioNum']);
    $fincasTexto = '';
    if (count($fincas) > 1) {
        $mejor = $fincas[0];
        $peor = $fincas[count($fincas) - 1];
        $mismoSigno = true;
        $signoFinca = null;
        foreach ($fincas as $finca) {
            if (abs($finca['beneficioNum']) < 1) {
                continue;
            }
            $signo = $finca['beneficioNum'] > 0 ? 1 : -1;
            if ($signoFinca === null) {
                $signoFinca = $signo;
            } elseif ($signoFinca !== $signo) {
                $mismoSigno = false;
            }
        }
        if ($mismoSigno && $signoFinca === 1 && $mejor['parte'] !== '—') {
            $fincasTexto = $mejor['nombre'] . ' aporta ' . $mejor['parte'] . ' del beneficio (' . $mejor['beneficio'] . ', ' . $mejor['beneficioKg'] . ' por kg cosechado).';
        } else {
            $fincasTexto = $mejor['nombre'] . ' queda en ' . $mejor['beneficio'] . ' (' . $mejor['beneficioKg'] . ' por kg cosechado).';
        }
        $fincasTexto .= ' ' . $peor['nombre'] . ' queda en ' . $peor['beneficio'] . ' (' . $peor['beneficioKg'] . ' por kg).';
        $eurosPorKg = static function (string $texto): ?float {
            $limpio = str_replace(['€', ' ', '.'], '', $texto);
            $limpio = str_replace(',', '.', $limpio);
            $limpio = str_replace('−', '-', $limpio);

            return is_numeric($limpio) ? (float) $limpio : null;
        };
        $kgMejor = $eurosPorKg(str_replace(' ', '', $mejor['kgPorOliva']));
        $kgPeor = $eurosPorKg(str_replace(' ', '', $peor['kgPorOliva']));
        $euroMejor = $eurosPorKg($mejor['beneficioKg']);
        $euroPeor = $eurosPorKg($peor['beneficioKg']);
        $rendimientoParejo = $kgMejor !== null && $kgPeor !== null && abs($kgMejor) > 0 && abs($kgMejor - $kgPeor) / abs($kgMejor) < 0.08;
        $margenParejo = $euroMejor !== null && $euroPeor !== null && abs($euroMejor) > 0.05 && abs($euroMejor - $euroPeor) / abs($euroMejor) < 0.08;
        if ($rendimientoParejo && $margenParejo) {
            $fincasTexto .= ' Por kilo y por oliva quedan parejas: la diferencia de dinero es el tamaño de cada finca.';
        } elseif ($kgMejor !== null && $kgPeor !== null && abs($kgMejor - $kgPeor) / max(abs($kgMejor), 0.01) >= 0.08) {
            $fincasTexto .= ' En kilos por oliva, ' . $mejor['nombre'] . ' da ' . $mejor['kgPorOliva'] . ' y ' . $peor['nombre'] . ' da ' . $peor['kgPorOliva'] . '.';
        }
        $bloques[] = ['titulo' => 'Las fincas', 'texto' => $fincasTexto];
    }

    $puesto = '';
    $ranking = $otrosCerrados;
    if (!$m['abierta']) {
        $ranking[] = $m;
    }
    usort($ranking, static fn (array $a, array $b): int => $b['beneficio'] <=> $a['beneficio']);
    if (!$m['abierta'] && count($ranking) > 1) {
        $lugar = 1;
        foreach ($ranking as $i => $camp) {
            if ((int) $camp['anio'] === (int) $m['anio']) {
                $lugar = $i + 1;
                break;
            }
        }
        $mejorAnio = $ranking[0];
        $peorAnio = $ranking[count($ranking) - 1];
        $puesto = 'Entre las ' . count($ranking) . ' campañas cerradas, este beneficio es el ' . $lugar . '.º.';
        if ((int) $mejorAnio['anio'] !== (int) $m['anio']) {
            $puesto .= ' El mejor es ' . $mejorAnio['anio'] . ' (' . $euro($mejorAnio['beneficio']) . '), a ' . $euro($mejorAnio['beneficio'] - $m['beneficio']) . '.';
        } else {
            $puesto .= ' Es el mejor de la serie.';
        }
        if ((int) $peorAnio['anio'] !== (int) $m['anio']) {
            $puesto .= ' El más flojo es ' . $peorAnio['anio'] . ' (' . $euro($peorAnio['beneficio']) . ').';
        } else {
            $puesto .= ' Es el más flojo de la serie.';
        }
    } elseif ($m['abierta']) {
        $puesto = 'No entra en el ranking: la campaña no está cerrada y el beneficio contable no es el resultado del año.';
    }

    return [
        'ratios' => $ratios,
        'puente' => $puente,
        'puesto' => $puesto,
        'bloques' => $bloques,
        'partidas' => $partidas,
        'fincas' => $fincas,
    ];
}

/**
 * Lectura de todas las campañas juntas.
 *
 * @param array<int, array<string, mixed>> $metricas
 * @return array{texto: string, cifras: list<array{etiqueta: string, valor: string, nota: string}>}
 */
function panoramaDeNegocio(array $metricas): array
{
    $cerrados = array_values(array_filter(
        $metricas,
        static fn (array $m): bool => !$m['abierta'] && ($m['ingresos'] > 0 || $m['gastos'] > 0 || $m['kg'] > 0),
    ));
    if ($cerrados === []) {
        return ['texto' => '', 'cifras' => []];
    }
    usort($cerrados, static fn (array $a, array $b): int => $a['anio'] <=> $b['anio']);
    $mejor = $cerrados[0];
    $peor = $cerrados[0];
    $sumaBenef = 0.0;
    $sumaIngresos = 0.0;
    $sumaAyudas = 0.0;
    $sumaVentas = 0.0;
    $precios = [];
    foreach ($cerrados as $camp) {
        $sumaBenef += $camp['beneficio'];
        $sumaIngresos += $camp['ingresos'];
        $sumaAyudas += $camp['ayudas'];
        $sumaVentas += $camp['ventas'];
        if ($camp['beneficio'] > $mejor['beneficio']) {
            $mejor = $camp;
        }
        if ($camp['beneficio'] < $peor['beneficio']) {
            $peor = $camp;
        }
        if ($camp['precio'] !== null) {
            $precios[] = $camp['precio'];
        }
    }
    $n = count($cerrados);
    $mediaBenef = $sumaBenef / $n;
    $peso = $sumaIngresos > 0 ? $sumaAyudas / $sumaIngresos * 100 : null;
    $texto = 'En las ' . $n . ' campañas cerradas el beneficio medio es ' . formatearEuro($mediaBenef) . '.';
    $texto .= ' El mejor año es ' . $mejor['anio'] . ' (' . formatearEuro($mejor['beneficio']) . ') y el más flojo ' . $peor['anio'] . ' (' . formatearEuro($peor['beneficio']) . ').';
    if ($peso !== null) {
        $texto .= ' Las ayudas son el ' . number_format($peso, 0, ',', '.') . ' % de todo lo que ha entrado; la aceituna, el resto.';
    }
    if ($n >= 4) {
        $mitad = intdiv($n, 2);
        $antiguos = array_slice($cerrados, 0, $mitad);
        $recientes = array_slice($cerrados, -$mitad);
        $mediaAntigua = array_sum(array_column($antiguos, 'beneficio')) / count($antiguos);
        $mediaReciente = array_sum(array_column($recientes, 'beneficio')) / count($recientes);
        $texto .= ' Las ' . count($recientes) . ' últimas campañas cerradas dejan de media ' . formatearEuro($mediaReciente)
            . ', frente a ' . formatearEuro($mediaAntigua) . ' de las ' . count($antiguos) . ' primeras.';
        if ($mediaReciente > $mediaAntigua * 1.08) {
            $texto .= ' El negocio, en los años ya cobrados, va a mejor.';
        } elseif ($mediaReciente < $mediaAntigua * 0.92) {
            $texto .= ' El negocio, en los años ya cobrados, va a peor.';
        } else {
            $texto .= ' El nivel de los años ya cobrados se mantiene.';
        }
    }
    $abiertas = array_values(array_filter($metricas, static fn (array $m): bool => $m['abierta']));
    if ($abiertas !== []) {
        $nombres = array_map(static fn (array $m): string => (string) $m['anio'], $abiertas);
        rsort($nombres);
        $texto .= ' ' . (count($nombres) === 1 ? 'Queda abierta la campaña ' : 'Quedan abiertas las campañas ') . implode(' y ', $nombres) . ': su beneficio contable no se puede leer como el resultado del año.';
    }
    $precioMedio = $precios !== [] ? array_sum($precios) / count($precios) : null;

    return [
        'texto' => $texto,
        'cifras' => [
            ['etiqueta' => 'Beneficio medio', 'valor' => formatearEuro($mediaBenef), 'nota' => 'Solo campañas cerradas'],
            ['etiqueta' => 'Mejor año', 'valor' => (string) $mejor['anio'], 'nota' => formatearEuro($mejor['beneficio'])],
            ['etiqueta' => 'Año más flojo', 'valor' => (string) $peor['anio'], 'nota' => formatearEuro($peor['beneficio'])],
            ['etiqueta' => 'Peso de las ayudas', 'valor' => $peso === null ? '—' : number_format($peso, 0, ',', '.') . ' %', 'nota' => 'De todos los ingresos cerrados'],
            ['etiqueta' => 'Precio medio', 'valor' => $precioMedio === null ? '—' : formatearEuro($precioMedio) . '/kg', 'nota' => 'Media de los años ya vendidos'],
        ],
    ];
}

/**
 * Cómo va el negocio, campaña a campaña.
 * Cada año se contrasta con el anterior y con la media de las otras campañas ya vendidas.
 *
 * @return array{
 *     anios: list<array<string, mixed>>,
 *     serie: array{etiquetas: list<string>, beneficio: list<float>, gastos: list<float>, ventas: list<float>}
 * }
 */
function informeDeNegocio(string $usuarioId, ?string $soloOlivarId = null): array
{
    $resumen = resumenPorAnioTodosOlivares($usuarioId, false, $soloOlivarId);
    $panel = datosPanel($usuarioId, false, $soloOlivarId);
    $metricas = [];

    foreach ($resumen['porAnio'] as $fila) {
        $anio = (int) $fila['anio'];
        $ventas = (float) $fila['ingresosVentas'];
        $ayudas = (float) $fila['subvenciones'];
        $gastos = (float) $fila['gastos'];
        $beneficio = (float) $fila['beneficio'];
        $kg = (float) $fila['kilosCosecha'];
        $kgLiq = (float) $fila['kilosLiquidados'];
        $ratioVenta = $kg > 0 ? $kgLiq / $kg : null;
        $metricas[$anio] = [
            'anio' => $anio,
            'ventas' => $ventas,
            'ayudas' => $ayudas,
            'gastos' => $gastos,
            'beneficio' => $beneficio,
            'ingresos' => $ventas + $ayudas,
            'kg' => $kg,
            'kgLiq' => $kgLiq,
            'kgPend' => (float) $fila['kilosPendientes'],
            'litros' => $fila['litrosAceite'] ?? null,
            'rendimiento' => $fila['rendimientoLitrosKg'] ?? null,
            'precio' => $kgLiq > 0 ? $ventas / $kgLiq : null,
            'abierta' => $kg > 0 && ($ratioVenta === null || $ratioVenta < 0.5),
            'desglose' => $fila['desglose'] ?? [],
            'categorias' => $panel['gastosCategoriaPorAnio'][$anio] ?? [],
        ];
    }

    $fichas = [];
    foreach (explotacionesDelUsuario($usuarioId) as $olivar) {
        $idFicha = (string) $olivar['id'];
        if ($soloOlivarId !== null && $idFicha !== $soloOlivarId) {
            continue;
        }
        $fichas[$idFicha] = [
            'olivas' => ($olivar['num_olivas'] ?? null) !== null && $olivar['num_olivas'] !== '' ? (int) $olivar['num_olivas'] : null,
            'm2' => ($olivar['superficie_m2'] ?? null) !== null && $olivar['superficie_m2'] !== '' ? (float) $olivar['superficie_m2'] : null,
        ];
    }

    $orden = array_keys($metricas);
    sort($orden, SORT_NUMERIC);
    $cerrados = array_values(array_filter(
        $metricas,
        static fn (array $m): bool => !$m['abierta'] && ($m['ingresos'] > 0 || $m['gastos'] > 0 || $m['kg'] > 0),
    ));

    $mediaDe = static function (array $lista, string $clave): ?float {
        $valores = [];
        foreach ($lista as $m) {
            if (($m[$clave] ?? null) === null) {
                continue;
            }
            $valores[] = (float) $m[$clave];
        }
        if ($valores === []) {
            return null;
        }

        return array_sum($valores) / count($valores);
    };

    $notaPct = static function (float $valor, ?float $base): string {
        if ($base === null) {
            return 'Sin otras campañas para contrastar';
        }
        if (abs($base) < 0.0001) {
            return 'Sin media con la que contrastar';
        }
        $pct = ($valor - $base) / abs($base) * 100;
        if (abs($pct) < 1) {
            return 'en la media';
        }
        $signo = $pct > 0 ? '+' : '';

        return $signo . number_format($pct, 0, ',', '.') . ' % frente a la media';
    };

    $euro = static fn (float $n): string => formatearEuro($n);
    $kgTxt = static fn (float $n): string => formatearKg($n);
    $precioTxt = static fn (?float $n): string => $n === null ? '—' : formatearEuro($n) . '/kg';
    $rendTxt = static fn (?float $n): string => $n === null ? '—' : number_format($n, 2, ',', '.') . ' L/kg';

    $aniosInforme = [];
    foreach ($orden as $i => $anio) {
        $m = $metricas[$anio];
        $anterior = $i > 0 ? $metricas[$orden[$i - 1]] : null;
        $otros = $m['abierta']
            ? $cerrados
            : array_values(array_filter($cerrados, static fn (array $c): bool => $c['anio'] !== $anio));
        $media = [
            'beneficio' => $mediaDe($otros, 'beneficio'),
            'ventas' => $mediaDe($otros, 'ventas'),
            'ayudas' => $mediaDe($otros, 'ayudas'),
            'gastos' => $mediaDe($otros, 'gastos'),
            'kg' => $mediaDe($otros, 'kg'),
            'precio' => $mediaDe(array_values(array_filter($otros, static fn (array $c): bool => $c['precio'] !== null)), 'precio'),
            'rendimiento' => $mediaDe(array_values(array_filter($otros, static fn (array $c): bool => $c['rendimiento'] !== null)), 'rendimiento'),
            'ingresos' => $mediaDe($otros, 'ingresos'),
        ];

        $tono = 'regular';
        if ($m['abierta']) {
            $tono = 'abierta';
        } elseif (count($otros) < 1) {
            $tono = $m['beneficio'] < 0 ? 'mal' : 'regular';
        } else {
            $mediaB = $media['beneficio'];
            $ratio = ($mediaB !== null && abs($mediaB) >= 1) ? $m['beneficio'] / abs($mediaB) : null;
            if ($m['beneficio'] < 0 && ($mediaB === null || $mediaB >= 0)) {
                $tono = 'mal';
            } elseif ($ratio !== null && $mediaB > 0 && $ratio >= 1.15) {
                $tono = 'bien';
            } elseif ($ratio !== null && $mediaB > 0 && $ratio <= 0.70) {
                $tono = 'mal';
            }
        }

        $etiqueta = match ($tono) {
            'bien' => 'Año bueno',
            'mal' => 'Año flojo',
            'abierta' => 'Sin cerrar',
            default => 'Año regular',
        };

        $claves = [];
        $parrafos = [];

        if ($tono === 'abierta') {
            $titular = 'Sigue abierta: quedan ' . $kgTxt($m['kgPend']) . ' sin vender.';
            $parrafos[] = 'Todavía no se puede decir si el año va bien o mal. De ' . $kgTxt($m['kg'])
                . ' cosechados se han liquidado ' . $kgTxt($m['kgLiq']) . '. La ganancia que sale en las cuentas, '
                . $euro($m['beneficio']) . ', solo recoge lo gastado y lo cobrado. La aceituna que queda no está dentro de esa cifra.';
            if ($media['precio'] !== null && $m['kgPend'] > 0) {
                $estimado = $m['kgPend'] * $media['precio'];
                $resultado = $m['beneficio'] + $estimado;
                $parrafos[] = 'Si esa aceituna se cobrara al precio medio de las campañas ya vendidas ('
                    . $precioTxt($media['precio']) . '), los ' . $kgTxt($m['kgPend'])
                    . ' pendientes valdrían unos ' . $euro($estimado)
                    . '. Sumado a lo ya contabilizado, el año quedaría cerca de ' . $euro($resultado)
                    . '. Es una estimación para ver el tamaño de lo que falta por cobrar, no un ingreso.';
                $claves[] = 'Quedan ' . $kgTxt($m['kgPend']) . ' sin vender. Al precio medio histórico valdrían unos ' . $euro($estimado) . '.';
            } else {
                $claves[] = 'Quedan ' . $kgTxt($m['kgPend']) . ' sin liquidar, así que la ganancia de ' . $euro($m['beneficio']) . ' no es el resultado del año.';
            }
        } elseif (count($otros) < 1) {
            $titular = 'La ganancia es ' . $euro($m['beneficio']) . '. Es la única campaña cerrada, así que no hay otras con las que compararla.';
            $parrafos[] = $titular;
        } else {
            $frenteMedia = $notaPct($m['beneficio'], $media['beneficio']);
            if ($tono === 'bien') {
                $titular = 'Buen año: la ganancia es ' . $euro($m['beneficio']) . ', por encima de lo habitual (' . $frenteMedia . ').';
            } elseif ($tono === 'mal' && $m['beneficio'] > 0) {
                $titular = 'Año flojo: entran ' . $euro($m['beneficio']) . ', pero se queda lejos de la media (' . $frenteMedia . ').';
            } elseif ($tono === 'mal') {
                $titular = 'Año malo: la campaña cierra en ' . $euro($m['beneficio']) . ' (' . $frenteMedia . ').';
            } else {
                $titular = 'Año regular: ' . $euro($m['beneficio']) . ' de ganancia, en la línea del resto (' . $frenteMedia . ').';
            }
            if ($tono === 'regular' && $ratio !== null && $mediaB > 0) {
                if ($ratio <= 0.92) {
                    $titular = 'Año regular, por debajo de la media: ' . $euro($m['beneficio']) . ' (' . $frenteMedia . '). No llega a un mal año.';
                } elseif ($ratio >= 1.08) {
                    $titular = 'Año regular, algo por encima de la media: ' . $euro($m['beneficio']) . ' (' . $frenteMedia . ').';
                }
            }
            if ($anterior !== null) {
                $delta = $m['beneficio'] - $anterior['beneficio'];
                $verbo = $delta >= 0 ? 'sube' : 'baja';
                $frase = 'Respecto a ' . $anterior['anio'] . ', la ganancia ' . $verbo . ' ' . $euro(abs($delta)) . '.';
                if (!$anterior['abierta'] && abs($anterior['beneficio']) >= 1) {
                    $pctAnt = $delta / abs($anterior['beneficio']) * 100;
                    $frase = 'Respecto a ' . $anterior['anio'] . ' (' . $euro($anterior['beneficio']) . '), la ganancia '
                        . $verbo . ' ' . $euro(abs($delta)) . ' (' . ($pctAnt > 0 ? '+' : '') . number_format($pctAnt, 0, ',', '.') . ' %).';
                }
                $parrafos[] = $frase;
                $claves[] = $frase;
            }
            if ($media['beneficio'] !== null) {
                $claves[] = 'La media de ganancia del resto de campañas cerradas es ' . $euro($media['beneficio']) . ' (' . $frenteMedia . ').';
            }
        }

        $cosecha = 'Se cosecharon ' . $kgTxt($m['kg']) . '.';
        if ($media['kg'] !== null && $m['kg'] > 0) {
            $cosecha = 'Se cosecharon ' . $kgTxt($m['kg']) . ' (' . $notaPct($m['kg'], $media['kg']) . ', media ' . $kgTxt($media['kg']) . ').';
        }
        $precioFrase = '';
        if ($m['precio'] !== null) {
            $precioFrase = ' El kilo liquidado se cobró a ' . $precioTxt($m['precio']) . '.';
            if ($media['precio'] !== null) {
                $precioFrase = ' El kilo liquidado se cobró a ' . $precioTxt($m['precio'])
                    . ' (' . $notaPct($m['precio'], $media['precio']) . ', media ' . $precioTxt($media['precio']) . ').';
                $claves[] = 'Precio de la aceituna: ' . $precioTxt($m['precio']) . ', ' . $notaPct($m['precio'], $media['precio']) . '.';
            }
        } elseif ($tono !== 'abierta') {
            $precioFrase = ' No hay kilos liquidados con los que calcular el precio.';
        }
        $rendFrase = '';
        if ($m['rendimiento'] !== null) {
            $rendFrase = ' El rendimiento fue de ' . $rendTxt($m['rendimiento']) . '.';
            if ($media['rendimiento'] !== null) {
                $rendFrase = ' El rendimiento fue de ' . $rendTxt($m['rendimiento'])
                    . ' (' . $notaPct((float) $m['rendimiento'], $media['rendimiento']) . ', media ' . $rendTxt($media['rendimiento']) . ').';
            }
        }
        if ($m['kg'] > 0 || $m['precio'] !== null) {
            $parrafos[] = trim($cosecha . $precioFrase . $rendFrase);
        }

        $gastoFrase = 'Los gastos suman ' . $euro($m['gastos']) . '.';
        if ($media['gastos'] !== null) {
            $gastoFrase = 'Los gastos suman ' . $euro($m['gastos']) . ' (' . $notaPct($m['gastos'], $media['gastos']) . ', media ' . $euro($media['gastos']) . ').';
            if (abs($media['gastos']) >= 1 && abs(($m['gastos'] - $media['gastos']) / abs($media['gastos'])) >= 0.12) {
                $claves[] = 'Gasto del año: ' . $euro($m['gastos']) . ', ' . $notaPct($m['gastos'], $media['gastos']) . '.';
            }
        }
        $partidas = [];
        $sumaPartidas = array_sum($m['categorias']);
        $parteMayor = 0.0;
        foreach ($m['categorias'] as $nombreCat => $importeCat) {
            if (count($partidas) >= 4) {
                break;
            }
            $parte = $sumaPartidas > 0 ? (float) $importeCat / $sumaPartidas * 100 : 0.0;
            if ($partidas === []) {
                $parteMayor = $parte;
            }
            $partidas[] = [
                'nombre' => (string) $nombreCat,
                'importe' => $euro((float) $importeCat),
                'parte' => number_format($parte, 0, ',', '.') . ' %',
            ];
        }
        if ($partidas !== []) {
            $gastoFrase .= ' La partida mayor es ' . $partidas[0]['nombre'] . ', ' . $partidas[0]['importe']
                . ' (' . $partidas[0]['parte'] . ' del gasto).';
            if ($parteMayor >= 25) {
                $claves[] = $partidas[0]['nombre'] . ' se lleva ' . $partidas[0]['parte'] . ' del gasto (' . $partidas[0]['importe'] . ').';
            }
        }
        if ($m['ayudas'] > 0 && $m['ayudas'] > $m['ventas']) {
            $gastoFrase .= ' Las ayudas (' . $euro($m['ayudas']) . ') superan lo cobrado por la aceituna (' . $euro($m['ventas']) . ').';
            $claves[] = 'Las ayudas (' . $euro($m['ayudas']) . ') pesan más que la venta de aceituna (' . $euro($m['ventas']) . ').';
        } elseif ($m['ayudas'] > 0) {
            $gastoFrase .= ' Las ayudas aportan ' . $euro($m['ayudas']) . '.';
        }
        if ($m['gastos'] > 0 && $m['ventas'] + 0.01 < $m['gastos'] && !($tono === 'abierta' && $m['ventas'] < 0.01)) {
            $gastoFrase .= ' La venta sola no cubre los gastos: faltan ' . $euro($m['gastos'] - $m['ventas']) . ' que salen de las ayudas o quedan como pérdida.';
            $claves[] = 'La venta (' . $euro($m['ventas']) . ') no cubre los gastos (' . $euro($m['gastos']) . ').';
        }
        $parrafos[] = $gastoFrase;

        $olivaresInforme = [];
        $desglose = $m['desglose'];
        usort($desglose, static fn (array $a, array $b): int => ((float) $b['beneficio']) <=> ((float) $a['beneficio']));
        $nFincas = count($desglose);
        foreach ($desglose as $indice => $parte) {
            $notaFinca = '';
            $todasEnPerdida = $nFincas > 1 && (float) $desglose[0]['beneficio'] < 0;
            if ($nFincas > 1 && $indice === 0) {
                $notaFinca = $todasEnPerdida ? 'La que menos pierde' : 'La que más deja';
            } elseif ($nFincas > 1 && $indice === $nFincas - 1 && $todasEnPerdida) {
                $notaFinca = 'La que más pierde';
            } elseif ($nFincas > 1 && (float) $parte['beneficio'] < 0) {
                $notaFinca = 'Cierra en negativo';
            } elseif ($nFincas > 1 && $indice === $nFincas - 1) {
                $notaFinca = 'La más justa';
            }
            $olivaresInforme[] = [
                'nombre' => (string) $parte['nombre'],
                'beneficio' => $euro((float) $parte['beneficio']),
                'ventas' => $euro((float) ($parte['ingresosVentas'] ?? 0)),
                'gastos' => $euro((float) ($parte['gastos'] ?? 0)),
                'kilos' => $kgTxt((float) ($parte['kilosCosecha'] ?? 0)),
                'nota' => $notaFinca,
                'tono' => (float) $parte['beneficio'] < 0 ? 'mal' : '',
            ];
        }
        if ($nFincas > 1) {
            $mejor = $desglose[0];
            $peor = $desglose[$nFincas - 1];
            $fraseFincas = $mejor['nombre'] . ' queda en ' . $euro((float) $mejor['beneficio'])
                . ' y ' . $peor['nombre'] . ' queda en ' . $euro((float) $peor['beneficio']) . '.';
            $parrafos[] = 'Entre fincas, ' . $fraseFincas;
            if ((float) $peor['beneficio'] < 0 || (float) $mejor['beneficio'] - (float) $peor['beneficio'] > max(400, abs((float) $mejor['beneficio']) * 0.35)) {
                $claves[] = 'Entre fincas: ' . $fraseFincas;
            }
        }

        $celda = static function (string $concepto, string $este, string $anteriorTxt, string $mediaTxt): array {
            return ['concepto' => $concepto, 'este' => $este, 'anterior' => $anteriorTxt, 'media' => $mediaTxt];
        };
        $antEuro = static function (?array $ant, string $clave) use ($euro): string {
            return $ant === null ? '—' : $euro((float) $ant[$clave]);
        };
        $medEuro = static function (?float $valor) use ($euro): string {
            return $valor === null ? '—' : $euro($valor);
        };
        $pctCelda = static function (?float $n): string {
            return $n === null ? '—' : number_format($n, 0, ',', '.') . ' %';
        };
        $ratioDe = static function (array $c, string $tipo): ?float {
            return match ($tipo) {
                'margen' => $c['ingresos'] > 0 ? $c['beneficio'] / $c['ingresos'] * 100 : null,
                'cobertura' => $c['gastos'] > 0 ? $c['ventas'] / $c['gastos'] * 100 : null,
                'benefKg' => $c['kg'] > 0 ? $c['beneficio'] / $c['kg'] : null,
                'gastoKg' => $c['kg'] > 0 ? $c['gastos'] / $c['kg'] : null,
                default => null,
            };
        };
        $kgOlivaDe = static function (array $c) use ($fichas): ?float {
            $olivas = 0;
            foreach ($c['desglose'] as $parte) {
                $olivas += (int) ($fichas[(string) $parte['id']]['olivas'] ?? 0);
            }

            return $olivas > 0 && $c['kg'] > 0 ? $c['kg'] / $olivas : null;
        };
        $mediaRatio = static function (array $lista, string $tipo) use ($ratioDe): ?float {
            $nums = [];
            foreach ($lista as $c) {
                $n = $ratioDe($c, $tipo);
                if ($n !== null) {
                    $nums[] = $n;
                }
            }

            return $nums === [] ? null : array_sum($nums) / count($nums);
        };
        $mediaKgOliva = null;
        $numsOliva = [];
        foreach ($otros as $c) {
            $n = $kgOlivaDe($c);
            if ($n !== null) {
                $numsOliva[] = $n;
            }
        }
        if ($numsOliva !== []) {
            $mediaKgOliva = array_sum($numsOliva) / count($numsOliva);
        }
        $kgOlivaTxt = static fn (?float $n): string => $n === null ? '—' : number_format($n, 1, ',', '.');

        $filasCmp = [
            $celda('Ganancia', $euro($m['beneficio']), $antEuro($anterior, 'beneficio'), $medEuro($media['beneficio'])),
            $celda('Venta de aceituna', $euro($m['ventas']), $antEuro($anterior, 'ventas'), $medEuro($media['ventas'])),
            $celda('Ayudas', $euro($m['ayudas']), $antEuro($anterior, 'ayudas'), $medEuro($media['ayudas'])),
            $celda('Gastos', $euro($m['gastos']), $antEuro($anterior, 'gastos'), $medEuro($media['gastos'])),
            $celda('Margen', $pctCelda($ratioDe($m, 'margen')), $anterior === null ? '—' : $pctCelda($ratioDe($anterior, 'margen')), $pctCelda($mediaRatio($otros, 'margen'))),
            $celda('La venta cubre', $pctCelda($ratioDe($m, 'cobertura')), $anterior === null ? '—' : $pctCelda($ratioDe($anterior, 'cobertura')), $pctCelda($mediaRatio($otros, 'cobertura'))),
            $celda('Beneficio por kg', $m['kg'] > 0 ? $euro($m['beneficio'] / $m['kg']) : '—', $anterior === null || $anterior['kg'] <= 0 ? '—' : $euro($anterior['beneficio'] / $anterior['kg']), ($mediaBenefKg = $mediaRatio($otros, 'benefKg')) === null ? '—' : $euro($mediaBenefKg)),
            $celda('Gasto por kg', $m['kg'] > 0 ? $euro($m['gastos'] / $m['kg']) : '—', $anterior === null || $anterior['kg'] <= 0 ? '—' : $euro($anterior['gastos'] / $anterior['kg']), ($mediaGastoKg = $mediaRatio($otros, 'gastoKg')) === null ? '—' : $euro($mediaGastoKg)),
            $celda(
                'Cosecha',
                $kgTxt($m['kg']),
                $anterior === null ? '—' : $kgTxt((float) $anterior['kg']),
                $media['kg'] === null ? '—' : $kgTxt($media['kg']),
            ),
            $celda('Kg por oliva', $kgOlivaTxt($kgOlivaDe($m)), $anterior === null ? '—' : $kgOlivaTxt($kgOlivaDe($anterior)), $kgOlivaTxt($mediaKgOliva)),
            $celda('Precio', $precioTxt($m['precio']), $anterior === null ? '—' : $precioTxt($anterior['precio']), $precioTxt($media['precio'])),
            $celda('Rendimiento', $rendTxt($m['rendimiento'] !== null ? (float) $m['rendimiento'] : null), $anterior === null ? '—' : $rendTxt($anterior['rendimiento'] !== null ? (float) $anterior['rendimiento'] : null), $rendTxt($media['rendimiento'])),
        ];

        $tonoCifra = static function (float $valor, ?float $base, bool $masEsMejor): string {
            if ($base === null || abs($base) < 0.5) {
                return '';
            }
            $delta = ($valor - $base) / abs($base);
            if (abs($delta) < 0.08) {
                return 'regular';
            }

            return (($delta > 0) === $masEsMejor) ? 'bien' : 'mal';
        };

        $cifras = [
            ['etiqueta' => 'Ganancia', 'valor' => $euro($m['beneficio']), 'nota' => $tono === 'abierta' ? 'Aún no incluye la aceituna sin vender' : $notaPct($m['beneficio'], $media['beneficio']), 'tono' => $tono === 'abierta' ? 'abierta' : $tonoCifra($m['beneficio'], $media['beneficio'], true)],
            ['etiqueta' => 'Venta', 'valor' => $euro($m['ventas']), 'nota' => $notaPct($m['ventas'], $media['ventas']), 'tono' => $tonoCifra($m['ventas'], $media['ventas'], true)],
            ['etiqueta' => 'Ayudas', 'valor' => $euro($m['ayudas']), 'nota' => $notaPct($m['ayudas'], $media['ayudas']), 'tono' => ''],
            ['etiqueta' => 'Gastos', 'valor' => $euro($m['gastos']), 'nota' => $notaPct($m['gastos'], $media['gastos']), 'tono' => $tonoCifra($m['gastos'], $media['gastos'], false)],
            ['etiqueta' => 'Cosecha', 'valor' => $kgTxt($m['kg']), 'nota' => $m['kgPend'] > 0 ? $kgTxt($m['kgPend']) . ' pendientes' : $notaPct($m['kg'], $media['kg']), 'tono' => ''],
            ['etiqueta' => 'Precio', 'valor' => $precioTxt($m['precio']), 'nota' => $m['precio'] === null ? 'Sin kilos vendidos' : $notaPct($m['precio'], $media['precio']), 'tono' => $m['precio'] === null ? '' : $tonoCifra((float) $m['precio'], $media['precio'], true)],
        ];

        $estudio = estudioDeCampana($m, $anterior, $media, $otros, $fichas);

        $aniosInforme[] = [
            'anio' => $anio,
            'tono' => $tono,
            'etiqueta' => $etiqueta,
            'titular' => $titular,
            'parrafos' => $parrafos,
            'claves' => array_values(array_unique($claves)),
            'cifras' => $cifras,
            'filas' => $filasCmp,
            'anteriorAnio' => $anterior['anio'] ?? null,
            'olivares' => $olivaresInforme,
            'partidas' => $estudio['partidas'] !== [] ? $estudio['partidas'] : $partidas,
            'estudio' => $estudio,
            'mediaEtiqueta' => $m['abierta'] ? 'Media de las cerradas' : 'Media del resto',
        ];
    }

    return [
        'panorama' => panoramaDeNegocio($metricas),
        'anios' => array_reverse($aniosInforme),
        'serie' => [
            'etiquetas' => array_map('strval', $orden),
            'beneficio' => array_map(static fn (int $a): float => $metricas[$a]['beneficio'], $orden),
            'gastos' => array_map(static fn (int $a): float => $metricas[$a]['gastos'], $orden),
            'ventas' => array_map(static fn (int $a): float => $metricas[$a]['ventas'], $orden),
        ],
    ];
}

/** @return array<string, string> */
function tiposInforme(): array
{
    return [
        'gastos' => 'Gastos',
        'cosechas' => 'Cosechas',
        'liquidaciones' => 'Liquidaciones',
        'subvenciones' => 'Subvenciones',
        'rentabilidad' => 'Rentabilidad',
    ];
}

/** @return array<string, string> */
function columnasInforme(string $tipo): array
{
    return match ($tipo) {
        'cosechas' => [
            'olivar' => 'Olivar',
            'anio' => 'Campaña',
            'kilos' => 'Kg',
            'litros' => 'Litros',
            'rendimiento' => 'Rend. graso',
            'cierre' => 'Cierre',
        ],
        'rentabilidad' => [
            'olivar' => 'Olivar',
            'anio' => 'Campaña',
            'kilos' => 'Kg',
            'ingresos' => 'Ingresos',
            'gastos' => 'Gastos',
            'margen' => 'Margen',
            'costeKg' => 'Coste por kg',
            'costeHa' => 'Coste por ha',
            'margenKg' => 'Margen por kg',
            'margenHa' => 'Margen por ha',
        ],
        'liquidaciones' => [
            'fecha' => 'Fecha',
            'olivar' => 'Olivar',
            'anio' => 'Campaña',
            'kilos' => 'Kg',
            'importe' => 'Importe',
        ],
        'subvenciones' => [
            'fecha' => 'Fecha',
            'olivar' => 'Olivar',
            'descripcion' => 'Descripción',
            'importe' => 'Importe',
        ],
        default => [
            'fecha' => 'Fecha',
            'olivar' => 'Olivar',
            'categoria' => 'Categoría',
            'descripcion' => 'Descripción',
            'importe' => 'Importe',
        ],
    };
}

function filasInforme(string $tipo, string $usuarioId, bool $soloMiParte): array
{
    if (!isset(tiposInforme()[$tipo])) {
        $tipo = 'gastos';
    }

    $filas = [];
    foreach (explotacionesDelUsuario($usuarioId) as $olivar) {
        $id = (string) $olivar['id'];
        $almacen = leerAlmacenDe($id);
        $factor = participacionContableUsuario($usuarioId, $id, $soloMiParte) / 100;
        $nombre = etiquetaOlivarLista((string) $olivar['nombre'], $olivar['mote'] ?? null);

        if ($tipo === 'gastos') {
            foreach ($almacen['gastos'] as $gasto) {
                $categoria = trim((string) ($gasto['categoria'] ?? ''));
                $filas[] = [
                    'fecha' => (string) $gasto['fecha'],
                    'explotacionId' => $id,
                    'olivar' => $nombre,
                    'categoria' => $categoria !== '' ? $categoria : 'Sin categoría',
                    'descripcion' => (string) $gasto['descripcion'],
                    'importe' => round((float) $gasto['importe'] * $factor, 2),
                ];
            }
            continue;
        }

        if ($tipo === 'cosechas') {
            foreach ($almacen['cosechas'] as $cosecha) {
                $filas[] = [
                    'explotacionId' => $id,
                    'olivar' => $nombre,
                    'anio' => (int) $cosecha['anio'],
                    'kilos' => $cosecha['kilos'] === null ? null : round((float) $cosecha['kilos'] * $factor, 2),
                    'litros' => $cosecha['litrosAceite'] === null ? null : round((float) $cosecha['litrosAceite'] * $factor, 2),
                    'rendimiento' => $cosecha['rendimiento'] ?? null,
                    'cierre' => (string) $cosecha['fechaRegistro'],
                ];
            }
            continue;
        }

        if ($tipo === 'rentabilidad') {
            // Coste y margen por kg/ha no cambian con «Mi parte»: se reparten igual gastos, kilos y hectáreas.
            $m2 = ($olivar['superficie_m2'] ?? null) !== null && $olivar['superficie_m2'] !== '' ? (float) $olivar['superficie_m2'] : null;
            foreach (calcularResumen($almacen)['porAnio'] as $campania) {
                $indicadores = indicadoresRentabilidad(
                    (float) $campania['gastos'],
                    (float) $campania['beneficio'],
                    (float) $campania['kilosCosecha'],
                    $m2,
                );
                $filas[] = [
                    'explotacionId' => $id,
                    'olivar' => $nombre,
                    'anio' => (int) $campania['anio'],
                    'kilos' => $campania['kilosCosecha'] > 0 ? round((float) $campania['kilosCosecha'] * $factor, 2) : null,
                    'ingresos' => round((float) $campania['ingresos'] * $factor, 2),
                    'gastos' => round((float) $campania['gastos'] * $factor, 2),
                    'margen' => round((float) $campania['beneficio'] * $factor, 2),
                    'costeKg' => $indicadores['costeKg'] === null ? null : round($indicadores['costeKg'], 4),
                    'costeHa' => $indicadores['costeHa'] === null ? null : round($indicadores['costeHa'], 2),
                    'margenKg' => $indicadores['margenKg'] === null ? null : round($indicadores['margenKg'], 4),
                    'margenHa' => $indicadores['margenHa'] === null ? null : round($indicadores['margenHa'], 2),
                ];
            }
            continue;
        }

        if ($tipo === 'liquidaciones') {
            foreach ($almacen['liquidaciones'] as $liquidacion) {
                $anio = (int) ($liquidacion['anio'] ?? 0);
                if ($anio === 0 && !empty($liquidacion['cosechaId'])) {
                    foreach ($almacen['cosechas'] as $cosecha) {
                        if ($cosecha['id'] === $liquidacion['cosechaId']) {
                            $anio = (int) $cosecha['anio'];
                            break;
                        }
                    }
                }
                $filas[] = [
                    'fecha' => (string) $liquidacion['fecha'],
                    'explotacionId' => $id,
                    'olivar' => $nombre,
                    'anio' => $anio,
                    'kilos' => $liquidacion['kilos'] === null ? null : round((float) $liquidacion['kilos'] * $factor, 2),
                    'importe' => round(ingresoDeLiquidacion($liquidacion) * $factor, 2),
                ];
            }
            continue;
        }

        foreach ($almacen['subvenciones'] as $subvencion) {
            $filas[] = [
                'fecha' => (string) $subvencion['fecha'],
                'explotacionId' => $id,
                'olivar' => $nombre,
                'descripcion' => (string) $subvencion['descripcion'],
                'importe' => round((float) $subvencion['importe'] * $factor, 2),
            ];
        }
    }

    return $filas;
}

function anioDeFilaInforme(array $fila): int
{
    if (isset($fila['anio']) && (int) $fila['anio'] > 0) {
        return (int) $fila['anio'];
    }
    $fecha = (string) ($fila['fecha'] ?? $fila['cierre'] ?? '');

    return (int) substr($fecha, 0, 4);
}

/** @return list<int> */
function aniosInforme(string $tipo, string $usuarioId, bool $soloMiParte): array
{
    $anios = [];
    foreach (filasInforme($tipo, $usuarioId, $soloMiParte) as $fila) {
        $anio = anioDeFilaInforme($fila);
        if ($anio > 0) {
            $anios[$anio] = true;
        }
    }
    $lista = array_map('intval', array_keys($anios));
    rsort($lista, SORT_NUMERIC);

    return $lista;
}

function informeUsuario(
    string $tipo,
    string $usuarioId,
    bool $soloMiParte,
    ?int $anio,
    string $busqueda,
    string $orden,
    string $direccion,
): array {
    if (!isset(tiposInforme()[$tipo])) {
        $tipo = 'gastos';
    }
    $columnas = columnasInforme($tipo);
    $filas = filasInforme($tipo, $usuarioId, $soloMiParte);
    $soloOlivar = idOlivarEnVista();
    if ($soloOlivar !== null) {
        $filas = array_values(array_filter(
            $filas,
            static fn (array $fila): bool => (string) ($fila['explotacionId'] ?? '') === $soloOlivar,
        ));
    }

    if ($anio !== null && $anio > 0) {
        $filas = array_values(array_filter(
            $filas,
            static fn (array $fila): bool => anioDeFilaInforme($fila) === $anio,
        ));
    }

    $busqueda = trim($busqueda);
    if ($busqueda !== '') {
        $aguja = textoMinusculas($busqueda);
        $filas = array_values(array_filter(
            $filas,
            static function (array $fila) use ($aguja): bool {
                $texto = textoMinusculas(implode(' ', array_map(static fn ($valor): string => (string) $valor, $fila)));

                return str_contains($texto, $aguja);
            },
        ));
    }

    if ($orden !== '' && isset($columnas[$orden])) {
        $descendente = $direccion === 'desc';
        usort($filas, static function (array $a, array $b) use ($orden, $descendente): int {
            $va = $a[$orden] ?? null;
            $vb = $b[$orden] ?? null;
            if (is_numeric($va) || is_numeric($vb)) {
                $comparacion = ((float) $va) <=> ((float) $vb);
            } else {
                $comparacion = strcmp((string) $va, (string) $vb);
            }

            return $descendente ? -$comparacion : $comparacion;
        });
    } else {
        usort($filas, static function (array $a, array $b): int {
            $fa = (string) ($a['fecha'] ?? $a['cierre'] ?? $a['anio'] ?? '');
            $fb = (string) ($b['fecha'] ?? $b['cierre'] ?? $b['anio'] ?? '');

            return strcmp($fb, $fa);
        });
    }

    $totales = [];
    $promedios = [];
    foreach (['importe', 'kilos', 'litros'] as $clave) {
        if (!isset($columnas[$clave])) {
            continue;
        }
        $suma = 0.0;
        $hay = false;
        foreach ($filas as $fila) {
            if (($fila[$clave] ?? null) === null || $fila[$clave] === '') {
                continue;
            }
            $suma += (float) $fila[$clave];
            $hay = true;
        }
        if ($hay) {
            $cuenta = 0;
            foreach ($filas as $fila) {
                if (($fila[$clave] ?? null) !== null && $fila[$clave] !== '') {
                    $cuenta++;
                }
            }
            $totales[$clave] = round($suma, 2);
            $promedios[$clave] = $cuenta > 0 ? round($suma / $cuenta, 2) : null;
        }
    }

    return [
        'columnas' => $columnas,
        'filas' => $filas,
        'totales' => $totales,
        'promedios' => $promedios,
    ];
}

function textoCeldaInforme(string $clave, mixed $valor): string
{
    if ($valor === null || $valor === '') {
        return '—';
    }
    if ($clave === 'importe') {
        return formatearEuro((float) $valor);
    }
    if ($clave === 'kilos') {
        return formatearKg((float) $valor);
    }
    if ($clave === 'litros') {
        return formatearLitros((float) $valor);
    }
    if ($clave === 'rendimiento') {
        return formatearRendimientoGraso((float) $valor);
    }
    if ($clave === 'ingresos' || $clave === 'gastos' || $clave === 'margen') {
        return formatearEuro((float) $valor);
    }
    if ($clave === 'costeKg' || $clave === 'margenKg') {
        return formatearEuroPorKg((float) $valor);
    }
    if ($clave === 'costeHa' || $clave === 'margenHa') {
        return formatearEuroPorHa((float) $valor);
    }
    if ($clave === 'fecha' || $clave === 'cierre') {
        return formatearFecha((string) $valor);
    }

    return (string) $valor;
}

function textoMinusculas(string $texto): string
{
    return function_exists('mb_strtolower') ? mb_strtolower($texto, 'UTF-8') : strtolower($texto);
}

/**
 * @param array<string, string> $columnas
 * @param list<array<string, mixed>> $filas
 */
/**
 * @param array<string, string> $columnas
 * @param list<array<string, mixed>> $filas
 */
function contenidoCsv(array $columnas, array $filas): string
{
    $salida = fopen('php://temp', 'w+');
    if ($salida === false) {
        throw new RuntimeException('No se pudo preparar el CSV.');
    }
    fputcsv($salida, array_values($columnas), ';');
    foreach ($filas as $fila) {
        $linea = [];
        foreach ($columnas as $clave => $etiqueta) {
            $valor = $fila[$clave] ?? null;
            if ($clave === 'anio') {
                $linea[] = $valor === null || (int) $valor === 0 ? '' : (string) (int) $valor;
            } elseif (is_int($valor) || is_float($valor)) {
                $linea[] = number_format((float) $valor, 2, ',', '');
            } elseif ($valor === null) {
                $linea[] = '';
            } else {
                $linea[] = (string) $valor;
            }
        }
        fputcsv($salida, $linea, ';');
    }
    rewind($salida);
    $texto = stream_get_contents($salida);
    fclose($salida);

    return $texto === false ? '' : $texto;
}

function emitirDescarga(string $nombreArchivo, string $mime, string $cuerpo): never
{
    header('Content-Type: ' . $mime);
    header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
    echo $cuerpo;
    exit;
}

/**
 * @param array<string, string> $columnas
 * @param list<array<string, mixed>> $filas
 */
function emitirCsv(string $nombreArchivo, array $columnas, array $filas): never
{
    emitirDescarga($nombreArchivo, 'text/csv; charset=UTF-8', "\xEF\xBB\xBF" . contenidoCsv($columnas, $filas));
}

/**
 * @param array<string, string> $columnas
 * @param list<array<string, mixed>> $filas
 * @param array<string, float> $totales
 * @param array<string, float|null> $promedios
 */
function contenidoHtmlInforme(string $titulo, array $columnas, array $filas, array $totales, array $promedios): string
{
    $html = '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>'
        . esc($titulo) . '</title></head><body><h1>' . esc($titulo) . '</h1><table border="1" cellpadding="6"><thead><tr>';
    foreach ($columnas as $etiqueta) {
        $html .= '<th>' . esc($etiqueta) . '</th>';
    }
    $html .= '</tr></thead><tbody>';
    foreach ($filas as $fila) {
        $html .= '<tr>';
        foreach ($columnas as $clave => $etiqueta) {
            $html .= '<td>' . esc(textoCeldaInforme($clave, $fila[$clave] ?? null)) . '</td>';
        }
        $html .= '</tr>';
    }
    $html .= '</tbody><tfoot><tr><th>Total</th>';
    $primera = true;
    foreach ($columnas as $clave => $etiqueta) {
        if ($primera) {
            $primera = false;
            continue;
        }
        $html .= '<th>' . (isset($totales[$clave]) ? esc(textoCeldaInforme($clave, $totales[$clave])) : '') . '</th>';
    }
    $html .= '</tr><tr><th>Media</th>';
    $primera = true;
    foreach ($columnas as $clave => $etiqueta) {
        if ($primera) {
            $primera = false;
            continue;
        }
        $html .= '<th>' . (isset($promedios[$clave]) ? esc(textoCeldaInforme($clave, $promedios[$clave])) : '') . '</th>';
    }
    $html .= '</tr></tfoot></table></body></html>';

    return $html;
}

/**
 * @param array<string, string> $columnas
 * @param list<array<string, mixed>> $filas
 */
function contenidoMarkdownInforme(string $titulo, array $columnas, array $filas, array $totales, array $promedios): string
{
    $cabecera = '| ' . implode(' | ', array_values($columnas)) . ' |';
    $separa = '| ' . implode(' | ', array_fill(0, count($columnas), '---')) . ' |';
    $lineas = ['# ' . $titulo, '', $cabecera, $separa];
    foreach ($filas as $fila) {
        $celdas = [];
        foreach ($columnas as $clave => $etiqueta) {
            $celdas[] = str_replace('|', '/', textoCeldaInforme($clave, $fila[$clave] ?? null));
        }
        $lineas[] = '| ' . implode(' | ', $celdas) . ' |';
    }
    $total = ['Total'];
    $media = ['Media'];
    $primera = true;
    foreach ($columnas as $clave => $etiqueta) {
        if ($primera) {
            $primera = false;
            continue;
        }
        $total[] = isset($totales[$clave]) ? textoCeldaInforme($clave, $totales[$clave]) : '';
        $media[] = isset($promedios[$clave]) ? textoCeldaInforme($clave, $promedios[$clave]) : '';
    }
    $lineas[] = '| ' . implode(' | ', $total) . ' |';
    $lineas[] = '| ' . implode(' | ', $media) . ' |';
    $lineas[] = '';

    return implode("\n", $lineas);
}

function emitirZipInformes(string $usuarioId, bool $soloMiParte): never
{
    if (!class_exists(ZipArchive::class)) {
        throw new RuntimeException('PHP no tiene ZipArchive.');
    }
    $temporal = tempnam(sys_get_temp_dir(), 'olivikas');
    if ($temporal === false) {
        throw new RuntimeException('No se pudo crear el archivo temporal.');
    }
    $zip = new ZipArchive();
    if ($zip->open($temporal, ZipArchive::OVERWRITE) !== true) {
        throw new RuntimeException('No se pudo abrir el paquete de extracción.');
    }
    foreach (tiposInforme() as $tipo => $etiqueta) {
        $informe = informeUsuario($tipo, $usuarioId, $soloMiParte, null, '', '', 'asc');
        $zip->addFromString($tipo . '.csv', "\xEF\xBB\xBF" . contenidoCsv($informe['columnas'], $informe['filas']));
        $zip->addFromString(
            $tipo . '.html',
            contenidoHtmlInforme($etiqueta, $informe['columnas'], $informe['filas'], $informe['totales'], $informe['promedios']),
        );
        $zip->addFromString(
            $tipo . '.md',
            contenidoMarkdownInforme($etiqueta, $informe['columnas'], $informe['filas'], $informe['totales'], $informe['promedios']),
        );
    }
    $zip->close();
    $cuerpo = file_get_contents($temporal);
    unlink($temporal);
    registrarOperacion('extraccion', 'zip de informes');
    emitirDescarga('olivikas-informes.zip', 'application/zip', $cuerpo === false ? '' : $cuerpo);
}

function datosPanel(string $usuarioId, bool $soloMiParte, ?string $soloOlivarId = null): array
{
    $porAnio = resumenPorAnioTodosOlivares($usuarioId, $soloMiParte, $soloOlivarId);
    $categorias = [];
    $porAnioCat = [];
    foreach (explotacionesDelUsuario($usuarioId) as $olivar) {
        $id = (string) $olivar['id'];
        if ($soloOlivarId !== null && $id !== $soloOlivarId) {
            continue;
        }
        $almacen = leerAlmacenDe($id);
        $factor = participacionContableUsuario($usuarioId, $id, $soloMiParte) / 100;
        foreach ($almacen['gastos'] as $gasto) {
            $clave = trim((string) ($gasto['categoria'] ?? ''));
            if ($clave === '') {
                $clave = 'Sin categoría';
            }
            $importe = round((float) $gasto['importe'] * $factor, 2);
            $anio = ejercicioDeFechaGasto((string) $gasto['fecha'], $almacen['cosechas']);
            $categorias[$clave] = ($categorias[$clave] ?? 0.0) + $importe;
            $porAnioCat[$anio][$clave] = ($porAnioCat[$anio][$clave] ?? 0.0) + $importe;
        }
    }
    arsort($categorias);
    foreach ($porAnioCat as &$cats) {
        arsort($cats);
    }
    unset($cats);

    $kilos = [];
    foreach (filasInforme('cosechas', $usuarioId, $soloMiParte) as $cosecha) {
        if ($cosecha['kilos'] === null) {
            continue;
        }
        if ($soloOlivarId !== null && (string) ($cosecha['explotacionId'] ?? '') !== $soloOlivarId) {
            continue;
        }
        $nombre = (string) $cosecha['olivar'];
        $kilos[$nombre] = ($kilos[$nombre] ?? 0.0) + (float) $cosecha['kilos'];
    }
    arsort($kilos);

    return [
        'global' => resumenGlobalParaUsuario($usuarioId, $soloMiParte, $soloOlivarId),
        'porAnio' => $porAnio['porAnio'],
        'numOlivares' => $porAnio['numOlivares'],
        'gastosPorCategoria' => $categorias,
        'gastosCategoriaPorAnio' => $porAnioCat,
        'kilosPorOlivar' => $kilos,
    ];
}

function estadoAlmacenDatos(): array
{
    $bd = obtenerConexion();
    $tablas = [];
    $registros = 0;
    $stmt = $bd->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name");
    foreach ($stmt->fetchAll() as $fila) {
        $nombre = (string) $fila['name'];
        if (!preg_match('/^[a-z_]+$/', $nombre)) {
            continue;
        }
        $cuantas = (int) $bd->query('SELECT COUNT(*) FROM ' . $nombre)->fetchColumn();
        $tablas[$nombre] = $cuantas;
        $registros += $cuantas;
    }
    $bytes = is_file(BD_RUTA) ? (int) filesize(BD_RUTA) : 0;

    return [
        'archivo' => basename(BD_RUTA),
        'bytes' => $bytes,
        'tamano' => $bytes < 1024
            ? $bytes . ' B'
            : number_format($bytes / 1024, 1, ',', '.') . ' KB',
        'tablas' => $tablas,
        'registros' => $registros,
    ];
}

function parametroApp(string $clave, string $defecto): string
{
    $bd = obtenerConexion();
    $stmt = $bd->prepare('SELECT valor FROM parametros WHERE clave = ?');
    $stmt->execute([$clave]);
    $valor = $stmt->fetchColumn();
    if ($valor === false || $valor === null || $valor === '') {
        return $defecto;
    }

    return (string) $valor;
}

function guardarParametro(string $clave, string $valor): void
{
    $fija = in_array($clave, ['marca', 'eslogan', 'color_acento', 'margen', 'modulos_ocultos', 'datos_prueba'], true);
    $dePanel = preg_match('/^panel_orden_[a-f0-9]{32}$/', $clave) === 1;
    if (!$fija && !$dePanel) {
        throw new RuntimeException('Parámetro no permitido.');
    }
    $bd = obtenerConexion();
    $bd->prepare(
        'INSERT INTO parametros (clave, valor) VALUES (?, ?)
         ON CONFLICT(clave) DO UPDATE SET valor = excluded.valor',
    )->execute([$clave, $valor]);
    registrarOperacion('parametro', $clave);
}

function registrarOperacion(string $accion, string $detalle = ''): void
{
    try {
        $bd = obtenerConexion();
        $bd->prepare('INSERT INTO operaciones (usuario_id, accion, detalle) VALUES (?, ?, ?)')->execute([
            $_SESSION['usuario_id'] ?? null,
            $accion,
            $detalle !== '' ? $detalle : null,
        ]);
    } catch (Throwable $e) {
    }
}

function registrarError(string $mensaje): void
{
    try {
        $bd = obtenerConexion();
        $bd->prepare('INSERT INTO errores (mensaje) VALUES (?)')->execute([$mensaje]);
    } catch (Throwable $e) {
    }
}

/** @return list<array<string, mixed>> */
function ultimasOperaciones(int $limite = 8): array
{
    $bd = obtenerConexion();
    $stmt = $bd->prepare('SELECT accion, detalle, creada_en FROM operaciones ORDER BY id DESC LIMIT ?');
    $stmt->bindValue(1, $limite, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}

/** @return list<array<string, mixed>> */
function ultimosErrores(int $limite = 5): array
{
    $bd = obtenerConexion();
    $stmt = $bd->prepare('SELECT mensaje, creada_en FROM errores ORDER BY id DESC LIMIT ?');
    $stmt->bindValue(1, $limite, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}

function abrirIncidencia(string $usuarioId, string $titulo, string $detalle): string
{
    $titulo = trim($titulo);
    if ($titulo === '') {
        throw new RuntimeException('Escribe un título para la incidencia.');
    }
    $id = generarId();
    $bd = obtenerConexion();
    $bd->prepare(
        'INSERT INTO incidencias (id, usuario_id, titulo, detalle, estado) VALUES (?, ?, ?, ?, ?)',
    )->execute([$id, $usuarioId, $titulo, trim($detalle) !== '' ? trim($detalle) : null, 'abierta']);
    registrarOperacion('incidencia', $titulo);

    return $id;
}

function resolverIncidencia(string $id, string $usuarioId, bool $esAdmin, string $solucion): void
{
    $solucion = trim($solucion);
    if ($solucion === '') {
        throw new RuntimeException('Escribe cómo se ha resuelto.');
    }
    $bd = obtenerConexion();
    $stmt = $bd->prepare('SELECT usuario_id, estado FROM incidencias WHERE id = ?');
    $stmt->execute([$id]);
    $fila = $stmt->fetch();
    if (!$fila) {
        throw new RuntimeException('Incidencia no encontrada.');
    }
    if (!$esAdmin && (string) $fila['usuario_id'] !== $usuarioId) {
        throw new RuntimeException('No puedes resolver esa incidencia.');
    }
    if ((string) $fila['estado'] === 'resuelta') {
        return;
    }
    $bd->prepare(
        "UPDATE incidencias SET estado = 'resuelta', solucion = ?, resuelta_en = CURRENT_TIMESTAMP WHERE id = ?",
    )->execute([$solucion, $id]);
    registrarOperacion('incidencia_resuelta', $id);
}

/** @return list<array<string, mixed>> */
function listarIncidencias(string $usuarioId, bool $esAdmin): array
{
    $bd = obtenerConexion();
    if ($esAdmin) {
        return $bd->query(
            'SELECT i.*, u.nombre AS autor FROM incidencias i
             LEFT JOIN usuarios u ON u.id = i.usuario_id
             ORDER BY CASE i.estado WHEN \'abierta\' THEN 0 ELSE 1 END, i.creada_en DESC',
        )->fetchAll();
    }
    $stmt = $bd->prepare(
        'SELECT i.*, u.nombre AS autor FROM incidencias i
         LEFT JOIN usuarios u ON u.id = i.usuario_id
         WHERE i.usuario_id = ?
         ORDER BY CASE i.estado WHEN \'abierta\' THEN 0 ELSE 1 END, i.creada_en DESC',
    );
    $stmt->execute([$usuarioId]);

    return $stmt->fetchAll();
}

function contarIncidenciasAbiertas(string $usuarioId, bool $esAdmin): int
{
    $bd = obtenerConexion();
    if ($esAdmin) {
        return (int) $bd->query("SELECT COUNT(*) FROM incidencias WHERE estado = 'abierta'")->fetchColumn();
    }
    $stmt = $bd->prepare("SELECT COUNT(*) FROM incidencias WHERE estado = 'abierta' AND usuario_id = ?");
    $stmt->execute([$usuarioId]);

    return (int) $stmt->fetchColumn();
}

/** @return list<string> */
function listarVistasSql(): array
{
    $nombres = [];
    $filas = obtenerConexion()->query("SELECT name FROM sqlite_master WHERE type = 'view' ORDER BY name")->fetchAll();
    foreach ($filas as $fila) {
        $nombres[] = (string) $fila['name'];
    }

    return $nombres;
}

/**
 * @return list<array<string, mixed>>
 */
function muestraVista(string $vista, int $limite = 8): array
{
    if (!in_array($vista, listarVistasSql(), true) || !preg_match('/^v_[a-z_]+$/', $vista)) {
        throw new RuntimeException('Vista no disponible.');
    }
    $stmt = obtenerConexion()->prepare('SELECT * FROM ' . $vista . ' LIMIT ?');
    $stmt->bindValue(1, $limite, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}

function importarGastosDesdeCsv(string $csv, string $explotacionId, string $usuarioId): int
{
    $existe = obtenerConexion()->prepare(
        'SELECT 1 FROM usuario_explotacion WHERE usuario_id = ? AND explotacion_id = ?',
    );
    $existe->execute([$usuarioId, $explotacionId]);
    if (!$existe->fetch()) {
        throw new RuntimeException('No tienes acceso a ese olivar.');
    }

    $lineas = preg_split('/\R/', trim($csv)) ?: [];
    $insertados = 0;
    $bd = obtenerConexion();
    foreach ($lineas as $indice => $linea) {
        if (trim($linea) === '') {
            continue;
        }
        $campos = str_getcsv($linea, ';');
        if ($indice === 0 && isset($campos[0]) && textoMinusculas(trim((string) $campos[0])) === 'fecha') {
            continue;
        }
        if (count($campos) < 4) {
            throw new RuntimeException('Cada línea es fecha;categoría;descripción;importe.');
        }
        $fecha = trim((string) $campos[0]);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            throw new RuntimeException('Fecha no válida: ' . $fecha . '. Usa AAAA-MM-DD.');
        }
        $categoria = trim((string) $campos[1]);
        $descripcion = trim((string) $campos[2]);
        $importeTexto = trim((string) $campos[3]);
        if (str_contains($importeTexto, ',')) {
            $importeTexto = str_replace('.', '', $importeTexto);
            $importeTexto = str_replace(',', '.', $importeTexto);
        }
        $importe = (float) $importeTexto;
        if ($descripcion === '' || $importe <= 0) {
            throw new RuntimeException('La descripción y el importe son obligatorios.');
        }
        $bd->prepare(
            'INSERT INTO gastos (id, explotacion_id, descripcion, importe, fecha, categoria, pago_cada_uno)
             VALUES (?, ?, ?, ?, ?, ?, 0)',
        )->execute([
            generarId(),
            $explotacionId,
            $descripcion,
            round($importe, 2),
            $fecha,
            $categoria !== '' ? $categoria : null,
        ]);
        $insertados++;
    }
    if ($insertados === 0) {
        throw new RuntimeException('El CSV no trae ninguna fila.');
    }
    registrarOperacion('importacion', $insertados . ' gastos');

    return $insertados;
}

/** @return array<string, string> */
function modulosOcultables(): array
{
    return [
        'gastos' => 'Gastos',
        'gastos_comunes' => 'Facturas',
        'cosechas' => 'Cosechas',
        'liquidaciones_comunes' => 'Liquidaciones',
        'subvenciones' => 'Subvenciones',
        'catastro' => 'Catastro',
        'incidencias' => 'Incidencias',
    ];
}

/** @return list<string> */
function modulosOcultos(): array
{
    $lista = json_decode(parametroApp('modulos_ocultos', ''), true);
    if (!is_array($lista)) {
        return [];
    }
    $validos = array_keys(modulosOcultables());

    return array_values(array_filter($lista, static fn ($clave): bool => is_string($clave) && in_array($clave, $validos, true)));
}

function moduloVisible(string $clave): bool
{
    return !in_array($clave, modulosOcultos(), true);
}

function paginaDeModulo(string $pagina): ?string
{
    return match ($pagina) {
        'gastos', 'gastos_pdf' => 'gastos',
        'gastos_comunes' => 'gastos_comunes',
        'cosechas', 'cosechas_comunes' => 'cosechas',
        'liquidaciones', 'liquidaciones_comunes' => 'liquidaciones_comunes',
        'subvenciones', 'subvenciones_comunes', 'subvenciones_pdf' => 'subvenciones',
        'catastro' => 'catastro',
        'incidencias' => 'incidencias',
        default => null,
    };
}

/** @param list<string> $ocultos */
function guardarModulosOcultos(array $ocultos): void
{
    $validos = array_keys(modulosOcultables());
    $limpios = array_values(array_unique(array_filter(
        $ocultos,
        static fn ($clave): bool => is_string($clave) && in_array($clave, $validos, true),
    )));
    guardarParametro('modulos_ocultos', json_encode($limpios, JSON_UNESCAPED_UNICODE));
    registrarOperacion('modulos', $limpios === [] ? 'todos visibles' : implode(', ', $limpios));
}

/** @return array{tarjetas: list<string>, bloques: list<string>} */
function ordenPanel(string $usuarioId): array
{
    $datos = json_decode(parametroApp('panel_orden_' . $usuarioId, ''), true);
    $tarjetas = [];
    $bloques = [];
    if (is_array($datos)) {
        foreach ($datos['tarjetas'] ?? [] as $id) {
            if (is_string($id) && $id !== '') {
                $tarjetas[] = $id;
            }
        }
        foreach ($datos['bloques'] ?? [] as $id) {
            if (is_string($id) && $id !== '') {
                $bloques[] = $id;
            }
        }
    }

    return ['tarjetas' => $tarjetas, 'bloques' => $bloques];
}

/** @param list<string> $tarjetas @param list<string> $bloques */
function guardarOrdenPanel(string $usuarioId, array $tarjetas, array $bloques): void
{
    guardarParametro('panel_orden_' . $usuarioId, json_encode([
        'tarjetas' => array_values(array_filter(
            $tarjetas,
            static fn ($id): bool => is_string($id) && preg_match('/^(total|anio-\d{4})$/', $id) === 1,
        )),
        'bloques' => array_values(array_filter($bloques, static fn ($id): bool => is_string($id) && $id !== '')),
    ], JSON_UNESCAPED_UNICODE));
}

/**
 * @param list<array<string, mixed>> $filas
 * @return array{anios: list<int>, grupos: array<string, array<int, float>>}
 */
function tablaDinamica(array $filas, string $grupoClave, string $valorClave): array
{
    $soloOlivar = idOlivarEnVista();
    $anios = [];
    $grupos = [];
    foreach ($filas as $fila) {
        if ($soloOlivar !== null && (string) ($fila['explotacionId'] ?? '') !== $soloOlivar) {
            continue;
        }
        $anio = anioDeFilaInforme($fila);
        if ($anio <= 0) {
            continue;
        }
        $grupo = trim((string) ($fila[$grupoClave] ?? ''));
        if ($grupo === '') {
            $grupo = 'Sin dato';
        }
        $anios[$anio] = $anio;
        $grupos[$grupo][$anio] = ($grupos[$grupo][$anio] ?? 0.0) + (float) ($fila[$valorClave] ?? 0);
    }
    rsort($anios, SORT_NUMERIC);
    ksort($grupos, SORT_NATURAL | SORT_FLAG_CASE);

    return ['anios' => array_values($anios), 'grupos' => $grupos];
}

/** @return list<array{fecha: string, tipo: string, texto: string}> */
function eventosCalendario(string $usuarioId, bool $soloMiParte): array
{
    $soloOlivar = idOlivarEnVista();
    $eventos = [];
    $cabe = static function (array $fila) use ($soloOlivar): bool {
        return $soloOlivar === null || (string) ($fila['explotacionId'] ?? '') === $soloOlivar;
    };
    foreach (filasInforme('gastos', $usuarioId, $soloMiParte) as $fila) {
        if (!$cabe($fila)) {
            continue;
        }
        $eventos[] = [
            'fecha' => substr((string) $fila['fecha'], 0, 10),
            'tipo' => 'gastos',
            'texto' => (string) $fila['categoria'] . ' · ' . formatearEuro((float) $fila['importe']),
        ];
    }
    foreach (filasInforme('liquidaciones', $usuarioId, $soloMiParte) as $fila) {
        if (!$cabe($fila)) {
            continue;
        }
        $eventos[] = [
            'fecha' => substr((string) $fila['fecha'], 0, 10),
            'tipo' => 'liquidaciones',
            'texto' => 'Liquidación · ' . formatearEuro((float) $fila['importe']),
        ];
    }
    foreach (filasInforme('subvenciones', $usuarioId, $soloMiParte) as $fila) {
        if (!$cabe($fila)) {
            continue;
        }
        $eventos[] = [
            'fecha' => substr((string) $fila['fecha'], 0, 10),
            'tipo' => 'subvenciones',
            'texto' => 'Ayuda · ' . formatearEuro((float) $fila['importe']),
        ];
    }
    foreach (filasInforme('cosechas', $usuarioId, $soloMiParte) as $fila) {
        if (!$cabe($fila) || (string) ($fila['cierre'] ?? '') === '') {
            continue;
        }
        $eventos[] = [
            'fecha' => substr((string) $fila['cierre'], 0, 10),
            'tipo' => 'cosechas',
            'texto' => 'Cierre ' . (int) $fila['anio'],
        ];
    }
    usort($eventos, static fn (array $a, array $b): int => strcmp($a['fecha'], $b['fecha']));

    return $eventos;
}

function reabrirIncidencia(string $id, string $usuarioId, bool $esAdmin): void
{
    $bd = obtenerConexion();
    $stmt = $bd->prepare('SELECT usuario_id FROM incidencias WHERE id = ?');
    $stmt->execute([$id]);
    $fila = $stmt->fetch();
    if (!$fila) {
        throw new RuntimeException('Incidencia no encontrada.');
    }
    if (!$esAdmin && (string) $fila['usuario_id'] !== $usuarioId) {
        throw new RuntimeException('No puedes reabrir esa incidencia.');
    }
    $bd->prepare(
        "UPDATE incidencias SET estado = 'abierta', solucion = NULL, resuelta_en = NULL WHERE id = ?",
    )->execute([$id]);
    registrarOperacion('incidencia_reabierta', $id);
}

/** @return list<array{nombre: string, columnas: list<array{name: string, type: string, pk: int}>, apunta: list<string>}> */
function esquemaTablasOlivar(): array
{
    $bd = obtenerConexion();
    $tablas = [];
    $nombres = $bd->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name")->fetchAll();
    foreach ($nombres as $fila) {
        $nombre = (string) $fila['name'];
        if (!preg_match('/^[a-z_]+$/', $nombre)) {
            continue;
        }
        $columnas = [];
        foreach ($bd->query('PRAGMA table_info("' . $nombre . '")') as $columna) {
            if ((string) $columna['name'] === 'password') {
                continue;
            }
            $columnas[] = [
                'name' => (string) $columna['name'],
                'type' => (string) $columna['type'],
                'pk' => (int) $columna['pk'],
            ];
        }
        $apunta = [];
        foreach ($bd->query('PRAGMA foreign_key_list("' . $nombre . '")') as $clave) {
            $destino = (string) $clave['table'];
            if (!in_array($destino, $apunta, true)) {
                $apunta[] = $destino;
            }
        }
        $tablas[] = ['nombre' => $nombre, 'columnas' => $columnas, 'apunta' => $apunta];
    }

    return $tablas;
}

require_once __DIR__ . '/datos_prueba.php';

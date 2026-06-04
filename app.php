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

function formatearKg(float $kilos): string
{
    return number_format($kilos, 0, ',', '.') . ' kg';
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL);
}

function hayUsuarios(): bool
{
    $bd = obtenerConexion();
    $total = (int) $bd->query('SELECT COUNT(*) FROM usuarios')->fetchColumn();

    return $total > 0;
}

function migrarJsonSiExiste(string $explotacionId, string $usuarioId): bool
{
    if (!file_exists(RUTA_ARCHIVO_JSON_ANTIGUO)) {
        return false;
    }

    if (!is_dir(CARPETA_DATOS)) {
        mkdir(CARPETA_DATOS, 0755, true);
    }

    $bd = obtenerConexion();
    $total = (int) $bd->query('SELECT COUNT(*) FROM gastos')->fetchColumn();
    if ($total > 0) {
        return false;
    }

    $texto = file_get_contents(RUTA_ARCHIVO_JSON_ANTIGUO);
    $parseado = json_decode($texto ?: '{}', true);
    if (!is_array($parseado)) {
        return false;
    }

    $bd->beginTransaction();
    try {
        $stmtGasto = $bd->prepare(
            'INSERT INTO gastos (id, explotacion_id, descripcion, importe, fecha, categoria, notas)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
        );
        foreach ($parseado['gastos'] ?? [] as $gasto) {
            $stmtGasto->execute([
                $gasto['id'] ?? generarId(),
                $explotacionId,
                $gasto['descripcion'],
                (float) $gasto['importe'],
                $gasto['fecha'],
                $gasto['categoria'] ?? null,
                $gasto['notas'] ?? null,
            ]);
        }

        $stmtCosecha = $bd->prepare(
            'INSERT INTO cosechas (id, explotacion_id, anio, kilos, fecha_registro, notas)
             VALUES (?, ?, ?, ?, ?, ?)',
        );
        foreach ($parseado['cosechas'] ?? [] as $cosecha) {
            $stmtCosecha->execute([
                $cosecha['id'] ?? generarId(),
                $explotacionId,
                (int) $cosecha['anio'],
                (float) $cosecha['kilos'],
                $cosecha['fechaRegistro'] ?? $cosecha['fecha_registro'] ?? date('Y-m-d'),
                $cosecha['notas'] ?? null,
            ]);
        }

        $stmtLiq = $bd->prepare(
            'INSERT INTO liquidaciones (id, explotacion_id, cosecha_id, kilos, precio_por_kilo, fecha, notas)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
        );
        foreach ($parseado['liquidaciones'] ?? [] as $liquidacion) {
            $stmtLiq->execute([
                $liquidacion['id'] ?? generarId(),
                $explotacionId,
                $liquidacion['cosechaId'] ?? $liquidacion['cosecha_id'],
                (float) $liquidacion['kilos'],
                (float) ($liquidacion['precioPorKilo'] ?? $liquidacion['precio_por_kilo']),
                $liquidacion['fecha'],
                $liquidacion['notas'] ?? null,
            ]);
        }

        $bd->prepare(
            'INSERT IGNORE INTO usuario_explotacion (usuario_id, explotacion_id, participacion)
             VALUES (?, ?, 100)',
        )->execute([$usuarioId, $explotacionId]);

        $bd->commit();

        rename(
            RUTA_ARCHIVO_JSON_ANTIGUO,
            RUTA_ARCHIVO_JSON_ANTIGUO . '.migrado',
        );

        return true;
    } catch (Throwable $e) {
        $bd->rollBack();
        throw $e;
    }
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
    if (empty($_SESSION['usuario_id'])) {
        redirigir(url('login'));
    }
}

function asignarPrimerOlivarSiFalta(): void
{
    if (!empty($_SESSION['explotacion_id'])) {
        return;
    }
    $olivares = explotacionesDelUsuario((string) $_SESSION['usuario_id']);
    if (count($olivares) > 0) {
        $_SESSION['explotacion_id'] = $olivares[0]['id'];
        $_SESSION['participacion'] = (float) $olivares[0]['participacion'];
    }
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
    $stmt = $bd->prepare('SELECT id, email, nombre, es_admin FROM usuarios WHERE id = ?');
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
    $stmt = $bd->prepare('SELECT id, nombre FROM explotaciones WHERE id = ?');
    $stmt->execute([$_SESSION['explotacion_id']]);
    $fila = $stmt->fetch();
    if (!$fila) {
        return null;
    }

    $fila['participacion'] = (float) ($_SESSION['participacion'] ?? 100);

    return $fila;
}

function explotacionesDelUsuario(string $usuarioId): array
{
    $bd = obtenerConexion();
    $stmt = $bd->prepare(
        'SELECT e.id, e.nombre, ue.participacion
         FROM explotaciones e
         INNER JOIN usuario_explotacion ue ON ue.explotacion_id = e.id
         WHERE ue.usuario_id = ?
         ORDER BY e.nombre',
    );
    $stmt->execute([$usuarioId]);

    return $stmt->fetchAll();
}

function participacionActiva(): float
{
    return (float) ($_SESSION['participacion'] ?? 100);
}

function iniciarSesion(string $email, string $password): bool
{
    $bd = obtenerConexion();
    $stmt = $bd->prepare('SELECT * FROM usuarios WHERE email = ?');
    $stmt->execute([strtolower(trim($email))]);
    $usuario = $stmt->fetch();

    if (!$usuario || !password_verify($password, $usuario['password_hash'])) {
        return false;
    }

    $_SESSION['usuario_id'] = $usuario['id'];
    $_SESSION['usuario_nombre'] = $usuario['nombre'];
    $_SESSION['es_admin'] = (int) $usuario['es_admin'] === 1;
    unset($_SESSION['explotacion_id'], $_SESSION['participacion']);

    $explotaciones = explotacionesDelUsuario($usuario['id']);
    if (count($explotaciones) > 0) {
        $_SESSION['explotacion_id'] = $explotaciones[0]['id'];
        $_SESSION['participacion'] = (float) $explotaciones[0]['participacion'];
    }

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
        'SELECT participacion FROM usuario_explotacion
         WHERE usuario_id = ? AND explotacion_id = ?',
    );
    $stmt->execute([$_SESSION['usuario_id'], $explotacionId]);
    $fila = $stmt->fetch();
    if (!$fila) {
        return false;
    }

    $_SESSION['explotacion_id'] = $explotacionId;
    $_SESSION['participacion'] = (float) $fila['participacion'];

    return true;
}

function crearUsuario(
    string $nombre,
    string $email,
    string $password,
    bool $esAdmin = false,
): string {
    $bd = obtenerConexion();
    $id = generarId();
    $stmt = $bd->prepare(
        'INSERT INTO usuarios (id, email, nombre, password_hash, es_admin)
         VALUES (?, ?, ?, ?, ?)',
    );
    $stmt->execute([
        $id,
        strtolower(trim($email)),
        trim($nombre),
        password_hash($password, PASSWORD_DEFAULT),
        $esAdmin ? 1 : 0,
    ]);

    return $id;
}

function crearExplotacion(string $nombre): string
{
    $bd = obtenerConexion();
    $id = generarId();
    $bd->prepare('INSERT INTO explotaciones (id, nombre) VALUES (?, ?)')
        ->execute([$id, trim($nombre)]);

    return $id;
}

function vincularUsuarioExplotacion(
    string $usuarioId,
    string $explotacionId,
    float $participacion = 100,
): void {
    $bd = obtenerConexion();
    $bd->prepare(
        'INSERT INTO usuario_explotacion (usuario_id, explotacion_id, participacion)
         VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE participacion = VALUES(participacion)',
    )->execute([$usuarioId, $explotacionId, $participacion]);
}

function listarUsuarios(): array
{
    $bd = obtenerConexion();

    return $bd->query(
        'SELECT id, email, nombre, es_admin FROM usuarios ORDER BY nombre',
    )->fetchAll();
}

function listarExplotaciones(): array
{
    $bd = obtenerConexion();

    return $bd->query('SELECT id, nombre FROM explotaciones ORDER BY nombre')->fetchAll();
}

function miembrosDeExplotacion(string $explotacionId): array
{
    $bd = obtenerConexion();
    $stmt = $bd->prepare(
        'SELECT u.id, u.nombre, u.email, ue.participacion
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
}

function crearOlivarYAsignarme(string $nombre, float $participacion = 100): string
{
    if (empty($_SESSION['usuario_id'])) {
        throw new RuntimeException('Sesión no válida.');
    }
    $id = crearExplotacion($nombre);
    vincularUsuarioExplotacion((string) $_SESSION['usuario_id'], $id, $participacion);
    cambiarExplotacion($id);

    return $id;
}

/** @return list<array{id: string, nombre: string, participacion: float, beneficio: float, kilosPendientes: float, activo: bool}> */
function olivaresConResumenParaUsuario(string $usuarioId): array
{
    $resultado = [];
    foreach (explotacionesDelUsuario($usuarioId) as $olivar) {
        $almacen = leerAlmacenDe((string) $olivar['id']);
        $resumen = calcularResumen($almacen);
        $resultado[] = [
            'id' => $olivar['id'],
            'nombre' => $olivar['nombre'],
            'participacion' => (float) $olivar['participacion'],
            'beneficio' => $resumen['totalBeneficio'],
            'kilosPendientes' => $resumen['kilosPendientesTotal'],
            'activo' => ($_SESSION['explotacion_id'] ?? '') === $olivar['id'],
        ];
    }

    return $resultado;
}

// --- datos.php ---


function idExplotacionActiva(): string
{
    if (empty($_SESSION['explotacion_id'])) {
        throw new RuntimeException('No hay explotación activa en la sesión.');
    }

    return (string) $_SESSION['explotacion_id'];
}

function filaAGasto(array $fila): array
{
    return [
        'id' => $fila['id'],
        'descripcion' => $fila['descripcion'],
        'importe' => (float) $fila['importe'],
        'fecha' => $fila['fecha'],
        'categoria' => $fila['categoria'],
        'notas' => $fila['notas'],
    ];
}

function filaACosecha(array $fila): array
{
    return [
        'id' => $fila['id'],
        'anio' => (int) $fila['anio'],
        'kilos' => (float) $fila['kilos'],
        'fechaRegistro' => $fila['fecha_registro'],
        'notas' => $fila['notas'],
    ];
}

function filaALiquidacion(array $fila): array
{
    return [
        'id' => $fila['id'],
        'cosechaId' => $fila['cosecha_id'],
        'kilos' => (float) $fila['kilos'],
        'precioPorKilo' => (float) $fila['precio_por_kilo'],
        'fecha' => $fila['fecha'],
        'notas' => $fila['notas'],
    ];
}

/** @return array{gastos: array, cosechas: array, liquidaciones: array} */
function leerAlmacenDe(string $explotacionId): array
{
    $bd = obtenerConexion();

    $stmtGastos = $bd->prepare(
        'SELECT * FROM gastos WHERE explotacion_id = ? ORDER BY fecha DESC',
    );
    $stmtGastos->execute([$explotacionId]);
    $gastos = array_map('filaAGasto', $stmtGastos->fetchAll());

    $stmtCosechas = $bd->prepare(
        'SELECT * FROM cosechas WHERE explotacion_id = ? ORDER BY anio DESC',
    );
    $stmtCosechas->execute([$explotacionId]);
    $cosechas = array_map('filaACosecha', $stmtCosechas->fetchAll());

    $stmtLiq = $bd->prepare(
        'SELECT * FROM liquidaciones WHERE explotacion_id = ? ORDER BY fecha DESC',
    );
    $stmtLiq->execute([$explotacionId]);
    $liquidaciones = array_map('filaALiquidacion', $stmtLiq->fetchAll());

    return [
        'gastos' => $gastos,
        'cosechas' => $cosechas,
        'liquidaciones' => $liquidaciones,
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
        'INSERT INTO gastos (id, explotacion_id, descripcion, importe, fecha, categoria, notas)
         VALUES (?, ?, ?, ?, ?, ?, ?)',
    )->execute([
        $gasto['id'],
        $explotacionId,
        $gasto['descripcion'],
        $gasto['importe'],
        $gasto['fecha'],
        $gasto['categoria'] ?? null,
        $gasto['notas'] ?? null,
    ]);

    return $gasto;
}

function actualizarGasto(array $gasto): bool
{
    $explotacionId = idExplotacionActiva();
    $bd = obtenerConexion();
    $stmt = $bd->prepare(
        'UPDATE gastos SET descripcion = ?, importe = ?, fecha = ?, categoria = ?, notas = ?
         WHERE id = ? AND explotacion_id = ?',
    );
    $stmt->execute([
        $gasto['descripcion'],
        $gasto['importe'],
        $gasto['fecha'],
        $gasto['categoria'] ?? null,
        $gasto['notas'] ?? null,
        $gasto['id'],
        $explotacionId,
    ]);

    return $stmt->rowCount() > 0;
}

function borrarGasto(string $id): bool
{
    $bd = obtenerConexion();
    $stmt = $bd->prepare('DELETE FROM gastos WHERE id = ? AND explotacion_id = ?');
    $stmt->execute([$id, idExplotacionActiva()]);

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
        'INSERT INTO cosechas (id, explotacion_id, anio, kilos, fecha_registro, notas)
         VALUES (?, ?, ?, ?, ?, ?)',
    )->execute([
        $cosecha['id'],
        $explotacionId,
        (int) $cosecha['anio'],
        $cosecha['kilos'],
        $cosecha['fechaRegistro'],
        $cosecha['notas'] ?? null,
    ]);

    return $cosecha;
}

function actualizarCosecha(array $cosecha): bool
{
    $explotacionId = idExplotacionActiva();
    $bd = obtenerConexion();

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
        'UPDATE cosechas SET anio = ?, kilos = ?, fecha_registro = ?, notas = ?
         WHERE id = ? AND explotacion_id = ?',
    );
    $stmt->execute([
        (int) $cosecha['anio'],
        $cosecha['kilos'],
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

    $stmt = $bd->prepare(
        'SELECT 1 FROM liquidaciones WHERE cosecha_id = ? AND explotacion_id = ?',
    );
    $stmt->execute([$id, $explotacionId]);
    if ($stmt->fetch()) {
        throw new RuntimeException(
            'No se puede borrar: tiene liquidaciones asociadas',
        );
    }

    $stmt = $bd->prepare('DELETE FROM cosechas WHERE id = ? AND explotacion_id = ?');
    $stmt->execute([$id, $explotacionId]);

    return $stmt->rowCount() > 0;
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

    $kilosNuevos = (float) $liquidacion['kilos'];
    if ($yaLiquidados + $kilosNuevos > (float) $cosecha['kilos']) {
        throw new RuntimeException(sprintf(
            'Solo quedan %.0f kg por liquidar de %d',
            max(0, (float) $cosecha['kilos'] - $yaLiquidados),
            $cosecha['anio'],
        ));
    }

    $bd->prepare(
        'INSERT INTO liquidaciones (id, explotacion_id, cosecha_id, kilos, precio_por_kilo, fecha, notas)
         VALUES (?, ?, ?, ?, ?, ?, ?)',
    )->execute([
        $liquidacion['id'],
        $explotacionId,
        $liquidacion['cosechaId'],
        $liquidacion['kilos'],
        $liquidacion['precioPorKilo'],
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

    if ($otras + (float) $liquidacion['kilos'] > (float) $cosecha['kilos']) {
        throw new RuntimeException(sprintf(
            'Solo quedan %.0f kg por liquidar de %d',
            max(0, (float) $cosecha['kilos'] - $otras),
            $cosecha['anio'],
        ));
    }

    $bd = obtenerConexion();
    $stmt = $bd->prepare(
        'UPDATE liquidaciones SET cosecha_id = ?, kilos = ?, precio_por_kilo = ?, fecha = ?, notas = ?
         WHERE id = ? AND explotacion_id = ?',
    );
    $stmt->execute([
        $liquidacion['cosechaId'],
        $liquidacion['kilos'],
        $liquidacion['precioPorKilo'],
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
            if ($gasto['id'] === $id) {
                return $gasto;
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

function buscarLiquidacion(string $id, ?array $almacen = null): ?array
{
    if ($almacen !== null) {
        foreach ($almacen['liquidaciones'] as $liquidacion) {
            if ($liquidacion['id'] === $id) {
                return $liquidacion;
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
    return (float) $liquidacion['kilos'] * (float) $liquidacion['precioPorKilo'];
}

function calcularResumen(array $almacen): array
{
    $anios = [];

    foreach ($almacen['cosechas'] as $cosecha) {
        $anios[(int) $cosecha['anio']] = true;
    }
    foreach ($almacen['gastos'] as $gasto) {
        $anios[(int) date('Y', strtotime($gasto['fecha']))] = true;
    }
    foreach ($almacen['liquidaciones'] as $liquidacion) {
        $cosecha = buscarCosecha($liquidacion['cosechaId'], $almacen);
        if ($cosecha !== null) {
            $anios[(int) $cosecha['anio']] = true;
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

    return [
        'porAnio' => $porAnio,
        'totalIngresos' => $totalIngresos,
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

    $kilosCosecha = $cosecha !== null ? (float) $cosecha['kilos'] : 0.0;
    $kilosLiquidados = 0.0;
    $ingresos = 0.0;
    foreach ($liquidacionesDelAnio as $liquidacion) {
        $kilosLiquidados += (float) $liquidacion['kilos'];
        $ingresos += ingresoDeLiquidacion($liquidacion);
    }

    $gastos = 0.0;
    foreach ($gastosDelAnio as $gasto) {
        $gastos += (float) $gasto['importe'];
    }

    return [
        'anio' => $anio,
        'kilosCosecha' => $kilosCosecha,
        'kilosLiquidados' => $kilosLiquidados,
        'kilosPendientes' => max(0, $kilosCosecha - $kilosLiquidados),
        'ingresos' => $ingresos,
        'gastos' => $gastos,
        'beneficio' => $ingresos - $gastos,
        'precioMedioKg' => $kilosLiquidados > 0 ? $ingresos / $kilosLiquidados : null,
    ];
}

function liquidacionesDeCosecha(int $anio, array $almacen): array
{
    $cosecha = null;
    foreach ($almacen['cosechas'] as $c) {
        if ((int) $c['anio'] === $anio) {
            $cosecha = $c;
            break;
        }
    }
    if ($cosecha === null) {
        return [];
    }

    return array_values(array_filter(
        $almacen['liquidaciones'],
        fn ($l) => $l['cosechaId'] === $cosecha['id'],
    ));
}

function gastosDeAnio(int $anio, array $almacen): array
{
    return array_values(array_filter(
        $almacen['gastos'],
        fn ($g) => (int) date('Y', strtotime($g['fecha'])) === $anio,
    ));
}

function kilosPendientesCosecha(array $cosecha, array $liquidaciones, ?string $excluirId = null): float
{
    $liquidados = 0.0;
    foreach ($liquidaciones as $liquidacion) {
        if ($liquidacion['cosechaId'] !== $cosecha['id']) {
            continue;
        }
        if ($excluirId !== null && $liquidacion['id'] === $excluirId) {
            continue;
        }
        $liquidados += (float) $liquidacion['kilos'];
    }

    return max(0, (float) $cosecha['kilos'] - $liquidados);
}

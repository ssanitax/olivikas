<?php

declare(strict_types=1);

function configurarSesionSegura(): void
{
    if (session_status() !== PHP_SESSION_NONE) {
        return;
    }

    $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    session_start();
}

configurarSesionSegura();

define('RAIZ_PROYECTO', __DIR__);

/**
 * Base de datos SQLite. Un solo archivo, sin servidor MySQL.
 * config.local.php puede redefinir BD_RUTA si hace falta otra ruta.
 */
if (is_file(__DIR__ . '/config.local.php')) {
    require __DIR__ . '/config.local.php';
}

if (!defined('OLIVIKAS_ENTORNO')) {
    define('OLIVIKAS_ENTORNO', 'local');
}

if (!defined('BD_RUTA')) {
    define('BD_RUTA', RAIZ_PROYECTO . '/datos/olivikas.sqlite');
}

/**
 * En Windows, PHP instalado con winget o el zip oficial no trae php.ini:
 * sin él faltan pdo_sqlite, mbstring y fileinfo. Mejor avisar claro que dar un error raro.
 */
(function (): void {
    $faltan = array_values(array_filter(
        ['pdo_sqlite', 'mbstring', 'fileinfo'],
        static fn (string $ext): bool => !extension_loaded($ext),
    ));
    if ($faltan === []) {
        return;
    }
    http_response_code(500);
    header('Content-Type: text/html; charset=UTF-8');
    $lista = htmlspecialchars(implode(', ', $faltan), ENT_QUOTES, 'UTF-8');
    $ayuda = PHP_OS_FAMILY === 'Windows'
        ? 'Arranca la aplicación con <strong>iniciar-windows.bat</strong> (doble clic), que ya carga lo necesario.'
        : 'Actívalas en php.ini (extension=...) y reinicia el servidor.';
    echo '<!DOCTYPE html><meta charset="utf-8"><title>Olivikas</title>'
        . '<p style="font-family:sans-serif">A PHP le faltan extensiones: <strong>' . $lista . '</strong>.<br>'
        . $ayuda . '</p>';
    exit;
})();

if (ini_get('date.timezone') === '' || ini_get('date.timezone') === false) {
    date_default_timezone_set('Europe/Madrid');
}

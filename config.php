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

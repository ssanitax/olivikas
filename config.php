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

if (is_file(__DIR__ . '/config.local.php')) {
    require __DIR__ . '/config.local.php';
}

if (!defined('BD_HOST')) {
    define('BD_HOST', '127.0.0.1');
}
if (!defined('BD_PUERTO')) {
    define('BD_PUERTO', '3306');
}
if (!defined('BD_NOMBRE')) {
    define('BD_NOMBRE', 'olivikas');
}
if (!defined('BD_USUARIO')) {
    define('BD_USUARIO', 'adminolivikas');
}
if (!defined('BD_PASSWORD')) {
    define('BD_PASSWORD', 'Olivikas_Adm1n_2026');
}
if (!defined('BD_CHARSET')) {
    define('BD_CHARSET', 'utf8mb4');
}

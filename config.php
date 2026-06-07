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

function enviarCabecerasSeguridad(): void
{
    if (headers_sent()) {
        return;
    }

    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
}

function soloAccesoLocalActivado(): bool
{
    return defined('SOLO_ACCESO_LOCAL') && SOLO_ACCESO_LOCAL;
}

function exigirAccesoLocalSiConfigurado(): void
{
    if (!soloAccesoLocalActivado()) {
        return;
    }

    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    if (in_array($ip, ['127.0.0.1', '::1'], true)) {
        return;
    }

    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Acceso restringido a este equipo.';
    exit;
}

configurarSesionSegura();

define('RAIZ_PROYECTO', __DIR__);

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
    define('BD_PASSWORD', '');
}
if (!defined('BD_CHARSET')) {
    define('BD_CHARSET', 'utf8mb4');
}

if (is_file(__DIR__ . '/config.local.php')) {
    require __DIR__ . '/config.local.php';
}

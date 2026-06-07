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
 * Entorno de base de datos.
 * - 'local'     → tu PC o VM (127.0.0.1)
 * - 'produccion' → InfinityFree (datos del panel «MySQL Databases»)
 *
 * Al publicar: cambia a 'produccion' y rellena las constantes de abajo
 * con el host, usuario, contraseña y nombre de BD que te da InfinityFree.
 */
if (is_file(__DIR__ . '/config.local.php')) {
    require __DIR__ . '/config.local.php';
}

if (!defined('OLIVIKAS_ENTORNO')) {
    define('OLIVIKAS_ENTORNO', 'local');
}

if (!defined('BD_CHARSET')) {
    define('BD_CHARSET', 'utf8mb4');
}

if (!defined('BD_HOST')) {
    if (OLIVIKAS_ENTORNO === 'produccion') {
        // InfinityFree — sustituye por los valores de tu panel de control
        define('BD_HOST', 'EL_HOST_QUE_TE_DE_INFINITYFREE');       // ej. sql123.infinityfree.com
        define('BD_PUERTO', '3306');
        define('BD_NOMBRE', 'EL_NOMBRE_DE_BD_QUE_TE_DE_INFINITYFREE'); // ej. if0_12345678_olivikas
        define('BD_USUARIO', 'EL_USUARIO_QUE_TE_DE_INFINITYFREE');     // ej. if0_12345678
        define('BD_PASSWORD', 'LA_CONTRASEÑA_QUE_TE_DE_INFINITYFREE');
    } else {
        // Local (PC / VM / XAMPP)
        define('BD_HOST', '127.0.0.1');
        define('BD_PUERTO', '3306');
        define('BD_NOMBRE', 'olivikas');
        define('BD_USUARIO', 'adminolivikas');
        define('BD_PASSWORD', 'Olivikas_Adm1n_2026');
    }
}

<?php

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('RAIZ_PROYECTO', __DIR__);
define('CARPETA_DATOS', RAIZ_PROYECTO . '/datos');

define('BD_HOST', '127.0.0.1');
define('BD_PUERTO', '3306');
define('BD_NOMBRE', 'olivikas');
define('BD_USUARIO', 'adminolivikas');
define('BD_PASSWORD', 'Olivikas_Adm1n_2026');
define('BD_CHARSET', 'utf8mb4');

if (is_file(__DIR__ . '/config.local.php')) {
    require __DIR__ . '/config.local.php';
}

define('RUTA_ARCHIVO_JSON_ANTIGUO', CARPETA_DATOS . '/datos.json');

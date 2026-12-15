<?php

/**
 * Router para el servidor integrado de PHP (php -S), usado en Windows por iniciar-windows.bat.
 * Apache usaría .htaccess; php -S no, así que aquí se impide descargar la base de datos,
 * los PDF de facturas, la configuración y el código interno.
 */

declare(strict_types=1);

$ruta = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
$ruta = '/' . ltrim(str_replace('\\', '/', $ruta), '/');

$bloqueadas = [
    '#^/datos(/|$)#i',
    '#^/sql(/|$)#i',
    '#^/paginas(/|$)#i',
    '#^/\.#',                       // .git, .gitignore, .env...
    '#/\.\.?(/|$)#',                // rutas con . o ..
    '#^/config(\.local)?\.php#i',
    '#^/(app|layout|graficas|router|datos_prueba)\.php$#i',
    '#\.(sqlite|sqlite-wal|sqlite-shm|sql|md|ejemplo|txt|bat|ps1)$#i',
];

foreach ($bloqueadas as $patron) {
    if (preg_match($patron, $ruta)) {
        http_response_code(404);
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'No encontrado';
        return true;
    }
}

if ($ruta === '/') {
    require __DIR__ . '/index.php';
    return true;
}

// Archivos existentes (index.php, api/consulta.php, estilos.css...): los sirve php -S.
return false;

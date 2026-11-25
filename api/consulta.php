<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app.php';

header('Content-Type: application/json; charset=UTF-8');

if (empty($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'No autenticado'], JSON_UNESCAPED_UNICODE);
    exit;
}

procesarVistaBalance();
$usuarioId = (string) $_SESSION['usuario_id'];
$soloMiParte = esVistaMiParte();
$ruta = (string) ($_GET['ruta'] ?? 'panel');

if ($ruta === 'estado') {
    echo json_encode(estadoAlmacenDatos(), JSON_UNESCAPED_UNICODE);
    exit;
}

if ($ruta === 'panel') {
    echo json_encode(datosPanel($usuarioId, $soloMiParte), JSON_UNESCAPED_UNICODE);
    exit;
}

if ($ruta === 'salida') {
    $todo = [];
    foreach (tiposInforme() as $tipoSalida => $etiquetaSalida) {
        $informeSalida = informeUsuario($tipoSalida, $usuarioId, $soloMiParte, null, '', '', 'asc');
        $filasSalida = [];
        foreach ($informeSalida['filas'] as $filaSalida) {
            $limpia = [];
            foreach ($informeSalida['columnas'] as $claveSalida => $etiquetaColumna) {
                $limpia[$claveSalida] = $filaSalida[$claveSalida] ?? null;
            }
            $filasSalida[] = $limpia;
        }
        $todo[$tipoSalida] = [
            'nombre' => $etiquetaSalida,
            'columnas' => $informeSalida['columnas'],
            'filas' => $filasSalida,
            'totales' => $informeSalida['totales'],
            'promedios' => $informeSalida['promedios'],
        ];
    }
    registrarOperacion('extraccion', 'json de todas las tablas');
    echo json_encode($todo, JSON_UNESCAPED_UNICODE);
    exit;
}

if (!isset(tiposInforme()[$ruta])) {
    http_response_code(404);
    echo json_encode(['error' => 'Ruta no disponible'], JSON_UNESCAPED_UNICODE);
    exit;
}

$informe = informeUsuario($ruta, $usuarioId, $soloMiParte, null, '', '', 'asc');
echo json_encode([
    'tipo' => $ruta,
    'columnas' => $informe['columnas'],
    'filas' => $informe['filas'],
    'totales' => $informe['totales'],
], JSON_UNESCAPED_UNICODE);

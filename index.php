<?php

declare(strict_types=1);

require_once __DIR__ . '/app.php';
require_once __DIR__ . '/layout.php';

exigirAccesoLocalSiConfigurado();
enviarCabecerasSeguridad();

define('OLIVIKAS_ENTRADA', true);

$pagina = (string) ($_GET['p'] ?? 'olivares');
$permitidas = [
    'olivares', 'resumen', 'catastro', 'gastos', 'gastos_comunes', 'gastos_pdf', 'subvenciones', 'subvenciones_comunes', 'subvenciones_pdf',
    'cosechas', 'liquidaciones', 'liquidaciones_comunes', 'cosechas_comunes',
    'login', 'instalador', 'admin', 'logout',
];

if (!in_array($pagina, $permitidas, true)) {
    $pagina = 'resumen';
}

if ($pagina === 'logout') {
    cerrarSesion();
    redirigir(url('login'));
}

if ($pagina === 'login') {
    require __DIR__ . '/paginas/login.php';
    exit;
}

if ($pagina === 'instalador') {
    require __DIR__ . '/paginas/instalador.php';
    exit;
}

if ($pagina === 'gastos_pdf') {
    exigirUsuario();
    servirPdfGasto((string) ($_GET['id'] ?? ''));
}

if ($pagina === 'subvenciones_pdf') {
    exigirUsuario();
    servirPdfSubvencion((string) ($_GET['id'] ?? ''));
}

if ($pagina === 'olivares' || $pagina === 'catastro' || $pagina === 'gastos_comunes' || $pagina === 'subvenciones_comunes' || $pagina === 'cosechas_comunes' || $pagina === 'liquidaciones_comunes') {
    exigirUsuario();
} elseif ($pagina === 'admin') {
    exigirAdmin();
} else {
    exigirSesion();
}

if (!empty($_SESSION['usuario_id']) && esPlanBasico()) {
    if (in_array($pagina, paginasBloqueadasPlanBasico(), true)) {
        redirigir(url('liquidaciones_comunes'));
    }
    $equiv = equivalentePlanBasico($pagina);
    if ($equiv !== null) {
        redirigir(url($equiv));
    }
}

$archivo = __DIR__ . '/paginas/' . $pagina . '.php';
if (!is_file($archivo)) {
    $archivo = __DIR__ . '/paginas/resumen.php';
}

require $archivo;

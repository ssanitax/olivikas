<?php

declare(strict_types=1);

require_once __DIR__ . '/app.php';
require_once __DIR__ . '/layout.php';

$pagina = (string) ($_GET['p'] ?? 'olivares');
$permitidas = [
    'olivares', 'resumen', 'catastro', 'gastos', 'gastos_comunes', 'gastos_pdf', 'subvenciones', 'subvenciones_comunes', 'subvenciones_pdf',
    'cosechas', 'liquidaciones', 'liquidaciones_comunes', 'cosechas_comunes',
    'login', 'instalador', 'admin', 'laboratorio', 'logout',
    'panel', 'calendario', 'informes', 'extraccion', 'incidencias', 'integracion',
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

if ($pagina === 'olivares' || $pagina === 'catastro' || $pagina === 'gastos_comunes' || $pagina === 'subvenciones' || $pagina === 'subvenciones_comunes' || $pagina === 'cosechas' || $pagina === 'cosechas_comunes' || $pagina === 'liquidaciones_comunes' || $pagina === 'incidencias') {
    exigirUsuario();
} elseif ($pagina === 'admin' || $pagina === 'laboratorio') {
    exigirAdmin();
} else {
    exigirSesion();
}

$moduloPedido = paginaDeModulo($pagina);
if ($moduloPedido !== null && !moduloVisible($moduloPedido)) {
    iniciarPagina('Módulo apagado', $pagina);
    cabeceraPagina('Módulo apagado', 'Está quitado del menú. Los datos siguen guardados.');
    if (!empty($_SESSION['es_admin'])) {
        echo '<p><a href="' . esc(url('admin', ['seccion' => 'modulos'])) . '">Volver a activarlo</a></p>';
    }
    cerrarPagina();
    exit;
}

$archivo = __DIR__ . '/paginas/' . $pagina . '.php';
if (!is_file($archivo)) {
    $archivo = __DIR__ . '/paginas/resumen.php';
}

require $archivo;

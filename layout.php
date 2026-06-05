<?php

declare(strict_types=1);

function iniciarPagina(string $titulo, string $paginaActiva): void
{
    $usuario = usuarioActual();
    $explotacion = explotacionActiva();
    $misExplotaciones = !empty($_SESSION['usuario_id'])
        ? explotacionesDelUsuario((string) $_SESSION['usuario_id'])
        : [];

    $menu = [
        'olivares' => 'Olivares',
        'resumen' => 'Resumen',
        'gastos' => 'Gastos',
        'gastos_comunes' => 'Facturas comunes',
        'cosechas' => 'Cosechas',
        'liquidaciones_comunes' => 'Ventas',
    ];
    ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($titulo) ?> — Olivikas</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>
    <div class="contenedor">
        <header class="cabecera-sitio">
            <div>
                <p class="marca">Olivikas</p>
                <h1 class="eslogan">Tus olivares, en números</h1>
            </div>
            <nav class="navegacion">
                <?php foreach ($menu as $clave => $etiqueta): ?>
                    <a href="<?= esc(url($clave)) ?>" class="enlace-nav<?= $clave === $paginaActiva ? ' activo' : '' ?>">
                        <?= esc($etiqueta) ?>
                    </a>
                <?php endforeach; ?>
                <?php if (!empty($_SESSION['es_admin'])): ?>
                    <a href="<?= esc(url('admin')) ?>" class="enlace-nav<?= $paginaActiva === 'admin' ? ' activo' : '' ?>">Admin</a>
                <?php endif; ?>
            </nav>
        </header>

        <?php if ($usuario !== null): ?>
            <div class="barra-sesion">
                <span>
                    <strong><?= esc($usuario['nombre']) ?></strong>
                    <?php if ($explotacion !== null): ?>
                        · <?= esc($explotacion['nombre']) ?>
                        <?php
                        $participacionOlivar = participacionActiva();
                        if ($participacionOlivar < 100): ?>
                            <span class="texto-tierra">(tu parte <?= esc((string) (int) $participacionOlivar) ?> %)</span>
                        <?php endif; ?>
                        <?php enlacesUtilidadOlivar($explotacion); ?>
                    <?php endif; ?>
                </span>
                <div class="barra-sesion-acciones">
                    <?php if (count($misExplotaciones) > 0): ?>
                        <form method="post" class="formulario-inline">
                            <input type="hidden" name="accion" value="cambiar_explotacion">
                            <input type="hidden" name="redirigir" value="<?= esc($paginaActiva) ?>">
                            <label class="selector-olivar">
                                <span>Olivar</span>
                                <select name="explotacion_id" onchange="this.form.submit()">
                                    <?php foreach ($misExplotaciones as $exp): ?>
                                        <option value="<?= esc($exp['id']) ?>" <?= ($explotacion['id'] ?? '') === $exp['id'] ? 'selected' : '' ?>>
                                            <?= esc($exp['nombre']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                        </form>
                    <?php endif; ?>
                    <a href="<?= esc(url('logout')) ?>" class="enlace-accion">Salir</a>
                </div>
            </div>
        <?php endif; ?>

        <?php $mensaje = tomarMensaje(); ?>
        <?php if ($mensaje !== null): ?>
            <p class="aviso aviso-<?= esc($mensaje['tipo']) ?>" role="alert"><?= esc($mensaje['texto']) ?></p>
        <?php endif; ?>

        <main>
    <?php
}

function cerrarPagina(): void
{
    echo '</main></div></body></html>';
}

function selectorVistaBalance(string $paginaActiva): void
{
    if (!in_array($paginaActiva, ['olivares', 'resumen', 'gastos', 'cosechas', 'liquidaciones'], true)) {
        return;
    }
    if (empty($_SESSION['usuario_id'])) {
        return;
    }
    $vista = vistaBalanceActiva();
    ?>
    <nav class="selector-vista-balance" aria-label="Cómo ver los importes">
        <a href="<?= esc(url($paginaActiva, ['vista' => 'total'])) ?>"
            class="<?= $vista === 'total' ? 'activo' : '' ?>">Total del olivar</a>
        <a href="<?= esc(url($paginaActiva, ['vista' => 'mio'])) ?>"
            class="<?= $vista === 'mio' ? 'activo' : '' ?>">Solo lo mío</a>
    </nav>
    <?php
}

function cabeceraPagina(string $titulo, string $descripcion): void
{
    ?>
    <header class="cabecera-pagina">
        <h2 class="titulo-pagina"><?= esc($titulo) ?></h2>
        <p class="descripcion-pagina"><?= esc($descripcion) ?></p>
    </header>
    <?php
}

function enlaceExternoOlivar(string $url, string $etiqueta): void
{
    if (trim($url) === '') {
        return;
    }
    ?>
    <a href="<?= esc($url) ?>" class="enlace-olivar-util" target="_blank" rel="noopener noreferrer">
        <?= esc($etiqueta) ?>
    </a>
    <?php
}

function enlacesUtilidadOlivar(?array $olivar): void
{
    if ($olivar === null) {
        return;
    }
    $cartografia = trim((string) ($olivar['enlace_cartografia'] ?? $olivar['enlaceCartografia'] ?? ''));
    $comoLlegar = trim((string) ($olivar['enlace_como_llegar'] ?? $olivar['enlaceComoLlegar'] ?? ''));
    if ($cartografia === '' && $comoLlegar === '') {
        return;
    }
    echo '<span class="enlaces-olivar-barra">';
    if ($cartografia !== '') {
        enlaceExternoOlivar($cartografia, 'Mapa');
    }
    if ($comoLlegar !== '') {
        enlaceExternoOlivar($comoLlegar, 'Cómo llegar');
    }
    echo '</span>';
}

function tarjetaEstadistica(string $etiqueta, string $valor, ?string $ayuda = null, string $tono = 'normal'): void
{
    ?>
    <div class="tarjeta-estadistica tono-<?= esc($tono) ?>">
        <p class="etiqueta-estadistica"><?= esc($etiqueta) ?></p>
        <p class="valor-estadistica"><?= esc($valor) ?></p>
        <?php if ($ayuda !== null): ?>
            <p class="ayuda-estadistica"><?= esc($ayuda) ?></p>
        <?php endif; ?>
    </div>
    <?php
}

function aplicarParticipacion(float $importe, float $participacion): float
{
    return parteCorrespondiente($importe, $participacion);
}

function paginaAuth(string $titulo): void
{
    ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($titulo) ?> — Olivikas</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>
    <div class="contenedor contenedor-estrecho">
    <?php
}

function finPaginaAuth(): void
{
    echo '</div></body></html>';
}

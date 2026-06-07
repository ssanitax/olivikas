<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli' && realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) === realpath(__FILE__)) {
    http_response_code(403);
    exit;
}

function iniciarPagina(string $titulo, string $paginaActiva): void
{
    $usuario = usuarioActual();
    $explotacion = explotacionActiva();
    $misExplotaciones = !empty($_SESSION['usuario_id'])
        ? explotacionesDelUsuario((string) $_SESSION['usuario_id'])
        : [];

    $menu = esPlanBasico()
        ? [
            'resumen' => 'Resumen',
            'olivares' => 'Olivares',
            'catastro' => 'Catastro',
            'gastos_comunes' => 'Gastos',
            'liquidaciones_comunes' => 'Liquidaciones',
            'subvenciones_comunes' => 'Subvenciones',
        ]
        : [
            'olivares' => 'Olivares',
            'resumen' => 'Resumen',
            'catastro' => 'Catastro',
            'gastos' => 'Gastos',
            'gastos_comunes' => 'Facturas comunes',
            'cosechas_comunes' => 'Cosechas conj.',
            'cosechas' => 'Cosechas',
            'liquidaciones_comunes' => 'Liquidaciones',
            'subvenciones' => 'Subvenciones',
            'subvenciones_comunes' => 'Subv. comunes',
        ];
    ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#434d2e">
    <title><?= esc($titulo) ?> — Olivikas</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body class="pagina-<?= esc($paginaActiva) ?><?= esPlanBasico() ? ' plan-basico' : '' ?>">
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
                <?php if ($usuario !== null): ?>
                    <a href="<?= esc(url('logout')) ?>" class="enlace-nav enlace-nav-salir">Cerrar sesión</a>
                <?php endif; ?>
            </nav>
        </header>

        <?php if ($usuario !== null): ?>
            <?php $paginaTodosOlivares = esPlanBasico() || in_array($paginaActiva, ['catastro', 'olivares', 'gastos_comunes', 'subvenciones_comunes', 'liquidaciones_comunes'], true); ?>
            <div class="barra-sesion">
                <span>
                    <strong><?= esc($usuario['nombre']) ?></strong>
                    · <span class="texto-tierra">Plan <?= esc(etiquetaPlanUsuario(planUsuarioActivo())) ?></span>
                    <?php if ($paginaTodosOlivares): ?>
                        · <span class="texto-tierra"><?= esPlanBasico() ? 'Contabilidad conjunta' : 'Todos tus olivares' ?></span>
                    <?php elseif ($explotacion !== null && esPlanPro()): ?>
                        · <?php mostrarNombreOlivar((string) $explotacion['nombre'], $explotacion['mote'] ?? null); ?>
                        <?php
                        $participacionOlivar = participacionActiva();
                        if ($participacionOlivar < 100): ?>
                            <span class="texto-tierra">(tu parte <?= esc((string) (int) $participacionOlivar) ?> %)</span>
                        <?php endif; ?>
                        <?php enlacesUtilidadOlivar($explotacion); ?>
                    <?php endif; ?>
                </span>
                <?php if (count($misExplotaciones) > 0 && !$paginaTodosOlivares && esPlanPro()): ?>
                <div class="barra-sesion-acciones">
                        <form method="post" class="formulario-inline">
                            <input type="hidden" name="accion" value="cambiar_explotacion">
                            <input type="hidden" name="redirigir" value="<?= esc($paginaActiva) ?>">
                            <label class="selector-olivar">
                                <span>Olivar</span>
                                <select name="explotacion_id" onchange="this.form.submit()">
                                    <?php foreach ($misExplotaciones as $exp): ?>
                                        <option value="<?= esc($exp['id']) ?>" <?= ($explotacion['id'] ?? '') === $exp['id'] ? 'selected' : '' ?>>
                                            <?= esc(etiquetaOlivarLista((string) $exp['nombre'], $exp['mote'] ?? null)) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                        </form>
                </div>
                <?php endif; ?>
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
    if (!in_array($paginaActiva, ['olivares', 'resumen', 'gastos', 'subvenciones', 'cosechas', 'liquidaciones'], true)) {
        return;
    }
    if (empty($_SESSION['usuario_id'])) {
        return;
    }
    $vista = vistaBalanceActiva();
    if (esPlanBasico()) {
        $etiquetaTotal = 'Total conjunto';
        $etiquetaMio = 'Mi mitad (50 %)';
    } else {
        $etiquetaTotal = $paginaActiva === 'olivares' ? 'Total de los olivares' : 'Total del olivar';
        $etiquetaMio = 'Solo lo mío';
    }
    ?>
    <nav class="selector-vista-balance" aria-label="Cómo ver los importes">
        <a href="<?= esc(url($paginaActiva, ['vista' => 'total'])) ?>"
            class="<?= $vista === 'total' ? 'activo' : '' ?>"><?= esc($etiquetaTotal) ?></a>
        <a href="<?= esc(url($paginaActiva, ['vista' => 'mio'])) ?>"
            class="<?= $vista === 'mio' ? 'activo' : '' ?>"><?= esc($etiquetaMio) ?></a>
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

function mostrarNombreOlivar(string $nombre, ?string $mote): void
{
    echo esc($nombre);
    $mote = moteOlivarLimpio($mote);
    if ($mote !== null) {
        echo ' <span class="mote-olivar">' . esc($mote) . '</span>';
    }
}

function enlacePdfSubvencion(string $subvencionId, ?string $nombreArchivo = null): void
{
    if ($nombreArchivo === null || $nombreArchivo === '') {
        return;
    }
    ?>
    <a href="<?= esc(url('subvenciones_pdf', ['id' => $subvencionId])) ?>" class="enlace-accion enlace-pdf-gasto"
        target="_blank" rel="noopener noreferrer">Ver PDF</a>
    <?php
}

function enlacePdfGasto(string $gastoId, ?string $nombreArchivo = null): void
{
    if ($nombreArchivo === null || $nombreArchivo === '') {
        return;
    }
    ?>
    <a href="<?= esc(url('gastos_pdf', ['id' => $gastoId])) ?>" class="enlace-accion enlace-pdf-gasto"
        target="_blank" rel="noopener noreferrer">Ver PDF</a>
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
    if ($cartografia === '') {
        return;
    }
    echo '<span class="enlaces-olivar-barra">';
    enlaceExternoOlivar($cartografia, 'Mapa');
    echo '</span>';
}

function etiquetaEjeEuroGrafica(float $importe): string
{
    if ($importe >= 1000000) {
        return number_format($importe / 1000000, 1, ',', '.') . ' M€';
    }
    if ($importe >= 1000) {
        return number_format($importe / 1000, 0, ',', '.') . ' k€';
    }

    return number_format($importe, 0, ',', '.') . ' €';
}

/**
 * @param list<array{etiqueta: string, valor: float}> $puntos
 */
function svgGraficaLineal(array $puntos, string $color = '#556339'): string
{
    if (count($puntos) < 1) {
        return '';
    }

    $ancho = 600;
    $alto = 240;
    $padIzq = 58;
    $padDer = 20;
    $padArriba = 18;
    $padAbajo = 40;
    $plotAncho = $ancho - $padIzq - $padDer;
    $plotAlto = $alto - $padArriba - $padAbajo;

    $valores = array_column($puntos, 'valor');
    $minValor = min($valores);
    $maxValor = max($valores);
    $rango = $maxValor - $minValor;
    if ($rango < 0.01) {
        $minValor *= 0.9;
        $maxValor *= 1.1;
        $rango = $maxValor - $minValor;
    }

    $total = count($puntos);
    $coordenadas = [];
    foreach ($puntos as $indice => $punto) {
        $x = $padIzq + ($total === 1 ? $plotAncho / 2 : ($indice / ($total - 1)) * $plotAncho);
        $y = $padArriba + $plotAlto - ((($punto['valor'] - $minValor) / $rango) * $plotAlto);
        $coordenadas[] = [
            'x' => round($x, 1),
            'y' => round($y, 1),
            'etiqueta' => $punto['etiqueta'],
            'valor' => $punto['valor'],
        ];
    }

    $html = '<div class="grafica-lineal" role="img" aria-label="Gráfica lineal de evolución">';
    $html .= '<svg viewBox="0 0 ' . $ancho . ' ' . $alto . '" preserveAspectRatio="xMidYMid meet">';

    for ($i = 0; $i <= 4; $i++) {
        $valorEje = $minValor + ($rango * $i / 4);
        $y = $padArriba + $plotAlto - (($valorEje - $minValor) / $rango) * $plotAlto;
        $html .= '<line x1="' . $padIzq . '" y1="' . round($y, 1) . '" x2="' . ($ancho - $padDer)
            . '" y2="' . round($y, 1) . '" class="grafica-grid" />';
        $html .= '<text x="' . ($padIzq - 8) . '" y="' . round($y + 4, 1)
            . '" class="grafica-eje-y" text-anchor="end">'
            . esc(etiquetaEjeEuroGrafica($valorEje)) . '</text>';
    }

    if (count($coordenadas) >= 2) {
        $segmentos = [];
        foreach ($coordenadas as $coord) {
            $segmentos[] = $coord['x'] . ',' . $coord['y'];
        }
        $html .= '<path d="M ' . implode(' L ', $segmentos) . '" class="grafica-linea" stroke="'
            . esc($color) . '" fill="none" stroke-width="2.5" />';
    }

    foreach ($coordenadas as $coord) {
        $radio = count($coordenadas) === 1 ? 6 : 4;
        $html .= '<circle cx="' . $coord['x'] . '" cy="' . $coord['y'] . '" r="' . $radio
            . '" fill="' . esc($color) . '" />';
        $html .= '<text x="' . $coord['x'] . '" y="' . ($alto - 12) . '" class="grafica-eje-x" text-anchor="middle">'
            . esc($coord['etiqueta']) . '</text>';
    }

    $html .= '</svg></div>';

    return $html;
}

function avisoGraficaCatastro(int $numPuntos): string
{
    if ($numPuntos >= 2) {
        return '';
    }

    return '<p class="ayuda-estadistica aviso-grafica-catastro">Con un solo año se muestra el punto; añade otro ejercicio para ver la línea de evolución.</p>';
}

/**
 * @param list<array{etiqueta: string, valor: float}> $puntos
 */
function bloqueGraficaCatastro(string $titulo, array $puntos, string $color = '#556339', ?string $ayuda = null): void
{
    if (count($puntos) === 0) {
        return;
    }
    ?>
    <div class="bloque-grafica-catastro">
        <h4 class="titulo-grafica-catastro"><?= esc($titulo) ?></h4>
        <?php if ($ayuda !== null): ?>
            <p class="ayuda-estadistica"><?= esc($ayuda) ?></p>
        <?php endif; ?>
        <?= svgGraficaLineal($puntos, $color) ?>
        <?= avisoGraficaCatastro(count($puntos)) ?>
    </div>
    <?php
}

/**
 * @param list<array{nombre: string, puntos: list<array{etiqueta: string, valor: float}>}> $series
 */
function svgGraficaLinealMultiserie(array $series): string
{
    $seriesConDatos = array_values(array_filter($series, fn (array $s) => count($s['puntos']) >= 1));
    if (count($seriesConDatos) === 0) {
        return '';
    }

    $colores = ['#556339', '#6d4828', '#6f8050', '#8a9a6e', '#434d2e', '#b3bf9a'];
    $anios = [];
    foreach ($seriesConDatos as $serie) {
        foreach ($serie['puntos'] as $punto) {
            $anios[(int) $punto['etiqueta']] = true;
        }
    }
    $listaAnios = array_keys($anios);
    sort($listaAnios, SORT_NUMERIC);
    if (count($listaAnios) < 1) {
        return '';
    }

    $ancho = 600;
    $alto = 260;
    $padIzq = 58;
    $padDer = 20;
    $padArriba = 18;
    $padAbajo = 56;
    $plotAncho = $ancho - $padIzq - $padDer;
    $plotAlto = $alto - $padArriba - $padAbajo;

    $minValor = INF;
    $maxValor = -INF;
    foreach ($seriesConDatos as $serie) {
        foreach ($serie['puntos'] as $punto) {
            $minValor = min($minValor, $punto['valor']);
            $maxValor = max($maxValor, $punto['valor']);
        }
    }
    $rango = $maxValor - $minValor;
    if ($rango < 0.01) {
        $minValor *= 0.9;
        $maxValor *= 1.1;
        $rango = $maxValor - $minValor;
    }

    $html = '<div class="grafica-lineal grafica-lineal--multiserie" role="img" aria-label="Comparativa por olivar">';
    $html .= '<svg viewBox="0 0 ' . $ancho . ' ' . $alto . '" preserveAspectRatio="xMidYMid meet">';

    for ($i = 0; $i <= 4; $i++) {
        $valorEje = $minValor + ($rango * $i / 4);
        $y = $padArriba + $plotAlto - (($valorEje - $minValor) / $rango) * $plotAlto;
        $html .= '<line x1="' . $padIzq . '" y1="' . round($y, 1) . '" x2="' . ($ancho - $padDer)
            . '" y2="' . round($y, 1) . '" class="grafica-grid" />';
        $html .= '<text x="' . ($padIzq - 8) . '" y="' . round($y + 4, 1)
            . '" class="grafica-eje-y" text-anchor="end">'
            . esc(etiquetaEjeEuroGrafica($valorEje)) . '</text>';
    }

    $totalAnios = count($listaAnios);
    foreach ($listaAnios as $indice => $anio) {
        $x = $padIzq + ($totalAnios === 1 ? $plotAncho / 2 : ($indice / ($totalAnios - 1)) * $plotAncho);
        $html .= '<text x="' . round($x, 1) . '" y="' . ($alto - 34) . '" class="grafica-eje-x" text-anchor="middle">'
            . esc((string) $anio) . '</text>';
    }

    foreach ($seriesConDatos as $indiceSerie => $serie) {
        $color = $colores[$indiceSerie % count($colores)];
        $porAnio = [];
        foreach ($serie['puntos'] as $punto) {
            $porAnio[(int) $punto['etiqueta']] = (float) $punto['valor'];
        }

        $segmentos = [];
        foreach ($listaAnios as $indice => $anio) {
            if (!isset($porAnio[$anio])) {
                continue;
            }
            $x = $padIzq + ($totalAnios === 1 ? $plotAncho / 2 : ($indice / ($totalAnios - 1)) * $plotAncho);
            $y = $padArriba + $plotAlto - ((($porAnio[$anio] - $minValor) / $rango) * $plotAlto);
            $segmentos[] = ['x' => round($x, 1), 'y' => round($y, 1)];
        }

        if (count($segmentos) >= 2) {
            $linea = 'M ' . implode(' L ', array_map(fn (array $c) => $c['x'] . ',' . $c['y'], $segmentos));
            $html .= '<path d="' . $linea . '" class="grafica-linea" stroke="' . esc($color)
                . '" fill="none" stroke-width="2.5" />';
        }
        foreach ($segmentos as $coord) {
            $radio = count($segmentos) === 1 ? 5 : 3.5;
            $html .= '<circle cx="' . $coord['x'] . '" cy="' . $coord['y'] . '" r="' . $radio
                . '" fill="' . esc($color) . '" />';
        }
    }

    $html .= '</svg><ul class="grafica-leyenda">';
    foreach ($seriesConDatos as $indiceSerie => $serie) {
        $color = $colores[$indiceSerie % count($colores)];
        $html .= '<li><span class="grafica-leyenda-muestra" style="background:' . esc($color) . '"></span>'
            . esc($serie['nombre']) . '</li>';
    }
    $html .= '</ul></div>';

    return $html;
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#434d2e">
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

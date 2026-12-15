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
        'panel' => 'Panel',
        'calendario' => 'Calendario',
        'olivares' => 'Olivares',
        'resumen' => 'Resumen',
        'catastro' => 'Catastro',
        'gastos' => 'Gastos',
        'gastos_comunes' => 'Facturas',
        'cosechas' => 'Cosechas',
        'liquidaciones_comunes' => 'Liquidaciones',
        'subvenciones' => 'Subvenciones',
        'incidencias' => 'Incidencias',
    ];
    $menuAdmin = [
        'informes' => 'Informes',
        'extraccion' => 'Extracción',
        'integracion' => 'Integración',
        'laboratorio' => 'Laboratorio',
        'admin' => 'Admin',
    ];
    ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#434d2e">
    <title><?= esc($titulo) ?> — <?= esc(parametroApp('marca', 'Olivikas')) ?></title>
    <link rel="stylesheet" href="estilos.css">
    <?php
    $colorAcento = parametroApp('color_acento', '');
    $margen = str_replace(',', '.', parametroApp('margen', ''));
    $reglas = '';
    if (preg_match('/^#[0-9A-Fa-f]{6}$/', $colorAcento)) {
        $reglas .= ':root { --olive-700: ' . esc($colorAcento) . '; --olive-800: ' . esc($colorAcento) . '; }';
    }
    if ($margen !== '' && is_numeric($margen)) {
        $margenNumero = max(0, min(4, (float) $margen));
        $reglas .= '.contenedor { padding-top: ' . $margenNumero . 'rem; padding-bottom: ' . $margenNumero . 'rem; }';
    }
    if ($reglas !== ''): ?>
        <style><?= $reglas ?></style>
    <?php endif; ?>
</head>
<body class="pagina-<?= esc($paginaActiva) ?>">
    <div class="marco">
        <aside class="lateral">
            <div>
                <p class="marca"><?= esc(parametroApp('marca', 'Olivikas')) ?></p>
                <p class="eslogan"><?= esc(parametroApp('eslogan', 'Tus olivares, en números')) ?></p>
            </div>
            <nav class="navegacion" aria-label="Cuenta">
                <?php foreach ($menu as $clave => $etiqueta): ?>
                    <?php if (!moduloVisible($clave)) {
                        continue;
                    } ?>
                    <a href="<?= esc(url($clave)) ?>" class="enlace-nav<?= $clave === $paginaActiva ? ' activo' : '' ?>">
                        <?= esc($etiqueta) ?>
                    </a>
                <?php endforeach; ?>
            </nav>
            <?php if (!empty($_SESSION['es_admin'])): ?>
                <nav class="navegacion navegacion-admin" aria-label="Administración">
                    <p class="nav-grupo">Administración</p>
                    <?php foreach ($menuAdmin as $clave => $etiqueta): ?>
                        <a href="<?= esc(url($clave)) ?>" class="enlace-nav<?= $clave === $paginaActiva ? ' activo' : '' ?>">
                            <?= esc($etiqueta) ?>
                        </a>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>
            <?php if ($usuario !== null): ?>
                <a href="<?= esc(url('login')) ?>" class="enlace-nav enlace-nav-salir">Cambiar persona</a>
            <?php endif; ?>
        </aside>
        <div class="contenedor">

        <?php if ($usuario !== null): ?>
            <?php $verTodos = viendoTodosLosOlivares(); ?>
            <div class="barra-sesion">
                <?php
                $nombreCuenta = trim((string) $usuario['nombre']);
                $inicialCuenta = $nombreCuenta !== '' ? mb_strtoupper(mb_substr($nombreCuenta, 0, 1)) : '·';
                ?>
                <div class="contexto-cuenta">
                    <span class="contexto-inicial" aria-hidden="true"><?= esc($inicialCuenta) ?></span>
                    <span class="contexto-textos">
                        <span class="contexto-kicker">Cuenta</span>
                        <strong><?= esc($nombreCuenta !== '' ? $nombreCuenta : 'Sin nombre') ?></strong>
                    </span>
                </div>
                <?php if (count($misExplotaciones) > 0 && $paginaActiva !== 'admin'): ?>
                <div class="barra-sesion-acciones">
                    <form method="post" class="formulario-inline">
                        <input type="hidden" name="accion" value="cambiar_explotacion">
                        <input type="hidden" name="redirigir" value="<?= esc($paginaActiva) ?>">
                        <label class="selector-olivar">
                            <span class="contexto-kicker">Viendo</span>
                            <select name="explotacion_id" onchange="this.form.submit()">
                                <option value="todos" <?= $verTodos ? 'selected' : '' ?>>Todos los olivares</option>
                                <?php foreach ($misExplotaciones as $exp): ?>
                                    <?php
                                    $nombreExp = (string) $exp['nombre'];
                                    $moteExp = moteOlivarLimpio($exp['mote'] ?? null);
                                    $textoExp = $moteExp === null ? $nombreExp : $nombreExp . ' · ' . $moteExp;
                                    ?>
                                    <option value="<?= esc($exp['id']) ?>" <?= !$verTodos && ($explotacion['id'] ?? '') === $exp['id'] ? 'selected' : '' ?>>
                                        <?= esc($textoExp) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                    </form>
                    <?php if (!$verTodos): ?>
                        <?php enlacesUtilidadOlivar($explotacion); ?>
                    <?php endif; ?>
                </div>
                <?php elseif ($paginaActiva === 'admin'): ?>
                    <p class="contexto-estado">Administración</p>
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
    echo '</main></div></div></body></html>';
}

function selectorVistaBalance(string $paginaActiva): void
{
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

/**
 * Lista larga plegada: un bloque por año y, dentro, uno por mes.
 *
 * @param list<array<string, mixed>> $filas
 */
function listaAgrupadaPorFecha(
    array $filas,
    callable $fechaDe,
    callable $pintarFila,
    string $uno,
    string $varios,
    ?callable $importeDe = null,
    string $tonoImporte = '',
): void {
    $grupos = [];
    foreach ($filas as $fila) {
        $fecha = substr((string) $fechaDe($fila), 0, 10);
        $marca = strtotime($fecha);
        $anio = $marca === false ? 0 : (int) date('Y', $marca);
        $mes = $marca === false ? 0 : (int) date('n', $marca);
        $grupos[$anio][$mes][] = $fila;
    }
    krsort($grupos, SORT_NUMERIC);

    $nombresMes = [
        1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
        5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
        9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
    ];

    echo '<div class="grupos-tiempo">';
    foreach ($grupos as $anio => $porMes) {
        krsort($porMes, SORT_NUMERIC);
        $nAnio = 0;
        $sumaAnio = 0.0;
        foreach ($porMes as &$items) {
            usort($items, static function (array $a, array $b) use ($fechaDe): int {
                return strcmp((string) $fechaDe($b), (string) $fechaDe($a));
            });
            $nAnio += count($items);
            if ($importeDe !== null) {
                foreach ($items as $item) {
                    $sumaAnio += (float) $importeDe($item);
                }
            }
        }
        unset($items);

        $cuentaAnio = $nAnio === 1 ? '1 ' . $uno : $nAnio . ' ' . $varios;
        echo '<details class="grupo-tiempo">';
        echo '<summary><span class="grupo-tiempo-titulo"><span class="grupo-tiempo-flecha" aria-hidden="true"></span>'
            . esc($anio > 0 ? (string) $anio : 'Sin fecha') . '</span>';
        echo '<span class="grupo-tiempo-meta">' . esc($cuentaAnio);
        if ($importeDe !== null) {
            $clase = $tonoImporte !== '' ? ' ' . $tonoImporte : '';
            echo ' · <span class="' . esc(trim($clase)) . '">' . esc(formatearEuro($sumaAnio)) . '</span>';
        }
        echo '</span></summary>';

        foreach ($porMes as $mes => $items) {
            $nMes = count($items);
            $cuentaMes = $nMes === 1 ? '1 ' . $uno : $nMes . ' ' . $varios;
            $sumaMes = 0.0;
            if ($importeDe !== null) {
                foreach ($items as $item) {
                    $sumaMes += (float) $importeDe($item);
                }
            }
            echo '<details class="grupo-tiempo grupo-mes">';
            echo '<summary><span class="grupo-tiempo-titulo"><span class="grupo-tiempo-flecha" aria-hidden="true"></span>'
                . esc($nombresMes[$mes] ?? 'Sin fecha') . '</span>';
            echo '<span class="grupo-tiempo-meta">' . esc($cuentaMes);
            if ($importeDe !== null) {
                $clase = $tonoImporte !== '' ? ' ' . $tonoImporte : '';
                echo ' · <span class="' . esc(trim($clase)) . '">' . esc(formatearEuro($sumaMes)) . '</span>';
            }
            echo '</span></summary>';
            echo '<ul class="lista-registros">';
            foreach ($items as $item) {
                $pintarFila($item);
            }
            echo '</ul></details>';
        }
        echo '</details>';
    }
    echo '</div>';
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

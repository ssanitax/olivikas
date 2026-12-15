<?php

$usuarioId = (string) $_SESSION['usuario_id'];
$soloMiParte = esVistaMiParte();
$verTodos = viendoTodosLosOlivares();
$misOlivares = explotacionesDelUsuario($usuarioId);
$global = resumenGlobalParaUsuario($usuarioId, $soloMiParte);
$resumenGlobalPorAnio = resumenPorAnioTodosOlivares($usuarioId, $soloMiParte);

$almacen = leerAlmacen();
$participacionOlivar = participacionActiva();
$resumen = calcularResumen($almacen);
$ultimoCatastro = ultimoValorCatastral($almacen);
$ventas = importeSegunVista($resumen['totalVentas'], $participacionOlivar);
$subvenciones = importeSegunVista($resumen['totalSubvenciones'], $participacionOlivar);
$ingresos = importeSegunVista($resumen['totalIngresos'], $participacionOlivar);
$gastos = importeSegunVista($resumen['totalGastos'], $participacionOlivar);
$ganancias = importeSegunVista($resumen['totalBeneficio'], $participacionOlivar);
$olivarActivo = explotacionActiva();
if ($verTodos) {
    $ventas = $global['totalVentas'];
    $subvenciones = $global['totalSubvenciones'];
    $ingresos = $global['totalIngresos'];
    $gastos = $global['totalGastos'];
    $ganancias = $global['totalBeneficio'];
    $resumen['kilosPendientesTotal'] = $global['kilosPendientesTotal'];
    $resumen['kilosLiquidadosTotal'] = array_sum(array_column($resumenGlobalPorAnio['porAnio'], 'kilosLiquidados'));
    $olivarActivo = null;
}

$tonoGanancias = $ganancias >= 0 ? 'positivo' : 'negativo';

iniciarPagina('Resumen', 'resumen');
cabeceraPagina(
    'Resumen' . ($olivarActivo !== null
        ? ' — ' . etiquetaOlivarLista((string) $olivarActivo['nombre'], $olivarActivo['mote'] ?? null)
        : ''),
    $verTodos ? 'Suma de tus olivares.' : 'Cifras de este olivar.',
);
?>
<p class="ayuda-estadistica" style="margin-top:-1rem;margin-bottom:1rem">
    <a href="<?= esc(urlConVista('olivares')) ?>">← Mis olivares</a>
    <?php if ($olivarActivo !== null): ?>
        <?php if (!empty($olivarActivo['enlace_cartografia'])): ?>
            · <a href="<?= esc($olivarActivo['enlace_cartografia']) ?>" target="_blank" rel="noopener noreferrer">Cartografía</a>
        <?php endif; ?>
        <?php
        $m2Olivar = ($olivarActivo['superficie_m2'] ?? null) !== null && $olivarActivo['superficie_m2'] !== ''
            ? (float) $olivarActivo['superficie_m2'] : null;
        $olivasOlivar = ($olivarActivo['num_olivas'] ?? null) !== null && $olivarActivo['num_olivas'] !== ''
            ? (int) $olivarActivo['num_olivas'] : null;
        if ($m2Olivar !== null): ?>
            · <?= esc(formatearSuperficieM2($m2Olivar)) ?>
        <?php endif; ?>
        <?php if ($olivasOlivar !== null): ?>
            · <?= esc(formatearOlivas($olivasOlivar)) ?>
        <?php endif; ?>
        <?php if (!empty($olivarActivo['referencia_catastral'])): ?>
            · Ref. cat. <code class="ref-catastral"><?= esc($olivarActivo['referencia_catastral']) ?></code>
        <?php endif; ?>
        <?php if (usuarioSoloVeOlivar($usuarioId, (string) $olivarActivo['id'])): ?>
            · <strong>Solo lo ves</strong> (no eres dueño)
        <?php elseif ($participacionOlivar < 99.995): ?>
            · Tu parte: <?= esc(formatearPorcentajeDueno($participacionOlivar)) ?>
        <?php endif; ?>
        <?php if (enlaceVisorSigpac($olivarActivo) !== null): ?>
            · <a href="<?= esc((string) enlaceVisorSigpac($olivarActivo)) ?>" target="_blank" rel="noopener noreferrer"
                title="Abre el visor SIGPAC del Ministerio en este recinto">SIGPAC <?= esc((string) textoSigpac($olivarActivo)) ?></a>
        <?php endif; ?>
    <?php endif; ?>
</p>
<?php selectorVistaBalance('resumen'); ?>

<div class="rejilla-estadisticas">
    <?php tarjetaEstadistica('Liquidaciones', formatearEuro($ventas), 'Lo cobrado por la aceituna o el aceite', 'positivo'); ?>
    <?php tarjetaEstadistica('Subvenciones', formatearEuro($subvenciones), 'Ayudas recibidas', 'positivo'); ?>
    <?php tarjetaEstadistica('Gastos', formatearEuro($gastos), null, 'negativo'); ?>
    <?php tarjetaEstadistica('Ingresos totales', formatearEuro($ingresos), 'Liquidaciones + subvenciones', 'positivo'); ?>
    <?php tarjetaEstadistica('Ganancias', formatearEuro($ganancias), 'Ingresos totales − gastos', $tonoGanancias); ?>
    <?php tarjetaEstadistica('Kilos pendientes', formatearKg($resumen['kilosPendientesTotal']), formatearKg($resumen['kilosLiquidadosTotal']) . ' liquidados', 'tierra'); ?>
    <?php if (!$verTodos): ?>
        <?php
        // Coste y margen por kg y por hectárea: salen igual en «Todo el olivar» y en «Mi parte».
        $m2Rentabilidad = $olivarActivo !== null && ($olivarActivo['superficie_m2'] ?? null) !== null && $olivarActivo['superficie_m2'] !== ''
            ? (float) $olivarActivo['superficie_m2'] : null;
        $campaniasRentabilidad = max(1, count($resumen['porAnio']));
        $rentabilidad = indicadoresRentabilidad(
            (float) $resumen['totalGastos'],
            (float) $resumen['totalBeneficio'],
            (float) $resumen['kilosCosechaTotal'],
            $m2Rentabilidad !== null ? $m2Rentabilidad * $campaniasRentabilidad : null,
        );
        ?>
        <?php tarjetaEstadistica(
            'Coste por kg',
            formatearEuroPorKg($rentabilidad['costeKg']),
            $rentabilidad['costeKg'] === null ? 'Falta anotar kilos en Cosechas' : 'Margen ' . formatearEuroPorKg($rentabilidad['margenKg']),
            'tierra',
        ); ?>
        <?php tarjetaEstadistica(
            'Coste por hectárea',
            formatearEuroPorHa($rentabilidad['costeHa']),
            $rentabilidad['costeHa'] === null ? 'Falta la superficie del olivar' : 'Por campaña · margen ' . formatearEuroPorHa($rentabilidad['margenHa']),
            'tierra',
        ); ?>
    <?php endif; ?>
</div>

<?php if (!$verTodos): ?>
<section class="tarjeta">
    <div class="cabecera-tarjeta">
        <h2 class="titulo-tarjeta">Por año</h2>
        <p class="ayuda-estadistica">Gastos por ejercicio según fecha de pago y cierre de cosecha (kg recibidos)</p>
    </div>
    <?php if (count($resumen['porAnio']) === 0): ?>
        <div class="vacio">
            <p><strong>Aún no hay datos</strong></p>
            <p>Empieza con <a href="<?= esc(urlConVista('cosechas')) ?>">cosecha</a>, <a href="<?= esc(urlConVista('gastos')) ?>">gastos</a>, <a href="<?= esc(urlConVista('subvenciones')) ?>">subvenciones</a> o <a href="<?= esc(url('liquidaciones_comunes')) ?>">liquidación</a>.</p>
        </div>
    <?php else: ?>
        <div class="tabla-contenedor">
            <table class="tabla">
                <thead>
                    <tr>
                        <th>Ejercicio</th><th>Cosecha</th><th>Aceite</th><th>Cierre</th><th>Liquidado</th><th>Pendiente</th>
                        <th>Liquidaciones</th><th>Subvenc.</th><th>Gastos</th><th>Ganancias</th>
                        <th>Coste/kg</th><th>Coste/ha</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($resumen['porAnio'] as $fila): ?>
                        <?php
                        $ventas = importeSegunVista($fila['ingresosVentas'], $participacionOlivar);
                        $subv = importeSegunVista($fila['subvenciones'], $participacionOlivar);
                        $gas = importeSegunVista($fila['gastos'], $participacionOlivar);
                        $ben = importeSegunVista($fila['beneficio'], $participacionOlivar);
                        $rentabilidadFila = indicadoresRentabilidad(
                            (float) $fila['gastos'],
                            (float) $fila['beneficio'],
                            (float) $fila['kilosCosecha'],
                            $m2Rentabilidad,
                        );
                        ?>
                        <tr>
                            <td><strong><?= (int) $fila['anio'] ?></strong></td>
                            <td><?= $fila['kilosCosecha'] > 0 ? esc(formatearKg($fila['kilosCosecha'])) : '—' ?></td>
                            <td class="texto-tierra">
                                <?php if (($fila['litrosAceite'] ?? null) !== null): ?>
                                    <?= esc(formatearLitros((float) $fila['litrosAceite'])) ?>
                                    <?php if (($fila['rendimientoLitrosKg'] ?? null) !== null): ?>
                                        <br><small><?= esc(number_format((float) $fila['rendimientoLitrosKg'], 2, ',', '.')) ?> L/kg</small>
                                    <?php endif; ?>
                                <?php elseif (($fila['rendimientoGraso'] ?? null) === null): ?>
                                    —
                                <?php endif; ?>
                                <?php if (($fila['rendimientoGraso'] ?? null) !== null): ?>
                                    <br><small>rend. <?= esc(formatearRendimientoGraso((float) $fila['rendimientoGraso'])) ?></small>
                                <?php endif; ?>
                            </td>
                            <td class="texto-tierra">
                                <?= !empty($fila['fechaCierre']) ? esc(formatearFecha($fila['fechaCierre'])) : '—' ?>
                            </td>
                            <td><?= $fila['kilosLiquidados'] > 0 ? esc(formatearKg($fila['kilosLiquidados'])) : '—' ?></td>
                            <td class="texto-tierra"><?= $fila['kilosPendientes'] > 0 ? esc(formatearKg($fila['kilosPendientes'])) : '—' ?></td>
                            <td><?= $ventas > 0 ? esc(formatearEuro($ventas)) : '—' ?></td>
                            <td class="importe-positivo"><?= $subv > 0 ? esc(formatearEuro($subv)) : '—' ?></td>
                            <td class="importe-negativo"><?= esc(formatearEuro($gas)) ?></td>
                            <td class="<?= $ben >= 0 ? 'importe-positivo' : 'importe-negativo' ?>">
                                <?= esc(formatearEuro($ben)) ?>
                            </td>
                            <td class="texto-tierra"><?= esc(formatearEuroPorKg($rentabilidadFila['costeKg'])) ?></td>
                            <td class="texto-tierra"><?= esc(formatearEuroPorHa($rentabilidadFila['costeHa'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php endif; ?>


<?php if ($verTodos && count($resumenGlobalPorAnio['porAnio']) > 0): ?>
    <section class="tarjeta" style="margin-top:1.5rem">
        <div class="cabecera-tarjeta">
            <h2 class="titulo-tarjeta">
                    Total por año — tus olivares
            </h2>
            <p class="ayuda-estadistica">
                Suma de tus olivares por ejercicio.
            </p>
        </div>
        <div class="tabla-contenedor">
            <table class="tabla tabla-numeros">
                <thead>
                    <tr>
                        <th>Ejercicio</th>
                            <th>Cosecha</th><th>Aceite</th><th>Liquidado</th><th>Pendiente</th>
                        <th>Liquidaciones</th><th>Subvenc.</th><th>Gastos</th><th>Ganancias</th>
                        <?php if ($resumenGlobalPorAnio['numOlivares'] > 1): ?>
                            <?php foreach ($resumenGlobalPorAnio['olivares'] as $olivar): ?>
                                <th class="texto-tierra"><?= esc($olivar['nombre']) ?></th>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($resumenGlobalPorAnio['porAnio'] as $fila): ?>
                        <?php
                        $beneficiosPorOlivar = [];
                        foreach ($fila['desglose'] as $parte) {
                            $beneficiosPorOlivar[$parte['id']] = $parte['beneficio'];
                        }
                        ?>
                        <tr>
                            <td>
                                <strong><?= (int) $fila['anio'] ?></strong>
                                <?php if ($fila['numOlivares'] < $resumenGlobalPorAnio['numOlivares']): ?>
                                    <br><small class="texto-tierra"><?= (int) $fila['numOlivares'] ?> de <?= (int) $resumenGlobalPorAnio['numOlivares'] ?> olivares</small>
                                <?php endif; ?>
                            </td>
                            <td><?= $fila['kilosCosecha'] > 0 ? esc(formatearKg($fila['kilosCosecha'])) : '—' ?></td>
                            <td class="texto-tierra">
                                <?php if (($fila['litrosAceite'] ?? null) !== null): ?>
                                    <?= esc(formatearLitros((float) $fila['litrosAceite'])) ?>
                                    <?php if (($fila['rendimientoLitrosKg'] ?? null) !== null): ?>
                                        <br><small><?= esc(number_format((float) $fila['rendimientoLitrosKg'], 2, ',', '.')) ?> L/kg</small>
                                    <?php endif; ?>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                            <td><?= $fila['kilosLiquidados'] > 0 ? esc(formatearKg($fila['kilosLiquidados'])) : '—' ?></td>
                            <td class="texto-tierra"><?= $fila['kilosPendientes'] > 0 ? esc(formatearKg($fila['kilosPendientes'])) : '—' ?></td>
                            <td><?= $fila['ingresosVentas'] > 0 ? esc(formatearEuro($fila['ingresosVentas'])) : '—' ?></td>
                            <td class="importe-positivo"><?= $fila['subvenciones'] > 0 ? esc(formatearEuro($fila['subvenciones'])) : '—' ?></td>
                            <td class="importe-negativo"><?= esc(formatearEuro($fila['gastos'])) ?></td>
                            <td class="<?= $fila['beneficio'] >= 0 ? 'importe-positivo' : 'importe-negativo' ?>">
                                <?= esc(formatearEuro($fila['beneficio'])) ?>
                            </td>
                            <?php if ($resumenGlobalPorAnio['numOlivares'] > 1): ?>
                                <?php foreach ($resumenGlobalPorAnio['olivares'] as $olivar): ?>
                                    <?php
                                    $benOlivar = $beneficiosPorOlivar[$olivar['id']] ?? null;
                                    $claseBen = $benOlivar !== null && $benOlivar >= 0 ? 'importe-positivo' : 'importe-negativo';
                                    ?>
                                    <td class="texto-tierra <?= $benOlivar !== null ? $claseBen : '' ?>">
                                        <?= $benOlivar !== null ? esc(formatearEuro($benOlivar)) : '—' ?>
                                    </td>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>

<?php
    $ultimasLiquidaciones = array_slice($almacen['liquidaciones'], 0, 5);
$ultimosGastos = array_slice($almacen['gastos'], 0, 5);
if (count($ultimasLiquidaciones) > 0 || count($ultimosGastos) > 0):
?>
<div class="rejilla-inferior">
    <?php if (count($ultimasLiquidaciones) > 0): ?>
        <section class="tarjeta">
            <h2 class="titulo-tarjeta">Últimas liquidaciones</h2>
            <ul class="lista-registros">
                <?php foreach ($ultimasLiquidaciones as $liquidacion):
                    $anioLiq = !empty($liquidacion['esParteComun'])
                        ? (int) ($liquidacion['anio'] ?? 0)
                        : (int) (buscarCosecha((string) ($liquidacion['cosechaId'] ?? ''), $almacen)['anio'] ?? 0);
                    $ingLiq = importeSegunVista(ingresoDeLiquidacion($liquidacion), $participacionOlivar);
                ?>
                    <li>
                        <span><?= esc(formatearFecha($liquidacion['fecha'])) ?> · <?= $anioLiq > 0 ? (int) $anioLiq : '?' ?></span>
                        <span class="importe-positivo"><?= esc(formatearEuro($ingLiq)) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>
    <?php if (count($ultimosGastos) > 0): ?>
        <section class="tarjeta">
            <h2 class="titulo-tarjeta">Últimos gastos</h2>
            <ul class="lista-registros">
                <?php foreach ($ultimosGastos as $gasto): ?>
                    <li>
                        <span>
                            <?= esc(formatearFecha($gasto['fecha'])) ?> · <?= esc($gasto['descripcion']) ?>
                            <?php
                            $etiquetaPago = etiquetaPagoGasto($gasto);
                            if ($etiquetaPago !== null): ?>
                                <br><small class="texto-tierra">Pagado: <?= esc($etiquetaPago) ?></small>
                            <?php endif; ?>
                        </span>
                        <span class="importe-negativo">−<?= esc(formatearEuro(importeSegunVista((float) $gasto['importe'], $participacionOlivar))) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php cerrarPagina(); ?>

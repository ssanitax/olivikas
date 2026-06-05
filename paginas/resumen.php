<?php

$almacen = leerAlmacen();
$participacionOlivar = participacionActiva();
$resumen = calcularResumen($almacen);
$ultimoCatastro = ultimoValorCatastral($almacen);
$soloMiParte = esVistaMiParte();
$global = resumenGlobalParaUsuario((string) $_SESSION['usuario_id'], $soloMiParte);

$beneficio = importeSegunVista($resumen['totalBeneficio'], $participacionOlivar);
$ingresos = importeSegunVista($resumen['totalIngresos'], $participacionOlivar);
$gastos = importeSegunVista($resumen['totalGastos'], $participacionOlivar);
$tonoBeneficio = $beneficio >= 0 ? 'positivo' : 'negativo';

iniciarPagina('Resumen', 'resumen');
$olivarActivo = explotacionActiva();
cabeceraPagina(
    'Resumen' . ($olivarActivo !== null
        ? ' — ' . etiquetaOlivarLista((string) $olivarActivo['nombre'], $olivarActivo['mote'] ?? null)
        : ''),
    $soloMiParte
        ? 'Cifras de este olivar según tu ' . (int) $participacionOlivar . ' %.'
        : 'Cifras completas de este olivar (todos los socios).',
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
        <?php if ($ultimoCatastro !== null): ?>
            · Valor cat. <?= (int) $ultimoCatastro['anio'] ?> (100 %):
            <?= esc(formatearEuro((float) $ultimoCatastro['valor'])) ?>
            (<a href="<?= esc(url('catastro')) ?>">ver histórico</a>)
        <?php endif; ?>
    <?php endif; ?>
</p>
<?php selectorVistaBalance('resumen'); ?>

<div class="rejilla-estadisticas">
    <?php tarjetaEstadistica('Beneficio', formatearEuro($beneficio), 'Ingresos − gastos', $tonoBeneficio); ?>
    <?php tarjetaEstadistica('Ingresos', formatearEuro($ingresos), 'Ventas + subvenciones'); ?>
    <?php tarjetaEstadistica('Gastos', formatearEuro($gastos), null, 'negativo'); ?>
    <?php tarjetaEstadistica('Kilos pendientes', formatearKg($resumen['kilosPendientesTotal']), formatearKg($resumen['kilosLiquidadosTotal']) . ' vendidos', 'tierra'); ?>
</div>

<?php if ($participacionOlivar < 100 && !$soloMiParte): ?>
    <p class="aviso" style="background:var(--olive-100);color:var(--olive-800)">
        Compartes este olivar al <strong><?= (int) $participacionOlivar ?> %</strong>.
        <a href="<?= esc(url('resumen', ['vista' => 'mio'])) ?>">Ver solo lo mío</a>:
        beneficio <?= esc(formatearEuro(parteCorrespondiente($resumen['totalBeneficio'], $participacionOlivar))) ?>.
    </p>
<?php endif; ?>

<?php if ($soloMiParte): ?>
    <p class="aviso" style="background:var(--olive-100);color:var(--olive-800)">
        Total real del olivar: beneficio <?= esc(formatearEuro($resumen['totalBeneficio'])) ?>.
        <a href="<?= esc(url('resumen', ['vista' => 'total'])) ?>">Ver total del olivar</a>.
        En todos tus olivares (solo tu parte): <?= esc(formatearEuro($global['totalBeneficio'])) ?>.
    </p>
<?php endif; ?>

<section class="tarjeta">
    <div class="cabecera-tarjeta">
        <h3 class="titulo-tarjeta">Por año</h3>
        <p class="ayuda-estadistica">Gastos por ejercicio según fecha de pago y cierre de cosecha (kg recibidos)</p>
    </div>
    <?php if (count($resumen['porAnio']) === 0): ?>
        <div class="vacio">
            <p><strong>Aún no hay datos</strong></p>
            <p>Empieza con <a href="<?= esc(urlConVista('cosechas')) ?>">cosecha</a>, <a href="<?= esc(urlConVista('gastos')) ?>">gastos</a>, <a href="<?= esc(urlConVista('subvenciones')) ?>">subvenciones</a> o <a href="<?= esc(url('liquidaciones_comunes')) ?>">venta</a>.</p>
        </div>
    <?php else: ?>
        <div class="tabla-contenedor">
            <table class="tabla">
                <thead>
                    <tr>
                        <th>Ejercicio</th><th>Cosecha</th><th>Aceite</th><th>Cierre</th><th>Liquidado</th><th>Pendiente</th>
                        <th>Valor cat. (100 %)</th><th>Ventas</th><th>Subvenc.</th><th>Gastos</th><th>Beneficio</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($resumen['porAnio'] as $fila): ?>
                        <?php
                        $ventas = importeSegunVista($fila['ingresosVentas'], $participacionOlivar);
                        $subv = importeSegunVista($fila['subvenciones'], $participacionOlivar);
                        $gas = importeSegunVista($fila['gastos'], $participacionOlivar);
                        $ben = importeSegunVista($fila['beneficio'], $participacionOlivar);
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
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                            <td class="texto-tierra">
                                <?= !empty($fila['fechaCierre']) ? esc(formatearFecha($fila['fechaCierre'])) : '—' ?>
                            </td>
                            <td><?= $fila['kilosLiquidados'] > 0 ? esc(formatearKg($fila['kilosLiquidados'])) : '—' ?></td>
                            <td class="texto-tierra"><?= $fila['kilosPendientes'] > 0 ? esc(formatearKg($fila['kilosPendientes'])) : '—' ?></td>
                            <td class="texto-tierra">
                                <?= $fila['valorCatastral'] !== null ? esc(formatearEuro($fila['valorCatastral'])) : '—' ?>
                            </td>
                            <td><?= $ventas > 0 ? esc(formatearEuro($ventas)) : '—' ?></td>
                            <td class="importe-positivo"><?= $subv > 0 ? esc(formatearEuro($subv)) : '—' ?></td>
                            <td class="importe-negativo"><?= esc(formatearEuro($gas)) ?></td>
                            <td class="<?= $ben >= 0 ? 'importe-positivo' : 'importe-negativo' ?>">
                                <?= esc(formatearEuro($ben)) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php
$ultimasLiquidaciones = array_slice($almacen['liquidaciones'], 0, 5);
$ultimosGastos = array_slice($almacen['gastos'], 0, 5);
if (count($ultimasLiquidaciones) > 0 || count($ultimosGastos) > 0):
?>
<div class="rejilla-inferior">
    <?php if (count($ultimasLiquidaciones) > 0): ?>
        <section class="tarjeta">
            <h3 class="titulo-tarjeta">Últimas liquidaciones</h3>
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
            <h3 class="titulo-tarjeta">Últimos gastos</h3>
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

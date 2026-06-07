<?php

$planBasico = esPlanBasico();
$usuarioId = (string) $_SESSION['usuario_id'];
$soloMiParte = esVistaMiParte();
$misOlivares = explotacionesDelUsuario($usuarioId);
$global = resumenGlobalParaUsuario($usuarioId, $soloMiParte);
$resumenGlobalPorAnio = resumenPorAnioTodosOlivares($usuarioId, $soloMiParte);

if ($planBasico) {
    $ventas = $global['totalVentas'];
    $subvenciones = $global['totalSubvenciones'];
    $ingresos = $global['totalIngresos'];
    $gastos = $global['totalGastos'];
    $ganancias = $global['totalBeneficio'];
    $resumen = [
        'porAnio' => [],
        'totalBeneficio' => $ganancias,
        'totalIngresos' => $ingresos,
        'totalVentas' => $ventas,
        'totalSubvenciones' => $subvenciones,
        'totalGastos' => $gastos,
        'kilosPendientesTotal' => 0.0,
        'kilosLiquidadosTotal' => 0.0,
    ];
    $almacen = ['liquidaciones' => [], 'gastos' => [], 'cosechas' => []];
    $participacionOlivar = participacionPlanBasico();
    $ultimoCatastro = null;
    $olivarActivo = null;
} else {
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
}

$tonoGanancias = $ganancias >= 0 ? 'positivo' : 'negativo';

iniciarPagina('Resumen', 'resumen');
cabeceraPagina(
    'Resumen' . (!$planBasico && $olivarActivo !== null
        ? ' — ' . etiquetaOlivarLista((string) $olivarActivo['nombre'], $olivarActivo['mote'] ?? null)
        : ''),
    $planBasico
        ? ($soloMiParte
            ? 'Contabilidad conjunta por año natural. Tu mitad (50 %).'
            : 'Contabilidad conjunta por año natural (todos los socios).')
        : ($soloMiParte
            ? 'Cifras de este olivar según tu ' . (int) $participacionOlivar . ' %.'
            : 'Cifras completas de este olivar (todos los socios).'),
);
?>
<?php if (!$planBasico): ?>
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
    <?php endif; ?>
</p>
<?php endif; ?>
<?php selectorVistaBalance('resumen'); ?>

<div class="rejilla-estadisticas">
    <?php tarjetaEstadistica('Ventas', formatearEuro($ventas), 'Lo cobrado por la aceituna o el aceite', 'positivo'); ?>
    <?php tarjetaEstadistica('Subvenciones', formatearEuro($subvenciones), 'Ayudas recibidas', 'positivo'); ?>
    <?php tarjetaEstadistica('Gastos', formatearEuro($gastos), null, 'negativo'); ?>
    <?php tarjetaEstadistica('Ingresos totales', formatearEuro($ingresos), 'Ventas + subvenciones', 'positivo'); ?>
    <?php tarjetaEstadistica('Ganancias', formatearEuro($ganancias), 'Ingresos totales − gastos', $tonoGanancias); ?>
    <?php if (!$planBasico): ?>
        <?php tarjetaEstadistica('Kilos pendientes', formatearKg($resumen['kilosPendientesTotal']), formatearKg($resumen['kilosLiquidadosTotal']) . ' vendidos', 'tierra'); ?>
    <?php endif; ?>
</div>

<?php if (!$planBasico && $participacionOlivar < 100 && !$soloMiParte): ?>
    <p class="aviso" style="background:var(--olive-100);color:var(--olive-800)">
        Compartes este olivar al <strong><?= (int) $participacionOlivar ?> %</strong>.
        <a href="<?= esc(url('resumen', ['vista' => 'mio'])) ?>">Ver solo lo mío</a>:
        beneficio <?= esc(formatearEuro(parteCorrespondiente($resumen['totalBeneficio'], $participacionOlivar))) ?>.
    </p>
<?php endif; ?>

<?php if ($soloMiParte && !$planBasico): ?>
    <p class="aviso" style="background:var(--olive-100);color:var(--olive-800)">
        Total real del olivar: beneficio <?= esc(formatearEuro($resumen['totalBeneficio'])) ?>.
        <a href="<?= esc(url('resumen', ['vista' => 'total'])) ?>">Ver total del olivar</a>.
        En todos tus olivares (solo tu parte): <?= esc(formatearEuro($global['totalBeneficio'])) ?>.
    </p>
<?php endif; ?>

<?php if ($planBasico && $soloMiParte): ?>
    <p class="aviso" style="background:var(--olive-100);color:var(--olive-800)">
        Total conjunto: beneficio <?= esc(formatearEuro($global['totalBeneficio'])) ?>.
        <a href="<?= esc(url('resumen', ['vista' => 'total'])) ?>">Ver total conjunto</a>.
        Los pagos se contabilizan siempre a medias entre socios.
    </p>
<?php endif; ?>

<?php if (!$planBasico): ?>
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
                        <th>Ventas</th><th>Subvenc.</th><th>Gastos</th><th>Ganancias</th>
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
<?php endif; ?>

<?php if ($planBasico && count($resumenGlobalPorAnio['porAnio']) === 0): ?>
    <section class="tarjeta">
        <div class="cabecera-tarjeta">
            <h3 class="titulo-tarjeta">Por año</h3>
            <p class="ayuda-estadistica">Todo lo registrado en el año calendario (fecha de pago o cobro).</p>
        </div>
        <div class="vacio">
            <p><strong>Aún no hay datos</strong></p>
            <p>Empieza con <a href="<?= esc(url('cosechas_comunes')) ?>">cosecha</a>, <a href="<?= esc(url('gastos_comunes')) ?>">gastos</a>, <a href="<?= esc(url('subvenciones_comunes')) ?>">subvenciones</a> o <a href="<?= esc(url('liquidaciones_comunes')) ?>">venta</a>.</p>
        </div>
    </section>
<?php endif; ?>

<?php if (($planBasico || count($misOlivares) > 1) && count($resumenGlobalPorAnio['porAnio']) > 0): ?>
    <section class="tarjeta" style="margin-top:1.5rem">
        <div class="cabecera-tarjeta">
            <h3 class="titulo-tarjeta">
                <?php if ($planBasico): ?>
                    Por año — <?= $soloMiParte ? 'mi mitad (50 %)' : 'total conjunto' ?>
                <?php else: ?>
                    Total por año — <?= $soloMiParte ? 'solo lo mío' : 'todos tus olivares' ?>
                <?php endif; ?>
            </h3>
            <p class="ayuda-estadistica">
                <?= $planBasico
                    ? 'Todo lo registrado en el año calendario (fecha de pago o cobro).'
                    : 'Suma de todos tus olivares por ejercicio' . ($soloMiParte ? ' (según tu % en cada uno)' : '') . '.' ?>
            </p>
        </div>
        <div class="tabla-contenedor">
            <table class="tabla">
                <thead>
                    <tr>
                        <th>Ejercicio</th>
                        <?php if (!$planBasico): ?>
                            <th>Cosecha</th><th>Aceite</th><th>Liquidado</th><th>Pendiente</th>
                        <?php endif; ?>
                        <th>Ventas</th><th>Subvenc.</th><th>Gastos</th><th>Ganancias</th>
                        <?php if (!$planBasico && $resumenGlobalPorAnio['numOlivares'] > 1): ?>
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
                                <?php if (!$planBasico && $fila['numOlivares'] < $resumenGlobalPorAnio['numOlivares']): ?>
                                    <br><small class="texto-tierra"><?= (int) $fila['numOlivares'] ?> de <?= (int) $resumenGlobalPorAnio['numOlivares'] ?> olivares</small>
                                <?php endif; ?>
                            </td>
                            <?php if (!$planBasico): ?>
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
                            <?php endif; ?>
                            <td><?= $fila['ingresosVentas'] > 0 ? esc(formatearEuro($fila['ingresosVentas'])) : '—' ?></td>
                            <td class="importe-positivo"><?= $fila['subvenciones'] > 0 ? esc(formatearEuro($fila['subvenciones'])) : '—' ?></td>
                            <td class="importe-negativo"><?= esc(formatearEuro($fila['gastos'])) ?></td>
                            <td class="<?= $fila['beneficio'] >= 0 ? 'importe-positivo' : 'importe-negativo' ?>">
                                <?= esc(formatearEuro($fila['beneficio'])) ?>
                            </td>
                            <?php if (!$planBasico && $resumenGlobalPorAnio['numOlivares'] > 1): ?>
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
if (!$planBasico):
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
<?php endif; ?>

<?php cerrarPagina(); ?>

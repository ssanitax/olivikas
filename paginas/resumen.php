<?php

$almacen = leerAlmacen();
$participacion = participacionActiva();
$resumen = calcularResumen($almacen);
$tonoBeneficio = $resumen['totalBeneficio'] >= 0 ? 'positivo' : 'negativo';

iniciarPagina('Resumen', 'resumen');
$olivarActivo = explotacionActiva();
cabeceraPagina(
    'Resumen' . ($olivarActivo !== null ? ' — ' . $olivarActivo['nombre'] : ''),
    'Ves de un vistazo lo que entra por liquidaciones, lo que sales en gastos y los kilos que aún no has vendido.',
);
?>
<p class="ayuda-estadistica" style="margin-top:-1rem;margin-bottom:1.5rem">
    <a href="<?= esc(url('olivares')) ?>">← Mis olivares</a> · cambiar de olivar sin mezclar datos
</p>

<div class="rejilla-estadisticas">
    <?php tarjetaEstadistica('Beneficio total', formatearEuro($resumen['totalBeneficio']), 'Ingresos por liquidaciones menos gastos', $tonoBeneficio); ?>
    <?php tarjetaEstadistica('Ingresos liquidados', formatearEuro($resumen['totalIngresos'])); ?>
    <?php tarjetaEstadistica('Gastos', formatearEuro($resumen['totalGastos']), null, 'negativo'); ?>
    <?php tarjetaEstadistica('Kilos pendientes', formatearKg($resumen['kilosPendientesTotal']), formatearKg($resumen['kilosLiquidadosTotal']) . ' ya vendidos', 'tierra'); ?>
</div>

<?php if ($participacion < 100): ?>
    <p class="aviso" style="background:var(--olive-100);color:var(--olive-800)">
        Participas al <strong><?= esc((string) $participacion) ?> %</strong> en esta explotación.
        Tu parte del beneficio total sería
        <strong><?= esc(formatearEuro(aplicarParticipacion($resumen['totalBeneficio'], $participacion))) ?></strong>
        (sobre <?= esc(formatearEuro($resumen['totalBeneficio'])) ?> del olivar completo).
    </p>
<?php endif; ?>

<section class="tarjeta">
    <div class="cabecera-tarjeta">
        <h3 class="titulo-tarjeta">Por año</h3>
        <p class="ayuda-estadistica">Los gastos se asignan al año de la fecha del pago</p>
    </div>
    <?php if (count($resumen['porAnio']) === 0): ?>
        <div class="vacio">
            <p><strong>Aún no hay datos</strong></p>
            <p>Empieza registrando una <a href="<?= esc(url('cosechas')) ?>">cosecha</a>, tus <a href="<?= esc(url('gastos')) ?>">gastos</a> o una <a href="<?= esc(url('liquidaciones')) ?>">liquidación</a>.</p>
        </div>
    <?php else: ?>
        <div class="tabla-contenedor">
            <table class="tabla">
                <thead>
                    <tr>
                        <th>Año</th><th>Cosecha</th><th>Liquidado</th><th>Pendiente</th>
                        <th>Ingresos</th><th>Gastos</th><th>Beneficio</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($resumen['porAnio'] as $fila): ?>
                        <tr>
                            <td><strong><?= (int) $fila['anio'] ?></strong></td>
                            <td><?= $fila['kilosCosecha'] > 0 ? esc(formatearKg($fila['kilosCosecha'])) : '—' ?></td>
                            <td><?= $fila['kilosLiquidados'] > 0 ? esc(formatearKg($fila['kilosLiquidados'])) : '—' ?></td>
                            <td class="texto-tierra"><?= $fila['kilosPendientes'] > 0 ? esc(formatearKg($fila['kilosPendientes'])) : '—' ?></td>
                            <td><?= esc(formatearEuro($fila['ingresos'])) ?></td>
                            <td class="importe-negativo"><?= esc(formatearEuro($fila['gastos'])) ?></td>
                            <td class="<?= $fila['beneficio'] >= 0 ? 'importe-positivo' : 'importe-negativo' ?>">
                                <?= esc(formatearEuro($fila['beneficio'])) ?>
                                <?php if ($fila['precioMedioKg'] !== null): ?>
                                    <br><small><?= esc(formatearEuro($fila['precioMedioKg'])) ?>/kg medio</small>
                                <?php endif; ?>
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
                    $cosecha = buscarCosecha($liquidacion['cosechaId'], $almacen);
                ?>
                    <li>
                        <span><?= esc(formatearFecha($liquidacion['fecha'])) ?> · <?= esc((string) ($cosecha !== null ? $cosecha['anio'] : '?')) ?> · <?= esc(formatearKg((float) $liquidacion['kilos'])) ?></span>
                        <span class="importe-positivo"><?= esc(formatearEuro(ingresoDeLiquidacion($liquidacion))) ?></span>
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
                        <span><?= esc(formatearFecha($gasto['fecha'])) ?> · <?= esc($gasto['descripcion']) ?></span>
                        <span class="importe-negativo">−<?= esc(formatearEuro((float) $gasto['importe'])) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php cerrarPagina(); ?>

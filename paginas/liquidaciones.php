<?php

$almacen = leerAlmacen();
$liquidaciones = $almacen['liquidaciones'];
$participacionOlivar = participacionActiva();

$totalIngresos = 0.0;
foreach ($liquidaciones as $l) {
    $totalIngresos += ingresoDeLiquidacion($l);
}
$totalIngresos = importeSegunVista($totalIngresos, $participacionOlivar);

iniciarPagina('Liquidaciones en este olivar', 'liquidaciones');
cabeceraPagina(
    'Liquidaciones en este olivar',
    'Lo cobrado en este olivar. Para anotar una venta nueva, usa Liquidaciones en el menú.',
);
selectorVistaBalance('liquidaciones');
?>

<p class="aviso" style="margin-bottom:1rem">
    <a href="<?= esc(url('liquidaciones_comunes')) ?>">→ Registrar liquidación conjunta</a>
    (puedes liquidar poco a poco hasta agotar los kg del ejercicio).
</p>

<section class="tarjeta">
    <div class="cabecera-tarjeta">
        <h3 class="titulo-tarjeta">Ingresos imputados a este olivar</h3>
        <span class="importe-positivo">Total: <?= esc(formatearEuro($totalIngresos)) ?></span>
    </div>

    <?php if (count($liquidaciones) === 0): ?>
        <p class="ayuda-estadistica">Aún no hay liquidaciones que afecten a este olivar.</p>
    <?php else: ?>
        <?php
        listaAgrupadaPorFecha(
            $liquidaciones,
            static fn (array $liquidacion): string => (string) $liquidacion['fecha'],
            static function (array $liquidacion) use ($participacionOlivar): void {
                $esParte = !empty($liquidacion['esParteComun']);
                $importe = importeSegunVista(ingresoDeLiquidacion($liquidacion), $participacionOlivar);
                $kgLinea = $liquidacion['kilos'] ?? null;
                ?>
                <li>
                    <div>
                        <strong>
                            <?php if ($kgLinea !== null && $kgLinea > 0): ?>
                                <?= esc(formatearKg((float) $kgLinea)) ?> ·
                            <?php endif; ?>
                            <?= esc(formatearEuro($importe)) ?>
                            <?php if ($kgLinea !== null && $kgLinea > 0 && ($liquidacion['precioPorKilo'] ?? null) !== null): ?>
                                <span class="ayuda-estadistica">(<?= esc(formatearEuro((float) $liquidacion['precioPorKilo'])) ?>/kg)</span>
                            <?php endif; ?>
                        </strong>
                        <?php if ($esParte): ?>
                            <span class="ayuda-estadistica"> · liquidación conjunta ej. <?= (int) ($liquidacion['anio'] ?? 0) ?></span>
                        <?php endif; ?>
                        <p class="ayuda-estadistica">
                            <?= esc(formatearFecha($liquidacion['fecha'])) ?>
                            <?php if ($esParte && !empty($liquidacion['kilosTotalesComun'])): ?>
                                · liquidación total <?= esc(formatearKg((float) $liquidacion['kilosTotalesComun'])) ?>
                            <?php endif; ?>
                        </p>
                        <?php if (!empty($liquidacion['notas'])): ?>
                            <p class="ayuda-estadistica"><?= esc($liquidacion['notas']) ?></p>
                        <?php endif; ?>
                    </div>
                    <div>
                        <span class="importe-positivo"><?= esc(formatearEuro($importe)) ?></span>
                        <?php if ($esParte): ?>
                            <div>
                                <a href="<?= esc(url('liquidaciones_comunes', ['editar' => $liquidacion['liquidacionComunId']])) ?>" class="enlace-accion">Editar liquidación</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </li>
                <?php
            },
            'liquidación',
            'liquidaciones',
            static fn (array $liquidacion): float => importeSegunVista(ingresoDeLiquidacion($liquidacion), $participacionOlivar),
            'importe-positivo',
        );
        ?>
    <?php endif; ?>
</section>

<?php cerrarPagina(); ?>

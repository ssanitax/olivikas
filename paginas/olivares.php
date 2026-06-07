<?php

$usuarioId = (string) $_SESSION['usuario_id'];
$soloMiParte = esVistaMiParte();
$planBasico = esPlanBasico();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    try {
        if ($accion === 'entrar_olivar' && !empty($_POST['explotacion_id']) && !$planBasico) {
            entrarOlivar((string) $_POST['explotacion_id']);
            redirigir(urlConVista('resumen'));
        }

        redirigir(urlConVista('olivares'));
    } catch (Throwable $e) {
        ponerMensaje('error', $e->getMessage());
        redirigir(urlConVista('olivares'));
    }
}

$olivares = olivaresConResumenParaUsuario($usuarioId, $soloMiParte);
usort($olivares, fn ($a, $b) => ($soloMiParte ? $b['beneficioMio'] : $b['beneficio']) <=> ($soloMiParte ? $a['beneficioMio'] : $a['beneficio']));

$global = resumenGlobalParaUsuario($usuarioId, $soloMiParte);
$saldoPagos = saldoPagosGastosParaUsuario($usuarioId);
$esAdmin = !empty($_SESSION['es_admin']);

iniciarPagina('Olivares', 'olivares');
cabeceraPagina(
    'Mis olivares',
    $planBasico
        ? 'Datos de referencia de tus olivares (superficie, olivas, catastro). La contabilidad va toda junta en el resumen.'
        : 'Kg por olivar en Cosechas; se liquidan juntos en Liquidaciones (poco a poco si hace falta). Facturas comunes en su menú.',
);
if (!$planBasico) {
    selectorVistaBalance('olivares');
}
?>

<?php if (count($olivares) === 0): ?>
    <section class="tarjeta vacio">
        <p><strong>Aún no tienes olivares asignados</strong></p>
        <?php if ($esAdmin): ?>
            <p>Ve a <a href="<?= esc(url('admin')) ?>">Administración</a> para crear olivares y vincular usuarios.</p>
        <?php else: ?>
            <p>El administrador debe crearlos en Administración y darte acceso.</p>
        <?php endif; ?>
    </section>
<?php else: ?>
    <section class="tarjeta">
        <h3 class="titulo-tarjeta">
            <?= $planBasico
                ? 'Resumen conjunto'
                : ($soloMiParte ? 'Resumen — solo lo mío' : 'Resumen — total de mis olivares') ?>
        </h3>
        <div class="rejilla-estadisticas">
            <?php
            $tono = $global['totalBeneficio'] >= 0 ? 'positivo' : 'negativo';
            tarjetaEstadistica(
                'Beneficio neto',
                formatearEuro($global['totalBeneficio']),
                $planBasico
                    ? ($soloMiParte ? 'Tu mitad (50 %)' : 'Total conjunto')
                    : ($soloMiParte ? 'Tu parte según % de cada olivar' : 'Suma real de todos tus olivares'),
                $tono,
            );
            tarjetaEstadistica('Ingresos', formatearEuro($global['totalIngresos']));
            tarjetaEstadistica('Gastos', formatearEuro($global['totalGastos']), null, 'negativo');
            if (!$planBasico) {
                tarjetaEstadistica('Kg pendientes', formatearKg($global['kilosPendientesTotal']), null, 'tierra');
            }
            tarjetaEstadistica(
                'Olivas',
                formatearOlivas($global['totalOlivas']),
                'Suma de todos tus olivares',
                'tierra',
            );
            ?>
        </div>
        <?php if (!$planBasico && $soloMiParte && $saldoPagos !== null): ?>
            <p class="aviso aviso-saldo" style="margin-top:1rem">
                Gastos: has pagado <?= esc(formatearEuro($saldoPagos['hasPagado'])) ?>,
                te corresponde <?= esc(formatearEuro($saldoPagos['teCorrespondePagar'])) ?>.
                <?php if ($saldoPagos['saldo'] > 0.01): ?>
                    Te deben <?= esc(formatearEuro($saldoPagos['saldo'])) ?>.
                <?php elseif ($saldoPagos['saldo'] < -0.01): ?>
                    Te falta aportar <?= esc(formatearEuro(abs($saldoPagos['saldo']))) ?>.
                <?php endif; ?>
            </p>
        <?php endif; ?>
    </section>

    <?php if (!$planBasico): ?>
    <section class="tarjeta tarjeta-comparativa" style="margin-top:1.5rem">
        <h3 class="titulo-tarjeta">Comparativa por olivar</h3>
        <div class="tabla-contenedor tabla-contenedor-ancha">
            <table class="tabla tabla-comparativa">
                <thead>
                    <tr>
                        <th class="col-olivar">Olivar</th>
                        <th class="col-pct">Tu %</th>
                        <th class="col-num">m²</th>
                        <th class="col-num">Olivas</th>
                        <th class="col-ref">Ref. cat.</th>
                        <th class="col-importe"><?= $soloMiParte ? 'Tu beneficio' : 'Beneficio total' ?></th>
                        <th class="col-num">Kg pend.</th>
                        <th class="col-accion">Mapa</th>
                        <th class="col-accion"></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($olivares as $olivar): ?>
                        <tr>
                            <td class="col-olivar">
                                <strong><?= esc($olivar['nombre']) ?></strong>
                                <?php if (!empty($olivar['mote'])): ?>
                                    <span class="mote-olivar"><?= esc($olivar['mote']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="col-pct texto-tierra"><?= (int) $olivar['participacion'] ?> %</td>
                            <td class="col-num texto-tierra">
                                <?= ($olivar['superficieM2'] ?? null) !== null && $olivar['superficieM2'] > 0
                                    ? esc(number_format($olivar['superficieM2'], 0, ',', '.'))
                                    : '—' ?>
                            </td>
                            <td class="col-num texto-tierra">
                                <?= ($olivar['numOlivas'] ?? null) !== null
                                    ? esc(number_format($olivar['numOlivas'], 0, ',', '.'))
                                    : '—' ?>
                            </td>
                            <td class="col-ref texto-tierra">
                                <?= !empty($olivar['referenciaCatastral'])
                                    ? esc($olivar['referenciaCatastral'])
                                    : '—' ?>
                            </td>
                            <td class="col-importe <?= ($soloMiParte ? $olivar['beneficioMio'] : $olivar['beneficio']) >= 0 ? 'importe-positivo' : 'importe-negativo' ?>">
                                <?= esc(formatearEuro($soloMiParte ? $olivar['beneficioMio'] : $olivar['beneficio'])) ?>
                            </td>
                            <td class="col-num"><?= esc(formatearKg($olivar['kilosPendientes'])) ?></td>
                            <td class="col-accion">
                                <?php if (!empty($olivar['enlaceCartografia'])): ?>
                                    <a href="<?= esc($olivar['enlaceCartografia']) ?>" class="enlace-accion" target="_blank" rel="noopener noreferrer">Cartografía</a>
                                <?php else: ?>
                                    <span class="texto-tierra">—</span>
                                <?php endif; ?>
                            </td>
                            <td class="col-accion">
                                <form method="post" class="formulario-inline">
                                    <input type="hidden" name="accion" value="entrar_olivar">
                                    <input type="hidden" name="explotacion_id" value="<?= esc($olivar['id']) ?>">
                                    <button type="submit" class="boton boton-secundario boton-tabla">Abrir</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
    <?php endif; ?>

    <h3 class="titulo-seccion-olivares"><?= $planBasico ? 'Tus olivares' : 'Acceso rápido' ?></h3>
    <div class="rejilla-olivares">
        <?php foreach ($olivares as $olivar): ?>
            <article class="tarjeta tarjeta-olivar<?= $olivar['activo'] ? ' olivar-activo' : '' ?>">
                <?php if ($olivar['activo']): ?>
                    <span class="etiqueta-activo">Activo</span>
                <?php endif; ?>
                <h3 class="nombre-olivar">
                    <?= esc($olivar['nombre']) ?>
                    <?php if (!empty($olivar['mote'])): ?>
                        <span class="mote-olivar"><?= esc($olivar['mote']) ?></span>
                    <?php endif; ?>
                </h3>
                <?php if (!empty($olivar['enlaceCartografia'])): ?>
                    <p>
                        <a href="<?= esc($olivar['enlaceCartografia']) ?>" class="enlace-olivar-util" target="_blank" rel="noopener noreferrer">Ver cartografía</a>
                    </p>
                <?php endif; ?>
                <?php if (!$planBasico && $olivar['compartido']): ?>
                    <p class="ayuda-estadistica">Compartido · tu parte <?= (int) $olivar['participacion'] ?> %</p>
                <?php endif; ?>
                <dl class="mini-resumen">
                    <?php if (($olivar['superficieM2'] ?? null) !== null || ($olivar['numOlivas'] ?? null) !== null): ?>
                        <div>
                            <dt>Superficie</dt>
                            <dd class="texto-tierra"><?= esc(formatearSuperficieM2($olivar['superficieM2'] ?? null)) ?></dd>
                        </div>
                        <div>
                            <dt>Olivas</dt>
                            <dd class="texto-tierra"><?= esc(formatearOlivas($olivar['numOlivas'] ?? null)) ?></dd>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($olivar['referenciaCatastral'])): ?>
                        <div class="dato-largo">
                            <dt>Ref. catastral</dt>
                            <dd class="texto-tierra"><code class="ref-catastral"><?= esc($olivar['referenciaCatastral']) ?></code></dd>
                        </div>
                    <?php endif; ?>
                    <?php if (($olivar['valorCatastral'] ?? null) !== null): ?>
                        <div class="dato-largo">
                            <dt>Valor cat. <?= (int) $olivar['anioValorCatastral'] ?></dt>
                            <dd class="texto-tierra"><?= esc(formatearEuro($olivar['valorCatastral'])) ?></dd>
                        </div>
                    <?php endif; ?>
                    <?php if (!$planBasico): ?>
                    <div>
                        <dt><?= $soloMiParte ? 'Tu beneficio' : 'Beneficio' ?></dt>
                        <dd class="<?= ($soloMiParte ? $olivar['beneficioMio'] : $olivar['beneficio']) >= 0 ? 'importe-positivo' : 'importe-negativo' ?>">
                            <?= esc(formatearEuro($soloMiParte ? $olivar['beneficioMio'] : $olivar['beneficio'])) ?>
                        </dd>
                    </div>
                    <div>
                        <dt>Kg pendientes</dt>
                        <dd class="texto-tierra"><?= esc(formatearKg($olivar['kilosPendientes'])) ?></dd>
                    </div>
                    <?php endif; ?>
                </dl>
                <?php if (!$planBasico): ?>
                <form method="post" action="<?= esc(urlConVista('olivares')) ?>">
                    <input type="hidden" name="accion" value="entrar_olivar">
                    <input type="hidden" name="explotacion_id" value="<?= esc($olivar['id']) ?>">
                    <button type="submit" class="boton boton-primario" style="width:100%">Entrar</button>
                </form>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php cerrarPagina(); ?>

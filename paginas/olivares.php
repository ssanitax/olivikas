<?php

$usuarioId = (string) $_SESSION['usuario_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    try {
        if ($accion === 'entrar_olivar' && !empty($_POST['explotacion_id'])) {
            entrarOlivar((string) $_POST['explotacion_id']);
            redirigir(url('resumen'));
        }

        if ($accion === 'crear_olivar' && !empty($_SESSION['es_admin'])) {
            $nombre = trim((string) ($_POST['nombre_olivar'] ?? ''));
            if ($nombre === '') {
                throw new RuntimeException('Escribe un nombre para el olivar.');
            }
            crearOlivarYAsignarme($nombre);
            ponerMensaje('ok', 'Olivar «' . $nombre . '» creado. Ya puedes meter gastos y cosechas.');
            redirigir(url('resumen'));
        }

        redirigir(url('olivares'));
    } catch (Throwable $e) {
        ponerMensaje('error', $e->getMessage());
        redirigir(url('olivares'));
    }
}

$olivares = olivaresConResumenParaUsuario($usuarioId);
usort($olivares, fn ($a, $b) => $b['beneficio'] <=> $a['beneficio']);

$reparto = repartoHerenciaParaUsuario($usuarioId);
$saldoPagos = saldoPagosGastosParaUsuario($usuarioId);
$participacion = $reparto['participacion'];
$esAdmin = !empty($_SESSION['es_admin']);
$mitad = (int) $participacion;

iniciarPagina('Olivares', 'olivares');
cabeceraPagina(
    'Olivares de la herencia',
    'Todos los olivares son de las dos al 50 %. Aquí ves el conjunto, qué corresponde a cada una y el detalle por olivar para comparar rentabilidad.',
);
?>

<?php if (count($olivares) > 0): ?>
    <section class="tarjeta tarjeta-herencia">
        <h3 class="titulo-tarjeta">Todo junto (todos los olivares)</h3>
        <p class="ayuda-estadistica">Cifras reales de la herencia. Debajo, lo que corresponde a ti al <?= esc((string) $mitad) ?> %.</p>
        <div class="rejilla-estadisticas">
            <?php
            $g = $reparto['global'];
            $tono = $g['totalBeneficio'] >= 0 ? 'positivo' : 'negativo';
            tarjetaEstadistica('Ingresos (liquidaciones)', formatearEuro($g['totalIngresos']));
            tarjetaEstadistica('Gastos', formatearEuro($g['totalGastos']), null, 'negativo');
            tarjetaEstadistica('Beneficio neto', formatearEuro($g['totalBeneficio']), 'Ingresos − gastos', $tono);
            tarjetaEstadistica('Kg pendientes', formatearKg($g['kilosPendientesTotal']), null, 'tierra');
            ?>
        </div>
        <?php if ($participacion < 100): ?>
            <div class="bloque-mitad-herencia">
                <h4 class="subtitulo-tarjeta">A cada copropietaria (<?= $mitad ?> %)</h4>
                <ul class="lista-reparto">
                    <li>
                        <span>Te corresponde <strong>recibir</strong> (ingresos)</span>
                        <span class="importe-positivo"><?= esc(formatearEuro($reparto['parteIngresos'])) ?></span>
                    </li>
                    <li>
                        <span>Te corresponde <strong>pagar</strong> (gastos)</span>
                        <span class="importe-negativo"><?= esc(formatearEuro($reparto['parteGastos'])) ?></span>
                    </li>
                    <li>
                        <span><strong>Beneficio neto</strong> a tu nombre</span>
                        <span class="<?= $reparto['parteBeneficio'] >= 0 ? 'importe-positivo' : 'importe-negativo' ?>">
                            <?= esc(formatearEuro($reparto['parteBeneficio'])) ?>
                        </span>
                    </li>
                </ul>
            </div>
            <?php if ($saldoPagos !== null): ?>
                <?php
                $otros = $saldoPagos['copropietarios'];
                $nombreOtro = count($otros) === 1 ? (string) $otros[0]['nombre'] : 'tu copropietaria';
                ?>
                <p class="aviso aviso-saldo">
                    <?php if ($saldoPagos['saldo'] > 0.01): ?>
                        Has pagado <?= esc(formatearEuro($saldoPagos['hasPagado'])) ?> en gastos;
                        tu mitad sería <?= esc(formatearEuro($saldoPagos['teCorrespondePagar'])) ?>.
                        <strong><?= esc($nombreOtro) ?></strong> te correspondería abonar
                        <strong><?= esc(formatearEuro($saldoPagos['saldo'])) ?></strong>
                        (marca «quién pagó» en cada gasto para afinar esto).
                    <?php elseif ($saldoPagos['saldo'] < -0.01): ?>
                        Has pagado <?= esc(formatearEuro($saldoPagos['hasPagado'])) ?>;
                        te corresponde <?= esc(formatearEuro($saldoPagos['teCorrespondePagar'])) ?> al <?= $mitad ?> %.
                        <strong>Te correspondería pagar <?= esc(formatearEuro(abs($saldoPagos['saldo']))) ?></strong>
                        más a <?= esc($nombreOtro) ?> (o que ella registre sus pagos).
                    <?php else: ?>
                        En gastos pagados, lleváis la cuenta al día respecto al <?= $mitad ?> %
                        (<?= esc(formatearEuro($saldoPagos['hasPagado'])) ?> pagado / <?= esc(formatearEuro($saldoPagos['teCorrespondePagar'])) ?> que te toca).
                    <?php endif; ?>
                </p>
            <?php endif; ?>
        <?php endif; ?>
    </section>

    <section class="tarjeta">
        <h3 class="titulo-tarjeta">Comparativa por olivar</h3>
        <p class="ayuda-estadistica">Ordenados por beneficio (mayor arriba). Cifras completas del olivar.</p>
        <div class="tabla-contenedor">
            <table class="tabla tabla-comparativa">
                <thead>
                    <tr>
                        <th>Olivar</th>
                        <th>Beneficio</th>
                        <?php if ($participacion < 100): ?>
                            <th>A cada una (<?= $mitad ?> %)</th>
                        <?php endif; ?>
                        <th>Kg pendientes</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($olivares as $olivar): ?>
                        <tr>
                            <td><strong><?= esc($olivar['nombre']) ?></strong></td>
                            <td class="<?= $olivar['beneficio'] >= 0 ? 'importe-positivo' : 'importe-negativo' ?>">
                                <?= esc(formatearEuro($olivar['beneficio'])) ?>
                            </td>
                            <?php if ($participacion < 100): ?>
                                <td class="texto-tierra">
                                    <?= esc(formatearEuro(parteCorrespondiente($olivar['beneficio'], $participacion))) ?>
                                </td>
                            <?php endif; ?>
                            <td><?= esc(formatearKg($olivar['kilosPendientes'])) ?></td>
                            <td>
                                <form method="post" class="formulario-inline">
                                    <input type="hidden" name="accion" value="entrar_olivar">
                                    <input type="hidden" name="explotacion_id" value="<?= esc($olivar['id']) ?>">
                                    <button type="submit" class="boton boton-secundario" style="padding:0.35rem 0.75rem;font-size:0.85rem">Abrir</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>

<?php if ($esAdmin): ?>
    <section class="tarjeta tarjeta-nuevo-olivar">
        <h3 class="titulo-tarjeta">Añadir olivar a la herencia</h3>
        <form method="post" action="<?= esc(url('olivares')) ?>" class="fila-botones" style="align-items:flex-end">
            <input type="hidden" name="accion" value="crear_olivar">
            <label class="campo" style="flex:1;margin:0">
                <span>Nombre del olivar</span>
                <input type="text" name="nombre_olivar" required placeholder="Ej. Olivar del río, Finca norte…">
            </label>
            <button type="submit" class="boton boton-primario">Crear y abrir</button>
        </form>
        <p class="ayuda-estatistica" style="margin-top:0.75rem">
            Después, en Admin, vincula el olivar a tu hermana si aún no tiene acceso a todos.
        </p>
    </section>
<?php endif; ?>

<?php if (count($olivares) === 0): ?>
    <section class="tarjeta vacio">
        <p><strong>Aún no hay olivares</strong></p>
        <?php if ($esAdmin): ?>
            <p>Crea el primero con el formulario de arriba. Luego crea el usuario de tu hermana al 50 % y dale acceso a todos los olivares.</p>
        <?php else: ?>
            <p>Pide que te den acceso a los olivares de la herencia.</p>
        <?php endif; ?>
    </section>
<?php else: ?>
    <h3 class="titulo-seccion-olivares">Acceso rápido</h3>
    <div class="rejilla-olivares">
        <?php foreach ($olivares as $olivar): ?>
            <article class="tarjeta tarjeta-olivar<?= $olivar['activo'] ? ' olivar-activo' : '' ?>">
                <?php if ($olivar['activo']): ?>
                    <span class="etiqueta-activo">Activo ahora</span>
                <?php endif; ?>
                <h3 class="nombre-olivar"><?= esc($olivar['nombre']) ?></h3>
                <dl class="mini-resumen">
                    <div>
                        <dt>Beneficio olivar</dt>
                        <dd class="<?= $olivar['beneficio'] >= 0 ? 'importe-positivo' : 'importe-negativo' ?>">
                            <?= esc(formatearEuro($olivar['beneficio'])) ?>
                        </dd>
                    </div>
                    <?php if ($participacion < 100): ?>
                        <div>
                            <dt>Tu <?= $mitad ?> %</dt>
                            <dd class="texto-tierra">
                                <?= esc(formatearEuro(parteCorrespondiente($olivar['beneficio'], $participacion))) ?>
                            </dd>
                        </div>
                    <?php else: ?>
                        <div>
                            <dt>Kg pendientes</dt>
                            <dd class="texto-tierra"><?= esc(formatearKg($olivar['kilosPendientes'])) ?></dd>
                        </div>
                    <?php endif; ?>
                </dl>
                <?php if ($participacion < 100): ?>
                    <p class="ayuda-estadistica"><?= esc(formatearKg($olivar['kilosPendientes'])) ?> pendientes</p>
                <?php endif; ?>
                <form method="post" action="<?= esc(url('olivares')) ?>">
                    <input type="hidden" name="accion" value="entrar_olivar">
                    <input type="hidden" name="explotacion_id" value="<?= esc($olivar['id']) ?>">
                    <button type="submit" class="boton boton-primario" style="width:100%">
                        <?= $olivar['activo'] ? 'Ver resumen' : 'Entrar en este olivar' ?>
                    </button>
                </form>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php cerrarPagina(); ?>

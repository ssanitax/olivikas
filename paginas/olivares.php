<?php

$usuarioId = (string) $_SESSION['usuario_id'];
$soloMiParte = esVistaMiParte();
$otrosUsuarios = listarUsuariosExcepto($usuarioId);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    try {
        if ($accion === 'entrar_olivar' && !empty($_POST['explotacion_id'])) {
            entrarOlivar((string) $_POST['explotacion_id']);
            redirigir(urlConVista('resumen'));
        }

        if ($accion === 'crear_olivar') {
            $nombre = trim((string) ($_POST['nombre_olivar'] ?? ''));
            if ($nombre === '') {
                throw new RuntimeException('Escribe un nombre para el olivar.');
            }

            $compartir = $_POST['compartir'] ?? [];
            if (!is_array($compartir)) {
                $compartir = [];
            }

            $miParte = (float) ($_POST['mi_parte'] ?? 100);
            if (count($compartir) > 0 && !isset($_POST['mi_parte'])) {
                $miParte = 50;
            }

            $socios = [];
            $partesSocio = $_POST['parte_socio'] ?? [];
            if (!is_array($partesSocio)) {
                $partesSocio = [];
            }
            foreach ($compartir as $idSocio) {
                $idSocio = (string) $idSocio;
                if ($idSocio === '' || $idSocio === $usuarioId) {
                    continue;
                }
                $socios[] = [
                    'usuario_id' => $idSocio,
                    'participacion' => (float) ($partesSocio[$idSocio] ?? 50),
                ];
            }

            crearOlivarConPropietarios($nombre, $usuarioId, $miParte, $socios);
            ponerMensaje('ok', 'Olivar «' . $nombre . '» creado.');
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
$hayCompartidos = false;
foreach ($olivares as $o) {
    if ($o['compartido']) {
        $hayCompartidos = true;
        break;
    }
}

iniciarPagina('Olivares', 'olivares');
cabeceraPagina(
    'Mis olivares',
    'Crea cada olivar y elige con quién lo compartes. En balances puedes ver el total del olivar o solo tu parte.',
);
selectorVistaBalance('olivares');
?>

<section class="tarjeta tarjeta-nuevo-olivar">
    <h3 class="titulo-tarjeta">Nuevo olivar</h3>
    <form method="post" action="<?= esc(urlConVista('olivares')) ?>">
        <input type="hidden" name="accion" value="crear_olivar">
        <label class="campo">
            <span>Nombre del olivar</span>
            <input type="text" name="nombre_olivar" required placeholder="Ej. Olivar del río, Finca norte…">
        </label>
        <label class="campo">
            <span>Tu parte en este olivar (%)</span>
            <input type="number" name="mi_parte" min="1" max="100" value="100" id="campo-mi-parte">
            <small class="ayuda-estadistica">100 % si es solo tuyo; 50 % si lo compartes a medias</small>
        </label>
        <?php if (count($otrosUsuarios) > 0): ?>
            <fieldset class="campo socios-olivar">
                <legend>Compartir con (opcional)</legend>
                <?php foreach ($otrosUsuarios as $u): ?>
                    <label class="fila-socio">
                        <input type="checkbox" name="compartir[]" value="<?= esc($u['id']) ?>" class="checkbox-compartir">
                        <?= esc($u['nombre']) ?> (<?= esc($u['usuario']) ?>)
                        <input type="number" name="parte_socio[<?= esc($u['id']) ?>]" min="1" max="100" value="50"
                            class="input-parte-socio" title="Su % en este olivar"> %
                    </label>
                <?php endforeach; ?>
            </fieldset>
        <?php else: ?>
            <p class="ayuda-estadistica">Para compartir un olivar, primero debe haber más usuarios (Admin).</p>
        <?php endif; ?>
        <button type="submit" class="boton boton-primario">Crear olivar</button>
    </form>
</section>

<?php if (count($olivares) > 0): ?>
    <section class="tarjeta" style="margin-top:2rem">
        <h3 class="titulo-tarjeta">
            <?= $soloMiParte ? 'Resumen — solo lo mío' : 'Resumen — total de mis olivares' ?>
        </h3>
        <div class="rejilla-estadisticas">
            <?php
            $tono = $global['totalBeneficio'] >= 0 ? 'positivo' : 'negativo';
            tarjetaEstadistica(
                'Beneficio neto',
                formatearEuro($global['totalBeneficio']),
                $soloMiParte ? 'Tu parte según % de cada olivar' : 'Suma real de todos tus olivares',
                $tono,
            );
            tarjetaEstadistica('Ingresos', formatearEuro($global['totalIngresos']));
            tarjetaEstadistica('Gastos', formatearEuro($global['totalGastos']), null, 'negativo');
            tarjetaEstadistica('Kg pendientes', formatearKg($global['kilosPendientesTotal']), null, 'tierra');
            ?>
        </div>
        <?php if ($soloMiParte && $saldoPagos !== null): ?>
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

    <section class="tarjeta" style="margin-top:1.5rem">
        <h3 class="titulo-tarjeta">Comparativa por olivar</h3>
        <div class="tabla-contenedor">
            <table class="tabla tabla-comparativa">
                <thead>
                    <tr>
                        <th>Olivar</th>
                        <th>Tu %</th>
                        <th><?= $soloMiParte ? 'Tu beneficio' : 'Beneficio total' ?></th>
                        <th>Kg pend.</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($olivares as $olivar): ?>
                        <tr>
                            <td><strong><?= esc($olivar['nombre']) ?></strong></td>
                            <td class="texto-tierra"><?= (int) $olivar['participacion'] ?> %</td>
                            <td class="<?= ($soloMiParte ? $olivar['beneficioMio'] : $olivar['beneficio']) >= 0 ? 'importe-positivo' : 'importe-negativo' ?>">
                                <?= esc(formatearEuro($soloMiParte ? $olivar['beneficioMio'] : $olivar['beneficio'])) ?>
                            </td>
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

    <h3 class="titulo-seccion-olivares">Acceso rápido</h3>
    <div class="rejilla-olivares">
        <?php foreach ($olivares as $olivar): ?>
            <article class="tarjeta tarjeta-olivar<?= $olivar['activo'] ? ' olivar-activo' : '' ?>">
                <?php if ($olivar['activo']): ?>
                    <span class="etiqueta-activo">Activo</span>
                <?php endif; ?>
                <h3 class="nombre-olivar"><?= esc($olivar['nombre']) ?></h3>
                <?php if ($olivar['compartido']): ?>
                    <p class="ayuda-estadistica">Compartido · tu parte <?= (int) $olivar['participacion'] ?> %</p>
                <?php endif; ?>
                <dl class="mini-resumen">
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
                </dl>
                <form method="post" action="<?= esc(urlConVista('olivares')) ?>">
                    <input type="hidden" name="accion" value="entrar_olivar">
                    <input type="hidden" name="explotacion_id" value="<?= esc($olivar['id']) ?>">
                    <button type="submit" class="boton boton-primario" style="width:100%">Entrar</button>
                </form>
            </article>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <section class="tarjeta vacio" style="margin-top:1.5rem">
        <p><strong>Aún no tienes olivares</strong></p>
        <p>Usa el formulario de arriba para crear el primero.</p>
    </section>
<?php endif; ?>

<?php cerrarPagina(); ?>

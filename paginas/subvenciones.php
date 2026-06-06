<?php

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    try {
        if ($accion === 'borrar') {
            borrarSubvencion((string) ($_POST['id'] ?? ''));
            ponerMensaje('ok', 'Subvención borrada.');
            redirigir(url('subvenciones'));
        }

        $descripcion = trim((string) ($_POST['descripcion'] ?? ''));
        $importe = (float) ($_POST['importe'] ?? 0);
        $fecha = (string) ($_POST['fecha'] ?? '');
        $notas = trim((string) ($_POST['notas'] ?? ''));

        if ($descripcion === '' || $importe <= 0 || $fecha === '') {
            throw new RuntimeException('Descripción, importe y fecha son obligatorios.');
        }

        $registro = [
            'descripcion' => $descripcion,
            'importe' => $importe,
            'fecha' => $fecha,
            'notas' => $notas !== '' ? $notas : null,
        ];

        if ($accion === 'guardar' && !empty($_POST['id'])) {
            $registro['id'] = (string) $_POST['id'];
            if (!actualizarSubvencion($registro)) {
                throw new RuntimeException('Subvención no encontrada.');
            }
            procesarPdfSubvencionDesdePost($registro['id']);
            ponerMensaje('ok', 'Subvención actualizada.');
        } else {
            $registro['id'] = generarId();
            añadirSubvencion($registro);
            procesarPdfSubvencionDesdePost($registro['id']);
            ponerMensaje('ok', 'Subvención registrada.');
        }

        redirigir(url('subvenciones'));
    } catch (Throwable $e) {
        ponerMensaje('error', $e->getMessage());
        redirigir(!empty($_POST['id']) ? url('subvenciones', ['editar' => (string) $_POST['id']]) : url('subvenciones'));
    }
}

$almacen = leerAlmacen();
$subvenciones = $almacen['subvenciones'];
$editando = null;

if (!empty($_GET['editar'])) {
    $editando = buscarSubvencion((string) $_GET['editar'], $almacen);
}

$participacionOlivar = participacionActiva();
$misOlivares = explotacionesDelUsuario((string) $_SESSION['usuario_id']);
$tieneSubvencionesComunes = count($misOlivares) >= 2;
$totalSubvencionesBruto = array_sum(array_map(fn ($s) => (float) $s['importe'], $subvenciones));
$totalSubvenciones = importeSegunVista($totalSubvencionesBruto, $participacionOlivar);

$hoy = date('Y-m-d');
$formulario = [
    'descripcion' => ($editando !== null ? $editando['descripcion'] : ''),
    'importe' => $editando !== null ? (string) $editando['importe'] : '',
    'fecha' => ($editando !== null ? substr($editando['fecha'], 0, 10) : null) ?? $hoy,
    'notas' => ($editando !== null ? ($editando['notas'] ?? '') : ''),
];

$ejercicioForm = ejercicioDeFechaGasto($formulario['fecha'], $almacen['cosechas']);

iniciarPagina('Subvenciones', 'subvenciones');
cabeceraPagina(
    'Subvenciones de este olivar',
    'Ayudas o subvenciones que recibís por este olivar. Cuentan como ingreso en el resumen y beneficio del ejercicio.',
);
?>
<?php if ($tieneSubvencionesComunes): ?>
<p class="ayuda-estadistica" style="margin-top:-1rem;margin-bottom:1rem">
    <a href="<?= esc(url('subvenciones_comunes')) ?>">Subvenciones comunes</a> — para ayudas que os dan junta a varios olivares (reparto por olivas).
</p>
<?php endif; ?>
<?php
selectorVistaBalance('subvenciones');
?>

<div class="rejilla-dos-columnas">
    <section class="tarjeta">
        <h3 class="titulo-tarjeta"><?= $editando ? 'Editar subvención' : 'Nueva subvención' ?></h3>
        <form method="post" action="<?= esc(url('subvenciones')) ?>" enctype="multipart/form-data">
            <input type="hidden" name="accion" value="guardar">
            <?php if ($editando): ?>
                <input type="hidden" name="id" value="<?= esc($editando['id']) ?>">
            <?php endif; ?>

            <label class="campo">
                <span>Descripción</span>
                <input type="text" name="descripcion" required
                    placeholder="Ej. Ayuda PAC, subvención Junta…"
                    value="<?= esc($formulario['descripcion']) ?>">
            </label>

            <div class="rejilla-campos">
                <label class="campo">
                    <span>Importe (€)</span>
                    <input type="number" name="importe" min="0.01" step="0.01" required
                        value="<?= esc($formulario['importe']) ?>">
                </label>
                <label class="campo">
                    <span>Fecha de cobro</span>
                    <input type="date" name="fecha" required value="<?= esc($formulario['fecha']) ?>">
                </label>
            </div>
            <p class="ayuda-estadistica">
                Con esta fecha se imputa al ejercicio <strong><?= (int) $ejercicioForm ?></strong>
                (según el cierre de cada cosecha en «Cosechas»).
            </p>

            <label class="campo">
                <span>Notas (opcional)</span>
                <textarea name="notas" rows="3"><?= esc($formulario['notas']) ?></textarea>
            </label>

            <label class="campo">
                <span>Documento PDF (opcional)</span>
                <input type="file" name="pdf" accept="application/pdf,.pdf">
                <?php if ($editando && !empty($editando['archivoPdf'])): ?>
                    <small class="ayuda-estadistica">
                        Adjunto: <?= esc($editando['archivoPdf']) ?> —
                        <?php enlacePdfSubvencion((string) $editando['id'], (string) $editando['archivoPdf']); ?>
                    </small>
                    <label class="fila-checkbox-inline">
                        <input type="checkbox" name="quitar_pdf" value="1">
                        Quitar PDF
                    </label>
                <?php else: ?>
                    <small class="ayuda-estadistica">PDF, máximo 10 MB</small>
                <?php endif; ?>
            </label>

            <div class="fila-botones">
                <button type="submit" class="boton boton-primario">
                    <?= $editando ? 'Guardar cambios' : 'Registrar subvención' ?>
                </button>
                <?php if ($editando): ?>
                    <a href="<?= esc(url('subvenciones')) ?>" class="boton boton-secundario">Cancelar</a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <section class="tarjeta">
        <div class="cabecera-tarjeta">
            <h3 class="titulo-tarjeta">Historial</h3>
            <span class="importe-positivo">Total: <?= esc(formatearEuro($totalSubvenciones)) ?></span>
        </div>

        <?php if (count($subvenciones) === 0): ?>
            <p class="ayuda-estadistica">Aún no hay subvenciones registradas.</p>
        <?php else: ?>
            <ul class="lista-registros">
                <?php foreach ($subvenciones as $subvencion):
                    $esParte = !empty($subvencion['esParteComun']);
                    $importeLinea = importeSegunVista((float) $subvencion['importe'], $participacionOlivar);
                ?>
                    <li>
                        <div>
                            <strong><?= esc($subvencion['descripcion']) ?></strong>
                            <?php if ($esParte): ?>
                                <span class="ayuda-estadistica"> · parte de subvención común</span>
                            <?php endif; ?>
                            <p class="ayuda-estadistica">
                                <?= esc(formatearFecha($subvencion['fecha'])) ?>
                                · ejercicio <?= (int) ejercicioDeFechaGasto($subvencion['fecha'], $almacen['cosechas']) ?>
                                <?php if ($esParte && !empty($subvencion['importeTotalComun'])): ?>
                                    · total ayuda <?= esc(formatearEuro((float) $subvencion['importeTotalComun'])) ?>
                                    · reparto por olivas
                                <?php endif; ?>
                            </p>
                            <?php if (!empty($subvencion['notas'])): ?>
                                <p class="ayuda-estadistica"><?= esc($subvencion['notas']) ?></p>
                            <?php endif; ?>
                            <?php
                            $pdfId = $esParte ? (string) ($subvencion['subvencionComunId'] ?? '') : (string) $subvencion['id'];
                            if (!empty($subvencion['archivoPdf'])) {
                                enlacePdfSubvencion($pdfId, (string) $subvencion['archivoPdf']);
                            }
                            ?>
                        </div>
                        <div>
                            <span class="importe-positivo"><?= esc(formatearEuro($importeLinea)) ?></span>
                            <?php if ($esParte): ?>
                                <div>
                                    <a href="<?= esc(url('subvenciones_comunes', ['editar' => $subvencion['subvencionComunId']])) ?>" class="enlace-accion">Editar subvención</a>
                                </div>
                            <?php else: ?>
                                <div>
                                    <a href="<?= esc(url('subvenciones', ['editar' => $subvencion['id']])) ?>" class="enlace-accion">Editar</a>
                                    <form method="post" action="<?= esc(url('subvenciones')) ?>" style="display:inline" onsubmit="return confirm('¿Borrar esta subvención?')">
                                        <input type="hidden" name="accion" value="borrar">
                                        <input type="hidden" name="id" value="<?= esc($subvencion['id']) ?>">
                                        <button type="submit" class="enlace-accion enlace-borrar">Borrar</button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<?php cerrarPagina(); ?>

<?php

$usuarioId = (string) $_SESSION['usuario_id'];
$misOlivares = explotacionesDelUsuario($usuarioId);
$planBasico = esPlanBasico();
$minOlivares = minimoOlivaresConjunto();

if (count($misOlivares) < $minOlivares) {
    iniciarPagina($planBasico ? 'Subvenciones' : 'Subvenciones comunes', 'subvenciones_comunes');
    cabeceraPagina(
        $planBasico ? 'Subvenciones' : 'Subvenciones comunes',
        $planBasico
            ? 'Ayudas y subvenciones del conjunto de olivares.'
            : 'Cuando una ayuda o subvención os la dan junta para varios olivares.',
    );
    ?>
    <section class="tarjeta vacio">
        <p><strong><?= $planBasico ? 'Aún no tienes olivares asignados' : 'Necesitas al menos dos olivares' ?></strong></p>
        <p><?= $planBasico
            ? 'Pide al administrador que te asigne acceso a tus olivares.'
            : 'Las subvenciones comunes reparten un importe entre varios olivares según sus olivas. Con un solo olivar, usa <a href="' . esc(url('subvenciones')) . '">Subvenciones</a> dentro de ese olivar.' ?></p>
        <?php if (!$planBasico): ?>
            <p><a href="<?= esc(url('olivares')) ?>" class="boton boton-secundario">Volver a olivares</a></p>
        <?php endif; ?>
    </section>
    <?php
    cerrarPagina();
    return;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    try {
        if ($accion === 'borrar') {
            if (!borrarSubvencionComun((string) ($_POST['id'] ?? ''), $usuarioId)) {
                throw new RuntimeException('No se pudo borrar.');
            }
            ponerMensaje('ok', 'Subvención común borrada.');
            redirigir(url('subvenciones_comunes'));
        }

        $descripcion = trim((string) ($_POST['descripcion'] ?? ''));
        $importe = (float) ($_POST['importe'] ?? 0);
        $fecha = (string) ($_POST['fecha'] ?? '');
        $notas = trim((string) ($_POST['notas'] ?? ''));
        $marcados = $_POST['olivares'] ?? [];
        if (!is_array($marcados)) {
            $marcados = [];
        }
        $olivarIds = array_values(array_unique(array_map('strval', $marcados)));

        if ($planBasico) {
            $descripcion = 'Subvención';
            if ($importe <= 0 || $fecha === '') {
                throw new RuntimeException('Importe y fecha son obligatorios.');
            }
        } elseif ($descripcion === '' || $importe <= 0 || $fecha === '') {
            throw new RuntimeException('Descripción, importe y fecha son obligatorios.');
        }

        $registro = [
            'descripcion' => $descripcion,
            'importe' => $importe,
            'fecha' => $fecha,
            'notas' => $notas !== '' ? $notas : null,
            'olivarIds' => $olivarIds,
        ];

        if ($accion === 'guardar' && !empty($_POST['id'])) {
            $registro['id'] = (string) $_POST['id'];
        }

        $subvencionId = guardarSubvencionComun($registro, $usuarioId);
        if (!$planBasico) {
            procesarPdfSubvencionDesdePost($subvencionId);
        }
        ponerMensaje('ok', !empty($_POST['id']) ? 'Subvención común actualizada.' : 'Subvención común registrada.');
        redirigir(url('subvenciones_comunes'));
    } catch (Throwable $e) {
        ponerMensaje('error', $e->getMessage());
        redirigir(!empty($_POST['id']) ? url('subvenciones_comunes', ['editar' => (string) $_POST['id']]) : url('subvenciones_comunes'));
    }
}

$subvencionesComunes = subvencionesComunesVisiblesParaUsuario($usuarioId);
$editando = null;
if (!empty($_GET['editar'])) {
    $editando = buscarSubvencionComun((string) $_GET['editar'], $usuarioId);
}

$hoy = date('Y-m-d');
$olivaresMarcados = $editando !== null ? $editando['olivarIds'] : array_column($misOlivares, 'id');
$formulario = [
    'descripcion' => $editando !== null ? $editando['descripcion'] : '',
    'importe' => $editando !== null ? (string) $editando['importe'] : '',
    'fecha' => ($editando !== null ? substr($editando['fecha'], 0, 10) : null) ?? $hoy,
    'notas' => $editando !== null ? ($editando['notas'] ?? '') : '',
];

$nombresOlivar = [];
$olivasPorOlivar = [];
foreach ($misOlivares as $o) {
    $nombresOlivar[(string) $o['id']] = (string) $o['nombre'];
    $olivasPorOlivar[(string) $o['id']] = ($o['num_olivas'] ?? null) !== null && $o['num_olivas'] !== ''
        ? (int) $o['num_olivas'] : null;
}

iniciarPagina($planBasico ? 'Subvenciones' : 'Subvenciones comunes', 'subvenciones_comunes');
cabeceraPagina(
    $planBasico ? 'Subvenciones' : 'Subvenciones comunes',
    $planBasico
        ? 'Ayudas del conjunto. Cuentan en el año de la fecha de cobro; reparto automático por olivas.'
        : 'Ayudas que os dan para varios olivares a la vez. El importe se reparte entre ellos según el número de olivas de cada uno (regla de tres).',
);
?>

<div class="rejilla-dos-columnas">
    <section class="tarjeta">
        <h3 class="titulo-tarjeta"><?= $editando ? ($planBasico ? 'Editar subvención' : 'Editar subvención común') : ($planBasico ? 'Nueva subvención' : 'Nueva subvención común') ?></h3>
        <form method="post" action="<?= esc(url('subvenciones_comunes')) ?>" enctype="multipart/form-data">
            <input type="hidden" name="accion" value="guardar">
            <?php if ($editando): ?>
                <input type="hidden" name="id" value="<?= esc($editando['id']) ?>">
            <?php endif; ?>

            <?php if ($planBasico): ?>
                <input type="hidden" name="descripcion" value="Subvención">
            <?php else: ?>
            <label class="campo">
                <span>Descripción</span>
                <input type="text" name="descripcion" required
                    placeholder="Ej. Ayuda PAC conjunta, subvención Junta…"
                    value="<?= esc($formulario['descripcion']) ?>">
            </label>
            <?php endif; ?>

            <div class="rejilla-campos">
                <label class="campo">
                    <span>Importe total (€)</span>
                    <input type="number" name="importe" min="0.01" step="0.01" required
                        value="<?= esc($formulario['importe']) ?>">
                </label>
                <label class="campo">
                    <span>Fecha de cobro</span>
                    <input type="date" name="fecha" required value="<?= esc($formulario['fecha']) ?>">
                </label>
            </div>

            <?php if (!$planBasico): ?>
            <fieldset class="campo bloque-checkboxes">
                <legend class="bloque-checkboxes-titulo">Olivares incluidos</legend>
                <p class="bloque-checkboxes-ayuda">
                    Marca los olivares a los que afecta esta ayuda. El reparto es proporcional a sus olivas
                    (dato de Admin). Si falta en algún olivar, se reparte a partes iguales entre los marcados.
                </p>
                <div class="tabla-checkboxes tabla-checkboxes--tres">
                    <div class="tabla-checkboxes-cabecera" aria-hidden="true">
                        <span>Incluir</span>
                        <span>Olivar</span>
                        <span>Olivas</span>
                    </div>
                    <?php foreach ($misOlivares as $olivar): ?>
                        <label class="fila-checkbox">
                            <span class="col-check">
                                <input type="checkbox" name="olivares[]" value="<?= esc($olivar['id']) ?>"
                                    <?= in_array((string) $olivar['id'], $olivaresMarcados, true) ? 'checked' : '' ?>
                                    aria-label="Incluir <?= esc(etiquetaOlivarLista((string) $olivar['nombre'], $olivar['mote'] ?? null)) ?>">
                            </span>
                            <span class="col-etiqueta"><?= esc(etiquetaOlivarLista((string) $olivar['nombre'], $olivar['mote'] ?? null)) ?></span>
                            <span class="col-dato texto-tierra">
                                <?= esc(formatearOlivas($olivasPorOlivar[(string) $olivar['id']] ?? null)) ?>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>
            <?php endif; ?>

            <label class="campo">
                <span>Notas (opcional)</span>
                <textarea name="notas" rows="2"><?= esc($formulario['notas']) ?></textarea>
            </label>

            <?php if (!$planBasico): ?>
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
            <?php endif; ?>

            <div class="fila-botones">
                <button type="submit" class="boton boton-primario">
                    <?= $editando ? 'Guardar cambios' : 'Registrar subvención' ?>
                </button>
                <?php if ($editando): ?>
                    <a href="<?= esc(url('subvenciones_comunes')) ?>" class="boton boton-secundario">Cancelar</a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <section class="tarjeta">
        <h3 class="titulo-tarjeta">Subvenciones registradas</h3>
        <?php if (count($subvencionesComunes) === 0): ?>
            <p class="ayuda-estadistica">Aún no hay subvenciones comunes.</p>
        <?php else: ?>
            <ul class="lista-registros">
                <?php foreach ($subvencionesComunes as $subvencion): ?>
                    <li>
                        <div>
                            <strong><?= esc($subvencion['descripcion']) ?></strong>
                            <p class="ayuda-estadistica">
                                <?= esc(formatearFecha($subvencion['fecha'])) ?> ·
                                <?= esc(formatearEuro((float) $subvencion['importe'])) ?>
                                <?php if (!$planBasico): ?>
                                    total · reparto por olivas
                                <?php endif; ?>
                            </p>
                            <?php if (!$planBasico): ?>
                            <p class="ayuda-estadistica">
                                Olivares:
                                <?php
                                $olivasPorOlivar = [];
                                $sumaOlivas = 0;
                                foreach ($subvencion['olivarIds'] as $oid) {
                                    $olivas = numOlivasDeExplotacion($oid);
                                    $olivasPorOlivar[$oid] = $olivas;
                                    $sumaOlivas += $olivas;
                                }
                                $detalle = [];
                                foreach ($subvencion['olivarIds'] as $oid) {
                                    $nombre = $nombresOlivar[$oid] ?? $oid;
                                    $olivas = $olivasPorOlivar[$oid];
                                    $parte = $sumaOlivas > 0
                                        ? (float) $subvencion['importe'] * ($olivas / $sumaOlivas)
                                        : (float) $subvencion['importe'] / count($subvencion['olivarIds']);
                                    $detalle[] = $nombre . ' (' . formatearOlivas($olivas > 0 ? $olivas : null) . ' → ' . formatearEuro($parte) . ')';
                                }
                                echo esc(implode(' · ', $detalle));
                                ?>
                            </p>
                            <?php endif; ?>
                            <?php if (!$planBasico && !empty($subvencion['archivoPdf'])) {
                                enlacePdfSubvencion((string) $subvencion['id'], (string) $subvencion['archivoPdf']);
                            } ?>
                        </div>
                        <div>
                            <a href="<?= esc(url('subvenciones_comunes', ['editar' => $subvencion['id']])) ?>" class="enlace-accion">Editar</a>
                            <form method="post" action="<?= esc(url('subvenciones_comunes')) ?>" style="display:inline" onsubmit="return confirm('¿Borrar esta subvención común?')">
                                <input type="hidden" name="accion" value="borrar">
                                <input type="hidden" name="id" value="<?= esc($subvencion['id']) ?>">
                                <button type="submit" class="enlace-accion enlace-borrar">Borrar</button>
                            </form>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<?php cerrarPagina(); ?>

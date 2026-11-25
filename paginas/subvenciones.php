<?php

$usuarioId = (string) $_SESSION['usuario_id'];
$misOlivares = explotacionesDelUsuario($usuarioId);
$nombresOlivar = [];
foreach ($misOlivares as $olivar) {
    $nombresOlivar[(string) $olivar['id']] = etiquetaOlivarLista((string) $olivar['nombre'], $olivar['mote'] ?? null);
}

if (count($misOlivares) === 0) {
    iniciarPagina('Subvenciones', 'subvenciones');
    cabeceraPagina('Subvenciones', 'La ayuda entra en las cosechas del ejercicio que marques.');
    ?>
    <section class="tarjeta vacio">
        <p><strong>Aún no tienes olivares</strong></p>
        <p>Pide al administrador que te asigne acceso antes de registrar ayudas.</p>
    </section>
    <?php
    cerrarPagina();
    return;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    try {
        if ($accion === 'borrar') {
            borrarSubvencionDelUsuario((string) ($_POST['id'] ?? ''), $usuarioId);
            ponerMensaje('ok', 'Subvención borrada.');
            redirigir(url('subvenciones'));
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

        if ($descripcion === '' || $importe <= 0 || $fecha === '') {
            throw new RuntimeException('Descripción, importe y fecha son obligatorios.');
        }

        $subvencionId = guardarSubvencionEnOlivares([
            'id' => (string) ($_POST['id'] ?? ''),
            'descripcion' => $descripcion,
            'importe' => $importe,
            'fecha' => $fecha,
            'notas' => $notas !== '' ? $notas : null,
            'olivarIds' => $olivarIds,
        ], $usuarioId);
        procesarPdfSubvencionDesdePost($subvencionId);
        $cuantas = count($olivarIds);
        ponerMensaje(
            'ok',
            $cuantas === 1
                ? 'Subvención guardada en 1 cosecha.'
                : 'Subvención guardada en ' . $cuantas . ' cosechas.',
        );
        redirigir(url('subvenciones'));
    } catch (Throwable $e) {
        ponerMensaje('error', $e->getMessage());
        $volver = ['ejercicio' => (string) ($_POST['ejercicio'] ?? '')];
        if (!empty($_POST['id'])) {
            $volver['editar'] = (string) $_POST['id'];
        }
        redirigir(url('subvenciones', $volver));
    }
}

$subvenciones = subvencionesVisiblesParaUsuario($usuarioId);
$olivarVista = idOlivarEnVista();
if ($olivarVista !== null) {
    $filtradas = [];
    foreach ($subvenciones as $subvencion) {
        $ids = array_map('strval', $subvencion['olivarIds'] ?? []);
        if (!in_array($olivarVista, $ids, true)) {
            continue;
        }
        if (count($ids) > 1) {
            $ejercicio = ejercicioDeFechaGasto((string) $subvencion['fecha'], cosechasDeExplotacion($olivarVista));
            $parte = importeSubvencionComunEnOlivar($subvencion, $olivarVista, $ejercicio);
            if ($parte > 0) {
                $subvencion['importe'] = $parte;
            }
        }
        $filtradas[] = $subvencion;
    }
    $subvenciones = $filtradas;
}
$editando = null;
if (!empty($_GET['editar'])) {
    $editando = buscarSubvencionDelUsuario((string) $_GET['editar'], $usuarioId);
}

$hoy = date('Y-m-d');
$formulario = [
    'descripcion' => $editando !== null ? (string) $editando['descripcion'] : '',
    'importe' => $editando !== null ? (string) $editando['importe'] : '',
    'fecha' => $editando !== null ? substr((string) $editando['fecha'], 0, 10) : $hoy,
    'notas' => $editando !== null ? (string) ($editando['notas'] ?? '') : '',
];

$cosechasUsuario = cosechasDelUsuario($usuarioId);
$aniosConCosecha = [];
foreach ($cosechasUsuario as $cosecha) {
    $aniosConCosecha[(int) $cosecha['anio']] = true;
}
krsort($aniosConCosecha);

$ejercicio = (int) ($_GET['ejercicio'] ?? 0);
if ($ejercicio < 2000) {
    $ejercicio = (int) date('Y');
    if ($editando !== null) {
        $votos = [];
        foreach ($editando['olivarIds'] as $oid) {
            $anio = ejercicioDeFechaGasto($formulario['fecha'], cosechasDeExplotacion((string) $oid));
            $votos[$anio] = ($votos[$anio] ?? 0) + 1;
        }
        if ($votos !== []) {
            arsort($votos);
            $ejercicio = (int) array_key_first($votos);
        }
    } elseif ($aniosConCosecha !== []) {
        $ejercicio = (int) array_key_first($aniosConCosecha);
    }
}

$cosechasEjercicio = [];
foreach ($cosechasUsuario as $cosecha) {
    if ((int) $cosecha['anio'] === $ejercicio) {
        $cosechasEjercicio[$cosecha['explotacionId']] = $cosecha;
    }
}

$marcados = $editando !== null ? $editando['olivarIds'] : array_keys($cosechasEjercicio);
$filasSeleccion = $cosechasEjercicio;
if ($editando !== null) {
    foreach ($editando['olivarIds'] as $oid) {
        $oid = (string) $oid;
        if (!isset($filasSeleccion[$oid]) && isset($nombresOlivar[$oid])) {
            $filasSeleccion[$oid] = null;
        }
    }
}

iniciarPagina('Subvenciones', 'subvenciones');
cabeceraPagina(
    'Subvenciones',
    'Elige el ejercicio y marca cuántas cosechas entran en la ayuda. Con una, el importe es de ese olivar. Con varias, se reparte por número de olivas.',
);
?>

<div class="rejilla-dos-columnas">
    <section class="tarjeta">
        <h3 class="titulo-tarjeta"><?= $editando ? 'Editar subvención' : 'Nueva subvención' ?></h3>

        <form method="get" action="index.php" class="formulario-ejercicio">
            <input type="hidden" name="p" value="subvenciones">
            <?php if ($editando): ?>
                <input type="hidden" name="editar" value="<?= esc($editando['id']) ?>">
            <?php endif; ?>
            <label class="campo">
                <span>Ejercicio</span>
                <span class="fila-ejercicio">
                    <input type="number" name="ejercicio" min="2000" max="2100" required value="<?= (int) $ejercicio ?>">
                    <button type="submit" class="boton boton-secundario">Ver cosechas</button>
                </span>
            </label>
        </form>

        <form method="post" action="<?= esc(url('subvenciones')) ?>" enctype="multipart/form-data" id="form-subvenciones">
            <input type="hidden" name="accion" value="guardar">
            <input type="hidden" name="ejercicio" value="<?= (int) $ejercicio ?>">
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
                Si marcas varias cosechas, el importe es el total y se reparte según las olivas de cada olivar.
            </p>

            <fieldset class="campo bloque-checkboxes">
                <legend class="bloque-checkboxes-titulo">Cosechas del ejercicio <?= (int) $ejercicio ?></legend>
                <?php if ($filasSeleccion === []): ?>
                    <p class="bloque-checkboxes-ayuda">
                        No hay cosechas en <?= (int) $ejercicio ?>.
                        Regístralas en <a href="<?= esc(url('cosechas')) ?>">Cosechas</a> y vuelve a elegir el ejercicio.
                    </p>
                <?php else: ?>
                    <p class="bloque-checkboxes-ayuda">
                        Marca las cosechas de este ejercicio a las que entra la ayuda.
                    </p>
                    <p class="cuenta-seleccion" id="cuenta-subvenciones" aria-live="polite"></p>
                    <div class="tabla-checkboxes tabla-checkboxes--tres">
                        <div class="tabla-checkboxes-cabecera" aria-hidden="true">
                            <span>Entra</span>
                            <span>Cosecha</span>
                            <span>Kilos</span>
                        </div>
                        <?php foreach ($filasSeleccion as $oid => $cosecha):
                            $oid = (string) $oid;
                            $nombre = $nombresOlivar[$oid] ?? $oid;
                            ?>
                            <div class="fila-checkbox">
                                <span class="col-check">
                                    <input type="checkbox" name="olivares[]" value="<?= esc($oid) ?>" id="ayuda-<?= esc($oid) ?>"
                                        <?= in_array($oid, $marcados, true) ? 'checked' : '' ?>>
                                </span>
                                <label class="col-etiqueta" for="ayuda-<?= esc($oid) ?>">
                                    <?= esc($nombre) ?>
                                    <?php if ($cosecha === null): ?>
                                        <span class="texto-tierra"> · sin cosecha en este ejercicio</span>
                                    <?php endif; ?>
                                </label>
                                <span class="col-dato texto-tierra">
                                    <?php if ($cosecha !== null && $cosecha['kilos'] !== null): ?>
                                        <?= esc(formatearKg((float) $cosecha['kilos'])) ?>
                                    <?php else: ?>
                                        —
                                    <?php endif; ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </fieldset>

            <label class="campo">
                <span>Notas (opcional)</span>
                <textarea name="notas" rows="2"><?= esc($formulario['notas']) ?></textarea>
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
        <h3 class="titulo-tarjeta">Registradas</h3>
        <?php if (count($subvenciones) === 0): ?>
            <p class="ayuda-estadistica">Aún no hay subvenciones.</p>
        <?php else: ?>
            <?php
            listaAgrupadaPorFecha(
                $subvenciones,
                static fn (array $subvencion): string => (string) $subvencion['fecha'],
                static function (array $subvencion) use ($nombresOlivar): void {
                    $ids = $subvencion['olivarIds'];
                    $n = count($ids);
                    ?>
                    <li>
                        <div>
                            <strong><?= esc($subvencion['descripcion']) ?></strong>
                            <p class="ayuda-estadistica">
                                <?= esc(formatearFecha($subvencion['fecha'])) ?>
                                · <?= esc(formatearEuro((float) $subvencion['importe'])) ?>
                                · <?= $n === 1 ? '1 cosecha' : (int) $n . ' cosechas' ?>
                                <?php if ($n > 1): ?>
                                    · reparto por olivas
                                <?php endif; ?>
                            </p>
                            <p class="ayuda-estadistica">
                                <?php
                                $detalle = [];
                                foreach ($ids as $oid) {
                                    $nombre = $nombresOlivar[(string) $oid] ?? (string) $oid;
                                    $anio = ejercicioDeFechaGasto((string) $subvencion['fecha'], cosechasDeExplotacion((string) $oid));
                                    $detalle[] = $nombre . ' (ejercicio ' . $anio . ')';
                                }
                                echo esc(implode(' · ', $detalle));
                                ?>
                            </p>
                            <?php if (!empty($subvencion['notas'])): ?>
                                <p class="ayuda-estadistica"><?= esc($subvencion['notas']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($subvencion['archivoPdf'])) {
                                enlacePdfSubvencion((string) $subvencion['id'], (string) $subvencion['archivoPdf']);
                            } ?>
                        </div>
                        <div>
                            <span class="importe-positivo"><?= esc(formatearEuro((float) $subvencion['importe'])) ?></span>
                            <div>
                                <a href="<?= esc(url('subvenciones', ['editar' => $subvencion['id']])) ?>" class="enlace-accion">Editar</a>
                                <form method="post" action="<?= esc(url('subvenciones')) ?>" style="display:inline" onsubmit="return confirm('¿Borrar esta subvención?')">
                                    <input type="hidden" name="accion" value="borrar">
                                    <input type="hidden" name="id" value="<?= esc($subvencion['id']) ?>">
                                    <button type="submit" class="enlace-accion enlace-borrar">Borrar</button>
                                </form>
                            </div>
                        </div>
                    </li>
                    <?php
                },
                'subvención',
                'subvenciones',
                static fn (array $subvencion): float => (float) $subvencion['importe'],
                'importe-positivo',
            );
            ?>
        <?php endif; ?>
    </section>
</div>
<script>
(function () {
    var form = document.getElementById('form-subvenciones');
    var cuenta = document.getElementById('cuenta-subvenciones');
    if (!form || !cuenta) return;
    function refrescar() {
        var n = form.querySelectorAll('input[name="olivares[]"]:checked').length;
        cuenta.textContent = n === 1
            ? 'Entra 1 cosecha en esta ayuda.'
            : 'Entran ' + n + ' cosechas en esta ayuda.';
    }
    form.addEventListener('change', refrescar);
    refrescar();
})();
</script>
<?php cerrarPagina(); ?>

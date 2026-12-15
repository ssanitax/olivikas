<?php

$usuarioId = (string) $_SESSION['usuario_id'];
$misOlivares = explotacionesDelUsuario($usuarioId);

if (count($misOlivares) === 0) {
    iniciarPagina('Cosechas', 'cosechas');
    cabeceraPagina('Cosechas', 'Cada olivar que marques entra como una cosecha del ejercicio.');
    ?>
    <section class="tarjeta vacio">
        <p><strong>Aún no tienes olivares</strong></p>
        <p>Pide al administrador que te asigne acceso antes de registrar la campaña.</p>
    </section>
    <?php
    cerrarPagina();
    return;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    try {
        if ($accion === 'borrar') {
            borrarEjercicioCosechas((int) ($_POST['anio'] ?? 0), $usuarioId);
            ponerMensaje('ok', 'Cosechas del ejercicio borradas.');
            redirigir(url('cosechas'));
        }

        $anio = (int) ($_POST['anio'] ?? 0);
        $anioAnterior = (int) ($_POST['anio_anterior'] ?? 0);
        $fechaRegistro = (string) ($_POST['fechaRegistro'] ?? '');
        $notas = trim((string) ($_POST['notas'] ?? ''));
        $marcados = $_POST['olivares'] ?? [];
        if (!is_array($marcados)) {
            $marcados = [];
        }
        $kilosPost = $_POST['kilos_olivar'] ?? [];
        $litrosPost = $_POST['litros_olivar'] ?? [];
        if (!is_array($kilosPost)) {
            $kilosPost = [];
        }
        if (!is_array($litrosPost)) {
            $litrosPost = [];
        }
        $rendimientoPost = $_POST['rendimiento_olivar'] ?? [];
        if (!is_array($rendimientoPost)) {
            $rendimientoPost = [];
        }

        $porOlivar = [];
        foreach (array_unique(array_map('strval', $marcados)) as $olivarId) {
            $porOlivar[$olivarId] = [
                'kilos' => parseKilosCosecha((string) ($kilosPost[$olivarId] ?? '')),
                'litrosAceite' => parseLitrosAceite((string) ($litrosPost[$olivarId] ?? '')),
                'rendimiento' => parseRendimientoGraso((string) ($rendimientoPost[$olivarId] ?? '')),
            ];
        }

        guardarEjercicioCosechas(
            $anio,
            $fechaRegistro,
            $notas !== '' ? $notas : null,
            $porOlivar,
            $usuarioId,
            $anioAnterior >= 2000 ? $anioAnterior : null,
        );
        $cuantas = count($porOlivar);
        ponerMensaje(
            'ok',
            $cuantas === 1
                ? 'Ejercicio guardado con 1 cosecha.'
                : 'Ejercicio guardado con ' . $cuantas . ' cosechas.',
        );
        redirigir(url('cosechas'));
    } catch (Throwable $e) {
        ponerMensaje('error', $e->getMessage());
        $volver = (int) ($_POST['anio_anterior'] ?? 0);
        if ($volver < 2000) {
            $volver = (int) ($_POST['anio'] ?? 0);
        }
        redirigir($volver >= 2000 ? url('cosechas', ['editar' => (string) $volver]) : url('cosechas'));
    }
}

$ejercicios = ejerciciosCosechaDelUsuario($usuarioId);
$porAnio = [];
foreach ($ejercicios as $ejercicio) {
    $porAnio[(int) $ejercicio['anio']] = $ejercicio;
}

$editando = null;
if (!empty($_GET['editar'])) {
    $anioEditar = anioCosechaVisible((string) $_GET['editar'], $usuarioId);
    if ($anioEditar !== null && isset($porAnio[$anioEditar])) {
        $editando = $porAnio[$anioEditar];
    }
}

$hoy = date('Y-m-d');
$partesPorOlivar = [];
if ($editando !== null) {
    foreach ($editando['partes'] as $parte) {
        $partesPorOlivar[$parte['explotacionId']] = $parte;
    }
}

$formulario = [
    'anio' => $editando !== null ? (string) $editando['anio'] : (string) (int) date('Y'),
    'fechaRegistro' => $editando !== null ? substr((string) $editando['fechaRegistro'], 0, 10) : $hoy,
    'notas' => $editando !== null ? (string) ($editando['notas'] ?? '') : '',
];

$ejerciciosLista = $ejercicios;
$olivarVista = idOlivarEnVista();
if ($olivarVista !== null) {
    $ejerciciosLista = [];
    foreach ($ejercicios as $ejercicio) {
        $partes = array_values(array_filter(
            $ejercicio['partes'],
            static fn (array $parte): bool => (string) $parte['explotacionId'] === $olivarVista,
        ));
        if ($partes === []) {
            continue;
        }
        $ejercicio['partes'] = $partes;
        $ejerciciosLista[] = $ejercicio;
    }
}

iniciarPagina('Cosechas', 'cosechas');
cabeceraPagina(
    'Cosechas',
    'Un ejercicio, y dentro las cosechas que marques. Puede entrar un solo olivar o varios, cada uno con sus kilos y sus litros.',
);
?>

<div class="rejilla-dos-columnas">
    <section class="tarjeta">
        <h2 class="titulo-tarjeta"><?= $editando ? 'Ejercicio ' . (int) $editando['anio'] : 'Nuevo ejercicio' ?></h2>
        <form method="post" action="<?= esc(url('cosechas')) ?>" id="form-cosechas">
            <input type="hidden" name="accion" value="guardar">
            <?php if ($editando): ?>
                <input type="hidden" name="anio_anterior" value="<?= (int) $editando['anio'] ?>">
            <?php endif; ?>

            <div class="rejilla-campos">
                <label class="campo">
                    <span>Año del ejercicio</span>
                    <input type="number" name="anio" min="2000" max="2100" required
                        value="<?= esc($formulario['anio']) ?>">
                </label>
                <label class="campo" data-ayuda="<?= esc(urlAyuda('cosechas', 'cierre')) ?>">
                    <span>Fecha de cierre<?= enlaceAyuda('cierre', 'Último día de la campaña: al día siguiente, los gastos pasan al ejercicio siguiente.') ?></span>
                    <input type="date" name="fechaRegistro" required
                        value="<?= esc($formulario['fechaRegistro']) ?>">
                </label>
            </div>
            <small class="ayuda-estadistica" style="display:block;margin-bottom:1rem">
                La misma fecha vale para todas las cosechas marcadas. Al día siguiente, los gastos pasan al ejercicio siguiente.
            </small>

            <fieldset class="campo bloque-checkboxes">
                <legend class="bloque-checkboxes-titulo">Cosechas que entran</legend>
                <p class="bloque-checkboxes-ayuda">
                    Marca los olivares de esta campaña. Cada uno marcado es una cosecha del ejercicio.
                </p>
                <p class="cuenta-seleccion" id="cuenta-cosechas" aria-live="polite"></p>
                <div class="tabla-checkboxes tabla-checkboxes--cosecha">
                    <div class="tabla-checkboxes-cabecera" aria-hidden="true">
                        <span>Entra</span>
                        <span>Olivar</span>
                        <span>Kilos</span>
                        <span>Litros</span>
                        <span title="Rendimiento graso: kg de aceite por cada 100 kg de aceituna. Opcional.">Rend. %</span><?= enlaceAyuda('rendimiento', 'Rendimiento graso: kg de aceite por cada 100 kg de aceituna (lo normal, 15-25 %). Opcional.') ?>
                    </div>
                    <?php foreach ($misOlivares as $olivar):
                        $oid = (string) $olivar['id'];
                        $parte = $partesPorOlivar[$oid] ?? null;
                        $marcado = $editando === null || $parte !== null;
                        $kilos = $parte !== null && $parte['kilos'] !== null ? (string) $parte['kilos'] : '';
                        $litros = $parte !== null ? formatearLitrosCampo($parte['litrosAceite'] ?? null) : '';
                        $rendimiento = $parte !== null && ($parte['rendimiento'] ?? null) !== null
                            ? str_replace('.', ',', (string) $parte['rendimiento']) : '';
                        ?>
                        <div class="fila-checkbox fila-cosecha">
                            <span class="col-check">
                                <input type="checkbox" name="olivares[]" value="<?= esc($oid) ?>" id="entra-<?= esc($oid) ?>"
                                    <?= $marcado ? 'checked' : '' ?>>
                            </span>
                            <label class="col-etiqueta" for="entra-<?= esc($oid) ?>"><?= esc(etiquetaOlivarLista((string) $olivar['nombre'], $olivar['mote'] ?? null)) ?></label>
                            <span class="col-kilos">
                                <input type="text" name="kilos_olivar[<?= esc($oid) ?>]" inputmode="decimal"
                                    placeholder="Kg" value="<?= esc($kilos) ?>" aria-label="Kilos">
                            </span>
                            <span class="col-litros">
                                <input type="text" name="litros_olivar[<?= esc($oid) ?>]" inputmode="decimal"
                                    placeholder="Litros" value="<?= esc($litros) ?>" aria-label="Litros de aceite">
                            </span>
                            <span class="col-rendimiento">
                                <input type="text" name="rendimiento_olivar[<?= esc($oid) ?>]" inputmode="decimal"
                                    placeholder="Opcional" value="<?= esc($rendimiento) ?>" aria-label="Rendimiento graso en porcentaje (opcional)">
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </fieldset>

            <label class="campo">
                <span>Notas (opcional)</span>
                <textarea name="notas" rows="2" placeholder="Ej. Cosecha buena, algo de pérdida por helada…"><?= esc($formulario['notas']) ?></textarea>
            </label>

            <div class="fila-botones">
                <button type="submit" class="boton boton-primario">
                    <?= $editando ? 'Guardar ejercicio' : 'Registrar ejercicio' ?>
                </button>
                <?php if ($editando): ?>
                    <a href="<?= esc(url('cosechas')) ?>" class="boton boton-secundario">Cancelar</a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <section class="tarjeta">
        <h2 class="titulo-tarjeta">Por ejercicio</h2>
        <?php if (count($ejerciciosLista) === 0): ?>
            <p class="ayuda-estadistica">Aún no hay cosechas. Elige el año y marca qué olivares entran.</p>
        <?php else: ?>
            <ul class="lista-registros">
                <?php foreach ($ejerciciosLista as $ejercicio):
                    $n = count($ejercicio['partes']);
                    ?>
                    <li>
                        <div>
                            <strong style="font-size:var(--texto-lg)"><?= (int) $ejercicio['anio'] ?></strong>
                            <p class="ayuda-estadistica">
                                <?= $n === 1 ? '1 cosecha' : (int) $n . ' cosechas' ?>
                                · cierre <?= esc(formatearFecha($ejercicio['fechaRegistro'])) ?>
                            </p>
                            <p class="ayuda-estadistica">
                                <?php
                                $detalle = [];
                                foreach ($ejercicio['partes'] as $parte) {
                                    $texto = etiquetaOlivarLista($parte['nombreOlivar'], $parte['moteOlivar']);
                                    $trozos = [];
                                    if ($parte['kilos'] !== null) {
                                        $trozos[] = formatearKg((float) $parte['kilos']);
                                    }
                                    if ($parte['litrosAceite'] !== null) {
                                        $trozos[] = formatearLitros((float) $parte['litrosAceite']);
                                    }
                                    if (($parte['rendimiento'] ?? null) !== null) {
                                        $trozos[] = 'rend. ' . formatearRendimientoGraso((float) $parte['rendimiento']);
                                    }
                                    if ($trozos !== []) {
                                        $texto .= ' (' . implode(', ', $trozos) . ')';
                                    }
                                    $detalle[] = $texto;
                                }
                                echo esc(implode(' · ', $detalle));
                                ?>
                            </p>
                            <?php if (!empty($ejercicio['notas'])): ?>
                                <p class="ayuda-estadistica"><?= esc($ejercicio['notas']) ?></p>
                            <?php endif; ?>
                        </div>
                        <div>
                            <a href="<?= esc(url('cosechas', ['editar' => (string) $ejercicio['anio']])) ?>" class="enlace-accion">Editar</a>
                            <form method="post" action="<?= esc(url('cosechas')) ?>" style="display:inline" onsubmit="return confirm('¿Borrar todas las cosechas de este ejercicio?')">
                                <input type="hidden" name="accion" value="borrar">
                                <input type="hidden" name="anio" value="<?= (int) $ejercicio['anio'] ?>">
                                <button type="submit" class="enlace-accion enlace-borrar">Borrar</button>
                            </form>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>
<script>
(function () {
    var form = document.getElementById('form-cosechas');
    var cuenta = document.getElementById('cuenta-cosechas');
    if (!form || !cuenta) return;
    function refrescar() {
        var n = form.querySelectorAll('input[name="olivares[]"]:checked').length;
        cuenta.textContent = n === 1
            ? 'Entra 1 cosecha en este ejercicio.'
            : 'Entran ' + n + ' cosechas en este ejercicio.';
    }
    form.addEventListener('change', refrescar);
    refrescar();
})();
</script>
<?php cerrarPagina(); ?>

<?php

$usuarioId = (string) $_SESSION['usuario_id'];
$misOlivares = explotacionesDelUsuario($usuarioId);
$planBasico = esPlanBasico();
$minOlivares = minimoOlivaresConjunto();

if (count($misOlivares) < $minOlivares) {
    iniciarPagina($planBasico ? 'Cosechas' : 'Cosechas conjuntas', 'cosechas_comunes');
    cabeceraPagina(
        $planBasico ? 'Cosechas' : 'Cosechas conjuntas',
        $planBasico
            ? 'Registra la cosecha del conjunto de olivares.'
            : 'Cuando varios olivares comparten la misma campaña y la misma fecha de cierre.',
    );
    ?>
    <section class="tarjeta vacio">
        <p><strong><?= $planBasico ? 'Aún no tienes olivares asignados' : 'Necesitas al menos dos olivares' ?></strong></p>
        <p><?= $planBasico
            ? 'Pide al administrador que te asigne acceso a tus olivares.'
            : 'Las cosechas conjuntas registran el mismo ejercicio y fecha de cierre en varios olivares a la vez. Con un solo olivar, usa <a href="' . esc(url('cosechas')) . '">Cosechas</a> dentro de ese olivar.' ?></p>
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
            if (!borrarCosechaComun((string) ($_POST['id'] ?? ''), $usuarioId)) {
                throw new RuntimeException('No se pudo borrar.');
            }
            ponerMensaje('ok', 'Cosecha conjunta borrada.');
            redirigir(url('cosechas_comunes'));
        }

        $anio = (int) ($_POST['anio'] ?? 0);
        $kilos = parseKilosCosecha((string) ($_POST['kilos'] ?? ''));
        $litrosAceite = parseLitrosAceite((string) ($_POST['litrosAceite'] ?? ''));
        $fechaRegistro = (string) ($_POST['fechaRegistro'] ?? '');
        $notas = trim((string) ($_POST['notas'] ?? ''));
        $reparto = (string) ($_POST['reparto'] ?? 'olivas');
        $marcados = $_POST['olivares'] ?? [];
        if (!is_array($marcados)) {
            $marcados = [];
        }
        $olivarIds = array_values(array_unique(array_map('strval', $marcados)));

        if ($anio < 2000 || $fechaRegistro === '') {
            throw new RuntimeException('Año y fecha de cierre son obligatorios.');
        }

        $registro = [
            'anio' => $anio,
            'kilos' => $kilos,
            'litrosAceite' => $litrosAceite,
            'fechaRegistro' => $fechaRegistro,
            'notas' => $notas !== '' ? $notas : null,
            'reparto' => $reparto,
            'olivarIds' => $olivarIds,
        ];

        if ($accion === 'guardar' && !empty($_POST['id'])) {
            $registro['id'] = (string) $_POST['id'];
        }

        guardarCosechaComun($registro, $usuarioId);
        ponerMensaje('ok', !empty($_POST['id']) ? 'Cosecha conjunta actualizada.' : 'Cosecha conjunta registrada.');
        redirigir(url('cosechas_comunes'));
    } catch (Throwable $e) {
        ponerMensaje('error', $e->getMessage());
        redirigir(!empty($_POST['id']) ? url('cosechas_comunes', ['editar' => (string) $_POST['id']]) : url('cosechas_comunes'));
    }
}

$cosechasComunes = cosechasComunesVisiblesParaUsuario($usuarioId);
$editando = null;
if (!empty($_GET['editar'])) {
    $editando = buscarCosechaComun((string) $_GET['editar'], $usuarioId);
}

$hoy = date('Y-m-d');
$olivaresMarcados = $editando !== null ? $editando['olivarIds'] : array_column($misOlivares, 'id');
$formulario = [
    'anio' => $editando !== null ? (string) $editando['anio'] : (string) (int) date('Y'),
    'kilos' => $editando !== null && ($editando['kilosTotal'] ?? null) !== null
        ? (string) $editando['kilosTotal']
        : '',
    'litrosAceite' => $editando !== null
        ? formatearLitrosCampo($editando['litrosAceiteTotal'] ?? null)
        : '',
    'fechaRegistro' => ($editando !== null ? substr($editando['fechaRegistro'], 0, 10) : null) ?? $hoy,
    'notas' => ($editando !== null ? ($editando['notas'] ?? '') : ''),
    'reparto' => $editando !== null ? ($editando['reparto'] ?? 'olivas') : 'olivas',
];

$nombresOlivar = [];
$olivasPorOlivar = [];
foreach ($misOlivares as $o) {
    $nombresOlivar[(string) $o['id']] = (string) $o['nombre'];
    $olivasPorOlivar[(string) $o['id']] = ($o['num_olivas'] ?? null) !== null && $o['num_olivas'] !== ''
        ? (int) $o['num_olivas'] : null;
}

iniciarPagina($planBasico ? 'Cosechas' : 'Cosechas conjuntas', 'cosechas_comunes');
cabeceraPagina(
    $planBasico ? 'Cosechas' : 'Cosechas conjuntas',
    $planBasico
        ? 'Registra el año de campaña del conjunto. Los importes se reparten siempre según el número de olivas de cada olivar.'
        : 'Misma campaña y misma fecha de cierre en varios olivares. Así gastos y subvenciones comunes caen en el mismo ejercicio en todos.',
);
?>

<div class="rejilla-dos-columnas">
    <section class="tarjeta">
        <h3 class="titulo-tarjeta"><?= $editando ? ($planBasico ? 'Editar cosecha' : 'Editar cosecha conjunta') : ($planBasico ? 'Nueva cosecha' : 'Nueva cosecha conjunta') ?></h3>
        <form method="post" action="<?= esc(url('cosechas_comunes')) ?>">
            <input type="hidden" name="accion" value="guardar">
            <?php if ($editando): ?>
                <input type="hidden" name="id" value="<?= esc($editando['id']) ?>">
            <?php endif; ?>

            <div class="rejilla-campos">
                <label class="campo">
                    <span><?= $planBasico ? 'Año' : 'Año de campaña' ?></span>
                    <input type="number" name="anio" min="2000" max="2100" required
                        value="<?= esc($formulario['anio']) ?>">
                </label>
                <label class="campo">
                    <span><?= $planBasico ? 'Fecha (referencia)' : 'Fecha de cierre' ?></span>
                    <input type="date" name="fechaRegistro" required
                        value="<?= esc($formulario['fechaRegistro']) ?>">
                </label>
            </div>
            <?php if (!$planBasico): ?>
            <small class="ayuda-estadistica" style="display:block;margin-bottom:1rem">
                Obligatoria en todos los olivares marcados. A partir del día siguiente, los gastos cuentan en el ejercicio siguiente.
            </small>
            <?php endif; ?>

            <?php if (!$planBasico): ?>
            <fieldset class="campo bloque-checkboxes">
                <legend class="bloque-checkboxes-titulo">Olivares incluidos</legend>
                <p class="bloque-checkboxes-ayuda">
                    Marca los olivares que comparten esta campaña. Se creará una cosecha en cada uno con la misma fecha de cierre.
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

            <?php if (!$planBasico): ?>
            <div class="rejilla-campos">
                <label class="campo">
                    <span>Kilos totales (opcional)</span>
                    <input type="text" name="kilos" inputmode="decimal"
                        placeholder="Ej. 1200"
                        value="<?= esc($formulario['kilos']) ?>">
                </label>
                <label class="campo">
                    <span>Litros de aceite totales (opcional)</span>
                    <input type="text" name="litrosAceite" inputmode="decimal"
                        placeholder="Ej. 850"
                        value="<?= esc($formulario['litrosAceite']) ?>">
                </label>
            </div>

            <label class="campo">
                <span>Reparto de kg y litros entre olivares</span>
                <select name="reparto">
                    <option value="olivas" <?= $formulario['reparto'] === 'olivas' ? 'selected' : '' ?>>
                        Según número de olivas de cada olivar (recomendado)
                    </option>
                    <option value="igual" <?= $formulario['reparto'] === 'igual' ? 'selected' : '' ?>>
                        A partes iguales
                    </option>
                </select>
                <small class="ayuda-estadistica">
                    Si no indicas kg ni litros, solo se guarda la fecha de cierre en cada olivar.
                </small>
            </label>
            <?php endif; ?>

            <label class="campo">
                <span>Notas (opcional)</span>
                <textarea name="notas" rows="2"><?= esc($formulario['notas']) ?></textarea>
            </label>

            <div class="fila-botones">
                <button type="submit" class="boton boton-primario">
                    <?= $editando ? 'Guardar cambios' : ($planBasico ? 'Registrar cosecha' : 'Registrar cosecha conjunta') ?>
                </button>
                <?php if ($editando): ?>
                    <a href="<?= esc(url('cosechas_comunes')) ?>" class="boton boton-secundario">Cancelar</a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <section class="tarjeta">
        <h3 class="titulo-tarjeta"><?= $planBasico ? 'Cosechas registradas' : 'Cosechas conjuntas registradas' ?></h3>
        <?php if (count($cosechasComunes) === 0): ?>
            <p class="ayuda-estadistica"><?= $planBasico ? 'Aún no hay cosechas.' : 'Aún no hay cosechas conjuntas.' ?></p>
        <?php else: ?>
            <ul class="lista-registros">
                <?php foreach ($cosechasComunes as $grupo): ?>
                    <li>
                        <div>
                            <strong style="font-size:1.25rem"><?= (int) $grupo['anio'] ?></strong>
                            <p class="ayuda-estadistica">
                                <?php if ($planBasico): ?>
                                    <?= esc(formatearFecha($grupo['fechaRegistro'])) ?>
                                <?php else: ?>
                                    cierre <?= esc(formatearFecha($grupo['fechaRegistro'])) ?>
                                    · reparto <?= esc(etiquetaRepartoCosechaComun($grupo['reparto'])) ?>
                                <?php endif; ?>
                            </p>
                            <?php if (!$planBasico && ($grupo['kilosTotal'] ?? null) !== null): ?>
                                <p class="ayuda-estadistica"><?= esc(formatearKg((float) $grupo['kilosTotal'])) ?> en total</p>
                            <?php endif; ?>
                            <?php if (!$planBasico && ($grupo['litrosAceiteTotal'] ?? null) !== null): ?>
                                <p class="ayuda-estadistica"><?= esc(formatearLitros((float) $grupo['litrosAceiteTotal'])) ?> de aceite en total</p>
                            <?php endif; ?>
                            <?php if (!$planBasico): ?>
                            <p class="ayuda-estadistica">
                                <?php
                                $detalle = [];
                                foreach ($grupo['olivarIds'] as $oid) {
                                    $nombre = $nombresOlivar[$oid] ?? $oid;
                                    $parte = $grupo['partes'][$oid] ?? null;
                                    $texto = $nombre;
                                    if ($parte !== null && $parte['kilos'] !== null) {
                                        $texto .= ' (' . formatearKg($parte['kilos']) . ')';
                                    }
                                    $detalle[] = $texto;
                                }
                                echo esc(implode(' · ', $detalle));
                                ?>
                            </p>
                            <?php endif; ?>
                        </div>
                        <div>
                            <a href="<?= esc(url('cosechas_comunes', ['editar' => $grupo['id']])) ?>" class="enlace-accion">Editar</a>
                            <form method="post" action="<?= esc(url('cosechas_comunes')) ?>" style="display:inline" onsubmit="return confirm('¿Borrar esta cosecha conjunta en todos los olivares?')">
                                <input type="hidden" name="accion" value="borrar">
                                <input type="hidden" name="id" value="<?= esc($grupo['id']) ?>">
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

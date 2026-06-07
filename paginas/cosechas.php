<?php

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    try {
        if ($accion === 'borrar') {
            borrarCosecha((string) ($_POST['id'] ?? ''));
            ponerMensaje('ok', 'Cosecha borrada.');
            redirigir(url('cosechas'));
        }

        $anio = (int) ($_POST['anio'] ?? 0);
        $kilos = parseKilosCosecha((string) ($_POST['kilos'] ?? ''));
        $litrosAceite = parseLitrosAceite((string) ($_POST['litrosAceite'] ?? ''));
        $fechaRegistro = (string) ($_POST['fechaRegistro'] ?? '');
        $notas = trim((string) ($_POST['notas'] ?? ''));

        if ($anio < 2000 || $fechaRegistro === '') {
            throw new RuntimeException('Año y fecha de cierre son obligatorios.');
        }

        $registro = [
            'anio' => $anio,
            'kilos' => $kilos,
            'litrosAceite' => $litrosAceite,
            'fechaRegistro' => $fechaRegistro,
            'notas' => $notas !== '' ? $notas : null,
        ];

        if ($accion === 'guardar' && !empty($_POST['id'])) {
            $registro['id'] = (string) $_POST['id'];
            if (!actualizarCosecha($registro)) {
                throw new RuntimeException('Cosecha no encontrada.');
            }
            ponerMensaje('ok', 'Cosecha actualizada.');
        } else {
            $registro['id'] = generarId();
            añadirCosecha($registro);
            ponerMensaje('ok', 'Cosecha añadida.');
        }

        redirigir(url('cosechas'));
    } catch (Throwable $e) {
        ponerMensaje('error', $e->getMessage());
        redirigir(!empty($_POST['id']) ? url('cosechas', ['editar' => (string) $_POST['id']]) : url('cosechas'));
    }
}

$almacen = leerAlmacen();
$cosechas = $almacen['cosechas'];
$liquidaciones = $almacen['liquidaciones'];
$editando = null;

if (!empty($_GET['editar'])) {
    $editando = buscarCosecha((string) $_GET['editar'], $almacen);
    if ($editando !== null && !empty($editando['grupoComunId'])) {
        redirigir(url('cosechas_comunes', ['editar' => $editando['grupoComunId']]));
    }
}

$hoy = date('Y-m-d');
$formulario = [
    'anio' => $editando !== null ? (string) $editando['anio'] : (string) (int) date('Y'),
    'kilos' => $editando !== null && ($editando['kilos'] ?? null) !== null
        ? (string) $editando['kilos']
        : '',
    'litrosAceite' => $editando !== null
        ? formatearLitrosCampo($editando['litrosAceite'] ?? null)
        : '',
    'fechaRegistro' => ($editando !== null ? substr($editando['fechaRegistro'], 0, 10) : null) ?? $hoy,
    'notas' => ($editando !== null ? ($editando['notas'] ?? '') : ''),
];

iniciarPagina('Cosechas', 'cosechas');
cabeceraPagina(
    'Cosechas',
    'Registra kg, litros de aceite y fecha de cierre por olivar. Para la misma campaña en varios olivares, usa Cosechas conjuntas.',
);
selectorVistaBalance('cosechas');
?>
<p class="ayuda-estadistica" style="margin-top:-1rem;margin-bottom:1rem">
    <a href="<?= esc(url('cosechas_comunes')) ?>">Cosechas conjuntas</a> — misma fecha de cierre en varios olivares a la vez (recomendado si compartís liquidaciones y gastos comunes).
</p>

<div class="rejilla-dos-columnas">
    <section class="tarjeta">
        <h3 class="titulo-tarjeta"><?= $editando ? 'Editar cosecha' : 'Nueva cosecha' ?></h3>
        <form method="post" action="<?= esc(url('cosechas')) ?>">
            <input type="hidden" name="accion" value="guardar">
            <?php if ($editando): ?>
                <input type="hidden" name="id" value="<?= esc($editando['id']) ?>">
            <?php endif; ?>

            <div class="rejilla-campos">
                <label class="campo">
                    <span>Año de campaña</span>
                    <input type="number" name="anio" min="2000" max="2100" required
                        value="<?= esc($formulario['anio']) ?>">
                </label>
                <label class="campo">
                    <span>Kilos (opcional)</span>
                    <input type="text" name="kilos" inputmode="decimal"
                        placeholder="Ej. 1200"
                        value="<?= esc($formulario['kilos']) ?>">
                </label>
                <label class="campo">
                    <span>Litros de aceite (opcional)</span>
                    <input type="text" name="litrosAceite" inputmode="decimal"
                        placeholder="Ej. 850 o 850,5"
                        value="<?= esc($formulario['litrosAceite']) ?>">
                </label>
            </div>

            <label class="campo">
                <span>Fecha de cierre</span>
                <input type="date" name="fechaRegistro" required
                    value="<?= esc($formulario['fechaRegistro']) ?>">
                <small class="ayuda-estadistica">Obligatoria. A partir del día siguiente, los gastos cuentan en el ejercicio siguiente</small>
            </label>

            <label class="campo">
                <span>Notas (opcional)</span>
                <textarea name="notas" rows="3" placeholder="Ej. Cosecha buena, algo de pérdida por helada…"><?= esc($formulario['notas']) ?></textarea>
            </label>

            <div class="fila-botones">
                <button type="submit" class="boton boton-primario">
                    <?= $editando ? 'Guardar cambios' : 'Añadir cosecha' ?>
                </button>
                <?php if ($editando): ?>
                    <a href="<?= esc(url('cosechas')) ?>" class="boton boton-secundario">Cancelar</a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <section class="tarjeta">
        <h3 class="titulo-tarjeta">Por año</h3>

        <?php if (count($cosechas) === 0): ?>
            <p class="ayuda-estadistica">Aún no hay cosechas. Añade la del año en curso o años anteriores.</p>
        <?php else: ?>
            <ul class="lista-registros">
                <?php foreach ($cosechas as $cosecha):
                    $kilosCosecha = $cosecha['kilos'] ?? null;
                    $pendientes = kilosPendientesCosecha($cosecha, $liquidaciones);
                    $liquidados = kilosLiquidadosCosecha($cosecha, $liquidaciones);
                ?>
                    <li>
                        <div>
                            <strong style="font-size:1.25rem"><?= (int) $cosecha['anio'] ?></strong>
                            <p class="ayuda-estadistica">
                                <?php if ($kilosCosecha !== null): ?>
                                    <?= esc(formatearKg((float) $kilosCosecha)) ?> en cosecha
                                <?php endif; ?>
                                <?php if (($cosecha['litrosAceite'] ?? null) !== null): ?>
                                    <?= $kilosCosecha !== null ? '·' : '' ?>
                                    <?= esc(formatearLitros((float) $cosecha['litrosAceite'])) ?> de aceite
                                    <?php if ($kilosCosecha !== null && (float) $kilosCosecha > 0): ?>
                                        · <?= esc(number_format((float) $cosecha['litrosAceite'] / (float) $kilosCosecha, 2, ',', '.')) ?> L/kg
                                    <?php endif; ?>
                                <?php endif; ?>
                                <?php if ($kilosCosecha === null && ($cosecha['litrosAceite'] ?? null) === null): ?>
                                    Sin kg ni litros registrados
                                <?php endif; ?>
                                · cierre <?= esc(formatearFecha($cosecha['fechaRegistro'])) ?>
                            </p>
                            <?php if ($liquidados > 0 || ($kilosCosecha !== null && $pendientes > 0)): ?>
                                <p>
                                    <?php if ($liquidados > 0): ?>
                                        <span class="importe-positivo"><?= esc(formatearKg($liquidados)) ?> liquidados</span>
                                    <?php endif; ?>
                                    <?php if ($kilosCosecha !== null && $pendientes > 0): ?>
                                        · <span class="texto-tierra"><?= esc(formatearKg($pendientes)) ?> pendientes</span>
                                    <?php endif; ?>
                                </p>
                            <?php endif; ?>
                            <?php if (!empty($cosecha['notas'])): ?>
                                <p class="ayuda-estadistica"><?= esc($cosecha['notas']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($cosecha['grupoComunId'])): ?>
                                <p class="ayuda-estadistica">
                                    <a href="<?= esc(url('cosechas_comunes', ['editar' => $cosecha['grupoComunId']])) ?>">Cosecha conjunta</a>
                                </p>
                            <?php endif; ?>
                        </div>
                        <div>
                            <?php if (!empty($cosecha['grupoComunId'])): ?>
                                <a href="<?= esc(url('cosechas_comunes', ['editar' => $cosecha['grupoComunId']])) ?>" class="enlace-accion">Editar conjunta</a>
                            <?php else: ?>
                                <a href="<?= esc(url('cosechas', ['editar' => $cosecha['id']])) ?>" class="enlace-accion">Editar</a>
                                <form method="post" action="<?= esc(url('cosechas')) ?>" style="display:inline" onsubmit="return confirm('¿Borrar esta cosecha?')">
                                    <input type="hidden" name="accion" value="borrar">
                                    <input type="hidden" name="id" value="<?= esc($cosecha['id']) ?>">
                                    <button type="submit" class="enlace-accion enlace-borrar">Borrar</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<?php cerrarPagina(); ?>

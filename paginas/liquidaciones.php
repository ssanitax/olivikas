<?php

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    try {
        if ($accion === 'borrar') {
            borrarLiquidacion((string) ($_POST['id'] ?? ''));
            ponerMensaje('ok', 'Liquidación borrada.');
            redirigir(url('liquidaciones'));
        }

        $cosechaId = (string) ($_POST['cosechaId'] ?? '');
        $kilos = (float) ($_POST['kilos'] ?? 0);
        $precioPorKilo = (float) ($_POST['precioPorKilo'] ?? 0);
        $fecha = (string) ($_POST['fecha'] ?? '');
        $notas = trim((string) ($_POST['notas'] ?? ''));

        if ($cosechaId === '' || $kilos <= 0 || $precioPorKilo <= 0 || $fecha === '') {
            throw new RuntimeException('Cosecha, kilos, precio y fecha son obligatorios.');
        }

        $registro = [
            'cosechaId' => $cosechaId,
            'kilos' => $kilos,
            'precioPorKilo' => $precioPorKilo,
            'fecha' => $fecha,
            'notas' => $notas !== '' ? $notas : null,
        ];

        if ($accion === 'guardar' && !empty($_POST['id'])) {
            $registro['id'] = (string) $_POST['id'];
            if (!actualizarLiquidacion($registro)) {
                throw new RuntimeException('Liquidación no encontrada.');
            }
            ponerMensaje('ok', 'Liquidación actualizada.');
        } else {
            $registro['id'] = generarId();
            añadirLiquidacion($registro);
            ponerMensaje('ok', 'Venta registrada.');
        }

        redirigir(url('liquidaciones'));
    } catch (Throwable $e) {
        ponerMensaje('error', $e->getMessage());
        redirigir(!empty($_POST['id']) ? url('liquidaciones', ['editar' => (string) $_POST['id']]) : url('liquidaciones'));
    }
}

$almacen = leerAlmacen();
$cosechas = $almacen['cosechas'];
$liquidaciones = $almacen['liquidaciones'];
$editando = null;

if (!empty($_GET['editar'])) {
    $editando = buscarLiquidacion((string) $_GET['editar'], $almacen);
}

$hoy = date('Y-m-d');
$cosechaPorDefecto = $cosechas[0]['id'] ?? '';

$formulario = [
    'cosechaId' => ($editando !== null ? $editando['cosechaId'] : null) ?? $cosechaPorDefecto,
    'kilos' => $editando !== null ? (string) $editando['kilos'] : '',
    'precioPorKilo' => $editando !== null ? (string) $editando['precioPorKilo'] : '',
    'fecha' => ($editando !== null ? substr($editando['fecha'], 0, 10) : null) ?? $hoy,
    'notas' => ($editando !== null ? ($editando['notas'] ?? '') : ''),
];

$cosechaSeleccionada = buscarCosecha($formulario['cosechaId'], $almacen);
$excluirId = $editando['id'] ?? null;
$kilosDisponibles = $cosechaSeleccionada !== null
    ? kilosPendientesCosecha($cosechaSeleccionada, $liquidaciones, $excluirId)
    : 0;

$kilosForm = (float) ($formulario['kilos'] ?: 0);
$precioForm = (float) ($formulario['precioPorKilo'] ?: 0);
$importePreview = ($kilosForm > 0 && $precioForm > 0) ? $kilosForm * $precioForm : null;

$totalIngresos = 0.0;
foreach ($liquidaciones as $l) {
    $totalIngresos += ingresoDeLiquidacion($l);
}

iniciarPagina('Liquidaciones', 'liquidaciones');
cabeceraPagina(
    'Liquidaciones',
    'La venta es opcional y por fecha. Puedes liquidar poco a poco la cosecha de un ejercicio ya cerrado.',
);
selectorVistaBalance('liquidaciones');
?>

<?php if (count($cosechas) === 0): ?>
    <section class="tarjeta vacio">
        <p>Primero necesitas una <a href="<?= esc(url('cosechas')) ?>">cosecha</a> para poder liquidar.</p>
    </section>
<?php else: ?>

<div class="rejilla-dos-columnas">
    <section class="tarjeta">
        <h3 class="titulo-tarjeta"><?= $editando ? 'Editar liquidación' : 'Nueva liquidación' ?></h3>
        <form method="post" action="<?= esc(url('liquidaciones')) ?>">
            <input type="hidden" name="accion" value="guardar">
            <?php if ($editando): ?>
                <input type="hidden" name="id" value="<?= esc($editando['id']) ?>">
            <?php endif; ?>

            <label class="campo">
                <span>Cosecha (año)</span>
                <select name="cosechaId" required>
                    <?php foreach ($cosechas as $cosecha):
                        $pend = kilosPendientesCosecha(
                            $cosecha,
                            $liquidaciones,
                            $excluirId,
                        );
                    ?>
                        <option
                            value="<?= esc($cosecha['id']) ?>"
                            <?= $formulario['cosechaId'] === $cosecha['id'] ? 'selected' : '' ?>
                        >
                            <?= (int) $cosecha['anio'] ?> — <?= esc(formatearKg($pend)) ?> disponibles
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <?php if ($cosechaSeleccionada !== null): ?>
                <p class="texto-tierra" style="font-size:0.875rem;margin-top:-0.5rem">
                    Quedan <?= esc(formatearKg($kilosDisponibles)) ?> por liquidar de
                    <?= (int) $cosechaSeleccionada['anio'] ?>
                </p>
            <?php endif; ?>

            <div class="rejilla-campos">
                <label class="campo">
                    <span>Kilos vendidos</span>
                    <input type="number" name="kilos" min="1" step="1" required
                        <?= $kilosDisponibles > 0 ? 'max="' . (int) $kilosDisponibles . '"' : '' ?>
                        value="<?= esc($formulario['kilos']) ?>">
                </label>
                <label class="campo">
                    <span>Precio por kg (€)</span>
                    <input type="number" name="precioPorKilo" min="0.01" step="0.01" required
                        value="<?= esc($formulario['precioPorKilo']) ?>">
                </label>
            </div>

            <?php if ($importePreview !== null): ?>
                <p class="preview-ingreso">
                    Ingreso de esta venta: <strong><?= esc(formatearEuro($importePreview)) ?></strong>
                </p>
            <?php endif; ?>

            <label class="campo">
                <span>Fecha de venta</span>
                <input type="date" name="fecha" required value="<?= esc($formulario['fecha']) ?>">
            </label>

            <label class="campo">
                <span>Notas (opcional)</span>
                <textarea name="notas" rows="3"><?= esc($formulario['notas']) ?></textarea>
            </label>

            <div class="fila-botones">
                <button type="submit" class="boton boton-primario">
                    <?= $editando ? 'Guardar cambios' : 'Registrar venta' ?>
                </button>
                <?php if ($editando): ?>
                    <a href="<?= esc(url('liquidaciones')) ?>" class="boton boton-secundario">Cancelar</a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <section class="tarjeta">
        <div class="cabecera-tarjeta">
            <h3 class="titulo-tarjeta">Historial</h3>
            <span class="importe-positivo">Total: <?= esc(formatearEuro($totalIngresos)) ?></span>
        </div>

        <?php if (count($liquidaciones) === 0): ?>
            <p class="ayuda-estadistica">Aún no has liquidado nada.</p>
        <?php else: ?>
            <ul class="lista-registros">
                <?php foreach ($liquidaciones as $liquidacion):
                    $cosecha = buscarCosecha($liquidacion['cosechaId'], $almacen);
                    $importe = ingresoDeLiquidacion($liquidacion);
                ?>
                    <li>
                        <div>
                            <strong>
                                <?= esc((string) ($cosecha !== null ? $cosecha['anio'] : '?')) ?> ·
                                <?= esc(formatearKg((float) $liquidacion['kilos'])) ?> a
                                <?= esc(formatearEuro((float) $liquidacion['precioPorKilo'])) ?>/kg
                            </strong>
                            <p class="ayuda-estadistica"><?= esc(formatearFecha($liquidacion['fecha'])) ?></p>
                            <?php if (!empty($liquidacion['notas'])): ?>
                                <p class="ayuda-estadistica"><?= esc($liquidacion['notas']) ?></p>
                            <?php endif; ?>
                        </div>
                        <div>
                            <span class="importe-positivo"><?= esc(formatearEuro($importe)) ?></span>
                            <div>
                                <a href="<?= esc(url('liquidaciones', ['editar' => $liquidacion['id']])) ?>" class="enlace-accion">Editar</a>
                                <form method="post" action="<?= esc(url('liquidaciones')) ?>" style="display:inline" onsubmit="return confirm('¿Borrar esta liquidación?')">
                                    <input type="hidden" name="accion" value="borrar">
                                    <input type="hidden" name="id" value="<?= esc($liquidacion['id']) ?>">
                                    <button type="submit" class="enlace-accion enlace-borrar">Borrar</button>
                                </form>
                            </div>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<?php endif; ?>

<?php cerrarPagina(); ?>

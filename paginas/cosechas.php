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
        $kilos = (float) ($_POST['kilos'] ?? 0);
        $litrosAceite = parseLitrosAceite((string) ($_POST['litrosAceite'] ?? ''));
        $fechaRegistro = (string) ($_POST['fechaRegistro'] ?? '');
        $notas = trim((string) ($_POST['notas'] ?? ''));

        if ($anio < 2000 || $kilos <= 0 || $fechaRegistro === '') {
            throw new RuntimeException('Año, kilos y fecha son obligatorios.');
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
}

$hoy = date('Y-m-d');
$formulario = [
    'anio' => $editando !== null ? (string) $editando['anio'] : (string) (int) date('Y'),
    'kilos' => $editando !== null ? (string) $editando['kilos'] : '',
    'litrosAceite' => $editando !== null
        ? formatearLitrosCampo($editando['litrosAceite'] ?? null)
        : '',
    'fechaRegistro' => ($editando !== null ? substr($editando['fechaRegistro'], 0, 10) : null) ?? $hoy,
    'notas' => ($editando !== null ? ($editando['notas'] ?? '') : ''),
];

iniciarPagina('Cosechas', 'cosechas');
cabeceraPagina(
    'Cosechas',
    'Los kg y litros de aceite os los dan por olivar: regístralos aquí. La venta es conjunta en Ventas (puedes liquidar 200 kg y el resto después).',
);
selectorVistaBalance('cosechas');
?>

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
                    <span>Kilos (aprox.)</span>
                    <input type="number" name="kilos" min="1" step="1" required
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
                <span>Fecha de cierre (kg recibidos)</span>
                <input type="date" name="fechaRegistro" required
                    value="<?= esc($formulario['fechaRegistro']) ?>">
                <small class="ayuda-estadistica">A partir del día siguiente, los gastos cuentan en el ejercicio siguiente</small>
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
                    $pendientes = kilosPendientesCosecha($cosecha, $liquidaciones);
                    $liquidados = (float) $cosecha['kilos'] - $pendientes;
                ?>
                    <li>
                        <div>
                            <strong style="font-size:1.25rem"><?= (int) $cosecha['anio'] ?></strong>
                            <p class="ayuda-estadistica">
                                <?= esc(formatearKg((float) $cosecha['kilos'])) ?> en cosecha
                                <?php if (($cosecha['litrosAceite'] ?? null) !== null): ?>
                                    · <?= esc(formatearLitros((float) $cosecha['litrosAceite'])) ?> de aceite
                                    · <?= esc(number_format((float) $cosecha['litrosAceite'] / (float) $cosecha['kilos'], 2, ',', '.')) ?> L/kg
                                <?php endif; ?>
                                · cierre <?= esc(formatearFecha($cosecha['fechaRegistro'])) ?>
                            </p>
                            <p>
                                <span class="importe-positivo"><?= esc(formatearKg($liquidados)) ?> liquidados</span>
                                <?php if ($pendientes > 0): ?>
                                    · <span class="texto-tierra"><?= esc(formatearKg($pendientes)) ?> pendientes</span>
                                <?php endif; ?>
                            </p>
                            <?php if (!empty($cosecha['notas'])): ?>
                                <p class="ayuda-estadistica"><?= esc($cosecha['notas']) ?></p>
                            <?php endif; ?>
                        </div>
                        <div>
                            <a href="<?= esc(url('cosechas', ['editar' => $cosecha['id']])) ?>" class="enlace-accion">Editar</a>
                            <form method="post" action="<?= esc(url('cosechas')) ?>" style="display:inline" onsubmit="return confirm('¿Borrar esta cosecha?')">
                                <input type="hidden" name="accion" value="borrar">
                                <input type="hidden" name="id" value="<?= esc($cosecha['id']) ?>">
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

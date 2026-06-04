<?php

$categorias = ['', 'Labores', 'Fertilizantes', 'Fitosanitarios', 'Maquinaria', 'Seguros', 'Cuotas', 'Otros'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    try {
        if ($accion === 'borrar') {
            borrarGasto((string) ($_POST['id'] ?? ''));
            ponerMensaje('ok', 'Gasto borrado.');
            redirigir(url('gastos'));
        }

        $descripcion = trim((string) ($_POST['descripcion'] ?? ''));
        $importe = (float) ($_POST['importe'] ?? 0);
        $fecha = (string) ($_POST['fecha'] ?? '');
        $categoria = trim((string) ($_POST['categoria'] ?? ''));
        $notas = trim((string) ($_POST['notas'] ?? ''));
        $pagadoPor = trim((string) ($_POST['pagado_por_usuario_id'] ?? ''));

        if ($descripcion === '' || $importe <= 0 || $fecha === '') {
            throw new RuntimeException('Descripción, importe y fecha son obligatorios.');
        }

        $registro = [
            'descripcion' => $descripcion,
            'importe' => $importe,
            'fecha' => $fecha,
            'categoria' => $categoria !== '' ? $categoria : null,
            'notas' => $notas !== '' ? $notas : null,
            'pagadoPorUsuarioId' => $pagadoPor !== '' ? $pagadoPor : null,
        ];

        if ($accion === 'guardar' && !empty($_POST['id'])) {
            $registro['id'] = (string) $_POST['id'];
            if (!actualizarGasto($registro)) {
                throw new RuntimeException('Gasto no encontrado.');
            }
            ponerMensaje('ok', 'Gasto actualizado.');
        } else {
            $registro['id'] = generarId();
            añadirGasto($registro);
            ponerMensaje('ok', 'Gasto añadido.');
        }

        redirigir(url('gastos'));
    } catch (Throwable $e) {
        ponerMensaje('error', $e->getMessage());
        redirigir(!empty($_POST['id']) ? url('gastos', ['editar' => (string) $_POST['id']]) : url('gastos'));
    }
}

$almacen = leerAlmacen();
$gastos = $almacen['gastos'];
$editando = null;

if (!empty($_GET['editar'])) {
    $editando = buscarGasto((string) $_GET['editar'], $almacen);
}

$participacionOlivar = participacionActiva();
$totalGastosBruto = array_sum(array_map(fn ($g) => (float) $g['importe'], $gastos));
$totalGastos = importeSegunVista($totalGastosBruto, $participacionOlivar);
$usuarioId = (string) $_SESSION['usuario_id'];
$quienPuedePagar = [];
foreach (miembrosDeExplotacion(idExplotacionActiva()) as $m) {
    $quienPuedePagar[] = ['id' => $m['id'], 'nombre' => $m['nombre']];
}

$hoy = date('Y-m-d');
$pagadoPorDefecto = $editando !== null
    ? (string) ($editando['pagadoPorUsuarioId'] ?? $usuarioId)
    : $usuarioId;
$formulario = [
    'descripcion' => ($editando !== null ? $editando['descripcion'] : ''),
    'importe' => $editando !== null ? (string) $editando['importe'] : '',
    'fecha' => ($editando !== null ? substr($editando['fecha'], 0, 10) : null) ?? $hoy,
    'categoria' => ($editando !== null ? ($editando['categoria'] ?? '') : ''),
    'notas' => ($editando !== null ? ($editando['notas'] ?? '') : ''),
    'pagado_por_usuario_id' => $pagadoPorDefecto,
];

iniciarPagina('Gastos', 'gastos');
cabeceraPagina(
    'Gastos',
    'Registra cada pago. Indica quién pagó si el olivar es compartido.',
);
selectorVistaBalance('gastos');
?>

<div class="rejilla-dos-columnas">
    <section class="tarjeta">
        <h3 class="titulo-tarjeta"><?= $editando ? 'Editar gasto' : 'Nuevo gasto' ?></h3>
        <form method="post" action="<?= esc(url('gastos')) ?>">
            <input type="hidden" name="accion" value="guardar">
            <?php if ($editando): ?>
                <input type="hidden" name="id" value="<?= esc($editando['id']) ?>">
            <?php endif; ?>

            <label class="campo">
                <span>Descripción</span>
                <input type="text" name="descripcion" required
                    placeholder="Ej. Cuota comunidad de regantes"
                    value="<?= esc($formulario['descripcion']) ?>">
            </label>

            <div class="rejilla-campos">
                <label class="campo">
                    <span>Importe (€)</span>
                    <input type="number" name="importe" min="0.01" step="0.01" required
                        value="<?= esc($formulario['importe']) ?>">
                </label>
                <label class="campo">
                    <span>Fecha de pago</span>
                    <input type="date" name="fecha" required value="<?= esc($formulario['fecha']) ?>">
                </label>
            </div>

            <label class="campo">
                <span>Categoría</span>
                <select name="categoria">
                    <?php foreach ($categorias as $cat): ?>
                        <option value="<?= esc($cat) ?>" <?= $formulario['categoria'] === $cat ? 'selected' : '' ?>>
                            <?= $cat !== '' ? esc($cat) : 'Sin categoría' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label class="campo">
                <span>Notas (opcional)</span>
                <textarea name="notas" rows="3"><?= esc($formulario['notas']) ?></textarea>
            </label>

            <?php if (count($quienPuedePagar) > 0): ?>
                <label class="campo">
                    <span>¿Quién pagó?</span>
                    <select name="pagado_por_usuario_id">
                        <option value="">— Sin indicar —</option>
                        <?php foreach ($quienPuedePagar as $persona): ?>
                            <option value="<?= esc($persona['id']) ?>"
                                <?= $formulario['pagado_por_usuario_id'] === $persona['id'] ? 'selected' : '' ?>>
                                <?= esc($persona['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
            <?php endif; ?>

            <div class="fila-botones">
                <button type="submit" class="boton boton-primario">
                    <?= $editando ? 'Guardar cambios' : 'Añadir gasto' ?>
                </button>
                <?php if ($editando): ?>
                    <a href="<?= esc(url('gastos')) ?>" class="boton boton-secundario">Cancelar</a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <section class="tarjeta">
        <div class="cabecera-tarjeta">
            <h3 class="titulo-tarjeta">Historial</h3>
            <span class="importe-negativo">Total: <?= esc(formatearEuro($totalGastos)) ?></span>
        </div>

        <?php if (count($gastos) === 0): ?>
            <p class="ayuda-estadistica">No hay gastos registrados.</p>
        <?php else: ?>
            <ul class="lista-registros">
                <?php foreach ($gastos as $gasto): ?>
                    <li>
                        <div>
                            <strong><?= esc($gasto['descripcion']) ?></strong>
                            <p class="ayuda-estadistica">
                                <?= esc(formatearFecha($gasto['fecha'])) ?>
                                <?php if (!empty($gasto['categoria'])): ?>
                                    · <?= esc($gasto['categoria']) ?>
                                <?php endif; ?>
                                <?php if (!empty($gasto['pagadoPorUsuarioId'])): ?>
                                    · Pagado por <?= esc(nombreUsuario((string) $gasto['pagadoPorUsuarioId']) ?? '?') ?>
                                <?php endif; ?>
                            </p>
                            <?php if (!empty($gasto['notas'])): ?>
                                <p class="ayuda-estadistica"><?= esc($gasto['notas']) ?></p>
                            <?php endif; ?>
                        </div>
                        <div>
                            <span class="importe-negativo">−<?= esc(formatearEuro(importeSegunVista((float) $gasto['importe'], $participacionOlivar))) ?></span>
                            <div>
                                <a href="<?= esc(url('gastos', ['editar' => $gasto['id']])) ?>" class="enlace-accion">Editar</a>
                                <form method="post" action="<?= esc(url('gastos')) ?>" style="display:inline" onsubmit="return confirm('¿Borrar este gasto?')">
                                    <input type="hidden" name="accion" value="borrar">
                                    <input type="hidden" name="id" value="<?= esc($gasto['id']) ?>">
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

<?php cerrarPagina(); ?>

<?php

$categorias = categoriasGasto();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!empty($_POST['olivar_id'])) {
        cambiarExplotacion((string) $_POST['olivar_id']);
    }
    $accion = $_POST['accion'] ?? '';

    try {
        exigirPuedeEditarOlivares((string) $_SESSION['usuario_id'], array_filter([(string) ($_SESSION['explotacion_id'] ?? '')]));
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
        $pago = pagoGastoDesdePost((string) ($_POST['modo_pago'] ?? ''));

        if ($descripcion === '' || $importe <= 0 || $fecha === '') {
            throw new RuntimeException('Descripción, importe y fecha son obligatorios.');
        }

        $registro = [
            'descripcion' => $descripcion,
            'importe' => $importe,
            'fecha' => $fecha,
            'categoria' => $categoria !== '' ? $categoria : null,
            'notas' => $notas !== '' ? $notas : null,
            'pagadoPorUsuarioId' => $pago['pagadoPorUsuarioId'],
            'pagoCadaUno' => $pago['pagoCadaUno'],
        ];

        if ($accion === 'guardar' && !empty($_POST['id'])) {
            $registro['id'] = (string) $_POST['id'];
            if (!actualizarGasto($registro)) {
                throw new RuntimeException('Gasto no encontrado.');
            }
            procesarPdfGastoDesdePost($registro['id']);
            ponerMensaje('ok', 'Gasto actualizado.');
        } else {
            $registro['id'] = generarId();
            añadirGasto($registro);
            procesarPdfGastoDesdePost($registro['id']);
            ponerMensaje('ok', 'Gasto añadido.');
        }

        redirigir(url('gastos'));
    } catch (Throwable $e) {
        ponerMensaje('error', $e->getMessage());
        redirigir(!empty($_POST['id']) ? url('gastos', ['editar' => (string) $_POST['id']]) : url('gastos'));
    }
}

$usuarioId = (string) $_SESSION['usuario_id'];
$verTodos = viendoTodosLosOlivares();
if ($verTodos) {
    $gastos = [];
    $cosechas = [];
    foreach (explotacionesDelUsuario($usuarioId) as $olivar) {
        $idOlivar = (string) $olivar['id'];
        $parte = leerAlmacenDe($idOlivar);
        foreach ($parte['cosechas'] as $cosecha) {
            $cosechas[] = $cosecha;
        }
        $nombreOlivar = etiquetaOlivarLista((string) $olivar['nombre'], $olivar['mote'] ?? null);
        foreach ($parte['gastos'] as $gasto) {
            if (!empty($gasto['esParteComun'])) {
                continue;
            }
            $gasto['olivarId'] = $idOlivar;
            $gasto['olivarNombre'] = $nombreOlivar;
            $gastos[] = $gasto;
        }
    }
    foreach (gastosComunesVisiblesParaUsuario($usuarioId) as $comun) {
        $comun['esParteComun'] = true;
        $comun['gastoComunId'] = $comun['id'];
        $comun['facturaCompleta'] = true;
        $comun['olivarNombre'] = 'Varios olivares';
        $gastos[] = $comun;
    }
    $almacen = ['gastos' => $gastos, 'cosechas' => $cosechas];
} else {
    $almacen = leerAlmacen();
    $gastos = $almacen['gastos'];
}
$editando = null;

if (!empty($_GET['editar'])) {
    $editando = buscarGasto((string) $_GET['editar'], $almacen);
}

$participacionOlivar = participacionActiva();
$totalGastosBruto = array_sum(array_map(fn ($g) => (float) $g['importe'], $gastos));
$totalGastos = importeSegunVista($totalGastosBruto, $participacionOlivar);
$usuarioId = (string) $_SESSION['usuario_id'];

$hoy = date('Y-m-d');
$formulario = [
    'descripcion' => ($editando !== null ? $editando['descripcion'] : ''),
    'importe' => $editando !== null ? (string) $editando['importe'] : '',
    'fecha' => ($editando !== null ? substr($editando['fecha'], 0, 10) : null) ?? $hoy,
    'categoria' => ($editando !== null ? ($editando['categoria'] ?? '') : ''),
    'notas' => ($editando !== null ? ($editando['notas'] ?? '') : ''),
];

$ejercicioGastoForm = ejercicioDeFechaGasto($formulario['fecha'], $almacen['cosechas']);
$misOlivares = explotacionesDelUsuario($usuarioId);
$tieneFacturasComunes = count($misOlivares) >= 2;

iniciarPagina('Gastos', 'gastos');
cabeceraPagina(
    $verTodos ? 'Gastos de todos los olivares' : 'Gastos de este olivar',
    $verTodos
        ? 'Cada gasto con su olivar. Las facturas que cubren varios salen una vez, con el importe entero.'
        : 'Gastos de este olivar. Una factura de una finca o de varias se registra en Facturas.',
);
selectorVistaBalance('gastos');
?>

<?php if ($tieneFacturasComunes): ?>
    <p class="aviso" style="margin-bottom:1rem">
        <a href="<?= esc(url('gastos_comunes')) ?>">Facturas</a> — un cargo de una finca o de las que tú elijas.
    </p>
<?php endif; ?>

<div class="rejilla-dos-columnas">
    <section class="tarjeta">
        <h2 class="titulo-tarjeta"><?= $editando ? 'Editar gasto' : 'Nuevo gasto' ?></h2>
        <form method="post" action="<?= esc(url('gastos')) ?>" enctype="multipart/form-data">
            <input type="hidden" name="accion" value="guardar">
            <?php if ($editando): ?>
                <input type="hidden" name="id" value="<?= esc($editando['id']) ?>">
            <?php endif; ?>
            <?php if ($verTodos): ?>
                <?php if ($editando && !empty($editando['olivarId'])): ?>
                    <input type="hidden" name="olivar_id" value="<?= esc((string) $editando['olivarId']) ?>">
                <?php else: ?>
                    <label class="campo">
                        <span>Olivar</span>
                        <select name="olivar_id" required>
                            <?php foreach ($misOlivares as $olivar): ?>
                                <option value="<?= esc((string) $olivar['id']) ?>" <?= ($olivar['id'] ?? '') === idExplotacionActiva() ? 'selected' : '' ?>>
                                    <?= esc(etiquetaOlivarLista((string) $olivar['nombre'], $olivar['mote'] ?? null)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                <?php endif; ?>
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
                <label class="campo" data-ayuda="<?= esc(urlAyuda('gastos', 'fecha')) ?>">
                    <span>Fecha de pago<?= enlaceAyuda('fecha', 'La fecha decide a qué ejercicio (campaña) va el gasto, según el cierre de cada cosecha.') ?></span>
                    <input type="date" name="fecha" required value="<?= esc($formulario['fecha']) ?>">
                </label>
            </div>
            <p class="ayuda-estadistica">
                Con esta fecha el gasto se imputa al ejercicio <strong><?= (int) $ejercicioGastoForm ?></strong>
                (según el cierre de cada cosecha en «Cosechas»).
            </p>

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

            <label class="campo">
                <span>Factura PDF (opcional)</span>
                <input type="file" name="pdf" accept="application/pdf,.pdf">
                <?php if ($editando && !empty($editando['archivoPdf'])): ?>
                    <small class="ayuda-estadistica">
                        Adjunto: <?= esc($editando['archivoPdf']) ?> —
                        <?php enlacePdfGasto((string) $editando['id'], (string) $editando['archivoPdf']); ?>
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
            <h2 class="titulo-tarjeta">Historial</h2>
            <span class="importe-negativo">Total: <?= esc(formatearEuro($totalGastos)) ?></span>
        </div>

        <?php if (count($gastos) === 0): ?>
            <p class="ayuda-estadistica">No hay gastos registrados.</p>
        <?php else: ?>
            <?php
            listaAgrupadaPorFecha(
                $gastos,
                static fn (array $gasto): string => (string) $gasto['fecha'],
                static function (array $gasto) use ($participacionOlivar, $almacen): void {
                    $esParte = !empty($gasto['esParteComun']);
                    $importeLinea = importeSegunVista((float) $gasto['importe'], $participacionOlivar);
                    ?>
                    <li>
                        <div>
                            <strong><?= esc($gasto['descripcion']) ?></strong>
                            <?php if ($esParte): ?>
                                <span class="ayuda-estadistica"> · <?= !empty($gasto['facturaCompleta']) ? 'factura' : 'parte de factura' ?></span>
                            <?php elseif (!empty($gasto['olivarNombre'])): ?>
                                <span class="ayuda-estadistica"> · <?= esc((string) $gasto['olivarNombre']) ?></span>
                            <?php endif; ?>
                            <p class="ayuda-estadistica">
                                <?= esc(formatearFecha($gasto['fecha'])) ?>
                                · ejercicio <?= (int) ejercicioDeFechaGasto($gasto['fecha'], $almacen['cosechas']) ?>
                                <?php if ($esParte && !empty($gasto['importeTotalComun'])): ?>
                                    · total factura <?= esc(formatearEuro((float) $gasto['importeTotalComun'])) ?>
                                <?php endif; ?>
                                <?php if (!empty($gasto['categoria'])): ?>
                                    · <?= esc($gasto['categoria']) ?>
                                <?php endif; ?>
                                <?php
                                $etiquetaPago = etiquetaPagoGasto($gasto);
                                if ($etiquetaPago !== null): ?>
                                    · Pagado: <?= esc($etiquetaPago) ?>
                                <?php endif; ?>
                            </p>
                            <?php if (!empty($gasto['notas'])): ?>
                                <p class="ayuda-estadistica"><?= esc($gasto['notas']) ?></p>
                            <?php endif; ?>
                            <?php
                            $pdfId = $esParte ? (string) ($gasto['gastoComunId'] ?? '') : (string) $gasto['id'];
                            if (!empty($gasto['archivoPdf'])) {
                                enlacePdfGasto($pdfId, (string) $gasto['archivoPdf']);
                            }
                            ?>
                        </div>
                        <div>
                            <span class="importe-negativo">−<?= esc(formatearEuro($importeLinea)) ?></span>
                            <?php if ($esParte): ?>
                                <div>
                                    <a href="<?= esc(url('gastos_comunes', ['editar' => $gasto['gastoComunId']])) ?>" class="enlace-accion">Editar factura</a>
                                </div>
                            <?php else: ?>
                                <div>
                                    <a href="<?= esc(url('gastos', ['editar' => $gasto['id']])) ?>" class="enlace-accion">Editar</a>
                                    <form method="post" action="<?= esc(url('gastos')) ?>" style="display:inline" onsubmit="return confirm('¿Borrar este gasto?')">
                                        <input type="hidden" name="accion" value="borrar">
                                        <input type="hidden" name="id" value="<?= esc($gasto['id']) ?>">
                                        <?php if (!empty($gasto['olivarId'])): ?>
                                            <input type="hidden" name="olivar_id" value="<?= esc((string) $gasto['olivarId']) ?>">
                                        <?php endif; ?>
                                        <button type="submit" class="enlace-accion enlace-borrar">Borrar</button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </div>
                    </li>
                    <?php
                },
                'gasto',
                'gastos',
                static fn (array $gasto): float => importeSegunVista((float) $gasto['importe'], $participacionOlivar),
                'importe-negativo',
            );
            ?>
        <?php endif; ?>
    </section>
</div>

<?php cerrarPagina(); ?>

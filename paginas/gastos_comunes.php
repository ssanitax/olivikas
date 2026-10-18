<?php

$categorias = categoriasGasto();
$usuarioId = (string) $_SESSION['usuario_id'];
$misOlivares = explotacionesDelUsuario($usuarioId);
$planBasico = esPlanBasico();
$minOlivares = minimoOlivaresConjunto();

if (count($misOlivares) < $minOlivares) {
    iniciarPagina($planBasico ? 'Gastos' : 'Facturas comunes', 'gastos_comunes');
    cabeceraPagina(
        $planBasico ? 'Gastos' : 'Facturas comunes',
        $planBasico
            ? 'Registra los gastos del conjunto de olivares.'
            : 'Cuando la cooperativa o el proveedor os cobra varios olivares en una sola factura.',
    );
    ?>
    <section class="tarjeta vacio">
        <p><strong><?= $planBasico ? 'Aún no tienes olivares asignados' : 'Necesitas al menos dos olivares' ?></strong></p>
        <p><?= $planBasico
            ? 'Pide al administrador que te asigne acceso a tus olivares.'
            : 'Las facturas comunes reparten un importe entre varios olivares. Con un solo olivar, usa <a href="' . esc(url('gastos')) . '">Gastos</a> dentro de ese olivar.' ?></p>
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
            if (!borrarGastoComun((string) ($_POST['id'] ?? ''), $usuarioId)) {
                throw new RuntimeException('No se pudo borrar.');
            }
            ponerMensaje('ok', 'Factura común borrada.');
            redirigir(url('gastos_comunes'));
        }

        $descripcion = trim((string) ($_POST['descripcion'] ?? ''));
        $importe = (float) ($_POST['importe'] ?? 0);
        $fecha = (string) ($_POST['fecha'] ?? '');
        $categoria = trim((string) ($_POST['categoria'] ?? ''));
        $notas = trim((string) ($_POST['notas'] ?? ''));
        $pago = pagoGastoDesdePost((string) ($_POST['modo_pago'] ?? ''));
        $reparto = (string) ($_POST['reparto'] ?? 'kilos');
        $marcados = $_POST['olivares'] ?? [];
        if (!is_array($marcados)) {
            $marcados = [];
        }
        $olivarIds = array_values(array_unique(array_map('strval', $marcados)));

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
            'reparto' => $reparto,
            'olivarIds' => $olivarIds,
        ];

        if ($accion === 'guardar' && !empty($_POST['id'])) {
            $registro['id'] = (string) $_POST['id'];
        }

        $gastoId = guardarGastoComun($registro, $usuarioId);
        if (!$planBasico) {
            procesarPdfGastoDesdePost($gastoId);
        }
        ponerMensaje('ok', !empty($_POST['id']) ? 'Factura común actualizada.' : 'Factura común registrada.');
        redirigir(url('gastos_comunes'));
    } catch (Throwable $e) {
        ponerMensaje('error', $e->getMessage());
        redirigir(!empty($_POST['id']) ? url('gastos_comunes', ['editar' => (string) $_POST['id']]) : url('gastos_comunes'));
    }
}

$gastosComunes = gastosComunesVisiblesParaUsuario($usuarioId);
$editando = null;
if (!empty($_GET['editar'])) {
    $editando = buscarGastoComun((string) $_GET['editar'], $usuarioId);
}

$hoy = date('Y-m-d');
$olivaresMarcados = $editando !== null ? $editando['olivarIds'] : array_column($misOlivares, 'id');
$formulario = [
    'descripcion' => $editando !== null ? $editando['descripcion'] : '',
    'importe' => $editando !== null ? (string) $editando['importe'] : '',
    'fecha' => ($editando !== null ? substr($editando['fecha'], 0, 10) : null) ?? $hoy,
    'categoria' => $editando !== null ? ($editando['categoria'] ?? '') : '',
    'notas' => $editando !== null ? ($editando['notas'] ?? '') : '',
    'modo_pago' => modoPagoGastoFormulario($editando),
    'reparto' => $editando !== null ? ($editando['reparto'] ?? 'kilos') : 'kilos',
];

$usuariosPago = [];
$bd = obtenerConexion();
foreach ($bd->query('SELECT id, nombre FROM usuarios ORDER BY nombre')->fetchAll() as $u) {
    $usuariosPago[] = ['id' => $u['id'], 'nombre' => $u['nombre']];
}

$nombresOlivar = [];
foreach ($misOlivares as $o) {
    $nombresOlivar[(string) $o['id']] = (string) $o['nombre'];
}

iniciarPagina($planBasico ? 'Gastos' : 'Facturas comunes', 'gastos_comunes');
cabeceraPagina(
    $planBasico ? 'Gastos' : 'Facturas comunes',
    $planBasico
        ? 'Todo el conjunto de olivares. Cuentan en el año de la fecha de pago; reparto automático por olivas; pagos a medias (50 %).'
        : 'Lo que os cobran junto (una factura) se registra aquí. Los kg van por olivar en Cosechas; las liquidaciones conjuntas (también a trozos) en Liquidaciones.',
);
?>

<div class="rejilla-dos-columnas">
    <section class="tarjeta">
        <h3 class="titulo-tarjeta"><?= $editando ? ($planBasico ? 'Editar gasto' : 'Editar factura común') : ($planBasico ? 'Nuevo gasto' : 'Nueva factura común') ?></h3>
        <form method="post" action="<?= esc(url('gastos_comunes')) ?>" enctype="multipart/form-data">
            <input type="hidden" name="accion" value="guardar">
            <?php if ($editando): ?>
                <input type="hidden" name="id" value="<?= esc($editando['id']) ?>">
            <?php endif; ?>

            <label class="campo">
                <span>Descripción</span>
                <input type="text" name="descripcion" required
                    placeholder="Ej. Factura almazara / cuota cooperativa"
                    value="<?= esc($formulario['descripcion']) ?>">
            </label>

            <div class="rejilla-campos">
                <label class="campo">
                    <span>Importe total (€)</span>
                    <input type="number" name="importe" min="0.01" step="0.01" required
                        value="<?= esc($formulario['importe']) ?>">
                </label>
                <label class="campo">
                    <span>Fecha de pago</span>
                    <input type="date" name="fecha" required value="<?= esc($formulario['fecha']) ?>">
                </label>
            </div>

            <?php if (!$planBasico): ?>
            <fieldset class="campo bloque-checkboxes">
                <legend class="bloque-checkboxes-titulo">Olivares incluidos en la factura</legend>
                <p class="bloque-checkboxes-ayuda">
                    Marca <strong>Incluir</strong> en cada olivar al que afecte este cargo conjunto.
                </p>
                <div class="tabla-checkboxes">
                    <div class="tabla-checkboxes-cabecera" aria-hidden="true">
                        <span>Incluir</span>
                        <span>Olivar</span>
                    </div>
                    <?php foreach ($misOlivares as $olivar): ?>
                        <label class="fila-checkbox">
                            <span class="col-check">
                                <input type="checkbox" name="olivares[]" value="<?= esc($olivar['id']) ?>"
                                    <?= in_array((string) $olivar['id'], $olivaresMarcados, true) ? 'checked' : '' ?>
                                    aria-label="Incluir <?= esc(etiquetaOlivarLista((string) $olivar['nombre'], $olivar['mote'] ?? null)) ?>">
                            </span>
                            <span class="col-etiqueta"><?= esc(etiquetaOlivarLista((string) $olivar['nombre'], $olivar['mote'] ?? null)) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>

            <label class="campo">
                <span>Reparto entre olivares</span>
                <select name="reparto">
                    <option value="kilos" <?= $formulario['reparto'] === 'kilos' ? 'selected' : '' ?>>
                        Según kg de la cosecha del ejercicio (recomendado)
                    </option>
                    <option value="igual" <?= $formulario['reparto'] === 'igual' ? 'selected' : '' ?>>
                        A partes iguales
                    </option>
                    <option value="olivas" <?= $formulario['reparto'] === 'olivas' ? 'selected' : '' ?>>
                        Según número de olivas de cada olivar
                    </option>
                </select>
                <small class="ayuda-estadistica">
                    Por kg: según la cosecha del ejercicio (cierre en Cosechas).
                    Por olivas: usa el dato de Admin; si falta en algún olivar, se reparte a partes iguales.
                </small>
            </label>
            <?php endif; ?>

            <?php if (!$planBasico): ?>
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
            <?php endif; ?>

            <?php if (!$planBasico): ?>
            <label class="campo">
                <span>¿Quién pagó?</span>
                <select name="modo_pago">
                    <option value="">— Sin indicar —</option>
                    <?php if (count($usuariosPago) > 1): ?>
                        <option value="cada_uno" <?= $formulario['modo_pago'] === 'cada_uno' ? 'selected' : '' ?>>
                            Cada uno lo suyo
                        </option>
                    <?php endif; ?>
                    <?php foreach ($usuariosPago as $persona): ?>
                        <option value="<?= esc($persona['id']) ?>"
                            <?= $formulario['modo_pago'] === $persona['id'] ? 'selected' : '' ?>>
                            <?= esc($persona['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (count($usuariosPago) > 1): ?>
                    <small class="ayuda-estadistica">Si cada persona pagó lo que le tocaba, no queda deuda entre socios.</small>
                <?php endif; ?>
            </label>
            <?php endif; ?>

            <label class="campo">
                <span>Notas (opcional)</span>
                <textarea name="notas" rows="2"><?= esc($formulario['notas']) ?></textarea>
            </label>

            <?php if (!$planBasico): ?>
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
            <?php endif; ?>

            <div class="fila-botones">
                <button type="submit" class="boton boton-primario">
                    <?= $editando ? 'Guardar cambios' : 'Registrar factura' ?>
                </button>
                <?php if ($editando): ?>
                    <a href="<?= esc(url('gastos_comunes')) ?>" class="boton boton-secundario">Cancelar</a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <section class="tarjeta">
        <h3 class="titulo-tarjeta"><?= $planBasico ? 'Gastos registrados' : 'Facturas registradas' ?></h3>
        <?php if (count($gastosComunes) === 0): ?>
            <p class="ayuda-estadistica"><?= $planBasico ? 'Aún no hay gastos.' : 'Aún no hay facturas comunes.' ?></p>
        <?php else: ?>
            <ul class="lista-registros">
                <?php foreach ($gastosComunes as $gasto): ?>
                    <li>
                        <div>
                            <strong><?= esc($gasto['descripcion']) ?></strong>
                            <p class="ayuda-estadistica">
                                <?= esc(formatearFecha($gasto['fecha'])) ?> ·
                                <?= esc(formatearEuro((float) $gasto['importe'])) ?>
                                <?php if (!$planBasico): ?>
                                    total · reparto <?= esc(etiquetaRepartoGastoComun((string) ($gasto['reparto'] ?? 'kilos'))) ?>
                                    <?php
                                    $etiquetaPago = etiquetaPagoGasto($gasto);
                                    if ($etiquetaPago !== null): ?>
                                        · Pagado: <?= esc($etiquetaPago) ?>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </p>
                            <?php if (!$planBasico): ?>
                            <p class="ayuda-estadistica">
                                Olivares:
                                <?php
                                $nombres = array_map(
                                    fn ($oid) => $nombresOlivar[$oid] ?? $oid,
                                    $gasto['olivarIds'],
                                );
                                echo esc(implode(', ', $nombres));
                                ?>
                            </p>
                            <?php endif; ?>
                            <?php if (!$planBasico && !empty($gasto['archivoPdf'])) {
                                enlacePdfGasto((string) $gasto['id'], (string) $gasto['archivoPdf']);
                            } ?>
                        </div>
                        <div>
                            <a href="<?= esc(url('gastos_comunes', ['editar' => $gasto['id']])) ?>" class="enlace-accion">Editar</a>
                            <form method="post" action="<?= esc(url('gastos_comunes')) ?>" style="display:inline" onsubmit="return confirm('¿Borrar esta factura común?')">
                                <input type="hidden" name="accion" value="borrar">
                                <input type="hidden" name="id" value="<?= esc($gasto['id']) ?>">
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

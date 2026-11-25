<?php

$categorias = categoriasGasto();
$usuarioId = (string) $_SESSION['usuario_id'];
$misOlivares = explotacionesDelUsuario($usuarioId);
$planBasico = esPlanBasico();

if (count($misOlivares) === 0) {
    iniciarPagina($planBasico ? 'Gastos' : 'Facturas', 'gastos_comunes');
    cabeceraPagina(
        $planBasico ? 'Gastos' : 'Facturas',
        $planBasico
            ? 'Registra los gastos del conjunto de olivares.'
            : 'Una factura puede ser de una sola finca o de las que tú elijas.',
    );
    ?>
    <section class="tarjeta vacio">
        <p><strong>Aún no tienes olivares asignados</strong></p>
        <p>Pide al administrador que te asigne acceso a tus olivares.</p>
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
            ponerMensaje('ok', 'Factura borrada.');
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
        ponerMensaje('ok', !empty($_POST['id']) ? 'Factura actualizada.' : 'Factura registrada.');
        redirigir(url('gastos_comunes'));
    } catch (Throwable $e) {
        ponerMensaje('error', $e->getMessage());
        redirigir(!empty($_POST['id']) ? url('gastos_comunes', ['editar' => (string) $_POST['id']]) : url('gastos_comunes'));
    }
}

$gastosComunes = gastosComunesVisiblesParaUsuario($usuarioId);
$olivarVista = idOlivarEnVista();
if ($olivarVista !== null) {
    $gastosComunes = array_values(array_filter(
        $gastosComunes,
        static fn (array $gasto): bool => in_array($olivarVista, array_map('strval', $gasto['olivarIds'] ?? []), true),
    ));
}
$editando = null;
if (!empty($_GET['editar'])) {
    $editando = buscarGastoComun((string) $_GET['editar'], $usuarioId);
}

$hoy = date('Y-m-d');
if ($editando !== null) {
    $olivaresMarcados = $editando['olivarIds'];
} elseif ($olivarVista !== null) {
    $olivaresMarcados = [$olivarVista];
} else {
    $olivaresMarcados = [];
}
$formulario = [
    'descripcion' => $editando !== null ? $editando['descripcion'] : '',
    'importe' => $editando !== null ? (string) $editando['importe'] : '',
    'fecha' => ($editando !== null ? substr($editando['fecha'], 0, 10) : null) ?? $hoy,
    'categoria' => $editando !== null ? ($editando['categoria'] ?? '') : '',
    'notas' => $editando !== null ? ($editando['notas'] ?? '') : '',
    'reparto' => $editando !== null ? ($editando['reparto'] ?? 'kilos') : 'kilos',
];

$nombresOlivar = [];
foreach ($misOlivares as $o) {
    $nombresOlivar[(string) $o['id']] = (string) $o['nombre'];
}

iniciarPagina($planBasico ? 'Gastos' : 'Facturas', 'gastos_comunes');
cabeceraPagina(
    $planBasico ? 'Gastos' : 'Facturas',
    $planBasico
        ? 'Gastos del conjunto de olivares. Cuentan en el año de la fecha de pago.'
        : 'Registra la factura y marca las fincas a las que corresponde: una sola o las que entren en ese cargo.',
);
?>

<div class="rejilla-dos-columnas">
    <section class="tarjeta">
        <h3 class="titulo-tarjeta"><?= $editando ? ($planBasico ? 'Editar gasto' : 'Editar factura') : ($planBasico ? 'Nuevo gasto' : 'Nueva factura') ?></h3>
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
            <fieldset class="campo bloque-fincas">
                <legend>Fincas de esta factura</legend>
                <p class="bloque-checkboxes-ayuda">Toca las que entren. Puede ser una sola o varias; no hace falta que sean todas.</p>
                <div class="fichas-finca">
                    <?php foreach ($misOlivares as $olivar): ?>
                        <?php
                        $olivasFicha = ($olivar['num_olivas'] ?? null) !== null && $olivar['num_olivas'] !== ''
                            ? (int) $olivar['num_olivas']
                            : null;
                        ?>
                        <label class="ficha-finca">
                            <input type="checkbox" name="olivares[]" value="<?= esc($olivar['id']) ?>"
                                <?= in_array((string) $olivar['id'], array_map('strval', $olivaresMarcados), true) ? 'checked' : '' ?>>
                            <span class="ficha-finca-nombre"><?= esc(etiquetaOlivarLista((string) $olivar['nombre'], $olivar['mote'] ?? null)) ?></span>
                            <?php if ($olivasFicha !== null): ?>
                                <span class="ficha-finca-dato"><?= (int) $olivasFicha ?> olivas</span>
                            <?php endif; ?>
                        </label>
                    <?php endforeach; ?>
                </div>
                <p class="cuenta-fincas" id="cuenta-fincas" aria-live="polite"></p>
            </fieldset>

            <div id="bloque-reparto">
            <label class="campo">
                <span>Cómo se reparte entre las fincas marcadas</span>
                <select name="reparto">
                    <option value="kilos" <?= $formulario['reparto'] === 'kilos' ? 'selected' : '' ?>>
                        Según kg de la cosecha del ejercicio
                    </option>
                    <option value="igual" <?= $formulario['reparto'] === 'igual' ? 'selected' : '' ?>>
                        A partes iguales
                    </option>
                    <option value="olivas" <?= $formulario['reparto'] === 'olivas' ? 'selected' : '' ?>>
                        Según número de olivas
                    </option>
                </select>
                <small class="ayuda-estadistica">Solo importa si marcas dos o más. Con una finca, el importe va entero a esa.</small>
            </label>
            </div>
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
            <p class="ayuda-estadistica"><?= $planBasico ? 'Aún no hay gastos.' : 'Aún no hay facturas.' ?></p>
        <?php else: ?>
            <?php
            listaAgrupadaPorFecha(
                $gastosComunes,
                static fn (array $gasto): string => (string) $gasto['fecha'],
                static function (array $gasto) use ($planBasico, $nombresOlivar): void {
                    ?>
                    <li>
                        <div>
                            <strong><?= esc($gasto['descripcion']) ?></strong>
                            <p class="ayuda-estadistica">
                                <?= esc(formatearFecha($gasto['fecha'])) ?> ·
                                <?= esc(formatearEuro((float) $gasto['importe'])) ?>
                                <?php if (!$planBasico && count($gasto['olivarIds'] ?? []) > 1): ?>
                                    · reparto <?= esc(etiquetaRepartoGastoComun((string) ($gasto['reparto'] ?? 'kilos'))) ?>
                                    <?php
                                    $etiquetaPago = etiquetaPagoGasto($gasto);
                                    if ($etiquetaPago !== null): ?>
                                        · Pagado: <?= esc($etiquetaPago) ?>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </p>
                            <?php if (!$planBasico): ?>
                            <p class="ayuda-estadistica">
                                <?php
                                $nombres = array_map(
                                    fn ($oid) => $nombresOlivar[$oid] ?? $oid,
                                    $gasto['olivarIds'],
                                );
                                echo esc((count($nombres) === 1 ? 'Finca: ' : 'Fincas: ') . implode(', ', $nombres));
                                ?>
                            </p>
                            <?php endif; ?>
                            <?php if (!$planBasico && !empty($gasto['archivoPdf'])) {
                                enlacePdfGasto((string) $gasto['id'], (string) $gasto['archivoPdf']);
                            } ?>
                        </div>
                        <div>
                            <a href="<?= esc(url('gastos_comunes', ['editar' => $gasto['id']])) ?>" class="enlace-accion">Editar</a>
                            <form method="post" action="<?= esc(url('gastos_comunes')) ?>" style="display:inline" onsubmit="return confirm('¿Borrar esta factura?')">
                                <input type="hidden" name="accion" value="borrar">
                                <input type="hidden" name="id" value="<?= esc($gasto['id']) ?>">
                                <button type="submit" class="enlace-accion enlace-borrar">Borrar</button>
                            </form>
                        </div>
                    </li>
                    <?php
                },
                'factura',
                'facturas',
                static fn (array $gasto): float => (float) $gasto['importe'],
                'importe-negativo',
            );
            ?>
        <?php endif; ?>
    </section>
</div>

<?php if (!$planBasico): ?>
<script>
(function () {
    const fichas = document.querySelectorAll('.ficha-finca input');
    const cuenta = document.getElementById('cuenta-fincas');
    const reparto = document.getElementById('bloque-reparto');
    function actualizar() {
        const n = document.querySelectorAll('.ficha-finca input:checked').length;
        if (cuenta) {
            cuenta.textContent = n === 0
                ? 'Ninguna finca marcada'
                : (n === 1 ? '1 finca: el importe va entero a esa' : n + ' fincas: el importe se reparte entre ellas');
        }
        if (reparto) {
            reparto.hidden = n < 2;
        }
    }
    fichas.forEach(function (input) { input.addEventListener('change', actualizar); });
    actualizar();
})();
</script>
<?php endif; ?>

<?php cerrarPagina(); ?>

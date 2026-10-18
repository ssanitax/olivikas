<?php

$usuarioId = (string) $_SESSION['usuario_id'];
$misOlivares = explotacionesDelUsuario($usuarioId);
$planBasico = esPlanBasico();
$ejercicios = ejerciciosFormularioUsuario($usuarioId);

if (count($misOlivares) === 0) {
    iniciarPagina('Liquidaciones', 'liquidaciones_comunes');
    cabeceraPagina('Liquidaciones', 'Registra las liquidaciones de aceituna o aceite.');
    ?>
    <section class="tarjeta vacio">
        <p><strong>Aún no tienes olivares asignados</strong></p>
        <p><a href="<?= esc(url('olivares')) ?>">Volver a olivares</a></p>
    </section>
    <?php
    cerrarPagina();
    return;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    try {
        if ($accion === 'borrar') {
            if (!borrarLiquidacionComun((string) ($_POST['id'] ?? ''), $usuarioId)) {
                throw new RuntimeException('No se pudo borrar.');
            }
            ponerMensaje('ok', 'Liquidación borrada.');
            redirigir(url('liquidaciones_comunes'));
        }

        $fecha = (string) ($_POST['fecha'] ?? '');
        $notas = trim((string) ($_POST['notas'] ?? ''));
        if ($fecha === '') {
            throw new RuntimeException('La fecha de liquidación es obligatoria.');
        }

        if ($planBasico) {
            $modoPrecio = 'total';
            $anio = anioCalendarioDeFecha($fecha);
            $datosVenta = datosVentaDesdePost('', $modoPrecio, '', (string) ($_POST['importeTotal'] ?? ''));
            $reparto = 'olivas';
            $olivarIds = [];
        } else {
            $anio = (int) ($_POST['anio'] ?? 0);
            $modoPrecio = (string) ($_POST['modo_precio'] ?? 'kg');
            if (!in_array($modoPrecio, ['kg', 'total'], true)) {
                $modoPrecio = 'kg';
            }
            $datosVenta = datosVentaDesdePost(
                (string) ($_POST['kilos'] ?? ''),
                $modoPrecio,
                (string) ($_POST['precioPorKilo'] ?? ''),
                (string) ($_POST['importeTotal'] ?? ''),
            );
            $reparto = (string) ($_POST['reparto'] ?? 'olivas');
            $marcados = $_POST['olivares'] ?? [];
            if (!is_array($marcados)) {
                $marcados = [];
            }
            $olivarIds = array_values(array_unique(array_map('strval', $marcados)));
            if ($anio < 2000) {
                throw new RuntimeException('Ejercicio y fecha son obligatorios.');
            }
        }

        $registro = [
            'anio' => $anio,
            'kilos' => $datosVenta['kilos'],
            'precioPorKilo' => $datosVenta['precioPorKilo'],
            'importeTotal' => $datosVenta['importeTotal'],
            'fecha' => $fecha,
            'notas' => $notas !== '' ? $notas : null,
            'reparto' => $reparto,
            'olivarIds' => $olivarIds,
        ];

        if ($accion === 'guardar' && !empty($_POST['id'])) {
            $registro['id'] = (string) $_POST['id'];
        }

        guardarLiquidacionComun($registro, $usuarioId);
        ponerMensaje('ok', !empty($registro['id']) ? 'Liquidación actualizada.' : 'Liquidación registrada.');
        redirigir(url('liquidaciones_comunes'));
    } catch (Throwable $e) {
        ponerMensaje('error', $e->getMessage());
        redirigir(!empty($_POST['id']) ? url('liquidaciones_comunes', ['editar' => (string) $_POST['id']]) : url('liquidaciones_comunes'));
    }
}

$ventas = liquidacionesComunesVisiblesParaUsuario($usuarioId);
$editando = null;
if (!empty($_GET['editar'])) {
    $editando = buscarLiquidacionComun((string) $_GET['editar'], $usuarioId);
}

$hoy = date('Y-m-d');
$olivaresMarcados = $editando !== null
    ? $editando['olivarIds']
    : array_column($misOlivares, 'id');
$anioForm = $editando !== null
    ? (int) $editando['anio']
    : ($ejercicios[0] ?? (int) date('Y'));

$formulario = [
    'anio' => (string) $anioForm,
    'kilos' => $editando !== null && ($editando['kilos'] ?? null) !== null
        ? (string) $editando['kilos']
        : '',
    'modoPrecio' => ($editando !== null && ($editando['kilos'] ?? null) === null) ? 'total' : 'kg',
    'precioPorKilo' => $editando !== null && ($editando['precioPorKilo'] ?? null) !== null
        ? formatearImporteCampo((float) $editando['precioPorKilo'])
        : '',
    'importeTotal' => $editando !== null
        ? formatearImporteCampo(ingresoDeLiquidacion($editando))
        : '',
    'fecha' => ($editando !== null ? substr($editando['fecha'], 0, 10) : null) ?? $hoy,
    'notas' => $editando !== null ? ($editando['notas'] ?? '') : '',
    'reparto' => $editando !== null ? ($editando['reparto'] ?? 'olivas') : 'olivas',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'guardar') {
    $modoPost = (string) ($_POST['modo_precio'] ?? 'kg');
    if (in_array($modoPost, ['kg', 'total'], true)) {
        $formulario['modoPrecio'] = $modoPost;
    }
    $formulario['kilos'] = trim((string) ($_POST['kilos'] ?? ''));
    $formulario['precioPorKilo'] = trim((string) ($_POST['precioPorKilo'] ?? ''));
    $formulario['importeTotal'] = trim((string) ($_POST['importeTotal'] ?? ''));
}

$excluirId = $editando['id'] ?? null;
$kilosDisponibles = kilosDisponiblesVentaComun($anioForm, $olivaresMarcados, $excluirId);
$kilosPool = kilosCosechaPoolEjercicio($anioForm, $olivaresMarcados);
$kilosVendidos = $kilosPool - $kilosDisponibles;

$kilosForm = parseKilosCosecha($formulario['kilos'] ?? '') ?? 0.0;
$importePreview = null;
$precioPreview = null;
try {
    if ($formulario['modoPrecio'] === 'total' && $formulario['importeTotal'] !== '') {
        $importePreview = parseImporteEuro($formulario['importeTotal']);
        if ($kilosForm > 0) {
            $precioPreview = $importePreview / $kilosForm;
        }
    } elseif ($formulario['precioPorKilo'] !== '') {
        $precioPreview = parseImporteEuro($formulario['precioPorKilo']);
        if ($kilosForm > 0) {
            $importePreview = $kilosForm * $precioPreview;
        }
    }
} catch (Throwable) {
    $importePreview = null;
    $precioPreview = null;
}

$nombresOlivar = [];
$olivasPorOlivar = [];
foreach ($misOlivares as $o) {
    $nombresOlivar[(string) $o['id']] = (string) $o['nombre'];
    $olivasPorOlivar[(string) $o['id']] = ($o['num_olivas'] ?? null) !== null && $o['num_olivas'] !== ''
        ? (int) $o['num_olivas'] : null;
}

$totalIngresos = 0.0;
foreach ($ventas as $v) {
    $totalIngresos += ingresoDeLiquidacion($v);
}

iniciarPagina('Liquidaciones', 'liquidaciones_comunes');
cabeceraPagina(
    'Liquidaciones',
    $planBasico
        ? 'Ingresos del conjunto por año calendario. El reparto interno es siempre según olivas de cada olivar.'
        : 'Registra lo que os pagan por la aceituna o el aceite. El importe se reparte entre olivares (por olivas, kg o partes iguales).',
);
?>

<?php if (!$planBasico && count($ejercicios) === 0): ?>
    <section class="tarjeta vacio">
        <p>Primero registra las <strong>cosechas</strong> (kg por olivar o <a href="<?= esc(url('cosechas_comunes')) ?>">cosecha conjunta</a>) antes de registrar liquidaciones.</p>
        <p><a href="<?= esc(url('olivares')) ?>">Ir a mis olivares</a></p>
    </section>
<?php else: ?>

<div class="rejilla-dos-columnas">
    <section class="tarjeta">
        <h3 class="titulo-tarjeta"><?= $editando ? 'Editar liquidación' : 'Nueva liquidación' ?></h3>
        <form method="post" action="<?= esc(url('liquidaciones_comunes')) ?>">
            <input type="hidden" name="accion" value="guardar">
            <?php if ($editando): ?>
                <input type="hidden" name="id" value="<?= esc($editando['id']) ?>">
            <?php endif; ?>

            <?php if ($planBasico): ?>
            <label class="campo">
                <span>Importe total (€)</span>
                <input type="text" name="importeTotal" inputmode="decimal" required
                    placeholder="Ej. 700"
                    value="<?= esc($formulario['importeTotal']) ?>">
            </label>
            <input type="hidden" name="modo_precio" value="total">

            <label class="campo">
                <span>Fecha de liquidación</span>
                <input type="date" name="fecha" required value="<?= esc($formulario['fecha']) ?>">
            </label>
            <small class="ayuda-estadistica">El ingreso se contabiliza en el año de esta fecha. El reparto entre socios es siempre por número de olivas.</small>

            <label class="campo">
                <span>Notas (opcional)</span>
                <textarea name="notas" rows="2"><?= esc($formulario['notas']) ?></textarea>
            </label>
            <?php else: ?>
            <label class="campo">
                <span>Ejercicio (campaña)</span>
                <select name="anio" required>
                    <?php foreach ($ejercicios as $ej): ?>
                        <option value="<?= (int) $ej ?>" <?= $formulario['anio'] === (string) $ej ? 'selected' : '' ?>>
                            <?= (int) $ej ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <fieldset class="campo bloque-checkboxes">
                <legend class="bloque-checkboxes-titulo">Olivares que se liquidan juntos</legend>
                <p class="bloque-checkboxes-ayuda">
                    Marca los olivares que entran en esta liquidación conjunta.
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

            <label class="campo">
                <span>Reparto del importe entre olivares</span>
                <select name="reparto">
                    <option value="olivas" <?= $formulario['reparto'] === 'olivas' ? 'selected' : '' ?>>
                        Según número de olivas de cada olivar (recomendado)
                    </option>
                    <option value="kilos" <?= $formulario['reparto'] === 'kilos' ? 'selected' : '' ?>>
                        Según kg de la cosecha del ejercicio
                    </option>
                    <option value="igual" <?= $formulario['reparto'] === 'igual' ? 'selected' : '' ?>>
                        A partes iguales
                    </option>
                </select>
                <small class="ayuda-estadistica">
                    Por olivas: regla de tres según el dato de Admin. Si no hay kg en cosecha, «por kg» usa olivas.
                </small>
            </label>

            <label class="campo">
                <span>Kilos de esta liquidación (opcional)</span>
                <input type="text" name="kilos" inputmode="decimal"
                    value="<?= esc($formulario['kilos']) ?>"
                    placeholder="Ej. 200">
            </label>
            <?php if ($kilosPool > 0): ?>
            <p class="ayuda-estadistica">
                Pool <?= (int) $anioForm ?>:
                <strong><?= esc(formatearKg($kilosPool)) ?></strong> en cosecha ·
                <span class="importe-positivo"><?= esc(formatearKg($kilosVendidos)) ?> liquidados</span> ·
                <span class="texto-tierra"><?= esc(formatearKg($kilosDisponibles)) ?> disponibles</span>
            </p>
            <small class="ayuda-estadistica">Si indicas kilos, se descuentan del pool conjunto del ejercicio.</small>
            <?php endif; ?>

            <fieldset class="campo">
                <legend class="bloque-checkboxes-titulo">Precio de la liquidación</legend>
                <p class="bloque-checkboxes-ayuda">Indica el precio por kg o el dinero total que os han pagado.</p>
                <label class="fila-radio">
                    <input type="radio" name="modo_precio" value="kg"
                        <?= $formulario['modoPrecio'] === 'kg' ? 'checked' : '' ?>
                        data-modo-precio="kg">
                    Precio por kilo
                </label>
                <label class="fila-radio">
                    <input type="radio" name="modo_precio" value="total"
                        <?= $formulario['modoPrecio'] === 'total' ? 'checked' : '' ?>
                        data-modo-precio="total">
                    Importe total de la liquidación
                </label>
            </fieldset>

            <div class="rejilla-campos">
                <label class="campo" data-campo-precio="kg">
                    <span>Precio por kg (€)</span>
                    <input type="text" name="precioPorKilo" inputmode="decimal"
                        placeholder="Ej. 3,50"
                        value="<?= esc($formulario['precioPorKilo']) ?>">
                </label>
                <label class="campo" data-campo-precio="total" hidden>
                    <span>Importe total (€)</span>
                    <input type="text" name="importeTotal" inputmode="decimal"
                        placeholder="Ej. 700"
                        value="<?= esc($formulario['importeTotal']) ?>">
                </label>
            </div>
            <small class="ayuda-estadistica">Si indicas el total sin kilos, el ingreso se reparte según el criterio elegido arriba.</small>

            <?php if ($importePreview !== null): ?>
                <p class="preview-ingreso">
                    Ingreso de esta liquidación: <strong><?= esc(formatearEuro($importePreview)) ?></strong>
                    <?php if ($precioPreview !== null): ?>
                        · <?= esc(formatearEuro($precioPreview)) ?>/kg
                    <?php endif; ?>
                </p>
            <?php endif; ?>

            <label class="campo">
                <span>Fecha de liquidación</span>
                <input type="date" name="fecha" required value="<?= esc($formulario['fecha']) ?>">
            </label>

            <label class="campo">
                <span>Notas (opcional)</span>
                <textarea name="notas" rows="2"><?= esc($formulario['notas']) ?></textarea>
            </label>
            <?php endif; ?>

            <div class="fila-botones">
                <button type="submit" class="boton boton-primario">
                    <?= $editando ? 'Guardar cambios' : 'Registrar liquidación' ?>
                </button>
                <?php if ($editando): ?>
                    <a href="<?= esc(url('liquidaciones_comunes')) ?>" class="boton boton-secundario">Cancelar</a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <section class="tarjeta">
        <div class="cabecera-tarjeta">
            <h3 class="titulo-tarjeta">Historial de liquidaciones</h3>
            <span class="importe-positivo">Total: <?= esc(formatearEuro($totalIngresos)) ?></span>
        </div>

        <?php if (count($ventas) === 0): ?>
            <p class="ayuda-estadistica">Aún no hay liquidaciones registradas.</p>
        <?php else: ?>
            <ul class="lista-registros">
                <?php foreach ($ventas as $venta):
                    $kgVenta = $venta['kilos'] ?? null;
                    $ingresoVenta = ingresoDeLiquidacion($venta);
                ?>
                    <li>
                        <div>
                            <strong>
                                <?php if ($planBasico): ?>
                                    <?= esc(formatearEuro($ingresoVenta)) ?>
                                <?php else: ?>
                                    <?= (int) $venta['anio'] ?> ·
                                    <?php if ($kgVenta !== null && $kgVenta > 0): ?>
                                        <?= esc(formatearKg((float) $kgVenta)) ?> ·
                                    <?php endif; ?>
                                    <?= esc(formatearEuro($ingresoVenta)) ?>
                                    <?php if ($kgVenta !== null && $kgVenta > 0 && ($venta['precioPorKilo'] ?? null) !== null): ?>
                                        <span class="ayuda-estadistica">(<?= esc(formatearEuro((float) $venta['precioPorKilo'])) ?>/kg)</span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </strong>
                            <p class="ayuda-estadistica">
                                <?= esc(formatearFecha($venta['fecha'])) ?>
                                <?php if (!$planBasico): ?>
                                    · reparto <?= esc(etiquetaRepartoVentaComun((string) ($venta['reparto'] ?? 'olivas'))) ?>
                                <?php endif; ?>
                            </p>
                            <?php if (!$planBasico): ?>
                            <p class="ayuda-estadistica">
                                <?php
                                $detalle = [];
                                foreach ($venta['olivarIds'] as $oid) {
                                    $nombre = $nombresOlivar[$oid] ?? $oid;
                                    $parte = importeLiquidacionComunEnOlivar($venta, $oid);
                                    $detalle[] = $nombre . ' → ' . formatearEuro($parte);
                                }
                                echo esc(implode(' · ', $detalle));
                                ?>
                            </p>
                            <?php endif; ?>
                        </div>
                        <div>
                            <a href="<?= esc(url('liquidaciones_comunes', ['editar' => $venta['id']])) ?>" class="enlace-accion">Editar</a>
                            <form method="post" action="<?= esc(url('liquidaciones_comunes')) ?>" style="display:inline" onsubmit="return confirm('¿Borrar esta liquidación?')">
                                <input type="hidden" name="accion" value="borrar">
                                <input type="hidden" name="id" value="<?= esc($venta['id']) ?>">
                                <button type="submit" class="enlace-accion enlace-borrar">Borrar</button>
                            </form>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<?php endif; ?>

<?php if (!$planBasico): ?>
<script>
(function () {
    const radios = document.querySelectorAll('input[name="modo_precio"]');
    const campos = document.querySelectorAll('[data-campo-precio]');
    function actualizar() {
        const modo = document.querySelector('input[name="modo_precio"]:checked')?.value || 'kg';
        campos.forEach(function (el) {
            el.hidden = el.getAttribute('data-campo-precio') !== modo;
        });
    }
    radios.forEach(function (r) { r.addEventListener('change', actualizar); });
    actualizar();
})();
</script>
<?php endif; ?>

<?php cerrarPagina(); ?>

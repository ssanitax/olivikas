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
$poolsPorAnio = [];
foreach ($ejercicios as $ejPool) {
    $poolEj = kilosCosechaPoolEjercicio((int) $ejPool, $olivaresMarcados);
    $dispEj = kilosDisponiblesVentaComun((int) $ejPool, $olivaresMarcados, $excluirId);
    $poolsPorAnio[(string) (int) $ejPool] = [
        'cosecha' => $poolEj,
        'liquidados' => max(0, $poolEj - $dispEj),
        'disponibles' => $dispEj,
    ];
}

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

$cobros = [];
$fuentesCobro = idOlivarEnVista() !== null && explotacionActiva() !== null
    ? [explotacionActiva()]
    : $misOlivares;
foreach ($fuentesCobro as $olivarCobro) {
    if ($olivarCobro === null) {
        continue;
    }
    $nombreCobro = etiquetaOlivarLista((string) $olivarCobro['nombre'], $olivarCobro['mote'] ?? null);
    foreach (leerAlmacenDe((string) $olivarCobro['id'])['liquidaciones'] as $cobro) {
        $cobro['olivarNombre'] = $nombreCobro;
        $cobros[] = $cobro;
    }
}

$totalIngresos = 0.0;
$baseTotal = $cobros !== [] ? $cobros : $ventas;
foreach ($baseTotal as $v) {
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
        <p>Primero registra las <strong>cosechas</strong> del ejercicio en <a href="<?= esc(url('cosechas')) ?>">Cosechas</a> antes de registrar liquidaciones.</p>
        <p><a href="<?= esc(url('olivares')) ?>">Ir a mis olivares</a></p>
    </section>
<?php else: ?>

<div class="rejilla-dos-columnas">
    <section class="tarjeta formulario-liquidacion">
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
            <small class="ayuda-estadistica">El ingreso se contabiliza en el año de esta fecha. Entre tus olivares se reparte por el número de olivas.</small>

            <label class="campo">
                <span>Notas (opcional)</span>
                <textarea name="notas" rows="2"><?= esc($formulario['notas']) ?></textarea>
            </label>
            <?php else: ?>
            <label class="campo">
                <span>Ejercicio (campaña)</span>
                <select name="anio" id="anio-liquidacion" required>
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

            <div class="pool-campana" id="pool-campana" data-pools="<?= esc(json_encode($poolsPorAnio, JSON_UNESCAPED_UNICODE)) ?>">
                <p class="pool-campana-titulo">Aceituna de la campaña <span id="pool-anio"><?= (int) $anioForm ?></span></p>
                <div class="pool-cifras">
                    <div>
                        <span>En cosecha</span>
                        <strong id="pool-cosecha"><?= esc(formatearKg($kilosPool)) ?></strong>
                    </div>
                    <div>
                        <span>Ya liquidados</span>
                        <strong id="pool-liquidados"><?= esc(formatearKg($kilosVendidos)) ?></strong>
                    </div>
                    <div class="pool-disponible">
                        <span>Disponibles</span>
                        <strong id="pool-disponibles"><?= esc(formatearKg($kilosDisponibles)) ?></strong>
                    </div>
                </div>
                <p class="pool-nota" id="pool-nota">
                    <?= $kilosPool > 0
                        ? 'Los kilos que escribas abajo se restan de lo disponible.'
                        : 'En las fincas marcadas no hay cosecha registrada para este año.' ?>
                </p>
            </div>

            <label class="campo">
                <span>Kilos de esta liquidación</span>
                <input type="text" name="kilos" inputmode="decimal"
                    value="<?= esc($formulario['kilos']) ?>"
                    placeholder="Opcional. Ej. 200">
                <small class="ayuda-estadistica">Si lo dejas vacío, solo se reparte el dinero, sin descontar kilos.</small>
            </label>

            <fieldset class="campo modos-precio">
                <legend>Qué te han dicho al pagar</legend>
                <div class="modos-precio-opciones">
                    <label class="modo-precio">
                        <input type="radio" name="modo_precio" value="kg"
                            <?= $formulario['modoPrecio'] === 'kg' ? 'checked' : '' ?>>
                        <span>Precio por kilo</span>
                        <small>Lo que pagan por cada kg</small>
                    </label>
                    <label class="modo-precio">
                        <input type="radio" name="modo_precio" value="total"
                            <?= $formulario['modoPrecio'] === 'total' ? 'checked' : '' ?>>
                        <span>Importe total</span>
                        <small>El dinero del conjunto</small>
                    </label>
                </div>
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

        <?php if (count($cobros) === 0 && count($ventas) === 0): ?>
            <p class="ayuda-estadistica">Aún no hay liquidaciones registradas.</p>
        <?php elseif (count($cobros) > 0): ?>
            <?php
            listaAgrupadaPorFecha(
                $cobros,
                static fn (array $cobro): string => (string) $cobro['fecha'],
                static function (array $cobro): void {
                    $kg = $cobro['kilos'] ?? null;
                    $importe = ingresoDeLiquidacion($cobro);
                    $esParte = !empty($cobro['esParteComun']);
                    ?>
                    <li>
                        <div>
                            <strong>
                                <?php if ($kg !== null && $kg > 0): ?>
                                    <?= esc(formatearKg((float) $kg)) ?> ·
                                <?php endif; ?>
                                <?= esc(formatearEuro($importe)) ?>
                            </strong>
                            <p class="ayuda-estadistica">
                                <?= esc(formatearFecha((string) $cobro['fecha'])) ?>
                                <?php if (idOlivarEnVista() === null && !empty($cobro['olivarNombre'])): ?>
                                    · <?= esc((string) $cobro['olivarNombre']) ?>
                                <?php endif; ?>
                                <?php if ($esParte): ?>
                                    · liquidación conjunta
                                <?php endif; ?>
                            </p>
                            <?php if (!empty($cobro['notas'])): ?>
                                <p class="ayuda-estadistica"><?= esc((string) $cobro['notas']) ?></p>
                            <?php endif; ?>
                        </div>
                        <div>
                            <span class="importe-positivo"><?= esc(formatearEuro($importe)) ?></span>
                            <?php if ($esParte && !empty($cobro['liquidacionComunId'])): ?>
                                <div>
                                    <a href="<?= esc(url('liquidaciones_comunes', ['editar' => $cobro['liquidacionComunId']])) ?>" class="enlace-accion">Editar</a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </li>
                    <?php
                },
                'liquidación',
                'liquidaciones',
                static fn (array $cobro): float => ingresoDeLiquidacion($cobro),
                'importe-positivo',
            );
            ?>
        <?php else: ?>
            <?php
            listaAgrupadaPorFecha(
                $ventas,
                static fn (array $venta): string => (string) $venta['fecha'],
                static function (array $venta) use ($planBasico, $nombresOlivar): void {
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
                    <?php
                },
                'liquidación',
                'liquidaciones',
                static fn (array $venta): float => ingresoDeLiquidacion($venta),
                'importe-positivo',
            );
            ?>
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
        document.querySelectorAll('.modo-precio').forEach(function (etiqueta) {
            const input = etiqueta.querySelector('input');
            etiqueta.classList.toggle('activo', input && input.checked);
        });
    }
    radios.forEach(function (r) { r.addEventListener('change', actualizar); });
    actualizar();

    const anioSelect = document.getElementById('anio-liquidacion');
    const pool = document.getElementById('pool-campana');
    if (anioSelect && pool) {
        const datos = JSON.parse(pool.getAttribute('data-pools') || '{}');
        function kg(n) {
            const entero = Math.round(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            return entero + ' kg';
        }
        function pintar() {
            const fila = datos[anioSelect.value];
            if (!fila) return;
            document.getElementById('pool-anio').textContent = anioSelect.value;
            document.getElementById('pool-cosecha').textContent = kg(fila.cosecha);
            document.getElementById('pool-liquidados').textContent = kg(fila.liquidados);
            document.getElementById('pool-disponibles').textContent = kg(fila.disponibles);
            document.getElementById('pool-nota').textContent = fila.cosecha > 0
                ? 'Los kilos que escribas abajo se restan de lo disponible.'
                : 'En las fincas marcadas no hay cosecha registrada para este año.';
        }
        anioSelect.addEventListener('change', pintar);
    }
})();
</script>
<?php endif; ?>

<?php cerrarPagina(); ?>

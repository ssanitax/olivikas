<?php

$usuarioId = (string) $_SESSION['usuario_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    $explotacionId = (string) ($_POST['explotacion_id'] ?? '');

    try {
        if ($explotacionId === '' || !usuarioTieneAccesoOlivar($usuarioId, $explotacionId)) {
            throw new RuntimeException('Olivar no válido.');
        }
        exigirPuedeEditarOlivares($usuarioId, [$explotacionId]);

        if ($accion === 'borrar') {
            borrarValorCatastral((string) ($_POST['id'] ?? ''), $explotacionId);
            ponerMensaje('ok', 'Valor catastral borrado.');
            redirigir(url('catastro'));
        }

        $anio = (int) ($_POST['anio'] ?? 0);
        $valor = (float) ($_POST['valor'] ?? 0);
        $notas = trim((string) ($_POST['notas'] ?? ''));

        if ($anio < 2000 || $valor <= 0) {
            throw new RuntimeException('Año y valor catastral son obligatorios.');
        }

        $registro = [
            'anio' => $anio,
            'valor' => $valor,
            'notas' => $notas !== '' ? $notas : null,
        ];

        if ($accion === 'guardar' && !empty($_POST['id'])) {
            $registro['id'] = (string) $_POST['id'];
            if (!actualizarValorCatastral($registro, $explotacionId)) {
                throw new RuntimeException('Registro no encontrado.');
            }
            ponerMensaje('ok', 'Valor catastral actualizado.');
        } else {
            $registro['id'] = generarId();
            añadirValorCatastral($registro, $explotacionId);
            ponerMensaje('ok', 'Valor catastral añadido.');
        }

        redirigir(url('catastro'));
    } catch (Throwable $e) {
        ponerMensaje('error', $e->getMessage());
        $params = ['olivar' => $explotacionId];
        if (!empty($_POST['id'])) {
            $params['editar'] = (string) $_POST['id'];
        }
        redirigir(url('catastro', $params));
    }
}

$olivaresCatastro = olivaresDatosCatastro($usuarioId);
$olivarVista = idOlivarEnVista();
if ($olivarVista !== null) {
    $olivaresCatastro = array_values(array_filter(
        $olivaresCatastro,
        static fn (array $dato): bool => (string) $dato['id'] === $olivarVista,
    ));
}
$resumenGlobal = resumenCatastroTodosOlivares($usuarioId);

$editandoOlivarId = (string) ($_GET['olivar'] ?? '');
$editando = null;
if (!empty($_GET['editar']) && $editandoOlivarId !== '') {
    if (usuarioTieneAccesoOlivar($usuarioId, $editandoOlivarId)) {
        $editando = buscarValorCatastralEnOlivar($editandoOlivarId, (string) $_GET['editar']);
    }
}

$puntosTotal = array_map(
    fn (array $fila) => ['etiqueta' => (string) $fila['anio'], 'valor' => $fila['total']],
    $resumenGlobal['porAnio'],
);
if ($olivarVista !== null && isset($olivaresCatastro[0])) {
    $puntosTotal = $olivaresCatastro[0]['puntos'];
    $resumenGlobal['seriesPorOlivar'] = array_values(array_filter(
        $resumenGlobal['seriesPorOlivar'] ?? [],
        static fn (array $serie): bool => ($serie['id'] ?? null) === $olivarVista || ($serie['nombre'] ?? '') === etiquetaOlivarLista($olivaresCatastro[0]['nombre'], $olivaresCatastro[0]['mote'] ?? null),
    ));
}
$hayGraficas = count($puntosTotal) > 0
    || count(array_filter($olivaresCatastro, fn (array $o) => count($o['puntos']) > 0)) > 0;

iniciarPagina('Catastro', 'catastro');
cabeceraPagina(
    'Valor catastral',
    $olivarVista !== null
        ? 'Valor catastral de este olivar.'
        : 'Todos tus olivares a la vez: valor completo de cada finca (100 %) y la suma total.',
);
?>

<?php if (count($olivaresCatastro) === 0): ?>
    <section class="tarjeta vacio">
        <p><strong>Aún no tienes olivares asignados</strong></p>
        <p>El administrador debe darte acceso a un olivar para registrar valores catastrales.</p>
    </section>
<?php else: ?>

<div class="rejilla-estadisticas">
    <?php foreach ($olivaresCatastro as $datoOlivar): ?>
        <?php
        tarjetaEstadistica(
            etiquetaOlivarLista($datoOlivar['nombre'], $datoOlivar['mote'] ?? null),
            $datoOlivar['ultimo'] !== null
                ? formatearEuro((float) $datoOlivar['ultimo']['valor'])
                : '—',
            $datoOlivar['ultimo'] !== null
                ? 'Año ' . (int) $datoOlivar['ultimo']['anio'] . ' · 100 %'
                : 'Sin datos',
            'tierra',
        );
        ?>
    <?php endforeach; ?>
    <?php if ($olivarVista === null):
    tarjetaEstadistica(
        'Suma total',
        $resumenGlobal['totalActual'] > 0
            ? formatearEuro($resumenGlobal['totalActual'])
            : '—',
        'Suma del último valor de cada olivar',
        'tierra',
    );
    endif; ?>
</div>

<?php if ($hayGraficas): ?>
    <section class="tarjeta seccion-graficas-catastro">
        <div class="cabecera-tarjeta">
            <h2 class="titulo-tarjeta">Gráficas</h2>
            <p class="ayuda-estadistica">Evolución por años. Con dos o más ejercicios verás la línea; con uno solo, el punto.</p>
        </div>
        <div class="rejilla-graficas-catastro">
            <?php foreach ($olivaresCatastro as $datoOlivar): ?>
                <?php if (count($datoOlivar['puntos']) > 0): ?>
                    <?php bloqueGraficaCatastro(
                        etiquetaOlivarLista($datoOlivar['nombre'], $datoOlivar['mote'] ?? null),
                        $datoOlivar['puntos'],
                        '#556339',
                        'Valor catastral (100 %).',
                    ); ?>
                <?php endif; ?>
            <?php endforeach; ?>
            <?php if (count($puntosTotal) > 0): ?>
                <?php bloqueGraficaCatastro(
                    'Total — todos tus olivares',
                    $puntosTotal,
                    '#6d4828',
                    'Suma del valor completo de cada olivar.',
                ); ?>
            <?php endif; ?>
            <?php if (count($resumenGlobal['seriesPorOlivar']) > 1): ?>
                <div class="bloque-grafica-catastro bloque-grafica-catastro--ancha">
                    <h3 class="titulo-grafica-catastro">Comparativa por olivar</h3>
                    <?= svgGraficaLinealMultiserie($resumenGlobal['seriesPorOlivar']) ?>
                    <?= avisoGraficaCatastro(count($puntosTotal)) ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>

<?php
$olivarFormularioId = $editando !== null
    ? $editandoOlivarId
    : ($editandoOlivarId !== '' ? $editandoOlivarId : ($olivaresCatastro[0]['id'] ?? ''));
$formulario = [
    'anio' => $editando !== null ? (string) $editando['anio'] : (string) (int) date('Y'),
    'valor' => $editando !== null ? (string) $editando['valor'] : '',
    'notas' => ($editando !== null ? ($editando['notas'] ?? '') : ''),
];
$nombreOlivarEditando = '';
foreach ($olivaresCatastro as $datoOlivar) {
    if ($datoOlivar['id'] === $editandoOlivarId) {
        $nombreOlivarEditando = etiquetaOlivarLista($datoOlivar['nombre'], $datoOlivar['mote'] ?? null);
        break;
    }
}
?>
<section class="tarjeta tarjeta-nuevo-catastro" id="nuevo-valor-catastro">
    <h2 class="titulo-tarjeta"><?= $editando !== null ? 'Editar valor' : 'Nuevo valor anual' ?></h2>
    <form method="post" action="<?= esc(url('catastro')) ?>">
        <input type="hidden" name="accion" value="guardar">
        <?php if ($editando !== null): ?>
            <input type="hidden" name="id" value="<?= esc($editando['id']) ?>">
            <input type="hidden" name="explotacion_id" value="<?= esc($editandoOlivarId) ?>">
            <p class="ayuda-estadistica" style="margin-bottom:1rem">
                Olivar: <strong><?= esc($nombreOlivarEditando) ?></strong>
            </p>
        <?php else: ?>
            <label class="campo">
                <span>Olivar</span>
                <select name="explotacion_id" required>
                    <?php foreach ($olivaresCatastro as $datoOlivar): ?>
                        <option value="<?= esc($datoOlivar['id']) ?>"
                            <?= $olivarFormularioId === $datoOlivar['id'] ? 'selected' : '' ?>>
                            <?= esc(etiquetaOlivarLista($datoOlivar['nombre'], $datoOlivar['mote'] ?? null)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
        <?php endif; ?>

        <div class="rejilla-campos">
            <label class="campo">
                <span>Año</span>
                <input type="number" name="anio" min="2000" max="2100" required
                    value="<?= esc($formulario['anio']) ?>">
            </label>
            <label class="campo">
                <span>Valor catastral (100 %)</span>
                <input type="number" name="valor" min="0.01" step="0.01" required
                    value="<?= esc($formulario['valor']) ?>">
            </label>
        </div>

        <label class="campo">
            <span>Notas (opcional)</span>
            <textarea name="notas" rows="2" placeholder="Ej. Revisión catastral…"><?= esc($formulario['notas']) ?></textarea>
        </label>

        <div class="fila-botones">
            <button type="submit" class="boton boton-primario">
                <?= $editando !== null ? 'Guardar cambios' : 'Añadir valor' ?>
            </button>
            <?php if ($editando !== null): ?>
                <a href="<?= esc(url('catastro')) ?>" class="boton boton-secundario">Cancelar</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<?php foreach ($olivaresCatastro as $datoOlivar): ?>
    <section class="tarjeta item-olivar-catastro" id="olivar-<?= esc($datoOlivar['id']) ?>">
        <div class="cabecera-tarjeta">
            <h2 class="titulo-tarjeta"><?php mostrarNombreOlivar($datoOlivar['nombre'], $datoOlivar['mote'] ?? null); ?></h2>
            <?php if ($datoOlivar['referenciaCatastral'] !== null): ?>
                <p class="ayuda-estadistica">
                    Ref. catastral: <code class="ref-catastral"><?= esc($datoOlivar['referenciaCatastral']) ?></code>
                </p>
            <?php endif; ?>
        </div>

        <?php if (count($datoOlivar['evolucion']) === 0): ?>
            <p class="ayuda-estadistica">Sin valores aún.</p>
        <?php else: ?>
            <div class="tabla-contenedor" style="margin-top:1rem">
                <table class="tabla">
                    <thead>
                        <tr>
                            <th>Año</th>
                            <th>Valor (100 %)</th>
                            <th>Vs año anterior</th>
                            <th>Notas</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_reverse($datoOlivar['evolucion']) as $fila): ?>
                            <?php
                            $tonoVar = $fila['variacion'] === null
                                ? ''
                                : ($fila['variacion'] >= 0 ? 'importe-positivo' : 'importe-negativo');
                            ?>
                            <tr>
                                <td><strong><?= (int) $fila['anio'] ?></strong></td>
                                <td><?= esc(formatearEuro($fila['valor'])) ?></td>
                                <td class="<?= esc($tonoVar) ?>">
                                    <?= esc(formatearVariacionCatastro($fila['variacion'], $fila['variacionPct'])) ?>
                                </td>
                                <td class="texto-tierra"><?= !empty($fila['notas']) ? esc($fila['notas']) : '—' ?></td>
                                <td>
                                    <a href="<?= esc(url('catastro', ['editar' => $fila['id'], 'olivar' => $datoOlivar['id']])) ?>#nuevo-valor-catastro" class="enlace-accion">Editar</a>
                                    <form method="post" action="<?= esc(url('catastro')) ?>" style="display:inline" onsubmit="return confirm('¿Borrar este valor?')">
                                        <input type="hidden" name="accion" value="borrar">
                                        <input type="hidden" name="explotacion_id" value="<?= esc($datoOlivar['id']) ?>">
                                        <input type="hidden" name="id" value="<?= esc($fila['id']) ?>">
                                        <button type="submit" class="enlace-accion enlace-borrar">Borrar</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
<?php endforeach; ?>

<?php if (count($resumenGlobal['porAnio']) > 0): ?>
    <section class="tarjeta" style="margin-top:1.5rem">
        <div class="cabecera-tarjeta">
            <h2 class="titulo-tarjeta">Total — todos tus olivares</h2>
            <p class="ayuda-estadistica">Suma del valor catastral (100 %) de cada finca por año.</p>
        </div>

        <div class="tabla-contenedor" style="margin-top:1rem">
            <table class="tabla">
                <thead>
                    <tr>
                        <th>Año</th>
                        <th>Total</th>
                        <th>Vs año anterior</th>
                        <?php if ($resumenGlobal['numOlivares'] > 1): ?>
                            <?php foreach ($resumenGlobal['olivares'] as $olivar): ?>
                                <th><?= esc($olivar['nombre']) ?></th>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (array_reverse($resumenGlobal['porAnio']) as $fila): ?>
                        <?php
                        $tonoVar = $fila['variacion'] === null
                            ? ''
                            : ($fila['variacion'] >= 0 ? 'importe-positivo' : 'importe-negativo');
                        $valoresPorOlivar = [];
                        foreach ($fila['desglose'] as $parte) {
                            $valoresPorOlivar[$parte['id']] = $parte['valor'];
                        }
                        ?>
                        <tr>
                            <td><strong><?= (int) $fila['anio'] ?></strong></td>
                            <td>
                                <?= esc(formatearEuro($fila['total'])) ?>
                                <?php if ($resumenGlobal['numOlivares'] > 1 && $fila['numOlivares'] < $resumenGlobal['numOlivares']): ?>
                                    <br><small class="texto-tierra"><?= (int) $fila['numOlivares'] ?> de <?= (int) $resumenGlobal['numOlivares'] ?> olivares</small>
                                <?php endif; ?>
                            </td>
                            <td class="<?= esc($tonoVar) ?>">
                                <?= esc(formatearVariacionCatastro($fila['variacion'], $fila['variacionPct'])) ?>
                            </td>
                            <?php if ($resumenGlobal['numOlivares'] > 1): ?>
                                <?php foreach ($resumenGlobal['olivares'] as $olivar): ?>
                                    <td class="texto-tierra">
                                        <?= isset($valoresPorOlivar[$olivar['id']])
                                            ? esc(formatearEuro($valoresPorOlivar[$olivar['id']]))
                                            : '—' ?>
                                    </td>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>

<?php endif; ?>

<?php cerrarPagina(); ?>

<?php

$explotacionId = idExplotacionActiva();
$miembros = miembrosDeExplotacion($explotacionId);
$usuarioId = (string) $_SESSION['usuario_id'];
$participacionUsuario = participacionEnOlivar($usuarioId, $explotacionId);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    try {
        if ($accion === 'borrar') {
            borrarValorCatastral((string) ($_POST['id'] ?? ''));
            ponerMensaje('ok', 'Valor catastral borrado.');
            redirigir(url('catastro'));
        }

        $anio = (int) ($_POST['anio'] ?? 0);
        $valor = (float) ($_POST['valor'] ?? 0);
        $notas = trim((string) ($_POST['notas'] ?? ''));

        if ($anio < 2000 || $valor <= 0) {
            throw new RuntimeException('Año y valor total de la finca son obligatorios.');
        }

        $registro = [
            'anio' => $anio,
            'valor' => $valor,
            'notas' => $notas !== '' ? $notas : null,
            'partes' => partesValorCatastralDesdePost(
                is_array($_POST['valor_persona'] ?? null) ? $_POST['valor_persona'] : [],
                $miembros,
                $valor,
            ),
        ];

        if ($accion === 'guardar' && !empty($_POST['id'])) {
            $registro['id'] = (string) $_POST['id'];
            if (!actualizarValorCatastral($registro)) {
                throw new RuntimeException('Registro no encontrado.');
            }
            ponerMensaje('ok', 'Valor catastral actualizado.');
        } else {
            $registro['id'] = generarId();
            añadirValorCatastral($registro);
            ponerMensaje('ok', 'Valor catastral añadido.');
        }

        redirigir(url('catastro'));
    } catch (Throwable $e) {
        ponerMensaje('error', $e->getMessage());
        redirigir(!empty($_POST['id']) ? url('catastro', ['editar' => (string) $_POST['id']]) : url('catastro'));
    }
}

$almacen = leerAlmacen();
$olivarActivo = explotacionActiva();
$valores = $almacen['valoresCatastrales'];
$editando = null;

if (!empty($_GET['editar'])) {
    $editando = buscarValorCatastral((string) $_GET['editar'], $almacen);
}

$valorTotalForm = $editando !== null ? (float) $editando['valor'] : 0.0;
$formulario = [
    'anio' => $editando !== null ? (string) $editando['anio'] : (string) (int) date('Y'),
    'valor' => $editando !== null ? (string) $editando['valor'] : '',
    'notas' => ($editando !== null ? ($editando['notas'] ?? '') : ''),
];

$evolucionOlivar = evolucionCatastroPorAnio($valores);
$ultimoOlivar = ultimoValorCatastral($almacen);
$personalOlivar = valorCatastralPersonalUltimo($almacen, $usuarioId, $participacionUsuario);
$resumenGlobal = resumenCatastroTodosOlivares($usuarioId);

$puntosOlivar = array_map(
    fn (array $fila) => ['etiqueta' => (string) $fila['anio'], 'valor' => $fila['valor']],
    $evolucionOlivar,
);
$puntosTotal = array_map(
    fn (array $fila) => ['etiqueta' => (string) $fila['anio'], 'valor' => $fila['total']],
    $resumenGlobal['porAnio'],
);
$puntosPersonal = puntosCatastroPersonalUsuario(
    $evolucionOlivar,
    $almacen,
    $usuarioId,
    $participacionUsuario,
);
$seriesDueños = seriesCatastroPorDueños($evolucionOlivar, $miembros, $almacen);
$hayGraficas = count($puntosOlivar) > 0
    || count($puntosPersonal) > 0
    || count($puntosTotal) > 0;

iniciarPagina('Catastro', 'catastro');
cabeceraPagina(
    'Valor catastral',
    'El valor del olivar es el 100 % de la finca (no se divide como ingresos o gastos). Puedes indicar el valor de cada dueño.',
);
?>
<?php if ($olivarActivo !== null && !empty($olivarActivo['referencia_catastral'])): ?>
    <p class="ayuda-estadistica" style="margin-top:-1rem;margin-bottom:1rem">
        Referencia catastral:
        <code class="ref-catastral"><?= esc($olivarActivo['referencia_catastral']) ?></code>
    </p>
<?php endif; ?>

<div class="rejilla-estadisticas">
    <?php
    tarjetaEstadistica(
        'Finca (100 %)',
        $ultimoOlivar !== null
            ? formatearEuro((float) $ultimoOlivar['valor'])
            : '—',
        $ultimoOlivar !== null ? 'Año ' . (int) $ultimoOlivar['anio'] . ' · este olivar' : 'Sin datos aún',
        'tierra',
    );
    tarjetaEstadistica(
        'Tu valor en este olivar',
        $personalOlivar !== null
            ? formatearEuro($personalOlivar['valor'])
            : '—',
        $personalOlivar !== null
            ? 'Año ' . (int) $personalOlivar['anio'] . ' · según tu ' . (int) $participacionUsuario . ' % o valor indicado'
            : 'Sin datos aún',
        'tierra',
    );
    tarjetaEstadistica(
        'Suma fincas (100 %)',
        $resumenGlobal['totalActual'] > 0
            ? formatearEuro($resumenGlobal['totalActual'])
            : '—',
        'Total catastral de tus olivares (valor completo de cada finca)',
        'tierra',
    );
    tarjetaEstadistica(
        'Tu suma personal',
        $resumenGlobal['totalPersonalActual'] > 0
            ? formatearEuro($resumenGlobal['totalPersonalActual'])
            : '—',
        'Tu parte en cada olivar (valores indicados o según %)',
        'tierra',
    );
    ?>
</div>

<?php if ($hayGraficas): ?>
    <section class="tarjeta seccion-graficas-catastro">
        <div class="cabecera-tarjeta">
            <h3 class="titulo-tarjeta">Gráficas</h3>
            <p class="ayuda-estadistica">Evolución por años. Con dos o más ejercicios verás la línea; con uno solo, el punto.</p>
        </div>
        <div class="rejilla-graficas-catastro">
            <?php if (count($puntosOlivar) > 0): ?>
                <?php bloqueGraficaCatastro(
                    'Finca — 100 %',
                    $puntosOlivar,
                    '#556339',
                    'Valor catastral total de este olivar.',
                ); ?>
            <?php endif; ?>
            <?php if (count($puntosPersonal) > 0): ?>
                <?php bloqueGraficaCatastro(
                    'Tu valor en este olivar',
                    $puntosPersonal,
                    '#6d4828',
                    'Tu parte (valor indicado o según tu %).',
                ); ?>
            <?php endif; ?>
            <?php if (count($seriesDueños) > 1): ?>
                <div class="bloque-grafica-catastro bloque-grafica-catastro--ancha">
                    <h4 class="titulo-grafica-catastro">Por dueño — este olivar</h4>
                    <p class="ayuda-estadistica">Comparativa del valor de cada persona en este olivar.</p>
                    <?= svgGraficaLinealMultiserie($seriesDueños) ?>
                    <?= avisoGraficaCatastro(count($puntosOlivar)) ?>
                </div>
            <?php endif; ?>
            <?php if (count($puntosTotal) > 0): ?>
                <?php bloqueGraficaCatastro(
                    'Suma de tus fincas (100 %)',
                    $puntosTotal,
                    '#434d2e',
                    'Suma del valor completo de cada olivar tuyo.',
                ); ?>
            <?php endif; ?>
            <?php if (count($resumenGlobal['seriesPorOlivar']) > 1): ?>
                <div class="bloque-grafica-catastro bloque-grafica-catastro--ancha">
                    <h4 class="titulo-grafica-catastro">Por olivar — 100 %</h4>
                    <p class="ayuda-estadistica">Cada línea es un olivar distinto.</p>
                    <?= svgGraficaLinealMultiserie($resumenGlobal['seriesPorOlivar']) ?>
                    <?= avisoGraficaCatastro(count($puntosTotal)) ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>

<div class="rejilla-dos-columnas">
    <section class="tarjeta">
        <h3 class="titulo-tarjeta"><?= $editando ? 'Editar valor' : 'Nuevo valor anual' ?></h3>
        <form method="post" action="<?= esc(url('catastro')) ?>">
            <input type="hidden" name="accion" value="guardar">
            <?php if ($editando): ?>
                <input type="hidden" name="id" value="<?= esc($editando['id']) ?>">
            <?php endif; ?>

            <div class="rejilla-campos">
                <label class="campo">
                    <span>Año</span>
                    <input type="number" name="anio" min="2000" max="2100" required
                        value="<?= esc($formulario['anio']) ?>">
                </label>
                <label class="campo">
                    <span>Valor total de la finca (100 %)</span>
                    <input type="number" name="valor" min="0.01" step="0.01" required
                        value="<?= esc($formulario['valor']) ?>">
                </label>
            </div>

            <?php if (count($miembros) > 0): ?>
                <fieldset class="campo bloque-partes-catastro">
                    <legend class="bloque-checkboxes-titulo">Valor por dueño</legend>
                    <p class="bloque-checkboxes-ayuda">
                        Opcional: indica el valor de cada persona. Si lo dejas vacío, se calcula según su % en el olivar.
                    </p>
                    <?php foreach ($miembros as $miembro):
                        $valorGuardado = '';
                        if ($editando !== null) {
                            foreach ($editando['partes'] ?? [] as $parte) {
                                if (($parte['usuarioId'] ?? '') === $miembro['id']) {
                                    $valorGuardado = (string) $parte['valor'];
                                    break;
                                }
                            }
                        }
                        $sugerido = parteCorrespondiente(
                            $valorTotalForm > 0 ? $valorTotalForm : (float) ($formulario['valor'] ?: 0),
                            (float) $miembro['participacion'],
                        );
                    ?>
                        <label class="campo fila-parte-catastro">
                            <span>
                                <?= esc($miembro['nombre']) ?>
                                <span class="texto-tierra">(<?= (int) $miembro['participacion'] ?> %)</span>
                            </span>
                            <input type="number" name="valor_persona[<?= esc($miembro['id']) ?>]"
                                min="0.01" step="0.01"
                                value="<?= esc($valorGuardado) ?>"
                                placeholder="<?= $sugerido > 0 ? esc((string) round($sugerido, 2)) : 'Según %' ?>">
                        </label>
                    <?php endforeach; ?>
                </fieldset>
            <?php endif; ?>

            <label class="campo">
                <span>Notas (opcional)</span>
                <textarea name="notas" rows="3" placeholder="Ej. Revisión catastral…"><?= esc($formulario['notas']) ?></textarea>
            </label>

            <div class="fila-botones">
                <button type="submit" class="boton boton-primario">
                    <?= $editando ? 'Guardar cambios' : 'Añadir valor' ?>
                </button>
                <?php if ($editando): ?>
                    <a href="<?= esc(url('catastro')) ?>" class="boton boton-secundario">Cancelar</a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <section class="tarjeta">
        <h3 class="titulo-tarjeta">Registros de este olivar</h3>

        <?php if (count($valores) === 0): ?>
            <p class="ayuda-estadistica">Aún no hay valores. Añade el del año en curso o años anteriores.</p>
        <?php else: ?>
            <ul class="lista-registros">
                <?php foreach ($valores as $registro): ?>
                    <li>
                        <div>
                            <strong style="font-size:1.25rem"><?= (int) $registro['anio'] ?></strong>
                            <p class="importe-positivo" style="font-size:1.1rem;margin:0.25rem 0">
                                <?= esc(formatearEuro((float) $registro['valor'])) ?>
                                <span class="texto-tierra"> · 100 % finca</span>
                            </p>
                            <?php if (count($miembros) > 0): ?>
                                <p class="ayuda-estadistica">
                                    <?php
                                    $partesTexto = [];
                                    foreach ($miembros as $miembro) {
                                        $partesTexto[] = $miembro['nombre'] . ': '
                                            . formatearEuro(valorCatastralParteEnRegistro(
                                                $registro,
                                                (string) $miembro['id'],
                                                (float) $miembro['participacion'],
                                            ));
                                    }
                                    echo esc(implode(' · ', $partesTexto));
                                    ?>
                                </p>
                            <?php endif; ?>
                            <?php if (!empty($registro['notas'])): ?>
                                <p class="ayuda-estadistica"><?= esc($registro['notas']) ?></p>
                            <?php endif; ?>
                        </div>
                        <div>
                            <a href="<?= esc(url('catastro', ['editar' => $registro['id']])) ?>" class="enlace-accion">Editar</a>
                            <form method="post" action="<?= esc(url('catastro')) ?>" style="display:inline" onsubmit="return confirm('¿Borrar este valor catastral?')">
                                <input type="hidden" name="accion" value="borrar">
                                <input type="hidden" name="id" value="<?= esc($registro['id']) ?>">
                                <button type="submit" class="enlace-accion enlace-borrar">Borrar</button>
                            </form>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<?php if (count($evolucionOlivar) > 0): ?>
    <section class="tarjeta" style="margin-top:1.5rem">
        <div class="cabecera-tarjeta">
            <h3 class="titulo-tarjeta">Este olivar — comparativa por años</h3>
            <p class="ayuda-estadistica">Tabla del valor total de la finca (100 %). Las gráficas están arriba.</p>
        </div>

        <div class="tabla-contenedor" style="margin-top:1rem">
            <table class="tabla">
                <thead>
                    <tr>
                        <th>Año</th>
                        <th>Total finca (100 %)</th>
                        <?php foreach ($miembros as $miembro): ?>
                            <th><?= esc($miembro['nombre']) ?></th>
                        <?php endforeach; ?>
                        <th>Vs año anterior</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($evolucionOlivar as $fila):
                        $registroCompleto = buscarValorCatastral($fila['id'], $almacen) ?? $fila;
                        $tonoVar = $fila['variacion'] === null
                            ? ''
                            : ($fila['variacion'] >= 0 ? 'importe-positivo' : 'importe-negativo');
                    ?>
                        <tr>
                            <td><strong><?= (int) $fila['anio'] ?></strong></td>
                            <td><?= esc(formatearEuro($fila['valor'])) ?></td>
                            <?php foreach ($miembros as $miembro): ?>
                                <td class="texto-tierra">
                                    <?= esc(formatearEuro(valorCatastralParteEnRegistro(
                                        $registroCompleto,
                                        (string) $miembro['id'],
                                        (float) $miembro['participacion'],
                                    ))) ?>
                                </td>
                            <?php endforeach; ?>
                            <td class="<?= esc($tonoVar) ?>">
                                <?= esc(formatearVariacionCatastro($fila['variacion'], $fila['variacionPct'])) ?>
                            </td>
                            <td>
                                <a href="<?= esc(url('catastro', ['editar' => $fila['id']])) ?>" class="enlace-accion">Editar</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>

<?php if (count($resumenGlobal['porAnio']) > 0): ?>
    <section class="tarjeta" style="margin-top:1.5rem">
        <div class="cabecera-tarjeta">
            <h3 class="titulo-tarjeta">Suma de todos tus olivares</h3>
            <p class="ayuda-estadistica">
                Suma del valor catastral completo (100 %) de cada finca. Tu suma personal está arriba en las tarjetas.
            </p>
        </div>

        <div class="tabla-contenedor" style="margin-top:1rem">
            <table class="tabla">
                <thead>
                    <tr>
                        <th>Año</th>
                        <th>Total fincas</th>
                        <th>Vs año anterior</th>
                        <?php if ($resumenGlobal['numOlivares'] > 1): ?>
                            <?php foreach ($resumenGlobal['olivares'] as $olivar): ?>
                                <th><?= esc($olivar['nombre']) ?></th>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($resumenGlobal['porAnio'] as $fila): ?>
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

<?php cerrarPagina(); ?>

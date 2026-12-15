<?php

$usuarioId = (string) $_SESSION['usuario_id'];
$soloMiParte = esVistaMiParte();
$olivarVista = idOlivarEnVista();
$pedido = (string) ($_GET['tipo'] ?? 'gastos');
$esGeneral = $pedido === 'general';
$esPivot = $pedido === 'pivot';
$tipo = $esGeneral || $esPivot || isset(tiposInforme()[$pedido]) ? $pedido : 'gastos';
$anioGet = trim((string) ($_GET['anio'] ?? ''));
$anio = $anioGet === '' ? null : (int) $anioGet;
$busqueda = trim((string) ($_GET['q'] ?? ''));
$orden = (string) ($_GET['orden'] ?? '');
$dir = (string) ($_GET['dir'] ?? 'desc');
$informe = null;
$bloquesGenerales = [];
$pivotGastos = null;
$pivotCosechas = null;
if ($esPivot) {
    $anios = [];
    $pivotGastos = tablaDinamica(filasInforme('gastos', $usuarioId, $soloMiParte), 'categoria', 'importe');
    $pivotCosechas = tablaDinamica(filasInforme('cosechas', $usuarioId, $soloMiParte), 'olivar', 'kilos');
} elseif ($esGeneral) {
    $aniosMapa = [];
    foreach (tiposInforme() as $claveTipo => $etiquetaTipo) {
        foreach (aniosInforme($claveTipo, $usuarioId, $soloMiParte) as $anioTipo) {
            $aniosMapa[$anioTipo] = $anioTipo;
        }
        $bloquesGenerales[] = [
            'clave' => $claveTipo,
            'etiqueta' => $etiquetaTipo,
            'frecuencia' => $claveTipo === 'gastos' ? 'categoria' : 'olivar',
            'informe' => informeUsuario($claveTipo, $usuarioId, $soloMiParte, $anio, $busqueda, '', 'desc'),
        ];
    }
    $anios = array_values($aniosMapa);
    rsort($anios, SORT_NUMERIC);
} else {
    $informe = informeUsuario($tipo, $usuarioId, $soloMiParte, $anio, $busqueda, $orden, $dir);
    $formato = (string) ($_GET['formato'] ?? '');
    $nombreBase = 'olivikas-' . $tipo . ($anio !== null ? '-' . $anio : '');
    if ($formato === 'csv') {
        emitirCsv($nombreBase . '.csv', $informe['columnas'], $informe['filas']);
    }
    if ($formato === 'html') {
        emitirDescarga(
            $nombreBase . '.html',
            'text/html; charset=UTF-8',
            contenidoHtmlInforme(tiposInforme()[$tipo], $informe['columnas'], $informe['filas'], $informe['totales'], $informe['promedios']),
        );
    }
    if ($formato === 'md') {
        emitirDescarga(
            $nombreBase . '.md',
            'text/markdown; charset=UTF-8',
            contenidoMarkdownInforme(tiposInforme()[$tipo], $informe['columnas'], $informe['filas'], $informe['totales'], $informe['promedios']),
        );
    }
    $anios = aniosInforme($tipo, $usuarioId, $soloMiParte);
}
$paramsBase = [
    'tipo' => $tipo,
    'vista' => vistaBalanceActiva(),
];
if ($anio !== null) {
    $paramsBase['anio'] = (string) $anio;
}
if ($busqueda !== '') {
    $paramsBase['q'] = $busqueda;
}

$negocio = informeDeNegocio($usuarioId, idOlivarEnVista());
$anioFoco = $anio;
if (($anioFoco === null || $anioFoco <= 0) && $negocio['anios'] !== []) {
    $anioFoco = (int) $negocio['anios'][0]['anio'];
}
$campana = null;
foreach ($negocio['anios'] as $filaCampana) {
    if ((int) $filaCampana['anio'] === (int) $anioFoco) {
        $campana = $filaCampana;
        break;
    }
}

$cuentaImpresion = usuarioActual();
$fichaImpresion = $olivarVista !== null ? explotacionActiva() : null;
$ambitoImpresion = $fichaImpresion !== null
    ? etiquetaOlivarLista((string) $fichaImpresion['nombre'], $fichaImpresion['mote'] ?? null)
    : 'Todos los olivares';
$quienImpresion = $cuentaImpresion !== null ? trim((string) ($cuentaImpresion['nombre'] ?? '')) : '';

iniciarPagina('Informes', 'informes');
?>
<header class="cabecera-pagina cabecera-informe">
    <div>
        <div class="fila-titulo">
            <h1 class="titulo-pagina">Informes</h1>
            <?= botonAyuda() ?>
        </div>
        <p class="descripcion-pagina"><?php if ($esPivot): ?>
            Gastos por categoría y año, y kilos cosechados por olivar y año.
        <?php elseif ($esGeneral): ?>
            Las cuatro tablas juntas: filtro por columna, suma, media y con qué frecuencia aparece cada valor.
        <?php elseif ($olivarVista !== null): ?>
            Cómo va este olivar: cada campaña, comparada con las demás.
        <?php else: ?>
            Cómo va el negocio: cada campaña, comparada con las demás.
        <?php endif; ?></p>
    </div>
    <button type="button" class="boton boton-secundario" onclick="window.print()">Imprimir informe</button>
</header>
<header class="solo-impresion informe-portada">
    <p class="informe-portada-marca"><?= esc(parametroApp('marca', 'Olivikas')) ?></p>
    <p class="informe-portada-meta">
        <?php if ($quienImpresion !== ''): ?><?= esc($quienImpresion) ?> · <?php endif; ?>
        <?= esc($ambitoImpresion) ?>
        · <?= esc(formatearFecha(date('Y-m-d'))) ?>
    </p>
    <p class="informe-portada-titulo"><?php if ($esPivot): ?>
            Tablas pivotantes
        <?php elseif ($esGeneral): ?>
            Informe de todas las tablas
        <?php else: ?>
            <?= $anioFoco !== null && (int) $anioFoco > 0 ? 'Informe de la campaña ' . (int) $anioFoco : 'Informe' ?>
        <?php endif; ?></p>
</header>
<?php
selectorVistaBalance('informes');
?>

<?php if ($esGeneral || $esPivot): ?>
<?php elseif ($negocio['anios'] === []): ?>
    <section class="tarjeta vacio">
        <p><strong>Todavía no hay campañas con datos</strong></p>
        <p>Cuando haya cosechas, gastos o cobros, aquí se verá si el año va bien, regular o flojo.</p>
    </section>
<?php else: ?>
    <?php if (($negocio['panorama']['texto'] ?? '') !== ''): ?>
        <section class="informe-panorama">
            <h3>Cómo va el conjunto</h3>
            <p><?= esc($negocio['panorama']['texto']) ?></p>
            <div class="informe-cifras">
                <?php foreach ($negocio['panorama']['cifras'] as $cifra): ?>
                    <article class="informe-cifra">
                        <p class="etiqueta-estadistica"><?= esc($cifra['etiqueta']) ?></p>
                        <p class="valor-estadistica"><?= esc($cifra['valor']) ?></p>
                        <p class="ayuda-estadistica"><?= esc($cifra['nota']) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <nav class="informe-anios" aria-label="Campaña del informe">
        <?php foreach ($negocio['anios'] as $filaAnio): ?>
            <a class="informe-anio tono-<?= esc($filaAnio['tono']) ?><?= (int) $filaAnio['anio'] === (int) $anioFoco ? ' activo' : '' ?>"
                href="<?= esc(url('informes', ['anio' => (string) $filaAnio['anio'], 'tipo' => $tipo])) ?>">
                <strong><?= (int) $filaAnio['anio'] ?></strong>
                <span><?= esc($filaAnio['etiqueta']) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <?php if ($campana !== null): ?>
        <section class="informe-campana tono-<?= esc($campana['tono']) ?>">
            <p class="informe-etiqueta"><?= esc($campana['etiqueta']) ?></p>
            <h2 class="informe-titular"><?= (int) $campana['anio'] ?>. <?= esc($campana['titular']) ?></h2>
            <?php foreach ($campana['parrafos'] as $parrafo): ?>
                <p class="informe-parrafo"><?= esc($parrafo) ?></p>
            <?php endforeach; ?>

            <div class="informe-cifras">
                <?php foreach ($campana['cifras'] as $cifra): ?>
                    <article class="informe-cifra<?= $cifra['tono'] !== '' ? ' tono-' . esc($cifra['tono']) : '' ?>">
                        <p class="etiqueta-estadistica"><?= esc($cifra['etiqueta']) ?></p>
                        <p class="valor-estadistica"><?= esc($cifra['valor']) ?></p>
                        <p class="ayuda-estadistica"><?= esc($cifra['nota']) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>

            <?php $estudio = $campana['estudio'] ?? null; ?>
            <?php if (is_array($estudio) && $estudio['ratios'] !== []): ?>
                <h3 class="informe-subtitulo">Los números del año</h3>
                <div class="informe-ratios">
                    <?php foreach ($estudio['ratios'] as $ratio): ?>
                        <article>
                            <p class="etiqueta-estadistica"><?= esc($ratio['etiqueta']) ?></p>
                            <p class="valor-estadistica"><?= esc($ratio['valor']) ?></p>
                            <?php if (trim((string) $ratio['nota']) !== ''): ?>
                                <p class="ayuda-estadistica"><?= esc($ratio['nota']) ?></p>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if (is_array($estudio) && $estudio['bloques'] !== []): ?>
                <div class="informe-bloques">
                    <?php foreach ($estudio['bloques'] as $bloque): ?>
                        <section class="informe-bloque">
                            <h4><?= esc($bloque['titulo']) ?></h4>
                            <p><?= esc($bloque['texto']) ?></p>
                        </section>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <?php if (is_array($estudio) && $estudio['puesto'] !== ''): ?>
                <p class="informe-puesto"><?= esc($estudio['puesto']) ?></p>
            <?php endif; ?>

            <?php if ($campana['claves'] !== []): ?>
                <div class="informe-claves">
                    <h4>Lo que explica el año</h4>
                    <ul>
                        <?php foreach ($campana['claves'] as $clave): ?>
                            <li><?= esc($clave) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if (is_array($estudio) && $estudio['puente'] !== []): ?>
                <h3 class="informe-subtitulo">De dónde sale el cambio de beneficio</h3>
                <p class="informe-nota">Cada fila es lo que esa partida suma o resta al beneficio respecto a <?= (int) $campana['anteriorAnio'] ?>.</p>
                <div class="tabla-contenedor">
                    <table class="tabla informe-puente">
                        <thead>
                            <tr>
                                <th>Partida</th>
                                <th>Efecto</th>
                                <th>Cómo se explica</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($estudio['puente'] as $tramo): ?>
                                <tr>
                                    <th><?= esc($tramo['concepto']) ?></th>
                                    <td><strong><?= esc($tramo['efecto']) ?></strong></td>
                                    <td><?= esc($tramo['detalle']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <h3 class="informe-subtitulo">Frente al año anterior y a la media</h3>
            <div class="tabla-contenedor">
                <table class="tabla informe-comparacion">
                    <thead>
                        <tr>
                            <th></th>
                            <th><?= (int) $campana['anio'] ?></th>
                            <th><?= $campana['anteriorAnio'] !== null ? (int) $campana['anteriorAnio'] : 'Año anterior' ?></th>
                            <th><?= esc($campana['mediaEtiqueta']) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($campana['filas'] as $filaCmp): ?>
                            <tr>
                                <th><?= esc($filaCmp['concepto']) ?></th>
                                <td><strong><?= esc($filaCmp['este']) ?></strong></td>
                                <td><?= esc($filaCmp['anterior']) ?></td>
                                <td><?= esc($filaCmp['media']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php $fincasEstudio = is_array($estudio) ? $estudio['fincas'] : []; ?>
            <?php if (count($fincasEstudio) > 1): ?>
                <h3 class="informe-subtitulo">Finca a finca</h3>
                <div class="tabla-contenedor">
                    <table class="tabla informe-fincas">
                        <thead>
                            <tr>
                                <th>Finca</th>
                                <th>Ganancia</th>
                                <th>Del resultado</th>
                                <th>€/kg</th>
                                <th>Venta</th>
                                <th>Ayudas</th>
                                <th>Gastos</th>
                                <th>Gasto/kg</th>
                                <th>Cosecha</th>
                                <th>Pendiente</th>
                                <th>Kg/oliva</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($fincasEstudio as $finca): ?>
                                <tr>
                                    <td><strong><?= esc($finca['nombre']) ?></strong></td>
                                    <td class="<?= $finca['tono'] === 'mal' ? 'importe-negativo' : '' ?>"><?= esc($finca['beneficio']) ?></td>
                                    <td><?= esc($finca['parte']) ?></td>
                                    <td><?= esc($finca['beneficioKg']) ?></td>
                                    <td><?= esc($finca['ventas']) ?></td>
                                    <td><?= esc($finca['ayudas']) ?></td>
                                    <td><?= esc($finca['gastos']) ?></td>
                                    <td><?= esc($finca['gastoKg']) ?></td>
                                    <td><?= esc($finca['kilos']) ?></td>
                                    <td><?= esc($finca['pendientes']) ?></td>
                                    <td><?= esc($finca['kgPorOliva']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <?php if ($campana['partidas'] !== []): ?>
                <h3 class="informe-subtitulo">En qué se fue el gasto</h3>
                <div class="tabla-contenedor">
                    <table class="tabla informe-partidas-tabla">
                        <thead>
                            <tr>
                                <th>Partida</th>
                                <th>Este año</th>
                                <th>Parte</th>
                                <th><?= $campana['anteriorAnio'] !== null ? (int) $campana['anteriorAnio'] : 'Año anterior' ?></th>
                                <th>Cambio</th>
                                <th><?= esc($campana['mediaEtiqueta']) ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($campana['partidas'] as $partida): ?>
                                <tr>
                                    <th><?= esc($partida['nombre']) ?></th>
                                    <td><strong><?= esc($partida['importe']) ?></strong></td>
                                    <td><?= esc($partida['parte'] ?? '') ?></td>
                                    <td><?= esc($partida['anterior'] ?? '—') ?></td>
                                    <td><?= esc($partida['delta'] ?? '—') ?></td>
                                    <td><?= esc($partida['media'] ?? '—') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <?php if (count($negocio['serie']['etiquetas']) > 1): ?>
        <div class="rejilla-graficas informe-serie">
            <?= graficaSvg('linea', $negocio['serie']['etiquetas'], $negocio['serie']['beneficio'], 'Ganancia por campaña') ?>
            <?= graficaSvg('barras', $negocio['serie']['etiquetas'], $negocio['serie']['ventas'], 'Ventas por campaña') ?>
            <?= graficaSvg('barras', $negocio['serie']['etiquetas'], $negocio['serie']['gastos'], 'Gastos por campaña') ?>
        </div>
    <?php endif; ?>
<?php endif; ?>

<h2 class="titulo-seccion-panel informe-anexo">
    <?php if ($esPivot): ?>
        Tablas pivotantes
    <?php elseif ($esGeneral): ?>
        Todas las tablas
    <?php else: ?>
        Detalle de movimientos
    <?php endif; ?>
    <?php if (!$esGeneral && !$esPivot): ?>
        <span class="solo-impresion"> · <?= esc(tiposInforme()[$tipo]) ?><?= $anio !== null ? ' ' . (int) $anio : '' ?></span>
    <?php endif; ?>
</h2>
<nav class="selector-vista-balance" aria-label="Tipo de informe">
    <a href="<?= esc(url('informes', ['tipo' => 'general', 'vista' => vistaBalanceActiva()])) ?>"
        class="<?= $esGeneral ? 'activo' : '' ?>">Todas las tablas</a>
    <a href="<?= esc(url('informes', ['tipo' => 'pivot', 'vista' => vistaBalanceActiva()])) ?>"
        class="<?= $esPivot ? 'activo' : '' ?>">Tabla pivotante</a>
    <?php foreach (tiposInforme() as $clave => $etiqueta): ?>
        <a href="<?= esc(url('informes', ['tipo' => $clave, 'vista' => vistaBalanceActiva()])) ?>"
            class="<?= $clave === $tipo ? 'activo' : '' ?>"><?= esc($etiqueta) ?></a>
    <?php endforeach; ?>
</nav>

<?php if (!$esPivot): ?>
<form method="get" action="index.php" class="filtros-informe">
    <input type="hidden" name="p" value="informes">
    <input type="hidden" name="tipo" value="<?= esc($tipo) ?>">
    <input type="hidden" name="vista" value="<?= esc(vistaBalanceActiva()) ?>">
    <label class="campo">
        <span>Año</span>
        <select name="anio">
            <option value="">Todos</option>
            <?php foreach ($anios as $opcion): ?>
                <option value="<?= (int) $opcion ?>" <?= $anio === (int) $opcion ? 'selected' : '' ?>><?= (int) $opcion ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label class="campo">
        <span>Buscar</span>
        <input type="search" name="q" value="<?= esc($busqueda) ?>" placeholder="Olivar, texto…">
    </label>
    <button type="submit" class="boton boton-primario">Filtrar</button>
    <?php if ($esGeneral): ?>
        <button type="button" class="boton boton-secundario" id="exportar-todo-csv">CSV de las cuatro</button>
    <?php elseif ($informe !== null): ?>
        <a class="boton boton-secundario" href="<?= esc(url('informes', $paramsBase + ['formato' => 'csv', 'orden' => $orden, 'dir' => $dir])) ?>">CSV</a>
        <a class="boton boton-secundario" href="<?= esc(url('informes', $paramsBase + ['formato' => 'html', 'orden' => $orden, 'dir' => $dir])) ?>">HTML</a>
        <a class="boton boton-secundario" href="<?= esc(url('informes', $paramsBase + ['formato' => 'md', 'orden' => $orden, 'dir' => $dir])) ?>">Markdown</a>
    <?php endif; ?>
</form>
<?php endif; ?>

<?php if ($esGeneral): ?>
<p class="ayuda-estadistica">Cada tabla se filtra por columna. La suma, la media y el anillo usan solo las filas que siguen visibles. CSV, HTML y Markdown descargan esas mismas filas.</p>
<?php foreach ($bloquesGenerales as $bloque):
    $informeBloque = $bloque['informe'];
    $columnasBloque = $informeBloque['columnas'];
    $clavesBloque = array_keys($columnasBloque);
    ?>
<section class="informe-tabla-general" data-nombre="<?= esc($bloque['clave']) ?>" data-titulo="<?= esc($bloque['etiqueta']) ?>" data-frecuencia="<?= (int) array_search($bloque['frecuencia'], $clavesBloque, true) ?>">
    <div class="informe-general-cabecera">
        <div>
            <h3 class="informe-subtitulo"><?= esc($bloque['etiqueta']) ?></h3>
            <p class="informe-general-cuenta"><?= count($informeBloque['filas']) ?> filas</p>
        </div>
        <div class="export-grupo">
            <button type="button" class="boton boton-secundario" data-formato="csv">CSV</button>
            <button type="button" class="boton boton-secundario" data-formato="html">HTML</button>
            <button type="button" class="boton boton-secundario" data-formato="md">Markdown</button>
        </div>
    </div>
    <div class="informe-general-cuerpo">
        <figure class="grafica-card informe-frecuencia">
            <figcaption>Frecuencia de <?= esc($columnasBloque[$bloque['frecuencia']]) ?></figcaption>
            <svg class="frecuencia-svg" viewBox="0 0 140 140" role="img"></svg>
            <ul class="leyenda-anillo"></ul>
        </figure>
        <?php if (count($informeBloque['filas']) === 0): ?>
            <div class="vacio"><p><strong>No hay filas con este filtro</strong></p></div>
        <?php else: ?>
            <div class="tabla-contenedor">
                <table class="tabla">
                    <thead>
                        <tr class="filtros-columna">
                            <?php foreach ($columnasBloque as $clave => $etiqueta): ?>
                                <th><input type="search" placeholder="<?= esc($etiqueta) ?>" aria-label="Filtrar <?= esc($etiqueta) ?>"></th>
                            <?php endforeach; ?>
                        </tr>
                        <tr>
                            <?php foreach ($columnasBloque as $clave => $etiqueta): ?>
                                <th class="ordenable" data-num="<?= in_array($clave, ['importe', 'kilos', 'litros', 'anio'], true) ? '1' : '0' ?>"><?= esc($etiqueta) ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($informeBloque['filas'] as $fila): ?>
                            <tr>
                                <?php foreach ($columnasBloque as $clave => $etiqueta): ?>
                                    <?php
                                    $bruto = $fila[$clave] ?? null;
                                    $attr = $bruto === null || $bruto === '' ? '' : (is_numeric($bruto) ? (string) (0 + $bruto) : (string) $bruto);
                                    ?>
                                    <td data-valor="<?= esc($attr) ?>"><?= esc(textoCeldaInforme($clave, $bruto)) ?></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr class="fila-total">
                            <?php $primera = true; ?>
                            <?php foreach ($columnasBloque as $clave => $etiqueta): ?>
                                <th<?= in_array($clave, ['importe', 'kilos', 'litros'], true) ? ' data-num="1" data-clave="' . esc($clave) . '"' : '' ?>>
                                    <?php if ($primera): ?>Total<?php $primera = false; endif; ?>
                                </th>
                            <?php endforeach; ?>
                        </tr>
                        <tr class="fila-media">
                            <?php $primera = true; ?>
                            <?php foreach ($columnasBloque as $clave => $etiqueta): ?>
                                <th<?= in_array($clave, ['importe', 'kilos', 'litros'], true) ? ' data-num="1" data-clave="' . esc($clave) . '"' : '' ?>>
                                    <?php if ($primera): ?>Media<?php $primera = false; endif; ?>
                                </th>
                            <?php endforeach; ?>
                        </tr>
                    </tfoot>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php endforeach; ?>
<script>
(function () {
    var colores = ['#434d2e', '#6f8050', '#6d4828', '#b3bf9a', '#556339', '#a67c52', '#2f3523', '#8a9a68'];

    function numero(valor) {
        var n = parseFloat(valor);
        return Number.isFinite(n) ? n : null;
    }

    function formato(clave, valor) {
        var texto = new Intl.NumberFormat('es-ES', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(valor);
        if (clave === 'importe') return texto + ' €';
        if (clave === 'kilos') return texto + ' kg';
        if (clave === 'litros') return texto + ' L';
        return texto;
    }

    function filasVisibles(bloque) {
        var cuerpo = bloque.querySelector('tbody');
        if (!cuerpo) return [];
        return Array.prototype.filter.call(cuerpo.rows, function (fila) {
            return fila.style.display !== 'none';
        });
    }

    function pintarAnillo(bloque) {
        var svg = bloque.querySelector('.frecuencia-svg');
        var leyenda = bloque.querySelector('.leyenda-anillo');
        if (!svg || !leyenda) return;
        var indice = parseInt(bloque.dataset.frecuencia, 10);
        var cuentas = {};
        filasVisibles(bloque).forEach(function (fila) {
            var texto = (fila.cells[indice].textContent || '').trim() || '—';
            cuentas[texto] = (cuentas[texto] || 0) + 1;
        });
        var pares = Object.keys(cuentas).map(function (clave) { return [clave, cuentas[clave]]; });
        pares.sort(function (a, b) { return b[1] - a[1]; });
        var total = pares.reduce(function (suma, par) { return suma + par[1]; }, 0);
        var radio = 42;
        var perimetro = 2 * Math.PI * radio;
        var avance = 0;
        var trozos = '';
        pares.forEach(function (par, i) {
            var largo = total === 0 ? 0 : (par[1] / total) * perimetro;
            var color = colores[i % colores.length];
            trozos += '<circle cx="70" cy="70" r="' + radio + '" fill="none" stroke="' + color + '" stroke-width="18" '
                + 'stroke-dasharray="' + largo.toFixed(3) + ' ' + (perimetro - largo).toFixed(3) + '" '
                + 'stroke-dashoffset="' + (-avance).toFixed(3) + '" transform="rotate(-90 70 70)"></circle>';
            avance += largo;
        });
        svg.innerHTML = total === 0 ? '' : trozos;
        leyenda.innerHTML = pares.slice(0, 8).map(function (par, i) {
            return '<li><span style="background:' + colores[i % colores.length] + '"></span>' + par[0] + ' · ' + par[1] + '</li>';
        }).join('');
    }

    function resumir(bloque) {
        var visibles = filasVisibles(bloque);
        var cuenta = bloque.querySelector('.informe-general-cuenta');
        if (cuenta) cuenta.textContent = visibles.length + ' filas';
        ['fila-total', 'fila-media'].forEach(function (clase) {
            var fila = bloque.querySelector('tfoot .' + clase);
            if (!fila) return;
            Array.prototype.forEach.call(fila.cells, function (celda, indice) {
                if (celda.dataset.num !== '1') return;
                var valores = visibles.map(function (tr) { return numero(tr.cells[indice].dataset.valor); }).filter(function (n) { return n !== null; });
                var suma = valores.reduce(function (a, b) { return a + b; }, 0);
                var valor = clase === 'fila-media' ? (valores.length ? suma / valores.length : 0) : suma;
                celda.textContent = formato(celda.dataset.clave, valor);
            });
        });
        pintarAnillo(bloque);
    }

    function aplicarFiltros(bloque) {
        var inputs = bloque.querySelectorAll('.filtros-columna input');
        var cuerpo = bloque.querySelector('tbody');
        if (!cuerpo) return;
        Array.prototype.forEach.call(cuerpo.rows, function (fila) {
            var visible = Array.prototype.every.call(inputs, function (input, indice) {
                var aguja = input.value.trim().toLowerCase();
                if (aguja === '') return true;
                return (fila.cells[indice].textContent || '').toLowerCase().indexOf(aguja) !== -1;
            });
            fila.style.display = visible ? '' : 'none';
        });
        resumir(bloque);
    }

    function ordenar(bloque, indice, numerica) {
        var cuerpo = bloque.querySelector('tbody');
        if (!cuerpo) return;
        var filas = Array.prototype.slice.call(cuerpo.rows);
        var ascendente = bloque.dataset.orden !== indice + ':asc';
        filas.sort(function (a, b) {
            var va = a.cells[indice].dataset.valor || '';
            var vb = b.cells[indice].dataset.valor || '';
            var comparacion;
            if (numerica) {
                comparacion = (numero(va) || 0) - (numero(vb) || 0);
            } else {
                comparacion = va.localeCompare(vb, 'es', { numeric: true });
            }
            return ascendente ? comparacion : -comparacion;
        });
        filas.forEach(function (fila) { cuerpo.appendChild(fila); });
        bloque.dataset.orden = indice + ':' + (ascendente ? 'asc' : 'desc');
    }

    function escaparCsv(valor) {
        var texto = String(valor == null ? '' : valor);
        return '"' + texto.replace(/"/g, '""') + '"';
    }

    function celdasVisibles(bloque) {
        var cabeceras = bloque.querySelectorAll('thead tr:last-child th');
        var nombres = Array.prototype.map.call(cabeceras, function (th) { return th.textContent.trim(); });
        var filas = filasVisibles(bloque).map(function (fila) {
            return Array.prototype.map.call(fila.cells, function (celda) { return celda.dataset.valor || ''; });
        });
        return { nombres: nombres, filas: filas };
    }

    function descargar(nombre, contenido, tipo) {
        var blob = new Blob([contenido], { type: tipo });
        var url = URL.createObjectURL(blob);
        var enlace = document.createElement('a');
        enlace.href = url;
        enlace.download = nombre;
        document.body.appendChild(enlace);
        enlace.click();
        enlace.remove();
        setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
    }

    function exportar(bloque, formato) {
        var datos = celdasVisibles(bloque);
        var titulo = bloque.dataset.titulo || bloque.dataset.nombre;
        var base = 'olivikas-' + bloque.dataset.nombre;
        if (formato === 'html') {
            var esc = function (v) { return String(v).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); };
            var doc = '<!doctype html><html lang="es"><head><meta charset="utf-8"><title>' + esc(titulo) + '</title></head><body><h1>'
                + esc(titulo) + '</h1><p>' + datos.filas.length + ' filas</p><table border="1"><thead><tr>'
                + datos.nombres.map(function (n) { return '<th>' + esc(n) + '</th>'; }).join('')
                + '</tr></thead><tbody>'
                + datos.filas.map(function (fila) {
                    return '<tr>' + fila.map(function (v) { return '<td>' + esc(v) + '</td>'; }).join('') + '</tr>';
                }).join('')
                + '</tbody></table></body></html>';
            descargar(base + '.html', doc, 'text/html;charset=utf-8');
            return;
        }
        if (formato === 'md') {
            var linea = function (fila) { return '| ' + fila.map(function (v) { return String(v).replace(/\|/g, '\\|'); }).join(' | ') + ' |'; };
            var md = '# ' + titulo + '\n\n' + datos.filas.length + ' filas\n\n'
                + linea(datos.nombres) + '\n| ' + datos.nombres.map(function () { return '---'; }).join(' | ') + ' |\n'
                + datos.filas.map(linea).join('\n') + '\n';
            descargar(base + '.md', md, 'text/markdown;charset=utf-8');
            return;
        }
        var csv = '\uFEFF' + [datos.nombres].concat(datos.filas).map(function (fila) {
            return fila.map(escaparCsv).join(';');
        }).join('\r\n');
        descargar(base + '.csv', csv, 'text/csv;charset=utf-8');
    }

    document.querySelectorAll('.informe-tabla-general').forEach(function (bloque) {
        bloque.querySelectorAll('.filtros-columna input').forEach(function (input) {
            input.addEventListener('input', function () { aplicarFiltros(bloque); });
        });
        bloque.querySelectorAll('thead tr:last-child th').forEach(function (th, indice) {
            th.addEventListener('click', function () { ordenar(bloque, indice, th.dataset.num === '1'); });
        });
        bloque.querySelectorAll('[data-formato]').forEach(function (boton) {
            boton.addEventListener('click', function () { exportar(bloque, boton.dataset.formato); });
        });
        resumir(bloque);
    });

    var todo = document.getElementById('exportar-todo-csv');
    if (todo) {
        todo.addEventListener('click', function () {
            var bloques = document.querySelectorAll('.informe-tabla-general');
            Array.prototype.forEach.call(bloques, function (bloque, i) {
                setTimeout(function () { exportar(bloque, 'csv'); }, i * 300);
            });
        });
    }
})();
</script>
<?php elseif ($esPivot && $pivotGastos !== null && $pivotCosechas !== null): ?>
<?php
$pintarPivot = static function (string $titulo, array $pivot, callable $formato): void {
    $aniosPivot = $pivot['anios'];
    ?>
    <section class="tarjeta" style="margin-bottom:1rem">
        <h2 class="titulo-tarjeta"><?= esc($titulo) ?></h2>
        <?php if ($aniosPivot === []): ?>
            <p class="ayuda-estadistica">No hay cifras para esta vista.</p>
        <?php else: ?>
            <div class="tabla-contenedor">
                <table class="tabla">
                    <thead>
                        <tr>
                            <th></th>
                            <?php foreach ($aniosPivot as $anioPivot): ?>
                                <th><?= (int) $anioPivot ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pivot['grupos'] as $grupo => $porAnio): ?>
                            <tr>
                                <th><?= esc((string) $grupo) ?></th>
                                <?php foreach ($aniosPivot as $anioPivot): ?>
                                    <td><?= isset($porAnio[$anioPivot]) ? esc($formato((float) $porAnio[$anioPivot])) : '—' ?></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
    <?php
};
$pintarPivot('Gastos por categoría y año', $pivotGastos, formatearEuro(...));
$pintarPivot('Kilos por olivar y año', $pivotCosechas, formatearKg(...));
?>
<?php else: ?>
<section class="tarjeta">
    <?php if (count($informe['filas']) === 0): ?>
        <div class="vacio">
            <p><strong>No hay filas con este filtro</strong></p>
        </div>
    <?php else: ?>
        <div class="tabla-contenedor">
            <table class="tabla">
                <thead>
                    <tr>
                        <?php foreach ($informe['columnas'] as $clave => $etiqueta): ?>
                            <?php
                            $dirNueva = ($orden === $clave && $dir === 'asc') ? 'desc' : 'asc';
                            $marca = $orden === $clave ? ($dir === 'asc' ? ' ↑' : ' ↓') : '';
                            ?>
                            <th>
                                <a href="<?= esc(url('informes', $paramsBase + ['orden' => $clave, 'dir' => $dirNueva])) ?>">
                                    <?= esc($etiqueta . $marca) ?>
                                </a>
                            </th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($informe['filas'] as $fila): ?>
                        <tr>
                            <?php foreach ($informe['columnas'] as $clave => $etiqueta): ?>
                                <td><?= esc(textoCeldaInforme($clave, $fila[$clave] ?? null)) ?></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <?php $primera = true; ?>
                        <?php foreach ($informe['columnas'] as $clave => $etiqueta): ?>
                            <th>
                                <?php if ($primera): ?>
                                    Total (<?= count($informe['filas']) ?>)
                                    <?php $primera = false; ?>
                                <?php elseif (isset($informe['totales'][$clave])): ?>
                                    <?= esc(textoCeldaInforme($clave, $informe['totales'][$clave])) ?>
                                <?php endif; ?>
                            </th>
                        <?php endforeach; ?>
                    </tr>
                    <tr>
                        <?php $primera = true; ?>
                        <?php foreach ($informe['columnas'] as $clave => $etiqueta): ?>
                            <th>
                                <?php if ($primera): ?>
                                    Media
                                    <?php $primera = false; ?>
                                <?php elseif (isset($informe['promedios'][$clave])): ?>
                                    <?= esc(textoCeldaInforme($clave, $informe['promedios'][$clave])) ?>
                                <?php endif; ?>
                            </th>
                        <?php endforeach; ?>
                    </tr>
                </tfoot>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php endif; ?>

<?php cerrarPagina(); ?>

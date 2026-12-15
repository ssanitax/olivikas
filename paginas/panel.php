<?php

$usuarioId = (string) $_SESSION['usuario_id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string) ($_POST['accion'] ?? '') === 'ordenar_panel') {
    $tarjetas = json_decode((string) ($_POST['tarjetas'] ?? ''), true);
    guardarOrdenPanel($usuarioId, is_array($tarjetas) ? $tarjetas : [], []);
    http_response_code(204);
    exit;
}
$panel = datosPanel($usuarioId, esVistaMiParte(), idOlivarEnVista());
$global = $panel['global'];
$porAnio = $panel['porAnio'];

$cronologico = array_reverse($porAnio);
$anios = array_map(static fn (array $fila): string => (string) $fila['anio'], $cronologico);
$beneficios = array_map(static fn (array $fila): float => (float) $fila['beneficio'], $cronologico);
$ganancias = array_map(
    static fn (array $fila): float => (float) $fila['ingresosVentas'] - (float) $fila['gastos'],
    $cronologico,
);
$gastosAnio = array_map(static fn (array $fila): float => (float) $fila['gastos'], $cronologico);
$kilosAnio = array_map(static fn (array $fila): float => (float) $fila['kilosCosecha'], $cronologico);
$litrosAnio = array_map(static fn (array $fila): float => (float) ($fila['litrosAceite'] ?? 0), $cronologico);
$seriesComparadas = [
    ['id' => 'ganancias', 'nombre' => 'Ganancias', 'unidad' => '€', 'color' => '#15803d', 'valores' => $ganancias],
    ['id' => 'beneficio', 'nombre' => 'Beneficio', 'unidad' => '€', 'color' => '#434d2e', 'valores' => $beneficios],
    ['id' => 'gastos', 'nombre' => 'Gastos', 'unidad' => '€', 'color' => '#6d4828', 'valores' => $gastosAnio],
    ['id' => 'kilos', 'nombre' => 'Kilos cosechados', 'unidad' => 'kg', 'color' => '#8a9a68', 'valores' => $kilosAnio],
];
if (array_sum($litrosAnio) > 0) {
    $seriesComparadas[] = [
        'id' => 'litros',
        'nombre' => 'Litros de aceite',
        'unidad' => 'L',
        'color' => '#2f3523',
        'valores' => $litrosAnio,
    ];
}

$categorias = [];
foreach ($panel['gastosPorCategoria'] as $nombre => $importe) {
    $categorias[$nombre !== '' ? (string) $nombre : 'Sin categoría'] = $importe;
}
$anillosGasto = [[
    'titulo' => 'Total',
    'datos' => $categorias,
    'clase' => '',
]];
foreach (array_slice($porAnio, 0, 2) as $filaAnio) {
    $anioGasto = (int) $filaAnio['anio'];
    $delAnio = [];
    foreach ($panel['gastosCategoriaPorAnio'][$anioGasto] ?? [] as $nombre => $importe) {
        $delAnio[$nombre !== '' ? (string) $nombre : 'Sin categoría'] = $importe;
    }
    $anillosGasto[] = [
        'titulo' => (string) $anioGasto,
        'datos' => $delAnio,
        'clase' => '',
    ];
}

$anioEnCurso = null;
$anioCompleto = null;
$otrosAbiertos = [];
foreach ($porAnio as $filaAnio) {
    $kgCosecha = (float) $filaAnio['kilosCosecha'];
    $kgVendidos = (float) $filaAnio['kilosLiquidados'];
    $sigueAbierta = $kgCosecha > 0 && ($kgVendidos / $kgCosecha) < 0.5;
    if ($anioEnCurso === null) {
        $anioEnCurso = $sigueAbierta ? $filaAnio : null;
        if (!$sigueAbierta && $anioCompleto === null) {
            $anioCompleto = $filaAnio;
        }
        continue;
    }
    if ($sigueAbierta) {
        $otrosAbiertos[] = $filaAnio;
        continue;
    }
    if ($anioCompleto === null) {
        $anioCompleto = $filaAnio;
    }
}

$aceitePorAnio = [];
foreach ($cronologico as $filaAnio) {
    $rendimiento = $filaAnio['rendimientoLitrosKg'] ?? null;
    $litros = $filaAnio['litrosAceite'] ?? null;
    if ($rendimiento === null || $litros === null || (float) $litros <= 0 || (float) $filaAnio['kilosCosecha'] <= 0) {
        continue;
    }
    $aceitePorAnio[(int) $filaAnio['anio']] = (float) $rendimiento * 100;
}
$kilosConAceite = 0.0;
$litrosConAceite = 0.0;
foreach ($porAnio as $filaAnio) {
    if (!isset($aceitePorAnio[(int) $filaAnio['anio']])) {
        continue;
    }
    $kilosConAceite += (float) $filaAnio['kilosCosecha'];
    $litrosConAceite += (float) ($filaAnio['litrosAceite'] ?? 0);
}
$aceiteTotal = $kilosConAceite > 0 ? $litrosConAceite / $kilosConAceite * 100 : null;
$juicioAceite = static function (float $litros100) use ($aceiteTotal, $aceitePorAnio): ?string {
    if ($aceiteTotal === null || count($aceitePorAnio) < 2 || $aceiteTotal <= 0) {
        return null;
    }
    $diferencia = ($litros100 - $aceiteTotal) / $aceiteTotal;
    if (abs($diferencia) < 0.03) {
        return 'media';
    }

    return $diferencia > 0 ? 'mas' : 'menos';
};
$textoAceite = static function (float $litros100): string {
    return number_format($litros100, 1, ',', '.') . ' L/100 kg';
};
$textoJuicio = static function (?string $juicio): ?string {
    return match ($juicio) {
        'mas' => 'Más aceite',
        'menos' => 'Menos aceite',
        'media' => 'En la media',
        default => null,
    };
};

$cierres = [];
foreach ($porAnio as $filaAnio) {
    if (!empty($filaAnio['fechaCierre'])) {
        $cierres[(int) $filaAnio['anio']] = substr((string) $filaAnio['fechaCierre'], 0, 10);
    }
}
$periodoEjercicio = static function (int $anio) use ($cierres): string {
    $fin = $cierres[$anio] ?? null;
    $anterior = null;
    foreach ($cierres as $otroAnio => $fecha) {
        if ($otroAnio < $anio && ($anterior === null || $otroAnio > $anterior)) {
            $anterior = $otroAnio;
        }
    }
    $desde = null;
    if ($anterior !== null) {
        $marca = strtotime($cierres[$anterior] . ' +1 day');
        $desde = $marca !== false ? formatearFecha(date('Y-m-d', $marca)) : formatearFecha($cierres[$anterior]);
    }
    if ($desde !== null && $fin !== null) {
        return 'Del ' . $desde . ' al ' . formatearFecha($fin);
    }
    if ($desde !== null) {
        return 'Desde el ' . $desde . ', hasta que se recoja esta cosecha';
    }
    if ($fin !== null) {
        return 'Hasta el ' . formatearFecha($fin);
    }

    return 'Hasta que se recoja la cosecha';
};

$tramos = [[
    'clave' => 'total',
    'titulo' => 'Total',
    'detalle' => 'Todos los ejercicios',
    'periodo' => null,
    'beneficio' => (float) $global['totalBeneficio'],
    'gastos' => (float) $global['totalGastos'],
    'ventas' => (float) $global['totalVentas'],
    'ayudas' => (float) $global['totalSubvenciones'],
    'pendientes' => (float) $global['kilosPendientesTotal'],
    'aceite' => $aceiteTotal,
    'nota' => null,
]];
if ($anioCompleto !== null) {
    $tramos[] = [
        'clave' => 'completo',
        'titulo' => (string) $anioCompleto['anio'],
        'detalle' => 'Último ejercicio completo',
        'periodo' => $periodoEjercicio((int) $anioCompleto['anio']),
        'beneficio' => (float) $anioCompleto['beneficio'],
        'gastos' => (float) $anioCompleto['gastos'],
        'ventas' => (float) $anioCompleto['ingresosVentas'],
        'ayudas' => (float) $anioCompleto['subvenciones'],
        'pendientes' => (float) $anioCompleto['kilosPendientes'],
        'aceite' => $aceitePorAnio[(int) $anioCompleto['anio']] ?? null,
        'nota' => 'Este es el beneficio del último ejercicio ya cobrado en su mayor parte.',
    ];
}
if ($anioEnCurso !== null) {
    $tramos[] = [
        'clave' => 'curso',
        'titulo' => (string) $anioEnCurso['anio'],
        'detalle' => 'Ejercicio en curso',
        'periodo' => $periodoEjercicio((int) $anioEnCurso['anio']),
        'beneficio' => (float) $anioEnCurso['beneficio'],
        'gastos' => (float) $anioEnCurso['gastos'],
        'ventas' => (float) $anioEnCurso['ingresosVentas'],
        'ayudas' => (float) $anioEnCurso['subvenciones'],
        'pendientes' => (float) $anioEnCurso['kilosPendientes'],
        'aceite' => $aceitePorAnio[(int) $anioEnCurso['anio']] ?? null,
        'nota' => 'Aún no es el resultado: queda aceituna sin vender.',
    ];
}
foreach ($otrosAbiertos as $otro) {
    $tramos[] = [
        'clave' => 'abierta',
        'titulo' => (string) $otro['anio'],
        'detalle' => 'Ejercicio sin completar',
        'periodo' => $periodoEjercicio((int) $otro['anio']),
        'beneficio' => (float) $otro['beneficio'],
        'gastos' => (float) $otro['gastos'],
        'ventas' => (float) $otro['ingresosVentas'],
        'ayudas' => (float) $otro['subvenciones'],
        'pendientes' => (float) $otro['kilosPendientes'],
        'aceite' => $aceitePorAnio[(int) $otro['anio']] ?? null,
        'nota' => 'Tampoco está liquidado: queda aceituna sin vender.',
    ];
}
foreach ($tramos as &$tramo) {
    $tramo['id'] = $tramo['clave'] === 'total' ? 'total' : 'anio-' . $tramo['titulo'];
}
unset($tramo);
$ordenTarjetas = ordenPanel($usuarioId)['tarjetas'];
usort($tramos, static function (array $a, array $b) use ($ordenTarjetas): int {
    $ia = array_search($a['id'], $ordenTarjetas, true);
    $ib = array_search($b['id'], $ordenTarjetas, true);

    return ($ia === false ? 100 : $ia) <=> ($ib === false ? 100 : $ib);
});

$campanasAbiertas = [];
$campanasCerradas = [];
foreach ($porAnio as $filaCampana) {
    $kgCosecha = (float) $filaCampana['kilosCosecha'];
    $kgVendidos = (float) $filaCampana['kilosLiquidados'];
    $sigueAbierta = $kgCosecha > 0 && $kgVendidos / $kgCosecha < 0.5;
    if ($sigueAbierta) {
        $campanasAbiertas[] = $filaCampana;
    } else {
        $campanasCerradas[] = $filaCampana;
    }
}

$abiertas = contarIncidenciasAbiertas($usuarioId, !empty($_SESSION['es_admin']));

iniciarPagina('Panel', 'panel');
$olivarVista = explotacionActiva();
cabeceraPagina(
    'Panel',
    idOlivarEnVista() !== null && $olivarVista !== null
        ? 'Cómo va ' . etiquetaOlivarLista((string) $olivarVista['nombre'], $olivarVista['mote'] ?? null) . '. Cada ejercicio va de una recogida a la siguiente.'
        : 'Cómo van tus olivares, ejercicio a ejercicio. Cada uno va de una recogida a la siguiente.',
);
selectorVistaBalance('panel');
?>

<?php if ($abiertas > 0 && moduloVisible('incidencias')): ?>
    <p class="aviso aviso-panel">
        <?= $abiertas === 1 ? 'Hay 1 incidencia abierta.' : 'Hay ' . (int) $abiertas . ' incidencias abiertas.' ?>
        <a href="<?= esc(url('incidencias')) ?>">Verlas</a>
    </p>
<?php endif; ?>

<div class="panel-tramos" style="--tramos: <?= count($tramos) ?>">
    <?php foreach ($tramos as $tramo): ?>
        <section class="panel-tramo panel-tramo-<?= esc($tramo['clave']) ?>" draggable="true" data-id="<?= esc($tramo['id']) ?>">
            <p class="panel-tramo-detalle"><?= esc($tramo['detalle']) ?></p>
            <h2 class="panel-tramo-titulo"><?= esc($tramo['titulo']) ?></h2>
            <?php if ($tramo['periodo'] !== null): ?>
                <p class="panel-tramo-periodo"><?= esc($tramo['periodo']) ?></p>
            <?php endif; ?>
            <p class="etiqueta-estadistica">Beneficio</p>
            <p class="valor-estadistica <?= $tramo['beneficio'] >= 0 ? 'importe-positivo' : 'importe-negativo' ?>">
                <?= esc(formatearEuro($tramo['beneficio'])) ?>
            </p>
            <p class="ayuda-estadistica">Ingresos − gastos</p>
            <?php if ($tramo['nota'] !== null): ?>
                <p class="panel-tramo-nota"><?= esc($tramo['nota']) ?></p>
            <?php endif; ?>
            <dl class="panel-tramo-lista">
                <div>
                    <dt>Gastos</dt>
                    <dd><?= esc(formatearEuro($tramo['gastos'])) ?></dd>
                </div>
                <div>
                    <dt>Liquidaciones</dt>
                    <dd><?= esc(formatearEuro($tramo['ventas'])) ?></dd>
                </div>
                <div>
                    <dt>Subvenciones</dt>
                    <dd><?= esc(formatearEuro($tramo['ayudas'])) ?></dd>
                </div>
                <div>
                    <dt>Kg pendientes</dt>
                    <dd><?= esc(formatearKg($tramo['pendientes'])) ?></dd>
                </div>
                <?php if ($tramo['aceite'] !== null): ?>
                    <div>
                        <dt>Aceite del kilo</dt>
                        <dd><?= esc($textoAceite((float) $tramo['aceite'])) ?></dd>
                    </div>
                <?php endif; ?>
            </dl>
        </section>
    <?php endforeach; ?>
</div>

<?php if ($aceitePorAnio !== []): ?>
    <section class="panel-rendimiento">
        <h2>Cuánto aceite ha dado el kilo</h2>
        <p>
            Litros de aceite por cada 100 kg de aceituna.
            <?php if ($aceiteTotal !== null && count($aceitePorAnio) >= 2): ?>
                En conjunto, cada 100 kg han dado <?= esc(number_format($aceiteTotal, 1, ',', '.')) ?> L.
                Por encima, el kilo de ese ejercicio ha salido mejor.
            <?php else: ?>
                Con los litros de un solo ejercicio todavía no se puede ver si ha salido mejor o peor.
            <?php endif; ?>
        </p>
        <div class="rendimiento-anios">
            <?php foreach ($aceitePorAnio as $anioAceite => $litros100):
                $juicio = $juicioAceite($litros100);
                ?>
                <article class="rendimiento-anio<?= $juicio !== null ? ' rendimiento-' . $juicio : '' ?>">
                    <p class="rendimiento-ejercicio"><?= (int) $anioAceite ?></p>
                    <p class="rendimiento-valor"><?= esc(number_format($litros100, 1, ',', '.')) ?></p>
                    <p class="rendimiento-unidad">L cada 100 kg</p>
                    <?php if ($textoJuicio($juicio) !== null): ?>
                        <p class="rendimiento-juicio"><?= esc((string) $textoJuicio($juicio)) ?></p>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<?= graficaComparada(
    $anios,
    $seriesComparadas,
    'Ejercicios comparados',
    'Ganancias es lo que queda de la aceituna: la venta menos los gastos. El beneficio suma también las ayudas. Los litros salen si están anotados en la cosecha. Activa las series que quieras comparar.',
) ?>

<?php if ($panel['kilosPorOlivar'] !== []): ?>
    <h2 class="titulo-seccion-panel">Cosecha por olivar</h2>
    <div class="rejilla-graficas panel-tarta">
        <?= graficaSvg(
            'tarta',
            array_keys($panel['kilosPorOlivar']),
            array_values($panel['kilosPorOlivar']),
            'Kilos cosechados por olivar',
        ) ?>
    </div>
<?php endif; ?>

<h2 class="titulo-seccion-panel">En qué se va el gasto</h2>
<div class="rejilla-graficas panel-anillos">
    <?php foreach ($anillosGasto as $anillo):
        $sumaAnillo = array_sum($anillo['datos']);
        $tituloAnillo = $anillo['titulo'] . ' · ' . formatearEuro($sumaAnillo);
        echo graficaSvg(
            'anillo',
            array_keys($anillo['datos']),
            array_values($anillo['datos']),
            $tituloAnillo,
            formatearEuro($sumaAnillo),
            $anillo['clase'],
        );
    endforeach; ?>
</div>

<section class="panel-bloque">
    <h2 class="titulo-seccion-panel">Campañas</h2>
    <p class="ayuda-estadistica">Abierta si queda por vender al menos la mitad de la aceituna. Cerrada cuando ya está liquidada en su mayor parte.</p>
    <div class="kanban">
        <?php foreach (['Abiertas' => $campanasAbiertas, 'Cerradas' => $campanasCerradas] as $tituloColumna => $filasColumna): ?>
            <section class="kanban-columna">
                <h3><?= esc($tituloColumna) ?> · <?= count($filasColumna) ?></h3>
                <?php if ($filasColumna === []): ?>
                    <p class="ayuda-estadistica">Ninguna.</p>
                <?php endif; ?>
                <?php foreach ($filasColumna as $filaCampana): ?>
                    <article class="kanban-tarjeta">
                        <strong><?= (int) $filaCampana['anio'] ?></strong>
                        <p><?= esc(formatearEuro((float) $filaCampana['beneficio'])) ?> · <?= esc(formatearKg((float) $filaCampana['kilosPendientes'])) ?> pendientes</p>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php endforeach; ?>
    </div>
</section>
<script>
(function () {
    var rejilla = document.querySelector('.panel-tramos');
    if (!rejilla) return;
    var origen = null;
    rejilla.querySelectorAll('.panel-tramo').forEach(function (tarjeta) {
        tarjeta.addEventListener('dragstart', function () {
            origen = tarjeta;
            tarjeta.classList.add('arrastrando');
        });
        tarjeta.addEventListener('dragend', function () {
            tarjeta.classList.remove('arrastrando');
            origen = null;
            var datos = new FormData();
            datos.append('accion', 'ordenar_panel');
            datos.append('tarjetas', JSON.stringify(Array.prototype.map.call(rejilla.querySelectorAll('.panel-tramo'), function (nodo) {
                return nodo.dataset.id;
            })));
            fetch('index.php?p=panel', { method: 'POST', body: datos, credentials: 'same-origin' });
        });
        tarjeta.addEventListener('dragover', function (evento) {
            evento.preventDefault();
            if (!origen || origen === tarjeta) return;
            var rect = tarjeta.getBoundingClientRect();
            var despues = evento.clientX > rect.left + rect.width / 2;
            rejilla.insertBefore(origen, despues ? tarjeta.nextSibling : tarjeta);
        });
    });
})();
</script>

<?php cerrarPagina(); ?>

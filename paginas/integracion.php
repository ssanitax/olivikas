<?php

$usuarioId = (string) $_SESSION['usuario_id'];
$explotacion = explotacionActiva();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'importar_gastos') {
    try {
        if ($explotacion === null) {
            throw new RuntimeException('Elige un olivar antes de importar.');
        }
        $cuantos = importarGastosDesdeCsv(
            (string) ($_POST['csv'] ?? ''),
            (string) $explotacion['id'],
            $usuarioId,
        );
        ponerMensaje('ok', 'Importados ' . $cuantos . ' gastos.');
    } catch (Throwable $e) {
        ponerMensaje('error', $e->getMessage());
    }
    redirigir(url('integracion'));
}

$vistas = listarVistasSql();

iniciarPagina('Integración', 'integracion');
cabeceraPagina(
    'Integración',
    'Otro programa puede leer el JSON de la API o dejar gastos en CSV. Las vistas SQL resumen cada módulo.',
);
?>

<section class="tarjeta">
    <h3 class="titulo-tarjeta">API</h3>
    <p class="ayuda-estadistica">Pide la ruta con la sesión ya iniciada.</p>
    <ul class="lista-registros">
        <li><span>api/consulta.php?ruta=panel</span><span class="texto-tierra">cifras y series</span></li>
        <li><span>api/consulta.php?ruta=gastos</span><span class="texto-tierra">también cosechas, liquidaciones, subvenciones</span></li>
        <li><span>api/consulta.php?ruta=salida</span><span class="texto-tierra">las cuatro tablas en un solo JSON</span></li>
        <li><span>api/consulta.php?ruta=estado</span><span class="texto-tierra">tablas y tamaño del archivo</span></li>
    </ul>
</section>

<section class="tarjeta" style="margin-top:1.5rem">
    <h3 class="titulo-tarjeta">Vistas</h3>
    <?php foreach ($vistas as $vista): ?>
        <?php $muestra = muestraVista($vista, 3); ?>
        <h4><?= esc($vista) ?></h4>
        <?php if (count($muestra) === 0): ?>
            <p class="ayuda-estadistica">Sin filas.</p>
        <?php else: ?>
            <div class="tabla-contenedor">
                <table class="tabla">
                    <thead>
                        <tr>
                            <?php foreach (array_keys($muestra[0]) as $columna): ?>
                                <th><?= esc((string) $columna) ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($muestra as $fila): ?>
                            <tr>
                                <?php foreach ($fila as $valor): ?>
                                    <td><?= esc((string) $valor) ?></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>
</section>

<section class="tarjeta" style="margin-top:1.5rem">
    <h3 class="titulo-tarjeta">Tablas del olivar</h3>
    <p class="ayuda-estadistica">Las tablas reales y a cuál apuntan. Solo lectura: el laboratorio es el sitio para probar otro modelo.</p>
    <div class="esquema-tablas">
        <?php foreach (esquemaTablasOlivar() as $tablaEsquema): ?>
            <article class="esquema-tabla">
                <h4><?= esc($tablaEsquema['nombre']) ?></h4>
                <ul>
                    <?php foreach ($tablaEsquema['columnas'] as $columnaEsquema): ?>
                        <li><?= esc($columnaEsquema['name']) ?> <span class="texto-tierra"><?= esc($columnaEsquema['type']) ?></span></li>
                    <?php endforeach; ?>
                </ul>
                <?php if ($tablaEsquema['apunta'] !== []): ?>
                    <p class="ayuda-estadistica">Apunta a <?= esc(implode(', ', $tablaEsquema['apunta'])) ?>.</p>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<section class="tarjeta" style="margin-top:1.5rem">
    <h3 class="titulo-tarjeta">Importar gastos</h3>
    <p class="ayuda-estadistica">
        <?php if ($explotacion === null): ?>
            Primero elige un olivar.
        <?php else: ?>
            Se cargan en <?= esc(etiquetaOlivarLista((string) $explotacion['nombre'], $explotacion['mote'] ?? null)) ?>.
            Una línea por gasto: <code>fecha;categoría;descripción;importe</code>
        <?php endif; ?>
    </p>
    <?php if ($explotacion !== null): ?>
        <form method="post" action="<?= esc(url('integracion')) ?>">
            <input type="hidden" name="accion" value="importar_gastos">
            <label class="campo">
                <span>CSV</span>
                <textarea name="csv" rows="6" placeholder="fecha;categoría;descripción;importe&#10;2025-04-01;Labores;Poda;80,00"></textarea>
            </label>
            <button type="submit" class="boton boton-primario">Importar</button>
        </form>
    <?php endif; ?>
</section>

<?php cerrarPagina(); ?>

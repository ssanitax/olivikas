<?php

$vista = vistaBalanceActiva();
$tipos = tiposInforme();
if ((string) ($_GET['formato'] ?? '') === 'zip') {
    emitirZipInformes((string) $_SESSION['usuario_id'], esVistaMiParte());
}

iniciarPagina('Extracción', 'extraccion');
cabeceraPagina(
    'Extracción de datos',
    'CSV, HTML y Markdown del informe visible, o un paquete con todas las tablas. La vista activa (total o solo lo mío) se respeta.',
);
selectorVistaBalance('extraccion');
?>

<section class="tarjeta">
    <h3 class="titulo-tarjeta">CSV</h3>
    <p class="ayuda-estadistica">Separador punto y coma y decimales con coma, para Excel en español.</p>
    <div class="fila-extraccion">
        <?php foreach ($tipos as $clave => $etiqueta): ?>
            <a class="boton boton-secundario" href="<?= esc(url('informes', ['tipo' => $clave, 'formato' => 'csv', 'vista' => $vista])) ?>">
                <?= esc($etiqueta) ?> .csv
            </a>
        <?php endforeach; ?>
        <a class="boton boton-primario" href="<?= esc(url('extraccion', ['formato' => 'zip', 'vista' => $vista])) ?>">Todas las tablas (.zip)</a>
    </div>
    <div class="fila-extraccion" style="margin-top:0.75rem">
        <?php foreach ($tipos as $clave => $etiqueta): ?>
            <a class="boton boton-secundario" href="<?= esc(url('informes', ['tipo' => $clave, 'formato' => 'html', 'vista' => $vista])) ?>"><?= esc($etiqueta) ?> .html</a>
            <a class="boton boton-secundario" href="<?= esc(url('informes', ['tipo' => $clave, 'formato' => 'md', 'vista' => $vista])) ?>"><?= esc($etiqueta) ?> .md</a>
        <?php endforeach; ?>
    </div>
</section>

<section class="tarjeta" style="margin-top:1.5rem">
    <h3 class="titulo-tarjeta">JSON</h3>
    <p class="ayuda-estadistica">Misma sesión de usuario. No hace falta otra contraseña.</p>
    <div class="fila-extraccion">
        <a class="boton boton-secundario" href="api/consulta.php?ruta=panel&amp;vista=<?= esc($vista) ?>">Panel</a>
        <?php foreach ($tipos as $clave => $etiqueta): ?>
            <a class="boton boton-secundario" href="api/consulta.php?ruta=<?= esc($clave) ?>&amp;vista=<?= esc($vista) ?>"><?= esc($etiqueta) ?></a>
        <?php endforeach; ?>
        <a class="boton boton-secundario" href="api/consulta.php?ruta=salida&amp;vista=<?= esc($vista) ?>">Toda la base</a>
        <a class="boton boton-secundario" href="api/consulta.php?ruta=estado">Estado de la base</a>
    </div>
</section>

<?php cerrarPagina(); ?>

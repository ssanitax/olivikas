<?php

$usuarioId = (string) $_SESSION['usuario_id'];
$esAdmin = !empty($_SESSION['es_admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = (string) ($_POST['accion'] ?? '');
    try {
        if ($accion === 'abrir') {
            abrirIncidencia($usuarioId, (string) ($_POST['titulo'] ?? ''), (string) ($_POST['detalle'] ?? ''));
            ponerMensaje('ok', 'Incidencia anotada.');
        }
        if ($accion === 'resolver') {
            resolverIncidencia(
                (string) ($_POST['id'] ?? ''),
                $usuarioId,
                $esAdmin,
                (string) ($_POST['solucion'] ?? ''),
            );
            ponerMensaje('ok', 'Incidencia resuelta.');
        }
    } catch (Throwable $e) {
        ponerMensaje('error', $e->getMessage());
    }
    redirigir(url('incidencias'));
}

$incidencias = listarIncidencias($usuarioId, $esAdmin);

iniciarPagina('Incidencias', 'incidencias');
cabeceraPagina(
    'Incidencias',
    'Anota lo que falla y deja escrita la solución cuando quede resuelto.',
);
?>

<section class="tarjeta">
    <h3 class="titulo-tarjeta">Nueva incidencia</h3>
    <form method="post" action="<?= esc(url('incidencias')) ?>">
        <input type="hidden" name="accion" value="abrir">
        <label class="campo">
            <span>Título</span>
            <input type="text" name="titulo" required>
        </label>
        <label class="campo">
            <span>Qué ha pasado</span>
            <textarea name="detalle" rows="3"></textarea>
        </label>
        <button type="submit" class="boton boton-primario">Anotar</button>
    </form>
</section>

<section class="tarjeta" style="margin-top:1.5rem">
    <h3 class="titulo-tarjeta">Listado</h3>
    <?php if (count($incidencias) === 0): ?>
        <p class="ayuda-estadistica">No hay incidencias.</p>
    <?php else: ?>
        <?php foreach ($incidencias as $incidencia): ?>
            <article class="aviso" style="margin-bottom:1rem">
                <strong><?= esc((string) $incidencia['titulo']) ?></strong>
                · <?= esc((string) $incidencia['estado']) ?>
                <?php if (!empty($incidencia['autor'])): ?>
                    · <?= esc((string) $incidencia['autor']) ?>
                <?php endif; ?>
                <?php if (!empty($incidencia['detalle'])): ?>
                    <p><?= esc((string) $incidencia['detalle']) ?></p>
                <?php endif; ?>
                <?php if ((string) $incidencia['estado'] === 'resuelta'): ?>
                    <p class="texto-tierra">Solución: <?= esc((string) ($incidencia['solucion'] ?? '')) ?></p>
                <?php else: ?>
                    <form method="post" action="<?= esc(url('incidencias')) ?>" class="filtros-informe">
                        <input type="hidden" name="accion" value="resolver">
                        <input type="hidden" name="id" value="<?= esc((string) $incidencia['id']) ?>">
                        <label class="campo">
                            <span>Solución</span>
                            <input type="text" name="solucion" required>
                        </label>
                        <button type="submit" class="boton boton-secundario">Resolver</button>
                    </form>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</section>

<?php cerrarPagina(); ?>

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
        if ($accion === 'reabrir') {
            reabrirIncidencia((string) ($_POST['id'] ?? ''), $usuarioId, $esAdmin);
            ponerMensaje('ok', 'Incidencia abierta de nuevo.');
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
    <h3 class="titulo-tarjeta">Tablero</h3>
    <p class="ayuda-estadistica">Arrastra una incidencia a la otra columna. Al resolverla hay que dejar escrita la solución.</p>
    <?php
    $columnas = ['abierta' => 'Abiertas', 'resuelta' => 'Resueltas'];
    ?>
    <div class="kanban" id="kanban-incidencias">
        <?php foreach ($columnas as $estado => $titulo): ?>
            <section class="kanban-columna" data-estado="<?= esc($estado) ?>">
                <h3><?= esc($titulo) ?></h3>
                <?php foreach ($incidencias as $incidencia): ?>
                    <?php if ((string) $incidencia['estado'] !== $estado) {
                        continue;
                    } ?>
                    <article class="kanban-tarjeta" draggable="true" data-id="<?= esc((string) $incidencia['id']) ?>">
                        <strong><?= esc((string) $incidencia['titulo']) ?></strong>
                        <?php if (!empty($incidencia['autor'])): ?>
                            <p class="texto-tierra"><?= esc((string) $incidencia['autor']) ?></p>
                        <?php endif; ?>
                        <?php if (!empty($incidencia['detalle'])): ?>
                            <p><?= esc((string) $incidencia['detalle']) ?></p>
                        <?php endif; ?>
                        <?php if ($estado === 'resuelta'): ?>
                            <p class="texto-tierra">Solución: <?= esc((string) ($incidencia['solucion'] ?? '')) ?></p>
                        <?php else: ?>
                            <label class="campo">
                                <span>Solución</span>
                                <input type="text" class="solucion-incidencia" placeholder="Cómo ha quedado">
                            </label>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php endforeach; ?>
    </div>
</section>
<script>
(function () {
    var tablero = document.getElementById('kanban-incidencias');
    if (!tablero) return;
    var origen = null;
    tablero.querySelectorAll('.kanban-tarjeta').forEach(function (tarjeta) {
        tarjeta.addEventListener('dragstart', function () { origen = tarjeta; });
    });
    tablero.querySelectorAll('.kanban-columna').forEach(function (columna) {
        columna.addEventListener('dragover', function (evento) { evento.preventDefault(); });
        columna.addEventListener('drop', function (evento) {
            evento.preventDefault();
            if (!origen) return;
            var destino = columna.dataset.estado;
            var actual = origen.parentElement.dataset.estado;
            if (destino === actual) return;
            var solucion = '';
            if (destino === 'resuelta') {
                var campo = origen.querySelector('.solucion-incidencia');
                solucion = campo ? campo.value.trim() : '';
                if (solucion === '') {
                    solucion = window.prompt('¿Cómo se ha resuelto?') || '';
                }
                if (solucion.trim() === '') return;
            }
            var datos = new FormData();
            datos.append('accion', destino === 'resuelta' ? 'resolver' : 'reabrir');
            datos.append('id', origen.dataset.id);
            datos.append('solucion', solucion);
            fetch('index.php?p=incidencias', { method: 'POST', body: datos, credentials: 'same-origin' })
                .then(function () { window.location.reload(); });
        });
    });
})();
</script>

<?php cerrarPagina(); ?>

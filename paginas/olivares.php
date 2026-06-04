<?php

$usuarioId = (string) $_SESSION['usuario_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    try {
        if ($accion === 'entrar_olivar' && !empty($_POST['explotacion_id'])) {
            entrarOlivar((string) $_POST['explotacion_id']);
            redirigir(url('resumen'));
        }

        if ($accion === 'crear_olivar' && !empty($_SESSION['es_admin'])) {
            $nombre = trim((string) ($_POST['nombre_olivar'] ?? ''));
            if ($nombre === '') {
                throw new RuntimeException('Escribe un nombre para el olivar.');
            }
            crearOlivarYAsignarme($nombre);
            ponerMensaje('ok', 'Olivar «' . $nombre . '» creado. Ya puedes meter gastos y cosechas.');
            redirigir(url('resumen'));
        }

        redirigir(url('olivares'));
    } catch (Throwable $e) {
        ponerMensaje('error', $e->getMessage());
        redirigir(url('olivares'));
    }
}

$olivares = olivaresConResumenParaUsuario($usuarioId);
$esAdmin = !empty($_SESSION['es_admin']);

iniciarPagina('Mis olivares', 'olivares');
cabeceraPagina(
    'Mis olivares',
    'Cada olivar es independiente: gastos, cosechas y liquidaciones no se mezclan. Elige uno para trabajar o añade otro (admin).',
);
?>

<?php if ($esAdmin): ?>
    <section class="tarjeta tarjeta-nuevo-olivar">
        <h3 class="titulo-tarjeta">Añadir olivar</h3>
        <form method="post" action="<?= esc(url('olivares')) ?>" class="fila-botones" style="align-items:flex-end">
            <input type="hidden" name="accion" value="crear_olivar">
            <label class="campo" style="flex:1;margin:0">
                <span>Nombre del olivar</span>
                <input type="text" name="nombre_olivar" required placeholder="Ej. Olivar del río, Finca norte…">
            </label>
            <button type="submit" class="boton boton-primario">Crear y abrir</button>
        </form>
    </section>
<?php endif; ?>

<?php if (count($olivares) === 0): ?>
    <section class="tarjeta vacio">
        <p><strong>No tienes olivares asignados</strong></p>
        <?php if ($esAdmin): ?>
            <p>Usa el formulario de arriba para crear el primero.</p>
        <?php else: ?>
            <p>Contacta con el administrador para que te vincule a un olivar.</p>
        <?php endif; ?>
    </section>
<?php else: ?>
    <div class="rejilla-olivares">
        <?php foreach ($olivares as $olivar): ?>
            <article class="tarjeta tarjeta-olivar<?= $olivar['activo'] ? ' olivar-activo' : '' ?>">
                <?php if ($olivar['activo']): ?>
                    <span class="etiqueta-activo">Activo ahora</span>
                <?php endif; ?>
                <h3 class="nombre-olivar"><?= esc($olivar['nombre']) ?></h3>
                <?php if ($olivar['participacion'] < 100): ?>
                    <p class="ayuda-estadistica">Tu participación: <?= esc((string) $olivar['participacion']) ?> %</p>
                <?php endif; ?>
                <dl class="mini-resumen">
                    <div>
                        <dt>Beneficio</dt>
                        <dd class="<?= $olivar['beneficio'] >= 0 ? 'importe-positivo' : 'importe-negativo' ?>">
                            <?= esc(formatearEuro($olivar['beneficio'])) ?>
                        </dd>
                    </div>
                    <div>
                        <dt>Kg pendientes</dt>
                        <dd class="texto-tierra"><?= esc(formatearKg($olivar['kilosPendientes'])) ?></dd>
                    </div>
                </dl>
                <form method="post" action="<?= esc(url('olivares')) ?>">
                    <input type="hidden" name="accion" value="entrar_olivar">
                    <input type="hidden" name="explotacion_id" value="<?= esc($olivar['id']) ?>">
                    <button type="submit" class="boton boton-primario" style="width:100%">
                        <?= $olivar['activo'] ? 'Ver resumen' : 'Entrar en este olivar' ?>
                    </button>
                </form>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php cerrarPagina(); ?>

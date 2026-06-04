<?php

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    try {
        if ($accion === 'crear_usuario') {
            $id = crearUsuario(
                (string) ($_POST['nombre'] ?? ''),
                (string) ($_POST['email'] ?? ''),
                (string) ($_POST['password'] ?? ''),
                !empty($_POST['es_admin']),
            );
            if (!empty($_POST['explotacion_id'])) {
                vincularUsuarioExplotacion(
                    $id,
                    (string) $_POST['explotacion_id'],
                    (float) ($_POST['participacion'] ?? 100),
                );
            }
            ponerMensaje('ok', 'Usuario creado.');
        }

        if ($accion === 'crear_explotacion') {
            $id = crearExplotacion((string) ($_POST['nombre_explotacion'] ?? ''));
            if (!empty($_POST['usuario_id'])) {
                vincularUsuarioExplotacion(
                    (string) $_POST['usuario_id'],
                    $id,
                    (float) ($_POST['participacion'] ?? 100),
                );
            }
            ponerMensaje('ok', 'Explotación creada.');
        }

        if ($accion === 'vincular') {
            vincularUsuarioExplotacion(
                (string) ($_POST['usuario_id'] ?? ''),
                (string) ($_POST['explotacion_id'] ?? ''),
                (float) ($_POST['participacion'] ?? 100),
            );
            ponerMensaje('ok', 'Usuario vinculado a la explotación.');
        }

        redirigir(url('admin'));
    } catch (Throwable $e) {
        ponerMensaje('error', $e->getMessage());
        redirigir(url('admin'));
    }
}

$usuarios = listarUsuarios();
$explotaciones = listarExplotaciones();

iniciarPagina('Administración', 'admin');
cabeceraPagina(
    'Administración',
    'Gestiona usuarios y explotaciones. Dos socios al 50 % deben compartir la misma explotación con participación 50.',
);
?>

<div class="rejilla-dos-columnas">
    <section class="tarjeta">
        <h3 class="titulo-tarjeta">Nuevo usuario</h3>
        <form method="post" action="<?= esc(url('admin')) ?>">
            <input type="hidden" name="accion" value="crear_usuario">
            <label class="campo">
                <span>Nombre</span>
                <input type="text" name="nombre" required>
            </label>
            <label class="campo">
                <span>Email</span>
                <input type="email" name="email" required>
            </label>
            <label class="campo">
                <span>Contraseña</span>
                <input type="password" name="password" minlength="6" required>
            </label>
            <label class="campo">
                <span>Explotación (opcional)</span>
                <select name="explotacion_id">
                    <option value="">— Sin asignar aún —</option>
                    <?php foreach ($explotaciones as $exp): ?>
                        <option value="<?= esc($exp['id']) ?>"><?= esc($exp['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="campo">
                <span>Participación (%)</span>
                <input type="number" name="participacion" min="1" max="100" value="100" step="1">
            </label>
            <label class="campo">
                <input type="checkbox" name="es_admin" value="1"> Es administrador
            </label>
            <button type="submit" class="boton boton-primario">Crear usuario</button>
        </form>
    </section>

    <section class="tarjeta">
        <h3 class="titulo-tarjeta">Nueva explotación</h3>
        <form method="post" action="<?= esc(url('admin')) ?>">
            <input type="hidden" name="accion" value="crear_explotacion">
            <label class="campo">
                <span>Nombre del olivar</span>
                <input type="text" name="nombre_explotacion" required>
            </label>
            <label class="campo">
                <span>Asignar a usuario (opcional)</span>
                <select name="usuario_id">
                    <option value="">— Nadie —</option>
                    <?php foreach ($usuarios as $u): ?>
                        <option value="<?= esc($u['id']) ?>"><?= esc($u['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="campo">
                <span>Participación (%)</span>
                <input type="number" name="participacion" min="1" max="100" value="100">
            </label>
            <button type="submit" class="boton boton-primario">Crear explotación</button>
        </form>
    </section>
</div>

<section class="tarjeta" style="margin-top:2rem">
    <h3 class="titulo-tarjeta">Vincular usuario a explotación</h3>
    <p class="ayuda-estadistica" style="margin-bottom:1rem">
        Para socios al 50 %: elige la misma explotación y pon participación <strong>50</strong> en ambos usuarios.
    </p>
    <form method="post" action="<?= esc(url('admin')) ?>" class="rejilla-campos">
        <input type="hidden" name="accion" value="vincular">
        <label class="campo">
            <span>Usuario</span>
            <select name="usuario_id" required>
                <?php foreach ($usuarios as $u): ?>
                    <option value="<?= esc($u['id']) ?>"><?= esc($u['nombre']) ?> (<?= esc($u['email']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="campo">
            <span>Explotación</span>
            <select name="explotacion_id" required>
                <?php foreach ($explotaciones as $exp): ?>
                    <option value="<?= esc($exp['id']) ?>"><?= esc($exp['nombre']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="campo">
            <span>Participación (%)</span>
            <input type="number" name="participacion" min="1" max="100" value="50" required>
        </label>
        <div class="fila-botones">
            <button type="submit" class="boton boton-primario">Guardar vínculo</button>
        </div>
    </form>
</section>

<?php foreach ($explotaciones as $exp): ?>
    <section class="tarjeta" style="margin-top:1.5rem">
        <h3 class="titulo-tarjeta"><?= esc($exp['nombre']) ?></h3>
        <?php $miembros = miembrosDeExplotacion($exp['id']); ?>
        <?php if (count($miembros) === 0): ?>
            <p class="ayuda-estadistica">Sin usuarios asignados.</p>
        <?php else: ?>
            <ul class="lista-registros">
                <?php foreach ($miembros as $m): ?>
                    <li>
                        <span><?= esc($m['nombre']) ?> · <?= esc($m['email']) ?></span>
                        <span class="texto-tierra"><?= (float) $m['participacion'] ?> %</span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
<?php endforeach; ?>

<?php cerrarPagina(); ?>

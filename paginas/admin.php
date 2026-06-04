<?php

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    try {
        if ($accion === 'crear_usuario') {
            $usuarioLogin = trim((string) ($_POST['usuario'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');
            $nombre = trim((string) ($_POST['nombre'] ?? ''));
            if ($usuarioLogin === '' || $password === '') {
                throw new RuntimeException('Usuario y contraseña son obligatorios.');
            }
            if ($nombre === '') {
                $nombre = $usuarioLogin;
            }
            crearUsuario($nombre, $usuarioLogin, $password, !empty($_POST['es_admin']));
            ponerMensaje('ok', 'Usuario creado.');
        }

        if ($accion === 'vincular') {
            vincularUsuarioExplotacion(
                (string) ($_POST['usuario_id'] ?? ''),
                (string) ($_POST['explotacion_id'] ?? ''),
                (float) ($_POST['participacion'] ?? 100),
            );
            ponerMensaje('ok', 'Usuario vinculado al olivar.');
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
    'Registra a quien vaya a usar la app. Cada persona crea sus olivares y elige con quién comparte cada uno.',
);
?>

<section class="tarjeta">
    <h3 class="titulo-tarjeta">Nuevo usuario</h3>
    <form method="post" action="<?= esc(url('admin')) ?>">
        <input type="hidden" name="accion" value="crear_usuario">
        <label class="campo">
            <span>Nombre visible (opcional)</span>
            <input type="text" name="nombre" placeholder="Ej. Lucía">
        </label>
        <label class="campo">
            <span>Usuario (para entrar)</span>
            <input type="text" name="usuario">
        </label>
        <label class="campo">
            <span>Contraseña</span>
            <input type="text" name="password">
        </label>
        <label class="campo">
            <input type="checkbox" name="es_admin" value="1"> Es administrador
        </label>
        <button type="submit" class="boton boton-primario">Crear usuario</button>
    </form>
</section>

<?php if (count($explotaciones) > 0): ?>
    <section class="tarjeta" style="margin-top:2rem">
        <h3 class="titulo-tarjeta">Vincular usuario a un olivar existente</h3>
        <p class="ayuda-estadistica" style="margin-bottom:1rem">
            Lo normal es que quien creó el olivar ya haya indicado los socios. Usa esto solo si hace falta añadir a alguien a mano.
        </p>
        <form method="post" action="<?= esc(url('admin')) ?>" class="rejilla-campos">
            <input type="hidden" name="accion" value="vincular">
            <label class="campo">
                <span>Usuario</span>
                <select name="usuario_id" required>
                    <?php foreach ($usuarios as $u): ?>
                        <option value="<?= esc($u['id']) ?>"><?= esc($u['nombre']) ?> (<?= esc($u['usuario']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="campo">
                <span>Olivar</span>
                <select name="explotacion_id" required>
                    <?php foreach ($explotaciones as $exp): ?>
                        <option value="<?= esc($exp['id']) ?>"><?= esc($exp['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="campo">
                <span>Su parte en ese olivar (%)</span>
                <input type="number" name="participacion" min="1" max="100" value="50">
            </label>
            <div class="fila-botones">
                <button type="submit" class="boton boton-primario">Vincular</button>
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
                            <span><?= esc($m['nombre']) ?> · <?= esc($m['usuario']) ?></span>
                            <span class="texto-tierra"><?= (float) $m['participacion'] ?> %</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
<?php endif; ?>

<?php cerrarPagina(); ?>

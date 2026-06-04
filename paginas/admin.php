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
            $id = crearUsuario(
                $nombre,
                $usuarioLogin,
                $password,
                !empty($_POST['es_admin']),
                (float) ($_POST['participacion'] ?? 100),
            );
            if (!empty($_POST['explotacion_id'])) {
                vincularUsuarioExplotacion($id, (string) $_POST['explotacion_id']);
            }
            ponerMensaje('ok', 'Usuario creado.');
        }

        if ($accion === 'crear_explotacion') {
            $id = crearExplotacion((string) ($_POST['nombre_explotacion'] ?? ''));
            if (!empty($_POST['usuario_id'])) {
                vincularUsuarioExplotacion((string) $_POST['usuario_id'], $id);
            }
            ponerMensaje('ok', 'Olivar creado.');
        }

        if ($accion === 'vincular') {
            vincularUsuarioExplotacion(
                (string) ($_POST['usuario_id'] ?? ''),
                (string) ($_POST['explotacion_id'] ?? ''),
            );
            ponerMensaje('ok', 'Usuario vinculado al olivar.');
        }

        if ($accion === 'vincular_todos') {
            $n = vincularUsuarioATodosLosOlivares((string) ($_POST['usuario_id'] ?? ''));
            ponerMensaje('ok', $n > 0
                ? "Acceso a {$n} olivar(es) nuevo(s). Ya ve todos los de la herencia."
                : 'Ese usuario ya tenía acceso a todos los olivares.');
        }

        if ($accion === 'participacion_usuario') {
            actualizarParticipacionUsuario(
                (string) ($_POST['usuario_id'] ?? ''),
                (float) ($_POST['participacion'] ?? 100),
            );
            ponerMensaje('ok', 'Participación actualizada.');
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
    'Herencia compartida: crea un usuario por hermana (50 % cada una) y dale acceso a todos los olivares.',
);
?>

<div class="rejilla-dos-columnas">
    <section class="tarjeta">
        <h3 class="titulo-tarjeta">Nuevo usuario</h3>
        <form method="post" action="<?= esc(url('admin')) ?>">
            <input type="hidden" name="accion" value="crear_usuario">
            <label class="campo">
                <span>Nombre visible (opcional)</span>
                <input type="text" name="nombre" placeholder="Ej. María">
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
                <span>Parte en la herencia (%)</span>
                <input type="number" name="participacion" min="1" max="100" value="50" step="1">
                <small class="ayuda-estadistica">50 para tu hermana; 100 solo si es administradora</small>
            </label>
            <label class="campo">
                <span>Primer olivar (opcional)</span>
                <select name="explotacion_id">
                    <option value="">— Sin asignar aún —</option>
                    <?php foreach ($explotaciones as $exp): ?>
                        <option value="<?= esc($exp['id']) ?>"><?= esc($exp['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="campo">
                <input type="checkbox" name="es_admin" value="1"> Es administrador
            </label>
            <button type="submit" class="boton boton-primario">Crear usuario</button>
        </form>
    </section>

    <section class="tarjeta">
        <h3 class="titulo-tarjeta">Nuevo olivar</h3>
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
            <button type="submit" class="boton boton-primario">Crear olivar</button>
        </form>
    </section>
</div>

<section class="tarjeta" style="margin-top:2rem">
    <h3 class="titulo-tarjeta">Vincular usuario a olivar</h3>
    <p class="ayuda-estadistica" style="margin-bottom:1rem">
        Las dos hermanas deben ver los mismos olivares. Usa «Acceso a todos» en la lista de usuarios.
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
        <div class="fila-botones">
            <button type="submit" class="boton boton-primario">Vincular</button>
        </div>
    </form>
</section>

<section class="tarjeta" style="margin-top:2rem">
    <h3 class="titulo-tarjeta">Usuarios</h3>
    <?php if (count($usuarios) === 0): ?>
        <p class="ayuda-estadistica">Aún no hay usuarios.</p>
    <?php else: ?>
        <ul class="lista-registros">
            <?php foreach ($usuarios as $u): ?>
                <li>
                    <span>
                        <?= esc($u['nombre']) ?> · <?= esc($u['usuario']) ?>
                        <?php if ((int) $u['es_admin'] === 1): ?>
                            <span class="texto-tierra">(admin)</span>
                        <?php endif; ?>
                    </span>
                    <div class="fila-acciones-usuario">
                        <form method="post" class="formulario-inline" style="gap:0.5rem">
                            <input type="hidden" name="accion" value="participacion_usuario">
                            <input type="hidden" name="usuario_id" value="<?= esc($u['id']) ?>">
                            <input type="number" name="participacion" min="1" max="100" value="<?= esc((string) (float) $u['participacion']) ?>" style="width:4rem" title="% herencia">
                            <span class="texto-tierra">%</span>
                            <button type="submit" class="boton boton-secundario" style="padding:0.25rem 0.5rem;font-size:0.85rem">Guardar</button>
                        </form>
                        <form method="post" class="formulario-inline">
                            <input type="hidden" name="accion" value="vincular_todos">
                            <input type="hidden" name="usuario_id" value="<?= esc($u['id']) ?>">
                            <button type="submit" class="boton boton-secundario" style="padding:0.25rem 0.5rem;font-size:0.85rem">Todos los olivares</button>
                        </form>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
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
                        <span class="texto-tierra"><?= (float) $m['participacion'] ?> % del total</span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
<?php endforeach; ?>

<?php cerrarPagina(); ?>

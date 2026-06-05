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

        if ($accion === 'crear_olivar') {
            $propietarios = propietariosDesdePost(
                $_POST['asignar'] ?? [],
                $_POST['parte'] ?? [],
            );
            $id = crearOlivarComoAdmin(
                (string) ($_POST['nombre_olivar'] ?? ''),
                $propietarios,
                trim((string) ($_POST['enlace_cartografia'] ?? '')),
                parseSuperficieM2((string) ($_POST['superficie_m2'] ?? '')),
                parseNumOlivas((string) ($_POST['num_olivas'] ?? '')),
                parseReferenciaCatastral((string) ($_POST['referencia_catastral'] ?? '')),
            );
            ponerMensaje('ok', 'Olivar creado y usuarios asignados.');
        }

        if ($accion === 'vincular') {
            vincularUsuarioExplotacion(
                (string) ($_POST['usuario_id'] ?? ''),
                (string) ($_POST['explotacion_id'] ?? ''),
                (float) ($_POST['participacion'] ?? 100),
            );
            ponerMensaje('ok', 'Usuario vinculado al olivar.');
        }

        if ($accion === 'renombrar_olivar') {
            renombrarExplotacion(
                (string) ($_POST['explotacion_id'] ?? ''),
                (string) ($_POST['nombre_olivar'] ?? ''),
            );
            ponerMensaje('ok', 'Nombre del olivar actualizado.');
        }

        if ($accion === 'cartografia_olivar') {
            actualizarCartografiaOlivar(
                (string) ($_POST['explotacion_id'] ?? ''),
                (string) ($_POST['enlace_cartografia'] ?? ''),
            );
            ponerMensaje('ok', 'Enlace de cartografía guardado.');
        }

        if ($accion === 'superficie_olivar') {
            actualizarSuperficieOlivasOlivar(
                (string) ($_POST['explotacion_id'] ?? ''),
                (string) ($_POST['superficie_m2'] ?? ''),
                (string) ($_POST['num_olivas'] ?? ''),
            );
            ponerMensaje('ok', 'Superficie y olivas guardadas.');
        }

        if ($accion === 'referencia_catastral_olivar') {
            actualizarReferenciaCatastralOlivar(
                (string) ($_POST['explotacion_id'] ?? ''),
                (string) ($_POST['referencia_catastral'] ?? ''),
            );
            ponerMensaje('ok', 'Referencia catastral guardada.');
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
    'Solo el administrador (cuenta del instalador) crea olivares y asigna usuarios con su porcentaje en cada uno.',
);
?>

<section class="tarjeta">
    <h3 class="titulo-tarjeta">Nuevo usuario</h3>
    <p class="ayuda-estadistica" style="margin-bottom:1rem">
        El primer usuario ya es admin (instalador). Aquí añades a tu hermana u otras personas.
    </p>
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
        <button type="submit" class="boton boton-primario">Crear usuario</button>
    </form>
</section>

<section class="tarjeta" style="margin-top:2rem">
    <h3 class="titulo-tarjeta">Nuevo olivar</h3>
    <?php if (count($usuarios) === 0): ?>
        <p class="ayuda-estadistica">Crea al menos un usuario antes de dar de alta olivares.</p>
    <?php else: ?>
        <form method="post" action="<?= esc(url('admin')) ?>">
            <input type="hidden" name="accion" value="crear_olivar">
            <label class="campo">
                <span>Nombre del olivar</span>
                <input type="text" name="nombre_olivar" required placeholder="Ej. Olivar del río, Finca norte…">
            </label>
            <label class="campo">
                <span>Enlace cartografía (opcional)</span>
                <input type="url" name="enlace_cartografia" placeholder="https://… (Google Maps, SIGPAC, Catastro…)">
            </label>
            <label class="campo">
                <span>Referencia catastral (opcional)</span>
                <input type="text" name="referencia_catastral" maxlength="30"
                    placeholder="Ej. 1234567VK1234S0001WX" autocapitalize="characters" spellcheck="false">
            </label>
            <div class="rejilla-campos">
                <label class="campo">
                    <span>Superficie (m²)</span>
                    <input type="number" name="superficie_m2" min="1" step="1" placeholder="Ej. 12500">
                </label>
                <label class="campo">
                    <span>Número de olivas</span>
                    <input type="number" name="num_olivas" min="1" step="1" placeholder="Ej. 340">
                </label>
            </div>
            <fieldset class="campo bloque-checkboxes">
                <legend class="bloque-checkboxes-titulo">Usuarios con acceso al olivar</legend>
                <p class="bloque-checkboxes-ayuda">
                    Marca <strong>Dar acceso</strong> para cada persona que entre en este olivar
                    e indica su <strong>% en olivar</strong> (ej. 50 y 50 entre hermanas).
                </p>
                <div class="tabla-checkboxes tabla-checkboxes--tres">
                    <div class="tabla-checkboxes-cabecera" aria-hidden="true">
                        <span>Dar acceso</span>
                        <span>Usuario</span>
                        <span>% olivar</span>
                    </div>
                    <?php foreach ($usuarios as $u): ?>
                        <label class="fila-checkbox">
                            <span class="col-check">
                                <input type="checkbox" name="asignar[]" value="<?= esc($u['id']) ?>"
                                    aria-label="Dar acceso a <?= esc($u['nombre']) ?>">
                            </span>
                            <span class="col-etiqueta">
                                <?= esc($u['nombre']) ?>
                                <span class="texto-tierra">(<?= esc($u['usuario']) ?>)</span>
                                <?php if ((int) $u['es_admin'] === 1): ?>
                                    <span class="texto-tierra"> · admin</span>
                                <?php endif; ?>
                            </span>
                            <span class="col-extra">
                                <input type="number" name="parte[<?= esc($u['id']) ?>]" min="1" max="100" value="50"
                                    aria-label="% de <?= esc($u['nombre']) ?> en este olivar">
                                <span class="sufijo-unidad">%</span>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>
            <p class="ayuda-estadistica">Ej. herencia al 50 %: marca las dos hermanas con 50 en cada una.</p>
            <button type="submit" class="boton boton-primario">Crear olivar</button>
        </form>
    <?php endif; ?>
</section>

<?php if (count($explotaciones) > 0): ?>
    <section class="tarjeta" style="margin-top:2rem">
        <h3 class="titulo-tarjeta">Olivares: datos</h3>
        <p class="ayuda-estadistica" style="margin-bottom:1rem">
            Nombre, cartografía, referencia catastral, superficie y número de olivas.
        </p>
        <ul class="lista-renombrar-olivares">
            <?php foreach ($explotaciones as $exp): ?>
                <li class="item-olivar-admin">
                    <form method="post" action="<?= esc(url('admin')) ?>" class="fila-dato-olivar">
                        <input type="hidden" name="accion" value="renombrar_olivar">
                        <input type="hidden" name="explotacion_id" value="<?= esc($exp['id']) ?>">
                        <label class="campo campo-nombre-olivar">
                            <span>Nombre del olivar</span>
                            <input type="text" name="nombre_olivar" value="<?= esc($exp['nombre']) ?>" required>
                        </label>
                        <button type="submit" class="boton boton-secundario">Guardar nombre</button>
                    </form>
                    <form method="post" action="<?= esc(url('admin')) ?>" class="fila-dato-olivar">
                        <input type="hidden" name="accion" value="cartografia_olivar">
                        <input type="hidden" name="explotacion_id" value="<?= esc($exp['id']) ?>">
                        <label class="campo campo-enlace-olivar">
                            <span>Enlace cartografía</span>
                            <input type="url" name="enlace_cartografia"
                                value="<?= esc((string) ($exp['enlace_cartografia'] ?? '')) ?>"
                                placeholder="https://…">
                        </label>
                        <button type="submit" class="boton boton-secundario">Guardar cartografía</button>
                    </form>
                    <form method="post" action="<?= esc(url('admin')) ?>" class="fila-dato-olivar">
                        <input type="hidden" name="accion" value="referencia_catastral_olivar">
                        <input type="hidden" name="explotacion_id" value="<?= esc($exp['id']) ?>">
                        <label class="campo campo-enlace-olivar">
                            <span>Referencia catastral</span>
                            <input type="text" name="referencia_catastral" maxlength="30"
                                value="<?= esc((string) ($exp['referencia_catastral'] ?? '')) ?>"
                                placeholder="Ej. 1234567VK1234S0001WX" autocapitalize="characters" spellcheck="false">
                        </label>
                        <button type="submit" class="boton boton-secundario">Guardar referencia</button>
                    </form>
                    <form method="post" action="<?= esc(url('admin')) ?>" class="fila-dato-olivar fila-dato-olivar--dos-campos">
                        <input type="hidden" name="accion" value="superficie_olivar">
                        <input type="hidden" name="explotacion_id" value="<?= esc($exp['id']) ?>">
                        <label class="campo campo-mitad">
                            <span>Superficie (m²)</span>
                            <input type="number" name="superficie_m2" min="1" step="1"
                                value="<?= ($exp['superficie_m2'] ?? null) !== null && $exp['superficie_m2'] !== ''
                                    ? esc((string) (int) (float) $exp['superficie_m2']) : '' ?>">
                        </label>
                        <label class="campo campo-mitad">
                            <span>Número de olivas</span>
                            <input type="number" name="num_olivas" min="1" step="1"
                                value="<?= ($exp['num_olivas'] ?? null) !== null && $exp['num_olivas'] !== ''
                                    ? esc((string) (int) $exp['num_olivas']) : '' ?>">
                        </label>
                        <button type="submit" class="boton boton-secundario">Guardar m² y olivas</button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>

    <section class="tarjeta" style="margin-top:2rem">
        <h3 class="titulo-tarjeta">Añadir usuario a un olivar ya creado</h3>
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

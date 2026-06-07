<?php

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    try {
        if ($accion === 'crear_usuario') {
            $usuarioLogin = trim((string) ($_POST['usuario'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');
            $nombre = trim((string) ($_POST['nombre'] ?? ''));
            $plan = (string) ($_POST['plan'] ?? 'basico');
            if ($usuarioLogin === '' || $password === '') {
                throw new RuntimeException('Usuario y contraseña son obligatorios.');
            }
            if ($nombre === '') {
                $nombre = $usuarioLogin;
            }
            crearUsuario($nombre, $usuarioLogin, $password, !empty($_POST['es_admin']), $plan);
            ponerMensaje('ok', 'Usuario creado.');
        }

        if ($accion === 'cambiar_plan') {
            $usuarioId = (string) ($_POST['usuario_id'] ?? '');
            $plan = (string) ($_POST['plan'] ?? 'pro');
            if ($usuarioId === '') {
                throw new RuntimeException('Usuario no indicado.');
            }
            actualizarPlanUsuario($usuarioId, $plan);
            if ($usuarioId === (string) $_SESSION['usuario_id']) {
                $_SESSION['plan'] = normalizarPlanUsuario($plan);
            }
            ponerMensaje('ok', 'Plan actualizado.');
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
                parseMoteOlivar((string) ($_POST['mote_olivar'] ?? '')),
            );
            ponerMensaje('ok', 'Olivar creado y usuarios asignados.');
        }

        if ($accion === 'guardar_datos_olivar') {
            $explotacionId = (string) ($_POST['explotacion_id'] ?? '');
            actualizarDatosOlivar(
                $explotacionId,
                (string) ($_POST['nombre_olivar'] ?? ''),
                (string) ($_POST['enlace_cartografia'] ?? ''),
                (string) ($_POST['referencia_catastral'] ?? ''),
                (string) ($_POST['superficie_m2'] ?? ''),
                (string) ($_POST['num_olivas'] ?? ''),
                (string) ($_POST['mote_olivar'] ?? ''),
            );
            actualizarPropietariosOlivar(
                $explotacionId,
                propietariosDesdePost($_POST['asignar'] ?? [], $_POST['parte'] ?? []),
            );
            ponerMensaje('ok', 'Datos del olivar guardados.');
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
            <input type="password" name="password" autocomplete="new-password">
        </label>
        <label class="campo">
            <span>Plan de contabilidad</span>
            <select name="plan">
                <option value="basico">Básico — año natural, conjunto, reparto por olivas, pagos a medias</option>
                <option value="pro">Pro — por olivar, cosecha y % real</option>
            </select>
        </label>
        <button type="submit" class="boton boton-primario">Crear usuario</button>
    </form>
</section>

<section class="tarjeta" style="margin-top:2rem">
    <h3 class="titulo-tarjeta">Usuarios</h3>
    <?php if (count($usuarios) === 0): ?>
        <p class="ayuda-estadistica">Aún no hay usuarios.</p>
    <?php else: ?>
        <div class="tabla-contenedor">
            <table class="tabla">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Usuario</th>
                        <th>Plan</th>
                        <th>Cambiar plan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($usuarios as $u): ?>
                        <tr>
                            <td>
                                <?= esc($u['nombre']) ?>
                                <?php if ((int) $u['es_admin'] === 1): ?>
                                    <span class="texto-tierra"> · admin</span>
                                <?php endif; ?>
                            </td>
                            <td><?= esc($u['usuario']) ?></td>
                            <td><?= esc(etiquetaPlanUsuario((string) ($u['plan'] ?? 'pro'))) ?></td>
                            <td>
                                <form method="post" action="<?= esc(url('admin')) ?>" class="form-inline-plan">
                                    <input type="hidden" name="accion" value="cambiar_plan">
                                    <input type="hidden" name="usuario_id" value="<?= esc($u['id']) ?>">
                                    <select name="plan">
                                        <option value="basico" <?= normalizarPlanUsuario((string) ($u['plan'] ?? 'pro')) === 'basico' ? 'selected' : '' ?>>Básico</option>
                                        <option value="pro" <?= normalizarPlanUsuario((string) ($u['plan'] ?? 'pro')) === 'pro' ? 'selected' : '' ?>>Pro</option>
                                    </select>
                                    <button type="submit" class="boton boton-secundario">Guardar</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="ayuda-estadistica" style="margin-top:1rem">
            <strong>Básico:</strong> contabilidad por año calendario, todo conjunto, reparto siempre por olivas, pagos a medias (50 %); sin kg, litros ni comparativa por olivar.
            <strong>Pro:</strong> comportamiento actual (por olivar, cosecha, % en copropiedad).
        </p>
    <?php endif; ?>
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
                <span>Mote (opcional)</span>
                <input type="text" name="mote_olivar" maxlength="120"
                    placeholder="Ej. El Carrascal, La Dehesilla…">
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
                    <input type="text" name="superficie_m2" inputmode="decimal"
                        placeholder="Ej. 12.500 o 12500,5" autocomplete="off">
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
            Modifica datos, dueños y % de cada olivar; pulsa <strong>Guardar cambios</strong> en su tarjeta.
        </p>
        <ul class="lista-renombrar-olivares">
            <?php foreach ($explotaciones as $exp):
                $miembros = miembrosDeExplotacion($exp['id']);
                $partePorUsuario = [];
                foreach ($miembros as $m) {
                    $partePorUsuario[$m['id']] = (float) $m['participacion'];
                }
            ?>
                <li class="item-olivar-admin">
                    <form method="post" action="<?= esc(url('admin')) ?>" class="form-datos-olivar">
                        <input type="hidden" name="accion" value="guardar_datos_olivar">
                        <input type="hidden" name="explotacion_id" value="<?= esc($exp['id']) ?>">
                        <label class="campo">
                            <span>Nombre del olivar</span>
                            <input type="text" name="nombre_olivar" value="<?= esc($exp['nombre']) ?>" required>
                        </label>
                        <label class="campo">
                            <span>Mote (opcional)</span>
                            <input type="text" name="mote_olivar" maxlength="120"
                                value="<?= esc((string) ($exp['mote'] ?? '')) ?>"
                                placeholder="Ej. El Carrascal, La Dehesilla…">
                        </label>
                        <label class="campo">
                            <span>Enlace cartografía</span>
                            <input type="url" name="enlace_cartografia"
                                value="<?= esc((string) ($exp['enlace_cartografia'] ?? '')) ?>"
                                placeholder="https://… (Google Maps, SIGPAC, Catastro…)">
                        </label>
                        <label class="campo">
                            <span>Referencia catastral</span>
                            <input type="text" name="referencia_catastral" maxlength="30"
                                value="<?= esc((string) ($exp['referencia_catastral'] ?? '')) ?>"
                                placeholder="Ej. 1234567VK1234S0001WX" autocapitalize="characters" spellcheck="false">
                        </label>
                        <div class="rejilla-campos">
                            <label class="campo">
                                <span>Superficie (m²)</span>
                                <input type="text" name="superficie_m2" inputmode="decimal" autocomplete="off"
                                    value="<?= esc(formatearSuperficieM2Campo(
                                        ($exp['superficie_m2'] ?? null) !== null && $exp['superficie_m2'] !== ''
                                            ? (float) $exp['superficie_m2'] : null,
                                    )) ?>">
                            </label>
                            <label class="campo">
                                <span>Número de olivas</span>
                                <input type="number" name="num_olivas" min="1" step="1"
                                    value="<?= ($exp['num_olivas'] ?? null) !== null && $exp['num_olivas'] !== ''
                                        ? esc((string) (int) $exp['num_olivas']) : '' ?>">
                            </label>
                        </div>
                        <?php if (count($usuarios) > 0): ?>
                            <fieldset class="campo bloque-checkboxes">
                                <legend class="bloque-checkboxes-titulo">Dueños / usuarios con acceso</legend>
                                <?php if (count($miembros) > 0): ?>
                                    <p class="bloque-checkboxes-ayuda">
                                        <?php
                                        $nombresDueños = array_map(
                                            fn (array $m) => $m['nombre'] . ' (' . (int) $m['participacion'] . ' %)',
                                            $miembros,
                                        );
                                        echo esc(implode(' · ', $nombresDueños));
                                        ?>
                                    </p>
                                <?php endif; ?>
                                <div class="tabla-checkboxes tabla-checkboxes--tres">
                                    <div class="tabla-checkboxes-cabecera" aria-hidden="true">
                                        <span>Acceso</span>
                                        <span>Usuario</span>
                                        <span>% olivar</span>
                                    </div>
                                    <?php foreach ($usuarios as $u):
                                        $tieneAcceso = isset($partePorUsuario[$u['id']]);
                                    ?>
                                        <label class="fila-checkbox">
                                            <span class="col-check">
                                                <input type="checkbox" name="asignar[]" value="<?= esc($u['id']) ?>"
                                                    <?= $tieneAcceso ? 'checked' : '' ?>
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
                                                <input type="number" name="parte[<?= esc($u['id']) ?>]" min="1" max="100"
                                                    value="<?= $tieneAcceso ? (int) $partePorUsuario[$u['id']] : 50 ?>"
                                                    aria-label="% de <?= esc($u['nombre']) ?> en este olivar">
                                                <span class="sufijo-unidad">%</span>
                                            </span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </fieldset>
                        <?php endif; ?>
                        <div class="fila-botones">
                            <button type="submit" class="boton boton-primario">Guardar cambios</button>
                        </div>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>

<?php cerrarPagina(); ?>

<?php

/**
 * @param array<string, mixed>|null $olivar
 * @param list<array<string, mixed>> $usuarios
 * @param array<string, float> $conAcceso
 */
function formularioOlivarAdmin(?array $olivar, array $usuarios, array $conAcceso): void
{
    $nuevo = $olivar === null;
    $valor = static function (string $clave) use ($olivar, $nuevo): string {
        if ($nuevo || !isset($olivar[$clave]) || $olivar[$clave] === null) {
            return '';
        }

        return (string) $olivar[$clave];
    };
    ?>
    <form method="post" action="<?= esc(url('admin', ['seccion' => 'olivares'])) ?>" class="form-datos-olivar">
        <input type="hidden" name="accion" value="<?= $nuevo ? 'crear_olivar' : 'guardar_datos_olivar' ?>">
        <?php if (!$nuevo): ?>
            <input type="hidden" name="explotacion_id" value="<?= esc((string) $olivar['id']) ?>">
        <?php endif; ?>
        <div class="rejilla-campos">
            <label class="campo">
                <span>Nombre</span>
                <input type="text" name="nombre_olivar" required
                    value="<?= esc($valor('nombre')) ?>"
                    placeholder="Ej. El Carrascal">
            </label>
            <label class="campo">
                <span>Mote</span>
                <input type="text" name="mote_olivar" maxlength="120"
                    value="<?= esc($valor('mote')) ?>"
                    placeholder="Ej. La Dehesilla">
            </label>
        </div>
        <div class="rejilla-campos">
            <label class="campo">
                <span>Superficie (m²)</span>
                <input type="text" name="superficie_m2" inputmode="decimal" autocomplete="off"
                    value="<?= esc($nuevo ? '' : formatearSuperficieM2Campo(
                        ($olivar['superficie_m2'] ?? null) !== null && $olivar['superficie_m2'] !== ''
                            ? (float) $olivar['superficie_m2'] : null,
                    )) ?>"
                    placeholder="Ej. 12.500">
            </label>
            <label class="campo">
                <span>Olivas</span>
                <input type="number" name="num_olivas" min="1" step="1"
                    value="<?= !$nuevo && ($olivar['num_olivas'] ?? null) !== null && $olivar['num_olivas'] !== ''
                        ? esc((string) (int) $olivar['num_olivas']) : '' ?>"
                    placeholder="Ej. 80">
            </label>
        </div>
        <label class="campo">
            <span>Referencia catastral</span>
            <input type="text" name="referencia_catastral" maxlength="30"
                value="<?= esc($valor('referencia_catastral')) ?>"
                placeholder="Ej. 1234567VK1234S0001WX" autocapitalize="characters" spellcheck="false">
        </label>
        <label class="campo">
            <span>Enlace del mapa</span>
            <input type="url" name="enlace_cartografia"
                value="<?= esc($valor('enlace_cartografia')) ?>"
                placeholder="https://…">
        </label>
        <?php if (count($usuarios) > 0): ?>
            <fieldset class="admin-accesos">
                <legend>Quién puede verlo</legend>
                <?php foreach ($usuarios as $u): ?>
                    <label class="admin-acceso">
                        <input type="checkbox" name="asignar[]" value="<?= esc($u['id']) ?>"
                            <?= isset($conAcceso[$u['id']]) ? 'checked' : '' ?>>
                        <span>
                            <?= esc($u['nombre']) ?>
                            <span class="texto-tierra"><?= esc($u['usuario']) ?></span>
                            <?php if ((int) $u['es_admin'] === 1): ?>
                                <span class="texto-tierra">· administra</span>
                            <?php endif; ?>
                        </span>
                    </label>
                <?php endforeach; ?>
            </fieldset>
        <?php endif; ?>
        <div class="fila-botones">
            <button type="submit" class="boton boton-primario"><?= $nuevo ? 'Crear olivar' : 'Guardar olivar' ?></button>
        </div>
    </form>
    <?php
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    $seccionVuelta = 'olivares';
    $paramsVuelta = [];

    try {
        if ($accion === 'crear_usuario') {
            $seccionVuelta = 'personas';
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
            ponerMensaje('ok', 'Persona creada.');
        }

        if ($accion === 'guardar_modulos') {
            $seccionVuelta = 'modulos';
            $visibles = $_POST['visible'] ?? [];
            $visibles = is_array($visibles) ? $visibles : [];
            guardarModulosOcultos(array_values(array_diff(array_keys(modulosOcultables()), $visibles)));
            ponerMensaje('ok', 'Módulos guardados. Los datos siguen en su sitio.');
        }

        if ($accion === 'guardar_parametros') {
            $seccionVuelta = 'apariencia';
            $marca = trim((string) ($_POST['marca'] ?? ''));
            $eslogan = trim((string) ($_POST['eslogan'] ?? ''));
            $color = trim((string) ($_POST['color_acento'] ?? ''));
            if ($marca === '') {
                $marca = 'Olivikas';
            }
            if ($eslogan === '') {
                $eslogan = 'Tus olivares, en números';
            }
            if ($color !== '' && !preg_match('/^#[0-9A-Fa-f]{6}$/', $color)) {
                throw new RuntimeException('El color debe ser un código hexadecimal, por ejemplo #434d2e.');
            }
            $margen = str_replace(',', '.', trim((string) ($_POST['margen'] ?? '')));
            if ($margen !== '' && (!is_numeric($margen) || (float) $margen < 0 || (float) $margen > 4)) {
                throw new RuntimeException('El margen es un número entre 0 y 4.');
            }
            guardarParametro('marca', $marca);
            guardarParametro('eslogan', $eslogan);
            guardarParametro('color_acento', $color);
            guardarParametro('margen', $margen);
            ponerMensaje('ok', 'Apariencia guardada.');
        }

        if ($accion === 'crear_olivar') {
            $seccionVuelta = 'olivares';
            crearOlivarComoAdmin(
                (string) ($_POST['nombre_olivar'] ?? ''),
                propietariosDesdePost($_POST['asignar'] ?? [], $_POST['parte'] ?? []),
                trim((string) ($_POST['enlace_cartografia'] ?? '')),
                parseSuperficieM2((string) ($_POST['superficie_m2'] ?? '')),
                parseNumOlivas((string) ($_POST['num_olivas'] ?? '')),
                parseReferenciaCatastral((string) ($_POST['referencia_catastral'] ?? '')),
                parseMoteOlivar((string) ($_POST['mote_olivar'] ?? '')),
            );
            ponerMensaje('ok', 'Olivar creado.');
        }

        if ($accion === 'guardar_datos_olivar') {
            $seccionVuelta = 'olivares';
            $explotacionId = (string) ($_POST['explotacion_id'] ?? '');
            $paramsVuelta['olivar'] = $explotacionId;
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
            ponerMensaje('ok', 'Olivar guardado.');
        }

        redirigir(url('admin', array_merge(['seccion' => $seccionVuelta], $paramsVuelta)));
    } catch (Throwable $e) {
        ponerMensaje('error', $e->getMessage());
        redirigir(url('admin', array_merge(['seccion' => $seccionVuelta], $paramsVuelta)));
    }
}

$secciones = [
    'olivares' => 'Olivares',
    'personas' => 'Personas',
    'apariencia' => 'Apariencia',
    'modulos' => 'Módulos',
];
$seccion = (string) ($_GET['seccion'] ?? 'olivares');
if (!isset($secciones[$seccion])) {
    $seccion = 'olivares';
}
$olivarAbierto = (string) ($_GET['olivar'] ?? '');

$usuarios = listarUsuarios();
$explotaciones = listarExplotaciones();

iniciarPagina('Administración', 'admin');
cabeceraPagina(
    'Administración',
    'Los olivares, las personas, el aspecto y qué módulos se ven en el menú.',
);
?>

<nav class="admin-menu" aria-label="Apartados de administración">
    <?php foreach ($secciones as $clave => $etiqueta): ?>
        <a href="<?= esc(url('admin', ['seccion' => $clave])) ?>"
            class="<?= $seccion === $clave ? 'activo' : '' ?>"
            <?= $seccion === $clave ? 'aria-current="page"' : '' ?>>
            <?= esc($etiqueta) ?>
        </a>
    <?php endforeach; ?>
</nav>

<?php if ($seccion === 'personas'): ?>
    <section class="tarjeta">
        <h3 class="titulo-tarjeta">Quién entra</h3>
        <?php if (count($usuarios) === 0): ?>
            <p class="ayuda-estadistica">Todavía no hay nadie.</p>
        <?php else: ?>
            <ul class="admin-personas">
                <?php foreach ($usuarios as $u): ?>
                    <li>
                        <strong><?= esc($u['nombre']) ?></strong>
                        <span class="texto-tierra"><?= esc($u['usuario']) ?></span>
                        <?php if ((int) $u['es_admin'] === 1): ?>
                            <span class="admin-etiqueta">Administra</span>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <details class="admin-pliegue">
        <summary><span class="admin-pliegue-titulo">Añadir persona</span></summary>
        <div class="admin-pliegue-cuerpo">
            <p class="ayuda-estadistica">Entra con su usuario y contraseña. En Olivares marcas qué fincas ve.</p>
            <form method="post" action="<?= esc(url('admin', ['seccion' => 'personas'])) ?>">
                <input type="hidden" name="accion" value="crear_usuario">
                <div class="rejilla-campos">
                    <label class="campo">
                        <span>Nombre</span>
                        <input type="text" name="nombre" placeholder="Ej. Lucía">
                    </label>
                    <label class="campo">
                        <span>Usuario</span>
                        <input type="text" name="usuario" autocomplete="off">
                    </label>
                </div>
                <label class="campo">
                    <span>Contraseña</span>
                    <input type="password" name="password" autocomplete="new-password">
                </label>
                <button type="submit" class="boton boton-primario">Crear persona</button>
            </form>
        </div>
    </details>

<?php elseif ($seccion === 'apariencia'): ?>
    <section class="tarjeta">
        <h3 class="titulo-tarjeta">Cómo se ve</h3>
        <p class="ayuda-estadistica">El nombre de arriba, el color y el aire alrededor de la página. Si dejas el color vacío, se queda el verde.</p>
        <form method="post" action="<?= esc(url('admin', ['seccion' => 'apariencia'])) ?>">
            <input type="hidden" name="accion" value="guardar_parametros">
            <div class="rejilla-campos">
                <label class="campo">
                    <span>Nombre</span>
                    <input type="text" name="marca" value="<?= esc(parametroApp('marca', 'Olivikas')) ?>">
                </label>
                <label class="campo">
                    <span>Frase</span>
                    <input type="text" name="eslogan" value="<?= esc(parametroApp('eslogan', 'Tus olivares, en números')) ?>">
                </label>
            </div>
            <div class="rejilla-campos">
                <label class="campo">
                    <span>Color</span>
                    <input type="text" name="color_acento" value="<?= esc(parametroApp('color_acento', '')) ?>" placeholder="#434d2e">
                </label>
                <label class="campo">
                    <span>Margen (de 0 a 4)</span>
                    <input type="text" name="margen" value="<?= esc(parametroApp('margen', '')) ?>" placeholder="2">
                </label>
            </div>
            <button type="submit" class="boton boton-primario">Guardar apariencia</button>
        </form>
    </section>

<?php elseif ($seccion === 'modulos'): ?>
    <?php $ocultos = modulosOcultos(); ?>
    <section class="tarjeta">
        <h3 class="titulo-tarjeta">Qué se ve en el menú</h3>
        <p class="ayuda-estadistica">Lo que desmarques desaparece del menú. Las cifras y los apuntes se quedan.</p>
        <form method="post" action="<?= esc(url('admin', ['seccion' => 'modulos'])) ?>">
            <input type="hidden" name="accion" value="guardar_modulos">
            <div class="opciones-campo" style="flex-direction:column;align-items:flex-start">
                <?php foreach (modulosOcultables() as $claveModulo => $etiquetaModulo): ?>
                    <label>
                        <input type="checkbox" name="visible[]" value="<?= esc($claveModulo) ?>" <?= in_array($claveModulo, $ocultos, true) ? '' : 'checked' ?>>
                        <?= esc($etiquetaModulo) ?>
                    </label>
                <?php endforeach; ?>
            </div>
            <button type="submit" class="boton boton-primario" style="margin-top:0.8rem">Guardar módulos</button>
        </form>
    </section>
<?php else: ?>
    <?php if (count($usuarios) === 0): ?>
        <section class="tarjeta">
            <p>Primero crea una persona. Después podrás dar de alta olivares.</p>
            <p><a href="<?= esc(url('admin', ['seccion' => 'personas'])) ?>">Ir a Personas</a></p>
        </section>
    <?php else: ?>
        <details class="admin-pliegue">
            <summary><span class="admin-pliegue-titulo">Añadir olivar</span></summary>
            <div class="admin-pliegue-cuerpo">
                <?php formularioOlivarAdmin(null, $usuarios, []); ?>
            </div>
        </details>
    <?php endif; ?>

    <?php if (count($explotaciones) === 0): ?>
        <p class="ayuda-estadistica">Todavía no hay olivares.</p>
    <?php else: ?>
        <ul class="admin-lista">
            <?php foreach ($explotaciones as $exp):
                $miembros = miembrosDeExplotacion($exp['id']);
                $conAcceso = [];
                foreach ($miembros as $miembro) {
                    $conAcceso[$miembro['id']] = (float) $miembro['participacion'];
                }
                $resumen = [];
                if (($exp['num_olivas'] ?? null) !== null && $exp['num_olivas'] !== '') {
                    $resumen[] = formatearOlivas((int) $exp['num_olivas']);
                }
                if (($exp['superficie_m2'] ?? null) !== null && $exp['superficie_m2'] !== '') {
                    $superficie = formatearSuperficieM2((float) $exp['superficie_m2']);
                    if ($superficie !== '—') {
                        $resumen[] = $superficie;
                    }
                }
                $nombres = array_column($miembros, 'nombre');
                $resumen[] = $nombres === [] ? 'Nadie entra' : implode(', ', $nombres);
                $abierto = $olivarAbierto === (string) $exp['id'];
                ?>
                <li>
                    <details class="admin-pliegue" <?= $abierto ? 'open' : '' ?>>
                        <summary>
                            <span class="admin-pliegue-titulo">
                                <?= esc($exp['nombre']) ?>
                                <?php if (!empty($exp['mote'])): ?>
                                    <span class="texto-tierra"><?= esc((string) $exp['mote']) ?></span>
                                <?php endif; ?>
                            </span>
                            <span class="admin-pliegue-meta"><?= esc(implode(' · ', $resumen)) ?></span>
                        </summary>
                        <div class="admin-pliegue-cuerpo">
                            <?php formularioOlivarAdmin($exp, $usuarios, $conAcceso); ?>
                        </div>
                    </details>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
<?php endif; ?>

<?php cerrarPagina(); ?>

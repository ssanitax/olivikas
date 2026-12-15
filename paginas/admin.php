<?php

/**
 * @param array<string, mixed>|null $olivar
 * @param list<array<string, mixed>> $usuarios
 * @param array<string, array{participacion: float, olivas: ?int}> $conAcceso dueños actuales, por id de usuario
 */
function formularioOlivarAdmin(?array $olivar, array $usuarios, array $conAcceso): void
{
    $nuevo = $olivar === null;
    $modoReparto = normalizarModoReparto((string) ($olivar['modo_reparto'] ?? 'porcentaje'));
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
        <fieldset class="admin-accesos" data-ayuda="<?= esc(urlAyuda('admin', 'sigpac-detalle')) ?>">
            <legend>SIGPAC (opcional)<?= enlaceAyuda('sigpac-detalle', 'Los cinco números del recinto (provincia, municipio, polígono, parcela y recinto), como en la PAC.', 'admin') ?></legend>
            <p class="ayuda-estadistica">
                Los cinco números del recinto, tal como salen en la solicitud de la PAC o en el
                <a href="https://sigpac.mapa.gob.es/fega/visor/" target="_blank" rel="noopener noreferrer">visor SIGPAC</a> (gratuito, sin registro).
                <?php if (!$nuevo && enlaceVisorSigpac($olivar) !== null): ?>
                    · <a href="<?= esc((string) enlaceVisorSigpac($olivar)) ?>" target="_blank" rel="noopener noreferrer">Ver este recinto en el mapa</a>
                <?php endif; ?>
            </p>
            <div class="rejilla-sigpac">
                <?php foreach (CAMPOS_SIGPAC as $claveSigpac => $etiquetaSigpac): ?>
                    <label class="campo">
                        <span><?= esc($etiquetaSigpac) ?></span>
                        <input type="text" name="sigpac_<?= esc($claveSigpac) ?>" inputmode="numeric" maxlength="6" autocomplete="off"
                            value="<?= esc($valor('sigpac_' . $claveSigpac)) ?>">
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>
        <label class="campo">
            <span>Enlace del mapa</span>
            <input type="url" name="enlace_cartografia"
                value="<?= esc($valor('enlace_cartografia')) ?>"
                placeholder="https://…">
        </label>
        <?php if (count($usuarios) > 0): ?>
            <fieldset class="admin-accesos" data-reparto data-ayuda="<?= esc(urlAyuda('admin', 'reparto')) ?>">
                <legend>Dueños y reparto<?= enlaceAyuda('reparto', 'Por porcentaje (tiene que sumar 100) o por número de olivas. «Solo ver»: lo ve sin ser dueño.', 'admin') ?></legend>
                <p class="ayuda-estadistica">Marca quién entra en este olivar. Con un solo dueño es el 100 %; con dos o más, elige cómo se reparte. «Solo ver» es para quien lo mira sin ser dueño (0 %): no puede añadir ni cambiar nada.</p>
                <div class="reparto-modo">
                    <label><input type="radio" name="modo_reparto" value="porcentaje" <?= $modoReparto === 'porcentaje' ? 'checked' : '' ?>> Por porcentaje</label>
                    <label><input type="radio" name="modo_reparto" value="olivas" <?= $modoReparto === 'olivas' ? 'checked' : '' ?>> Por número de olivas</label>
                </div>
                <?php foreach ($usuarios as $u): ?>
                    <?php
                    $esDueno = isset($conAcceso[$u['id']]);
                    $soloVe = $esDueno && (float) $conAcceso[$u['id']]['participacion'] <= 0;
                    $pctDueno = $esDueno && !$soloVe ? rtrim(rtrim(number_format((float) $conAcceso[$u['id']]['participacion'], 2, ',', ''), '0'), ',') : '';
                    $olivasDueno = $esDueno && $conAcceso[$u['id']]['olivas'] !== null ? (string) $conAcceso[$u['id']]['olivas'] : '';
                    ?>
                    <div class="admin-acceso reparto-fila">
                        <label class="reparto-persona">
                            <input type="checkbox" name="asignar[]" value="<?= esc($u['id']) ?>" <?= $esDueno ? 'checked' : '' ?>>
                            <span>
                                <?= esc($u['nombre']) ?>
                                <span class="texto-tierra"><?= esc($u['usuario']) ?></span>
                                <?php if ((int) $u['es_admin'] === 1): ?>
                                    <span class="texto-tierra">· administra</span>
                                <?php endif; ?>
                            </span>
                        </label>
                        <label class="reparto-solo-ver" title="Lo ve todo, pero no es dueño: no cuenta en el reparto y no puede cambiar nada.">
                            <input type="checkbox" name="solo_ver[]" value="<?= esc($u['id']) ?>" <?= $soloVe ? 'checked' : '' ?>>
                            <span>Solo ver</span>
                        </label>
                        <label class="reparto-valor" data-modo="porcentaje">
                            <input type="text" name="parte[<?= esc($u['id']) ?>]" inputmode="decimal" autocomplete="off"
                                value="<?= esc($pctDueno) ?>" placeholder="Ej. 33,33" aria-label="Porcentaje de <?= esc($u['nombre']) ?>">
                            <span>%</span>
                        </label>
                        <label class="reparto-valor" data-modo="olivas">
                            <input type="number" name="olivas_dueno[<?= esc($u['id']) ?>]" min="1" step="1"
                                value="<?= esc($olivasDueno) ?>" placeholder="Ej. 120" aria-label="Olivas de <?= esc($u['nombre']) ?>">
                            <span>olivas</span>
                        </label>
                    </div>
                <?php endforeach; ?>
                <p class="reparto-suma" data-suma aria-live="polite"></p>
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
            if ($usuarioLogin === '') {
                throw new RuntimeException('El nombre de usuario es obligatorio.');
            }
            crearUsuario($nombre, $usuarioLogin, $password, !empty($_POST['es_admin']));
            ponerMensaje('ok', 'Persona creada.');
        }

        if ($accion === 'cargar_datos_prueba') {
            $seccionVuelta = 'prueba';
            $cargados = cargarDatosDePrueba();
            ponerMensaje('ok', 'Datos de prueba cargados: ' . $cargados['usuarios'] . ' personas y ' . $cargados['olivares'] . ' olivares.');
        }

        if ($accion === 'borrar_datos_prueba') {
            $seccionVuelta = 'prueba';
            borrarDatosDePrueba();
            ponerMensaje('ok', 'Datos de prueba borrados.');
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
            $modoReparto = normalizarModoReparto((string) ($_POST['modo_reparto'] ?? 'porcentaje'));
            $sigpac = sigpacDesdePost($_POST);
            $olivarNuevoId = crearOlivarComoAdmin(
                (string) ($_POST['nombre_olivar'] ?? ''),
                propietariosDesdePost($_POST['asignar'] ?? [], $_POST['parte'] ?? [], $modoReparto, $_POST['olivas_dueno'] ?? [], $_POST['solo_ver'] ?? []),
                trim((string) ($_POST['enlace_cartografia'] ?? '')),
                parseSuperficieM2((string) ($_POST['superficie_m2'] ?? '')),
                parseNumOlivas((string) ($_POST['num_olivas'] ?? '')),
                parseReferenciaCatastral((string) ($_POST['referencia_catastral'] ?? '')),
                parseMoteOlivar((string) ($_POST['mote_olivar'] ?? '')),
                $modoReparto,
            );
            guardarSigpacOlivar($olivarNuevoId, $sigpac);
            ponerMensaje('ok', 'Olivar creado.');
        }

        if ($accion === 'guardar_datos_olivar') {
            $seccionVuelta = 'olivares';
            $explotacionId = (string) ($_POST['explotacion_id'] ?? '');
            $paramsVuelta['olivar'] = $explotacionId;
            // Primero se valida el reparto: si no suma 100, no se guarda nada.
            $modoReparto = normalizarModoReparto((string) ($_POST['modo_reparto'] ?? 'porcentaje'));
            $propietarios = propietariosDesdePost($_POST['asignar'] ?? [], $_POST['parte'] ?? [], $modoReparto, $_POST['olivas_dueno'] ?? [], $_POST['solo_ver'] ?? []);
            $sigpac = sigpacDesdePost($_POST);
            actualizarDatosOlivar(
                $explotacionId,
                (string) ($_POST['nombre_olivar'] ?? ''),
                (string) ($_POST['enlace_cartografia'] ?? ''),
                (string) ($_POST['referencia_catastral'] ?? ''),
                (string) ($_POST['superficie_m2'] ?? ''),
                (string) ($_POST['num_olivas'] ?? ''),
                (string) ($_POST['mote_olivar'] ?? ''),
            );
            actualizarPropietariosOlivar($explotacionId, $propietarios, $modoReparto);
            guardarSigpacOlivar($explotacionId, $sigpac);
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
    'prueba' => 'Datos de prueba',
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
        <h2 class="titulo-tarjeta">Quién entra</h2>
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
            <p class="ayuda-estadistica">Basta con el nombre de usuario: de momento se entra eligiendo la persona, sin contraseña. En Olivares marcas qué fincas ve.</p>
            <form method="post" action="<?= esc(url('admin', ['seccion' => 'personas'])) ?>">
                <input type="hidden" name="accion" value="crear_usuario">
                <div class="rejilla-campos">
                    <label class="campo">
                        <span>Nombre</span>
                        <input type="text" name="nombre" placeholder="Ej. Lucía">
                    </label>
                    <label class="campo">
                        <span>Usuario</span>
                        <input type="text" name="usuario" autocomplete="off" required placeholder="Ej. lucia">
                    </label>
                </div>
                <label class="campo">
                    <span>Contraseña (opcional)</span>
                    <input type="password" name="password" autocomplete="new-password">
                </label>
                <button type="submit" class="boton boton-primario">Crear persona</button>
            </form>
        </div>
    </details>

<?php elseif ($seccion === 'apariencia'): ?>
    <section class="tarjeta">
        <h2 class="titulo-tarjeta">Cómo se ve</h2>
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

<?php elseif ($seccion === 'prueba'): ?>
    <?php $prueba = datosDePruebaCargados(); ?>
    <section class="tarjeta">
        <h2 class="titulo-tarjeta">Datos de prueba</h2>
        <?php if ($prueba === null): ?>
            <p class="ayuda-estadistica">
                Crea dos personas inventadas, sin contraseña (<strong>carmen</strong> y <strong>paco</strong>), y cinco olivares con
                las campañas 2023, 2024 y 2025 y lo que va de 2026: cosechas, liquidaciones, facturas, subvenciones y valor catastral.
            </p>
            <ul class="ayuda-estadistica">
                <li>La Loma: 50 % y 50 %.</li>
                <li>Los Llanos: Carmen 70 %, Paco 30 %.</li>
                <li>El Cerrillo: Carmen 33,33 %, Paco 66,67 %.</li>
                <li>Cañada Honda: por olivas (Carmen 180, Paco 120).</li>
                <li>Huerta del Molino: solo de Carmen.</li>
            </ul>
            <form method="post" action="<?= esc(url('admin', ['seccion' => 'prueba'])) ?>">
                <input type="hidden" name="accion" value="cargar_datos_prueba">
                <button type="submit" class="boton boton-primario">Crear datos de prueba</button>
            </form>
        <?php else: ?>
            <p class="ayuda-estadistica">
                Están cargados: <?= count($prueba['usuarios']) ?> personas y <?= count($prueba['olivares']) ?> olivares.
                Para verlos, sal y entra como <strong>carmen</strong> o <strong>paco</strong>.
                Al borrarlos se van esas personas y esos olivares con todo lo apuntado en ellos; lo demás no se toca.
            </p>
            <form method="post" action="<?= esc(url('admin', ['seccion' => 'prueba'])) ?>"
                onsubmit="return confirm('¿Borrar las personas y los olivares de prueba con todos sus apuntes?');">
                <input type="hidden" name="accion" value="borrar_datos_prueba">
                <button type="submit" class="boton">Borrar datos de prueba</button>
            </form>
        <?php endif; ?>
    </section>

<?php elseif ($seccion === 'modulos'): ?>
    <?php $ocultos = modulosOcultos(); ?>
    <section class="tarjeta">
        <h2 class="titulo-tarjeta">Qué se ve en el menú</h2>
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
                    $conAcceso[$miembro['id']] = [
                        'participacion' => (float) $miembro['participacion'],
                        'olivas' => ($miembro['olivas'] ?? null) !== null ? (int) $miembro['olivas'] : null,
                    ];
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
                $nombres = [];
                $numDuenos = count(array_filter($miembros, static fn (array $m): bool => (float) $m['participacion'] > 0));
                foreach ($miembros as $miembro) {
                    if ((float) $miembro['participacion'] <= 0) {
                        $nombres[] = $miembro['nombre'] . ' (solo ve)';
                        continue;
                    }
                    $nombres[] = $numDuenos > 1
                        ? $miembro['nombre'] . ' ' . formatearPorcentajeDueno((float) $miembro['participacion'])
                        : (string) $miembro['nombre'];
                }
                $resumen[] = $nombres === [] ? 'Sin dueños' : implode(', ', $nombres);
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

<script>
// Reparto entre dueños: enseña el campo que toca (% u olivas) y va sumando mientras se escribe.
document.querySelectorAll('[data-reparto]').forEach(function (caja) {
    var suma = caja.querySelector('[data-suma]');
    function numero(texto) {
        var n = parseFloat(String(texto).replace(',', '.'));
        return isNaN(n) ? 0 : n;
    }
    function repintar() {
        var modo = (caja.querySelector('input[name="modo_reparto"]:checked') || {}).value || 'porcentaje';
        var filas = Array.prototype.slice.call(caja.querySelectorAll('.reparto-fila'));
        var conAcceso = filas.filter(function (f) { return f.querySelector('input[name="asignar[]"]').checked; });
        // Dueños: los que entran y no están en «solo ver».
        var marcadas = conAcceso.filter(function (f) { return !f.querySelector('input[name="solo_ver[]"]').checked; });
        var total = 0;
        filas.forEach(function (fila) {
            var marcada = marcadas.indexOf(fila) !== -1;
            var soloVer = fila.querySelector('.reparto-solo-ver');
            soloVer.hidden = conAcceso.indexOf(fila) === -1;
            soloVer.querySelector('input').disabled = soloVer.hidden;
            fila.querySelectorAll('.reparto-valor').forEach(function (campo) {
                var toca = marcada && campo.dataset.modo === modo && (modo === 'olivas' || marcadas.length > 1);
                campo.hidden = !toca;
                campo.querySelector('input').disabled = !toca;
                if (toca) { total += numero(campo.querySelector('input').value); }
            });
        });
        caja.querySelector('.reparto-modo').hidden = marcadas.length < 2;
        suma.className = 'reparto-suma';
        if (marcadas.length === 0) {
            suma.textContent = conAcceso.length > 0 ? 'Tiene que haber al menos un dueño.' : 'Marca al menos un dueño.';
            suma.classList.add('reparto-suma-mal');
        } else if (modo === 'olivas') {
            suma.textContent = 'Total: ' + total + ' olivas. El % de cada dueño sale de sus olivas.';
        } else if (marcadas.length === 1) {
            suma.textContent = 'Un solo dueño: 100 %.';
        } else {
            var bien = Math.abs(total - 100) <= 0.05;
            suma.textContent = 'Suma: ' + total.toFixed(2).replace('.', ',') + ' %' + (bien ? '' : ' — tiene que sumar 100');
            suma.classList.add(bien ? 'reparto-suma-bien' : 'reparto-suma-mal');
        }
    }
    caja.addEventListener('input', repintar);
    caja.addEventListener('change', repintar);
    repintar();
});
</script>

<?php cerrarPagina(); ?>

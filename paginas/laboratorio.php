<?php

$tabla = trim((string) ($_GET['tabla'] ?? ''));
$editarId = trim((string) ($_GET['editar'] ?? ''));
$editar = $editarId !== '' ? (int) $editarId : null;
$sqlCreado = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = (string) ($_POST['accion'] ?? '');
    try {
        if ($accion === 'instalar_modelo') {
            $resultado = instalarModeloLaboratorio((string) ($_POST['modelo'] ?? ''));
            ponerMensaje('ok', 'Laboratorio creado con ' . count($resultado['tablas']) . ' tablas. Las cuentas del olivar siguen igual.');
            $_SESSION['laboratorio_sql'] = $resultado['sql'];
            redirigir(url('laboratorio', ['tabla' => $resultado['tablas'][0]]));
        }

        $tablaPost = trim((string) ($_POST['tabla'] ?? ''));
        if ($accion === 'guardar') {
            $idPost = trim((string) ($_POST['id'] ?? ''));
            guardarFilaLaboratorio($tablaPost, $_POST, $idPost === '' ? null : (int) $idPost);
            ponerMensaje('ok', $idPost === '' ? 'Fila creada en el laboratorio.' : 'Fila actualizada en el laboratorio.');
            redirigir(url('laboratorio', ['tabla' => $tablaPost]));
        }
        if ($accion === 'eliminar') {
            eliminarFilaLaboratorio($tablaPost, (int) ($_POST['id'] ?? 0));
            ponerMensaje('ok', 'Fila eliminada del laboratorio.');
            redirigir(url('laboratorio', ['tabla' => $tablaPost]));
        }
    } catch (Throwable $e) {
        ponerMensaje('error', $e->getMessage());
        $destino = ['tabla' => $tabla !== '' ? $tabla : trim((string) ($_POST['tabla'] ?? ''))];
        if ($editar !== null) {
            $destino['editar'] = (string) $editar;
        }
        redirigir(url('laboratorio', array_filter($destino, static fn (string $valor): bool => $valor !== '')));
    }
}

if (!empty($_SESSION['laboratorio_sql'])) {
    $sqlCreado = (string) $_SESSION['laboratorio_sql'];
    unset($_SESSION['laboratorio_sql']);
}

$tablas = tablasLaboratorio();
if ($tabla !== '' && !in_array($tabla, $tablas, true)) {
    $tabla = '';
}
if ($tabla === '' && $tablas !== []) {
    $tabla = $tablas[0];
}

$columnas = [];
$filas = [];
$registro = null;
if ($tabla !== '') {
    $columnas = columnasLaboratorio($tabla);
    $filas = filasLaboratorio($tabla);
    if ($editar !== null) {
        foreach ($filas as $fila) {
            if ((int) $fila['id'] === $editar) {
                $registro = $fila;
                break;
            }
        }
    }
}

iniciarPagina('Laboratorio', 'laboratorio');
cabeceraPagina(
    'Laboratorio',
    'El modelo de texto crea tablas en otro archivo, datos/laboratorio.sqlite. Desde ahí se dan de alta, se cambian y se borran filas. Olivikas sigue en su propia base.',
);
?>

<section class="tarjeta">
    <h3 class="titulo-tarjeta">Modelo de datos</h3>
    <p class="ayuda-estadistica">Una línea con la tabla y, debajo, cada campo con un guion. El tipo es opcional: fecha: DATE, importe: DECIMAL, estado: ENUM(pendiente, cobrada). Al crear, se sustituye solo el laboratorio.</p>
    <form method="post" class="form-laboratorio">
        <input type="hidden" name="accion" value="instalar_modelo">
        <label class="campo">
            <span>Modelo</span>
            <textarea name="modelo" rows="12"><?= esc(modeloLaboratorioGuardado()) ?></textarea>
        </label>
        <button type="submit" class="boton boton-primario">Crear tablas del laboratorio</button>
    </form>
    <?php if ($sqlCreado !== ''): ?>
        <h4 class="informe-subtitulo">SQL del laboratorio</h4>
        <pre class="sql-laboratorio"><?= esc($sqlCreado) ?></pre>
    <?php endif; ?>
</section>

<?php if ($tablas === []): ?>
    <section class="tarjeta vacio" style="margin-top:1.5rem">
        <p><strong>Todavía no hay tablas en el laboratorio</strong></p>
        <p>Pega un modelo y créalas. Las del olivar no se mueven.</p>
    </section>
<?php else: ?>
    <nav class="selector-vista-balance" aria-label="Tablas del laboratorio" style="margin-top:1.5rem">
        <?php foreach ($tablas as $nombreTabla): ?>
            <a href="<?= esc(url('laboratorio', ['tabla' => $nombreTabla])) ?>" class="<?= $nombreTabla === $tabla ? 'activo' : '' ?>"><?= esc($nombreTabla) ?></a>
        <?php endforeach; ?>
    </nav>

    <section class="tarjeta" style="margin-top:1rem">
        <h3 class="titulo-tarjeta"><?= $registro !== null ? 'Editar fila' : 'Nueva fila' ?> · <?= esc($tabla) ?></h3>
        <form method="post" class="form-laboratorio-campos">
            <input type="hidden" name="accion" value="guardar">
            <input type="hidden" name="tabla" value="<?= esc($tabla) ?>">
            <?php if ($registro !== null): ?>
                <input type="hidden" name="id" value="<?= (int) $registro['id'] ?>">
            <?php endif; ?>
            <?php $camposModelo = camposDelModeloLaboratorio()[$tabla] ?? []; ?>
            <?php foreach ($columnas as $columna): ?>
                <?php
                if ($columna['pk'] === 1 || $columna['name'] === 'id') {
                    continue;
                }
                $nombreCampo = $columna['name'];
                $spec = $camposModelo[$nombreCampo] ?? ['control' => 'text', 'opciones' => [], 'largo' => null];
                $valorCampo = $registro !== null ? (string) ($registro[$nombreCampo] ?? '') : '';
                $marcados = array_map('trim', explode(',', $valorCampo));
                ?>
                <label class="campo">
                    <span><?= esc($nombreCampo) ?></span>
                    <?php if ($spec['control'] === 'textarea'): ?>
                        <textarea name="<?= esc($nombreCampo) ?>" rows="3"><?= esc($valorCampo) ?></textarea>
                    <?php elseif ($spec['control'] === 'enum'): ?>
                        <span class="opciones-campo">
                            <?php foreach ($spec['opciones'] as $opcion): ?>
                                <label><input type="radio" name="<?= esc($nombreCampo) ?>" value="<?= esc($opcion) ?>" <?= $valorCampo === $opcion ? 'checked' : '' ?>> <?= esc($opcion) ?></label>
                            <?php endforeach; ?>
                        </span>
                    <?php elseif ($spec['control'] === 'set'): ?>
                        <span class="opciones-campo">
                            <?php foreach ($spec['opciones'] as $opcion): ?>
                                <label><input type="checkbox" name="<?= esc($nombreCampo) ?>[]" value="<?= esc($opcion) ?>" <?= in_array($opcion, $marcados, true) ? 'checked' : '' ?>> <?= esc($opcion) ?></label>
                            <?php endforeach; ?>
                        </span>
                    <?php elseif ($spec['control'] === 'bool'): ?>
                        <input type="checkbox" name="<?= esc($nombreCampo) ?>" value="1" <?= $valorCampo === '1' ? 'checked' : '' ?>>
                    <?php else: ?>
                        <?php
                        $tipoHtml = match ($spec['control']) {
                            'date' => 'date',
                            'time' => 'time',
                            'decimal', 'entero' => 'number',
                            default => 'text',
                        };
                        ?>
                        <input type="<?= esc($tipoHtml) ?>" name="<?= esc($nombreCampo) ?>" value="<?= esc($valorCampo) ?>"
                            <?= $spec['control'] === 'decimal' ? 'step="any"' : '' ?>
                            <?= $spec['control'] === 'entero' ? 'step="1"' : '' ?>
                            <?= $spec['largo'] !== null ? 'maxlength="' . (int) $spec['largo'] . '"' : '' ?>>
                    <?php endif; ?>
                </label>
            <?php endforeach; ?>
            <div class="laboratorio-acciones">
                <button type="submit" class="boton boton-primario"><?= $registro !== null ? 'Guardar cambios' : 'Crear fila' ?></button>
                <?php if ($registro !== null): ?>
                    <a class="boton boton-secundario" href="<?= esc(url('laboratorio', ['tabla' => $tabla])) ?>">Cancelar</a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <section class="tarjeta" style="margin-top:1rem">
        <h3 class="titulo-tarjeta">Filas de <?= esc($tabla) ?></h3>
        <?php if ($filas === []): ?>
            <p class="ayuda-estadistica">Esta tabla todavía no tiene filas.</p>
        <?php else: ?>
            <div class="tabla-contenedor">
                <table class="tabla">
                    <thead>
                        <tr>
                            <?php foreach ($columnas as $columna): ?>
                                <th><?= esc($columna['name']) ?></th>
                            <?php endforeach; ?>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($filas as $fila): ?>
                            <tr>
                                <?php foreach ($columnas as $columna): ?>
                                    <td><?= esc((string) ($fila[$columna['name']] ?? '')) ?></td>
                                <?php endforeach; ?>
                                <td class="acciones-laboratorio">
                                    <a class="boton boton-secundario" href="<?= esc(url('laboratorio', ['tabla' => $tabla, 'editar' => (string) $fila['id']])) ?>">Editar</a>
                                    <form method="post" class="formulario-inline" onsubmit="return confirm('¿Eliminar esta fila del laboratorio?')">
                                        <input type="hidden" name="accion" value="eliminar">
                                        <input type="hidden" name="tabla" value="<?= esc($tabla) ?>">
                                        <input type="hidden" name="id" value="<?= (int) $fila['id'] ?>">
                                        <button type="submit" class="boton boton-secundario">Eliminar</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php cerrarPagina(); ?>

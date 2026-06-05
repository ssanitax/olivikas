<?php

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    try {
        if ($accion === 'borrar') {
            borrarValorCatastral((string) ($_POST['id'] ?? ''));
            ponerMensaje('ok', 'Valor catastral borrado.');
            redirigir(url('catastro'));
        }

        $anio = (int) ($_POST['anio'] ?? 0);
        $valor = (float) ($_POST['valor'] ?? 0);
        $notas = trim((string) ($_POST['notas'] ?? ''));

        if ($anio < 2000 || $valor <= 0) {
            throw new RuntimeException('Año y valor catastral son obligatorios.');
        }

        $registro = [
            'anio' => $anio,
            'valor' => $valor,
            'notas' => $notas !== '' ? $notas : null,
        ];

        if ($accion === 'guardar' && !empty($_POST['id'])) {
            $registro['id'] = (string) $_POST['id'];
            if (!actualizarValorCatastral($registro)) {
                throw new RuntimeException('Registro no encontrado.');
            }
            ponerMensaje('ok', 'Valor catastral actualizado.');
        } else {
            $registro['id'] = generarId();
            añadirValorCatastral($registro);
            ponerMensaje('ok', 'Valor catastral añadido.');
        }

        redirigir(url('catastro'));
    } catch (Throwable $e) {
        ponerMensaje('error', $e->getMessage());
        redirigir(!empty($_POST['id']) ? url('catastro', ['editar' => (string) $_POST['id']]) : url('catastro'));
    }
}

$almacen = leerAlmacen();
$olivarActivo = explotacionActiva();
$valores = $almacen['valoresCatastrales'];
$editando = null;

if (!empty($_GET['editar'])) {
    $editando = buscarValorCatastral((string) $_GET['editar'], $almacen);
}

$formulario = [
    'anio' => $editando !== null ? (string) $editando['anio'] : (string) (int) date('Y'),
    'valor' => $editando !== null ? (string) $editando['valor'] : '',
    'notas' => ($editando !== null ? ($editando['notas'] ?? '') : ''),
];

iniciarPagina('Catastro', 'catastro');
cabeceraPagina(
    'Valor catastral',
    'Registra el valor catastral de este olivar por año. Actualízalo cada ejercicio cuando lo publique el catastro.',
);
?>
<?php if ($olivarActivo !== null && !empty($olivarActivo['referencia_catastral'])): ?>
    <p class="ayuda-estadistica" style="margin-top:-1rem;margin-bottom:1rem">
        Referencia catastral:
        <code class="ref-catastral"><?= esc($olivarActivo['referencia_catastral']) ?></code>
    </p>
<?php endif; ?>

<div class="rejilla-dos-columnas">
    <section class="tarjeta">
        <h3 class="titulo-tarjeta"><?= $editando ? 'Editar valor' : 'Nuevo valor anual' ?></h3>
        <form method="post" action="<?= esc(url('catastro')) ?>">
            <input type="hidden" name="accion" value="guardar">
            <?php if ($editando): ?>
                <input type="hidden" name="id" value="<?= esc($editando['id']) ?>">
            <?php endif; ?>

            <div class="rejilla-campos">
                <label class="campo">
                    <span>Año</span>
                    <input type="number" name="anio" min="2000" max="2100" required
                        value="<?= esc($formulario['anio']) ?>">
                </label>
                <label class="campo">
                    <span>Valor catastral (€)</span>
                    <input type="number" name="valor" min="0.01" step="0.01" required
                        value="<?= esc($formulario['valor']) ?>">
                </label>
            </div>

            <label class="campo">
                <span>Notas (opcional)</span>
                <textarea name="notas" rows="3" placeholder="Ej. Revisión catastral, referencia de la finca…"><?= esc($formulario['notas']) ?></textarea>
            </label>

            <div class="fila-botones">
                <button type="submit" class="boton boton-primario">
                    <?= $editando ? 'Guardar cambios' : 'Añadir valor' ?>
                </button>
                <?php if ($editando): ?>
                    <a href="<?= esc(url('catastro')) ?>" class="boton boton-secundario">Cancelar</a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <section class="tarjeta">
        <h3 class="titulo-tarjeta">Por año</h3>

        <?php if (count($valores) === 0): ?>
            <p class="ayuda-estadistica">Aún no hay valores catastrales. Añade el del año en curso o años anteriores.</p>
        <?php else: ?>
            <ul class="lista-registros">
                <?php foreach ($valores as $registro): ?>
                    <li>
                        <div>
                            <strong style="font-size:1.25rem"><?= (int) $registro['anio'] ?></strong>
                            <p class="importe-positivo" style="font-size:1.1rem;margin:0.25rem 0">
                                <?= esc(formatearEuro((float) $registro['valor'])) ?>
                            </p>
                            <?php if (!empty($registro['notas'])): ?>
                                <p class="ayuda-estadistica"><?= esc($registro['notas']) ?></p>
                            <?php endif; ?>
                        </div>
                        <div>
                            <a href="<?= esc(url('catastro', ['editar' => $registro['id']])) ?>" class="enlace-accion">Editar</a>
                            <form method="post" action="<?= esc(url('catastro')) ?>" style="display:inline" onsubmit="return confirm('¿Borrar este valor catastral?')">
                                <input type="hidden" name="accion" value="borrar">
                                <input type="hidden" name="id" value="<?= esc($registro['id']) ?>">
                                <button type="submit" class="enlace-accion enlace-borrar">Borrar</button>
                            </form>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<?php cerrarPagina(); ?>

<?php

if (hayUsuarios()) {
    redirigir(url('login'));
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $usuarioLogin = trim((string) ($_POST['usuario'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $nombre = trim((string) ($_POST['nombre'] ?? ''));

        if ($usuarioLogin === '') {
            throw new RuntimeException('El nombre de usuario es obligatorio.');
        }

        $adminId = crearUsuario($nombre, $usuarioLogin, $password, true);
        entrarComoUsuario($adminId);

        if (!empty($_POST['datos_prueba'])) {
            try {
                cargarDatosDePrueba();
                ponerMensaje('ok', 'Cuenta creada y datos de prueba cargados. Para verlos, entra como carmen o paco.');
            } catch (Throwable $e) {
                ponerMensaje('error', 'La cuenta está creada, pero los datos de prueba no se cargaron: ' . $e->getMessage());
            }
            redirigir(url('admin', ['seccion' => 'prueba']));
        }
        ponerMensaje('ok', 'Cuenta de administrador creada. En Administración crea usuarios y olivares.');
        redirigir(urlTrasLogin());
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

paginaAuth('Instalación', 'instalador');
?>
<header class="cabecera-pagina">
    <div class="fila-titulo">
        <h1 class="titulo-pagina">Primera instalación</h1>
        <?= botonAyuda() ?>
    </div>
    <p class="descripcion-pagina">Crea la cuenta de administrador. Los olivares se dan de alta después en Administración.</p>
</header>
<section class="tarjeta">
    <?php if ($error !== ''): ?>
        <p class="aviso aviso-error" role="alert"><?= esc($error) ?></p>
    <?php endif; ?>
    <form method="post" action="<?= esc(url('instalador')) ?>">
        <label class="campo"><span>Usuario (para entrar)</span><input type="text" name="usuario" required value="<?= esc((string) ($_POST['usuario'] ?? '')) ?>" placeholder="Ej. admin"></label>
        <label class="campo"><span>Contraseña (opcional)</span><input type="password" name="password" autocomplete="new-password"></label>
        <label class="campo"><span>Nombre visible (opcional)</span><input type="text" name="nombre" value="<?= esc((string) ($_POST['nombre'] ?? '')) ?>" placeholder="Ej. María"></label>
        <label class="opciones-campo" style="margin-top:0.8rem">
            <input type="checkbox" name="datos_prueba" value="1" <?= $_SERVER['REQUEST_METHOD'] !== 'POST' || !empty($_POST['datos_prueba']) ? 'checked' : '' ?>>
            Cargar también datos de prueba (2 personas y 5 olivares inventados)
        </label>
        <button type="submit" class="boton boton-primario" style="margin-top:1rem">Crear cuenta</button>
    </form>
</section>
<?php finPaginaAuth(); ?>

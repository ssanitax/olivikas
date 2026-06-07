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

        if ($usuarioLogin === '' || $password === '') {
            throw new RuntimeException('Usuario y contraseña son obligatorios.');
        }
        if ($nombre === '') {
            $nombre = $usuarioLogin;
        }

        crearUsuario($nombre, $usuarioLogin, $password, true, 'pro');

        if (iniciarSesion($usuarioLogin, $password)) {
            ponerMensaje('ok', 'Cuenta de administrador creada. En Administración crea usuarios y olivares.');
            redirigir(urlTrasLogin());
        }
        redirigir(url('login'));
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

paginaAuth('Instalación');
?>
<header class="cabecera-pagina">
    <h2 class="titulo-pagina">Primera instalación</h2>
    <p class="descripcion-pagina">Crea la cuenta de administrador. Los olivares se dan de alta después en Administración.</p>
</header>
<section class="tarjeta">
    <?php if ($error !== ''): ?>
        <p class="aviso aviso-error" role="alert"><?= esc($error) ?></p>
    <?php endif; ?>
    <form method="post" action="<?= esc(url('instalador')) ?>">
        <label class="campo"><span>Usuario (para entrar)</span><input type="text" name="usuario" value="<?= esc((string) ($_POST['usuario'] ?? '')) ?>"></label>
        <label class="campo"><span>Contraseña</span><input type="password" name="password" autocomplete="new-password"></label>
        <label class="campo"><span>Nombre visible (opcional)</span><input type="text" name="nombre" value="<?= esc((string) ($_POST['nombre'] ?? '')) ?>" placeholder="Ej. María"></label>
        <button type="submit" class="boton boton-primario" style="margin-top:1rem">Crear cuenta</button>
    </form>
</section>
<?php finPaginaAuth(); ?>

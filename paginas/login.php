<?php

if (hayUsuarios() === false) {
    redirigir(url('instalador'));
}
if (!empty($_SESSION['usuario_id'])) {
    redirigir(urlTrasLogin());
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (loginEstaBloqueado()) {
        $segundos = segundosRestantesBloqueoLogin();
        $minutos = (int) ceil($segundos / 60);
        $error = 'Demasiados intentos fallidos. Espera ' . $minutos . ' min antes de volver a intentarlo.';
    } elseif (iniciarSesion((string) ($_POST['usuario'] ?? ''), (string) ($_POST['password'] ?? ''))) {
        redirigir(urlTrasLogin());
    } else {
        $error = loginEstaBloqueado()
            ? 'Demasiados intentos fallidos. Espera unos minutos antes de volver a intentarlo.'
            : 'Usuario o contraseña incorrectos.';
    }
}

paginaAuth('Entrar');
?>
<header class="cabecera-pagina">
    <h2 class="titulo-pagina">Entrar en Olivikas</h2>
    <p class="descripcion-pagina">Usuario y contraseña.</p>
</header>
<section class="tarjeta">
    <?php if ($error !== ''): ?>
        <p class="aviso aviso-error" role="alert"><?= esc($error) ?></p>
    <?php endif; ?>
    <form method="post" action="<?= esc(url('login')) ?>" class="formulario-auth">
        <label class="campo">
            <span>Usuario</span>
            <input type="text" name="usuario" autocomplete="username" value="<?= esc((string) ($_POST['usuario'] ?? '')) ?>">
        </label>
        <label class="campo">
            <span>Contraseña</span>
            <input type="password" name="password" autocomplete="current-password">
        </label>
        <button type="submit" class="boton boton-primario">Entrar</button>
    </form>
</section>
<?php finPaginaAuth(); ?>

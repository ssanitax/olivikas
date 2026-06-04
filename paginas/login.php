<?php

if (hayUsuarios() === false) {
    redirigir(url('instalador'));
}
if (!empty($_SESSION['usuario_id'])) {
    redirigir(urlTrasLogin());
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (iniciarSesion((string) ($_POST['email'] ?? ''), (string) ($_POST['password'] ?? ''))) {
        redirigir(urlTrasLogin());
    }
    $error = 'Email o contraseña incorrectos.';
}

paginaAuth('Entrar');
?>
<header class="cabecera-pagina">
    <h2 class="titulo-pagina">Entrar en Olivikas</h2>
    <p class="descripcion-pagina">Accede con tu usuario para ver tu olivar.</p>
</header>
<section class="tarjeta">
    <?php if ($error !== ''): ?>
        <p class="aviso aviso-error" role="alert"><?= esc($error) ?></p>
    <?php endif; ?>
    <form method="post" action="<?= esc(url('login')) ?>" class="formulario-auth">
        <label class="campo">
            <span>Email</span>
            <input type="email" name="email" required value="<?= esc((string) ($_POST['email'] ?? '')) ?>">
        </label>
        <label class="campo">
            <span>Contraseña</span>
            <input type="password" name="password" required>
        </label>
        <button type="submit" class="boton boton-primario">Entrar</button>
    </form>
</section>
<?php finPaginaAuth(); ?>

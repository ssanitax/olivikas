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
        $nombreExplotacion = trim((string) ($_POST['nombre_explotacion'] ?? ''));

        if ($usuarioLogin === '' || $password === '') {
            throw new RuntimeException('Usuario y contraseña son obligatorios.');
        }
        if ($nombre === '') {
            $nombre = $usuarioLogin;
        }
        if ($nombreExplotacion === '') {
            throw new RuntimeException('Indica un nombre para el olivar.');
        }

        $usuarioId = crearUsuario($nombre, $usuarioLogin, $password, true);
        $explotacionId = crearExplotacion($nombreExplotacion);
        vincularUsuarioExplotacion($usuarioId, $explotacionId);

        if (iniciarSesion($usuarioLogin, $password)) {
            ponerMensaje('ok', 'Instalación lista.');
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
    <p class="descripcion-pagina">Crea el administrador y el primer olivar.</p>
</header>
<section class="tarjeta">
    <?php if ($error !== ''): ?>
        <p class="aviso aviso-error" role="alert"><?= esc($error) ?></p>
    <?php endif; ?>
    <form method="post" action="<?= esc(url('instalador')) ?>">
        <h3 class="titulo-tarjeta">Administrador</h3>
        <label class="campo"><span>Usuario (para entrar)</span><input type="text" name="usuario" value="<?= esc((string) ($_POST['usuario'] ?? '')) ?>"></label>
        <label class="campo"><span>Contraseña</span><input type="text" name="password"></label>
        <label class="campo"><span>Nombre visible (opcional)</span><input type="text" name="nombre" value="<?= esc((string) ($_POST['nombre'] ?? '')) ?>" placeholder="Ej. María"></label>
        <h3 class="titulo-tarjeta" style="margin-top:1.5rem">Explotación</h3>
        <label class="campo"><span>Nombre del olivar</span><input type="text" name="nombre_explotacion" value="<?= esc((string) ($_POST['nombre_explotacion'] ?? 'Olivar principal')) ?>"></label>
        <button type="submit" class="boton boton-primario" style="margin-top:1rem">Crear e iniciar</button>
    </form>
</section>
<?php finPaginaAuth(); ?>

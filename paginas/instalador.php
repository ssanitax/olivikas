<?php

if (hayUsuarios()) {
    redirigir(url('login'));
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $nombre = trim((string) ($_POST['nombre'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $nombreExplotacion = trim((string) ($_POST['nombre_explotacion'] ?? ''));

        if ($nombre === '' || $email === '' || strlen($password) < 6) {
            throw new RuntimeException('Nombre, email y contraseña (mín. 6 caracteres) son obligatorios.');
        }
        if ($nombreExplotacion === '') {
            throw new RuntimeException('Indica un nombre para la explotación.');
        }

        $usuarioId = crearUsuario($nombre, $email, $password, true);
        $explotacionId = crearExplotacion($nombreExplotacion);
        vincularUsuarioExplotacion($usuarioId, $explotacionId, 100);
        $migrado = migrarJsonSiExiste($explotacionId, $usuarioId);

        if (iniciarSesion($email, $password)) {
            ponerMensaje('ok', $migrado
                ? 'Instalación lista. Se importaron los datos del JSON antiguo.'
                : 'Instalación lista.');
            redirigir(urlTrasLogin());
        }
        redirigir(url('login'));
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

$hayJsonAntiguo = file_exists(RUTA_ARCHIVO_JSON_ANTIGUO);
paginaAuth('Instalación');
?>
<header class="cabecera-pagina">
    <h2 class="titulo-pagina">Primera instalación</h2>
    <p class="descripcion-pagina">
        Crea el administrador y la primera explotación.
        <?php if ($hayJsonAntiguo): ?> Si existía <code>datos/datos.json</code>, se importará.<?php endif; ?>
    </p>
</header>
<section class="tarjeta">
    <?php if ($error !== ''): ?>
        <p class="aviso aviso-error" role="alert"><?= esc($error) ?></p>
    <?php endif; ?>
    <form method="post" action="<?= esc(url('instalador')) ?>">
        <h3 class="titulo-tarjeta">Administrador</h3>
        <label class="campo"><span>Tu nombre</span><input type="text" name="nombre" required value="<?= esc((string) ($_POST['nombre'] ?? '')) ?>"></label>
        <label class="campo"><span>Email</span><input type="email" name="email" required value="<?= esc((string) ($_POST['email'] ?? '')) ?>"></label>
        <label class="campo"><span>Contraseña</span><input type="password" name="password" minlength="6" required></label>
        <h3 class="titulo-tarjeta" style="margin-top:1.5rem">Explotación</h3>
        <label class="campo"><span>Nombre del olivar</span><input type="text" name="nombre_explotacion" required value="<?= esc((string) ($_POST['nombre_explotacion'] ?? 'Olivar principal')) ?>"></label>
        <button type="submit" class="boton boton-primario" style="margin-top:1rem">Crear e iniciar</button>
    </form>
</section>
<?php finPaginaAuth(); ?>

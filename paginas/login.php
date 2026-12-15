<?php

if (hayUsuarios() === false) {
    redirigir(url('instalador'));
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (entrarComoUsuario((string) ($_POST['usuario_id'] ?? ''))) {
        redirigir(urlTrasLogin());
    }
    $error = 'Esa persona ya no está.';
}

$usuarios = listarUsuarios();
$actual = (string) ($_SESSION['usuario_id'] ?? '');

paginaAuth('Quién entra');
?>
<header class="cabecera-pagina">
    <div class="fila-titulo">
        <h1 class="titulo-pagina">Quién entra</h1>
        <?= botonAyuda() ?>
    </div>
    <p class="descripcion-pagina">Marca la persona. De momento no hace falta contraseña.</p>
</header>
<section class="tarjeta">
    <?php if ($error !== ''): ?>
        <p class="aviso aviso-error" role="alert"><?= esc($error) ?></p>
    <?php endif; ?>
    <form method="post" action="<?= esc(url('login')) ?>" class="formulario-auth">
        <ul class="lista-personas">
            <?php foreach ($usuarios as $indice => $persona): ?>
                <?php
                $idPersona = (string) $persona['id'];
                $marcada = $actual !== '' ? $idPersona === $actual : $indice === 0;
                $esAdmin = (int) $persona['es_admin'] === 1;
                ?>
                <li>
                    <label class="persona-opcion">
                        <input type="radio" name="usuario_id" value="<?= esc($idPersona) ?>" <?= $marcada ? 'checked' : '' ?>>
                        <span class="persona-textos">
                            <strong><?= esc((string) $persona['nombre']) ?></strong>
                            <span class="texto-tierra"><?= esc((string) $persona['usuario']) ?></span>
                        </span>
                        <span class="persona-rol"><?= $esAdmin ? 'Admin' : 'No es admin' ?></span>
                    </label>
                </li>
            <?php endforeach; ?>
        </ul>
        <button type="submit" class="boton boton-primario">Entrar con esta persona</button>
    </form>
</section>
<?php finPaginaAuth(); ?>

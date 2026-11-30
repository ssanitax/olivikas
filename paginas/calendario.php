<?php

$usuarioId = (string) $_SESSION['usuario_id'];
$eventos = eventosCalendario($usuarioId, esVistaMiParte());
$porDia = [];
foreach ($eventos as $evento) {
    $porDia[$evento['fecha']][] = $evento;
}

$hoy = new DateTimeImmutable('today');
$mesGet = trim((string) ($_GET['mes'] ?? ''));
$vista = (string) ($_GET['vista'] ?? 'mes');
if (!preg_match('/^\d{4}-\d{2}$/', $mesGet)) {
    $mesGet = $hoy->format('Y-m');
}
$cursor = DateTimeImmutable::createFromFormat('Y-m-d', $mesGet . '-01') ?: $hoy->modify('first day of this month');
$anio = (int) $cursor->format('Y');
$mes = (int) $cursor->format('n');
$nombres = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$diasNombre = ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'];

$cuadricula = static function (DateTimeImmutable $inicio, bool $mini) use ($porDia, $hoy): string {
    $desplazamiento = (int) $inicio->format('N') - 1;
    $total = (int) $inicio->format('t');
    $html = '';
    for ($i = 0; $i < $desplazamiento; $i++) {
        $html .= '<div class="cal-dia vacio"></div>';
    }
    for ($dia = 1; $dia <= $total; $dia++) {
        $fecha = $inicio->setDate((int) $inicio->format('Y'), (int) $inicio->format('n'), $dia);
        $clave = $fecha->format('Y-m-d');
        $lista = $porDia[$clave] ?? [];
        $clases = 'cal-dia';
        if ($clave === $hoy->format('Y-m-d')) {
            $clases .= ' hoy';
        }
        if ($mini && $lista !== []) {
            $clases .= ' con-eventos';
        }
        $html .= '<div class="' . $clases . '"><strong>' . $dia . '</strong>';
        if (!$mini) {
            foreach (array_slice($lista, 0, 4) as $evento) {
                $html .= '<span class="cal-evento cal-' . esc($evento['tipo']) . '">' . esc($evento['texto']) . '</span>';
            }
            if (count($lista) > 4) {
                $html .= '<span class="cal-evento">+' . (count($lista) - 4) . '</span>';
            }
        }
        $html .= '</div>';
    }

    return $html;
};

iniciarPagina('Calendario', 'calendario');
cabeceraPagina(
    'Calendario',
    'Gastos, cierres de cosecha, liquidaciones y subvenciones, en el mes y en el año.',
);
?>

<nav class="selector-vista-balance" aria-label="Vista del calendario">
    <a href="<?= esc(url('calendario', ['vista' => 'mes', 'mes' => $cursor->format('Y-m')])) ?>" class="<?= $vista !== 'anio' ? 'activo' : '' ?>">Mes</a>
    <a href="<?= esc(url('calendario', ['vista' => 'anio', 'mes' => $cursor->format('Y-m')])) ?>" class="<?= $vista === 'anio' ? 'activo' : '' ?>">Año</a>
</nav>

<?php if ($vista === 'anio'): ?>
    <div class="cal-nav">
        <a class="boton boton-secundario" href="<?= esc(url('calendario', ['vista' => 'anio', 'mes' => ($anio - 1) . '-01'])) ?>"><?= $anio - 1 ?></a>
        <strong><?= $anio ?></strong>
        <a class="boton boton-secundario" href="<?= esc(url('calendario', ['vista' => 'anio', 'mes' => ($anio + 1) . '-01'])) ?>"><?= $anio + 1 ?></a>
    </div>
    <div class="cal-anual">
        <?php for ($numero = 1; $numero <= 12; $numero++): ?>
            <?php $inicio = $cursor->setDate($anio, $numero, 1); ?>
            <article class="cal-mini-mes">
                <h3><a href="<?= esc(url('calendario', ['vista' => 'mes', 'mes' => $inicio->format('Y-m')])) ?>"><?= esc(ucfirst($nombres[$numero - 1])) ?></a></h3>
                <div class="cal-cuadricula cal-mini">
                    <?php foreach ($diasNombre as $nombreDia): ?>
                        <div class="cal-nombre"><?= esc(mb_substr($nombreDia, 0, 1)) ?></div>
                    <?php endforeach; ?>
                    <?= $cuadricula($inicio, true) ?>
                </div>
            </article>
        <?php endfor; ?>
    </div>
<?php else: ?>
    <?php
    $anterior = $cursor->modify('-1 month');
    $siguiente = $cursor->modify('+1 month');
    ?>
    <div class="cal-nav">
        <a class="boton boton-secundario" href="<?= esc(url('calendario', ['vista' => 'mes', 'mes' => $anterior->format('Y-m')])) ?>"><?= esc(ucfirst($nombres[(int) $anterior->format('n') - 1])) ?></a>
        <strong><?= esc(ucfirst($nombres[$mes - 1]) . ' ' . $anio) ?></strong>
        <a class="boton boton-secundario" href="<?= esc(url('calendario', ['vista' => 'mes', 'mes' => $siguiente->format('Y-m')])) ?>"><?= esc(ucfirst($nombres[(int) $siguiente->format('n') - 1])) ?></a>
    </div>
    <div class="cal-cuadricula">
        <?php foreach ($diasNombre as $nombreDia): ?>
            <div class="cal-nombre"><?= esc($nombreDia) ?></div>
        <?php endforeach; ?>
        <?= $cuadricula($cursor, false) ?>
    </div>
    <p class="ayuda-estadistica" style="margin-top:0.8rem">
        <span class="cal-evento cal-gasto">Gasto</span>
        <span class="cal-evento cal-cosechas">Cierre</span>
        <span class="cal-evento cal-liquidaciones">Liquidación</span>
        <span class="cal-evento cal-subvenciones">Ayuda</span>
    </p>
<?php endif; ?>

<?php cerrarPagina(); ?>

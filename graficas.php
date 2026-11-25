<?php

declare(strict_types=1);

/**
 * Gráficas SVG (barras, línea, tarta y anillo), al estilo del núcleo de la formación.
 *
 * @param list<string|int|float> $etiquetas
 * @param list<int|float|null> $valores
 */
function graficaSvg(string $tipo, array $etiquetas, array $valores, string $titulo, ?string $textoCentro = null, string $clase = ''): string
{
    $datos = [];
    foreach ($valores as $i => $valor) {
        $datos[] = [
            'label' => (string) ($etiquetas[$i] ?? ('Elemento ' . ($i + 1))),
            'valor' => (float) ($valor ?? 0),
        ];
    }
    if ($tipo === 'tarta' || $tipo === 'anillo') {
        $datos = array_values(array_filter($datos, static fn (array $d): bool => $d['valor'] > 0));
    }
    $datos = array_slice($datos, 0, 12);

    $clases = 'grafica-card' . ($clase !== '' ? ' ' . $clase : '');
    $html = '<figure class="' . esc($clases) . '"><figcaption>' . esc($titulo) . '</figcaption>';
    $hay = false;
    foreach ($datos as $dato) {
        if (abs($dato['valor']) > 0.00001) {
            $hay = true;
            break;
        }
    }
    if (!$hay) {
        return $html . '<p class="vacio">Sin datos para representar</p></figure>';
    }

    $colores = ['#434d2e', '#6f8050', '#6d4828', '#b3bf9a', '#556339', '#a67c52', '#2f3523', '#d2d9c4', '#8a9a68', '#c4b49a'];
    $esAnillo = $tipo === 'anillo';
    $svg = '<svg class="grafica-svg" viewBox="' . ($esAnillo ? '0 0 240 220' : '0 0 440 268') . '" role="img" aria-label="' . esc($titulo) . '">';

    if ($tipo === 'linea' || $tipo === 'barras') {
        $svg .= graficaCartesiana($tipo, $datos, $colores);
    } else {
        $svg .= graficaCircular($tipo === 'anillo' ? 'anillo' : 'tarta', $datos, $colores, $textoCentro, !$esAnillo);
    }

    $leyenda = '';
    if ($esAnillo) {
        $leyenda = '<ul class="leyenda-anillo">';
        foreach ($datos as $i => $dato) {
            $color = colorDeCategoria($dato['label'], $colores, $i);
            $leyenda .= '<li><span style="background:' . esc($color) . '"></span>' . esc($dato['label']) . '</li>';
        }
        $leyenda .= '</ul>';
    }

    return $html . $svg . '</svg>' . $leyenda . '</figure>';
}

/**
 * @param list<array{label: string, valor: float}> $datos
 * @param list<string> $colores
 */
function graficaCartesiana(string $tipo, array $datos, array $colores): string
{
    $valores = array_column($datos, 'valor');
    $min = min(0.0, ...$valores);
    $max = max(0.0, ...$valores);
    if (abs($max - $min) < 0.00001) {
        $max = $min + 1;
    }

    $left = 58;
    $right = 424;
    $top = 18;
    $bottom = 214;
    $spanX = $right - $left;
    $spanY = $bottom - $top;
    $n = count($datos);
    $yDe = static function (float $valor) use ($min, $max, $bottom, $spanY): float {
        return $bottom - (($valor - $min) / ($max - $min)) * $spanY;
    };
    $y0 = $yDe(0.0);

    $out = '<line x1="' . $left . '" y1="' . svgNum($y0) . '" x2="' . $right . '" y2="' . svgNum($y0) . '" stroke="#d2d9c4" stroke-width="1"/>';
    foreach ([0.5, 1.0] as $fraccion) {
        $marca = $min + ($max - $min) * $fraccion;
        $y = $yDe($marca);
        $out .= '<line x1="' . $left . '" y1="' . svgNum($y) . '" x2="' . $right . '" y2="' . svgNum($y) . '" stroke="#e8ebe0" stroke-width="1"/>';
        $out .= '<text x="2" y="' . svgNum($y + 4) . '" font-size="13" fill="#556339">' . esc(recortarNumero($marca)) . '</text>';
    }

    if ($tipo === 'linea') {
        $puntos = [];
        foreach ($datos as $i => $dato) {
            $x = $left + ($n === 1 ? $spanX / 2 : ($i / ($n - 1)) * $spanX);
            $y = $yDe($dato['valor']);
            $puntos[] = ['x' => $x, 'y' => $y, 'label' => $dato['label'], 'valor' => $dato['valor']];
        }
        $coords = implode(' ', array_map(static fn (array $p): string => svgNum($p['x']) . ',' . svgNum($p['y']), $puntos));
        $area = svgNum($puntos[0]['x']) . ',' . svgNum($y0) . ' ' . $coords . ' ' . svgNum($puntos[$n - 1]['x']) . ',' . svgNum($y0);
        $out .= '<polygon points="' . $area . '" fill="#b3bf9a" opacity="0.45"/>';
        $out .= '<polyline points="' . $coords . '" fill="none" stroke="#434d2e" stroke-width="3" stroke-linejoin="round" stroke-linecap="round"/>';
        foreach ($puntos as $punto) {
            $out .= '<circle cx="' . svgNum($punto['x']) . '" cy="' . svgNum($punto['y']) . '" r="4.5" fill="#6f8050" stroke="#434d2e" stroke-width="2">'
                . '<title>' . esc($punto['label'] . ': ' . number_format($punto['valor'], 2, ',', '.')) . '</title></circle>';
            $out .= '<text x="' . svgNum($punto['x']) . '" y="242" text-anchor="middle" font-size="14" fill="#383f28">'
                . esc(recortarEtiqueta($punto['label'], max(3, (int) floor($spanX / max(1, $n) / 7)))) . '</text>';
        }

        return $out;
    }

    $ancho = ($spanX / $n) * 0.62;
    foreach ($datos as $i => $dato) {
        $centro = $left + ($i + 0.5) * ($spanX / $n);
        $y = $yDe($dato['valor']);
        $alto = abs($y0 - $y);
        $yRect = min($y, $y0);
        $color = $dato['valor'] < 0 ? '#6d4828' : $colores[$i % count($colores)];
        $out .= '<rect x="' . svgNum($centro - $ancho / 2) . '" y="' . svgNum($yRect) . '" width="' . svgNum($ancho) . '" height="' . svgNum(max(1, $alto)) . '" rx="3" fill="' . $color . '">'
            . '<title>' . esc($dato['label'] . ': ' . number_format($dato['valor'], 2, ',', '.')) . '</title></rect>';
        $out .= '<text x="' . svgNum($centro) . '" y="242" text-anchor="middle" font-size="14" fill="#383f28">'
            . esc(recortarEtiqueta($dato['label'], max(3, (int) floor($spanX / $n / 7)))) . '</text>';
    }

    return $out;
}

/**
 * @param list<array{label: string, valor: float}> $datos
 * @param list<string> $colores
 */
function graficaCircular(string $tipo, array $datos, array $colores, ?string $textoCentro = null, bool $leyendaEnSvg = true): string
{
    $total = array_sum(array_column($datos, 'valor'));
    if ($total <= 0) {
        return '';
    }
    $cx = $leyendaEnSvg ? 120 : 120;
    $cy = $leyendaEnSvg ? 128 : 110;
    $radio = 96;
    $radioInterior = $tipo === 'anillo' ? 58 : 0;
    $angulo = -M_PI / 2;
    $out = '';
    $leyendaY = 28;

    foreach ($datos as $i => $dato) {
        $delta = $dato['valor'] / $total * M_PI * 2;
        $fin = $angulo + $delta;
        $color = colorDeCategoria($dato['label'], $colores, $i);
        $out .= '<path d="' . arcoSvg($cx, $cy, $radio, $radioInterior, $angulo, $fin) . '" fill="' . $color . '">'
            . '<title>' . esc($dato['label'] . ': ' . number_format($dato['valor'], 2, ',', '.') . ' (' . number_format($dato['valor'] / $total * 100, 1, ',', '.') . ' %)') . '</title></path>';
        if ($leyendaEnSvg) {
            $out .= '<rect x="248" y="' . $leyendaY . '" width="12" height="12" rx="2" fill="' . $color . '"/>';
            $out .= '<text x="268" y="' . ($leyendaY + 13) . '" font-size="14" fill="#2f3523">'
                . esc(recortarEtiqueta($dato['label'], 18)) . '</text>';
            $leyendaY += 24;
        }
        $angulo = $fin;
    }

    if ($tipo === 'anillo' && $textoCentro !== null && $textoCentro !== '') {
        $tamano = strlen($textoCentro) > 11 ? 13 : 16;
        $out .= '<text x="' . svgNum($cx) . '" y="' . svgNum($cy - 8) . '" text-anchor="middle" font-size="13" fill="#556339">total</text>';
        $out .= '<text x="' . svgNum($cx) . '" y="' . svgNum($cy + 14) . '" text-anchor="middle" font-size="' . $tamano . '" font-weight="700" fill="#2f3523">'
            . esc($textoCentro) . '</text>';
    }

    return $out;
}

function colorDeCategoria(string $nombre, array $paleta, int $indice): string
{
    $fijas = [
        'Labores' => '#434d2e',
        'Fertilizantes' => '#6f8050',
        'Fitosanitarios' => '#6d4828',
        'Regadíos' => '#8a9a68',
        'Maquinaria' => '#556339',
        'Seguros' => '#a67c52',
        'Cuotas' => '#2f3523',
        'Otros' => '#b3bf9a',
        'Sin categoría' => '#c4b49a',
    ];

    return $fijas[$nombre] ?? $paleta[$indice % count($paleta)];
}

function arcoSvg(float $cx, float $cy, float $radio, float $radioInterior, float $inicio, float $fin): string
{
    $delta = $fin - $inicio;
    $punto = static function (float $r, float $a) use ($cx, $cy): array {
        return [$cx + $r * cos($a), $cy + $r * sin($a)];
    };

    if ($delta >= M_PI * 2 - 0.0001) {
        if ($radioInterior > 0) {
            return 'M ' . svgNum($cx - $radio) . ' ' . svgNum($cy)
                . ' a ' . svgNum($radio) . ' ' . svgNum($radio) . ' 0 1 0 ' . svgNum(2 * $radio) . ' 0'
                . ' a ' . svgNum($radio) . ' ' . svgNum($radio) . ' 0 1 0 ' . svgNum(-2 * $radio) . ' 0'
                . ' M ' . svgNum($cx - $radioInterior) . ' ' . svgNum($cy)
                . ' a ' . svgNum($radioInterior) . ' ' . svgNum($radioInterior) . ' 0 1 1 ' . svgNum(2 * $radioInterior) . ' 0'
                . ' a ' . svgNum($radioInterior) . ' ' . svgNum($radioInterior) . ' 0 1 1 ' . svgNum(-2 * $radioInterior) . ' 0 Z';
        }

        return 'M ' . svgNum($cx - $radio) . ' ' . svgNum($cy)
            . ' a ' . svgNum($radio) . ' ' . svgNum($radio) . ' 0 1 0 ' . svgNum(2 * $radio) . ' 0'
            . ' a ' . svgNum($radio) . ' ' . svgNum($radio) . ' 0 1 0 ' . svgNum(-2 * $radio) . ' 0 Z';
    }

    [$x1, $y1] = $punto($radio, $inicio);
    [$x2, $y2] = $punto($radio, $fin);
    $grande = $delta > M_PI ? 1 : 0;
    if ($radioInterior > 0) {
        [$x3, $y3] = $punto($radioInterior, $fin);
        [$x4, $y4] = $punto($radioInterior, $inicio);

        return 'M ' . svgNum($x1) . ' ' . svgNum($y1)
            . ' A ' . svgNum($radio) . ' ' . svgNum($radio) . ' 0 ' . $grande . ' 1 ' . svgNum($x2) . ' ' . svgNum($y2)
            . ' L ' . svgNum($x3) . ' ' . svgNum($y3)
            . ' A ' . svgNum($radioInterior) . ' ' . svgNum($radioInterior) . ' 0 ' . $grande . ' 0 ' . svgNum($x4) . ' ' . svgNum($y4)
            . ' Z';
    }

    return 'M ' . svgNum($cx) . ' ' . svgNum($cy)
        . ' L ' . svgNum($x1) . ' ' . svgNum($y1)
        . ' A ' . svgNum($radio) . ' ' . svgNum($radio) . ' 0 ' . $grande . ' 1 ' . svgNum($x2) . ' ' . svgNum($y2)
        . ' Z';
}

function svgNum(float $numero): string
{
    $texto = number_format($numero, 2, '.', '');

    return rtrim(rtrim($texto, '0'), '.');
}

function recortarEtiqueta(string $texto, int $max): string
{
    if ($max < 2) {
        $max = 2;
    }
    if (function_exists('mb_strlen') && mb_strlen($texto) > $max) {
        return mb_substr($texto, 0, $max - 1) . '…';
    }
    if (strlen($texto) > $max) {
        return substr($texto, 0, $max - 1) . '…';
    }

    return $texto;
}

function recortarNumero(float $numero): string
{
    if (abs($numero) >= 1000) {
        return number_format($numero / 1000, 1, ',', '.') . 'k';
    }

    return number_format($numero, abs($numero) >= 100 ? 0 : 1, ',', '.');
}

/**
 * Varias series sobre los mismos ejercicios. Cada botón muestra u oculta una,
 * y la escala se recalcula con las que quedan para poder compararlas.
 *
 * @param list<string> $etiquetas
 * @param list<array{id: string, nombre: string, unidad: string, color: string, valores: list<float>}> $series
 */
function graficaComparada(array $etiquetas, array $series, string $titulo, ?string $ayuda = null): string
{
    $payload = [
        'etiquetas' => array_values($etiquetas),
        'series' => array_values($series),
    ];
    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    if ($json === false) {
        $json = '{"etiquetas":[],"series":[]}';
    }

    $botones = '';
    foreach ($series as $serie) {
        $botones .= '<button type="button" class="comparador-serie activo" data-serie="' . esc($serie['id']) . '" aria-pressed="true">'
            . '<span style="--serie:' . esc($serie['color']) . '"></span>'
            . esc($serie['nombre'])
            . '</button>';
    }

    return '<figure class="grafica-card grafica-comparada" data-comparador>'
        . '<figcaption>' . esc($titulo) . '</figcaption>'
        . '<p class="comparador-ayuda">' . esc($ayuda ?? 'Activa las series que quieras comparar. La escala se ajusta a las que quedan visibles.') . '</p>'
        . '<div class="comparador-series" role="group" aria-label="Series del gráfico">' . $botones . '</div>'
        . '<svg class="grafica-svg grafica-comparada-svg" viewBox="0 0 720 320" role="img" aria-label="' . esc($titulo) . '"></svg>'
        . '<script type="application/json" class="comparador-datos">' . $json . '</script>'
        . '</figure>'
        . '<script>' . scriptGraficaComparada() . '</script>';
}

function scriptGraficaComparada(): string
{
    return <<<'JS'
(function () {
  var NS = 'http://www.w3.org/2000/svg';
  document.querySelectorAll('[data-comparador]:not([data-listo])').forEach(function (figura) {
    figura.dataset.listo = '1';
    var datosNodo = figura.querySelector('.comparador-datos');
    var svg = figura.querySelector('svg');
    if (!datosNodo || !svg) return;
    var datos = JSON.parse(datosNodo.textContent || '{}');
    var activas = {};
    datos.series.forEach(function (serie) { activas[serie.id] = true; });

    function el(nombre, attrs, texto) {
      var nodo = document.createElementNS(NS, nombre);
      Object.keys(attrs).forEach(function (clave) { nodo.setAttribute(clave, attrs[clave]); });
      if (texto !== undefined) nodo.textContent = texto;
      return nodo;
    }
    function num(n) {
      var abs = Math.abs(n);
      if (abs >= 1000) return (n / 1000).toLocaleString('es-ES', { maximumFractionDigits: 1 }) + 'k';
      return n.toLocaleString('es-ES', { maximumFractionDigits: abs >= 100 ? 0 : 1 });
    }
    function detalle(n, unidad) {
      var decimales = unidad === '€' ? 2 : (Math.abs(n - Math.round(n)) < 0.05 ? 0 : 1);
      var texto = n.toLocaleString('es-ES', { minimumFractionDigits: decimales, maximumFractionDigits: decimales });
      if (unidad === '€') return texto + ' €';
      if (unidad === 'L') return texto + ' L';
      return texto + ' kg';
    }
    function etiquetaUnidad(series) {
      var unidades = [];
      series.forEach(function (serie) {
        if (unidades.indexOf(serie.unidad) < 0) unidades.push(serie.unidad);
      });
      return unidades.length === 1 ? unidades[0] : '';
    }
    function rango(valores) {
      var min = Math.min(0, Math.min.apply(null, valores));
      var max = Math.max(0, Math.max.apply(null, valores));
      if (max - min < 0.001) max = min + 1;
      var hueco = (max - min) * 0.1;
      if (max > 0) max += hueco;
      if (min < 0) min -= hueco;
      return { min: min, max: max };
    }

    function dibujar() {
      while (svg.firstChild) svg.removeChild(svg.firstChild);
      var etiquetas = datos.etiquetas;
      var n = etiquetas.length;
      if (!n) return;
      var euros = datos.series.filter(function (s) { return activas[s.id] && s.unidad === '€'; });
      var kilos = datos.series.filter(function (s) { return activas[s.id] && s.unidad !== '€'; });
      var doble = euros.length > 0 && kilos.length > 0;
      var left = 62;
      var right = doble ? 656 : 692;
      var top = 22;
      var bottom = 262;
      var spanX = right - left;
      var spanY = bottom - top;
      var valoresEuro = [];
      var valoresKilo = [];
      euros.forEach(function (s) { valoresEuro = valoresEuro.concat(s.valores); });
      kilos.forEach(function (s) { valoresKilo = valoresKilo.concat(s.valores); });
      var ejeIzq = euros.length ? rango(valoresEuro) : rango(valoresKilo);
      var ejeDer = doble ? rango(valoresKilo) : null;

      function yDe(valor, eje) {
        return bottom - ((valor - eje.min) / (eje.max - eje.min)) * spanY;
      }
      function xDe(i) {
        return n === 1 ? left + spanX / 2 : left + (i / (n - 1)) * spanX;
      }

      [0, 0.5, 1].forEach(function (fraccion) {
        var marca = ejeIzq.min + (ejeIzq.max - ejeIzq.min) * fraccion;
        var y = yDe(marca, ejeIzq);
        svg.appendChild(el('line', { x1: left, y1: y, x2: right, y2: y, stroke: fraccion === 0 && ejeIzq.min < 0 ? '#d2d9c4' : '#e8ebe0', 'stroke-width': 1 }));
        svg.appendChild(el('text', { x: 4, y: y + 4, 'font-size': 13, fill: '#556339' }, num(marca)));
        if (ejeDer) {
          var marcaDer = ejeDer.min + (ejeDer.max - ejeDer.min) * fraccion;
          svg.appendChild(el('text', { x: 716, y: y + 4, 'text-anchor': 'end', 'font-size': 13, fill: '#6f8050' }, num(marcaDer)));
        }
      });
      if (ejeIzq.min < 0 && ejeIzq.max > 0) {
        var y0 = yDe(0, ejeIzq);
        svg.appendChild(el('line', { x1: left, y1: y0, x2: right, y2: y0, stroke: '#d2d9c4', 'stroke-width': 1.4 }));
      }
      svg.appendChild(el('text', { x: 4, y: 14, 'font-size': 12, fill: '#556339', 'font-weight': 700 }, euros.length ? '€' : etiquetaUnidad(kilos)));
      if (ejeDer) svg.appendChild(el('text', { x: 716, y: 14, 'text-anchor': 'end', 'font-size': 12, fill: '#6f8050', 'font-weight': 700 }, etiquetaUnidad(kilos)));

      function trazar(serie, eje) {
        var puntos = serie.valores.map(function (valor, i) {
          return { x: xDe(i), y: yDe(valor, eje), valor: valor, label: etiquetas[i] };
        });
        var coords = puntos.map(function (p) { return p.x + ',' + p.y; }).join(' ');
        var trazo = { points: coords, fill: 'none', stroke: serie.color, 'stroke-width': 2.6, 'stroke-linejoin': 'round', 'stroke-linecap': 'round' };
        if (serie.unidad === 'kg') trazo['stroke-dasharray'] = '7 4';
        if (serie.unidad === 'L') trazo['stroke-dasharray'] = '2 3';
        svg.appendChild(el('polyline', trazo));
        puntos.forEach(function (punto) {
          var circulo = el('circle', { cx: punto.x, cy: punto.y, r: 4.5, fill: '#fff', stroke: serie.color, 'stroke-width': 2.4 });
          circulo.appendChild(el('title', {}, punto.label + ' · ' + serie.nombre + ': ' + detalle(punto.valor, serie.unidad)));
          svg.appendChild(circulo);
        });
      }
      euros.forEach(function (serie) { trazar(serie, ejeIzq); });
      kilos.forEach(function (serie) { trazar(serie, ejeDer || ejeIzq); });

      etiquetas.forEach(function (etiqueta, i) {
        svg.appendChild(el('text', { x: xDe(i), y: 296, 'text-anchor': 'middle', 'font-size': 13, fill: '#383f28' }, String(etiqueta)));
      });
    }

    figura.querySelectorAll('.comparador-serie').forEach(function (boton) {
      boton.addEventListener('click', function () {
        var id = boton.getAttribute('data-serie');
        var encendidas = Object.keys(activas).filter(function (clave) { return activas[clave]; });
        if (activas[id] && encendidas.length === 1) return;
        activas[id] = !activas[id];
        boton.classList.toggle('activo', activas[id]);
        boton.setAttribute('aria-pressed', activas[id] ? 'true' : 'false');
        dibujar();
      });
    });
    dibujar();
  });
})();
JS;
}

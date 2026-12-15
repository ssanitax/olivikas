<?php

declare(strict_types=1);

/*
 * Datos de prueba: dos personas sin contraseña y cinco olivares inventados, con tres campañas
 * (2023, 2024 y 2025) y lo que va de 2026. Sirven para enseñar la aplicación sin escribir nada a mano.
 *
 * Se cargan desde Administración → Datos de prueba (o al instalar) y se borran desde el mismo sitio.
 * Los ids de lo creado se guardan en el parámetro «datos_prueba», así el borrado solo toca lo suyo.
 *
 * Todo pasa por las mismas funciones que usan las pantallas (cosechas, facturas comunes,
 * liquidaciones conjuntas, subvenciones), para que los números salgan igual que si se escribieran a mano.
 */

const PARAMETRO_DATOS_PRUEBA = 'datos_prueba';

/** @return array{usuarios: list<string>, olivares: list<string>}|null */
function datosDePruebaCargados(): ?array
{
    $texto = parametroApp(PARAMETRO_DATOS_PRUEBA, '');
    if ($texto === '') {
        return null;
    }
    $datos = json_decode($texto, true);
    if (!is_array($datos)) {
        return null;
    }

    return [
        'usuarios' => array_values(array_map('strval', (array) ($datos['usuarios'] ?? []))),
        'olivares' => array_values(array_map('strval', (array) ($datos['olivares'] ?? []))),
    ];
}

/** Las dos personas de prueba: usuario => nombre. */
function personasDePrueba(): array
{
    return [
        'carmen' => 'Carmen Ruiz',
        'paco' => 'Paco Jiménez',
    ];
}

/**
 * Crea las personas, los olivares y sus apuntes. Si algo falla a medias, borra lo que llegó a crear.
 *
 * @return array{usuarios: int, olivares: int}
 */
function cargarDatosDePrueba(): array
{
    if (datosDePruebaCargados() !== null) {
        throw new RuntimeException('Los datos de prueba ya están cargados. Bórralos antes si quieres empezar de cero.');
    }

    $bd = obtenerConexion();
    $existe = $bd->prepare('SELECT 1 FROM usuarios WHERE usuario = ?');
    foreach (array_keys(personasDePrueba()) as $usuarioLogin) {
        $existe->execute([$usuarioLogin]);
        if ($existe->fetch()) {
            throw new RuntimeException('Ya hay alguien con el usuario «' . $usuarioLogin . '». Cámbialo o bórralo antes de cargar los datos de prueba.');
        }
    }

    $creado = ['usuarios' => [], 'olivares' => []];
    try {
        foreach (personasDePrueba() as $usuarioLogin => $nombre) {
            $creado['usuarios'][$usuarioLogin] = crearUsuario($nombre, $usuarioLogin, '');
            guardarRegistroDatosDePrueba($creado);
        }
        $carmen = $creado['usuarios']['carmen'];
        $paco = $creado['usuarios']['paco'];

        $olivares = olivaresDePrueba($carmen, $paco);
        foreach ($olivares as $clave => $olivar) {
            $id = crearOlivarComoAdmin(
                $olivar['nombre'],
                $olivar['propietarios'],
                null,
                $olivar['superficie_m2'],
                $olivar['num_olivas'],
                $olivar['referencia_catastral'],
                $olivar['mote'],
                $olivar['modo_reparto'],
            );
            guardarSigpacOlivar($id, $olivar['sigpac']);
            $creado['olivares'][$clave] = $id;
            guardarRegistroDatosDePrueba($creado);
        }

        apuntesDePrueba($creado['olivares'], $carmen, $paco);
    } catch (Throwable $e) {
        borrarDatosDePrueba();
        throw $e;
    }

    registrarOperacion('datos_prueba', 'cargados');

    return ['usuarios' => count($creado['usuarios']), 'olivares' => count($creado['olivares'])];
}

/** @param array{usuarios: array<string, string>, olivares: array<string, string>} $creado */
function guardarRegistroDatosDePrueba(array $creado): void
{
    guardarParametro(PARAMETRO_DATOS_PRUEBA, (string) json_encode([
        'usuarios' => array_values($creado['usuarios']),
        'olivares' => array_values($creado['olivares']),
    ]));
}

/**
 * Los cinco olivares: tres repartidos por porcentaje, uno por número de olivas y uno de una sola persona.
 *
 * @return array<string, array<string, mixed>>
 */
function olivaresDePrueba(string $carmen, string $paco): array
{
    $sigpac = static fn (int $poligono, int $parcela, int $recinto): array => [
        'provincia' => 23,
        'municipio' => 50,
        'poligono' => $poligono,
        'parcela' => $parcela,
        'recinto' => $recinto,
    ];

    return [
        'loma' => [
            'nombre' => 'La Loma',
            'mote' => 'La de arriba',
            'superficie_m2' => 24000.0,
            'num_olivas' => 240,
            'referencia_catastral' => '23050A012000340000PR',
            'sigpac' => $sigpac(12, 34, 1),
            'modo_reparto' => 'porcentaje',
            'propietarios' => calcularRepartoDuenos('porcentaje', [$carmen, $paco], [$carmen => '50', $paco => '50'], []),
        ],
        'llanos' => [
            'nombre' => 'Los Llanos',
            'mote' => 'El llano grande',
            'superficie_m2' => 36000.0,
            'num_olivas' => 360,
            'referencia_catastral' => '23050A012000410000PR',
            'sigpac' => $sigpac(12, 41, 2),
            'modo_reparto' => 'porcentaje',
            'propietarios' => calcularRepartoDuenos('porcentaje', [$carmen, $paco], [$carmen => '70', $paco => '30'], []),
        ],
        'cerrillo' => [
            'nombre' => 'El Cerrillo',
            'mote' => 'El del pino',
            'superficie_m2' => 18000.0,
            'num_olivas' => 150,
            'referencia_catastral' => '23050A014000070000PR',
            'sigpac' => $sigpac(14, 7, 1),
            'modo_reparto' => 'porcentaje',
            'propietarios' => calcularRepartoDuenos('porcentaje', [$carmen, $paco], [$carmen => '33.33', $paco => '66.67'], []),
        ],
        'canada' => [
            'nombre' => 'Cañada Honda',
            'mote' => 'La del arroyo',
            'superficie_m2' => 30000.0,
            'num_olivas' => 300,
            'referencia_catastral' => '23050A015000220000PR',
            'sigpac' => $sigpac(15, 22, 1),
            'modo_reparto' => 'olivas',
            'propietarios' => calcularRepartoDuenos('olivas', [$carmen, $paco], [], [$carmen => '180', $paco => '120']),
        ],
        'huerta' => [
            'nombre' => 'Huerta del Molino',
            'mote' => 'La de riego',
            'superficie_m2' => 12000.0,
            'num_olivas' => 110,
            'referencia_catastral' => '23050A009000880000PR',
            'sigpac' => $sigpac(9, 88, 3),
            'modo_reparto' => 'porcentaje',
            'propietarios' => calcularRepartoDuenos('porcentaje', [$carmen], [], []),
        ],
    ];
}

/**
 * Cosechas, liquidaciones, gastos, subvenciones y valor catastral.
 * Los cuatro olivares que comparten Carmen y Paco van juntos a la cooperativa;
 * la Huerta del Molino, que es solo de Carmen, va a otra almazara y se apunta aparte.
 *
 * @param array<string, string> $o ids de los olivares por clave (loma, llanos, cerrillo, canada, huerta)
 */
function apuntesDePrueba(array $o, string $carmen, string $paco): void
{
    $compartidos = [$o['loma'], $o['llanos'], $o['cerrillo'], $o['canada']];
    $bd = obtenerConexion();

    // --- Cosechas: kilos de aceituna y rendimiento graso (%) por olivar y campaña ---
    $cosechas = [
        2023 => ['cierre' => '2024-02-15', 'nota' => 'Año de sequía: poca aceituna.', 'kilos' => [
            'loma' => [4900, 20.5], 'llanos' => [7200, 21.0], 'cerrillo' => [2900, 19.8], 'canada' => [6100, 20.2], 'huerta' => [3300, 22.0],
        ]],
        2024 => ['cierre' => '2025-02-10', 'nota' => null, 'kilos' => [
            'loma' => [7700, 21.2], 'llanos' => [11500, 20.6], 'cerrillo' => [4600, 20.1], 'canada' => [9800, 21.5], 'huerta' => [4700, 22.8],
        ]],
        2025 => ['cierre' => '2026-02-12', 'nota' => 'Buena campaña.', 'kilos' => [
            'loma' => [9100, 20.8], 'llanos' => [13700, 21.4], 'cerrillo' => [5500, 19.9], 'canada' => [11400, 20.9], 'huerta' => [5200, 23.1],
        ]],
    ];
    $litros = static fn (int $kilos, float $rendimiento): float => round($kilos * $rendimiento / 100 / 0.916);
    $cosechaHuerta = [];
    foreach ($cosechas as $anio => $campania) {
        $porOlivar = [];
        foreach (['loma', 'llanos', 'cerrillo', 'canada'] as $clave) {
            [$kilos, $rendimiento] = $campania['kilos'][$clave];
            $porOlivar[$o[$clave]] = [
                'kilos' => (float) $kilos,
                'litrosAceite' => $litros($kilos, $rendimiento),
                'rendimiento' => $rendimiento,
            ];
        }
        guardarEjercicioCosechas($anio, $campania['cierre'], $campania['nota'], $porOlivar, $paco);

        [$kilos, $rendimiento] = $campania['kilos']['huerta'];
        $cosechaHuerta[$anio] = generarId();
        $bd->prepare(
            'INSERT INTO cosechas (id, explotacion_id, anio, kilos, litros_aceite, rendimiento, fecha_registro, notas)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        )->execute([$cosechaHuerta[$anio], $o['huerta'], $anio, $kilos, $litros($kilos, $rendimiento), $rendimiento, $campania['cierre'], null]);
    }

    // --- Liquidaciones: anticipo y liquidación final de cada campaña (€ por kg de aceituna) ---
    $precios = [
        2023 => ['anticipo' => ['2024-03-20', 1.45], 'final' => ['2024-07-15', 1.62], 'huerta' => ['2024-05-10', 1.60]],
        2024 => ['anticipo' => ['2025-03-18', 0.80], 'final' => ['2025-07-10', 0.89], 'huerta' => ['2025-05-12', 0.88]],
        2025 => ['anticipo' => ['2026-03-19', 0.86], 'final' => ['2026-07-14', 0.97], 'huerta' => ['2026-05-08', 0.95]],
    ];
    foreach ($precios as $anio => $pagos) {
        $kilosPool = 0;
        foreach (['loma', 'llanos', 'cerrillo', 'canada'] as $clave) {
            $kilosPool += $cosechas[$anio]['kilos'][$clave][0];
        }
        $kilosAnticipo = (int) round($kilosPool * 0.6);
        $tramos = [
            ['anticipo', $kilosAnticipo, 'Anticipo de la cooperativa'],
            ['final', $kilosPool - $kilosAnticipo, 'Liquidación final de la cooperativa'],
        ];
        foreach ($tramos as [$tramo, $kilos, $nota]) {
            [$fecha, $precio] = $pagos[$tramo];
            guardarLiquidacionComun([
                'anio' => $anio,
                'kilos' => (float) $kilos,
                'precioPorKilo' => $precio,
                'importeTotal' => round($kilos * $precio, 2),
                'fecha' => $fecha,
                'notas' => $nota . ' (Cooperativa Virgen del Olivar)',
                'reparto' => 'kilos',
                'olivarIds' => $compartidos,
            ], $paco);
        }

        [$fecha, $precio] = $pagos['huerta'];
        $kilos = $cosechas[$anio]['kilos']['huerta'][0];
        $bd->prepare(
            'INSERT INTO liquidaciones (id, explotacion_id, cosecha_id, anio, kilos, precio_por_kilo, importe_total, fecha, notas)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
        )->execute([generarId(), $o['huerta'], $cosechaHuerta[$anio], $anio, $kilos, $precio, round($kilos * $precio, 2), $fecha, 'Almazara La Esperanza']);
    }

    // --- Facturas que se reparten entre los cuatro olivares compartidos ---
    // [fecha, descripción, categoría, importe, reparto, quién pagó: carmen | paco | cada_uno | null]
    $facturas = [
        ['2023-01-20', 'Cuota anual de la cooperativa', 'Cuotas', 120.00, 'igual', 'cada_uno'],
        ['2023-02-28', 'Poda', 'Labores', 1450.00, 'olivas', 'carmen'],
        ['2023-04-12', 'Seguro agrario', 'Seguros', 380.00, 'olivas', 'paco'],
        ['2023-05-18', 'Abono foliar', 'Fertilizantes', 620.00, 'olivas', 'carmen'],
        ['2023-10-05', 'Tratamiento contra el repilo', 'Fitosanitarios', 480.00, 'olivas', 'paco'],
        ['2023-12-18', 'Recolección (cuadrilla)', 'Labores', 2600.00, 'kilos', 'paco'],
        ['2024-01-22', 'Cuota anual de la cooperativa', 'Cuotas', 125.00, 'igual', 'cada_uno'],
        ['2024-03-04', 'Poda', 'Labores', 1520.00, 'olivas', 'carmen'],
        ['2024-04-10', 'Seguro agrario', 'Seguros', 395.00, 'olivas', 'paco'],
        ['2024-05-21', 'Abono foliar', 'Fertilizantes', 650.00, 'olivas', 'carmen'],
        ['2024-10-08', 'Tratamiento contra el repilo', 'Fitosanitarios', 510.00, 'olivas', 'paco'],
        ['2024-12-16', 'Recolección (cuadrilla)', 'Labores', 4100.00, 'kilos', 'paco'],
        ['2025-01-20', 'Cuota anual de la cooperativa', 'Cuotas', 125.00, 'igual', 'cada_uno'],
        ['2025-02-26', 'Poda', 'Labores', 1600.00, 'olivas', 'carmen'],
        ['2025-04-09', 'Seguro agrario', 'Seguros', 410.00, 'olivas', 'paco'],
        ['2025-05-20', 'Abono foliar', 'Fertilizantes', 690.00, 'olivas', 'carmen'],
        ['2025-10-07', 'Tratamiento contra el repilo', 'Fitosanitarios', 530.00, 'olivas', 'paco'],
        ['2025-12-15', 'Recolección (cuadrilla)', 'Labores', 4800.00, 'kilos', 'paco'],
        ['2026-01-19', 'Cuota anual de la cooperativa', 'Cuotas', 130.00, 'igual', 'cada_uno'],
        ['2026-02-24', 'Poda', 'Labores', 1650.00, 'olivas', 'carmen'],
        ['2026-04-14', 'Seguro agrario', 'Seguros', 425.00, 'olivas', 'paco'],
        ['2026-05-19', 'Abono foliar', 'Fertilizantes', 710.00, 'olivas', 'carmen'],
        ['2026-10-06', 'Tratamiento contra el repilo', 'Fitosanitarios', 560.00, 'olivas', null],
    ];
    $quien = ['carmen' => $carmen, 'paco' => $paco];
    foreach ($facturas as [$fecha, $descripcion, $categoria, $importe, $reparto, $pago]) {
        guardarGastoComun([
            'descripcion' => $descripcion,
            'importe' => $importe,
            'fecha' => $fecha,
            'categoria' => $categoria,
            'notas' => null,
            'pagadoPorUsuarioId' => $quien[$pago] ?? null,
            'pagoCadaUno' => $pago === 'cada_uno',
            'reparto' => $reparto,
            'olivarIds' => $compartidos,
        ], $paco);
    }

    // --- Gastos de un solo olivar ---
    $gastosSueltos = [
        ['huerta', '2023-03-02', 'Poda', 'Labores', 380.00, null],
        ['huerta', '2023-07-31', 'Riego por goteo (luz y agua)', 'Regadíos', 540.00, null],
        ['huerta', '2023-12-12', 'Recolección', 'Labores', 760.00, null],
        ['huerta', '2024-03-06', 'Poda', 'Labores', 395.00, null],
        ['huerta', '2024-05-14', 'Abono', 'Fertilizantes', 210.00, null],
        ['huerta', '2024-07-30', 'Riego por goteo (luz y agua)', 'Regadíos', 560.00, null],
        ['huerta', '2024-12-10', 'Recolección', 'Labores', 980.00, null],
        ['huerta', '2025-03-03', 'Poda', 'Labores', 410.00, null],
        ['huerta', '2025-05-13', 'Abono', 'Fertilizantes', 225.00, null],
        ['huerta', '2025-07-29', 'Riego por goteo (luz y agua)', 'Regadíos', 590.00, null],
        ['huerta', '2025-12-09', 'Recolección', 'Labores', 1050.00, null],
        ['huerta', '2026-03-02', 'Poda', 'Labores', 425.00, null],
        ['huerta', '2026-07-28', 'Riego por goteo (luz y agua)', 'Regadíos', 610.00, null],
        ['canada', '2024-09-17', 'Reparación de la cerca', 'Otros', 340.00, 'paco'],
        ['llanos', '2025-06-11', 'Desbroce con tractor', 'Maquinaria', 450.00, 'carmen'],
        ['cerrillo', '2026-03-23', 'Replantar 6 olivos secos', 'Otros', 270.00, 'paco'],
    ];
    $insertarGasto = $bd->prepare(
        'INSERT INTO gastos (id, explotacion_id, descripcion, importe, fecha, categoria, notas, pagado_por_usuario_id, pago_cada_uno)
         VALUES (?, ?, ?, ?, ?, ?, NULL, ?, 0)',
    );
    foreach ($gastosSueltos as [$clave, $fecha, $descripcion, $categoria, $importe, $pago]) {
        $insertarGasto->execute([generarId(), $o[$clave], $descripcion, $importe, $fecha, $categoria, $quien[$pago] ?? null]);
    }

    // --- Subvenciones: la PAC de cada año (la compartida se reparte por olivas) ---
    $ayudas = [
        ['2023-12-14', 'Ayuda básica a la renta (PAC)', 1850.00, $compartidos],
        ['2023-12-14', 'Ayuda básica a la renta (PAC)', 260.00, [$o['huerta']]],
        ['2024-12-12', 'Ayuda básica a la renta (PAC)', 1900.00, $compartidos],
        ['2024-12-12', 'Ayuda básica a la renta (PAC)', 265.00, [$o['huerta']]],
        ['2025-06-20', 'Ecorregímenes (cubierta vegetal)', 640.00, $compartidos],
        ['2025-12-11', 'Ayuda básica a la renta (PAC)', 1920.00, $compartidos],
        ['2025-12-11', 'Ayuda básica a la renta (PAC)', 270.00, [$o['huerta']]],
    ];
    foreach ($ayudas as [$fecha, $descripcion, $importe, $olivarIds]) {
        $usuario = in_array($o['huerta'], $olivarIds, true) ? $carmen : $paco;
        guardarSubvencionEnOlivares([
            'descripcion' => $descripcion,
            'importe' => $importe,
            'fecha' => $fecha,
            'notas' => null,
            'olivarIds' => $olivarIds,
        ], $usuario);
    }

    // --- Valor catastral de cada olivar ---
    $catastro = ['loma' => 9800.0, 'llanos' => 14600.0, 'cerrillo' => 7100.0, 'canada' => 12200.0, 'huerta' => 8900.0];
    foreach ($catastro as $clave => $valor) {
        foreach ([2023, 2024, 2025] as $paso => $anio) {
            añadirValorCatastral([
                'id' => generarId(),
                'anio' => $anio,
                'valor' => round($valor * (1 + 0.02 * $paso), 2),
                'notas' => null,
            ], $o[$clave]);
        }
    }
}

/**
 * Borra las personas y los olivares de prueba con todo lo suyo.
 * Una factura, liquidación o subvención común solo se borra si todos sus olivares son de prueba.
 */
function borrarDatosDePrueba(): void
{
    $datos = datosDePruebaCargados();
    if ($datos === null) {
        return;
    }

    $bd = obtenerConexion();
    $olivares = $datos['olivares'];
    $usuarios = $datos['usuarios'];
    $pdfGastos = [];
    $pdfSubvenciones = [];

    $bd->beginTransaction();
    try {
        if ($olivares !== []) {
            $marcas = implode(',', array_fill(0, count($olivares), '?'));
            $comunes = [
                'gastos' => 'gasto_olivares',
                'liquidaciones' => 'liquidacion_olivares',
                'subvenciones' => 'subvencion_olivares',
            ];
            foreach ($comunes as $tabla => $enlace) {
                $columna = match ($tabla) {
                    'gastos' => 'gasto_id',
                    'liquidaciones' => 'liquidacion_id',
                    default => 'subvencion_id',
                };
                $stmt = $bd->prepare(
                    "SELECT id FROM $tabla
                     WHERE explotacion_id IS NULL
                       AND id IN (SELECT $columna FROM $enlace WHERE explotacion_id IN ($marcas))
                       AND id NOT IN (SELECT $columna FROM $enlace WHERE explotacion_id NOT IN ($marcas))",
                );
                $stmt->execute(array_merge($olivares, $olivares));
                $ids = array_map('strval', $stmt->fetchAll(PDO::FETCH_COLUMN));
                if ($tabla === 'gastos') {
                    $pdfGastos = $ids;
                } elseif ($tabla === 'subvenciones') {
                    $pdfSubvenciones = $ids;
                }
                $borrar = $bd->prepare("DELETE FROM $tabla WHERE id = ?");
                foreach ($ids as $id) {
                    $borrar->execute([$id]);
                }
            }

            $deOlivar = static function (string $tabla) use ($bd, $marcas, $olivares): array {
                $stmt = $bd->prepare("SELECT id FROM $tabla WHERE explotacion_id IN ($marcas)");
                $stmt->execute($olivares);

                return array_map('strval', $stmt->fetchAll(PDO::FETCH_COLUMN));
            };
            $pdfGastos = array_merge($pdfGastos, $deOlivar('gastos'));
            $pdfSubvenciones = array_merge($pdfSubvenciones, $deOlivar('subvenciones'));

            // Las liquidaciones apuntan a cosechas (sin borrado en cascada): van primero.
            $bd->prepare("DELETE FROM liquidaciones WHERE explotacion_id IN ($marcas)")->execute($olivares);
            $bd->prepare("DELETE FROM explotaciones WHERE id IN ($marcas)")->execute($olivares);
        }
        if ($usuarios !== []) {
            $marcas = implode(',', array_fill(0, count($usuarios), '?'));
            $bd->prepare("DELETE FROM usuarios WHERE id IN ($marcas)")->execute($usuarios);
        }
        $bd->prepare('DELETE FROM parametros WHERE clave = ?')->execute([PARAMETRO_DATOS_PRUEBA]);
        $bd->commit();
    } catch (Throwable $e) {
        if ($bd->inTransaction()) {
            $bd->rollBack();
        }
        throw $e;
    }

    // Los PDF que alguien haya subido a esos apuntes se quitan después, ya fuera de la base.
    foreach ($pdfGastos as $id) {
        eliminarPdfGasto($id);
    }
    foreach ($pdfSubvenciones as $id) {
        eliminarPdfSubvencion($id);
    }
    registrarOperacion('datos_prueba', 'borrados');
}

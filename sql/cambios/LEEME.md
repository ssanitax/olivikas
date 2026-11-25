# Cambios SQL (histórico MySQL)

La aplicación usa **SQLite** (`datos/olivikas.sqlite`). El esquema actual está en `sql/olivikas.sql` y se crea solo al entrar.

Los archivos de esta carpeta son el historial de cuando la base era MySQL. No hace falta ejecutarlos.

Si la base **MySQL ya existía** y aún no habías aplicado alguno, el orden era:

| Nº | Archivo | Qué hace |
|----|---------|----------|
| 001 | `001_participacion_usuario_y_pagado_gastos.sql` | % en usuarios + quién pagó el gasto |
| 002 | `002_login_usuario_password_claro.sql` | Email/hash → usuario/contraseña en claro |
| 003 | `003_participacion_por_olivar.sql` | El % pasa a cada olivar (usuario_explotacion), no al usuario |
| 004 | `004_ejercicio_por_cierre_cosecha.sql` | Sin SQL: gastos por ejercicio según fecha cierre de cosecha (solo actualizar PHP) |
| 005 | `005_gastos_comunes.sql` | Facturas comunes (varios olivares) con reparto por kg o a partes iguales |
| 006 | `006_ventas_comunes.sql` | Ventas conjuntas: kg por olivar en Cosechas, venta unificada con reparto por kg |
| 007 | `007_enlace_cartografia_olivar.sql` | URL de cartografía por olivar (Google Maps, SIGPAC, etc.) |
| 008 | `008_enlace_como_llegar.sql` | *(Obsoleto)* Ya no se usa en la app; puedes omitirlo |
| 009 | `009_superficie_y_olivas.sql` | Superficie en m² y número de olivas de cada olivar |
| 010 | `010_valor_catastral.sql` | Valor catastral por olivar y año (actualización anual) |
| 011 | `011_referencia_catastral.sql` | Referencia catastral por olivar |
| 012 | `012_valor_catastral_persona.sql` | Valor catastral por dueño (el del olivar es el 100 %) |
| 013 | `013_mote_olivar.sql` | Mote o apodo familiar del olivar (opcional) |
| 014 | `014_gasto_pdf.sql` | PDF de factura asociado a gastos y facturas comunes |
| 015 | `015_subvenciones.sql` | Subvenciones / ayudas por olivar (ingreso, con PDF opcional) |
| 016 | `016_pago_cada_uno.sql` | Opción «cada uno lo suyo» en quién pagó el gasto |
| 017 | `017_litros_aceite_cosecha.sql` | Litros de aceite en cada cosecha (opcional) |
| 018 | `018_subvenciones_comunes.sql` | Subvenciones comunes repartidas por olivas entre olivares |
| 019 | `019_cosecha_kilos_opcional.sql` | Kilos opcionales al registrar una cosecha |
| 020 | `020_venta_kilos_opcional.sql` | Kilos opcionales en ventas + importe total |
| 021 | `021_cosechas_comunes.sql` | Cosecha conjunta: misma campaña y cierre en varios olivares |
| 022 | `022_venta_reparto_olivas.sql` | Reparto de ventas conjuntas (por olivas, kg o partes iguales) |
| 023 | `023_plan_usuario.sql` | Plan básico o pro por usuario |

Si prefieres **empezar de cero**, no uses esta carpeta: ejecuta solo `sql/olivikas.sql` (borra y recrea todo).

Cada cambio nuevo de la app irá añadiendo `004_…`, `005_…`, etc., y `olivikas.sql` se mantendrá siempre con el esquema completo actual.

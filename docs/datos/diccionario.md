# Diccionario de datos

Todas las tablas de `datos/olivikas.sqlite` (esquema versión 2). **PK** = clave primaria, **FK** = clave ajena (a qué tabla apunta y qué pasa al borrar). Las columnas que admiten vacío pone «Sí» en *Nulo*.

Las claves ajenas están activas (`PRAGMA foreign_keys = ON`): al borrar un olivar se borran en cascada sus gastos, cosechas, liquidaciones, etc.

## usuarios

Personas que entran en la aplicación.

| Campo | Tipo | Nulo | Clave | Descripción |
|---|---|---|---|---|
| id | TEXT | No | PK | Identificador (32 caracteres hexadecimales). |
| usuario | TEXT | No | Único | Nombre de usuario con el que aparece en «Quién entra». |
| nombre | TEXT | No | | Nombre visible. |
| password | TEXT | No | | Contraseña cifrada (`password_hash`) o vacía si se creó sin contraseña. |
| es_admin | INTEGER | No | | 1 = administra (ve Administración, Informes…), 0 = no. |
| creado_en | TEXT | No | | Fecha y hora de alta (automática). |

## explotaciones

Los olivares.

| Campo | Tipo | Nulo | Clave | Descripción |
|---|---|---|---|---|
| id | TEXT | No | PK | Identificador. |
| nombre | TEXT | No | | Nombre del olivar. |
| mote | TEXT | Sí | | Otro nombre con el que se le conoce. |
| enlace_cartografia | TEXT | Sí | | Enlace a un mapa. |
| superficie_m2 | REAL | Sí | | Superficie en metros cuadrados (para el coste por hectárea). |
| num_olivas | INTEGER | Sí | | Número de olivos. Si se reparte por olivas, es la suma de las de los dueños. |
| referencia_catastral | TEXT | Sí | | Referencia del Catastro (10 a 30 caracteres). |
| sigpac_provincia, sigpac_municipio, sigpac_poligono, sigpac_parcela, sigpac_recinto | INTEGER | Sí | | Referencia SIGPAC: o los cinco números o ninguno. |
| modo_reparto | TEXT | No | | `porcentaje` u `olivas`: cómo se reparte entre dueños. |
| creado_en | TEXT | No | | Fecha de alta. |

## usuario_explotacion

Quién tiene cada olivar y en qué parte.

| Campo | Tipo | Nulo | Clave | Descripción |
|---|---|---|---|---|
| usuario_id | TEXT | No | PK, FK → usuarios (cascada) | Persona. |
| explotacion_id | TEXT | No | PK, FK → explotaciones (cascada) | Olivar. |
| participacion | REAL | No | | % de esa persona (los dueños suman 100). 0 = «Solo ver». |
| olivas | INTEGER | Sí | | Olivas de esa persona, si el olivar se reparte por olivas. |

## gastos

Gastos de un olivar y facturas comunes.

| Campo | Tipo | Nulo | Clave | Descripción |
|---|---|---|---|---|
| id | TEXT | No | PK | Identificador. |
| explotacion_id | TEXT | Sí | FK → explotaciones (cascada) | Olivar. `NULL` si es una factura común (ver `gasto_olivares`). |
| descripcion | TEXT | No | | Qué se pagó. |
| importe | REAL | No | | Importe en euros. |
| fecha | TEXT | No | | Fecha de pago (`AAAA-MM-DD`). |
| categoria | TEXT | Sí | | Labores, Fertilizantes, Fitosanitarios, Regadíos, Maquinaria, Seguros, Cuotas u Otros. |
| notas | TEXT | Sí | | Notas libres. |
| archivo_pdf | TEXT | Sí | | Nombre original del PDF adjunto (el archivo está en `datos/gastos/`). |
| pagado_por_usuario_id | TEXT | Sí | FK → usuarios (pone `NULL`) | Quién lo adelantó, para el saldo entre dueños. |
| pago_cada_uno | INTEGER | No | | 1 = cada dueño pagó su parte. |
| reparto | TEXT | Sí | | Solo en comunes: `igual`, `olivas` o `kilos`. |

## gasto_olivares

Olivares entre los que se reparte una factura común.

| Campo | Tipo | Nulo | Clave | Descripción |
|---|---|---|---|---|
| gasto_id | TEXT | No | PK, FK → gastos (cascada) | Factura. |
| explotacion_id | TEXT | No | PK, FK → explotaciones (cascada) | Olivar incluido. |

## cosechas

Kilos recogidos por olivar y campaña.

| Campo | Tipo | Nulo | Clave | Descripción |
|---|---|---|---|---|
| id | TEXT | No | PK | Identificador. |
| explotacion_id | TEXT | No | FK → explotaciones (cascada) | Olivar. |
| grupo_comun_id | TEXT | Sí | | Igual en las cosechas de varios olivares registradas juntas. |
| anio | INTEGER | No | Único con explotacion_id | Año de la campaña. |
| kilos | REAL | Sí | | Kilos de aceituna. |
| litros_aceite | REAL | Sí | | Litros de aceite obtenidos. |
| rendimiento | REAL | Sí | | Rendimiento graso en % (0 a 40). |
| fecha_registro | TEXT | No | | Fecha de cierre de la campaña. |
| notas | TEXT | Sí | | Notas. |
| reparto | TEXT | Sí | | Ya no se usa (se deja `NULL`). |

## liquidaciones

Lo que paga la almazara o la cooperativa por la aceituna.

| Campo | Tipo | Nulo | Clave | Descripción |
|---|---|---|---|---|
| id | TEXT | No | PK | Identificador. |
| explotacion_id | TEXT | Sí | FK → explotaciones (cascada) | Olivar. `NULL` si es conjunta (ver `liquidacion_olivares`). |
| cosecha_id | TEXT | Sí | FK → cosechas (impide borrar la cosecha) | Cosecha que se liquida (solo en las de un olivar). |
| anio | INTEGER | Sí | | Campaña. |
| kilos | REAL | Sí | | Kilos liquidados (no pueden pasar de los cosechados). |
| precio_por_kilo | REAL | Sí | | Euros por kilo. |
| importe_total | REAL | Sí | | Importe cobrado. |
| fecha | TEXT | No | | Fecha del pago. |
| notas | TEXT | Sí | | Notas. |
| reparto | TEXT | Sí | | Solo en conjuntas: `igual`, `olivas` o `kilos`. |

## liquidacion_olivares

| Campo | Tipo | Nulo | Clave | Descripción |
|---|---|---|---|---|
| liquidacion_id | TEXT | No | PK, FK → liquidaciones (cascada) | Liquidación conjunta. |
| explotacion_id | TEXT | No | PK, FK → explotaciones (cascada) | Olivar incluido. |

## subvenciones

Ayudas (PAC, ecorregímenes…). Todas van juntas, sin tipos.

| Campo | Tipo | Nulo | Clave | Descripción |
|---|---|---|---|---|
| id | TEXT | No | PK | Identificador. |
| explotacion_id | TEXT | Sí | FK → explotaciones (cascada) | Olivar. `NULL` si es común (ver `subvencion_olivares`); entonces se reparte por olivas. |
| descripcion | TEXT | No | | Nombre de la ayuda. |
| importe | REAL | No | | Importe en euros. |
| fecha | TEXT | No | | Fecha de cobro. |
| notas | TEXT | Sí | | Notas. |
| archivo_pdf | TEXT | Sí | | Nombre del PDF adjunto (en `datos/subvenciones/`). |
| creado_en | TEXT | No | | Fecha de alta. |

## subvencion_olivares

| Campo | Tipo | Nulo | Clave | Descripción |
|---|---|---|---|---|
| subvencion_id | TEXT | No | PK, FK → subvenciones (cascada) | Subvención común. |
| explotacion_id | TEXT | No | PK, FK → explotaciones (cascada) | Olivar incluido. |

## valores_catastrales

| Campo | Tipo | Nulo | Clave | Descripción |
|---|---|---|---|---|
| id | TEXT | No | PK | Identificador. |
| explotacion_id | TEXT | No | FK → explotaciones (cascada) | Olivar. |
| anio | INTEGER | No | Único con explotacion_id | Año del recibo. |
| valor | REAL | No | | Valor catastral en euros. |
| notas | TEXT | Sí | | Notas. |

## valores_catastrales_persona

Parte del valor catastral que corresponde a cada dueño, cuando se apunta por persona.

| Campo | Tipo | Nulo | Clave | Descripción |
|---|---|---|---|---|
| valor_catastral_id | TEXT | No | PK, FK → valores_catastrales (cascada) | Valor del año. |
| usuario_id | TEXT | No | PK, FK → usuarios (cascada) | Dueño. |
| valor | REAL | No | | Su parte en euros. |

## incidencias

Avisos de fallos o peticiones que apunta cualquier persona.

| Campo | Tipo | Nulo | Clave | Descripción |
|---|---|---|---|---|
| id | TEXT | No | PK | Identificador. |
| usuario_id | TEXT | Sí | FK → usuarios (pone `NULL`) | Quién la abrió. |
| titulo | TEXT | No | | Resumen. |
| detalle | TEXT | Sí | | Explicación. |
| estado | TEXT | No | Índice | `abierta` u otro estado del tablero. |
| solucion | TEXT | Sí | | Cómo se resolvió. |
| creada_en, resuelta_en | TEXT | No / Sí | | Fechas. |

## operaciones

Registro de lo que se hace (entradas, altas, importaciones…). Lo escribe la aplicación sola.

| Campo | Tipo | Nulo | Clave | Descripción |
|---|---|---|---|---|
| id | INTEGER | No | PK (autoincremento) | Número. |
| usuario_id | TEXT | Sí | | Quién lo hizo. |
| accion | TEXT | No | | Tipo: `entrada`, `alta_usuario`, `alta_olivar`, `importacion`, `datos_prueba`… |
| detalle | TEXT | Sí | | Texto libre. |
| creada_en | TEXT | No | | Fecha y hora. |

## errores

| Campo | Tipo | Nulo | Clave | Descripción |
|---|---|---|---|---|
| id | INTEGER | No | PK (autoincremento) | Número. |
| mensaje | TEXT | No | | Error que se produjo. |
| creada_en | TEXT | No | | Fecha y hora. |

## parametros

Ajustes de la aplicación, como pares clave-valor.

| Clave | Valor |
|---|---|
| `marca`, `eslogan` | Nombre y frase de la parte de arriba del menú. |
| `color_acento` | Color principal (`#rrggbb`). |
| `margen` | Aire alrededor de la página (0 a 4). |
| `modulos_ocultos` | JSON con los módulos quitados del menú, p. ej. `["calendario"]`. |
| `panel_orden_<id de usuario>` | JSON con el orden de las tarjetas del Panel de esa persona. |
| `datos_prueba` | JSON con los ids de las personas y olivares de prueba: `{"usuarios": [...], "olivares": [...]}`. |

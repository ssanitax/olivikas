# Cómo se guardan los datos

Olivikas guarda todo en **un solo archivo SQLite**: `datos/olivikas.sqlite`. No hace falta un servidor de base de datos (MySQL, PostgreSQL…). Además del archivo, hay dos carpetas con los PDF que se suben:

| Qué | Dónde | Nombre del archivo |
|---|---|---|
| Base de datos | `datos/olivikas.sqlite` | Se puede cambiar en `config.local.php` (ver [Configuración](../admin/configuracion.md)). |
| Facturas en PDF de los gastos | `datos/gastos/` | `<id del gasto>.pdf` |
| PDF de las subvenciones | `datos/subvenciones/` | `<id de la subvención>.pdf` |

!!! note "Copia de seguridad"
    Para guardar todos los datos basta con copiar la carpeta `datos/` entera. Ver [Administración](../admin/administracion.md#copias-de-seguridad).

## Diagrama entidad-relación

![Diagrama entidad-relación: la tabla explotaciones (olivares) está en el centro; usuarios se une a ella con usuario_explotacion; gastos, cosechas, liquidaciones, subvenciones y valores catastrales cuelgan de explotaciones, y los apuntes comunes a varios olivares se enlazan con gasto_olivares, liquidacion_olivares y subvencion_olivares.](../img/diagrama-er.svg)

El detalle de cada tabla (campos, tipos, claves) está en el [Diccionario de datos](diccionario.md).

## Ideas que conviene saber

**Olivar = explotación.** En la pantalla se dice «olivar»; en la base, la tabla se llama `explotaciones`.

**Personas y olivares (muchos a muchos).** Una persona puede tener varios olivares y un olivar varios dueños. La tabla `usuario_explotacion` los une y guarda la **participación** (%) de cada uno:

- Los porcentajes de los dueños de un olivar suman exactamente 100 (al guardar se ajustan si se escribió, por ejemplo, 33,33 + 66,67).
- Si el olivar se reparte **por número de olivas**, se guardan además las olivas de cada dueño (`olivas`) y el % sale de ellas.
- Participación **0** significa «Solo ver»: la persona ve el olivar pero no es dueña y no puede cambiar nada.

**Apuntes de un olivar o comunes.** Un gasto, una liquidación o una subvención puede ser:

- **De un solo olivar**: `explotacion_id` apunta a ese olivar.
- **Común a varios olivares**: `explotacion_id` vale `NULL` y los olivares se guardan en la tabla de enlace (`gasto_olivares`, `liquidacion_olivares` o `subvencion_olivares`). La columna `reparto` dice cómo se divide el importe entre ellos: `igual` (a partes iguales), `olivas` (por número de olivas) o `kilos` (por kilos cosechados ese año).

**Ejercicio o campaña.** Las cosechas y las liquidaciones llevan un año (`anio`): el de la campaña de recogida. Las cosechas de varios olivares registradas juntas comparten `grupo_comun_id`.

**Identificadores.** Casi todas las tablas usan como clave un texto de 32 caracteres hexadecimales generado al azar (`bin2hex(random_bytes(16))`), no un número correlativo.

**Importes.** Se guardan en euros con decimales (`REAL`). Las fechas, como texto `AAAA-MM-DD`.

## Versión del esquema

El archivo `sql/olivikas.sql` contiene el esquema completo y se carga solo cuando la base está vacía. Los cambios posteriores van en `sql/migraciones/` con un número delante (`002_...sql`). La versión de cada base se guarda dentro del propio archivo (`PRAGMA user_version`); al abrir la aplicación se aplican solas las migraciones que falten.

## Vistas

Para consultar los datos desde fuera (por ejemplo, con [DB Browser for SQLite](https://sqlitebrowser.org/)) hay vistas ya preparadas: `v_gastos`, `v_cosechas`, `v_liquidaciones`, `v_subvenciones`, `v_gastos_por_anio` y `v_cosecha_por_olivar`. La pantalla [Integración](../referencia/integracion.md) las muestra.

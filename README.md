# Olivikas

Control de rentabilidad del olivar (PHP + SQLite).

La contabilidad es la del antiguo modo pro: por olivar, por campaña (cierre de cosecha), con el porcentaje real de cada socio, kilos y litros.

## Estructura

```
index.php
config.php              ← ruta del archivo SQLite
app.php
graficas.php            ← barras, línea, tarta y anillo en SVG
layout.php
paginas/
api/consulta.php        ← JSON de panel, informes y estado de la base
estilos.css
sql/olivikas.sql        ← esquema completo (se carga solo en una base nueva)
sql/migraciones/        ← cambios posteriores, numerados (ver su LEEME.md)
PENDIENTES.md           ← lo que queda por tratar
datos/olivikas.sqlite   ← se crea al usar la aplicación
```

## Base de datos

No hay servidor MySQL. El archivo es `datos/olivikas.sqlite`.

Para otra ruta, copia `config.local.php.ejemplo` a `config.local.php` y define `BD_RUTA`.

## Windows

1. Instala PHP una vez: `winget install PHP.PHP.8.3`
2. Doble clic en **`iniciar-windows.bat`**. Se abre `http://127.0.0.1:8080`.
   Otro puerto: `iniciar-windows.bat 8090`.

No hace falta XAMPP ni php.ini: el `.bat` carga `pdo_sqlite`, `mbstring`, `fileinfo` y `zip`,
la zona horaria Europe/Madrid y PDFs de hasta 12 MB. `router.php` impide descargar
`datos/` (la base y las facturas), `sql/` y la configuración.

## Uso

1. Abre la web. El instalador pide solo usuario y contraseña del administrador.
2. En **Administración** se crean los olivares y se asignan socios con su %. Ahí también están la marca, el eslogan y el color.
3. Cada usuario entra en **Olivares** y usa **Total de los olivares** / **Solo lo mío** en los balances.

**Panel:** cifras de todos los olivares y gráficas (ganancias, gastos, categorías, kilos).

**Informes:** listados con filtro, orden, suma y CSV.

**Extracción:** CSV y JSON de gastos, cosechas, liquidaciones y subvenciones.

**Ejercicio (campaña):** en **Cosechas** se anotan kg y la fecha de cierre; los gastos posteriores van al ejercicio siguiente.

**Facturas comunes:** cargos compartidos, con reparto por kg, por olivas o a partes iguales.

**Ventas:** los kg se anotan por olivar en Cosechas y se liquidan juntos. Cada olivar recibe su parte.

## URLs

| Página | URL |
|--------|-----|
| Panel | `?p=panel` |
| Olivares | `?p=olivares` |
| Resumen | `?p=resumen` |
| Gastos | `?p=gastos` |
| Cosechas | `?p=cosechas` |
| Liquidaciones | `?p=liquidaciones` |
| Informes | `?p=informes` |
| Extracción | `?p=extraccion` |
| Admin | `?p=admin` |
| Entrar | `?p=login` |
| JSON | `api/consulta.php?ruta=panel` |

Vista de importes: `?vista=total` o `?vista=mio`.

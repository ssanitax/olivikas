# Olivikas

Control de rentabilidad del olivar (PHP + SQLite).

La contabilidad va por olivar y por campaña (cierre de cosecha), con la parte real de cada dueño, kilos y litros.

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
datos_prueba.php        ← personas y olivares inventados para enseñar la app
PENDIENTES.md           ← lo que queda por tratar
docs/                   ← ayuda en Markdown (fuente)
mkdocs.yml              ← configuración de la ayuda
ayuda/                  ← ayuda ya generada en HTML (la sirve la app en /ayuda/)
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

1. Abre la web. El instalador pide solo el usuario del administrador (la contraseña es opcional) y, si dejas marcada la casilla, carga los **datos de prueba**: Carmen y Paco, sin contraseña, con cinco olivares inventados y tres campañas. Se pueden borrar o volver a cargar en **Administración → Datos de prueba**.
2. En **Administración** se crean los usuarios y los olivares, y se asignan los dueños de cada olivar. Con dos o más dueños se elige el reparto: **por porcentaje** (tiene que sumar 100) o **por número de olivas**. Con **Solo ver** una persona entra en el olivar sin ser dueña: lo ve todo y no puede cambiar nada. Ahí también están la referencia SIGPAC, la marca, el eslogan y el color.
3. Cada usuario entra en **Olivares**. Si comparte algún olivar, arriba puede cambiar entre **Todo el olivar** y **Mi parte**.

**Panel:** cifras de todos los olivares y gráficas (ganancias, gastos, categorías, kilos).

**Informes:** listados con filtro, orden, suma y CSV.

**Extracción:** CSV y JSON de gastos, cosechas, liquidaciones y subvenciones.

**Ejercicio (campaña):** en **Cosechas** se anotan kg y la fecha de cierre; los gastos posteriores van al ejercicio siguiente.

**Facturas comunes:** cargos compartidos, con reparto por kg, por olivas o a partes iguales.

**Ventas:** los kg se anotan por olivar en Cosechas y se liquidan juntos. Cada olivar recibe su parte.

## Documentación y ayuda

La ayuda está en **`/ayuda/`** (por ejemplo `http://127.0.0.1:8080/ayuda/`) y desde la aplicación:

- botón **?** junto al título de cada pantalla, que abre su página de la ayuda;
- tecla **F1**: abre la ayuda de la pantalla o, si el cursor está en un campo con ayuda propia (reparto, SIGPAC, rendimiento graso, fecha de cierre…), la de ese campo;
- **?** pequeños junto a esos campos, con una explicación corta al pasar el ratón.

Contenido: guía rápida y preguntas frecuentes, manual de usuario con capturas, tutorial paso a paso (una campaña completa), guía de referencia de cada pantalla, diagrama entidad-relación y diccionario de datos, e instalación, configuración, administración (copias de seguridad, usuarios) y problemas frecuentes.

### Herramienta: MkDocs

La ayuda se escribe en Markdown en `docs/` y se convierte en HTML con [MkDocs](https://www.mkdocs.org/) (tema `readthedocs`). Se ha elegido porque:

- **Markdown**: el mismo formato que ya usa el proyecto (README, PENDIENTES); se edita con cualquier editor y se ve bien en GitHub.
- **Genera HTML navegable** con índice lateral, tabla de contenidos de cada página, enlaces entre páginas y botones anterior/siguiente.
- **Buscador incluido** que funciona sin servidor (índice en JSON), también en español.
- **Enlaces a apartados** (`pagina.html#apartado`): es lo que necesita la ayuda contextual de la app.
- **Comprueba los enlaces** al generar (`--strict` falla si hay un enlace o una imagen rota).
- Gratis, de código abierto y con una sola dependencia (Python). Frente a Sphinx (reStructuredText, más complejo) o un CHM/JavaHelp (formatos de escritorio), encaja mejor con una aplicación web.

El HTML generado (`ayuda/`) se guarda en el repositorio, así que **para leer la ayuda no hace falta Python**. Solo para cambiarla:

```powershell
python -m pip install --user mkdocs
python -m mkdocs build --strict
```

`python -m mkdocs serve` la enseña en `http://127.0.0.1:8000` y se recarga al guardar.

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
| Ayuda | `ayuda/` |
| JSON | `api/consulta.php?ruta=panel` |

Vista de importes: `?vista=total` o `?vista=mio`.

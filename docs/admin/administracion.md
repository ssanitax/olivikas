# Administración

Tareas de quien administra la aplicación. Para entrar en **Administración** hay que ser administrador (la primera cuenta lo es).

## Personas

**Dar de alta:** Administración → **Personas** → **Añadir persona**. Basta con el **usuario**; el nombre visible y la contraseña son opcionales. Si el usuario ya existe, avisa: «Ya hay alguien con el usuario «…»».

**Entrar como otra persona:** en el menú, **Cambiar persona**, y se elige de la lista «Quién entra».

!!! warning "Sin contraseñas, a propósito"
    Ahora mismo se entra eligiendo la persona, sin contraseña, para que el proyecto se pueda probar con facilidad. No uses la aplicación con datos reales en una red abierta.

## Olivares y dueños

Administración → **Olivares** → **Añadir olivar** (o abrir uno de la lista para cambiarlo):

1. Nombre (obligatorio), mote, superficie en m², olivas, referencia catastral, SIGPAC y enlace del mapa.
2. En **Dueños y reparto**, marca a las personas:
    - Con un solo dueño, es el 100 %.
    - Con dos o más, elige **Por porcentaje** (tiene que sumar 100; se admite 33,33 + 66,67) o **Por número de olivas** (el % sale de las olivas de cada uno).
    - Marca **Solo ver** para quien debe ver el olivar sin ser dueño: no cuenta en el reparto y no puede cambiar nada.
3. Debajo se ve la suma en verde (correcta) o en rojo. Si no suma 100, no se guarda nada.

Más detalle en la [referencia de Administración](../referencia/admin.md).

## Datos de prueba

Administración → **Datos de prueba**:

- **Crear datos de prueba**: añade a Carmen y Paco (sin contraseña) y cinco olivares con las campañas 2023, 2024 y 2025 y gastos de 2026.
- **Borrar datos de prueba**: quita esas personas y esos olivares con todo lo apuntado en ellos. Lo demás no se toca.

## Copias de seguridad

Todos los datos están en la carpeta **`datos/`**: la base `olivikas.sqlite` y los PDF de `datos/gastos/` y `datos/subvenciones/`.

**Hacer una copia:**

1. Para el servidor (cierra la ventana de `iniciar-windows.bat`) para que nadie esté escribiendo.
2. Copia la carpeta `datos/` entera a otro sitio (un USB, la nube…), con la fecha en el nombre: `datos-2026-12-15`.

En Windows, desde PowerShell en la carpeta del proyecto:

```powershell
Compress-Archive -Path datos -DestinationPath "copia-olivikas-$(Get-Date -Format yyyy-MM-dd).zip"
```

**Recuperar una copia:** para el servidor, sustituye la carpeta `datos/` por la de la copia y vuelve a arrancar.

!!! tip
    Si la base viene de una versión anterior de Olivikas, al abrirla se actualiza sola (migraciones de `sql/migraciones/`).

## Empezar de cero

Para el servidor y borra `datos/olivikas.sqlite` (y, si quieres, los PDF de `datos/gastos/` y `datos/subvenciones/`). Al abrir la aplicación saldrá otra vez la [Primera instalación](instalacion.md#primera-instalacion).

## Exportar datos

- **Extracción** (menú de administración): descarga gastos, cosechas, liquidaciones y subvenciones en CSV o JSON.
- **Informes**: listados con filtros, en CSV o ZIP.
- **API de consulta**: datos en JSON para otros programas ([referencia](../referencia/api.md)).

## Ver qué ha pasado

La tabla `operaciones` guarda cada entrada, alta e importación, y la tabla `errores` los fallos. Se pueden ver con [DB Browser for SQLite](https://sqlitebrowser.org/) abriendo `datos/olivikas.sqlite`, o en la pantalla [Integración](../referencia/integracion.md).

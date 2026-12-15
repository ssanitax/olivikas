# Configuración

Olivikas funciona sin configurar nada. Lo que se puede cambiar está en tres sitios.

## 1. Archivo `config.local.php` (opcional)

Sirve para cambiar dónde está la base de datos. No se sube al repositorio.

1. Copia `config.local.php.ejemplo` como `config.local.php`.
2. Quita las dos barras de la línea de `BD_RUTA` y pon la ruta que quieras:

```php
<?php
define('OLIVIKAS_ENTORNO', 'local');
define('BD_RUTA', __DIR__ . '/datos/olivikas.sqlite');
```

| Constante | Por defecto | Para qué |
|---|---|---|
| `BD_RUTA` | `datos/olivikas.sqlite` | Archivo SQLite. Si no existe, se crea vacío y se lanza la instalación. Útil para tener varias bases (una de pruebas y otra real). |
| `OLIVIKAS_ENTORNO` | `local` | Nombre del entorno. |

## 2. Servidor y PHP

| Ajuste | Dónde | Valor |
|---|---|---|
| Puerto | `iniciar-windows.bat 8090` o `php -S 127.0.0.1:8090 router.php` | 8080 por defecto. |
| Acceso desde otros equipos | Cambia `127.0.0.1` por `0.0.0.0` en el comando de arranque | Solo en una red de confianza: no hay contraseñas. |
| Zona horaria | `date.timezone` en `php.ini` (el lanzador de Windows ya pone `Europe/Madrid`) | Si falta, la aplicación usa Madrid. |
| Tamaño de los PDF | `upload_max_filesize` y `post_max_size` en `php.ini` | La aplicación acepta hasta 10 MB por PDF; PHP tiene que dejar al menos eso. |

## 3. Desde la propia aplicación

En **Administración** (solo para quien administra; ver [referencia](../referencia/admin.md)):

- **Apariencia:** nombre que sale arriba del menú, frase, color principal (`#434d2e`) y margen de la página (0 a 4).
- **Módulos:** qué apartados se ven en el menú (Calendario, Catastro, Incidencias…). Los datos no se borran al ocultarlos.
- **Personas y olivares:** altas, dueños y reparto.

Estos ajustes se guardan en la tabla `parametros` ([diccionario de datos](../datos/diccionario.md#parametros)).

# Instalación

Olivikas es una aplicación web en **PHP** que guarda los datos en **SQLite** (un archivo). No necesita servidor de base de datos.

## Requisitos

| Qué | Versión / detalle |
|---|---|
| PHP | 8.1 o superior (probado con 8.3). |
| Extensiones de PHP | `pdo_sqlite`, `mbstring` y `fileinfo` (obligatorias); `zip` (para descargar informes en ZIP). |
| Servidor web | El que trae PHP (`php -S`), o Apache / Nginx con PHP. |
| Navegador | Cualquiera actual (Chrome, Edge, Firefox, Safari). |
| Disco | Unos pocos MB, más lo que ocupen los PDF que se suban. |

No hay más dependencias: ni Composer, ni Node, ni MySQL.

!!! tip "Para el profesor o para probar"
    Lo más rápido es Windows con el lanzador `iniciar-windows.bat` y la casilla **Cargar también datos de prueba** marcada en la instalación.

## Windows

1. Instala PHP (solo la primera vez). Abre PowerShell y escribe:

    ```powershell
    winget install PHP.PHP.8.3
    ```

    Cierra la ventana y abre otra para que se reconozca el comando `php`.

2. Descarga o clona el proyecto en una carpeta, por ejemplo `C:\olivikas`.
3. Haz **doble clic en `iniciar-windows.bat`**. Se abre una ventana negra (el servidor; no la cierres mientras uses la aplicación) y el navegador en `http://127.0.0.1:8080`.
4. Sigue los pasos de [Primera instalación](#primera-instalacion).

El lanzador no necesita `php.ini`: carga él mismo las extensiones, la zona horaria de Madrid y permite PDF de hasta 12 MB. Para usar otro puerto: `iniciar-windows.bat 8090`.

## Linux o macOS

1. Instala PHP con las extensiones. En Debian o Ubuntu:

    ```bash
    sudo apt install php-cli php-sqlite3 php-mbstring php-zip
    ```

    En macOS con Homebrew: `brew install php` (ya las trae).

2. Desde la carpeta del proyecto, arranca el servidor de PHP con el router incluido:

    ```bash
    php -S 127.0.0.1:8080 router.php
    ```

3. Abre `http://127.0.0.1:8080` en el navegador.

## Apache

1. Copia el proyecto dentro de la carpeta pública (por ejemplo `/var/www/olivikas`).
2. Da permiso de escritura al usuario del servidor web sobre la carpeta `datos/`:

    ```bash
    sudo chown -R www-data:www-data /var/www/olivikas/datos
    ```

3. **Impide que se descarguen los datos.** Crea un archivo `.htaccess` dentro de `datos/` y otro dentro de `sql/` con esta línea:

    ```apache
    Require all denied
    ```

    (Con `php -S` esto lo hace `router.php`.)

4. Abre `http://tu-servidor/olivikas/`.

## Primera instalación

La primera vez que se abre, la aplicación crea la base de datos vacía y muestra la pantalla **Primera instalación** ([ver referencia](../referencia/instalador.md)):

1. Escribe el **usuario** del administrador (por ejemplo `admin`). La contraseña es opcional.
2. Deja marcada **Cargar también datos de prueba** si quieres empezar con dos personas y cinco olivares inventados.
3. Pulsa **Crear cuenta**.

**Resultado esperado:** entras como administrador. Si cargaste los datos de prueba, en «Cambiar persona» puedes entrar como **Carmen Ruiz** o **Paco Jiménez** para ver la aplicación con datos.

## Comprobar que funciona

- La página abre sin el aviso «Faltan extensiones de PHP».
- Se ha creado el archivo `datos/olivikas.sqlite`.
- `http://127.0.0.1:8080/datos/olivikas.sqlite` devuelve «No encontrado» (los datos no se pueden descargar).
- `http://127.0.0.1:8080/ayuda/` abre esta ayuda.

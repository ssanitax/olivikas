@echo off
rem Olivikas en Windows: doble clic para arrancar.
rem Usa el servidor web que trae PHP (no hace falta XAMPP ni Apache).
rem Abre http://127.0.0.1:8080 en el navegador.

setlocal
cd /d "%~dp0"

set "PUERTO=8080"
if not "%~1"=="" set "PUERTO=%~1"

where php >nul 2>nul
if errorlevel 1 (
    echo.
    echo  No se encuentra PHP.
    echo  Instalalo con:   winget install PHP.PHP.8.3
    echo  y vuelve a abrir esta ventana.
    echo.
    pause
    exit /b 1
)

rem Carpeta donde esta php.exe, para localizar las extensiones (ext\)
for /f "delims=" %%i in ('where php') do (
    set "PHPEXE=%%i"
    goto :encontrado
)
:encontrado
for %%i in ("%PHPEXE%") do set "PHPDIR=%%~dpi"

rem -n: ignora cualquier php.ini del sistema; cargamos solo lo necesario.
set PHPOPC=-n ^
 -d extension_dir="%PHPDIR%ext" ^
 -d extension=pdo_sqlite ^
 -d extension=sqlite3 ^
 -d extension=mbstring ^
 -d extension=fileinfo ^
 -d extension=zip ^
 -d date.timezone=Europe/Madrid ^
 -d default_charset=UTF-8 ^
 -d upload_max_filesize=12M ^
 -d post_max_size=14M ^
 -d display_errors=stderr ^
 -d log_errors=On

if not exist "datos" mkdir "datos"

echo.
echo  Olivikas arrancado en  http://127.0.0.1:%PUERTO%
echo  Cierra esta ventana (o Ctrl+C) para pararlo.
echo.

if not defined OLIVIKAS_SIN_NAVEGADOR start "" "http://127.0.0.1:%PUERTO%/index.php"
php %PHPOPC% -S 127.0.0.1:%PUERTO% -t "%~dp0." "%~dp0router.php"

endlocal

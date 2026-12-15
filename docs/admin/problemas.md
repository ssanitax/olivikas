# Problemas frecuentes

## «No se encuentra PHP» al abrir `iniciar-windows.bat`

PHP no está instalado o la ventana se abrió antes de instalarlo. Instálalo con `winget install PHP.PHP.8.3`, **cierra todas las ventanas de PowerShell o del explorador** y vuelve a hacer doble clic.

## «Faltan extensiones de PHP: pdo_sqlite, mbstring…»

PHP arrancó sin sus extensiones (pasa en Windows si se lanza `php -S` a mano, sin `php.ini`). Usa `iniciar-windows.bat`, que las carga. En Linux, instala `php-sqlite3` y `php-mbstring`.

## El navegador dice «No se puede acceder a este sitio»

El servidor no está en marcha. Comprueba que la ventana negra de `iniciar-windows.bat` sigue abierta. Si dice que el puerto está ocupado, arranca en otro: `iniciar-windows.bat 8090` y abre `http://127.0.0.1:8090`.

## «No se pudo abrir la base SQLite»

La carpeta `datos/` no existe o no se puede escribir en ella. Créala y, en Linux/Apache, da permiso de escritura al usuario del servidor (`chown www-data`). Si cambiaste `BD_RUTA` en `config.local.php`, revisa la ruta.

## No deja guardar un olivar: «tiene que sumar 100»

Con reparto **por porcentaje**, los dueños tienen que sumar 100 (se admite 0,05 de diferencia, para casos como 33,33 + 33,33 + 33,34). Corrige los números o cambia a **por número de olivas**.

## «En «…» solo puedes mirar»

Esa persona tiene el olivar en **Solo ver**. Un administrador puede hacerla dueña en Administración → Olivares → Dueños y reparto.

## «Solo quedan N kg por liquidar»

Se intenta liquidar más kilos de los cosechados. Revisa los kilos de la cosecha de ese año en **Cosechas** o los de las liquidaciones ya hechas.

## «El PDF no puede superar 10 MB»

El archivo es demasiado grande. Redúcelo (por ejemplo, escaneando en blanco y negro) o déjalo sin adjuntar. Solo se aceptan PDF.

## Las gráficas o la ayuda no se ven bien

Recarga la página con **Ctrl + F5** para que el navegador no use una versión antigua de los estilos.

## Quiero volver a empezar

Ver [Empezar de cero](administracion.md#empezar-de-cero).

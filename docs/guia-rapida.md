# Guía rápida y preguntas frecuentes

## Guía rápida (5 minutos)

1. Arranca la aplicación (en Windows, doble clic en `iniciar-windows.bat`) y abre `http://127.0.0.1:8080`.
2. La primera vez, escribe un usuario para el administrador, deja marcada **Cargar también datos de prueba** y pulsa **Crear cuenta**.
3. En el menú, **Cambiar persona** → elige **Carmen Ruiz** → **Entrar con esta persona**.
4. Mira **Olivares** (tus cinco olivares), **Panel** (gráficas) y **Resumen** (cifras por año).
5. Arriba, cambia entre **Todo el olivar** y **Mi parte** para ver qué te corresponde a ti.
6. Si no sabes qué hace algo, pulsa **?** o **F1**.

## Preguntas frecuentes

### ¿Hace falta contraseña?

No. De momento se entra eligiendo la persona en [Quién entra](referencia/login.md). Es así a propósito, para que se pueda probar con facilidad.

### ¿Qué diferencia hay entre «Gastos» y «Facturas»?

En [Gastos](referencia/gastos.md) se apunta un gasto de **un** olivar. En [Facturas](referencia/gastos_comunes.md) se apunta una factura que puede ser de una finca o de **varias**, y la aplicación reparte el importe entre ellas.

### ¿Por qué un gasto de enero cuenta en el año anterior?

Porque cuenta en su **ejercicio** (campaña), no en el año natural. Una campaña dura hasta la fecha de cierre de la cosecha; ver [Ejercicio](referencia/index.md#ejercicio).

### ¿Qué es «Mi parte»?

Si un olivar es de varias personas, **Mi parte** muestra los importes multiplicados por tu porcentaje. **Todo el olivar** muestra el 100 %.

### Somos tres hermanos a partes iguales: ¿qué porcentajes pongo?

33,33 + 33,33 + 33,34 (la suma tiene que dar 100; se admite 0,05 de diferencia). O mejor, reparte **por número de olivas** si cada uno tiene las suyas. Ver [Dueños y reparto](referencia/admin.md#reparto).

### ¿Por qué no me deja apuntar nada en un olivar?

Porque lo tienes en **Solo ver**: lo puedes mirar, pero no eres dueño. Lo cambia el administrador.

### ¿Qué es el rendimiento graso?

Los kilos de aceite que salen de cada 100 kg de aceituna (lo normal, entre 15 y 25 %). Es opcional; se apunta en [Cosechas](referencia/cosechas.md#rendimiento).

### ¿Qué es SIGPAC y cuesta dinero?

Es el mapa oficial de parcelas agrícolas del Ministerio de Agricultura. Es **gratuito** y no pide registro. Si apuntas los cinco números del recinto, desde el Resumen se abre tu parcela en el mapa. Ver [SIGPAC](referencia/admin.md#sigpac-detalle).

### ¿Cómo saco los datos a Excel?

En [Extracción](referencia/extraccion.md) (CSV para Excel en español) o en [Informes](referencia/informes.md) con el botón **CSV**.

### ¿Cómo hago una copia de seguridad?

Copia la carpeta `datos/`. Ver [Copias de seguridad](admin/administracion.md#copias-de-seguridad).

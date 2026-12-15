# Guía de referencia

Descripción precisa de cada pantalla: qué muestra, qué campos tiene, qué reglas aplica y qué mensajes da. Para aprender a hacer las cosas paso a paso, mejor el [Manual de usuario](../manual/index.md).

!!! tip "Ayuda desde la aplicación"
    En cada pantalla, el botón **?** junto al título (o la tecla **F1**) abre directamente su página de esta guía. Algunos campos tienen un **?** pequeño que lleva al apartado concreto; al pasar el ratón por encima se ve una explicación corta.

## Partes comunes a todas las pantallas

**Menú lateral.** Panel, Calendario, Olivares, Resumen, Catastro, Gastos, Facturas, Cosechas, Liquidaciones, Subvenciones e Incidencias. Quien administra ve además el grupo **Administración**: Informes, Extracción, Integración y Admin. Abajo, **Cambiar persona** vuelve a [Quién entra](login.md).

**Barra superior.**

- **Cuenta**: inicial y nombre de la persona que ha entrado.
- **Viendo**: elige si se ven **Todos los olivares** o uno solo («Nombre · Mote»). Al cambiarlo, la página se recarga con ese olivar. Si el olivar tiene enlace de mapa, aparece **Mapa**.

**Todo el olivar / Mi parte.** Solo aparece si compartes algún olivar con otra persona. Con **Mi parte**, todos los importes se multiplican por tu porcentaje en cada olivar. Se recuerda mientras dura la sesión.

**Mensajes.** Tras guardar o borrar sale un aviso verde (correcto) o rojo (error) arriba de la página. Borrar siempre pide confirmación.

**Listas largas.** Se agrupan por año y por mes, plegadas, con el número de apuntes y la suma de cada grupo.

## Conceptos

<span id="ejercicio">Ejercicio o campaña</span>
:   Va de una recogida a la siguiente. Cada gasto, subvención, etc. cuenta en el ejercicio de la primera cosecha cuya **fecha de cierre** es igual o posterior a su fecha. Después del último cierre, cuenta en el año siguiente. Si no hay cosechas, se usa el año natural.

<span id="participacion">Participación</span>
:   El % de un olivar que es de cada dueño. Lo fija el administrador, por porcentaje o por número de olivas.

<span id="solo-ver">Solo ver</span>
:   Acceso a un olivar sin ser dueño (0 %). Se ve todo, pero cualquier cambio da el aviso «En «X» solo puedes mirar: no eres dueño, así que no puedes añadir, cambiar ni borrar nada.»

<span id="modulo-apagado">Módulo apagado</span>
:   Si el administrador quita un apartado del menú (Admin → Módulos) y se abre por su dirección, sale «Módulo apagado: Está quitado del menú. Los datos siguen guardados.»

## Pantallas

| Pantalla | Para qué |
|---|---|
| [Quién entra](login.md) | Elegir la persona con la que se entra. |
| [Panel](panel.md) | Cifras por ejercicio y gráficas. |
| [Calendario](calendario.md) | Movimientos por día, mes y año. |
| [Olivares](olivares.md) | Tus olivares y su comparativa. |
| [Resumen](resumen.md) | Totales y tabla por año. |
| [Catastro](catastro.md) | Valor catastral por año. |
| [Gastos](gastos.md) | Gastos de un olivar. |
| [Facturas](gastos_comunes.md) | Facturas de una o varias fincas. |
| [Cosechas](cosechas.md) | Kilos, litros y rendimiento de cada campaña. |
| [Liquidaciones](liquidaciones_comunes.md) | Lo que pagan por la aceituna. |
| [Subvenciones](subvenciones.md) | Ayudas (PAC…). |
| [Incidencias](incidencias.md) | Apuntar fallos y su solución. |
| [Informes](informes.md) | Análisis de cada campaña y listados. |
| [Extracción](extraccion.md) | Descargar los datos. |
| [Integración](integracion.md) | API, vistas e importación de gastos. |
| [Administración](admin.md) | Olivares, personas, aspecto, módulos y datos de prueba. |

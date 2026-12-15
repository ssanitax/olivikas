# Gastos

![Pantalla Gastos con el formulario Nuevo gasto y el historial agrupado por año](../img/gastos.png)

Gastos de un olivar. Con un olivar en **Viendo**, el título es «Gastos de este olivar»; con **Todos**, «Gastos de todos los olivares» y el formulario pide el olivar. Para una factura que se reparte entre varias fincas, usa [Facturas](gastos_comunes.md).

## Formulario «Nuevo gasto» {#formulario}

| Campo | Obligatorio | Regla |
|---|---|---|
| Olivar | Solo con «Todos» | Uno de tus olivares. |
| Descripción | Sí | Ej. «Cuota comunidad de regantes». |
| Importe (€) | Sí | Mayor que 0. |
| <span id="fecha">Fecha de pago</span> | Sí | Por defecto, hoy. Debajo se indica a qué [ejercicio](index.md#ejercicio) va: «Con esta fecha el gasto se imputa al ejercicio AAAA…». |
| Categoría | No | Sin categoría, Labores, Fertilizantes, Fitosanitarios, Regadíos, Maquinaria, Seguros, Cuotas u Otros. |
| Notas (opcional) | No | Texto libre. |
| Factura PDF (opcional) | No | Solo PDF, hasta 10 MB. Al editar: **Ver PDF** y casilla **Quitar PDF**. |

Botones **Añadir gasto** (o **Guardar cambios**) y **Cancelar**.

| Mensaje | Cuándo |
|---|---|
| «Descripción, importe y fecha son obligatorios.» | Falta alguno o el importe es 0. |
| «El PDF no puede superar 10 MB.» / «Solo se permiten archivos PDF.» | Archivo no válido (se comprueba el tipo real, no la extensión). |
| «En «X» solo puedes mirar…» | Tienes ese olivar en [Solo ver](index.md#solo-ver). |
| «Gasto añadido.» / «actualizado.» / «borrado.» | Correcto. |

## Historial

Total arriba y lista agrupada por año y mes. Cada gasto muestra descripción, olivar o «parte de factura», fecha, ejercicio, categoría, quién pagó (si consta), notas, **Ver PDF** e importe. Acciones **Editar** y **Borrar**; los que vienen de una factura repartida tienen **Editar factura**, que lleva a [Facturas](gastos_comunes.md).

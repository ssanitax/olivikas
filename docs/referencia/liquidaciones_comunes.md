# Liquidaciones

![Formulario Nueva liquidación con los olivares, el reparto, la aceituna disponible y el precio](../img/liquidaciones.png)

Lo que paga la almazara o la cooperativa. Una liquidación incluye **dos o más olivares** que se venden juntos, y el importe se reparte entre ellos. Se puede liquidar poco a poco (anticipo, liquidación final…) hasta agotar los kilos del ejercicio. Antes hay que tener la cosecha registrada en [Cosechas](cosechas.md).

## Formulario «Nueva liquidación»

| Campo | Obligatorio | Regla |
|---|---|---|
| Ejercicio (campaña) | Sí | Años con cosecha, del más reciente al más antiguo. |
| Olivares que se liquidan juntos | Al menos 2 | Vienen todos marcados. |
| <span id="reparto">Reparto del importe</span> | Sí | **Según número de olivas** (recomendado), **Según kg de la cosecha del ejercicio** o **A partes iguales**. Si no hay kilos en la cosecha, «por kg» usa olivas. |
| <span id="kilos">Kilos de esta liquidación</span> | No | Se restan de los **Disponibles** (cuadro «Aceituna de la campaña»: En cosecha, Ya liquidados, Disponibles). Si se deja vacío, solo se reparte el dinero. |
| Qué te han dicho al pagar | Sí | **Precio por kilo** (necesita los kilos) o **Importe total**. |
| Precio por kg (€) / Importe total (€) | Sí | Mayor que 0. Con total y kilos, se calcula el precio por kilo. |
| Fecha de liquidación | Sí | Fecha del pago. |
| Notas (opcional) | No | Ej. «Anticipo de la cooperativa». |

| Mensaje | Cuándo |
|---|---|
| «Marca al menos un olivar en la liquidación.» | Hay menos de 2 olivares marcados (hacen falta dos). |
| «Si indicas precio por kg, también necesitas los kilos (o usa importe total).» | Precio sin kilos. |
| «Solo quedan X kg por liquidar en el ejercicio AAAA (liquidación conjunta).» | Más kilos de los disponibles. |
| «No hay cosecha registrada para ese ejercicio en los olivares elegidos.» | Falta la cosecha. |
| «Liquidación registrada.» / «actualizada.» / «borrada.» | Correcto. |

## Historial de liquidaciones

Total arriba y lo cobrado por cada olivar: kilos, importe, fecha, «liquidación conjunta» y **Editar**. Para ver solo lo de un olivar, ver [Liquidaciones de un olivar](liquidaciones.md).

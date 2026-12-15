# Facturas

![Formulario Nueva factura con las fincas marcadas y la forma de reparto](../img/facturas.png)

Una factura se apunta una vez y se marcan las fincas a las que corresponde: una sola o varias. El importe se reparte entre ellas y cada olivar ve su parte en [Gastos](gastos.md).

## Formulario «Nueva factura»

| Campo | Obligatorio | Regla |
|---|---|---|
| Descripción | Sí | Ej. «Factura almazara / cuota cooperativa». |
| Importe total (€) | Sí | Mayor que 0. Es el total de la factura. |
| Fecha de pago | Sí | Decide el [ejercicio](index.md#ejercicio). |
| Fincas de esta factura | Al menos una | Se tocan las fincas que entran. El contador dice «1 finca: el importe va entero a esa» o «N fincas: el importe se reparte entre ellas». |
| <span id="reparto">Cómo se reparte</span> | Con 2 fincas o más | Ver tabla de abajo. |
| Categoría, Notas, Factura PDF | No | Igual que en [Gastos](gastos.md#formulario). |

### Formas de reparto

| Opción | Cómo divide el importe |
|---|---|
| Según kg de la cosecha del ejercicio (por defecto) | En proporción a los kilos que dio cada finca ese ejercicio. Si ninguna tiene kilos, por olivas. |
| A partes iguales | El mismo importe para cada finca. |
| Según número de olivas | En proporción a los olivos de cada finca. Si no hay olivas, a partes iguales. |

| Mensaje | Cuándo |
|---|---|
| «Elige al menos un olivar. Puede ser uno solo o varios.» | Ninguna finca marcada. |
| «No tienes acceso a uno de los olivares seleccionados.» | Una finca que no es tuya. |
| «Factura registrada.» / «actualizada.» / «borrada.» | Correcto. |

## Facturas registradas

Cada factura: fecha, importe, forma de reparto, fincas, **Ver PDF**, **Editar** y **Borrar**. Si en **Viendo** hay un olivar, solo salen las suyas.

# Cosechas

![Formulario de ejercicio con una fila por olivar: Entra, Kilos, Litros y Rend. %](../img/cosechas.png)

Cada **ejercicio** (año de campaña) agrupa las cosechas de los olivares que se marquen, cada uno con sus kilos, litros y rendimiento.

## Formulario «Nuevo ejercicio»

| Campo | Obligatorio | Regla |
|---|---|---|
| Año del ejercicio | Sí | De 2000 a 2100. No puede haber dos ejercicios iguales: para cambiar uno, se abre con **Editar**. |
| <span id="cierre">Fecha de cierre</span> | Sí | La misma para todas las cosechas marcadas. **Al día siguiente, los gastos pasan al ejercicio siguiente.** |
| Entra | Al menos uno | Casilla por olivar; en un ejercicio nuevo vienen todas marcadas. |
| Kilos | No | Mayor que 0. Se admite formato español («1.234,5»). |
| Litros | No | Mayor que 0. |
| <span id="rendimiento">Rend. %</span> | No | **Rendimiento graso**: kg de aceite por cada 100 kg de aceituna. Entre 0 y 40 (lo normal, de 15 a 25). Se puede escribir con «%». |
| Notas (opcional) | No | Ej. «Cosecha buena, algo de pérdida por helada…». |

| Mensaje | Cuándo |
|---|---|
| «Año y fecha de cierre son obligatorios.» | Falta alguno. |
| «Marca al menos una cosecha…» | Ningún olivar marcado. |
| «Ese ejercicio ya tiene cosechas. Ábrelo en la lista para cambiar cuáles entran.» | Año repetido. |
| «El rendimiento graso es un porcentaje entre 0 y 40…» | Rendimiento fuera de rango. |
| «No se puede borrar: tiene liquidaciones asociadas.» | Se quita o borra una cosecha ya liquidada. |
| «Ejercicio guardado con N cosechas.» | Correcto. |

## Por ejercicio

Lista de ejercicios con el número de cosechas, la fecha de cierre y, por olivar, kilos, litros y rendimiento. **Editar** abre el ejercicio; **Borrar** quita todas sus cosechas.

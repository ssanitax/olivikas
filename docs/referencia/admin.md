# Administración

Solo para quien administra (si no, «No tienes permiso para acceder a esa página.»). Tiene cinco apartados: Olivares, Personas, Apariencia, Módulos y Datos de prueba.

## Olivares {#olivares}

![Formulario de olivar en Administración con SIGPAC y Dueños y reparto](../img/admin-olivar.png)

**Añadir olivar** abre el formulario; cada olivar de la lista se abre para cambiarlo. En la lista se ve un resumen: olivas, m² y dueños («Ana 60 %, Eva (solo ve), Luis 40 %»).

| Campo | Obligatorio | Regla |
|---|---|---|
| Nombre | Sí | Ej. «El Carrascal». |
| Mote | No | Hasta 120 caracteres. |
| Superficie (m²) | No | Mayor que 0. Hace falta para el coste por hectárea. |
| Olivas | No | Entero, al menos 1. Si se reparte por olivas, se calcula solo. |
| Referencia catastral | No | De 10 a 30 caracteres; se pasa a mayúsculas y sin espacios. |
| <span id="sigpac">SIGPAC</span> | No | Ver abajo. |
| Enlace del mapa | No | Dirección web; si falta `https://`, se añade. |
| Dueños y reparto | Al menos un dueño | Ver abajo. |

### SIGPAC {#sigpac-detalle}

Los cinco números del recinto tal como salen en la solicitud de la PAC: **Provincia**, **Municipio**, **Polígono**, **Parcela** y **Recinto**. O los cinco o ninguno; solo cifras; la provincia del 1 al 52 (Jaén es 23, Córdoba 14). Con ellos aparece **Ver este recinto en el mapa**, que abre el visor SIGPAC del Ministerio (gratuito y sin registro).

### Dueños y reparto {#reparto}

1. Marca a cada persona que entra en el olivar.
2. Con un solo dueño, es el 100 %. Con dos o más, elige:
    - **Por porcentaje**: escribe el % de cada uno (mayor que 0, dos decimales como mucho). Tiene que sumar 100, con 0,05 de margen (33,33 + 33,33 + 33,34 vale). Al guardar se ajusta a 100 exacto.
    - **Por número de olivas**: escribe las olivas de cada uno (entero, al menos 1). El % sale de ahí y las olivas del olivar pasan a ser la suma.
3. **Solo ver**: la persona ve el olivar pero no es dueña (0 %): no cuenta en el reparto y no puede cambiar nada. Tiene que quedar al menos un dueño.

Debajo se va viendo la suma: «Suma: 100,00 %» en verde o «— tiene que sumar 100» en rojo. **Si no suma, no se guarda nada.**

| Mensaje | Cuándo |
|---|---|
| «Los porcentajes suman X y tienen que sumar 100…» | La suma no cuadra. |
| «Escribe el porcentaje de cada dueño: mayor que 0 y con dos decimales como mucho.» | Un % vacío, 0 o con tres decimales. |
| «Escribe cuántas olivas tiene cada dueño (número entero, al menos 1).» | Reparto por olivas incompleto. |
| «Tiene que haber al menos un dueño: no pueden estar todos en «solo ver».» | Todos en Solo ver. |
| «SIGPAC: rellena los cinco números… o déjalos todos vacíos.» | SIGPAC a medias. |
| «Olivar creado.» / «Olivar guardado.» | Correcto. |

## Personas {#personas}

Lista de quién entra (con la etiqueta **Administra** si lo es) y **Añadir persona**: **Nombre** (opcional), **Usuario** (obligatorio) y **Contraseña (opcional)**. Las personas creadas aquí no son administradoras.

| Mensaje | Cuándo |
|---|---|
| «Escribe el nombre de usuario.» | Usuario vacío. |
| «Ya hay alguien con el usuario «x».» | Repetido. |
| «Persona creada.» | Correcto. |

## Apariencia {#apariencia}

| Campo | Regla |
|---|---|
| Nombre | Lo que sale arriba del menú. Vacío = «Olivikas». |
| Frase | Debajo del nombre. Vacío = «Tus olivares, en números». |
| Color | Código `#rrggbb` (ej. `#434d2e`). Vacío = verde. |
| Margen (de 0 a 4) | Aire arriba y abajo de la página. |

## Módulos {#modulos}

Casillas para quitar del menú Gastos, Facturas, Cosechas, Liquidaciones, Subvenciones, Catastro o Incidencias. **Los datos no se borran**; si se abre uno quitado, sale [Módulo apagado](index.md#modulo-apagado).

## Datos de prueba {#prueba}

- **Crear datos de prueba**: personas **carmen** y **paco** (sin contraseña) y cinco olivares con las campañas 2023 a 2025 y gastos de 2026:

    | Olivar | Reparto |
    |---|---|
    | La Loma | 50 % y 50 % |
    | Los Llanos | Carmen 70 %, Paco 30 % |
    | El Cerrillo | Carmen 33,33 %, Paco 66,67 % |
    | Cañada Honda | Por olivas: Carmen 180, Paco 120 |
    | Huerta del Molino | Solo de Carmen |

- **Borrar datos de prueba**: quita esas personas y esos olivares con todo lo apuntado en ellos. Lo demás no se toca.

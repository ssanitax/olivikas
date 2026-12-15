# Integración

En el grupo **Administración** del menú. Para conectar Olivikas con otros programas.

- **API**: las rutas de la [API de consulta](api.md).
- **Vistas**: tres filas de ejemplo de cada vista SQL (`v_gastos`, `v_cosechas`…).
- **Tablas del olivar**: columnas y tipos de cada tabla y a qué tabla apunta. Solo lectura. Ver también el [Diccionario de datos](../datos/diccionario.md).

## Importar gastos {#importar}

Carga varios gastos de golpe en el olivar elegido en **Viendo**. Una línea por gasto, con punto y coma:

```text
fecha;categoría;descripción;importe
2025-04-01;Labores;Poda;80,00
```

- La primera línea se salta si empieza por «fecha».
- Fecha en formato `AAAA-MM-DD`. El importe admite coma decimal.

| Mensaje | Cuándo |
|---|---|
| «Elige un olivar antes de importar.» | **Viendo** está en Todos. |
| «Cada línea es fecha;categoría;descripción;importe.» | Faltan columnas. |
| «Fecha no válida: X. Usa AAAA-MM-DD.» | Fecha mal escrita. |
| «Importados N gastos.» | Correcto. |

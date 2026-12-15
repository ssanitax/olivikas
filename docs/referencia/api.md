# API de consulta

`api/consulta.php` devuelve datos en **JSON** para otros programas. Usa la misma sesión que la aplicación: hay que haber entrado antes en el mismo navegador.

```text
GET api/consulta.php?ruta=<ruta>&vista=<total|mio>
```

| Parámetro | Valores | Por defecto |
|---|---|---|
| `ruta` | `panel`, `estado`, `salida`, `gastos`, `cosechas`, `liquidaciones`, `subvenciones`, `rentabilidad` | `panel` |
| `vista` | `total` (todo el olivar) o `mio` (mi parte) | la de la sesión |

| Ruta | Devuelve |
|---|---|
| `panel` | Totales, filas por año, gastos por categoría y kilos por olivar. |
| `estado` | Tablas de la base y tamaño del archivo. |
| `salida` | Todos los informes en un JSON (nombre, columnas, filas, totales y medias). |
| `gastos`, `cosechas`, `liquidaciones`, `subvenciones`, `rentabilidad` | `{tipo, columnas, filas, totales}` de ese informe, de todos los años. |

| Código | Respuesta |
|---|---|
| 200 | Los datos. |
| 401 | `{"error": "No autenticado"}`: no hay sesión. |
| 404 | `{"error": "Ruta no disponible"}`. |

Ejemplo de respuesta de `ruta=gastos` (recortada):

```json
{
  "tipo": "gastos",
  "columnas": {"fecha": "Fecha", "olivar": "Olivar", "categoria": "Categoría", "descripcion": "Descripción", "importe": "Importe"},
  "filas": [{"fecha": "2026-10-06", "olivar": "La Loma", "categoria": "Fitosanitarios", "descripcion": "Tratamiento contra el repilo", "importe": 106.9}],
  "totales": {"importe": 32775.0}
}
```

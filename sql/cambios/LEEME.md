# Cambios SQL (migraciones)

Si la base **ya existe**, ejecuta solo los archivos que aún no hayas aplicado, **en orden**:

| Nº | Archivo | Qué hace |
|----|---------|----------|
| 001 | `001_participacion_usuario_y_pagado_gastos.sql` | % en usuarios + quién pagó el gasto |
| 002 | `002_login_usuario_password_claro.sql` | Email/hash → usuario/contraseña en claro |
| 003 | `003_participacion_por_olivar.sql` | El % pasa a cada olivar (usuario_explotacion), no al usuario |

Si prefieres **empezar de cero**, no uses esta carpeta: ejecuta solo `sql/olivikas.sql` (borra y recrea todo).

Cada cambio nuevo de la app irá añadiendo `004_…`, `005_…`, etc., y `olivikas.sql` se mantendrá siempre con el esquema completo actual.

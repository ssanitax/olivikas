# Primera instalación

Solo sale cuando la base de datos no tiene ninguna persona (la primera vez). Después lleva a [Quién entra](login.md).

| Campo | Obligatorio | Detalle |
|---|---|---|
| Usuario (para entrar) | Sí | Por ejemplo `admin`. |
| Contraseña (opcional) | No | Ahora no se pide al entrar. |
| Nombre visible (opcional) | No | Si se deja vacío, se usa el usuario. |
| Cargar también datos de prueba | — | Marcada por defecto: crea 2 personas y 5 olivares inventados ([detalle](admin.md#prueba)). |

Botón **Crear cuenta**: crea la persona como **administradora** y entra con ella.

| Mensaje | Cuándo |
|---|---|
| «Escribe el nombre de usuario.» | Usuario vacío. |
| «Cuenta creada y datos de prueba cargados. Para verlos, entra como carmen o paco.» | Con la casilla marcada. Lleva a Administración → Datos de prueba. |
| «La cuenta está creada, pero los datos de prueba no se cargaron: …» | La cuenta sí se creó; los datos se pueden cargar después. |
| «Cuenta de administrador creada. En Administración crea usuarios y olivares.» | Sin datos de prueba. |

# Migraciones

`sql/olivikas.sql` es el esquema completo (versión 1). Cada base SQLite guarda su versión en
`PRAGMA user_version`, y al abrirla la app aplica, en orden, los archivos de esta carpeta con
número mayor que esa versión. Cada archivo va en su propia transacción: si falla, no se aplica a medias.

## Cómo añadir un cambio

1. Crea `002_lo_que_hace.sql` (el siguiente número libre, con tres cifras).
2. Escribe el SQL. En SQLite, por ejemplo:
   ```sql
   ALTER TABLE cosechas ADD COLUMN rendimiento REAL NULL;
   ```
3. Copia también el cambio en `sql/olivikas.sql`, para que el esquema completo esté siempre al día,
   y súbele el número de versión del comentario de la cabecera.

## Mientras los datos sean de prueba

No hace falta migración: cambia `sql/olivikas.sql`, borra `datos/olivikas.sqlite` y vuelve a entrar.
La app crea la base de cero y pide de nuevo el administrador.

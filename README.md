# Olivikas

Control de rentabilidad del olivar (PHP + MySQL).

## Estructura

```
index.php
config.php
app.php
layout.php
paginas/
estilos.css
sql/olivikas.sql          ← esquema completo (instalación nueva)
sql/cambios/              ← migraciones numeradas si la base ya existe
```

## MySQL

| Campo | Valor |
|-------|--------|
| Base de datos | `olivikas` |
| Usuario app | `adminolivikas` |
| Contraseña app | `Olivikas_Adm1n_2026` |

### Base nueva (recomendado si puedes borrar datos)

```bash
mysql -u root -p < sql/olivikas.sql
```

### Base que ya tienes

Aplica solo los scripts que falten, en orden, desde `sql/cambios/` (lista en `sql/cambios/LEEME.md`):

```
001 → 002 → 003 → …
```

Cada vez que cambie el modelo en el código, se añadirá un `004_…`, `005_…`, y `olivikas.sql` se actualizará con el esquema completo.

## Uso

1. SQL (nuevo o migraciones).
2. Sube la web; instalador: solo **usuario y contraseña**.
3. Solo el **admin** (cuenta del instalador) crea olivares en **Administración** y asigna usuarios con su %.
4. Cada usuario entra en **Olivares** y usa **Total del olivar** / **Solo lo mío** en balances.

**Ejercicio (campaña):** en **Cosechas** (por olivar) registras kg y **fecha de cierre**; a partir de ahí los **gastos** con fecha posterior van al ejercicio siguiente. **Liquidaciones** (venta) son opcionales y por fecha.

**Facturas comunes:** cargos que os dan **juntos** en **Facturas comunes**; reparto por kg o a partes iguales.

**Ventas:** los **kg** se anotan **por olivar** en **Cosechas**, pero se **venden juntos** en **Ventas**. Puedes liquidar **poco a poco** (200 kg ahora, el resto después); cada olivar recibe su parte según sus kg.

**Cartografía:** en **Admin** cada olivar puede tener un enlace (Google Maps, SIGPAC, etc.); aparece en Olivares, Resumen y la barra superior al entrar en el olivar.

## URLs

| Página | URL |
|--------|-----|
| Olivares | `?p=olivares` |
| Resumen | `?p=resumen` |
| Gastos | `?p=gastos` |
| Cosechas | `?p=cosechas` |
| Liquidaciones | `?p=liquidaciones` |
| Admin | `?p=admin` |
| Entrar | `?p=login` |

Vista de importes: `?vista=total` o `?vista=mio`.

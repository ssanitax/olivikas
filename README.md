# Olivikas

Control de rentabilidad del olivar (PHP + MySQL `olivikas`).

## Estructura (simple)

```
index.php      → única entrada (?p=gastos, ?p=cosechas…)
config.php     → MySQL (copia config.local.php.ejemplo → config.local.php)
app.php        → base de datos, sesión y lógica
layout.php     → cabecera y menú
paginas/       → pantallas
estilos.css
sql/olivikas.sql
```

## MySQL

Usuario de la app (ya en `config.php`):

| Campo | Valor |
|-------|--------|
| Base de datos | `olivikas` |
| Usuario | `adminolivikas` |
| Contraseña | `Olivikas_Adm1n_2026` |

Crear base y usuario (como root en phpMyAdmin o consola):

```bash
mysql -u root -p < sql/crear_usuario.sql
mysql -u adminolivikas -pOlivikas_Adm1n_2026 olivikas < sql/olivikas.sql
```

Luego las tablas se crean solas al abrir la web, o importa `sql/olivikas.sql`.

## Arrancar

1. Ejecuta `sql/crear_usuario.sql`.
2. Sube el proyecto al servidor (o `php -S localhost:8000` en local).
3. Abre la web → instalador si es la primera vez.

## URLs

| Página | URL |
|--------|-----|
| Mis olivares | `?p=olivares` (panel de todos tus olivares) |
| Resumen | `index.php` o `?p=resumen` |
| Gastos | `?p=gastos` |
| Cosechas | `?p=cosechas` |
| Liquidaciones | `?p=liquidaciones` |
| Admin | `?p=admin` |
| Entrar | `?p=login` |

**Varios olivares:** cada uno tiene sus gastos, cosechas y liquidaciones. En **Mis olivares** ves todos y entras en el que quieras. El admin puede crear olivares nuevos desde ahí.

Socios al 50 %: en Admin, mismo olivar y participación **50** para ambos usuarios.

## GitHub Desktop

Abre **solo** esta carpeta (la que contiene `index.php` en la raíz):

`C:\Users\ssani\OneDrive\Escritorio\olivikas`

No uses una subcarpeta llamada otra vez `olivikas` dentro: era un clon duplicado y rompía el repositorio.

Repositorio remoto: `https://github.com/ssanitax/olivikas.git`

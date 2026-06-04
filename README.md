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

## Arrancar

1. Crea la base `olivikas` (`sql/olivikas.sql`).
2. `config.local.php` con usuario/contraseña MySQL.
3. `php -S localhost:8000` → http://localhost:8000

## URLs

| Página | URL |
|--------|-----|
| Resumen | `index.php` o `?p=resumen` |
| Gastos | `?p=gastos` |
| Cosechas | `?p=cosechas` |
| Liquidaciones | `?p=liquidaciones` |
| Admin | `?p=admin` |
| Entrar | `?p=login` |

Socios al 50 %: en Admin, misma explotación y participación **50** para ambos usuarios.

## GitHub Desktop

Abre **solo** esta carpeta (la que contiene `index.php` en la raíz):

`C:\Users\ssani\OneDrive\Escritorio\olivikas`

No uses una subcarpeta llamada otra vez `olivikas` dentro: era un clon duplicado y rompía el repositorio.

Repositorio remoto: `https://github.com/ssanitax/olivikas.git`

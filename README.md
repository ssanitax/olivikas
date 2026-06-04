# Olivikas

Control de rentabilidad del olivar (PHP + MySQL).

## Estructura

```
index.php      → entrada (?p=gastos, ?p=olivares…)
config.php     → MySQL (copia config.local.php.ejemplo → config.local.php)
app.php        → base de datos, sesión y lógica
layout.php     → cabecera y menú
paginas/       → pantallas
estilos.css
sql/olivikas.sql
```

## MySQL

| Campo | Valor |
|-------|--------|
| Base de datos | `olivikas` |
| Usuario app | `adminolivikas` |
| Contraseña app | `Olivikas_Adm1n_2026` |

Instalación desde cero (borra y recrea todo):

```bash
mysql -u root -p < sql/olivikas.sql
```

Luego abre la web → **instalador** → crea usuario y primer olivar.

## Herencia al 50 %

Un usuario por hermana (50 % en Admin), **Todos los olivares** en cada una. En **Olivares** ves el total y el reparto; en **Gastos**, quién pagó.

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

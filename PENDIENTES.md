# Pendientes

Lo que queda por tratar. Se va completando según aparecen cosas; lo hecho se marca con `[x]` y la fecha.

## Por decidir

- [ ] **«Solo lo mío» / reparto entre dueños.** Un olivar puede tener uno o varios dueños, con % distinto o según cuántas olivas tiene cada uno. Hoy el % por dueño ya se guarda (Administración → olivar → socios), pero los cálculos lo ignoran: `esVistaMiParte()` devuelve siempre `false` y `participacionContableUsuario()` siempre 100. Falta decidir cómo se reparte y luego reactivarlo.
- [ ] **Plan básico asume 50 % para todos** (`participacionPlanBasico()`). Con tres dueños no cuadra. Revisar junto con el punto anterior.
- [ ] **Mejora 2: coste por kg y por hectárea, y margen** por olivar y campaña. Pendiente de concretar qué pantallas.

## Seguridad (aplazado a propósito)

- [ ] **Entrar sin contraseña.** La pantalla «Quién entra» deja elegir a cualquier persona, también admin. Se mantiene así porque es un proyecto de clase y el profesor tiene que entrar fácil. Antes de usarla con datos reales: contraseña o PIN.
- [ ] **Sin protección CSRF** en los formularios (otra web podría enviar un formulario en tu nombre).
- [ ] **Contraseñas antiguas en claro**: se cifran solo cuando esa persona vuelve a entrar con contraseña.
- [ ] **En Apache, `datos/` se puede descargar** (la base y los PDF). En Windows lo tapa `router.php` (rama `windows`); en Apache falta un `.htaccess` con `Require all denied` en `datos/` y `sql/`.

## Datos y código

- [ ] **Importes guardados como `REAL`** (decimal aproximado). Al repartir por % pueden salir descuadres de céntimos. Pasar a céntimos enteros (`INTEGER`). Mientras los datos sean de prueba se puede hacer sin migrar.
- [ ] **`app.php` tiene ~6.900 líneas.** Partirlo por temas (los comentarios `// --- datos.php ---` ya marcan dónde).
- [ ] **Copia de seguridad**: botón que descargue un ZIP con la base y los PDF.
- [ ] **README desactualizado**: habla de «Total de los olivares / Solo lo mío» y `?vista=mio`, que ahora no hacen nada.

## Ideas de mejora (de la comparación con otras apps)

- [ ] Rendimiento graso en cosechas/liquidaciones (ver explicación en el chat del 15-12-2026). *Por decidir si interesa.*
- [ ] Datos SIGPAC del olivar (provincia, municipio, polígono, parcela, recinto) y superficie en hectáreas.
- [ ] Importar la liquidación que manda la almazara/cooperativa desde un CSV.
- [ ] Subvenciones PAC separadas por tipo: pago básico, ecorrégimen, anticipo y saldo.
- [ ] Versión instalable en el móvil (PWA).

## Descartado por ahora

- Fiscalidad (compensación IVA 12 % REAGP, retención 2 %): no interesa de momento.
- Cuaderno de campo / tratamientos fitosanitarios (obligatorio en digital desde 2027): la app es para el dueño final, no para quien trabaja las olivas.

## Hecho

- [x] 15-12-2026 — Rama `windows`: `iniciar-windows.bat`, `router.php`, aviso de extensiones que faltan.
- [x] 15-12-2026 — Laboratorio eliminado por completo.
- [x] 15-12-2026 — SQL: quitado `sql/cambios/` (historial MySQL); versión del esquema con `PRAGMA user_version` y carpeta `sql/migraciones/`. El esquema ya no se relee en cada petición.

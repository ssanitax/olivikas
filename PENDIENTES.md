# Pendientes

Lo que queda por tratar. Se va completando según aparecen cosas; lo hecho se marca con `[x]` y la fecha.

## Por decidir (lagunas del reparto entre dueños)

- [ ] **A quien «solo ve» se le siguen enseñando los formularios y los botones de borrar.** Si los usa, la app lo rechaza con un aviso, pero sería más limpio no enseñárselos.
- [ ] **Quien «solo ve» sí puede abrir incidencias y ordenar su panel.** Es a propósito (no tocan datos del olivar); confirmar.
- [ ] **Catastro por dueño sin usar.** `seriesCatastroPorDueños()` y `partesValorCatastralDesdePost()` no las llama ninguna página. Decidir si se recupera esa pantalla o se borra el código.
- [ ] **Dueños que no son usuarios.** Si un dueño no va a entrar nunca en la app, hay que crearle usuario igualmente para que cuente su %.
- [ ] **Cambios de dueño con el tiempo** (herencia, venta, cambio de %). El % es uno solo por olivar: si se cambia, se recalculan también las campañas pasadas. ¿Guardar el % por campaña?
- [ ] **«Mi parte» en las pantallas de registro.** Se aplica en Panel, Olivares, Resumen, Gastos, Liquidaciones, Informes, Extracción y la API. En Facturas, Liquidaciones conjuntas, Subvenciones y Catastro las listas siguen enseñando el importe entero.
- [ ] **Reparto por olivas y olivas del olivar.** Por olivas, el total de olivas del olivar pasa a ser la suma de las de sus dueños (se ignora lo que se escriba en «Olivas»). Confirmar que es lo que se quiere.
- [ ] **Liquidación con un solo olivar.** `validarOlivaresParaVentaComun()` exige dos olivares, pero el mensaje dice «marca al menos un olivar». Ya estaba así; decidir cuál de las dos cosas es la buena.
- [ ] **SIGPAC: un recinto por olivar.** Un olivar real puede ocupar varios recintos o parcelas; ahora solo cabe uno. Agregado y zona se dan por 0.
- [ ] **Coste por hectárea en el total del olivar**: se calcula «por campaña» (gastos ÷ hectáreas ÷ nº de campañas con datos). Revisar si se entiende.

## Seguridad (aplazado a propósito)

- [ ] **Entrar sin contraseña.** La pantalla «Quién entra» deja elegir a cualquier persona, también admin. Se mantiene así porque es un proyecto de clase y el profesor tiene que entrar fácil. Antes de usarla con datos reales: contraseña o PIN.
- [ ] **Personas sin contraseña.** Ahora se pueden crear sin ella (también los datos de prueba, `carmen` y `paco`). Si algún día vuelve el login con contraseña, a esas personas habrá que ponerles una o no podrán entrar (o entrarían con la contraseña vacía).
- [ ] **Sin protección CSRF** en los formularios (otra web podría enviar un formulario en tu nombre).
- [ ] **Contraseñas antiguas en claro**: se cifran solo cuando esa persona vuelve a entrar con contraseña.
- [ ] **En Apache, `datos/` se puede descargar** (la base y los PDF). En Windows lo tapa `router.php`; en Apache falta un `.htaccess` con `Require all denied` en `datos/` y `sql/`.

## Datos y código

- [ ] **Panel: «Último ejercicio completo» enseña 2026**, que todavía no tiene cosecha (solo gastos), y en «Campañas» sale como cerrada. Debería coger el último ejercicio con cosecha y contar como abierta una campaña sin cosecha.
- [ ] **Importes guardados como `REAL`** (decimal aproximado). Pasar a céntimos enteros (`INTEGER`). Mientras los datos sean de prueba se puede hacer sin migrar.
- [ ] **`app.php` tiene ~7.000 líneas.** Partirlo por temas (los comentarios `// --- datos.php ---` ya marcan dónde).
- [ ] **Copia de seguridad**: botón que descargue un ZIP con la base y los PDF.
- [ ] **Vistas SQL (`v_gastos`, `v_cosechas`…)**: solo las usa la página Integración. Se han dejado; si esa página no hace falta, se pueden quitar las dos cosas.
- [ ] **Gastos y Facturas no tienen el campo «Quién pagó»** (`modo_pago`): al guardar, también al editar, se borra quién lo pagó, y el saldo entre dueños de «Mi parte» no se puede usar de verdad.
- [ ] **Liquidaciones: el aviso no cuadra con la regla.** Hacen falta dos olivares o más, pero el mensaje dice «Marca al menos un olivar».
- [ ] **Liquidaciones: el cuadro «Disponibles» cuenta todos los olivares** aunque desmarques alguno (comprobar en el navegador; puede que solo no se actualice al momento).
- [ ] **Liquidaciones: muchas conjuntas no tienen botón «Borrar»** en el historial, solo «Editar».
- [ ] **Informes, Extracción, Integración y la API** solo están escondidos del menú: cualquiera que haya entrado los abre escribiendo la dirección.
- [ ] **Administración → Personas no tiene la casilla «Administra»**: las personas nuevas nunca son administradoras (el código ya la lee, falta en el formulario).
- [ ] **Buscador de la ayuda en inglés** («Search Results»): el tema de MkDocs no traduce esa frase.
- [ ] **Columnas `creado_en`**: no las lee nadie; se dejan porque no molestan y sirven para saber cuándo se dio de alta algo.

## Aspecto

- [ ] **Móvil: el menú lateral ocupa casi la mitad de la pantalla.** Pasarlo a una barra arriba o a un botón de menú.
- [ ] **Otras tablas de cifras** (Informes, Liquidaciones, Catastro…) pueden usar `tabla-numeros` (números a la derecha y en una línea), como la de Resumen.
- [ ] **Gráficas fijas** (barras, línea, tarta): ahora tienen un ancho máximo para que no crezcan. Si se quiere que ocupen todo el ancho, dibujarlas como «Ejercicios comparados» (en píxeles reales).
- [ ] **Quedan unos pocos tamaños escritos a mano** en el HTML (`style="..."`) y en la hoja de impresión (en `pt`, a propósito).

## Ideas de mejora

- [ ] **Importar la liquidación de la almazara/cooperativa.** A la espera de los PDF de ejemplo.
- [ ] **SIGPAC: rellenar solo la superficie y el uso** con el servicio público de consulta (`sigpac-hubcloud.es/servicioconsultassigpac/query/recinfo/...json`, gratuito, licencia CC BY 4.0).
- [ ] **Rendimiento graso en las liquidaciones** (ahora solo está en la cosecha) y en las gráficas del Panel.
- [ ] Versión instalable en el móvil (PWA).

## Descartado por ahora

- Fiscalidad (compensación IVA 12 % REAGP, retención 2 %): no interesa de momento.
- Cuaderno de campo / tratamientos: la app es para el dueño final, no para quien trabaja las olivas.
- Subvenciones separadas por tipo (pago básico, ecorrégimen, anticipo, saldo): van todas juntas.
- Contraseña/PIN y copias: aplazado mientras sea proyecto de clase.

## Hecho

- [x] 15-12-2026 — Documentación (encargo de clase): ayuda en HTML con MkDocs (`docs/` → `ayuda/`), con índice, buscador, manual con capturas, tutorial de una campaña, referencia de cada pantalla, diagrama ER y diccionario de datos, e instalación, configuración, administración y problemas frecuentes. En la app: botón «?» en cada pantalla, tecla F1 y «?» con explicación en los campos difíciles.

- [x] 15-12-2026 — Rama `windows`: `iniciar-windows.bat`, `router.php`, aviso de extensiones que faltan.
- [x] 15-12-2026 — Laboratorio eliminado por completo.
- [x] 15-12-2026 — SQL: quitado `sql/cambios/` (historial MySQL); versión del esquema con `PRAGMA user_version` y carpeta `sql/migraciones/`.
- [x] 15-12-2026 — Fuera plan básico/pro: una sola modalidad (columna `plan` eliminada, ~400 líneas menos).
- [x] 15-12-2026 — Reparto entre dueños: el admin elige por olivar «por porcentaje» o «por número de olivas»; no deja guardar si no suma 100; interruptor «Todo el olivar / Mi parte».
- [x] 15-12-2026 — Rendimiento graso opcional en cada cosecha.
- [x] 15-12-2026 — Coste y margen por kg y por hectárea: tarjetas y columnas en Resumen, y nuevo informe «Rentabilidad» (también en CSV, ZIP y API).
- [x] 15-12-2026 — SIGPAC: cinco campos por olivar y enlace directo al visor oficial.
- [x] 15-12-2026 — «Solo ver»: el admin puede dar acceso a un olivar sin que la persona sea dueña (0 %). Lo ve todo, no cuenta en el reparto y no puede añadir, cambiar ni borrar nada en ese olivar.
- [x] 15-12-2026 — Aspecto: seis tamaños de letra para toda la app (antes había unos 45), pesos y esquinas iguales en todas las tarjetas; títulos en orden (un `h1` por página, `h2` para secciones y tarjetas, `h3` dentro). La gráfica «Ejercicios comparados» se dibuja a tamaño real, con letra de 12 px, líneas finas y marcas redondas en los ejes; las demás gráficas tienen un ancho máximo. La tabla «Total por año» del Resumen, con las cifras alineadas a la derecha.
- [x] 15-12-2026 — Datos de prueba: botón en Administración → Datos de prueba (y casilla al instalar). Crea a Carmen y Paco sin contraseña y cinco olivares (La Loma 50/50, Los Llanos 70/30, El Cerrillo 33,33/66,67, Cañada Honda por olivas 180/120 y Huerta del Molino solo de Carmen) con las campañas 2023–2025 y gastos de 2026. Se borran con otro botón sin tocar lo demás. Al crear personas la contraseña es opcional.
- [x] 15-12-2026 — Esquema versión 2 (`sql/migraciones/002_...sql`); las bases anteriores se actualizan solas al abrir.

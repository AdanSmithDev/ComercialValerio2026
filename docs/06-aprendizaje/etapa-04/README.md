# Etapa 04 — Metis como base de los módulos web

## Qué cambió

La etapa 03 dejó el login y el Dashboard conectados a Metis. El menú aún representaba los módulos como texto. Esta etapa incorpora las 17 rutas web de consulta y vista previa definidas en el diseño, aplica los permisos de administrador en Laravel y reutiliza el mismo armazón de Metis en todas las pantallas.

| Bloque | Pantallas | Referencia de Metis | Comportamiento en esta etapa |
|---|---|---|---|
| Catálogo | Clientes, productos, categorías y administración de productos | `users.html`, `products.html` | Tarjetas, gráficos, filtros GET, tablas y formularios de vista previa. |
| Inventario | Disponibilidad y movimientos | `products.html`, `elements-tables.html` | Indicadores, búsqueda y filtros, y vistas previas de ingreso y ajuste. El historial requiere permiso de administrador. |
| Operaciones | Ventas, pedidos y los tres formularios iniciales | `orders.html`, `forms.html` | Listados, gráficos, selector de periodo y desplegable de modalidades. Los formularios conservan el detalle de productos y el resumen antes de habilitar el registro. |
| Administración | Empleados, bitácora, parámetros y tres tipos de reportes | `users.html`, `security.html`, `settings.html`, `reports.html` | Empleados y bitácora consultan datos existentes. Parámetros muestra los valores efectivos de acceso. Reportes tiene filtros, cuatro paneles de gráficos y una tabla vacía por tipo. |

Se inventariaron las páginas HTML, parciales Sass, componentes JavaScript, iconos y recursos gráficos de la referencia. Otras páginas de demostración, como calendario, mensajería y gestión de archivos, quedan como referencias para el diseño. No corresponden a módulos del alcance actual.

## Cómo encajan los archivos

| Archivo o carpeta | Responsabilidad |
|---|---|
| `routes/web.php` | Define nombres y URLs web. `auth` protege el acceso. `can:access-administration` protege las pantallas administrativas aunque alguien escriba la URL directamente. |
| `app/Providers/AppServiceProvider.php` | Define el permiso para el administrador activo y selecciona la paginación Bootstrap de Laravel. |
| `config/ui.php` y `resources/views/components/layout/navigation.blade.php` | Configuran el menú y el estado activo de cada familia de rutas. Blade filtra la sección administrativa con el mismo permiso del servidor. El buscador de la barra superior consume los enlaces renderizados. |
| `resources/views/layouts/app.blade.php` | Comparte encabezado, menú, pie, recursos Vite y zona principal. Cada pantalla declara la clase de la página de Metis que le corresponde. |
| `resources/views/components/modules/` | Comparte encabezados, filtros, tablas adaptables, paginación, indicadores y formularios en modales. Las vistas de cada módulo aportan sus columnas, campos, rutas y estados. |
| `resources/views/pagination/metis.blade.php` | Usa el patrón compacto de Metis con Anterior, Siguiente y números de página en español. Mantiene las URLs construidas por el paginador de Laravel. |
| `app/Http/Controllers/Admin/` y `app/Http/Requests/Admin/` | Los controladores consultan empleados, intentos de acceso y parámetros mediante los modelos existentes. Los Form Requests validan los filtros reales. |
| `resources/css/metis/pages/` | Contiene los parciales originales de usuarios, productos, pedidos, reportes, seguridad y parámetros. `resources/css/app.scss` adapta el encabezado de tablas, la barra de desplazamiento y el ajuste de controles al ancho disponible. |
| `resources/js/app.js` y `resources/js/metis/` | Inicializan Bootstrap, Alpine, el tema y el menú. Las páginas con gráficos importan ApexCharts bajo demanda. El componente de gráficos conserva las variantes de Metis con series vacías, un mensaje explícito y controles de periodo donde corresponden. |
| `tests/Feature/ModuleNavigationTest.php` y `e2e/modules.spec.ts` | Comprueban permisos, navegación, controles, filtros, desbordamiento y valores inválidos en SVG. Los usuarios de navegador viven dentro de una SQLite temporal creada por `e2e/support/`. |

El flujo de una lectura es **enlace Blade → ruta Laravel → middleware → vista o controlador → componentes Metis**. Por ejemplo, el filtro de bitácora envía un GET. Laravel valida el intervalo, la cuenta y el resultado. Eloquent consulta los intentos ya registrados y la tabla Blade muestra los resultados paginados con los filtros en la URL.

En los módulos sin persistencia, los filtros ya usan el formato GET y conservan lo elegido en la pantalla. Todavía no consultan registros. Los formularios están identificados como vistas previas y sus botones de guardado están deshabilitados. El Dashboard ofrece accesos directos a las pantallas iniciales de ventas y pedidos en el modal de nuevo registro.

## Cómo reproducir la integración

1. Revisa las rutas y los actores en `docs/03-design/ui/screens-and-flows.md`.
2. Abre el HTML equivalente de Metis y ubica encabezado, indicadores, gráficos, tabla, filtros y modal. Conserva sus clases y estructura y toma los parciales Sass que correspondan.
3. Crea la vista en la carpeta del módulo. Extiende `layouts.app` y declara el título y la clase original de la página. Usa los componentes de `components/modules` para que las demás pantallas puedan compartir los cambios.
4. Registra el GET con su nombre en `routes/web.php`. Agrega el enlace a `config/ui.php` y aplica en la ruta el permiso que corresponda. Comprueba el acceso entrando tanto desde el menú como por URL directa.
5. Si hay datos existentes, valida los filtros en un Form Request y pasa un paginador a la tabla. Si el modelo todavía falta, prepara el estado vacío.

Ejecuta estos comandos desde el proyecto Laravel y abre la URL que muestra Artisan con una cuenta local:

```powershell
npm ci --ignore-scripts
npm run build
php artisan route:list --except-vendor
php artisan serve --host=127.0.0.1 --no-interaction
```

Para comparar, ejecuta Metis desde una copia de su carpeta con `npm ci --ignore-scripts`, `npm run build` y `npm run preview`. Compara `products.html`, `orders.html`, `users.html`, `reports.html` y `settings.html` con los módulos Laravel al mismo ancho. Los datos de la referencia son de demostración.

## Ejercicios prácticos

1. **Ruta y vista.** En una rama de práctica, añade una ruta GET de consulta bajo clientes con el nombre `customers.practice`. Extiende `layouts.app` y enlázala con `route()`. Comprueba que un invitado vuelve al login y una cuenta autenticada ve la pantalla.
2. **Componente Blade.** Añade a esa vista una tabla con `x-modules.records`. Define tres columnas, luego agrega una fila de ejemplo etiquetada como demostración. Retírala y comprueba que el estado vacío cubre las tres columnas.
3. **Filtros y enlaces.** Añade un filtro GET de texto a la vista de práctica. Comprueba que la URL refleja la búsqueda, que el valor sigue visible al recargar y que **Limpiar** lo retira.
4. **Adaptación visual.** Extrae un modal de `elements-modals.html` y úsalo para una vista previa. Conserva las clases originales y una relación válida entre el botón, el ID y el título. Verifica el foco, el cierre con Escape y el aspecto a 390 px en claro y oscuro.
5. **Roles y paginación.** Ejecuta las pruebas de módulos. Luego filtra empleados, navega a la segunda página cuando haya resultados suficientes y revisa que la URL conserve el filtro. Comprueba que una cuenta Empleado recibe 403 al abrir parámetros por URL directa.

## Validación y alcance

Los comandos de verificación son `composer quality`, `npm run build` y `npm run test:e2e`. La puerta de calidad pasó con 33 pruebas Pest, 91,5 % de cobertura y 100 % de cobertura de tipos. PHP Metrics registró dos advertencias de estabilidad de paquetes, en los requests administrativos y en los modelos.

Playwright pasó 32 pruebas en Chromium, Firefox, WebKit y el perfil tablet, incluido un recorrido de todos los módulos a 390 px. El servidor de pruebas usa exclusivamente una base temporal. Se compararon en navegador Productos, Pedidos, Empleados, Reportes y Parámetros con la referencia ejecutada. Las pruebas recorren cada enlace del menú, comprueban gráficos y SVG y prueban con las dos cuentas de la base temporal. La verificación bajo carga ayudó a detectar clics que llegaban antes de que Bootstrap estuviera listo. Las acciones dependientes de JavaScript se habilitan una vez inicializados sus controles.

La escritura de clientes, catálogo, inventario, ventas, pedidos, empleados y parámetros sigue pendiente, junto con el cálculo de reportes y su exportación. Las consultas nuevas se verificaron en SQLite. Falta validarlas contra SQL Server. La advertencia de tamaño de Vite se concentra en el bloque diferido de ApexCharts. Sigue pendiente la aceptación completa de RNF-004 registrada en la etapa 03.

Referencias de implementación. [Autorización en Laravel 13](https://laravel.com/docs/13.x/authorization), [navegación de Bootstrap 5.3](https://getbootstrap.com/docs/5.3/components/navs-tabs/).

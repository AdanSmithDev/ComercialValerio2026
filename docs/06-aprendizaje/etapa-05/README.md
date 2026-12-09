# Etapa 05 — Componentes Metis con datos de prueba

## Abrir la demostración

Desde `C:\Projects\ComercialValerio2026`, con `APP_ENV=local` y una cuenta local existente:

```powershell
npm.cmd run build
$env:METIS_DEMO = 'true'
php artisan config:clear --no-interaction
php artisan serve --host=127.0.0.1 --no-interaction
```

Inicia sesión y abre `/dashboard?metis_demo=1`. El aviso **Demostración local** aparece junto con los enlaces a **Ventas**, **Pedidos** y **Productos**. En Ventas, cambia de 7 a 30 días, filtra por estado y abre **Ver detalle**. En Productos, alterna entre cuadrícula y lista. En **Nueva venta**, agrega un producto y revisa el total de prueba. Al recargar se descarta el borrador. Abre `/dashboard` para volver al panel operativo.

El modo está desactivado por defecto. Laravel exige `METIS_DEMO=true`, el parámetro `?metis_demo=1` y un entorno `local` o `testing`. Las muestras se generan en JavaScript y los cambios viven en memoria del navegador.

## Qué se reutilizó y dónde editar

Las series vacías impedían comprobar cómo respondían los gráficos y las tablas con registros. Ventas y Pedidos recuperaron el doble eje y el desglose de estados de Orders. Las listas de productos y categorías de los formularios también necesitaban opciones de prueba para completar la validación.

Las rutas de Metis son relativas a `C:\Projects\metis-v1.0.0\src-modern`. Las rutas de Laravel son relativas a `C:\Projects\ComercialValerio2026`.

| Original de Metis | Implementación en Laravel |
|---|---|
| `files.html`, `styles/scss/pages/_files.scss` | `resources/css/metis/pages/_files.scss` se copió íntegro y se importa en `resources/css/metis/main.scss`. `resources/views/components/metis/demo-registry.blade.php` usa la cuadrícula, los iconos, las transiciones y el selector de vista para el catálogo. |
| `orders.html`, `scripts/components/orders.js`, `elements-tables.html` | `resources/views/components/metis/demo-registry.blade.php` adapta selección, filas, acciones y paginación. `resources/js/metis/demo/registry.js` aplica búsqueda, filtros y orden. |
| `orders.html`, `products.html`, `reports.html`, `index.html` | `resources/views/components/ui/chart-card.blade.php` y `resources/views/components/ui/stat-card.blade.php` conservan las tarjetas. `resources/js/metis/components/empty-charts.js` y `resources/js/metis/components/dashboard.js` montan ApexCharts. `resources/js/metis/demo/fixtures.js` aporta las series, incluidos los dos ejes y el desglose de estados de Orders. |
| `forms.html`, `elements-modals.html` | `resources/views/components/modules/preview-fields.blade.php` y `resources/views/components/modules/preview-modal.blade.php` comparten campos y validación visual. `resources/views/components/metis/demo-transaction.blade.php` y `resources/js/metis/demo/setup.js` manejan los borradores de venta y pedido. |
| `users.html`, `security.html`, `reports.html`, `settings.html` | Se adaptaron `resources/views/admin/employees/index.blade.php`, `resources/views/admin/access-log/index.blade.php`, `resources/views/admin/reports/index.blade.php` y `resources/views/admin/settings/index.blade.php`. La tabla de muestras usa el mismo componente que los listados comerciales. |

Los componentes nuevos son `resources/views/components/metis/demo-registry.blade.php` y `resources/views/components/metis/demo-transaction.blade.php`. Se adaptaron los puntos de entrada `resources/views/components/modules/registry-preview.blade.php`, `resources/views/components/modules/transaction-preview.blade.php`, `resources/views/dashboard/index.blade.php` y `resources/views/components/ui/recent-orders.blade.php` para mostrar las muestras. Esta etapa añadió el parcial Sass de File Manager y conservó los archivos de ambas carpetas.

Las opciones de categoría, producto y variante se conectan desde `resources/views/products/index.blade.php`, `resources/views/inventory/index.blade.php` y `resources/views/admin/inventory/movements.blade.php`. El componente de campos obtiene sus opciones de las muestras al abrir la página en modo local.

## Cómo se conecta

`routes/web.php` recibe el enlace del menú de `config/ui.php`. Laravel verifica sesión y roles y renderiza la vista con `resources/views/layouts/app.blade.php`. El layout usa `@vite` con las entradas `resources/css/app.scss` y `resources/js/app.js`, registradas en `vite.config.js`. La primera importa Metis y la segunda inicializa el tema, el menú y Bootstrap. El layout marca las páginas de demostración autorizadas, que cargan `resources/js/metis/demo/setup.js`. Alpine actualiza las tablas y los formularios, y ApexCharts recibe las series de prueba.

`config/ui.php` incorpora el interruptor y `app/Providers/AppServiceProvider.php` agrega la condición Blade `@metisDemo`. El control en Laravel limita el modo a los entornos autorizados. Las rutas, los controladores, la autenticación y la base de datos siguen el flujo de la etapa 04. Se reutilizan Bootstrap para modales y menús, Bootstrap Icons para iconos, Alpine para el estado temporal, ApexCharts para los gráficos y Vite para compilar y cargar los recursos.

## Ejercicios breves

1. **Ruta y vista.** En una rama de práctica, agrega un GET con nombre `customers.practice` dentro del grupo autenticado de `routes/web.php`. Crea `resources/views/customers/practice.blade.php` con `@extends('layouts.app')` y abre el enlace con `route('customers.practice')`.
2. **Tabla y filtro.** En `resources/views/sales/index.blade.php`, localiza `['q', 'Buscar venta o cliente', 'search', null]`. Cambia el texto y comprueba que una búsqueda por **VT-002** devuelve esa fila.
3. **Gráfico y animación.** En `resources/js/metis/demo/fixtures.js`, cambia el importe de una venta de muestra. Comprueba el total y el gráfico. Después edita el contenedor `x-transition.opacity` en `resources/views/components/metis/demo-registry.blade.php` y compara la cuadrícula a 390 px.
4. **Formulario.** Abre `resources/views/components/metis/demo-transaction.blade.php` y localiza el campo `demo-quantity`. Prueba una cantidad válida, una vacía y el cierre del modal con Escape. Ajusta los campos comunes en `resources/views/components/modules/preview-fields.blade.php`.

## Verificación

- Para reproducir la comparación, ejecuta `npm.cmd run build` y `npm.cmd run preview` en una copia de Metis. Contrasta `orders.html` con Ventas y Pedidos, y `files.html` con la cuadrícula del catálogo. Se revisaron el tema, el contenido del gráfico, las tablas y el ajuste móvil.
- Las trazas de Firefox y WebKit mostraron descargas de JavaScript canceladas al saltar a otra página durante la carga. Los recorridos esperan ahora los gráficos del Dashboard y los controles de muestra antes de continuar.
- `composer quality` pasó con 36 pruebas Pest, 91,6 % de cobertura y 100 % de cobertura de tipos. `tests/Feature/MetisDemoTest.php` cubre el aislamiento, el rol y la activación explícita.
- `npm.cmd run test:e2e -- --workers=3` pasó las 44 pruebas en Chromium, Firefox, WebKit y el perfil móvil a 390 px. `playwright.config.ts` habilita las muestras para `e2e/metis-demo.spec.ts` en una SQLite temporal. También se verificaron `npm.cmd run build` y `git diff --check`.
- Vite genera un bloque diferido de ApexCharts que supera su umbral de aviso. La escritura comercial, el cálculo de reportes y la exportación siguen pendientes de sus módulos de negocio.

# Pantallas y flujos web

## Decisión de experiencia

La aplicación será web, renderizada con Blade, estilizada con Bootstrap 5.3 y la plantilla Metis, y empaquetada con Vite 8. Se reemplazan Forms/Dialogs Swing por páginas, componentes Blade y modales accesibles. El diseño es desktop-first para caja/administración y responsive para consulta en tablet; no se crea SPA.

## Navegación canónica

| Ruta web prevista | Nombre de ruta | Pantalla | Actor |
|---|---|---|---|
| `/login` | `login` | Inicio de sesión | Público |
| `/dashboard` | `dashboard` | Resumen y alertas | Ambos |
| `/admin/access-log` | `admin.access-log.index` | Bitácora filtrable | Administrador |
| `/admin/employees` | `admin.employees.index` | Gestión de empleados/credenciales | Administrador |
| `/customers` | `customers.index` | Clientes e historial | Ambos |
| `/admin/categories` | `admin.categories.index` | Categorías | Administrador |
| `/products` | `products.index` | Consulta de productos/variantes/stock | Ambos |
| `/admin/products` | `admin.products.index` | Mutaciones de productos | Administrador |
| `/inventory` | `inventory.index` | Disponibilidad e ingreso | Ambos |
| `/admin/inventory/movements` | `admin.inventory.movements.index` | Historial y ajustes | Administrador |
| `/admin/inventory/alerts` | `admin.inventory.alerts.index` | Alertas de stock y procesamiento | Administrador |
| `/sales` | `sales.index` | Seguimiento de ventas | Ambos |
| `/sales/create` | `sales.create` | Nueva venta | Ambos |
| `/orders` | `orders.index` | Seguimiento de pedidos | Ambos |
| `/orders/create` | `orders.create` | Pedido a domicilio | Ambos |
| `/orders/special/create` | `orders.special.create` | Pedido especial | Ambos |
| `/admin/reports/daily` | `admin.reports.daily` | Reporte diario | Administrador |
| `/admin/reports/monthly` | `admin.reports.monthly` | Reporte mensual | Administrador |
| `/admin/reports/rotation` | `admin.reports.rotation` | Rotación | Administrador |
| `/admin/settings` | `admin.settings.index` | Parámetros | Administrador |

Las rutas exactas se registrarán en `routes/web.php` con estos nombres salvo ADR posterior. Los enlaces Blade siempre usan `route()`.

## Mapeo del diseño legado

| Diseño del PDF | Destino Laravel |
|---|---|
| LoginForm / MainForm / FormDashboard | layout de autenticación, layout principal y vista dashboard |
| FormBitacoraLogin | página `admin.access-log.index` |
| FormEmpleados, FormClientes, FormCategorias | páginas index/create/edit y componentes de tabla/formulario |
| FormGestionProductos / DlgProducto* | catálogo compartido + administración exclusiva |
| FormGestionInventario / FormHistorialInventario | disponibilidad/entrada + sección administrativa de ajustes/historial |
| FormVenta / FormPedido* | páginas transaccionales con componentes de ítems/pagos |
| FormSeguimientoVentas/Pedidos | listados con filtros y panel de detalle |
| FormReporte* / FormParametros | páginas administrativas |
| DlgMotivoCancelacion, DlgPagoPedido y detalles | modales Blade accesibles o páginas de confirmación según complejidad |

## Layout y componentes compartidos

- Navegación lateral/superior según ancho, con módulos visibles por Policy.
- Encabezado con usuario, rol, alertas y cierre de sesión.
- Componentes Blade para tabla paginada, filtros, estados vacíos, badge de estado, errores, confirmación, spinner y alertas.
- Inputs con label visible, ayuda y mensaje de error asociado; no depender solo del color.
- Modales con focus trap, cierre por Escape y retorno de foco.
- Totales y stock se actualizan progresivamente con JavaScript, pero Laravel recalcula y valida todo al enviar.

## Flujo de venta en cinco pasos lógicos

1. Abrir Nueva Venta; usuario de sesión y Cliente Genérico quedan definidos.
2. Buscar producto y seleccionar talla/presentación; mostrar stock y precio calculado.
3. Indicar cantidad y añadir/repetir ítems.
4. Registrar uno o más pagos hasta igualar el total.
5. Confirmar. Laravel bloquea el stock y abre el detalle de la venta completada. El comprobante se abre como PDF para descargar o imprimir. El envío de WhatsApp requiere aprobación del proveedor.

El paso lógico puede contener varias interacciones en la misma página. Doble envío se evita deshabilitando el botón y usando idempotencia server-side.

## Flujo de pedido a domicilio

1. Seleccionar/crear cliente real con dirección.
2. Añadir productos `for_order`, variante y cantidades viendo stock.
3. Definir vale/observación; mostrar descuento fijo y cargo de reparto.
4. Confirmar; reservar stock, crear Pedido En proceso y orden versionada.
5. En seguimiento: editar, cancelar, descargar orden o entregar con pagos.

## Flujo de pedido especial

1. Seleccionar cliente real.
2. Añadir solo ovillos mayoristas.
3. Mostrar suma y validar `SPECIAL_ORDER_MIN_YARNS`.
4. Registrar sin mover stock y generar orden.
5. Al entregar, cobrar y validar/descontar stock bajo bloqueo.

## Accesibilidad, teclado y compatibilidad

- Fuente base mínima 16 px, contraste WCAG AA, foco visible y orden DOM lógico.
- Formularios completos por teclado; atajos del PDF se reemplazan por teclas web seguras solo si no chocan con navegador/lector de pantalla.
- Confirmación obligatoria para cancelar, desactivar y eliminar; eliminación irreversible incluye consecuencias.
- Mensajes y contenido en español; fechas/moneda se presentan en formato local, pero se almacenan de forma normalizada.
- Playwright ejecuta Chromium, Firefox y WebKit en viewport desktop; al menos los flujos principales también se prueban en viewport tablet.

## Comportamiento de solicitudes largas

- A 1 s se muestra progreso.
- A 4 s se ofrece cancelar solo si todavía no se confirmó la operación.
- Reportes/exportaciones pesadas se encolan y muestran Pendiente/Procesando/Disponible/Fallido.
- Navegar o cerrar el navegador no revierte una venta/pedido ya confirmado.

## Permisos resueltos

- Empleado consulta catálogo e ingresa stock; no muta categorías/productos, no ajusta y no ve historial completo.
- Ambos roles mantienen/desactivan clientes; solo Administrador elimina definitivamente.
- Ambos registran/cancelan ventas y pedidos y entregan pedidos.
- Empleados, bitácora, parámetros, reportes y mutaciones de catálogo son exclusivos de Administrador.

## Base visual vigente

El login dividido y el dashboard siguen la plantilla Metis de `C:/Projects/metis-v1.0.0`. Blade conserva dos layouts (`resources/views/layouts/guest.blade.php` y `app.blade.php`); `components/layout/` contiene la navegación y la barra superior, `components/ui/` las tarjetas, y `config/ui.php` enumera los módulos. Cada nueva página de negocio vive en su carpeta de vistas y reutiliza el layout autenticado. Solo se añaden enlaces cuando la ruta y sus permisos estén implementados.

El dashboard operativo cuenta clientes registrados, excluye al Cliente Genérico y muestra los productos por modalidad en un gráfico animado. El Administrador también ve el total de alertas pendientes. El buscador toma sus entradas del mismo menú visible para el rol de sesión. La [etapa 03](../../06-aprendizaje/etapa-03/README.md) conserva el historial de la integración de Metis.

La interfaz operativa publica clientes, catálogo, inventario, caja y pedidos para ambos roles. Desde Ventas se puede consultar, filtrar y cancelar una venta. Desde Pedidos se puede registrar, editar, entregar y cancelar según su estado. El Administrador también puede gestionar empleados, categorías y productos, eliminar clientes sin historial, consultar reportes, consultar la bitácora y editar parámetros.

Las maquetas solo se ejecutan en el entorno `testing` para las pruebas visuales. El servidor local usa las vistas operativas y los recursos compilados de Metis. Para publicar un módulo, implementar su flujo y pruebas, trasladar sus rutas al grupo operativo correspondiente y actualizar la [trazabilidad](../../01-requirements/traceability.md).

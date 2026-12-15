# Estado de implementación por requisito

**Corte:** 2026-12-10  
**Alcance de esta revisión:** API REST, comprobantes por WhatsApp y pruebas en una instancia aislada de PostgreSQL. Conserva los resultados anteriores sobre caja, pedidos, historial y reportes.

Este informe complementa la [trazabilidad canónica](traceability.md), las [especificaciones funcionales](functional.md), las [reglas de negocio](business-rules.md) y los [requisitos no funcionales](non-functional.md). Los identificadores RF/RNF conservan el significado resuelto en esos documentos.

## Resumen

| Estado | Requisitos funcionales | Cantidad |
|---|---|---:|
| Implementado | RF-001…RF-030 y RF-032…RF-048 | 47 |
| Validado con proveedor simulado | RF-031 | 1 |

«Implementado» significa que se localizaron el flujo Laravel y la evidencia automatizada del módulo. «Parcial» identifica una parte concreta del requisito todavía ausente. «Pendiente como flujo de aplicación» significa que no se encontró una operación Laravel completa con persistencia y autorización; puede haber tablas, restricciones, pruebas de esquema o vistas demostrativas preparadas.

La caja, los pedidos y los reportes usan el esquema comercial de PostgreSQL. Los comprobantes y las órdenes se guardan en almacenamiento privado. Los formularios y los PDF usan los mismos importes calculados por Laravel.

## Estado por requisito funcional

| Requisito | Estado | Implementación localizada y evidencia |
|---|---|---|
| RF-001…RF-005 — acceso, bloqueo y bitácora | Implementado | `AttemptLogin`, bitácora inmutable y filtros administrativos. Ante un fallo de escritura, `AccessAuditAlert` registra el incidente y publica la fecha del último fallo en el panel administrativo. Evidencia: `tests/Feature/AuthenticationTest.php`, `tests/Feature/IdentityPersistenceTest.php` y `tests/Feature/ModuleNavigationTest.php`. Falta la aceptación del aviso en el entorno objetivo (BR-004). |
| RF-006…RF-009 — empleados y credenciales | Implementado | `app/Http/Controllers/Admin/EmployeeController.php`; `app/Actions/Employees/ManageEmployeeAccount.php`; `app/Http/Requests/Admin/SaveEmployeeRequest.php`; solicitudes de estado y credenciales en `app/Http/Requests/Admin/`; `app/Policies/UserPolicy.php`; vistas `resources/views/admin/employees/`. Evidencia: `tests/Feature/EmployeeManagementTest.php`, `tests/Feature/BootstrapAdministratorTest.php`. |
| RF-010…RF-013 — clientes y búsqueda | Implementado | `app/Http/Controllers/CustomerController.php`; `app/Actions/Customers/SaveCustomer.php`; `app/Http/Requests/Customers/`; `app/Policies/CustomerPolicy.php`; `app/Models/Person.php`, `Customer.php`; vistas `resources/views/customers/`. Las búsquedas de clientes y empleados están en sus controladores. Evidencia: `tests/Feature/CustomerManagementTest.php` y `tests/Feature/EmployeeManagementTest.php`. |
| RF-014…RF-016 — categorías | Implementado | `app/Http/Controllers/Admin/CategoryController.php`; `app/Actions/Catalog/ManageCategoryStatus.php`; solicitudes en `app/Http/Requests/Admin/`; `app/Models/Category.php`; vistas `resources/views/admin/categories/`. Evidencia: `tests/Feature/CatalogAndSettingsTest.php`. |
| RF-017…RF-025 — productos y variantes | Implementado | `app/Http/Controllers/Admin/ProductController.php`; `app/Http/Controllers/ProductCatalogController.php`; `app/Actions/Catalog/SaveProduct.php`, `ManageProductStatus.php`; `app/Models/Product.php`, `ProductSize.php`, `ProductPresentation.php`; formularios en `app/Http/Requests/Admin/`; vistas `resources/views/products/`. Evidencia: `tests/Feature/ProductCatalogTest.php`. Incluye las tres modalidades, variantes, stock inicial trazable, disponibilidad y reglas mayoristas al guardar el catálogo. |
| RF-026 — eliminación condicionada | Implementado | Las cuatro entidades cuentan con eliminación administrativa condicionada. `DeleteCustomer` protege al cliente con historial, conserva la identidad que pertenece a una cuenta y permite eliminar al cliente sin dependencias. Evidencia: `tests/Feature/CustomerManagementTest.php`, `tests/Feature/SaleRegistrationTest.php` y `tests/PostgreSQL/PostgreSQLSaleWorkflowTest.php`. |
| RF-027…RF-029 — inventario e historial | Implementado | `app/Http/Controllers/InventoryController.php`; `app/Http/Controllers/Admin/InventoryHistoryController.php`; `app/Actions/Inventory/RecordStockMovement.php`; `app/Http/Requests/Inventory/ChangeStockRequest.php`; `app/Http/Requests/Admin/FilterInventoryHistoryRequest.php`. Evidencia: `tests/Feature/InventoryOperationsTest.php` y `tests/PostgreSQL/PostgreSQLInventoryConcurrencyTest.php`. |
| RF-039 — alertas por umbral | Implementado | `app/Actions/Inventory/EvaluateStockThreshold.php`, `ProcessStockAlert.php`; `app/Http/Controllers/Admin/StockAlertController.php`; `app/Models/Product.php`; vistas de alertas e inventario. Evidencia: `tests/Feature/InventoryOperationsTest.php` y `tests/Feature/InventoryDatabaseSchemaTest.php`. |
| RF-030 — registrar venta | Implementado | `RegisterSale`, `RegisterSaleRequest` y `SaleController` recalculan el detalle y registran venta, pagos y movimientos en una sola transacción. La clave por empleado evita duplicar un cobro reenviado. Evidencia: `SaleRegistrationTest.php`, `PostgreSQLSaleWorkflowTest.php` y `e2e/point-of-sale.spec.ts`. |
| RF-031 — comprobantes y envío | Simulación verificada | El formulario registra confirmación y consentimiento, y una cola reutiliza el PDF privado. Meta queda pendiente de autorización para una prueba real. |
| RF-032 y RF-042 — listados y detalle comercial | Implementado | Ventas y pedidos filtran por fechas, categoría y producto. Sus detalles muestran cabecera histórica, variantes, importes, pagos y vale de gas cuando aplica. |
| RF-033 — cancelar venta | Implementado | `CancelSale` exige motivo, devuelve las cantidades de las salidas originales, registra la cancelación y rechaza repetirla. Cubierto en SQLite, PostgreSQL y Playwright. |
| RF-034…RF-038 — registrar, editar, entregar y cancelar pedidos | Implementado | `ManageOrder` reserva y repone stock de pedidos a domicilio, registra especiales al por mayor y descuenta sus cantidades al entregar. Las ediciones y cambios de estado son atómicos; las revisiones de orden conservan la historia. Evidencia: `OrderWorkflowTest.php`, `PostgreSQLOrderWorkflowTest.php` y `e2e/orders.spec.ts`. |
| RF-040…RF-041 — impresión de comprobantes y órdenes | Implementado | `CommercialDocuments` y `GenerateCommercialDocument` generan PDF privados. El navegador abre el archivo original para descargar o imprimir; las versiones de orden quedan disponibles por separado. |
| RF-043, RF-046…RF-047 — informes de rotación, diarios y mensuales | Implementado | `CommercialReport` filtra operaciones finalizadas y separa medios de pago, modalidades y categorías. Los reportes de administrador exportan PDF y el mensual incluye gráfico. Evidencia: `OrderWorkflowTest.php` y la medición sobre PostgreSQL aislado del plan de pruebas. |
| RF-044 — historial por cliente | Implementado | `customers.history` muestra ventas y pedidos por fecha con importe, estado y enlace a la transacción. La búsqueda usa el listado de clientes. |
| RF-045 — parámetros | Implementado | `app/Http/Controllers/Admin/SettingsController.php`; `app/Actions/Settings/UpdateSystemParameters.php`; `app/Http/Requests/Admin/UpdateSettingsRequest.php`; `app/Models/SystemParameter.php`; vista `resources/views/admin/settings/index.blade.php`. Evidencia: `tests/Feature/CatalogAndSettingsTest.php` y `tests/Feature/AuthenticationTest.php`. |
| RF-048 — precio mayorista | Implementado | Caja y pedidos a domicilio actualizan el precio al cruzar el mínimo de la línea. Laravel recalcula el precio antes de guardar. Los especiales aplican su regla de ovillos mayoristas. |

## Requisitos no funcionales

Ningún RNF queda aceptado por completo para producción a partir de esta revisión.

| RNF | Estado | Existe | Falta para aceptarlo |
|---|---|---|---|
| RNF-001 Rendimiento | Parcial | Se midió la exportación diaria con 1.000 operaciones y mensual con 10.000 en PostgreSQL local aislado. Los resultados están en el plan de pruebas. | Medir media, máximo y p95 con 1 y 3 usuarios para los demás flujos, y verificar estados de espera y logs WARN/ERROR en el entorno objetivo. |
| RNF-002 Disponibilidad y recuperación | Parcial | Backup local y restauración en PostgreSQL aislado documentados en `docs/05-validation/test-plan.md`; pasos de despliegue en `docs/04-engineering/deployment.md`. | Automatizar backup diario y recuperación/WAL en el host final, coordinar almacenamiento de documentos, probar mensualmente RPO y RTO ≤ 10 minutos y disponibilidad. |
| RNF-003 Seguridad | Parcial, base fuerte | Sesiones, control de usuario activo, Argon2id en el bootstrap, validación, Gates/Policies, CSRF, limitación de login y bitácora append-only con pruebas. | Revisar cookies, TLS, secretos, roles y permisos en producción; ejecutar aceptación de avisos de auditoría y análisis de seguridad del despliegue. La seguridad API aplica cuando se diseñe y autorice esa superficie. |
| RNF-004 Usabilidad y compatibilidad | Parcial | Blade/Bootstrap/Metis/Vite, Playwright para varios motores y pruebas automatizadas de navegación/accesibilidad. | Completar formularios y recorridos comerciales reales, teclado/lector de pantalla, viewport crítico, evaluación SUS y tareas con usuarios. |
| RNF-005 Mantenibilidad | Parcial | 116 pruebas SQLite y 20 PostgreSQL, cobertura de tipos del 100 % y Larastan/PHPStan sin errores. | Mantener las puertas de calidad por cambio, definir retención de logs de 90 días y verificar prácticas operativas de producción. |
| RNF-006 API y portabilidad | Verificado | Tres operaciones REST con Laravel API Resources, Sanctum y OpenAPI. | Pruebas HTTP de contrato y consumo desde Chromium, Firefox y WebKit sobre PHP 8.5. |

## Esquema y datos PostgreSQL disponibles

La auditoría inicial está en la [verificación de PostgreSQL del plan de pruebas](../05-validation/test-plan.md#verificacion-de-postgresql-para-el-backend). La base local `cv_comercial_valerio` quedó en 37 migraciones después de añadir la clave de cobro por empleado. Los recuentos antes y después de migrar fueron 292 productos, 384 movimientos y cero transacciones comerciales.

Las responsabilidades actuales están divididas así:

- Laravel migrations definen el esquema y son la fuente de verdad.
- PostgreSQL protege relaciones, formas de producto/variante, movimientos, cantidades, subtipo de transacción, pagos y consistencia del stock.
- Los Actions y controladores de Laravel mantienen acceso, catálogo, clientes, inventario, ventas, pedidos, documentos y reportes.
- SQL Server permanece como referencia histórica en el directorio original; no es motor activo de la aplicación.

La base local contiene registros de prueba además del catálogo importado. `database/seeders/LocalSampleDataSeeder.php` agrega datos `[Prueba]` solo en `local`/`testing`, y `DatabaseSeeder` no lo invoca. Antes de cargar datos en producción, cotejar el catálogo y las existencias con el inventario físico, excluyendo explícitamente los registros de prueba. Seguir también el parche PostgreSQL, TLS, rol mínimo y simulacro de recuperación exigidos en el documento de [despliegue](../04-engineering/deployment.md).

## Orden recomendado para continuar el backend

1. **Validar WhatsApp con Meta (RF-031).** Habilitar las credenciales y la plantilla en un entorno autorizado tras revisar las pruebas simuladas.
2. **Preparar el despliegue de la API (RNF-006).** Revisar los avisos de Composer Audit y decidir cómo se distribuirán los tokens a los consumidores autorizados.
3. **Cerrar aceptación del despliegue.** Verificar cobertura operativa de los RNF, respaldos, carga concurrente y experiencia con usuarios del negocio.

Para cada módulo nuevo, actualizar esta matriz y la [trazabilidad](traceability.md), conservar RF/CU/BR en tests, y seguir los gates y entornos de [tooling](../04-engineering/tooling.md) y el [plan de pruebas](../05-validation/test-plan.md). La suite de integración PostgreSQL es obligatoria para reglas sensibles a stock, transacciones y concurrencia.

## Directorio rápido del código

| Área | Código principal | Pruebas principales |
|---|---|---|
| Acceso | `app/Actions/Auth/`, `app/Http/Controllers/Auth/`, `app/Http/Middleware/`, `app/Models/User.php`, `AccessLog.php` | `tests/Feature/AuthenticationTest.php`, `IdentityPersistenceTest.php` |
| Empleados | `app/Actions/Employees/`, `app/Http/Controllers/Admin/EmployeeController.php`, `app/Policies/UserPolicy.php` | `tests/Feature/EmployeeManagementTest.php`, `BootstrapAdministratorTest.php` |
| Clientes | `app/Actions/Customers/`, `app/Http/Controllers/CustomerController.php`, `app/Policies/CustomerPolicy.php` | `tests/Feature/CustomerManagementTest.php` |
| Categorías/productos | `app/Actions/Catalog/`, `app/Http/Controllers/Admin/CategoryController.php`, `ProductController.php`, `app/Models/` | `tests/Feature/CatalogAndSettingsTest.php`, `ProductCatalogTest.php` |
| Inventario | `app/Actions/Inventory/`, `app/Http/Controllers/InventoryController.php`, `Admin/InventoryHistoryController.php`, `StockAlertController.php` | `tests/Feature/InventoryOperationsTest.php`, `tests/PostgreSQL/PostgreSQLInventoryConcurrencyTest.php` |
| Datos y restricciones | `database/migrations/`, `database/postgresql-runtime.sql` | `tests/Feature/*DatabaseSchemaTest.php`, `tests/PostgreSQL/` |
| Rutas y pantallas | `routes/web.php`, `resources/views/` | `tests/Feature/ModuleNavigationTest.php`, `MetisDemoTest.php` |
| Ventas | `app/Actions/Sales/`, `app/Http/Controllers/SaleController.php`, `resources/views/sales/` | `tests/Feature/SaleRegistrationTest.php`, `tests/PostgreSQL/PostgreSQLSaleWorkflowTest.php`, `e2e/point-of-sale.spec.ts` |
| Pedidos, reportes y documentos | `app/Actions/Orders/`, `app/Actions/Reporting/`, `app/Actions/Documents/`, `app/Jobs/GenerateCommercialDocument.php` | `tests/Feature/OrderWorkflowTest.php`, `tests/PostgreSQL/PostgreSQLOrderWorkflowTest.php`, `e2e/orders.spec.ts` |

# Trazabilidad canónica

La matriz enlaza RF, CU, interfaz Laravel, API y prueba. «Posterior» indica que un RF queda fuera del contrato API inicial. El [contrato OpenAPI aprobado](../03-design/api/openapi.yaml) fija las tres operaciones de RNF-006. El [informe de implementación](implementation-status.md) recoge el estado de cada requisito.

| RF | CU | UI web / proceso Laravel | API v1 | Prueba |
|---|---|---|---|---|
| RF-001 | CU-01 | `/login`, sesión, Policy de Administrador | No expuesta inicialmente | AT-RF-001 |
| RF-002 | CU-01 | `/login`, sesión, Policy de Empleado | No expuesta inicialmente | AT-RF-002 |
| RF-003 | CU-01, CU-45 | LoginAction, RateLimiter, parámetros | Posterior | AT-RF-003 |
| RF-004 | CU-01, CU-03 | Bitácora inmutable y aviso de fallo en el panel del Administrador | Posterior | AT-RF-004 |
| RF-005 | CU-03 | `admin.access-log.index` | Posterior, Administrador | AT-RF-005 |
| RF-006 | CU-04 | `admin.employees.*` | Posterior | AT-RF-006 |
| RF-007 | CU-05 | `admin.employees.edit/update` | Posterior | AT-RF-007 |
| RF-008 | CU-06 | acción activar/desactivar empleado | Posterior | AT-RF-008 |
| RF-009 | CU-07 | acción credenciales | Posterior | AT-RF-009 |
| RF-010 | CU-09 | `customers.create/store` | Posterior | AT-RF-010 |
| RF-011 | CU-10 | `customers.edit/update` | Posterior | AT-RF-011 |
| RF-012 | CU-11 | acción activar/desactivar cliente | Posterior | AT-RF-012 |
| RF-013 | CU-13 y listados | filtros de clientes/empleados | Posterior | AT-RF-013 |
| RF-014 | CU-14 | `admin.categories.create/store` | Posterior | AT-RF-014 |
| RF-015 | CU-15 | `admin.categories.edit/update` | Posterior | AT-RF-015 |
| RF-016 | CU-16 | acción desactivar categoría | Posterior | AT-RF-016 |
| RF-017 | CU-19 | `admin.products.create/store` | Posterior | AT-RF-017 |
| RF-018 | CU-20 | formulario Producto Vestimenta | Posterior | AT-RF-018 |
| RF-019 | CU-21 | formulario Producto Fraccionable | Posterior | AT-RF-019 |
| RF-020 | CU-22 | `admin.products.edit/update` | Posterior | AT-RF-020 |
| RF-021 | CU-23 | edición de tallas | Posterior | AT-RF-021 |
| RF-022 | CU-24 | edición de presentaciones | Posterior | AT-RF-022 |
| RF-023 | CU-18 | `products.index`, filtros | `GET /api/v1/products` | AT-RF-023 |
| RF-024 | CU-18 | `products.index/show` | `GET /api/v1/products/{productId}` | AT-RF-024 |
| RF-025 | CU-25 | acción admin activar/desactivar producto | Posterior | AT-RF-025 |
| RF-026 | CU-08/12/17/26 | Actions de eliminación con Policy, incluida `customers.destroy` | Posterior | AT-RF-026 |
| RF-027 | CU-27 | `inventory.index`, entrada | Posterior | AT-RF-027 |
| RF-028 | CU-28 | ajuste administrativo | Posterior | AT-RF-028 |
| RF-029 | CU-29 | `admin.inventory.movements.index` | Posterior, Administrador | AT-RF-029 |
| RF-030 | CU-30 | `sales.create/store`, `RegisterSale` | `POST /api/v1/sales` | AT-RF-030 |
| RF-031 | CU-32 | `GenerateCommercialDocument`, `transactions.receipt` y confirmación de WhatsApp en `transactions.whatsapp.create`; proveedor simulado verificado | Operación web | AT-RF-031 |
| RF-032 | CU-41 | `sales.index`, `orders.index` | Posterior | AT-RF-032 |
| RF-033 | CU-31 | `sales.cancel`, `CancelSale` | Posterior | AT-RF-033 |
| RF-034 | CU-34 | `orders.create/store` | Posterior | AT-RF-034 |
| RF-035 | CU-35 | `orders.edit/update` | Posterior | AT-RF-035 |
| RF-036 | CU-38 | `orders.deliver`, `ManageOrder::deliver` | Posterior | AT-RF-036 |
| RF-037 | CU-37 | `orders.special.create/store` | Posterior | AT-RF-037 |
| RF-038 | CU-36 | `orders.cancel`, `ManageOrder::cancel` | Posterior | AT-RF-038 |
| RF-039 | Proceso automático + admin | EvaluateStockThresholdAction, dashboard | Posterior | AT-RF-039 |
| RF-040 | CU-33 | `transactions.receipt` | Posterior | AT-RF-040 |
| RF-041 | CU-39 | `orders.documents.show` | Posterior | AT-RF-041 |
| RF-042 | CU-40 | `sales.show`, `orders.show` | Posterior; ruta no definida | AT-RF-042 |
| RF-043 | CU-44 | `admin.reports.rotation` | Posterior | AT-RF-043 |
| RF-044 | CU-13 | `customers.history` | Posterior | AT-RF-044 |
| RF-045 | CU-45 | `admin.settings.index/update` | Posterior, Administrador | AT-RF-045 |
| RF-046 | CU-42 | `admin.reports.daily`, exportación PDF | Posterior | AT-RF-046 |
| RF-047 | CU-43 | `admin.reports.monthly`, gráfico y exportación PDF | Posterior | AT-RF-047 |
| RF-048 | CU-30, CU-34 | precio mayorista por línea en ventas y pedidos a domicilio | `POST /api/v1/sales` para ventas | AT-RF-048 |

## Trazabilidad no funcional

| RNF | Implementación Laravel | Herramientas/evidencia |
|---|---|---|
| RNF-001 | middleware/correlation ID, queries indexadas, colas para tareas pesadas | Pest, profiling, PHP Metrics y pruebas de carga específicas |
| RNF-002 | respaldos PostgreSQL, recuperación con WAL y storage privado | simulacro AT-RNF-002 y evidencia operativa |
| RNF-003 | Auth session, Argon2id, Policies, CSRF, RateLimiter, AccessLog | Pest Feature + análisis estático/seguridad |
| RNF-004 | Blade/Bootstrap/Metis/Vite, accesibilidad y responsive | Playwright Chromium/Firefox/WebKit + SUS |
| RNF-005 | Actions/Domain/Models/Policies y toolchain obligatoria | Pest, Coverage, Type Coverage, Larastan/PHPStan, Pint, Rector, PHP Metrics |
| RNF-006 | Tres operaciones bajo `/api/v1` con API Resources, Sanctum y [OpenAPI](../03-design/api/openapi.yaml) | Contrato HTTP con Pest y Playwright en Chromium, Firefox y WebKit |

## Inconsistencias resueltas

| ID | Inconsistencia original | Resolución canónica | Estado |
|---|---|---|---|
| DP-001 | Java/Swing/JAX-RS/WildFly frente a repositorio Laravel | Laravel 13/PHP 8.5, monolito modular web Blade/Bootstrap/Metis/Vite | Resuelta - ADR-0001 |
| DP-002 | RF-004/RF-005 apuntan a RF-049 inexistente | Se relacionan entre sí; no se crea RF-049 | Resuelta |
| DP-003 | Tabla del PDF intercambia RF-043…048 | Prevalecen cuadros: 043 Rotación, 044 Cliente, 045 Parámetros, 046 Diario, 047 Mensual, 048 Mayorista | Resuelta |
| DP-004 | CU-19 titulado «Editar empleado» | CU-19 Registrar producto unidad fija | Resuelta |
| DP-005 | CU-32 parte de Venta Cancelada | Solo Venta Completada o Pedido Entregado genera comprobante | Resuelta |
| DP-006 | RF-025 vs CU-25 sobre desactivar producto | Solo Administrador muta producto; ambos consultan | Resuelta - BR-043 |
| DP-007 | CU-12 permite Empleado, RF-026 exige Administrador | Eliminación definitiva solo Administrador | Resuelta - BR-042 |
| DP-008 | Actor Empleado aparece en CU-18…25 | CU-18 consulta compartida; CU-19…26/mutaciones solo Administrador | Resuelta |
| DP-009 | Detalle no conserva Presentación | FK opcional + snapshots de variante/cantidad base/precio | Resuelta - BR-049 |
| DP-010 | Bitácora inalterable con cascade delete | AccessLog append-only, user nullable, FK restrictiva y desactivación | Resuelta - BR-050 |
| DP-011 | IP fija en diagrama | URLs/secretos son variables de entorno; ninguna IP en código/docs operativas | Resuelta |
| DP-012 | Efectivo/Medios Digitales vs Yape/tarjeta | Métodos: Efectivo, Yape, Tarjeta, Transferencia; categoría de reporte separada | Resuelta - BR-045 |
| DP-013 | Cargo, vale, descuento e impuesto sin fórmula | Cargo/descuento fijos parametrizados; impuesto cero por documento no fiscal | Resuelta - BR-046…048 |
| DP-014 | Estado genérico y precedencia de umbral | Enums explícitos; InactiveManual prevalece sobre InactiveThreshold | Resuelta - BR-051 |
| DP-015 | OrdenCompra mezcla cabecera/línea | PurchaseOrder + PurchaseOrderItem versionados por edición | Resuelta |
| DP-016 | RNF exige escritorio/JAR | UI web responsive y compatibilidad por navegadores/Playwright | Resuelta |
| DP-017 | DDD estricto vs convenciones Laravel | DDD pragmático: Actions/Domain selectivo/Eloquent directo | Resuelta - ADR-0001 |
| DP-018 | Motores de la fuente y de la aplicación | PostgreSQL en producción e integración. SQLite en la suite rápida | Resuelta - ADR-0002 |
| DP-019 | Excepción ambigua del usuario `admin` | Cuenta raíz protegida; sin excepción para pares/superiores | Resuelta - BR-052 |
| DP-020 | API exigida sin contrato | Se fija estrategia `/api/v1`. El contrato aprobado define listado, detalle de productos y registro de venta. | Resuelta - ADR-0003 y [OpenAPI](../03-design/api/openapi.yaml) |

## Estado de implementación

| Superficie | Funciones operativas | Alcance pendiente |
|---|---|---|
| Acceso y bitácora | RF-001 a RF-005. Inicio y cierre de sesión por rol, bloqueo y consulta de intentos | Aceptación operativa del aviso de fallos de auditoría |
| Clientes | RF-010 a RF-012, filtro del RF-013 y eliminación condicionada (RF-026/CU-12) | Reutilizar personas existentes en el alta e historial RF-044 |
| Empleados | Altas, edición, estados y credenciales RF-006 a RF-009. Búsqueda por nombre, teléfono, DNI o usuario (RF-013) y eliminación condicionada (RF-026/CU-08) | Aceptación del flujo con usuarios del negocio |
| Categorías | RF-014 a RF-016 y eliminación condicionada de categorías del RF-026 | Aceptación con datos del negocio |
| Productos | RF-017 a RF-025 y eliminación condicionada RF-026/CU-26. Stock inicial, evaluación de umbral y aplicación de variantes y precio en ventas | Selección de variantes y aplicación del precio en pedidos |
| Parámetros | RF-045. Consulta y guardado de valores, con aplicación del bloqueo en el inicio de sesión | Aplicar los parámetros de pedidos durante sus flujos |
| Inventario | RF-027 a RF-029 y ciclo de alertas RF-039. Ingresos, ajustes, salidas y reversiones de ventas e historial filtrable | Integrar movimientos de pedidos y medir rendimiento con el volumen objetivo |
| Ventas y pagos | RF-030 y RF-033. Cobro de contado, historial, detalle y precio por línea con persistencia PostgreSQL | Completar PDF de venta y el alcance de pedidos para RF-032, RF-042 y RF-048 |
| Pedidos, documentos y reportes | Esquema e integridad comercial comprobados en PostgreSQL | Flujos de pedidos, generación de documentos e informes |

El dashboard operativo muestra datos de clientes persistidos. Las resoluciones anteriores guían los siguientes RF y CU.

La [etapa 02](../06-aprendizaje/etapa-02/README.md) registra el avance inicial de autenticación. La [etapa 06](../06-aprendizaje/etapa-06/README.md) documenta la gestión de empleados y sus pruebas.

La [etapa 07](../06-aprendizaje/etapa-07/README.md) documenta el catálogo de productos y sus variantes.

La [etapa 08](../06-aprendizaje/etapa-08/README.md) documenta inventario y los datos de prueba persistidos.

RNF-004 dispone ahora del login y dashboard basados en Metis, con layouts Blade reutilizables, menú adaptable y pruebas en cuatro perfiles de navegador. La accesibilidad completa y los flujos de negocio siguen pendientes de aceptación.

Avance técnico verificado el 2026-12-03, sin declarar aceptado ningún RNF completo:

| RNF | Evidencia implementada en etapa 01 | Pendiente para aceptación |
|---|---|---|
| RNF-002 | Respuesta HTTP 200 de `/up` comprobada por Playwright | Disponibilidad, backups y restauración real |
| RNF-003 | Pruebas de hash, verificación, serialización y conservación de hashes; auditorías de dependencias sin avisos conocidos | Configurar Argon2id como predeterminado, login, permisos, bloqueo, cookies y auditoría de accesos |
| RNF-004 | Inicio local con recursos compilados en tres motores y perfil tablet | UI en español, flujos de negocio, accesibilidad y evaluación de usuarios |
| RNF-005 | Scripts ejecutables de calidad, configuración de análisis y refactor, métricas y pipeline preparado | CI remoto, arquitectura de módulos, logs operativos y pruebas conforme crezca el sistema |

Durante la etapa inicial quedaron pendientes RNF-001 y RNF-006. La evidencia de RNF-006 se actualizó en la [guía de la API](../03-design/api/README.md). Detalle histórico en [etapa 01](../06-aprendizaje/etapa-01/README.md).

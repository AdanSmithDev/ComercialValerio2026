# Persistencia Laravel

## Decisión

El esquema se define mediante migraciones Laravel y relaciones Eloquent. Microsoft SQL Server es la base objetivo de producción; SQLite en memoria es la suite rápida actual. No se ejecutará el script destructivo `DROP TABLE` del PDF ni se copiarán funciones, triggers o cascadas incompatibles con la auditoría.

La nomenclatura canónica es `snake_case`, tablas plurales, claves `id` y timestamps Laravel. Estados/tipos estables se representan con enums PHP respaldados por string y columnas explícitas.

## Tablas de identidad y acceso

| Tabla | Columnas esenciales | Reglas |
|---|---|---|
| `people` | nombres, apellidos, `dni`, teléfono, estado | DNI único de 8 dígitos; teléfono 6-15 dígitos; base compartida de usuario/cliente. |
| `users` | `person_id`, usuario, password, rol, último acceso, fallos, `locked_until` | Uno por persona; usuario único; rol `Administrator`/`Employee`; password Argon2id. |
| `customers` | `person_id`, dirección, `is_generic` | Uno por persona; un único Cliente Genérico sembrado; dirección obligatoria excepto decisión explícita para Genérico. |
| `access_logs` | `user_id` nullable, usuario intentado, fecha, resultado, IP/user-agent | Append-only; `user_id` nullable permite auditar usuarios inexistentes; sin update/delete/cascade. |

Una persona puede ser simultáneamente usuario y cliente si el DNI coincide; no se duplican datos personales.

## Catálogo e inventario

| Tabla | Columnas esenciales | Reglas |
|---|---|---|
| `categories` | nombre, descripción, estado | Nombre único; estados Active/Inactive. |
| `products` | categoría, tipo, unidad, nombre, descripción, precio estándar, mayorista, mínimo, precio mayorista, `for_order`, tipo pedido, stock base, umbral, estado, `ignore_threshold_until_zero`, `lock_version` | Tipo inmutable; estados Active/InactiveManual/InactiveThreshold; decimales no negativos. |
| `product_sizes` | producto, talla, stock, estado, `lock_version` | Producto+talla únicos; solo Vestimenta. |
| `product_presentations` | producto, cantidad base, precio, estado | Producto+cantidad únicos; solo Fraccionable. |
| `inventory_movements` | producto, talla/presentación opcional, tipo, unidades, cantidad base, motivo, usuario, transacción opcional, fecha | Append-only; tipo Entry/Exit/Adjustment/Cancellation; snapshots de unidad/variante. |
| `stock_alerts` | producto, stock, umbral, fecha, procesada por/fecha | Máximo una alerta pendiente por producto; historial conservado. |

`products.stock_base` es la fuente de verdad para Unidad fija y Fraccionable. Para Vestimenta, el total se calcula desde `product_sizes`; no se duplica como stock editable.

## Transacciones comerciales

| Tabla | Columnas esenciales | Reglas |
|---|---|---|
| `transactions` | tipo, estado, cliente, empleado, fecha, bruto, descuento, cargo, impuesto, neto, observación, motivo cancelación, `lock_version` | Tipo Sale/Order; montos snapshot; impuesto fijo 0 mientras sea informativo. |
| `sales` | `transaction_id` | Exactamente uno para transacción Sale. |
| `orders` | `transaction_id`, dirección, tipo, vale gas, entrega, empleado entrega | Domicilio/Especial; estado vive en transacción. |
| `transaction_items` | transacción, producto, talla/presentación nullable, `product_name`, `variant_label`, unidad, unidades, cantidad presentación, cantidad base, precio, subtotal | Snapshot histórico completo; una sola variante compatible por línea. |
| `payment_methods` | nombre, categoría, activo | Semillas: Efectivo, Yape, Tarjeta, Transferencia. |
| `transaction_payments` | transacción, método, monto | Monto positivo; método único por transacción; suma exacta al total cuando corresponde. |
| `purchase_orders` | pedido, cliente, versión, generado en | Una cabecera vigente por pedido, versionada al editar. |
| `purchase_order_items` | orden, snapshots de producto/variante/cantidad/precio | Reproduce el pedido de esa versión. |

`transactions.type` y la existencia de `sales`/`orders` deben concordar. La Action crea ambas filas en una sola transacción.

## Documentos, reportes y parámetros

| Tabla | Columnas esenciales | Reglas |
|---|---|---|
| `transaction_documents` | transacción, tipo, disk, path, sha256, bytes, generado en | Un comprobante vigente por transacción final; archivo privado. |
| `purchase_order_documents` | orden, disk, path, sha256, bytes, generado en | Documento inmutable por versión de orden. |
| `reports` | tipo, usuario, desde/hasta, filtros JSON, disk/path/hash/bytes, fecha | Diario/Mensual/Rotation; rango válido. |
| `system_parameters` | clave, valor string, tipo, descripción, límites, usuario/fecha actualización | Claves presembradas; valor tipado/validado; no crear/renombrar/eliminar desde UI. |

Parámetros iniciales mínimos:

- `LOGIN_MAX_ATTEMPTS` integer = 3.
- `LOGIN_LOCK_MINUTES` integer = 5.
- `DELIVERY_FEE` decimal ≥ 0.
- `GAS_VOUCHER_DISCOUNT` decimal ≥ 0.
- `SPECIAL_ORDER_MIN_YARNS` integer > 0.

Los archivos binarios no se guardan en columnas `VARBINARY(MAX)` por defecto: se almacenan en un disk privado de Laravel y la base conserva ubicación, hash y tamaño. Cambiar a blob requiere ADR.

## Integridad y concurrencia

- Migraciones crean FKs restrictivas. No hay `cascadeOnDelete` desde usuario, producto o transacción hacia auditoría/movimientos históricos.
- Solo se permite hard delete cuando una consulta de dependencias dentro de la misma transacción confirma ausencia total.
- Stock se bloquea con `lockForUpdate` y se modifica dentro de `DB::transaction`.
- Las líneas se bloquean siempre por ID ascendente para reducir deadlocks.
- `lock_version` permite detectar ediciones concurrentes de productos/transacciones.
- Índices: búsqueda de personas, producto(categoría/tipo/estado/nombre), transacción(fecha/estado/cliente/empleado), movimientos(fecha/tipo/producto/empleado), bitácora(fecha/usuario/resultado) y alertas(producto/procesada).
- Unicidad/constraints se valida tanto en Form Request/Action como en la base para resistir concurrencia.

## Compatibilidad SQLite y SQL Server

- Las migraciones no usan SQL específico salvo una migración aislada y documentada.
- La suite rápida usa SQLite `:memory:` según `phpunit.xml`.
- CI/pre-release debe ejecutar migraciones y casos críticos contra SQL Server: locks de stock, decimales, collations, índices, FKs, JSON y concurrencia.
- Búsquedas funcionales son case/accent insensitive. La collation de SQL Server debe configurarse acorde; SQLite requiere pruebas explícitas porque su comportamiento difiere.
- Dinero usa `decimal`, nunca `float`; cantidades base usan precisión suficiente para fracciones.

## Datos semilla obligatorios

- Cuenta administrativa raíz y roles.
- Cliente Genérico.
- Métodos de pago iniciales.
- Parámetros anteriores.
- Estados/tipos se expresan en enums, no en filas de una tabla genérica.

## Trazabilidad de correcciones

- Presentación y snapshots resuelven DP-009.
- Bitácora nullable/append-only y FKs restrictivas resuelven DP-010.
- Cabecera/detalle de orden reemplaza la tabla ambigua del PDF.
- Estados explícitos resuelven la precedencia del umbral.
- Impuesto cero y documento informativo eliminan la inconsistencia fiscal.

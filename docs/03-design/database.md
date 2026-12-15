# Persistencia Laravel

## Decisión

Las migraciones Laravel definen el esquema operativo. PostgreSQL 16 es el motor de producción, integración y desarrollo con datos persistidos. SQLite en memoria ejecuta la suite rápida. [ADR-0002](../04-engineering/adr/0002-database-environments.md).

Las tablas operativas usan nombres plurales en `snake_case`. Ventas y pedidos comparten la clave primaria de su transacción. Los estados y tipos tienen valores estables en columnas de texto verificadas por la base. Las tablas `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `migrations`, `password_reset_tokens` y `sessions` sirven a Laravel.

## Auditoría del esquema anterior

La base local tenía 40 tablas en `public`. Quince pertenecían a Laravel. Las otras 25 estaban vacías y traían un diseño distinto, con entidades duplicadas como `persona` y `people`, una orden que mezclaba cabecera y detalle y almacenamiento de PDF en la base. La migración de PostgreSQL mueve ese conjunto a `valerio_legacy` con sus índices, secuencias, claves y dos funciones. Comprueba su estructura, que las tablas estén vacías y que sus claves foráneas pertenezcan al mismo conjunto antes de moverlas. Laravel trabaja en `public`, donde hay 22 tablas de dominio y 8 de infraestructura.

## Diagrama de entidades

```mermaid
erDiagram
    PEOPLE |o--o| USERS : identidad
    PEOPLE ||--o| CUSTOMERS : identidad
    USERS |o--o{ ACCESS_LOGS : autentica
    USERS |o--o{ SYSTEM_PARAMETERS : actualiza
    CATEGORIES ||--o{ PRODUCTS : agrupa
    PRODUCTS ||--o{ PRODUCT_SIZES : tallas
    PRODUCTS ||--o{ PRODUCT_PRESENTATIONS : presentaciones
    PRODUCTS ||--o{ INVENTORY_MOVEMENTS : registra
    PRODUCTS ||--o{ STOCK_ALERTS : vigila
    PRODUCT_SIZES |o--o{ INVENTORY_MOVEMENTS : corresponde
    PRODUCT_PRESENTATIONS |o--o{ INVENTORY_MOVEMENTS : corresponde
    CUSTOMERS ||--o{ TRANSACTIONS : realiza
    USERS ||--o{ TRANSACTIONS : registra
    TRANSACTIONS ||--o| SALES : subtipo
    TRANSACTIONS ||--o| ORDERS : subtipo
    TRANSACTIONS ||--o{ TRANSACTION_ITEMS : detalla
    PRODUCTS ||--o{ TRANSACTION_ITEMS : identifica
    PRODUCT_SIZES |o--o{ TRANSACTION_ITEMS : corresponde
    PRODUCT_PRESENTATIONS |o--o{ TRANSACTION_ITEMS : corresponde
    TRANSACTIONS |o--o{ INVENTORY_MOVEMENTS : origina
    TRANSACTIONS ||--o{ TRANSACTION_PAYMENTS : cobra
    PAYMENT_METHODS ||--o{ TRANSACTION_PAYMENTS : clasifica
    TRANSACTIONS ||--o| TRANSACTION_DOCUMENTS : comprobante
    ORDERS ||--o{ PURCHASE_ORDERS : versiona
    PURCHASE_ORDERS ||--o{ PURCHASE_ORDER_ITEMS : congela
    PURCHASE_ORDERS ||--o| PURCHASE_ORDER_DOCUMENTS : PDF
    USERS ||--o{ REPORTS : genera
```

## Tablas de identidad y acceso

| Tabla | Columnas esenciales | Reglas |
|---|---|---|
| `people` | nombres, apellidos, `dni`, teléfono | DNI único de 8 dígitos, teléfono opcional de 6–15 dígitos. Base compartida de usuario y cliente. |
| `users` | `person_id`, usuario, password, rol, último acceso, fallos, `locked_until` | Uno por persona; usuario único; rol `Administrator`/`Employee`; password Argon2id. |
| `customers` | `person_id`, dirección, `is_generic` | Uno por persona; un único Cliente Genérico sembrado; dirección obligatoria excepto decisión explícita para Genérico. |
| `access_logs` | `user_id` nullable, usuario intentado, fecha, resultado, IP/user-agent | Append-only; `user_id` nullable permite auditar usuarios inexistentes; sin update/delete/cascade. |

Una persona puede estar vinculada a un usuario y un cliente. La activación se registra por separado en `users.is_active` y `customers.is_active`. `users.person_id` y `username` admiten NULL por compatibilidad con cuentas heredadas. El esquema permite reutilizar la persona y el flujo actual de alta de clientes necesita incorporarlo.

## Catálogo e inventario

| Tabla | Columnas esenciales | Reglas |
|---|---|---|
| `categories` | nombre, descripción, estado | Nombre único; estados Active/Inactive. |
| `products` | categoría, tipo, unidad, nombre, `name_key`, descripción, precio estándar, mayorista, mínimo, precio mayorista, `for_order`, tipo pedido, stock base, umbral, estado, `ignore_threshold_until_zero`, `lock_version` | Tipo inmutable, clave de nombre normalizada y única, estados Active/InactiveManual/InactiveThreshold y decimales no negativos. |
| `product_sizes` | producto, talla, stock, estado, `lock_version` | Producto+talla únicos; solo Vestimenta. |
| `product_presentations` | producto, cantidad base, precio, estado | Producto+cantidad únicos; solo Fraccionable. |
| `inventory_movements` | producto, talla/presentación opcional, tipo, unidades, cantidad base, motivo, usuario, transacción opcional, fecha | Append-only; tipo Entry/Exit/Adjustment/Cancellation; snapshots de unidad/variante. |
| `stock_alerts` | producto, stock, umbral, fecha, procesada por/fecha | Máximo una alerta pendiente por producto; historial conservado. |

`products.stock_base` es la fuente de verdad para `Fixed` y `Fractional`. `Fixed` exige existencias enteras. `Fractional` conserva cuatro decimales de unidad base. Para `Clothing`, la base exige stock directo cero y la disponibilidad suma `product_sizes.stock`, incluyendo tallas desactivadas. Las claves compuestas verifican la modalidad y que la talla o presentación corresponda al producto referenciado. Las fechas de movimientos y alertas usan UTC.

## Transacciones comerciales

| Tabla | Columnas esenciales | Reglas |
|---|---|---|
| `transactions` | tipo, estado, cliente, empleado, fecha de registro y finalización, identidad histórica del cliente, bruto, descuento, cargo, impuesto, neto, cancelación, `lock_version`, `submission_id` y `submission_hash` | Tipo `Sale` o `Order`, importes históricos e impuesto cero. `finalized_at` distingue un pedido registrado de uno entregado para los reportes. La clave de envío por empleado evita duplicados al reintentar una venta. |
| `sales` | `transaction_id` | Exactamente uno para transacción Sale. |
| `orders` | `transaction_id`, dirección, tipo, vale gas, entrega, empleado entrega | Domicilio/Especial; estado vive en transacción. |
| `transaction_items` | transacción, producto, talla/presentación nullable, `product_name`, `variant_label`, unidad, unidades, cantidad presentación, cantidad base, precio, subtotal | Snapshot histórico completo; una sola variante compatible por línea. |
| `payment_methods` | nombre, categoría, activo | Semillas: Efectivo, Yape, Tarjeta, Transferencia. |
| `transaction_payments` | transacción, método, monto | Monto positivo; método único por transacción; suma exacta al total cuando corresponde. |
| `purchase_orders` | pedido, cliente, versión, datos históricos del cliente, dirección, totales y fecha | La versión mayor es la vigente. Cada cabecera y su detalle son de solo inserción. |
| `purchase_order_items` | orden, snapshots de producto/variante/cantidad/precio | Reproduce el pedido de esa versión. |

La clave compuesta y el discriminador impiden asociar un subtipo incorrecto a la transacción. La Action debe guardar la cabecera, su subtipo y los ítems en una sola transacción. El movimiento referencia la transacción para que el historial sobreviva al reemplazo de líneas editables de un pedido. Los triggers `transactions_protect_closed_header` y `commercial_closed_items` conservan los datos históricos de la cabecera y rechazan la modificación y eliminación de líneas de transacciones cerradas. El detalle de un pedido en proceso se puede editar en la misma transacción que recalcula sus importes.

## Documentos, reportes y parámetros

| Tabla | Columnas esenciales | Reglas |
|---|---|---|
| `transaction_documents` | transacción, tipo, disk, path, sha256, bytes, generado en | Un comprobante vigente por transacción final; archivo privado. |
| `purchase_order_documents` | orden, disk, path, sha256, bytes, generado en | Un PDF por versión. El job conserva el archivo disponible y su huella al reintentar. |
| `reports` | tipo, usuario, desde/hasta, filtros JSON, disk/path/hash/bytes, fecha | Diario/Mensual/Rotation; rango válido. |
| `system_parameters` | clave, valor string, usuario y fecha de actualización | Laravel define los tipos, límites y etiquetas para las claves presembradas. La interfaz solo permite ajustar sus valores. |

Parámetros iniciales mínimos:

- `LOGIN_MAX_ATTEMPTS` integer = 3.
- `LOGIN_LOCK_MINUTES` integer = 5.
- `DELIVERY_FEE` decimal ≥ 0.
- `GAS_VOUCHER_DISCOUNT` decimal ≥ 0.
- `SPECIAL_ORDER_MIN_YARNS` integer > 0.

Los archivos se guardan en un disco privado de Laravel. Un documento o reporte `Available` exige ubicación, hash, tamaño positivo y fecha de generación. Los estados `Pending`, `Processing` y `Failed` permiten reintentos sin duplicar el comprobante ni el PDF de una versión.

## Integridad y concurrencia

- Migraciones crean FKs restrictivas. No hay `cascadeOnDelete` desde usuario, producto o transacción hacia auditoría/movimientos históricos.
- Solo se permite hard delete cuando una consulta de dependencias dentro de la misma transacción confirma ausencia total.
- Al implementar los casos de uso, bloquear la transacción y el stock afectado con `lockForUpdate` dentro de `DB::transaction`, en orden ascendente de ID. Comparar y aumentar `lock_version` al escribir para detectar ediciones obsoletas.
- La base valida claves, variantes, cantidades, importes de una fila, estados compatibles, bitácoras inalterables y una alerta pendiente por producto. PostgreSQL comprueba al confirmar el subtipo comercial, la suma de líneas y pagos, el cliente identificado y el repartidor en pedidos entregados. El registro de un comprobante exige una transacción finalizada. Las Actions conservan el cálculo de precios, las variantes mínimas y la reserva o reversión exacta de existencias.
- BR-029 y BR-047 dejan un caso límite para la entrega. Un vale igual al subtotal con cargo cero deja el neto en cero. El trigger de cierre exige por lo menos un pago positivo que cuadre con el neto, por lo que rechaza la entrega en ese caso. Laravel debe mostrar la validación antes de intentar el cierre. Cualquier excepción requiere una decisión de negocio.
- Los índices cubren fecha, usuario y resultado de bitácora, filtros de catálogo, historial de transacciones, movimientos por producto, empleado o tipo, fecha de finalización y cola de documentos. Los movimientos de variantes se buscan por producto y por talla o presentación. PostgreSQL indexa el orden del listado de alertas, con las pendientes primero y las más recientes arriba dentro de cada grupo. Las búsquedas que contienen texto requieren validar planes y collation con datos representativos.

## Compatibilidad por motor

- Las reglas de fila usan `CHECK` en PostgreSQL. SQLite simula las reglas de fila con triggers de inserción y actualización porque no admite agregar el `CHECK` con `ALTER TABLE`. La integridad comercial entre tablas usa triggers diferibles de PostgreSQL y se prueba en ese motor.
- Una reconstrucción de tabla en SQLite debe preservar los triggers e índices filtrados. La cuenta de ejecución de PostgreSQL recibe permisos DML sobre las tablas requeridas. El dueño de las tablas aplica migraciones.
- La migración de alineación PostgreSQL comprueba las secuencias ascendentes de claves primarias en `public` y avanza las que quedaron detrás de IDs insertados explícitamente. Bloquea las escrituras de cada tabla afectada mientras calcula el valor nuevo. En una futura importación con claves explícitas, volver a comprobar las secuencias antes de habilitar las escrituras. [Reinicio transaccional de secuencias](https://www.postgresql.org/docs/16/sql-altersequence.html).
- La suite rápida usa SQLite `:memory:` según `phpunit.xml`.
- CI ejecuta la suite PostgreSQL. Antes de publicar cambios que afecten consultas o concurrencia, comprobar también los planes, la collation, los decimales y los bloqueos con datos representativos.
- El requisito de búsqueda insensible a mayúsculas y acentos requiere pruebas con la collation productiva y en los flujos que buscan por nombre o teléfono.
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

Las tablas y restricciones de inventario, ventas, pedidos, pagos, documentos y reportes dejan preparada la persistencia de sus RF. La aceptación funcional requiere las Actions, las pantallas y las pruebas AT correspondientes.

## Verificación del 5 de diciembre de 2026

- PostgreSQL 16.12. Respaldo restaurado y migrado en una base aislada. En la base local se verificaron 30 migraciones, 32 claves foráneas y 40 restricciones `CHECK`. Se cotejaron los datos operativos previos y la identidad de las 25 tablas y 2 funciones trasladadas.
- SQL Server 2022 Express. Migraciones desde el esquema inicial, con dos cuentas de prueba sin usuario ni persona asignada. En PostgreSQL y SQL Server se comprobaron los rechazos de filas incompatibles y, con dos conexiones, que una edición concurrente de stock espere el bloqueo.
- SQLite. 71 pruebas Pest, 366 aserciones, 93,6 % de cobertura de código y 100 % de cobertura de tipos en `app/`.

# Modelo de dominio

## Áreas funcionales

| Área | Responsabilidad | Entidades principales |
|---|---|---|
| Identidad y acceso | Personas internas, roles, credenciales, bloqueo y auditoría | Persona, Empleado, Rol, BitacoraLogin |
| Clientes | Identificación, dirección, estado e historial comercial | Persona, Cliente, Transaccion |
| Catálogo | Clasificación y modalidades vendibles | Categoria, Producto, TipoProducto, TallaStock, Presentacion, Estado |
| Inventario | Existencias, kardex y alertas | Producto, TallaStock, MovimientoInventario, TipoMovimiento, AlertaStock |
| Transacciones | Ventas, pedidos, detalle, pagos y estados | Transaccion, Venta, Pedido, DetalleTransaccion, PagoTransaccion, MetodoPago |
| Documentos | Evidencia PDF de transacciones y pedidos | Comprobante, OrdenCompra, OrdenCompraPdf, Reporte |
| Configuración | Valores operativos editables | ParametroSistema |

## Entidades de la fuente

| ID | Entidad | Responsabilidad e invariantes |
|---|---|---|
| EN-01 | AlertaStock | Registra producto, stock, umbral, fecha y procesamiento cuando cae bajo mínimo. |
| EN-02 | BitacoraLogin | Intento de acceso exitoso/fallido con empleado y fecha; debe ser inalterable. |
| EN-03 | BaseEntity | Identificador y comportamiento común del diseño de clases; no es tabla. |
| EN-04 | Categoria | Nombre único, descripción y estado; agrupa productos. |
| EN-05 | Cliente | Especialización de Persona con dirección obligatoria. |
| EN-06 | Comprobante | PDF único asociado a una transacción final y fecha de emisión. |
| EN-07 | DetalleTransaccion | Línea con producto, talla opcional, cantidad, precio histórico y subtotal. |
| EN-08 | Empleado | Especialización de Persona con usuario, hash, rol, acceso, fallos y bloqueo. |
| EN-09 | Estado | Concepto legado del PDF. En Laravel se normaliza en enums PHP respaldados y columnas de estado; no existe una tabla genérica. |
| EN-10 | MetodoPago | Medio de pago único por nombre. |
| EN-11 | MovimientoInventario | Kardex de entrada/salida/ajuste/cancelación con cantidad, fecha, motivo y empleado. |
| EN-12 | OrdenCompra | Líneas de productos ligadas a un pedido, cliente y fecha de cumplimiento. |
| EN-13 | OrdenCompraPdf | PDF único de la orden ligada a un pedido. |
| EN-14 | PagoTransaccion | Monto positivo por método dentro de una transacción. |
| EN-15 | ParametroSistema | Clave/valor preexistente, descripción, fecha y empleado que actualizó. |
| EN-16 | Pedido | Especialización de Transaccion con dirección, tipo Domicilio/Especial, vale, entrega y repartidor. |
| EN-17 | Persona | Nombres, apellidos, DNI único, teléfono, fecha y estado compartidos. |
| EN-18 | Presentacion | Cantidad única por producto, precio y estado para fraccionables. |
| EN-19 | Producto | Nombre único, categoría, modalidad, unidad, precios, stock, umbral, banderas y estado. |
| EN-20 | Reporte | PDF generado con tipo, rango, filtros, fecha y empleado. |
| EN-21 | Rol | Nombre y nivel de jerarquía únicos. |
| EN-22 | TallaStock | Talla única por producto, stock no negativo y estado. |
| EN-23 | TipoMovimiento | Catálogo de Entrada, Salida, Ajuste y Cancelación. |
| EN-24 | TipoProducto | Catálogo de Unidad fija, Vestimenta y Fraccionable. |
| EN-25 | Transaccion | Raíz comercial con fecha, estado, totales, cliente, empleado, detalle y pagos. |
| EN-26 | Venta | Especialización de Transaccion sin campos adicionales. |

## Relaciones principales

```mermaid
erDiagram
    PERSONA ||--o| CLIENTE : especializa
    PERSONA ||--o| EMPLEADO : especializa
    ROL ||--o{ EMPLEADO : asigna
    EMPLEADO ||--o{ BITACORA_LOGIN : genera
    CATEGORIA ||--o{ PRODUCTO : clasifica
    TIPO_PRODUCTO ||--o{ PRODUCTO : tipifica
    PRODUCTO ||--o{ TALLA_STOCK : posee
    PRODUCTO ||--o{ PRESENTACION : posee
    PRODUCTO ||--o{ ALERTA_STOCK : alerta
    PRODUCTO ||--o{ MOVIMIENTO_INVENTARIO : mueve
    EMPLEADO ||--o{ MOVIMIENTO_INVENTARIO : registra
    TRANSACCION ||--o| VENTA : especializa
    TRANSACCION ||--o| PEDIDO : especializa
    CLIENTE ||--o{ TRANSACCION : realiza
    EMPLEADO ||--o{ TRANSACCION : registra
    TRANSACCION ||--|{ DETALLE_TRANSACCION : contiene
    PRODUCTO ||--o{ DETALLE_TRANSACCION : vendido
    TALLA_STOCK ||--o{ DETALLE_TRANSACCION : variante
    TRANSACCION ||--o{ PAGO_TRANSACCION : recibe
    METODO_PAGO ||--o{ PAGO_TRANSACCION : usa
    TRANSACCION ||--o| COMPROBANTE : documenta
    PEDIDO ||--|{ ORDEN_COMPRA : detalla
    PEDIDO ||--o| ORDEN_COMPRA_PDF : documenta
    EMPLEADO ||--o{ REPORTE : genera
    EMPLEADO ||--o{ PARAMETRO_SISTEMA : actualiza
```

## Agregados y límites transaccionales propuestos por la fuente

### Producto

Raíz: `Producto`. Incluye `TallaStock` o `Presentacion` según modalidad y coordina `AlertaStock`. El stock solo cambia por operaciones de inventario/transacción que también producen `MovimientoInventario`.

### Transacción

Raíz: `Transaccion`, especializada exactamente como `Venta` o `Pedido`. Controla detalle, pagos, estado y comprobante. La persistencia de la raíz, las líneas, pagos, reservas/movimientos y documentos debe ser atómica.

### Persona

`Persona` contiene identidad compartida y se especializa como Cliente o Empleado. El modelo SQL permite técnicamente ambas especializaciones para una misma persona; el PDF no aclara si está permitido.

## Valores de estado esperados

- Persona/Categoría/Producto/variantes: Activo, Inactivo; Producto añade Inactivo por umbral como estado conceptual.
- Transacción: En Proceso, Completada, Entregada, Cancelada según subtipo.
- Alerta: Pendiente o Procesada mediante la bandera `procesada`.
- Tipo de pedido: Domicilio o Especial.

## Decisiones de dominio normalizadas

1. `DetalleTransaccion` referencia opcionalmente `TallaStock` o `Presentacion` y conserva instantáneas de producto, variante, unidad, cantidad base y precio. Los datos históricos no dependen del maestro mutable.
2. Para fraccionables, `quantity` representa el número entero de presentaciones; `presentation_quantity` conserva su equivalencia y `base_quantity = quantity × presentation_quantity`.
3. Orden de compra se modela como `PurchaseOrder` (cabecera única por Pedido) y `PurchaseOrderItem` (líneas). El nombre se conserva por trazabilidad, aunque no representa una compra a proveedor.
4. Producto usa estados explícitos `Active`, `InactiveManual` e `InactiveThreshold`. La desactivación manual prevalece y una reposición solo reactiva `InactiveThreshold`.
5. Bitácora es append-only. Empleado relacionado se desactiva y no se elimina físicamente; no existe cascada de borrado hacia auditoría.
6. Comprobante es informativo y registra impuesto cero. La facturación fiscal queda fuera de alcance.
7. Los estados, roles, tipos de producto/movimiento/pedido se implementarán como enums PHP respaldados y columnas string estables; no se requiere una tabla genérica `Estado`.
8. Eloquent Models son modelos de persistencia y participan en el dominio Laravel. Value Objects/servicios de dominio se reservan para dinero, cantidades, precios, stock y transiciones complejas.

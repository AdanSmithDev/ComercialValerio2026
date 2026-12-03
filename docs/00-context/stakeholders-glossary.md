# Actores, interesados y glosario

## Actores del sistema

| Actor | Representación | Responsabilidades especificadas |
|---|---|---|
| Administrador | Lindaura, propietaria y administradora | Configurar parámetros; gestionar empleados, categorías y productos; ajustar y auditar inventario; consultar bitácora; generar reportes; ejecutar operaciones restringidas. |
| Empleado | Personal de ventas | Registrar ventas y pedidos; mantener clientes; emitir documentos; cancelar transacciones con motivo; entregar pedidos; ingresar stock y consultar disponibilidad. |
| Cliente | Persona atendida, no usuaria autenticada | Aporta datos para pedidos o historial, recibe productos y opcionalmente comprobantes por WhatsApp. Puede usarse un Cliente Genérico solo en ventas. |

## Interesados del proyecto

- Gerencia/propietaria: responsable del control global y de las decisiones.
- Área operacional: selección de proveedores, stock y registro de ingresos/salidas según el organigrama; solo stock e inventario están especificados en requisitos.
- Área comercial: caja, ventas por categoría y distribución a domicilio.
- Área de finanzas: contabilidad, tesorería y planeación; figura en el organigrama, pero no tiene módulos funcionales definidos.
- Equipo de proyecto: coordinador, analista, desarrollador y diseñador de base de datos.

## Glosario del dominio

| Término | Significado operativo |
|---|---|
| Transacción | Abstracción común a Venta y Pedido; contiene cliente, empleado, estado, totales, detalle y pagos. |
| Venta | Transacción al contado que termina Completada o Cancelada y descuenta stock al confirmarse. |
| Pedido a domicilio | Transacción diferida que reserva/descuenta stock al registrarse y termina Entregada o Cancelada. |
| Pedido especial | Pedido exclusivo de ovillos de hilo; no descuenta stock al registrarse y lo valida/descuenta al entregar. |
| Orden de compra | Documento asociado a un pedido con datos del cliente y detalle. En el PDF es un documento operativo del pedido, no una compra a proveedor. |
| Comprobante informativo | PDF de una venta completada o pedido entregado; no se define como comprobante fiscal. |
| Producto de unidad fija | Artículo vendido en unidades indivisibles con precio y stock directos. |
| Vestimenta | Producto cuyo stock se controla por talla y cuyo stock global es la suma de tallas. |
| Fraccionable | Producto vendido en presentaciones predefinidas; el stock se conserva en unidad base. |
| Presentación | Cantidad estándar y precio disponibles para un producto fraccionable. |
| TallaStock | Variante de vestimenta con talla, estado y cantidad disponible. |
| Reserva de stock | Descuento realizado al registrar un pedido a domicilio, reversible si se cancela. |
| Movimiento de inventario | Registro de Entrada, Salida, Ajuste o Cancelación con cantidad, fecha y empleado; Ajuste/Cancelación incluyen motivo cuando corresponde. |
| Umbral | Existencia mínima configurada para activar alertas y disponibilidad automática. |
| Ignorar umbral hasta cero | Excepción manual que mantiene vendible un producto bajo umbral hasta agotar existencias. |
| Precio mayorista | Precio automático por línea cuando el producto está habilitado y la cantidad alcanza el mínimo. |
| Cliente Genérico | Cliente predeterminado permitido en ventas cuando no se identifica a una persona; no se permite en pedidos. |
| Vale de gas | Bandera de pedido que interviene en descuento/cálculo según parámetros; el PDF no define su fórmula exacta. |
| Cargo de reparto | Importe configurable aplicado a pedidos a domicilio; el PDF no fija valor ni fórmula adicional. |
| Bitácora de accesos | Registro automático, inalterable y consultable de intentos exitosos y fallidos de autenticación. |
| Estado final | Completada para Venta y Entregada para Pedido; habilita comprobante. Cancelada es un cierre por anulación. |

## Convenciones de la documentación

- `RF-nnn`: requisito funcional.
- `RNF-nnn`: requisito no funcional.
- `CU-nn`: caso de uso.
- `BR-nnn`: regla de negocio derivada y normalizada desde el PDF.
- `AT-RF-nnn` / `AT-RNF-nnn`: prueba de aceptación derivada.
- Una contradicción de la fuente se registra y resuelve en trazabilidad/ADR. La resolución canónica prevalece sobre la variante original.

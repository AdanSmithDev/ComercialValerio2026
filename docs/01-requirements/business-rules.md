# Reglas de negocio y validaciones

## Identidad, acceso y permisos

- **BR-001.** Solo existen los roles Administrador y Empleado; el Administrador posee mayor jerarquía.
- **BR-002.** Un usuario inactivo o bloqueado no puede iniciar sesión.
- **BR-003.** Los máximos de intentos y minutos de bloqueo son parámetros modificables en ejecución; valores iniciales 3 y 5.
- **BR-004.** Todo intento de acceso se registra, incluso si falla; la autenticación no se bloquea si falla solo el registro, pero se alerta al Administrador.
- **BR-005.** La bitácora no se edita ni elimina por ningún usuario.
- **BR-006.** Las contraseñas se muestran en claro una sola vez al crearse/restablecerse y solo se persisten con Argon2id.
- **BR-007.** Un Administrador no edita ni desactiva su propia cuenta ni una cuenta de jerarquía igual o superior. La cuenta administrativa raíz queda protegida conforme a BR-052 y no concede excepciones sobre otros usuarios.

## Personas y catálogos

- **BR-008.** DNI tiene exactamente 8 dígitos y es único entre todas las personas; teléfono, si existe, contiene 6 a 15 dígitos.
- **BR-009.** Cliente requiere nombres, apellidos, DNI y dirección; Empleado requiere nombres, apellidos, DNI y teléfono según RF-006.
- **BR-010.** Cliente o empleado desactivado conserva todas sus relaciones históricas.
- **BR-011.** Nombres de categoría y producto son obligatorios y únicos.
- **BR-012.** Entidades con dependencias se desactivan, no se eliminan. La eliminación definitiva es solo para Administrador, previa verificación y dentro de una transacción atómica.
- **BR-013.** Desactivar una categoría desactiva todos sus productos. Reactivarla ofrece reactivar productos, pero no lo hace obligatoriamente.
- **BR-014.** Reactivar un producto reactiva automáticamente su categoría si estaba inactiva; tallas/presentaciones se reactivan manualmente.

## Productos e inventario

- **BR-015.** La modalidad de un producto es inmutable después del registro: Unidad fija, Vestimenta o Fraccionable.
- **BR-016.** Unidad fija mantiene precio y stock directos; no tiene tallas ni presentaciones.
- **BR-017.** Vestimenta mantiene al menos una talla única; su stock global es la suma del stock por talla.
- **BR-018.** Fraccionable mantiene al menos una presentación única por cantidad; el stock se almacena en unidad base y los movimientos usan múltiplos enteros de presentaciones.
- **BR-019.** Stock, umbral y cantidades nunca son negativos. Entradas y líneas transaccionales deben ser mayores que cero.
- **BR-020.** Ajustar stock requiere Administrador, motivo y existencias suficientes.
- **BR-021.** Toda variación de stock crea un movimiento trazable con producto, cantidad, tipo, fecha y empleado; Ajuste/Cancelación conservan motivo.
- **BR-022.** Si el stock global cae por debajo del umbral, el producto pasa a Inactivo por umbral y deja de ser seleccionable.
- **BR-023.** Si se repone hasta el umbral, el producto se reactiva y la alerta se procesa automáticamente.
- **BR-024.** Procesar una alerta manualmente habilita venta bajo umbral hasta llegar a cero; en cero se restablece la regla normal.

## Precios y pagos

- **BR-025.** Precio mayorista requiere bandera activa, mínimo positivo y precio mayorista menor que el estándar.
- **BR-026.** En ventas y pedidos a domicilio, cada línea usa mayorista si su cantidad alcanza el mínimo; el usuario no puede editar el precio calculado.
- **BR-027.** Pedido Especial usa precio mayorista por su regla propia y queda excluido del cálculo automático de RF-048.
- **BR-028.** Una venta puede combinar métodos de pago, pero su suma debe ser exactamente igual al total.
- **BR-029.** La entrega de un pedido registra uno o más pagos cuya suma debe igualar el total, según CU-38.
- **BR-030.** Cliente Genérico se permite en venta y se prohíbe en todo pedido.

## Estados de transacción y stock

- **BR-031.** Venta nueva termina Completada y descuenta stock inmediatamente.
- **BR-032.** Venta Completada puede cancelarse una sola vez, con motivo; la cancelación revierte exactamente todas las salidas.
- **BR-033.** Pedido a domicilio se registra En proceso y reserva/descuenta stock; al editar libera la reserva anterior y aplica la nueva atómicamente.
- **BR-034.** Pedido Especial se registra En proceso sin reservar stock; la entrega valida y descuenta, y la cancelación no mueve inventario.
- **BR-035.** Solo pedidos En proceso se editan, entregan o cancelan; Entregado y Cancelado son estados terminales.
- **BR-036.** Un comprobante se genera para Venta Completada o Pedido Entregado. Una orden de compra se genera al registrar el pedido y se sincroniza al editarlo.
- **BR-037.** Enviar PDF por WhatsApp requiere confirmación y teléfono válido; Cliente Genérico nunca recibe envío.

## Reportes y parámetros

- **BR-038.** Reportes operativos cuentan ventas Completadas y pedidos Entregados; excluyen transacciones canceladas y pedidos aún En proceso.
- **BR-039.** Reporte de rotación suma unidades vendidas o entregadas dentro del rango y ordena de mayor a menor.
- **BR-040.** Solo Administrador genera reportes y modifica parámetros.
- **BR-041.** Los parámetros existentes pueden cambiar de valor, pero no crearse, renombrarse ni eliminarse desde el sistema.

## Resoluciones normalizadas

- **BR-042. Permisos de clientes.** Administrador y Empleado pueden crear, editar, desactivar/reactivar y consultar clientes. Solo Administrador puede eliminarlos definitivamente, siempre sin dependencias.
- **BR-043. Permisos de productos.** Ambos roles consultan productos y disponibilidad. Solo Administrador crea, edita, activa/desactiva o elimina categorías, productos, tallas y presentaciones.
- **BR-044. Permisos de inventario.** Ambos roles ingresan stock. Solo Administrador ajusta stock y consulta el historial completo de movimientos.
- **BR-045. Métodos de pago iniciales.** El catálogo comienza con Efectivo, Yape, Tarjeta y Transferencia. «Medios digitales» es una categoría de reporte, no un método persistido. El Administrador podrá activar/desactivar métodos mediante datos semilla/mantenimiento futuro, no crearlos desde parámetros generales.
- **BR-046. Cargo de reparto.** `DELIVERY_FEE` es un monto fijo no negativo agregado una vez al pedido a domicilio. Pedido Especial no aplica cargo salvo requisito posterior.
- **BR-047. Vale de gas.** `GAS_VOUCHER_DISCOUNT` es un descuento fijo no negativo aplicado una vez cuando `usaValeGas=true`; nunca puede exceder el subtotal y se registra como descuento histórico.
- **BR-048. Impuestos.** Los documentos son informativos y no fiscales; el impuesto es cero y no se muestra como cobro separado. Facturación/impuestos requieren un alcance nuevo.
- **BR-049. Fraccionables históricos.** En detalle se guarda el número entero de presentaciones, la cantidad de la presentación, la cantidad total en unidad base, etiqueta de variante y precio aplicado. Subtotal = número de presentaciones × precio histórico de la presentación.
- **BR-050. Auditoría de empleado.** Un empleado con bitácora, transacciones, movimientos o reportes nunca se elimina físicamente; se desactiva. La bitácora es append-only y no usa borrado en cascada.
- **BR-051. Prioridad de estados de producto.** La desactivación manual prevalece sobre umbral. Reponer stock no reactiva un producto desactivado manualmente; solo reactiva el estado Inactivo por umbral.
- **BR-052. Cuenta administrativa raíz.** La cuenta inicial no se puede desactivar, eliminar ni degradar desde la aplicación. No existe excepción para editar/desactivar otros usuarios de jerarquía igual o superior.

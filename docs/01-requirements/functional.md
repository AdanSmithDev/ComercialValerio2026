# Requisitos funcionales

Esta es la lista funcional normalizada desde los cuadros RF-001 a RF-048. Todos son de tipo «Necesario». La prioridad y criticidad conservan el cuadro individual de cada RF, que prevalece sobre la tabla de trazabilidad inconsistente del PDF.

## Acceso y auditoría

| ID | Requisito | Criticidad / prioridad | Aceptación esencial | CU |
|---|---|---|---|---|
| RF-001 | Inicio de sesión - Administrador | Sí / Media | Solo credenciales válidas dan acceso con permisos de administrador y confirmación visible. | CU-01 |
| RF-002 | Inicio de sesión - Empleado | Sí / Media | Solo credenciales válidas dan acceso; las funciones quedan restringidas al rol Empleado. | CU-01 |
| RF-003 | Bloqueo automático tras intentos fallidos | Sí / Alta | Al alcanzar `X` fallos se bloquea por `Y` minutos; un éxito previo reinicia el contador y cambios de `X/Y` aplican sin reinicio. | CU-01, CU-45 |
| RF-004 | Registro de eventos de acceso | Sí / Alta | Cada intento exitoso o fallido crea un evento único con fecha-hora, empleado y resultado; no puede editarse ni eliminarse. | CU-01, CU-03 |
| RF-005 | Consulta de bitácora de accesos | No / Media | Solo Administrador filtra por fechas, empleado y resultado; la consulta no altera datos. | CU-03 |

## Empleados y clientes

| ID | Requisito | Criticidad / prioridad | Aceptación esencial | CU |
|---|---|---|---|---|
| RF-006 | Registro de nuevo empleado | Sí / Alta | Crea empleado Activo con rol Empleado, usuario único autogenerado y clave provisional mostrada una vez y almacenada con hash. | CU-04 |
| RF-007 | Edición de empleado | Sí / Alta | Solo Administrador edita a usuarios de jerarquía inferior y conserva todas sus relaciones históricas. | CU-05 |
| RF-008 | Desactivación de empleado | Sí / Alta | Solo sobre jerarquía inferior; impide autenticación, conserva auditoría y una reactivación restituye permisos. | CU-06 |
| RF-009 | Actualización de usuario y contraseña | Sí / Alta | Solo Administrador; usuario único, clave mostrada una vez, almacenada con hash y utilizable en el siguiente acceso. | CU-07 |
| RF-010 | Registro de cliente | Sí / Alta | Nombres, apellidos, DNI y dirección obligatorios; DNI único; teléfono opcional normalizado; queda Activo y seleccionable. | CU-09 |
| RF-011 | Edición de cliente | No / Media | Carga datos, valida obligatorios, guarda cambios y conserva ventas/pedidos asociados. | CU-10 |
| RF-012 | Desactivación de cliente | No / Media | Deja de aparecer en nuevas ventas/pedidos, pero mantiene datos e historial; puede reactivarse. | CU-11 |
| RF-013 | Búsqueda de cliente o empleado | No / Media | Coincidencia parcial, sin distinguir mayúsculas, por nombre o teléfono; muestra al menos nombre, teléfono y DNI. | Cobertura parcial en CU-03/04/13 |

## Categorías y productos

| ID | Requisito | Criticidad / prioridad | Aceptación esencial | CU |
|---|---|---|---|---|
| RF-014 | Registro de categoría | Sí / Alta | Nombre obligatorio y único; crea categoría Activa y disponible para productos. | CU-14 |
| RF-015 | Edición de categoría | Sí / Alta | Carga y actualiza nombre/descripción sin permitir nombre vacío o duplicado. | CU-15 |
| RF-016 | Desactivación de categoría con cascada | No / Media | Desactiva categoría y todos sus productos; los oculta de ventas/pedidos; al reactivar pregunta si reactiva productos. | CU-16 |
| RF-017 | Registro de producto - Unidad fija | Sí / Alta | Nombre único, precio/stock/umbral no negativos; crea Activo, sin tallas/presentaciones, y registra stock inicial. | CU-19 |
| RF-018 | Registro de producto - Vestimenta | Sí / Alta | Requiere al menos una talla única; stock global igual a suma de tallas; ventas exigen talla. | CU-20 |
| RF-019 | Registro de producto - Fraccionable | Sí / Alta | Requiere presentaciones únicas con cantidad/precio positivos; sin precio ni stock directo por presentación en el producto. | CU-21 |
| RF-020 | Edición de unidad fija | Sí / Alta | Modifica metadatos, precio, umbral y banderas; no cambia modalidad ni stock desde este formulario. | CU-22 |
| RF-021 | Edición de vestimenta | Sí / Alta | Agrega tallas con stock cero o elimina solo tallas sin stock; conserva al menos una; no cambia modalidad. | CU-23 |
| RF-022 | Edición de fraccionable | Sí / Alta | Mantiene al menos una presentación activa, única y válida; no cambia modalidad ni stock. | CU-24 |
| RF-023 | Filtro por categoría y nombre | No / Media | Filtros combinables en tiempo real con coincidencia parcial; informa cuando no hay resultados. | CU-18 |
| RF-024 | Gestión por tipo y detalle | Sí / Alta | Lista Nombre/Categoría/Tipo/Estado; filtra tipo; detalle de vestimenta muestra talla/stock y fraccionable cantidad/precio, solo lectura. | CU-18 |
| RF-025 | Desactivación de producto y variantes | Sí / Alta | Solo Administrador; desactiva producto y tallas/presentaciones, conserva stock/historia y lo oculta de operaciones. | CU-25 |
| RF-026 | Eliminación definitiva sin dependencias | Sí / Alta | Solo Administrador y únicamente sin dependencias; informa impedimentos y ejecuta borrado atómico e irreversible. | CU-08, CU-12, CU-17, CU-26 |

## Inventario

| ID | Requisito | Criticidad / prioridad | Aceptación esencial | CU |
|---|---|---|---|---|
| RF-027 | Ingreso de stock | Sí / Alta | Cantidad entera positiva; talla obligatoria para vestimenta; presentación y multiplicador para fraccionable; registra Entrada y equivalencia exacta en unidad base. | CU-27 |
| RF-028 | Ajuste de stock | Sí / Alta | Solo Administrador; exige motivo y cantidad válida, nunca deja stock negativo y registra Ajuste con usuario. | CU-28 |
| RF-029 | Historial de inventario | No / Media | Combina tipo, categoría, producto, fechas y empleado; columnas y resultados exactos; filtros inválidos se rechazan. | CU-29 |
| RF-039 | Alerta automática por umbral | Sí / Alta | Bajo umbral desactiva y alerta; al reponer reactiva; procesar manualmente ignora umbral hasta stock cero; todo es auditable. | Sin CU propio; DlgAlertasStock |

## Ventas, pedidos y documentos

| ID | Requisito | Criticidad / prioridad | Aceptación esencial | CU |
|---|---|---|---|---|
| RF-030 | Registro de venta | Sí / Alta | Exige al menos un ítem, stock y pagos cuya suma iguale total; descuenta stock, registra salidas y crea venta Completada. | CU-30 |
| RF-031 | Generación y envío de comprobante | Sí / Media | Venta Completada o pedido Entregado produce PDF íntegro; WhatsApp solo con confirmación y teléfono válido. | CU-32 |
| RF-032 | Historial de ventas y pedidos | No / Media | Filtra por rango, categoría y producto; lista fecha, número, cliente, total y empleado del tipo consultado. | CU-41 |
| RF-033 | Cancelación de venta con reversión | Sí / Alta | Solo una vez, con motivo; cambia a Cancelada y devuelve exactamente el stock mediante movimientos de Cancelación. | CU-31 |
| RF-034 | Registro de pedido a domicilio | Sí / Alta | Cliente real y al menos un producto Para pedido; calcula totales, reserva stock, crea estado En proceso y orden PDF. | CU-34 |
| RF-035 | Edición de pedido en proceso | Sí / Alta | Mantiene cliente/estado, reemplaza detalle de forma atómica, reajusta reservas y sincroniza orden/totales. | CU-35 |
| RF-036 | Entrega de pedido | Sí / Alta | Solo En proceso; registra fecha y empleado, valida/descuenta stock de especiales, cierra orden y genera comprobante. | CU-38 |
| RF-037 | Pedido especial de ovillos | No / Media | Cliente real, solo ovillos mayoristas y total superior al mínimo; usa precio mayorista, no reserva stock y genera orden PDF. | CU-37 |
| RF-038 | Cancelación de pedido | Sí / Alta | Solo En proceso y con motivo; domicilio revierte reserva, especial no mueve stock; no admite doble cancelación. | CU-36 |
| RF-040 | Impresión de comprobante | No / Media | Solo estados finales; reproduce PDF original sin modificar datos ni estado. | CU-33 |
| RF-041 | Impresión de orden de compra | No / Media | Solo si existe orden; reproduce el documento registrado sin cambiar pedido ni inventario. | CU-39 |
| RF-042 | Detalle de transacción | Sí / Alta | Desde ventas/pedidos muestra cabecera, ítems, totales, pagos y vale de gas cuando aplique; siempre solo lectura. | CU-40 |

## Consultas, configuración y reportes

| ID | Requisito | Criticidad / prioridad | Aceptación esencial | CU |
|---|---|---|---|---|
| RF-043 | Reporte de productos con mayor rotación | No / Media | Por rango y Top N, ordena unidades e importe de mayor a menor; exportación reproduce la tabla. | CU-44 |
| RF-044 | Historial de transacciones por cliente | No / Media | Busca cliente por nombre/teléfono y lista cronológicamente ventas/pedidos con fecha, tipo, monto y estado. | CU-13 |
| RF-045 | Actualización de parámetros | Sí / Alta | Solo Administrador modifica valores preexistentes; no crea/renombra/elimina; valida y aplica sin reinicio. | CU-45 |
| RF-046 | Reporte diario | No / Media | Consolida ventas Completadas y pedidos Entregados, pagos y montos del día; PDF coincide; hasta 1000 en 5 s. | CU-42 |
| RF-047 | Reporte mensual | No / Media | Agrupa por día, modalidad y categoría; PDF conserva tablas/gráfico; hasta 10000 en 10 s. | CU-43 |
| RF-048 | Precio mayorista automático | Sí / Alta | Por línea, cantidad que alcanza mínimo usa precio mayorista y revierte al bajar; no editable; no aplica a Pedido Especial. | CU-30, CU-34 |

## Observaciones de la fuente

- RF-004 y RF-005 mencionan un inexistente `RF-049`; el vínculo correcto por contenido es entre ambos.
- La tabla de trazabilidad del PDF intercambia los nombres RF-043 a RF-048. Aquí se conservan los identificadores de los cuadros funcionales originales: RF-043 Rotación, RF-044 Historial por cliente, RF-045 Parámetros, RF-046 Diario, RF-047 Mensual y RF-048 Mayorista.
- La fórmula concreta del vale de gas, cargos, descuentos e impuestos no está definida; solo se exige parametrización y presentación en documentos.

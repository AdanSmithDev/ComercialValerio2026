# Casos de uso

El catálogo conserva los 45 casos de uso del PDF. «Puntaje» es la priorización ponderada de complejidad, precedencia, premura y riesgo incluida en la fuente; no representa porcentaje ni avance.

## Acceso y personas

| CU | Actor(es) | Resultado principal | RF | Puntaje |
|---|---|---|---|---:|
| CU-01 Iniciar sesión | Administrador, Empleado | Autentica cuenta activa, aplica bloqueo/roles y registra el intento. | RF-001…005 | 6.7 |
| CU-02 Cerrar sesión | Administrador, Empleado | Confirma cambios pendientes, cierra módulos y vuelve al acceso. | Sin RF explícito | 5.6 |
| CU-03 Consultar bitácora | Administrador | Filtra intentos por fecha, empleado y resultado en solo lectura. | RF-005 | 4.6 |
| CU-04 Registrar empleado | Administrador | Crea empleado y entrega credenciales iniciales únicas. | RF-006 | 6.6 |
| CU-05 Editar empleado | Administrador | Actualiza datos de un empleado permitido por jerarquía. | RF-007 | 6.1 |
| CU-06 Desactivar empleado | Administrador | Inactiva/reactiva una cuenta sin perder historia. | RF-008 | 4.9 |
| CU-07 Actualizar credenciales | Administrador | Cambia usuario y/o contraseña, mostrando clave una vez. | RF-009 | 5.9 |
| CU-08 Eliminar empleado | Administrador | Elimina solo si no hay transacciones, movimientos, bitácora o reportes. | RF-026 | 5.3 |
| CU-09 Registrar cliente | Administrador, Empleado | Crea cliente Activo validado y disponible para transacciones. | RF-010 | 6.1 |
| CU-10 Editar cliente | Administrador, Empleado | Actualiza datos y conserva asociaciones. | RF-011 | 5.6 |
| CU-11 Desactivar cliente | Administrador, Empleado | Oculta de nuevas transacciones y conserva historial. | RF-012 | 4.8 |
| CU-12 Eliminar cliente | Administrador | Elimina solo sin ventas, pedidos, pagos ni auditoría vinculada. | RF-026 | 5.2 |
| CU-13 Historial por cliente | Administrador, Empleado | Lista ventas/pedidos de un cliente o informa ausencia. | RF-044 | 5.5 |

## Categorías y productos

| CU | Actor(es) | Resultado principal | RF | Puntaje |
|---|---|---|---|---:|
| CU-14 Registrar categoría | Administrador | Crea categoría Activa con nombre único. | RF-014 | 4.5 |
| CU-15 Editar categoría | Administrador | Actualiza nombre/descripción validados. | RF-015 | 4.0 |
| CU-16 Desactivar categoría | Administrador | Inactiva categoría y productos asociados. | RF-016 | 3.5 |
| CU-17 Eliminar categoría | Administrador | Elimina categoría sin productos asociados. | RF-026 | 4.1 |
| CU-18 Gestionar productos | Administrador, Empleado (consulta); Administrador (acciones) | Busca, filtra y consulta detalle; las mutaciones requieren Administrador. | RF-023, RF-024 | 7.0 |
| CU-19 Registrar unidad fija | Administrador | Crea producto unitario con stock inicial y reglas comerciales. | RF-017 | 6.5 |
| CU-20 Registrar vestimenta | Administrador | Crea producto con tallas y stock agregado. | RF-018 | 6.9 |
| CU-21 Registrar fraccionable | Administrador | Crea producto con presentaciones cantidad-precio. | RF-019 | 6.9 |
| CU-22 Editar unidad fija | Administrador | Actualiza atributos sin cambiar modalidad ni stock. | RF-020 | 6.0 |
| CU-23 Editar vestimenta | Administrador | Actualiza datos y tallas permitidas. | RF-021 | 6.0 |
| CU-24 Editar fraccionable | Administrador | Actualiza datos y presentaciones válidas. | RF-022 | 6.0 |
| CU-25 Desactivar producto | Administrador | Inactiva producto y variantes sin borrar historia. | RF-025 | 5.3 |
| CU-26 Eliminar producto | Administrador | Elimina producto sin dependencias; tallas/presentaciones propias pueden caer en cascada. | RF-026 | 5.6 |

## Inventario y transacciones

| CU | Actor(es) | Resultado principal | RF | Puntaje |
|---|---|---|---|---:|
| CU-27 Ingresar stock | Administrador, Empleado | Registra Entrada y actualiza unidad/talla/presentación. | RF-027 | 5.8 |
| CU-28 Ajustar stock | Administrador | Descuenta con motivo sin permitir negativo. | RF-028 | 6.1 |
| CU-29 Historial de inventario | Administrador | Consulta movimientos mediante filtros combinables. | RF-029 | 5.0 |
| CU-30 Registrar venta | Administrador, Empleado | Valida ítems, precios, stock y pagos; completa venta y genera comprobante. | RF-030, RF-048 | 7.9 |
| CU-31 Cancelar venta | Administrador, Empleado | Anula una venta Completada, registra motivo y revierte stock/pagos. | RF-033 | 6.1 |
| CU-32 Generar comprobante | Administrador, Empleado | Genera PDF de transacción final y opcionalmente lo envía. | RF-031 | 6.5 |
| CU-33 Imprimir comprobante | Administrador, Empleado | Recupera, previsualiza e imprime el PDF sin alterar transacción. | RF-040 | 4.9 |
| CU-34 Registrar pedido | Administrador, Empleado | Crea pedido a domicilio En proceso, reserva stock y genera orden. | RF-034, RF-048 | 6.9 |
| CU-35 Editar pedido | Administrador, Empleado | Modifica solo En proceso y sincroniza reservas, total y orden. | RF-035 | 6.4 |
| CU-36 Cancelar pedido | Administrador, Empleado | Cancela con motivo; revierte stock solo para domicilio. | RF-038 | 6.0 |
| CU-37 Registrar pedido especial | Administrador, Empleado | Registra ovillos al precio mayorista sin reservar stock. | RF-037 | 7.4 |
| CU-38 Entregar pedido | Administrador, Empleado | Registra pagos/entrega, descuenta especiales y genera comprobante. | RF-036 | 6.2 |
| CU-39 Imprimir orden | Administrador, Empleado | Recupera e imprime orden PDF asociada. | RF-041 | 5.0 |
| CU-40 Detalle de transacción | Administrador, Empleado | Muestra cabecera, ítems y pagos en solo lectura. | RF-042 | 4.8 |
| CU-41 Consultar ventas/pedidos | Administrador, Empleado | Filtra historial por fechas, categoría y producto. | RF-032 | 5.9 |

## Reportes y configuración

| CU | Actor(es) | Resultado principal | RF | Puntaje |
|---|---|---|---|---:|
| CU-42 Reporte diario | Administrador | Consolida transacciones/pagos de una fecha y genera PDF. | RF-046 | 5.0 |
| CU-43 Reporte mensual | Administrador | Consolida días, categorías y modalidades con gráfico/PDF. | RF-047 | 5.0 |
| CU-44 Reporte de rotación | Administrador | Ranking por rango y Top N, exportable a PDF. | RF-043 | 5.2 |
| CU-45 Actualizar parámetros | Administrador | Edita solo valores preexistentes y los aplica inmediatamente. | RF-045 | 6.1 |

## Comportamientos comunes de interfaz

- `F3` enfoca el primer campo de búsqueda/fecha; `F5` actualiza; `F6` cambia tema en acceso; `Ctrl+L` cierra sesión.
- Los formularios muestran espera durante operaciones, validan antes de persistir y no guardan parcialmente ante error.
- Los casos de mantenimiento usan atajos `Alt+letra`, mensajes de confirmación para acciones irreversibles y estados vacíos explícitos.
- Los detalles, historiales y bitácoras son de solo lectura salvo acciones identificadas.

## Resoluciones aplicables

- CU-18 es compartido para consulta; CU-19…CU-26 y todas las mutaciones de catálogo son exclusivas de Administrador.
- CU-12 es exclusivo de Administrador; Empleado puede mantener y desactivar clientes, no eliminarlos.
- CU-32 parte de Venta Completada o Pedido Entregado. La precondición «Venta cancelada» del PDF fue descartada.
- RF-039 no requiere actor para el disparo automático; el Administrador procesa manualmente alertas desde la interfaz.

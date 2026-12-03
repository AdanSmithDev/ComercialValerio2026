# Flujos y máquinas de estado

## Acceso de empleado

```mermaid
stateDiagram-v2
    [*] --> Activa
    Activa --> Activa: fallo menor que X / incrementar contador y auditar
    Activa --> Bloqueada: fallo número X / fijar bloqueadoHasta y auditar
    Activa --> Autenticada: credenciales válidas / reiniciar contador y auditar
    Bloqueada --> Bloqueada: intento antes de Y / rechazar y auditar
    Bloqueada --> Activa: vence Y minutos
    Autenticada --> Activa: cerrar sesión
    Activa --> Inactiva: desactivar empleado
    Inactiva --> Activa: reactivar empleado
```

`X` y `Y` se leen de parámetros sin reinicio. El valor inicial documentado es 3 intentos y 5 minutos.

## Disponibilidad de producto por estado y umbral

```mermaid
stateDiagram-v2
    [*] --> Activo
    Activo --> InactivoManual: administrador desactiva
    InactivoManual --> Activo: administrador reactiva
    Activo --> InactivoUmbral: stock menor que umbral
    InactivoUmbral --> Activo: stock mayor o igual que umbral
    InactivoUmbral --> ActivoIgnorandoUmbral: procesar alerta manualmente
    ActivoIgnorandoUmbral --> ActivoIgnorandoUmbral: stock mayor que 0
    ActivoIgnorandoUmbral --> InactivoUmbral: stock igual a 0 / restablecer verificación
```

En Vestimenta y Fraccionable se compara el stock global. Desactivar manualmente también inactiva tallas o presentaciones.

## Venta

```mermaid
stateDiagram-v2
    [*] --> Borrador: abrir Nueva Venta
    Borrador --> Borrador: agregar/quitar ítems y pagos
    Borrador --> Completada: validar stock + pagos = total / guardar + descontar stock + comprobante
    Completada --> Cancelada: motivo obligatorio / revertir stock + anular pagos
    Completada --> [*]
    Cancelada --> [*]
```

No se admite confirmar sin ítems, método de pago, suma exacta o stock suficiente. Una cancelación no puede repetirse.

## Pedido a domicilio

```mermaid
stateDiagram-v2
    [*] --> Borrador
    Borrador --> EnProceso: cliente real + ítems válidos / reservar stock + crear orden
    EnProceso --> EnProceso: editar / liberar reserva anterior + reservar nuevo detalle + sincronizar orden
    EnProceso --> Entregado: registrar pagos / fecha + empleado + comprobante
    EnProceso --> Cancelado: motivo / revertir reserva
    Entregado --> [*]
    Cancelado --> [*]
```

## Pedido especial de ovillos

```mermaid
stateDiagram-v2
    [*] --> Borrador
    Borrador --> EnProceso: cliente real + solo ovillos + total mayor al mínimo / no mover stock + crear orden
    EnProceso --> Entregado: pagos válidos + stock suficiente / descontar stock + comprobante
    EnProceso --> Cancelado: motivo / no mover stock
    Entregado --> [*]
    Cancelado --> [*]
```

## Movimiento de inventario

| Evento | Tipo | Efecto | Motivo |
|---|---|---:|---|
| Stock inicial o reposición | Entrada | Suma | No requerido |
| Venta completada | Salida | Resta | No requerido |
| Pedido a domicilio registrado | Salida/reserva | Resta | No requerido |
| Pedido especial entregado | Salida | Resta | No requerido |
| Ajuste administrativo | Ajuste | Resta | Obligatorio |
| Venta/pedido a domicilio cancelado | Cancelación | Suma | Obligatorio |
| Pedido especial cancelado | Ninguno | Sin efecto | Se guarda en pedido |

## Generación documental

```mermaid
flowchart LR
    A["Venta Completada"] --> C["Comprobante PDF"]
    B["Pedido Entregado"] --> C
    D["Pedido registrado o editado"] --> E["Orden de compra PDF"]
    C --> F{"¿Teléfono válido y envío confirmado?"}
    E --> F
    F -->|Sí| G["Enviar por WhatsApp"]
    F -->|No| H["Descargar o imprimir"]
```

El PDF generado debe poder recuperarse sin recalcular valores históricos. Ninguna impresión o descarga cambia estados.

## Operaciones que deben ser atómicas

- Crear, editar o cancelar venta/pedido junto con detalle, pagos, stock, movimientos y documentos vinculados.
- Desactivar categoría con todos sus productos.
- Desactivar producto con tallas/presentaciones.
- Eliminar una entidad después de volver a verificar dependencias.
- Cambiar umbral/estado y crear o procesar la alerta relacionada.

# ADR-0004: Normalización de permisos e inconsistencias

- Estado: Aceptada
- Fecha: 2026-08-18

## Contexto

El PDF contiene contradicciones entre RF, CU, actores y esquema: permisos de productos/clientes, RF inexistente, IDs cruzados, bitácora borrable, presentación no persistida, fórmulas incompletas y estados ambiguos.

## Decisión

- Administrador controla empleados, categorías/productos, ajustes, historial, bitácora, reportes y parámetros.
- Empleado consulta catálogo, mantiene clientes, ingresa stock y opera ventas/pedidos.
- Eliminación definitiva siempre requiere Administrador y ausencia total de dependencias.
- Bitácora append-only; actores relacionados se desactivan.
- Presentaciones y snapshots se guardan en detalle.
- Las fórmulas, métodos y estados se rigen por BR-042…052.
- La tabla de resoluciones en trazabilidad es la referencia completa.

## Consecuencias

- Las variantes conflictivas del PDF no son alternativas válidas durante implementación.
- Policies, migraciones y pruebas deben demostrar cada resolución.
- Un cambio de estas reglas requiere requisito/ADR nuevo, no una interpretación silenciosa.

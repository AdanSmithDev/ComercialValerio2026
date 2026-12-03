# Plan de pruebas Laravel

## Objetivo

Demostrar que los 48 RF y 6 RNF funcionan de forma coherente, segura, trazable y atómica en Laravel, con especial énfasis en dinero, stock, permisos, concurrencia y evidencia histórica.

## Alcance

Incluye UI Blade, API v1 inicial, autenticación, personas, catálogo, tres tipos de producto, inventario, alertas, ventas, pedidos, pagos, documentos, parámetros, consultas, reportes, recuperación, rendimiento, accesibilidad y navegadores.

## Matriz de entornos

| Entorno | Base / cliente | Finalidad |
|---|---|---|
| Unit | sin framework/base cuando sea posible | Value Objects, enums, cálculos y transiciones puras |
| Feature rápida | SQLite `:memory:` | HTTP, validación, Policies, Actions, Eloquent, JSON, jobs fake |
| Integración | Microsoft SQL Server aislado | migraciones, locks, concurrencia, collation, decimales, FKs e índices |
| E2E | servidor de prueba + Chromium/Firefox/WebKit | flujos, permisos, teclado, responsive y descargas |
| Rendimiento | SQL Server + dataset controlado | RNF-001, reportes y 1/3 usuarios |
| Recuperación | copia coordinada de SQL Server/storage | RTO/RPO y consistencia documental |

## Datos mínimos

- Administrador raíz y Empleado activo/inactivo/bloqueado.
- Cliente real y Cliente Genérico.
- Producto unitario, vestimenta con tallas y fraccionable con presentaciones.
- Productos mayorista, para pedido, bajo umbral y desactivado manualmente.
- Métodos Efectivo, Yape, Tarjeta y Transferencia.
- Ventas y pedidos en cada estado, con dependencias que permitan/prohíban borrado.
- Parámetros de acceso, reparto, vale y pedido especial.

Factories crean variantes reutilizables; seeders solo aportan catálogos/raíces estables.

## Fases

1. Validar migraciones y seeders en SQLite y SQL Server.
2. Ejecutar Unit/Feature por módulo con Pest.
3. Ejecutar `AT-RF-001…048` y `AT-RNF-001…006` aplicables.
4. Probar contrato de los tres endpoints iniciales, autorización e idempotencia.
5. Ejecutar concurrencia contra SQL Server.
6. Ejecutar Playwright en los tres motores y viewport tablet en flujos críticos.
7. Ejecutar coverage, type coverage, Larastan/PHPStan, Pint, Rector, PHP Metrics y build.
8. Ejecutar rendimiento, seguridad, backup/restauración.
9. Consolidar evidencia y decisión de liberación.

## Orden de riesgo

- Máxima prioridad: CU-30 Venta, CU-37 Pedido especial, CU-18 Productos.
- Después: CU-20, CU-21, CU-34, CU-01, CU-04, CU-19, CU-32 y CU-35.
- Siempre bloqueantes: acceso, Policies, stock, pagos, cancelación, idempotencia, parámetros y recuperación.

## Concurrencia e idempotencia

- Dos ventas sobre la última unidad: exactamente una confirma.
- Venta y ajuste simultáneos: nunca stock negativo.
- Edición y cancelación del mismo pedido: solo una transición válida.
- Reposición y procesamiento de alerta: estado final consistente con BR-051.
- Reenvío de cualquier endpoint transaccional futuro con la misma `Idempotency-Key`: una sola operación y misma respuesta semántica, cuando el contrato le asigne esa garantía.
- Doble clic web: una sola transacción.
- Locks se toman en orden determinista y se prueba recuperación ante deadlock/reintento.

## Seguridad

- Contraseñas Argon2id, nunca logueadas ni persistidas en claro.
- Sesión se regenera en login y logout invalida/regenera token CSRF.
- Mensaje de login no permite enumeración.
- Policies se prueban llamando URL/Action/API, no solo verificando botones.
- Bitácora append-only registra usuario válido o nombre intentado inexistente.
- Descargas privadas no son accesibles por URL directa sin permiso.
- Validación cubre inyección, mass assignment, campos desconocidos y payloads excesivos.
- Rate limiting se prueba en login y API.

## Contrato API

Cada endpoint verifica método/URI, autenticación, Policy, códigos HTTP, shape de API Resource, dinero como string, fechas ISO 8601, paginación, errores `code`, validación 422, conflicto 409 e idempotencia cuando aplique.

## UI y accesibilidad

- Flujos completos por teclado, foco visible y retorno de foco en modales.
- Labels/errores asociados y contraste suficiente.
- Venta en ≤ 5 pasos lógicos y protección contra doble envío.
- Estados de carga a 1 s y manejo de trabajos en cola.
- Chromium/Firefox/WebKit; desktop y tablet crítico.

## Puertas de entrada y salida

Entrada:

- alcance/RF estables y trazabilidad actualizada;
- build reproducible, migraciones y seeds identificados;
- entorno/base confirmados y sin datos compartidos;
- pruebas Unit/Feature focalizadas verdes.

Salida:

- Pest completo verde;
- Coverage ≥ 75 % y Type Coverage 100 %;
- Larastan/PHPStan, Pint y build verdes; Rector/PHP Metrics revisados;
- Playwright verde para los flujos afectados;
- integración SQL Server verde para cambios de persistencia/stock;
- cero defectos críticos/altos en acceso, dinero, stock o pérdida de datos;
- AT aplicables con evidencia y documentación sincronizada.

## Evidencia

Registrar commit, versiones, variables no secretas, motor de base, navegador, semilla, resultados AT, coverage, type coverage, PHPStan, Pint, Rector, PHP Metrics, build, Playwright, p95, restauración, defectos y decisión. Los estados académicos del PDF nunca cuentan como evidencia de implementación.

Los comandos canónicos están en `docs/04-engineering/tooling.md`.

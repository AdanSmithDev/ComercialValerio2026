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
| Integración | PostgreSQL 16 aislado | migraciones, locks, concurrencia, collation, decimales, FKs e índices |
| E2E | servidor de prueba + Chromium/Firefox/WebKit | flujos, permisos, teclado, responsive y descargas |
| Rendimiento | PostgreSQL + dataset controlado | RNF-001, reportes y 1/3 usuarios |
| Recuperación | PostgreSQL, WAL y copia coordinada del storage | RTO/RPO y consistencia documental |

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

1. Validar migraciones y seeders en SQLite y PostgreSQL.
2. Ejecutar Unit/Feature por módulo con Pest.
3. Ejecutar `AT-RF-001…048` y `AT-RNF-001…006` aplicables.
4. Probar contrato de los tres endpoints iniciales, autorización e idempotencia.
5. Ejecutar concurrencia contra PostgreSQL.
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
- integración PostgreSQL verde para cambios de persistencia y stock;
- cero defectos críticos/altos en acceso, dinero, stock o pérdida de datos;
- AT aplicables con evidencia y documentación sincronizada.

## Verificación de PostgreSQL para el backend

Auditoría del 9 de diciembre de 2026. Se inspeccionó `cv_comercial_valerio` en PostgreSQL 16.12 y se restauró su respaldo en PostgreSQL 16.16 en Docker. Se compararon las definiciones de `public` con las de una instalación limpia reproducida con las mismas migraciones. La comparación distingue las reglas del esquema de los metadatos físicos y de las formas equivalentes en que PostgreSQL imprime un predicado.

| Superficie | Resultado |
|---|---|
| Migraciones y estructura | 36 migraciones aplicadas, 30 tablas, 32 claves foráneas, 51 restricciones de fila y 98 índices válidos. Se alinearon las tres claves heredadas de usuarios, clientes y bitácora con `NO ACTION`. |
| Triggers y secuencias | 15 triggers activos, 5 diferibles, y 12 funciones en `public`. Las 23 secuencias de la copia quedaron por delante de los IDs utilizados. |
| Catálogo y kardex | 292 productos y 384 movimientos. El stock por producto y talla coincide con el kardex. Hay dos alertas pendientes coherentes, un cliente genérico activo y cuatro medios de pago habilitados. |
| Índices operativos | El plan local usa `movements_type_date_index` al filtrar movimientos por tipo. Las restricciones de unicidad del cliente genérico y la alerta pendiente se verifican en las pruebas de persistencia. |
| Restauración y permisos | Se restauró el catálogo con el esquema archivado y se ensayaron la reversión y reaplicación de las correcciones. Laravel consultó el catálogo y registró un movimiento y un evento de acceso con el rol restringido del despliegue. Las escrituras de prueba se revirtieron en la copia. |
| Pruebas | 17 casos PostgreSQL, incluyendo bloqueo concurrente y edición de pedidos en proceso. `composer quality` pasó 102 pruebas de SQLite, 93,4 % de cobertura y 100 % de cobertura de tipos. `composer audit --locked` devolvió cero avisos. |

El [ADR de consolidación](../04-engineering/adr/0002-database-environments.md) mapea los triggers, funciones, procedimientos, índices, vistas y permisos originales a PostgreSQL y Laravel. El esquema `public` tiene cero procedimientos almacenados y cero vistas.

Con la caja operativa, se agregó y aplicó la migración 37. El respaldo lógico previo al cambio se restauró en una base desechable. Con el rol restringido de ejecución, Laravel guardó una venta del catálogo restaurado, devolvió la misma venta al reenviar el cobro y restauró el stock al cancelarla. En la base habitual, los recuentos de catálogo, movimientos y transacciones se conservaron.

La suite de integración suma 19 casos. `PostgreSQLSaleWorkflowTest.php` comprueba registro, pagos, restricciones al confirmar, cancelación, competencia por el mismo stock y rechazo de un ajuste con versión obsoleta.

La suite SQLite pasó 107 casos con 94,2 % de cobertura y 100 % de tipos. Larastan/PHPStan, Pint y Rector en modo de prueba pasaron. PHP Metrics generó `build/phpmetrics/violations.html` y señaló complejidad en `RegisterSale` como punto de revisión al ampliar los flujos comerciales.

Playwright verificó 76 escenarios de navegador, 28 auditorías axe y cuatro comparaciones visuales. Dos escenarios de venta pasaron al repetirlos en Firefox y tablet tras acotar la comprobación del aviso de cancelación al contenido principal. La captura del panel se actualizó después de revisar visualmente la incorporación de Caja y Ventas.

La liberación a producción requiere verificar el parche, la collation, TLS, el rol de Laravel, la aprobación del catálogo y del stock físico, y la recuperación en la infraestructura de destino. Pedidos, documentos y reportes conservan sus pruebas de aceptación pendientes. [Despliegue](../04-engineering/deployment.md).

## Pedidos, reportes y acceso renovado

Pest pasó 116 casos SQLite y 20 PostgreSQL. Se verificaron las reservas, la edición atómica y versionada, la entrega con pagos exactos, la reposición, el historial por cliente y la emisión de PDF tras confirmar. Larastan/PHPStan, Pint y Rector pasaron. Poppler renderizó comprobante, orden y reporte mensual de referencia con gráfico y paginación.

Se midieron cinco exportaciones por tipo sobre una copia PostgreSQL local, con el rol restringido y datos sintéticos. La medición incluyó consulta, generación y almacenamiento del PDF.

| Reporte | Transacciones | Promedio | Máximo | Límite |
|---|---:|---:|---:|---:|
| Diario RF-046 | 1.000 | 30,8 ms | 88 ms | 5 s |
| Mensual RF-047 | 10.000 | 1.230,3 ms | 1.249,7 ms | 10 s |

Pasaron 48 pruebas de navegador de acceso, navegación, demostración y pedidos, 40 comprobaciones axe y cuatro comparaciones visuales. Las referencias del login y del dashboard se actualizaron tras revisar la imagen nueva y el panel de actividad.

## Evidencia

Registrar commit, versiones, variables no secretas, motor de base, navegador, semilla, resultados AT, coverage, type coverage, PHPStan, Pint, Rector, PHP Metrics, build, Playwright, p95, restauración, defectos y decisión. Los estados académicos del PDF nunca cuentan como evidencia de implementación.

Los comandos canónicos están en `docs/04-engineering/tooling.md`.

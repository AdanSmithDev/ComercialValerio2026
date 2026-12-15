# Estrategia de calidad y pruebas

## Puertas obligatorias

- Pest Unit/Feature pasa sin fallos.
- Code Coverage ≥ 75 % para `app/`.
- Type Coverage = 100 % para `app/`.
- Larastan/PHPStan sin errores en el nivel configurado; objetivo `max` sin baseline permanente.
- Pint aplicado a PHP modificado.
- Rector `--dry-run` revisado; no se aceptan transformaciones automáticas sin tests.
- PHP Metrics generado y revisado para complejidad/acoplamiento.
- Playwright pasa en Chromium, Firefox y WebKit para flujos afectados.
- `npm run build` y `composer validate --strict` pasan.

Los comandos y versiones están centralizados en `tooling.md`.

## Pirámide de pruebas Laravel

| Nivel | Alcance | Herramienta |
|---|---|---|
| Unit | Value Objects, enums, cálculos, transiciones y reglas puras | Pest |
| Feature | HTTP, Form Requests, Policies, Actions, Eloquent, eventos, jobs y JSON | Pest + helpers Laravel |
| Integración PostgreSQL | migraciones, reglas comerciales diferibles, decimales, FKs y bloqueos | `composer test:pgsql` |
| Contrato API | status, JSON, errores, idempotencia y autorización | Pest Feature |
| E2E | flujos visibles, teclado y motores de navegador | Playwright |
| Rendimiento | p95, reportes y concurrencia de hasta 3 usuarios | herramienta de carga a seleccionar + profiling |
| Recuperación | backup/restauración y RTO/RPO | procedimiento operativo |

La mayoría de pruebas Laravel serán Feature. Unit se reserva para lógica realmente aislada.

## Casos bloqueantes de regresión

- Dos solicitudes no consumen la misma última existencia.
- Venta/pedido no queda parcialmente guardado si falla ítem, pago, stock o estado.
- Editar pedido libera/reserva en una sola transacción.
- Cancelación revierte una sola vez y conserva motivo.
- Pedido especial no mueve stock al registrar y sí al entregar.
- Precios/snapshots históricos no cambian al editar maestros.
- Empleado no ejecuta mutaciones administrativas aunque invoque URL/API directamente.
- Bitácora no se edita/elimina y registra usuario inexistente.
- Alerta respeta precedencia InactiveManual/InactiveThreshold y excepción hasta cero.
- Fallo de PDF/WhatsApp no revierte transacción confirmada y el job puede reintentarse.
- Idempotency-Key/doble clic no duplica una venta.

## Cobertura y tipos

- El 75 % es mínimo global, no excusa dejar sin pruebas reglas críticas.
- Actions de ventas, pedidos, stock, acceso y cancelaciones requieren rutas positivas, negativas, permisos y concurrencia.
- Type Coverage 100 % exige tipos de parámetros/retornos/propiedades; PHPDoc complementa shapes/generics, no reemplaza tipos nativos disponibles.
- No se ignoran archivos para elevar artificialmente métricas sin justificación documentada.

## Análisis estático y métricas

- Larastan es la extensión Laravel de PHPStan; se ejecutan juntos mediante un único `phpstan.neon`.
- Objetivo: nivel `max`, paths `app` y reglas sin baseline. Una adopción incremental temporal requiere ADR y fecha de retiro.
- PHP Metrics informa complejidad ciclomática, acoplamiento, mantenibilidad y tamaño. Al inicio se establece baseline; cada PR evita degradaciones relevantes y justifica excepciones.
- Rector se usa para detectar modernizaciones/deprecaciones, no como sustituto de diseño o revisión.

## Playwright

Flujos mínimos: login/bloqueo, permisos, cliente, consulta producto, entrada/ajuste, venta, cancelación, pedido domicilio, pedido especial, entrega, reportes y configuración. Se prueban estados de error, foco/teclado, viewport desktop y tablet, y descarga protegida.

## Evidencia

Cada ciclo conserva commit, entorno, motor de base/navegador, semilla, resultados `AT-*`, cobertura, type coverage, PHPStan, Pint, Rector, PHP Metrics, build, Playwright, métricas p95, defectos y decisión de liberación.

## Historial de la etapa 01

El estado de las verificaciones y el alcance de las herramientas actuales están en [tooling.md](tooling.md#auditoría-y-control-del-proyecto).

Etapa 01 verificada localmente el 2026-12-03: existen `phpstan.neon`, `rector.php`, scripts de calidad y pruebas de credenciales. La suite PHP tiene 6 casos y 15 aserciones, con cobertura de código y de tipos del 100 % sobre las tres clases actuales de `app/`. Esto no mide cumplimiento de los RF de negocio.

Playwright tiene 2 casos básicos (inicio y salud), ejecutados en 4 perfiles: 8 comprobaciones. La comprobación de salud no demuestra disponibilidad mensual ni recuperación. El perfil tablet usa Chromium y no sustituye una prueba en un iPad físico.

El pipeline `.github/workflows/quality.yml` instala los lockfiles, audita dependencias, ejecuta calidad PHP, build y E2E, y conserva reportes durante 14 días. La ejecución en GitHub queda pendiente de publicar los cambios con autorización; verificar localmente no prueba que el runner remoto haya pasado.

En la etapa 01 quedaron pendientes las pruebas funcionales, integración con el motor de producción, concurrencia, accesibilidad completa, carga y recuperación. [README educativo de etapa 01](../06-aprendizaje/etapa-01/README.md).

Referencia: [pruebas y cobertura en Laravel 13](https://laravel.com/docs/13.x/testing).

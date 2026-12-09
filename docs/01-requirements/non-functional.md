# Requisitos no funcionales normalizados para Laravel

Los objetivos medibles del PDF se conservan y las referencias a Swing/JAR/Java se adaptan a la aplicación web Laravel canónica.

| ID | Área | Prioridad | Especificación verificable | Evidencia de aceptación |
|---|---|---|---|---|
| RNF-001 | Rendimiento | Alta | Con hasta 3 usuarios concurrentes en LAN 100 Mbps y 5000 registros, el p95 de consultas y escrituras interactivas será ≤ 1 s, excluyendo generación pesada de PDF/exports. A 1 s la UI muestra progreso; a 4 s permite cancelar si la operación es cancelable y registra WARN; a 6 s registra ERROR. | Informe con media, máximo y p95 para 1 y 3 usuarios; reportes se miden con los límites RF-046/RF-047. |
| RNF-002 | Disponibilidad y recuperación | Alta | Disponibilidad mensual de 99 % entre 07:00 y 21:00. Backup completo diario, restauración verificada mensualmente y recuperación hasta la última transacción confirmada en ≤ 10 min. | Simulacro de corte/restauración sin pérdida confirmada y RTO ≤ 10 min; evidencia mensual de backup. |
| RNF-003 | Seguridad | Alta | Autenticación de sesión Laravel, contraseñas con `HASH_DRIVER=argon2id`, autorización server-side mediante Policies/Gates y bloqueo configurable con mensaje genérico. Cookies seguras/HttpOnly/SameSite en producción, CSRF para web y rate limiting para acceso/API. | Pruebas de permisos, hash, CSRF, bloqueo/desbloqueo y análisis de seguridad sin vulnerabilidades críticas. |
| RNF-004 | Usabilidad y compatibilidad web | Media | UI web en español, desktop-first y responsive, con icono + texto, fuente base ≥ 16 px, validación accesible, foco visible y operación por teclado. Una venta se completa en ≤ 5 pasos lógicos sin manual. Compatible con las dos últimas versiones estables de Chromium, Firefox y WebKit/Safari; Windows 10/11 se valida mediante navegadores soportados. | 5 usuarios sin formación: SUS ≥ 75 y ≥ 90 % completa venta en ≤ 5 pasos; Playwright pasa en chromium/firefox/webkit. |
| RNF-005 | Mantenibilidad | Media | Monolito modular Laravel con controladores delgados, Form Requests, Policies y Actions por módulo; reglas complejas aisladas en Domain. Cobertura de código ≥ 75 %, Type Coverage = 100 % para `app/`, Pint sin cambios pendientes y Larastan/PHPStan sin errores. Logs diarios con retención 90 días y alerta/limpieza al 90 % del espacio asignado. | Puertas automatizadas de Pest, coverage, type coverage, Pint, Larastan/PHPStan, Rector dry-run y métricas; revisión de impacto modular y rotación de logs. |
| RNF-006 | Interoperabilidad y portabilidad | Media, deseable | API REST JSON versionada bajo `/api/v1` con Laravel API Resources y contrato documentado. Aplicación desplegable en servidor compatible con PHP 8.5 y utilizable desde navegadores soportados sin instalación de escritorio. | Pruebas HTTP de contrato y consumo satisfactorio de al menos los tres endpoints iniciales; Playwright en los tres motores. |

## Línea base técnica

- Verificación del 2026-12-03: PHP 8.5.13 y Laravel 13.45.0; `composer.json` requiere PHP `^8.5` y Laravel `^13.17`. Se alinea el mínimo PHP con la plataforma canónica de ADR-0001; el rango anterior `^8.3` no garantizaba que el conjunto bloqueado de dependencias funcionara en 8.3.
- Blade + Bootstrap 5.3 + estilos Metis + Vite 8 para la interfaz.
- Sesiones web para la UI. La API usará Laravel Sanctum cuando se autorice agregar esa dependencia; hasta entonces no se expondrá externamente.
- Eloquent y migraciones portables; SQL Server es el destino productivo y SQLite la base local/de pruebas rápidas.
- Cola para envío de documentos e integraciones posteriores a la confirmación; las operaciones de negocio críticas son síncronas y transaccionales.

## Interpretación de tiempos

- El p95 ≤ 1 s mide desde que Laravel recibe la solicitud hasta que produce la respuesta en la LAN objetivo.
- La carga/renderizado del navegador se observa aparte con Playwright.
- Exportaciones y reportes que puedan superar 4 s deben ejecutarse como job, mostrar estado y permitir descargar el resultado cuando termine.
- La cancelación visual de una solicitud no implica revertir una transacción ya confirmada.

## Dependencias futuras que requieren aprobación

- Laravel Sanctum para tokens API.
- Biblioteca de generación PDF y proveedor de WhatsApp.
- Herramientas de observabilidad o almacenamiento externo no presentes en el proyecto.

Estas decisiones están definidas arquitectónicamente, pero cada dependencia futura requiere justificar su necesidad y aprobar su incorporación.

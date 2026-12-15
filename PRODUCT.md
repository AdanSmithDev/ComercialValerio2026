# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

La administradora y el personal de Comercial's Valerio trabajan en caja y administración. La administradora gestiona empleados, catálogo, parámetros y auditoría; ambos roles consultan clientes, productos e inventario según sus permisos.

## Product Purpose

Centralizar ventas, pedidos, pagos, existencias y reportes que el negocio registraba manualmente. El resultado buscado es información operativa coherente, atención más ágil y trazabilidad de accesos y movimientos.

## Operating Context

Aplicación web de escritorio para caja y administración, con consulta responsive en tablet. La interfaz actual utiliza páginas Blade y la plantilla Metis adaptada. Los datos E2E son ficticios y se cargan en una SQLite temporal aislada.

## Capabilities and Constraints

- Autenticación de Administrador y Empleado; gestión de clientes, empleados, categorías, tres modalidades de producto, inventario, ventas, pedidos, pagos, PDF, reportes, parámetros y auditoría.
- PHP 8.5, Laravel 13, Blade, Bootstrap 5.3, Metis, Sass, Alpine.js, ApexCharts y Vite. PostgreSQL 16 es el motor de producción e integración. SQLite sirve para pruebas rápidas y E2E aisladas.
- No incorporar por inferencia compras a proveedores, contabilidad, crédito, promociones, comercio electrónico, facturación fiscal ni varios locales. Las rutas API necesitan contrato OpenAPI aprobado.
- La elegibilidad de la licencia comunitaria de ApexCharts está pendiente de revisión.

## Brand Commitments

Conservar el nombre Comercial's Valerio y la atribución de Metis. La interfaz actual y la plantilla original son la referencia visual; este documento no autoriza un rediseño.

## Evidence on Hand

`docs/00-context/vision-scope.md`, `docs/01-requirements/traceability.md`, `docs/03-design/ui/screens-and-flows.md`, las vistas Blade y los estilos en `resources/css/metis/`. La plantilla original está en el checkout hermano `../metis-v1.0.0` cuando esté disponible. El PDF original permanece fuera del control de versiones mientras se revisan privacidad y derechos.

## Product Principles

- Mostrar las funciones según rol y confirmar operaciones que cambian datos.
- Conservar stock y transacciones coherentes desde el servidor.
- Mantener trazabilidad desde requisitos RF/RNF/CU hasta pruebas.
- Priorizar legibilidad, teclado y claridad operativa en caja y tablet.

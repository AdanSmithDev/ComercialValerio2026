# ADR-0003: UI Blade y API REST v1

- Estado: Aceptada
- Fecha: 2026-08-18

## Contexto

El PDF exige cliente de escritorio y API REST, pero no define contrato. El proyecto incorpora Blade, Bootstrap con Metis, Vite y Playwright, sin framework SPA ni autenticación por tokens.

## Decisión

La UI será web server-rendered con Blade, Bootstrap 5.3, la plantilla Metis y JavaScript progresivo. La API versionada `/api/v1` es una interfaz separada y no una dependencia interna de la UI. El PDF no define las rutas: los tres endpoints de validación se seleccionarán y especificarán en OpenAPI antes de implementarlos. Se usará Sanctum cuando se apruebe instalarlo.

## Consecuencias

- No existe cliente Java ni instalación en PCs.
- UI y API reutilizan las mismas Actions/Policies.
- Añadir endpoints exige actualizar contrato y luego OpenAPI.
- No se introduce SPA sin un ADR nuevo y aprobación de dependencias.

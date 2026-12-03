# Comercial's Valerio

Aplicación web de gestión administrativa, comercial y logística para Comercial's Valerio, tienda familiar ubicada en El Sauce, Valle Chipillico, Las Lomas, Piura. El sistema sustituirá los registros manuales mediante información centralizada y trazable para acceso, empleados, clientes, catálogo, inventario, ventas, pedidos, pagos, comprobantes, reportes y parámetros.

## Plataforma canónica

- PHP 8.5 y Laravel 13.
- Monolito modular con arquitectura Laravel convencional y DDD pragmático para reglas complejas.
- Blade para renderizado del servidor, Tailwind CSS 4 para estilos y Vite 8 para recursos.
- Eloquent y migraciones Laravel como modelo ejecutable de persistencia.
- Microsoft SQL Server como base objetivo de producción; SQLite para desarrollo y pruebas rápidas.
- Pest para pruebas PHP y Playwright para flujos de navegador.

El diseño Java/Swing/WildFly del PDF queda reemplazado. Solo se conservan del documento original los requisitos, reglas de negocio, casos de uso y modelo conceptual que fueron normalizados en `docs/`.

## Inicio rápido

```powershell
composer setup
composer run dev
```

Comandos habituales:

```powershell
composer test
npm run build
php artisan route:list --except-vendor
```

La guía completa, variables y diferencias entre SQLite/SQL Server están en `docs/04-engineering/local-development.md`.

## Lectura obligatoria antes de implementar

1. `AGENTS.md`.
2. `docs/00-context/vision-scope.md`.
3. Los RF/RNF y reglas aplicables en `docs/01-requirements/`.
4. `docs/01-requirements/traceability.md` para mantener los identificadores en código y pruebas.
5. Arquitectura, dominio, base de datos, UI y contrato API según el área modificada.
6. `docs/04-engineering/tooling.md` antes de verificar cambios.

## Mapa de documentación

- `docs/00-context/`: visión, alcance, actores y glosario.
- `docs/01-requirements/`: requisitos, reglas de negocio y trazabilidad normalizada.
- `docs/02-analysis/`: casos de uso, máquinas de estado y dominio.
- `docs/03-design/`: arquitectura Laravel, persistencia, contrato API en Markdown y UI web.
- `docs/04-engineering/`: ADR, desarrollo local, herramientas, despliegue y calidad.
- `docs/05-validation/`: aceptación y plan de pruebas.
- `docs/source/`: PDF original como evidencia, no como fuente diaria.

## Reglas de documentación

- Los Markdown son la fuente canónica para el desarrollo.
- El estado «Finalizado/Terminado» del PDF describe la elaboración académica, no la implementación.
- Las decisiones corregidas se registran en `docs/01-requirements/traceability.md` y `docs/04-engineering/adr/`.
- No se agregan funciones fuera de alcance: compras a proveedores, contabilidad, créditos, promociones, comercio electrónico, facturación fiscal o múltiples sucursales requieren requisitos nuevos.
- `docs/03-design/api/contract.md` fija las reglas de diseño de la API; las rutas y OpenAPI se definirán antes de implementar, porque el PDF no especifica el contrato.

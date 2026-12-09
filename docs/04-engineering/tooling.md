# Herramientas obligatorias de desarrollo

Inventario verificado el 2026-12-03. Las versiones instaladas se confirman con `composer show --direct`, `npm ls --depth=0` y lockfiles; los manifiestos expresan rangos permitidos.

| Herramienta | Versión observada | Uso obligatorio |
|---|---:|---|
| Code Coverage | Xdebug 3.5.3 disponible | Medir Pest y fallar bajo 75 %. |
| Composer | 2.11.3 | Dependencias PHP, autoload, scripts, validación y auditoría. |
| Git | 2.55.0 | Control de cambios, alcance y colaboración sin sobrescribir trabajo ajeno. |
| Larastan | 3.10.0 | Conocimiento Laravel para el análisis PHPStan. |
| Laravel Boost | 2.5.3 | Documentación versionada, inspección del proyecto y herramientas para agentes. |
| Laravel Pint | 1.30.5 | Formato canónico de PHP. |
| Pest | 5.1.1 | Pruebas Unit/Feature e integración. |
| PHP Metrics | 2.12.0 | Complejidad, acoplamiento y mantenibilidad. |
| PHPStan | 2.2.8 | Motor de análisis estático junto con Larastan. |
| Playwright | 1.65.2 | E2E multi-navegador y perfil tablet. |
| Rector | 2.6.2 | Modernización/refactor automatizado revisable. |
| Type Coverage | Pest plugin 5.0.2 | Cobertura de declaraciones de tipo, objetivo 100 %. |

## Auditoría de base de datos

| Herramienta | Evidencia obtenida |
|---|---|
| pgAdmin 4 y su diagrama ERD | Inventario visual inicial de los dos modelos mezclados en `public` |
| Artisan, PDO PostgreSQL, `psql` y catálogo de PostgreSQL | Motor y conexión efectivos, migraciones, recuentos, claves, restricciones, índices, funciones y esquemas |
| `pg_dump` y `pg_restore` | Respaldo en formato personalizado y restauración de ensayo antes de aplicar cambios |
| SQL Server Express, `sqlcmd`, ODBC y el controlador de Microsoft `pdo_sqlsrv` | Migración en un segundo motor y prueba del bloqueo de stock con conexiones independientes |
| Pest con SQLite en memoria | Regresión rápida de migraciones, relaciones, restricciones y reglas de persistencia |

El [modelo de datos](../03-design/database.md) contiene el diagrama, los resultados por motor y el alcance de esas pruebas.

## Auditoría y control del proyecto

| Área | Herramientas y cobertura |
|---|---|
| Comportamiento y capas | Pest comprueba flujos, permisos y persistencia. Sus pruebas de arquitectura verifican que Domain, Actions y Models mantengan los límites del [monolito](../03-design/architecture.md). |
| Calidad PHP | Larastan/PHPStan revisan tipos y uso de Laravel. Pint comprueba formato. Rector propone mejoras en modo de prueba. Xdebug y Pest miden líneas y tipos. PHP Metrics señala complejidad y acoplamiento. |
| Interfaz | Vite compila los recursos y Playwright verifica navegación y uso en Chromium, Firefox, WebKit y un perfil tablet. |
| Dependencias y cambios | Composer y npm auditan los lockfiles. Git revisa alcance y diffs. GitHub Actions ejecuta las comprobaciones reproducibles y conserva los reportes. |
| Requisitos | La [matriz RF/RNF/CU](../01-requirements/traceability.md) registra la función publicada y su evidencia. La base y las maquetas sirven como soporte del trabajo pendiente. |

El conjunto instalado cubre el código actual. El control de arquitectura usa el plugin que ya incluye Pest. Para publicar flujos de inventario o transacciones, hace falta automatizar la prueba de integración contra SQL Server en CI y medir el rendimiento con datos representativos para RNF-001. Las pruebas de interfaz aportan evidencia de uso y compatibilidad. La aceptación completa de accesibilidad requiere también comprobaciones específicas de teclado y tecnologías de asistencia.

En la revisión local del 2026-12-05, `composer quality` pasó con 75 pruebas, 93,8 % de cobertura de código y 100 % de cobertura de tipos. Composer y npm completaron las auditorías de lockfiles sin avisos. PHP Metrics señaló concentración de responsabilidades en `CategoryController` y `CustomerPolicy`, y complejidad en `SaveCustomerRequest`. El detalle queda en `build/phpmetrics/violations.html`. Vite conservó el aviso de tamaño del paquete de gráficos, que se carga al abrir las vistas de demostración.

Se verificaron los 52 escenarios Playwright entre la suite y la repetición focalizada. La traza de WebKit mostró que el recorrido de clientes podía navegar antes de enviar el formulario de acceso. Tras añadir la espera al dashboard, el recorrido pasó dos veces en cada uno de los cuatro perfiles.

## Comandos canónicos

### Dependencias y manifiestos

```powershell
composer validate --strict
composer check-platform-reqs
composer show --direct
composer audit --locked
npm audit --package-lock-only
npm run build
```

Las auditorías requieren acceso a los registros; una falla de red no equivale a ausencia de vulnerabilidades. `composer install` y `npm ci --ignore-scripts` reproducen los lockfiles. Las actualizaciones se hacen como cambios explícitos y revisables.

### Ejecución completa

```powershell
composer quality
npm run build
npm run test:e2e
```

`composer quality` valida el manifiesto, limpia la configuración cacheada, ejecuta pruebas con cobertura, cobertura de tipos, análisis estático, formato en modo comprobación, Rector sin modificar y métricas. Se detiene ante un código de salida distinto de cero. Las auditorías online y el frontend se ejecutan por separado y también están en `.github/workflows/quality.yml`.

### Pest, Code Coverage y Type Coverage

```powershell
composer test -- --compact
composer test:coverage
composer test:types
```

El script de cobertura activa Xdebug para esa ejecución. Para cambios focalizados se permite `--filter`, pero antes de integrar se ejecuta la suite completa. Antes de lanzar Pest directamente o `test:coverage`, ejecutar `php artisan config:clear`; `composer quality` y `composer test` ya lo hacen. `phpunit.xml` fuerza SQLite en memoria, incluso si hay variables de conexión heredadas; esto no sustituye la limpieza de una configuración cacheada.

### Larastan + PHPStan

```powershell
composer analyse
```

`phpstan.neon` incluye la extensión de Larastan, paths `app` y nivel `max`, sin baseline de errores ignorados. No se ejecutan Larastan y PHPStan como análisis duplicados: Larastan amplía la misma ejecución.

### Pint

```powershell
php vendor/bin/pint --dirty --format agent
```

Pint corrige el formato; después se revisa el diff. `composer format:check` verifica sin modificar y se usa en CI, sin sustituir la regla local anterior.

### Rector

```powershell
composer refactor:check
```

`rector.php` revisa `app/` con las reglas PHP correspondientes al mínimo declarado en Composer (8.5). Si propone cambios: revisar diff, ejecutar sin `--dry-run` solo con alcance aprobado, aplicar Pint y repetir análisis/pruebas.

### PHP Metrics

```powershell
composer metrics
```

`build/phpmetrics` es artefacto local/CI, no documentación ni código fuente. Se compara contra el baseline del módulo.

### Playwright

```powershell
npx playwright install chromium firefox webkit
npm run test:e2e
npm run test:e2e:report
```

`playwright.config.ts` define Chromium, Firefox, WebKit y un perfil tablet con Chromium. Inicia su propio servidor en el puerto local 8765, usa clave efímera y drivers de prueba, y no reutiliza servidores existentes. Ejecutar antes `composer quality` y `npm run build`. El servidor de pruebas prepara un archivo SQLite temporal y siembra cuentas de ambos roles para comprobar la navegación y la autorización.

### Laravel Boost

- Usar `search-docs` antes de cambios de código Laravel.
- Preferir `database-schema`, `database-query`, `route-list`, logs y URL absoluta cuando las herramientas estén conectadas.
- Si Boost no está disponible en la sesión, dejar constancia y consultar documentación oficial Laravel 13; no asumir APIs de otra versión.
- `.junie/mcp/mcp.json` resuelve `php` mediante PATH e invoca `artisan` relativo a la raíz del proyecto. Esta configuración de Junie no conecta automáticamente Boost a Codex.

### Skills del proyecto

Las tres skills declaradas en `boost.json` están presentes en `.junie/skills`: `infer-conventions`, `laravel-best-practices` y `pest-testing`. Boost también las enumera con `php artisan boost:list-skills`. Se activan según el área del cambio.

Pest, Composer, PHPStan, Pint, Rector, Playwright y PHP Metrics son herramientas, no skills. Code Coverage y Type Coverage son mediciones. Los apuntes de `E:/DESARROLLO BAKEND/Entorno de Desarrollo` explican estos conceptos, pero los comandos operativos vigentes son los de este archivo. PHP Insights aparece en esos apuntes y no está instalado; no se necesita añadirlo para duplicar las comprobaciones actuales.

### Licencias frontend

ApexCharts 7.1.0 se conserva provisionalmente. La licencia comunitaria incluida en el paquete limita el uso gratuito a organizaciones con ingresos anuales inferiores a USD 2 millones; confirmar elegibilidad o adquirir la licencia comercial antes de distribuir el sistema. La revisión queda pendiente.

### Git

```powershell
git status --short
git diff --check
git diff --stat
```

Revisar alcance antes y después. No usar reset/checkout destructivo para eliminar cambios del usuario.

## Rutina de cada bloque

1. Antes de tocar código: anunciar objetivo visible, requisitos, archivos previstos y qué pantalla podrás probar.
2. Implementar un recorrido completo desde la pantalla hasta la persistencia, con pruebas proporcionales.
3. Entregar comandos exactos para abrirlo y probar un caso correcto y uno de error.
4. Documentar brevemente el recorrido y los archivos en el README de la etapa.
5. Revisar `git status`, `git diff --check`, pruebas y diferencias con el usuario.
6. Hacer commit solo al cerrar un bloque coherente que el usuario haya revisado y autorizado; push por separado.

## Orden de verificación

1. Pruebas focalizadas durante el cambio.
2. Pint para PHP modificado.
3. Pest completo.
4. Coverage y Type Coverage.
5. Larastan/PHPStan.
6. Rector dry-run.
7. PHP Metrics cuando cambia diseño/lógica.
8. Build frontend.
9. Playwright para UI/flujos.
10. Git diff/status final.

El riesgo del cambio determina si una comprobación no aplicable puede omitirse; la omisión se explica en la entrega.

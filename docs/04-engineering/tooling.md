# Herramientas obligatorias de desarrollo

Inventario inicial verificado el 2026-12-03 y herramientas frontend actualizadas el 2026-12-08. Las versiones instaladas se confirman con `composer show --direct`, `npm ls --depth=0` y lockfiles; los manifiestos expresan rangos permitidos.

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
| axe-core para Playwright | 4.14.1 | Auditoría WCAG automatizada en las pantallas E2E. |
| Rector | 2.6.2 | Modernización/refactor automatizado revisable. |
| Type Coverage | Pest plugin 5.0.2 | Cobertura de declaraciones de tipo, objetivo 100 %. |

## Auditoría de base de datos

| Herramienta | Evidencia obtenida |
|---|---|
| pgAdmin 4 y su diagrama ERD | Inventario visual inicial de los dos modelos mezclados en `public` |
| Artisan, PDO PostgreSQL, `psql` y catálogo de PostgreSQL | Motor y conexión efectivos, migraciones, recuentos, claves, restricciones, índices, funciones y esquemas |
| `pg_dump` y `pg_restore` | Respaldo en formato personalizado y restauración de ensayo antes de aplicar cambios |
| PostgreSQL 16 y `composer test:pgsql` | Integración del esquema y de las reglas comerciales con el motor de producción |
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

El conjunto instalado cubre el código actual. El control de arquitectura usa el plugin de Pest. CI ejecuta la suite PostgreSQL. Antes de publicar flujos de inventario o transacciones, comprobar concurrencia y medir rendimiento con datos representativos para RNF-001. Las pruebas de interfaz aportan evidencia de uso y compatibilidad. La aceptación completa de accesibilidad requiere también comprobaciones específicas de teclado y tecnologías de asistencia.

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

Las pruebas HTTP de Pest en SQLite y PostgreSQL usan `withoutVite()` porque comprueban respuestas y persistencia sin depender del manifiesto de recursos. Playwright usa los recursos reales que genera `npm run build` en el workflow.

El paso de aislamiento ejecuta Pest directamente con las variables de conexión inválidas. El paso anterior de `composer quality` ya limpia la configuración cacheada. La prueba de reversión de ventas de PostgreSQL fija una hora con fracción de segundo para comprobar que la alerta pueda crearse y procesarse en el mismo segundo con la restricción de fechas activa.

Playwright 1.66 incluye la corrección del cierre de Firefox al inspeccionar regiones con `aria-labelledby`. La auditoría axe conserva sus comprobaciones de caja en claro y oscuro. [Incidencia de Playwright](https://github.com/microsoft/playwright/issues/44135).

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

#### Accesibilidad y regresión visual

```powershell
npm run test:a11y
npm run test:visual
npm run test:visual:update
```

`e2e/accessibility.spec.ts` revisa acceso, panel, Clientes, Productos e Inventario en ambos temas con `@axe-core/playwright` y adjunta los hallazgos al reporte. La [etapa 09](../06-aprendizaje/etapa-09/README.md) documenta los ajustes de contraste, tamaño de controles y foco. La auditoría automatizada complementa las revisiones de teclado y lector de pantalla.

`e2e/visual.spec.ts` conserva capturas de acceso y panel en `e2e/visual.spec.ts-snapshots/`. `playwright.visual.config.ts` fija Chromium, 1280 × 900, tema claro y movimiento reducido; la suite normal excluye estas capturas. Generar una nueva base solo tras inspeccionar el cambio intencional; ejecutar la comparación después. Las imágenes actuales tienen sufijo `win32`, por lo que otro sistema operativo necesita su propia base revisada. Ambas suites reutilizan `e2e/support/serve.mjs`, su servidor exclusivo y la SQLite temporal; no escriben en la base persistente.

En la ejecución completa de 72 casos hubo 66 aprobados, cuatro hallazgos axe y dos fallos intermitentes de la comprobación existente de pantalla completa en Chromium y tablet. El caso pasó 8/10 al repetirlo con cuatro workers y 10/10 en serie. El botón podía recibir clics antes de registrar su manejador JavaScript; `resources/js/app.js` ahora marca `data-fullscreen-ready` tras registrarlo y la prueba espera esa señal. La repetición con cuatro workers pasó 10/10 después del ajuste.

Otra ejecución paralela de los 64 flujos sin axe pasó 63/64: Firefox registró una importación dinámica abortada al salir del dashboard antes de completar su gráfico (`NS_BINDING_ABORTED` en la traza). La prueba de navegación ahora espera el renderizado del gráfico en las dos visitas al dashboard antes de cambiar de página; el caso pasó 5/5 al repetirlo con cuatro workers. No se modificó la carga funcional de ApexCharts.

Chrome DevTools MCP y Playwright MCP están disponibles para inspeccionar DOM, capturas y consola durante el desarrollo. No sustituyen las pruebas reproducibles anteriores.

### Laravel Boost

- Usar `search-docs` antes de cambios de código Laravel.
- Preferir `database-schema`, `database-query`, `route-list`, logs y URL absoluta cuando las herramientas estén conectadas.
- Si Boost no está disponible en la sesión, dejar constancia y consultar documentación oficial Laravel 13; no asumir APIs de otra versión.
- `.junie/mcp/mcp.json` conserva la configuración de Junie. `.codex/config.toml` conecta Boost a Codex con `php artisan boost:mcp` desde la raíz del proyecto. `codex mcp list` lo muestra habilitado; una negociación MCP de prueba devolvió `application-info`, `search-docs` y otras ocho herramientas. La sesión de Codex ya abierta no recarga servidores automáticamente: iniciar una nueva para disponer de esas herramientas.

### Skills del proyecto

Las tres skills declaradas en `boost.json` están presentes en `.junie/skills`: `infer-conventions`, `laravel-best-practices` y `pest-testing`. `php artisan boost:list-skills` enumera la fuente local `infer-conventions`; `boost:install --skills` sincroniza las tres skills configuradas. Se activan según el área del cambio.

`boost.json` registra también a Codex. `php artisan boost:install --skills --no-interaction` sincronizó las tres skills de Boost en `.agents/skills/` sin retirar las de Junie. Las skills personalizadas `bootstrap-metis-development` y `frontend-visual-testing` están en `.agents/skills/` y describen los archivos y verificaciones reales del proyecto.

Pest, Composer, PHPStan, Pint, Rector, Playwright y PHP Metrics son herramientas, no skills. Code Coverage y Type Coverage son mediciones. Los apuntes de `E:/DESARROLLO BAKEND/Entorno de Desarrollo` explican estos conceptos, pero los comandos operativos vigentes son los de este archivo. PHP Insights aparece en esos apuntes y no está instalado; no se necesita añadirlo para duplicar las comprobaciones actuales.

Impeccable y UI/UX Pro Max están instaladas en `.agents/skills/`. `impeccable.cmd context` reconoce `PRODUCT.md` y `DESIGN.md`, que documenta el tamaño base de 16 px y las variaciones de la interfaz. En Windows, `npm run ui:search -- "contrast" --domain ux -n 2` usa Python 3.13.1 mediante `py -3.13`. El catálogo Laravel incluye consejos para Inertia que no aplican a este monolito Blade. Las cabeceras YAML de las siete skills pertinentes se validaron con `symfony/yaml`.

La instalación local tenía los mismos hooks Impeccable `PostToolUse` y `Stop` que la global de Codex. `.codex/hooks.json` local ahora contiene un objeto vacío y su contenido anterior se guardó en `.codex/hooks.impeccable-duplicate.backup.json`; ambos permanecen ignorados por Git. La configuración global y sus dos hooks siguen intactos. Codex puede requerir volver a cargar la sesión y confiar en el hook para ejecutarlo.

### Tamaño de ApexCharts

El build de Vite señala `chart-palette-*.js` con 685,31 kB minificados (192,87 kB gzip), sobre su umbral de aviso de 500 kB. El mapa de fuentes generado para el análisis atribuye siete de nueve módulos del bloque a ApexCharts (`core`, `bar`, `radialBar`, `treemap`, `area`, `donut`, `radar`); `chart-palette.js` es pequeño y solo da nombre al bloque compartido. El proyecto ya usa `apexcharts/core` e importa tipos concretos según la [guía de módulos de ApexCharts](https://apexcharts.com/docs/tree-shaking/); `app.js` carga el bloque dinámicamente en dashboard y páginas con gráficos. Conservar la biblioteca por ahora. Antes de optimizar, comparar tipos de gráfico realmente usados y el coste de dividir módulos o cargar solo los de cada vista; no elevar el umbral para ocultar el aviso.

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

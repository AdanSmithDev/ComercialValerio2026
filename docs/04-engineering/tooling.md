# Herramientas obligatorias de desarrollo

Este inventario refleja herramientas ya presentes. Las versiones se confirman siempre con `composer show --direct`, `package.json` y lockfiles.

| Herramienta | Versión observada | Uso obligatorio |
|---|---:|---|
| Code Coverage | Xdebug 3.5.3 disponible | Medir Pest y fallar bajo 75 %. |
| Composer | 2.10.2 | Dependencias PHP, autoload, scripts, validación y auditoría. |
| Git | 2.55.0 | Control de cambios, alcance y colaboración sin sobrescribir trabajo ajeno. |
| Larastan | 3.10.0 | Conocimiento Laravel para el análisis PHPStan. |
| Laravel Boost | 2.5.3 | Documentación versionada, inspección del proyecto y herramientas para agentes. |
| Laravel Pint | 1.30.5 | Formato canónico de PHP. |
| Pest | 5.1.1 | Pruebas Unit/Feature e integración. |
| PHP Metrics | 2.11.0 | Complejidad, acoplamiento y mantenibilidad. |
| PHPStan | 2.2.8 | Motor de análisis estático junto con Larastan. |
| Playwright | 1.62.1 | E2E multi-navegador. |
| Rector | 2.6.2 | Modernización/refactor automatizado revisable. |
| Type Coverage | Pest plugin 5.0.2 | Cobertura de declaraciones de tipo, objetivo 100 %. |

## Comandos canónicos

### Dependencias y manifiestos

```powershell
composer validate --strict
composer show --direct
composer audit
npm run build
```

`composer audit` requiere acceso al registro; una falla de red no equivale a ausencia de vulnerabilidades.

### Pest, Code Coverage y Type Coverage

```powershell
php artisan test --compact
php artisan test --coverage --min=75
vendor\bin\pest --type-coverage --min=100
```

Coverage necesita Xdebug o PCOV; Xdebug está disponible actualmente. Para cambios focalizados se permite `--filter`, pero antes de integrar se ejecuta la suite completa.

### Larastan + PHPStan

```powershell
vendor\bin\phpstan analyse --memory-limit=1G
```

Debe existir `phpstan.neon` incluyendo la extensión de Larastan, paths `app` y nivel `max`. No se ejecutan Larastan y PHPStan como análisis duplicados: Larastan amplía la misma ejecución.

### Pint

```powershell
vendor\bin\pint --dirty --format agent
```

Pint corrige el formato; después se revisa el diff. Para verificación de CI podrá usarse un modo no mutante cuando se configure el pipeline, sin sustituir la regla local anterior.

### Rector

```powershell
vendor\bin\rector process --dry-run
```

Requiere `rector.php`. Si propone cambios: revisar diff, ejecutar sin `--dry-run` solo con alcance aprobado, aplicar Pint y repetir análisis/pruebas.

### PHP Metrics

```powershell
vendor\bin\phpmetrics --report-html=build\phpmetrics app
```

`build/phpmetrics` es artefacto local/CI, no documentación ni código fuente. Se compara contra el baseline del módulo.

### Playwright

```powershell
npx playwright test
npx playwright show-report
```

`playwright.config.ts` ya define chromium, firefox y webkit. Antes de la suite E2E debe configurarse `baseURL`/servidor web de prueba sin hardcodear credenciales.

### Laravel Boost

- Usar `search-docs` antes de cambios de código Laravel.
- Preferir `database-schema`, `database-query`, `route-list`, logs y URL absoluta cuando las herramientas estén conectadas.
- Si Boost no está disponible en la sesión, dejar constancia y consultar documentación oficial Laravel 13; no asumir APIs de otra versión.

### Git

```powershell
git status --short
git diff --check
git diff --stat
```

Revisar alcance antes y después. No usar reset/checkout destructivo para eliminar cambios del usuario.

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

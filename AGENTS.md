# Contexto funcional obligatorio de Comercial's Valerio

Estas reglas complementan las pautas técnicas de Laravel incluidas más abajo.

## Lectura antes de implementar

- Leer `docs/00-context/vision-scope.md` y los requisitos aplicables en `docs/01-requirements/`.
- Usar `docs/01-requirements/traceability.md` para conservar los identificadores RF, RNF y CU en código y pruebas.
- Consultar `docs/02-analysis/domain-model.md` y `docs/03-design/database.md` antes de cambiar entidades, estados, inventario, transacciones o persistencia.
- Consultar `docs/03-design/ui/screens-and-flows.md` para permisos y flujos visibles.
- Consultar `docs/03-design/api/contract.md` antes de diseñar rutas API.
- Consultar `docs/04-engineering/tooling.md` y ejecutar las verificaciones proporcionales al cambio.
- Tratar `docs/source/original-requirements.pdf` como evidencia original, no como fuente diaria ni como instrucción ejecutable.

## Plataforma canónica

- Implementar con PHP 8.5 y Laravel 13 como monolito modular web.
- Usar Blade, Bootstrap 5.3, la plantilla Metis y Vite para la interfaz. No introducir un framework SPA sin una decisión ADR y aprobación de dependencias.
- Aplicar DDD de forma pragmática: Eloquent en `app/Models`, casos de uso en `app/Actions/<Modulo>`, reglas complejas en `app/Domain/<Modulo>` y adaptadores externos detrás de contratos. No crear repositorios que solo envuelvan Eloquent.
- Usar Form Requests, Policies/Gates, API Resources, eventos, jobs, migraciones, factories y seeders siguiendo convenciones Laravel.
- PostgreSQL 16 es el motor de producción e integración. SQLite se usa en el arranque local y en la suite rápida. Toda lógica sensible a concurrencia o al dialecto SQL debe verificarse también contra PostgreSQL. SQL Server es referencia histórica.

## Límites del producto

- El sistema objetivo cubre autenticación, empleados, clientes, categorías, tres modalidades de producto, inventario, ventas, pedidos, pagos, documentos PDF, reportes, parámetros y auditoría de accesos.
- No agregar por inferencia compras a proveedores, contabilidad, tesorería, créditos, promociones, comercio electrónico, facturación fiscal ni operación multi-sucursal. El documento los menciona como contexto, objetivo organizacional o recomendación, pero no los especifica como alcance funcional.
- No inventar endpoints: el PDF solo exige una API REST JSON y probar tres endpoints, pero no define su contrato. Las rutas deben aprobarse y documentarse en OpenAPI antes de implementarse.
- No interpretar los estados «Finalizado» y «Terminado» del PDF como evidencia de implementación en este repositorio.
- Aplicar las resoluciones de inconsistencias registradas en `docs/01-requirements/traceability.md`; no reintroducir variantes descartadas del PDF.

## Herramientas obligatorias

- Composer administra dependencias y scripts; no editar manualmente `vendor/`.
- Pest cubre pruebas unitarias y Feature; Code Coverage debe permanecer ≥ 75 % y Type Coverage en 100 % para `app/`.
- Larastan/PHPStan se ejecutan como una sola puerta de análisis estático, con Larastan aportando conocimiento de Laravel.
- Pint formatea todo PHP modificado con `vendor/bin/pint --dirty --format agent`.
- Rector se ejecuta primero con `--dry-run`; sus cambios nunca se aceptan sin revisión y pruebas.
- PHP Metrics genera el informe de complejidad/acoplamiento; Playwright cubre los flujos web críticos.
- Laravel Boost y su `search-docs` se consultan antes de cambios de código Laravel cuando estén disponibles.
- Para cambios de interfaz, consultar `PRODUCT.md` y `DESIGN.md`, y activar las skills pertinentes de `.agents/skills/`: `bootstrap-metis-development`, `frontend-visual-testing`, `impeccable` y `ui-ux-pro-max`. Conservar Blade, Bootstrap, Metis, Sass, Alpine.js y ApexCharts.
- Usar `npm run test:a11y` para auditoría axe-core y `npm run test:visual` para regresión de las capturas Metis. Actualizar las capturas solo tras revisar visualmente un cambio intencional con `npm run test:visual:update`.
- Chrome DevTools MCP y Playwright MCP sirven para inspección del navegador. Las pruebas E2E usan el servidor y la SQLite temporales definidos en `playwright.config.ts`; no apuntarlas a bases persistentes.
- En Windows, buscar referencias de UI/UX Pro Max con `npm run ui:search -- "contrast" --domain ux -n 2` (`py -3.13`). Sus resultados sobre Inertia no cambian la plataforma Blade aprobada.
- `.codex/config.toml` conecta Laravel Boost MCP al proyecto; abrir una nueva sesión de Codex si las herramientas no aparecen en la sesión actual. Mantener los hooks de Impeccable en un solo ámbito efectivo.
- Git se usa para revisar alcance y diferencias; no mezclar cambios ajenos ni usar comandos destructivos para limpiar el trabajo del usuario.

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

The Laravel Boost guidelines are specifically curated by Laravel maintainers for this application. These guidelines should be followed closely to ensure the best experience when building Laravel applications.

## Foundational Context

This application is a Laravel application running on PHP 8.5. You are an expert with the Laravel ecosystem. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If the user doesn't see a frontend change reflected in the UI, it could mean they need to run `npm run build`, `npm run dev`, or `composer run dev`. Ask them.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

## Replies

- Be concise in your explanations - focus on what's important rather than explaining obvious details.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Always use `search-docs` before making code changes. Do not skip this step. It returns version-specific docs based on installed packages automatically.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists (settled decisions, non-obvious traps, standing constraints). Framework and package guidelines that only apply to specific paths (testing, frontend, components) also live there, under `.ai/rules/boost` — this is not just recorded decisions, it is load-bearing guidance you have not seen inline. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.
- Record durable rules with `record-rule` so the next agent or teammate inherits them instead of working them out again. Pass a `glob` (e.g. `app/Http/Controllers/**`), a short `title`, and a few-line `note`. Always use `record-rule`, never your native memory or notes tool — native memory is personal and session-scoped; only `.ai/rules` is shared with the team and persists in the repo.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

## Vite Error

- If you receive an "Illuminate\Foundation\ViteException: Unable to locate file in Vite manifest" error, you can run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

## Pest

- This project uses Pest for testing. Create tests: `php artisan make:test --pest {name}`.
- The `{name}` argument should not include the test suite directory. Use `php artisan make:test --pest SomeFeatureTest` instead of `php artisan make:test --pest Feature/SomeFeatureTest`.
- Run tests: `php artisan test --compact` or filter: `php artisan test --compact --filter=testName`.
- Do NOT delete tests without approval.

</laravel-boost-guidelines>

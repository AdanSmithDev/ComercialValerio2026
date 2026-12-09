# Desarrollo local

## Requisitos

- PHP 8.5 con extensiones requeridas por Laravel; Composer exige `^8.5`.
- Composer 2.
- Node.js y npm para Vite/Bootstrap/Playwright.
- Git.
- SQLite para ejecución local inmediata. PostgreSQL 16 requiere `pdo_pgsql` para usar una base local persistente.
- Para integración SQL Server: Microsoft SQL Server, ODBC Driver y `pdo_sqlsrv` compatible con PHP.

Versiones verificadas el 2026-12-03: PHP 8.5.13, Composer 2.11.3, Node 24.22.3, npm 12.2.3 y Laravel 13.45.0. Confirmar el entorno real con `php -v`, `Get-Command php`, `php --ini` y los lockfiles. El PHP de una terminal no garantiza que otro servidor o cliente MCP use ese mismo ejecutable.

## Instalación inicial

```powershell
composer setup
```

El script actual instala Composer, crea `.env` si falta, genera `APP_KEY`, migra la base configurada, instala npm y compila assets. Antes de ejecutarlo contra una base compartida, revisar `DB_*`.

## Ejecución

```powershell
composer run dev
```

Laravel coordina los procesos definidos por el comando `php artisan dev`; Vite se puede ejecutar por separado con `npm run dev` cuando corresponda.

## Configuración local canónica

- `APP_ENV=local`, `APP_DEBUG=true` solo local.
- `APP_LOCALE=es`, `APP_FALLBACK_LOCALE=es` y `APP_TIMEZONE=America/Lima` cuando esas opciones se incorporen a configuración.
- `DB_CONNECTION=sqlite` y archivo local para desarrollo rápido. Para PostgreSQL, configurar `DB_CONNECTION=pgsql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` y `DB_PASSWORD` en el `.env` local.
- `HASH_DRIVER=argon2id` para aproximar producción.
- `QUEUE_CONNECTION=sync` permite desarrollo simple; trabajos de cola se prueban además con el driver productivo.
- Documentos en disk privado local; nunca dentro de `public/`.

No se versiona `.env`, bases locales, tokens, PDFs generados ni credenciales.

## SQL Server de integración

Configurar una base aislada con `DB_CONNECTION=sqlsrv`, host, puerto, base, usuario, contraseña y opciones TLS apropiadas. Para la auditoría se cargó `pdo_sqlsrv` de Microsoft para PHP 8.5 únicamente en los procesos de comprobación y se verificó la migración en SQL Server 2022 Express.

La suite rápida fuerza SQLite en `phpunit.xml`. La integración futura de los flujos de inventario requiere una configuración de pruebas para SQL Server con nombre de base comprobado y credenciales restringidas.

Las pruebas SQL Server son obligatorias para stock concurrente, decimales, collation, JSON, índices y FKs.

## Datos semilla

La semilla funcional debe crear cuenta raíz, Cliente Genérico, métodos de pago y parámetros definidos en `docs/03-design/database.md`. Factories producen datos para pruebas; no se insertan modelos manualmente con Tinker salvo diagnóstico autorizado.

## Comandos de orientación

```powershell
php artisan about
php artisan route:list --except-vendor
php artisan config:show database.default
composer show --direct
npm run build
```

Las verificaciones completas están en [tooling.md](tooling.md): ejecutar `composer quality`, `npm run build` y `npm run test:e2e`. `composer setup` instala y prepara el proyecto; no sustituye estas verificaciones.

## Restricciones

- No instalar dependencias sin aprobación.
- No copiar el esquema SQL destructivo del PDF.
- No diseñar código para SQLite ignorando SQL Server.
- No ejecutar migraciones destructivas sobre bases no efímeras.
- No agregar carpetas base fuera de la arquitectura aprobada sin ADR/permiso.

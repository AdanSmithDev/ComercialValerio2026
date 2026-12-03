# Desarrollo local

## Requisitos

- PHP 8.5 recomendado (el proyecto admite `^8.3`) con extensiones requeridas por Laravel.
- Composer 2.
- Node.js y npm para Vite/Tailwind/Playwright.
- Git.
- SQLite para ejecución local inmediata.
- Para integración SQL Server: Microsoft SQL Server, ODBC Driver y extensiones `pdo_sqlsrv`/`sqlsrv` compatibles con PHP.

Versiones observadas al normalizar esta documentación: PHP 8.5.9, Composer 2.10.2, Node 24.11.1, npm 11.6.2, Git 2.55.0 y Laravel 13.25. Deben verificarse con los manifiestos, no fijarse por memoria.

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
- `DB_CONNECTION=sqlite` y archivo local para desarrollo rápido.
- `HASH_DRIVER=argon2id` para aproximar producción.
- `QUEUE_CONNECTION=sync` permite desarrollo simple; trabajos de cola se prueban además con el driver productivo.
- Documentos en disk privado local; nunca dentro de `public/`.

No se versiona `.env`, bases locales, tokens, PDFs generados ni credenciales.

## SQL Server de integración

Configurar una base aislada con `DB_CONNECTION=sqlsrv`, host, puerto, base, usuario, contraseña y opciones TLS apropiadas. Ejecutar:

```powershell
php artisan migrate:fresh --seed --env=testing
php artisan test --compact
```

`migrate:fresh` solo se usa en una base de pruebas confirmada, nunca en producción o datos compartidos. Las pruebas SQL Server son obligatorias para stock concurrente, decimales, collation, JSON, índices y FKs.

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

Las verificaciones completas están en `tooling.md`; no se consideran parte de setup hasta que existan sus archivos de configuración.

## Restricciones

- No instalar dependencias sin aprobación.
- No copiar el esquema SQL destructivo del PDF.
- No diseñar código para SQLite ignorando SQL Server.
- No ejecutar migraciones destructivas sobre bases no efímeras.
- No agregar carpetas base fuera de la arquitectura aprobada sin ADR/permiso.

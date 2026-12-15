# Desarrollo local

## Requisitos

- PHP 8.5 con extensiones requeridas por Laravel; Composer exige `^8.5`.
- Composer 2.
- Node.js y npm para Vite/Bootstrap/Playwright.
- Git.
- SQLite para ejecución local inmediata. PostgreSQL 16 y `pdo_pgsql` para integración y datos locales persistentes.

Versiones verificadas el 2026-12-03: PHP 8.5.13, Composer 2.11.3, Node 24.22.3, npm 12.2.3 y Laravel 13.45.0. Confirmar el entorno real con `php -v`, `Get-Command php`, `php --ini` y los lockfiles. El PHP de una terminal no garantiza que otro servidor o cliente MCP use ese mismo ejecutable.

## Instalación inicial

```powershell
composer setup
```

El script instala las dependencias de Composer, crea `.env` si falta, genera `APP_KEY`, migra la base configurada, instala npm y compila assets. Si es la primera ejecución con PostgreSQL, copia `.env.example` a `.env` y configura la conexión antes de correr `composer setup`.

## Ejecución

```powershell
composer run dev
```

Laravel coordina los procesos definidos por el comando `php artisan dev`; Vite se puede ejecutar por separado con `npm run dev` cuando corresponda.

## Configuración local canónica

- `APP_ENV=local`, `APP_DEBUG=true` solo local.
- `APP_LOCALE=es`, `APP_FALLBACK_LOCALE=es` y `APP_TIMEZONE=America/Lima` cuando esas opciones se incorporen a configuración.
- El ejemplo de entorno usa `DB_CONNECTION=pgsql`. Configurar `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` y `DB_PASSWORD`. Para el arranque rápido, configurar `DB_CONNECTION=sqlite` y quitar `DB_DATABASE` y `DB_URL` para usar `database/database.sqlite`. Si Artisan solicita crear el archivo, confirmar su creación o crearlo vacío antes de migrar.
- `HASH_DRIVER=argon2id` para aproximar producción.
- `QUEUE_CONNECTION=sync` permite desarrollo simple; trabajos de cola se prueban además con el driver productivo.
- Documentos en disk privado local; nunca dentro de `public/`.

No se versiona `.env`, bases locales, tokens, PDFs generados ni credenciales.

## PostgreSQL local con Docker Compose

El servicio `postgres` ejecuta PostgreSQL 16 con un volumen propio y un puerto publicado en loopback. Proporcionar una contraseña local mediante `PG_LOCAL_PASSWORD` en el entorno del proceso o en el `.env` ignorado por Git.

```powershell
docker compose up -d --wait postgres
```

Para conectar Laravel al contenedor, usar `DB_HOST=127.0.0.1`, `DB_PORT=55432`, `DB_DATABASE=cv_comercial_valerio`, `DB_USERNAME=valerio_owner` y la misma contraseña local. Aplicar el esquema con `php artisan migrate --no-interaction` y los catálogos de instalación con `php artisan db:seed --no-interaction`. [Imagen oficial de PostgreSQL](https://hub.docker.com/_/postgres).
## PostgreSQL de integración

Crear una base desechable llamada `cv_pgsql_test` en un PostgreSQL local o en un contenedor expuesto a loopback. Su cuenta de pruebas debe ser dueña exclusivamente de esa base. Definir `PG_TEST_HOST` como `127.0.0.1` o `::1`, y proporcionar `PG_TEST_PORT`, `PG_TEST_USERNAME` y `PG_TEST_PASSWORD` a través del entorno del proceso.

```powershell
composer test:pgsql
```

`phpunit.postgresql.xml` y el caso base de esa suite fijan el nombre de la base y construyen la conexión con las variables de prueba. La suite recrea el esquema `public` una vez por ejecución y usa una misma base en serie. `phpunit.xml` conserva la suite rápida en SQLite en memoria.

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
- Verificar las reglas nativas de persistencia y concurrencia en PostgreSQL.
- No ejecutar migraciones destructivas sobre bases no efímeras.
- No agregar carpetas base fuera de la arquitectura aprobada sin ADR/permiso.

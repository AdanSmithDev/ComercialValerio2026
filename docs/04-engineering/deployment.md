# Despliegue Laravel

## Topología canónica

```mermaid
flowchart TB
    U["Navegadores soportados"] -->|HTTPS| W["Servidor web\npublic/ como document root"]
    W --> P["Laravel 13 / PHP 8.5"]
    P --> D["PostgreSQL 16"]
    P --> S["Storage privado de documentos"]
    P --> Q["Cola"]
    C["Scheduler cron\nartisan schedule:run"] --> P
    Q --> X["Workers\nPDF, WhatsApp, reportes"]
    B["Backup diario"] --> D
    B --> S
```

El proveedor puede ser administrado o infraestructura propia. Debe ofrecer PHP con `pdo_pgsql`, PostgreSQL 16 con el parche menor vigente, workers, scheduler, storage privado y recuperación. Al 9 de diciembre de 2026, PostgreSQL 16.16 incluye correcciones de seguridad posteriores a 16.12. [Política y versiones vigentes de PostgreSQL](https://www.postgresql.org/support/versioning/).

## Requisitos operativos

- Ventana de servicio: 07:00-21:00, disponibilidad mensual 99 %.
- HTTPS obligatorio; `APP_DEBUG=false`.
- Document root apuntando exclusivamente a `public/`.
- Escritura limitada a `storage/` y `bootstrap/cache/`.
- PostgreSQL accesible desde la red autorizada de la aplicación y de administración.
- Worker supervisado y scheduler ejecutado cada minuto.
- Storage privado persistente para comprobantes, órdenes y reportes.
- Logs rotatorios con retención 90 días.

## Configuración externa

- `APP_KEY`, URL, entorno, locale y zona horaria.
- `DB_CONNECTION=pgsql`, `DB_HOST` con el nombre certificado del servidor, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` y `DB_PASSWORD`. Para TLS, configurar `DB_SSLMODE=verify-full` y `DB_SSLROOTCERT` cuando el proveedor requiera una CA específica. [Verificación TLS en PostgreSQL](https://www.postgresql.org/docs/16/libpq-ssl.html).
- Driver/configuración de sesión, cache, cola y filesystem.
- `HASH_DRIVER=argon2id`.
- Proveedor/secretos de WhatsApp y correo si se incorporan.
- Límites de rate limiting y observabilidad.

No se incluyen IP, secretos ni rutas absolutas del entorno en Git.

## Preparación de PostgreSQL

El operador provisiona una base dedicada con dos cuentas. La cuenta de migraciones es dueña de la base y de las tablas. La cuenta web se crea con autenticación SCRAM, o con el mecanismo administrado del proveedor, sin superusuario, creación de roles o bases, replicación, ni membresía en el rol dueño. Laravel utiliza esta segunda cuenta en los procesos web, workers y scheduler.

`database/postgresql-runtime.sql` valida que el rol de ejecución carezca de permisos administrativos y de modificación sobre los históricos. Si detecta una concesión previa incompatible, revierte la preparación del rol.

En una instalación inicial, la cuenta dueña ejecuta `php artisan migrate --force`, `php artisan db:seed --force` y el comando interactivo `php artisan app:bootstrap-administrator`. A continuación aplica los permisos del rol web. El servicio libpq `valerio_owner` debe apuntar a la base dedicada y obtener su credencial del entorno de despliegue.

```sh
psql "service=valerio_owner" -v runtime_role=valerio_app -f database/postgresql-runtime.sql
```

Al agregar una tabla o ampliar una operación, revisar los permisos que necesita el proceso web. Las migraciones usan las credenciales de la cuenta dueña en un proceso aislado. Generar la caché de configuración con las credenciales de ejecución, para que la aplicación y los workers arranquen con la cuenta acotada.

## Promoción de la base con datos

Usar el mismo esquema validado y un respaldo lógico del conjunto de datos aprobado. La base local contiene 284 productos de `ProductBatches.sql`, cuyo encabezado los identifica como ejemplos, además de ocho productos, tres categorías y tres clientes marcados `[Prueba]`. Conciliar las existencias físicas, los catálogos e identidades antes de aprobar la copia de producción.

Restaurar primero en una base vacía de preproducción con `--no-owner --no-privileges`. Aplicar las migraciones pendientes como dueño, crear credenciales propias del destino y ejecutar `database/postgresql-runtime.sql` para el rol web. Verificar TLS, codificación UTF-8, collation, orden y búsqueda de nombres, recuentos, saldos de kardex, secuencias, integridad y operaciones de Laravel con esa cuenta. El [plan de pruebas](../05-validation/test-plan.md) registra el alcance del ensayo local.

## Proceso de liberación

1. Verificar puertas de `quality-and-testing.md` en el commit exacto.
2. Crear respaldo y comprobar espacio y estado de PostgreSQL y del storage.
3. Instalar dependencias de producción con lockfiles y compilar assets.
4. Activar mantenimiento si la migración no es compatible en línea.
5. Ejecutar migraciones versionadas con `--force` como dueño y aplicar los cambios de permisos requeridos.
6. Limpiar/crear cachés de producción con `php artisan optimize`.
7. Reiniciar workers para cargar el nuevo código.
8. Desactivar mantenimiento y probar login, catálogo e inventario. Agregar las pruebas de ventas, pedidos y descargas cuando esos flujos estén habilitados.
9. Monitorear logs, jobs y latencia; conservar procedimiento de rollback.

Ningún paso autoriza `migrate:fresh`, borrar storage o sobrescribir `.env`.

## Backup y recuperación

- Respaldos base y archivado continuo de WAL para recuperar a un punto en el tiempo. En un servicio administrado, habilitar y verificar su capacidad equivalente. Coordinar la versión de los documentos privados con el punto de recuperación. [Recuperación a un punto en el tiempo](https://www.postgresql.org/docs/16/continuous-archiving.html).
- Almacenar copias cifradas fuera del servidor principal. La operación define la retención y verifica cada ejecución.
- Generar un respaldo lógico para comprobar la restauración de esquema y datos. Usar servicios libpq configurados para la cuenta de respaldo y para una base de restauración vacía, aislada y propiedad de su cuenta de prueba.

```sh
pg_dump --format=custom --file=valerio.dump "service=valerio_backup"
pg_restore --exit-on-error --single-transaction --no-owner --no-privileges \
  --dbname="service=valerio_restore_test" valerio.dump
```

- Ensayar la restauración cada mes. Verificar conteos, última transacción, secuencias, restricciones y hashes de documentos. Reaplicar los permisos con la cuenta dueña cuando se restaure sin ACL. [Respaldo lógico de PostgreSQL](https://www.postgresql.org/docs/16/app-pgdump.html).
- RPO: ninguna transacción confirmada perdida según RNF-002.
- Verificar ese RPO mediante replicación síncrona u otra garantía de durabilidad del proveedor frente a los fallos contemplados. El archivado de WAL por segmentos puede dejar cambios recientes pendientes de copiar.
- RTO: servicio y última transacción recuperados en ≤ 10 minutos.
- La evidencia registra fecha, duración, punto restaurado, verificación de hashes y responsable.

## Salud y monitoreo

- Health endpoint de Laravel y verificación de base/cola/storage sin exponer secretos.
- Alertas por errores HTTP, jobs fallidos, poco espacio, backup fallido y p95 fuera de RNF-001.
- Correlation ID entre solicitud, logs, eventos y jobs.
- Métricas de transacciones, cancelaciones, bloqueos de stock y generación de reportes.

## Compatibilidad

Playwright valida Chromium, Firefox y WebKit. El servidor debe cumplir los requisitos oficiales de Laravel 13; la aplicación no necesita instalar software en los equipos cliente.

Referencia: [despliegue oficial de Laravel 13](https://laravel.com/docs/13.x/deployment).

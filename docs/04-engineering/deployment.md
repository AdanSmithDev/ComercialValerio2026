# Despliegue Laravel

## Topología canónica

```mermaid
flowchart TB
    U["Navegadores soportados"] -->|HTTPS| W["Servidor web\npublic/ como document root"]
    W --> P["Laravel 13 / PHP 8.5"]
    P --> D["Microsoft SQL Server"]
    P --> S["Storage privado de documentos"]
    P --> Q["Cola"]
    C["Scheduler cron\nartisan schedule:run"] --> P
    Q --> X["Workers\nPDF, WhatsApp, reportes"]
    B["Backup diario"] --> D
    B --> S
```

El proveedor de hosting no se fija todavía. Puede ser servidor administrado, Forge/Cloud compatible o infraestructura propia, siempre que cumpla PHP, SQL Server, workers, scheduler, storage y recuperación. Docker no es obligatorio.

## Requisitos operativos

- Ventana de servicio: 07:00-21:00, disponibilidad mensual 99 %.
- HTTPS obligatorio; `APP_DEBUG=false`.
- Document root apuntando exclusivamente a `public/`.
- Escritura limitada a `storage/` y `bootstrap/cache/`.
- SQL Server accesible solo desde la aplicación/red autorizada.
- Worker supervisado y scheduler ejecutado cada minuto.
- Storage privado persistente para comprobantes, órdenes y reportes.
- Logs rotatorios con retención 90 días.

## Configuración externa

- `APP_KEY`, URL, entorno, locale y zona horaria.
- Conexión SQL Server y opciones de cifrado.
- Driver/configuración de sesión, cache, cola y filesystem.
- `HASH_DRIVER=argon2id`.
- Proveedor/secretos de WhatsApp y correo si se incorporan.
- Límites de rate limiting y observabilidad.

No se incluyen IP, secretos ni rutas absolutas del entorno en Git.

## Proceso de liberación

1. Verificar puertas de `quality-and-testing.md` en el commit exacto.
2. Crear backup y comprobar espacio/estado de SQL Server y storage.
3. Instalar dependencias de producción con lockfiles y compilar assets.
4. Activar mantenimiento si la migración no es compatible en línea.
5. Ejecutar migraciones versionadas con `--force`.
6. Limpiar/crear cachés de producción con `php artisan optimize`.
7. Reiniciar workers para cargar el nuevo código.
8. Desactivar mantenimiento y ejecutar smoke tests de login, producto, venta, pedido y descarga autorizada.
9. Monitorear logs, jobs y latencia; conservar procedimiento de rollback.

Ningún paso autoriza `migrate:fresh`, borrar storage o sobrescribir `.env`.

## Backup y recuperación

- Backup completo diario de SQL Server y documentos privados de forma coordinada.
- Retención y copia fuera del servidor principal definidas por operación antes de producción.
- Restauración manual probada cada mes en entorno aislado.
- RPO: ninguna transacción confirmada perdida según RNF-002.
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

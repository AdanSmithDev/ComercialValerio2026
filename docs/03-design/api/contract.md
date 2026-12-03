# Criterios para el futuro contrato API REST v1

## Estado y alcance

Base de diseño para RNF-006. La UI Blade no depende de esta API. El PDF exige una API REST JSON y validar tres endpoints, pero no define recursos, rutas, payloads ni autenticación. Por tanto, este documento no crea endpoints: la especificación OpenAPI deberá aprobarlos antes de implementar rutas API.

Base: `/api/v1`. Formato: JSON UTF-8. Fechas/horas: ISO 8601 con zona. Dinero: string decimal con dos posiciones; nunca `float`. Identificadores: enteros opacos.

Autenticación prevista: tokens Laravel Sanctum con abilities; instalar Sanctum requiere aprobación de dependencia. Mientras no exista autenticación API, estas rutas no se publican externamente.

## Envoltorios

Éxito individual:

```json
{"data": {}}
```

Colección:

```json
{"data": [], "links": {}, "meta": {}}
```

Error:

```json
{
  "message": "Descripción segura",
  "code": "STABLE_MACHINE_CODE",
  "errors": {}
}
```

Códigos HTTP: `200` consulta/actualización, `201` creación, `204` acción sin cuerpo, `401` no autenticado, `403` no autorizado, `404` inexistente, `409` conflicto de estado/stock/idempotencia, `422` validación y `429` límite.

## Decisiones que debe contener OpenAPI

Antes de implementar la API se deben seleccionar tres capacidades representativas, enlazarlas con RF/CU y definir para cada una método, ruta, Policy, entrada, salida, errores, paginación e idempotencia. La selección debe cubrir al menos una consulta y una escritura transaccional, pero sus nombres y rutas no se infieren en esta fase.

Las transiciones de estado deberán modelarse como acciones explícitas y no como una actualización genérica del campo `status`. Los endpoints transaccionales deberán indicar si exigen `Idempotency-Key`.

## Versionado y compatibilidad

- Cambios aditivos compatibles permanecen en v1.
- Renombrar/eliminar campos, cambiar semántica o estados requiere v2 y periodo de convivencia.
- La salida se construye con Laravel API Resources.
- Los errores usan `code` estable y mensajes humanos en español.
- Paginación obligatoria en colecciones; filtros desconocidos se rechazan con `422`.

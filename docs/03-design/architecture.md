# Arquitectura canónica Laravel

## Decisión

Comercial's Valerio se implementará como un **monolito modular web con Laravel 13 y PHP 8.5**. Sustituye completamente el cliente Swing, JAR, JAX-RS, WildFly, WAR, JPA y EclipseLink del PDF.

El monolito modular reduce complejidad operativa para un negocio con hasta tres usuarios concurrentes, conserva transacciones locales fuertes y permite separar módulos sin desplegar microservicios. DDD se aplica de forma pragmática al lenguaje, invariantes y límites de negocio; no se replica la estructura Java ni se abstrae Eloquent sin necesidad.

## Vista de ejecución

```mermaid
flowchart LR
    B["Navegador\nBlade + Bootstrap + JavaScript"] -->|HTTPS| L["Aplicación Laravel 13\nWeb + API v1 + Actions + Domain"]
    L -->|Eloquent / PDO PostgreSQL| S["PostgreSQL 16"]
    L --> Q["Cola y scheduler"]
    Q --> F["PDF / WhatsApp / reportes"]
    L --> FS["Storage privado"]
```

- La UI usa sesiones Laravel y CSRF.
- La API vive bajo `/api/v1`, responde JSON mediante API Resources y autentica mediante tokens personales de Sanctum.
- PostgreSQL es la base de producción e integración. SQLite se usa para arranque local y pruebas rápidas. Los cambios de concurrencia y SQL se validan en PostgreSQL.
- PDFs, reportes y documentos son privados y se descargan mediante autorización.
- Envíos externos y exportaciones pesadas se procesan en cola después de confirmar la transacción de negocio.

## Módulos de negocio

| Módulo | Responsabilidad | RF principales |
|---|---|---|
| Access | Autenticación, bloqueo, roles y bitácora | RF-001…005 |
| People | Empleados y clientes | RF-006…013, RF-044 |
| Catalog | Categorías, productos, tallas y presentaciones | RF-014…026, RF-048 |
| Inventory | Entradas, ajustes, movimientos y alertas | RF-027…029, RF-039 |
| Sales | Ventas, pagos, cancelación y comprobante | RF-030…033, RF-040, RF-042 |
| Orders | Pedidos a domicilio/especiales, entrega, cancelación y orden | RF-034…038, RF-041, RF-042 |
| Reporting | Reportes diario, mensual y rotación | RF-043, RF-046, RF-047 |
| Settings | Parámetros operativos | RF-003, RF-037, RF-045, RF-048 |

Los módulos son namespaces y convenciones dentro de una sola aplicación; no son paquetes Composer ni servicios independientes.

## Organización futura del código

Se conservan las carpetas estándar de Laravel y se agrupa por módulo dentro de ellas:

```text
app/
  Actions/<Module>/              # un caso de uso por clase invocable
  Domain/<Module>/               # enums, value objects y servicios de reglas complejas
  Events/<Module>/               # hechos de negocio ya confirmados
  Http/Controllers/<Module>/     # adaptación HTTP; controladores delgados
  Http/Requests/<Module>/        # validación y autorización de entrada
  Http/Resources/<Module>/       # representación JSON v1
  Jobs/<Module>/                 # PDF, WhatsApp, exportaciones y tareas reintentables
  Listeners/<Module>/            # reacciones desacopladas
  Models/                        # Eloquent Models y relaciones
  Policies/                      # autorización server-side
  Providers/                     # bindings solo cuando existen interfaces reales
database/
  factories/
  migrations/
  seeders/
resources/
  views/<module>/                # páginas y componentes Blade
  css/ and js/                   # Metis/Bootstrap/Vite y comportamiento progresivo
routes/
  web.php                        # UI con sesión
  api.php                        # API /api/v1
tests/
  Feature/<Module>/
  Unit/<Module>/
e2e/                             # Playwright
```

No se crea `RepositoryInterface` para cada Model. Se usa Eloquent directamente en Actions y consultas; se introduce una interfaz únicamente al intercambiar un proveedor externo o cuando dos implementaciones reales lo justifican.

## Flujo de una solicitud

```mermaid
flowchart LR
    R["Route + middleware"] --> C["Controller"]
    C --> V["Form Request\nvalidate + authorize"]
    V --> A["Action del caso de uso"]
    A --> D["Reglas Domain / Enums / Value Objects"]
    A --> E["Eloquent + DB transaction"]
    E --> O["Blade redirect/view o API Resource"]
    E --> EV["Evento after commit"]
    EV --> J["Job en cola"]
```

- Controllers traducen HTTP y no implementan reglas de negocio.
- Form Requests normalizan, validan y autorizan la entrada.
- Actions representan CU/RF y delimitan la transacción.
- Policies/Gates son la autoridad de permisos; ocultar botones es solo presentación.
- API Resources estabilizan la salida JSON y evitan exponer Models directamente.

## Transacciones y concurrencia

Registro/edición/cancelación de ventas y pedidos, ajustes, reserva/reversión de stock y cambios de umbral se ejecutan con `DB::transaction`. Las filas de producto/talla afectadas se leen con `lockForUpdate` en un orden determinista antes de validar y modificar stock. El job de PDF/WhatsApp se despacha después del commit y nunca decide si la transacción comercial fue válida.

Todas las operaciones deben ser idempotentes ante doble clic/reintento HTTP mediante token de idempotencia o restricción única cuando exista riesgo de duplicar una transacción.

## Seguridad

- Guard web de sesión para Blade; expiración y regeneración de sesión al autenticar.
- `HASH_DRIVER=argon2id`; nunca guardar ni registrar contraseñas provisionales.
- Rate limiter para intentos, más campos persistentes de contador/bloqueo para cumplir RF-003.
- Policies por recurso y permisos definidos en reglas de negocio.
- CSRF, cookies seguras y HTTPS en producción.
- Auditoría append-only con acceso exclusivo de Administrador.
- Descargas firmadas o controladas por Controller/Policy; documentos fuera de `public/`.

## UI y API

- UI: Blade renderizado en servidor, Bootstrap 5.3 con Metis, Vite 8 y JavaScript progresivo. No SPA.
- API: criterios iniciales en `docs/03-design/api/contract.md`; las rutas requieren contrato OpenAPI previo y no son una dependencia interna obligatoria de la UI.
- La misma Action de aplicación sirve a Controller web y API para evitar reglas duplicadas.
- Los jobs de comprobantes reutilizan el PDF privado. WhatsApp usa un contrato de proveedor con simulador predeterminado y un adaptador de Meta sujeto a activación autorizada.

## Observabilidad

- Logs estructurados con contexto de usuario, RF/CU, transacción y correlation ID; nunca secretos ni datos de contraseña.
- Eventos WARN/ERROR respetan RNF-001.
- Métricas mínimas: latencia p50/p95, errores, jobs fallidos, tiempo de reporte, restauraciones y stock rechazado por concurrencia.

## Referencias técnicas oficiales

- [Ciclo de vida de Laravel 13](https://laravel.com/docs/13.x/lifecycle)
- [Contenedor de servicios](https://laravel.com/docs/13.x/container)
- [Frontend con Blade y Vite](https://laravel.com/docs/13.x/frontend)
- [Validación mediante Form Requests](https://laravel.com/docs/13.x/validation#form-request-validation)
- [Transacciones y bloqueos pesimistas](https://laravel.com/docs/13.x/queries#pessimistic-locking)
- [Hashing Argon2id](https://laravel.com/docs/13.x/hashing)

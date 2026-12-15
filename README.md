# Comercial's Valerio

Aplicación web de gestión administrativa, comercial y logística para Comercial's Valerio, tienda familiar ubicada en El Sauce, Valle Chipillico, Las Lomas, Piura. El sistema sustituirá los registros manuales mediante información centralizada y trazable para acceso, empleados, clientes, catálogo, inventario, ventas, pedidos, pagos, comprobantes, reportes y parámetros.

## Plataforma canónica

- PHP 8.5 y Laravel 13.
- Monolito modular con arquitectura Laravel convencional y DDD pragmático para reglas complejas.
- Blade para renderizado del servidor, Bootstrap 5.3 y estilos Metis para la interfaz, y Vite 8 para recursos.
- Eloquent y migraciones Laravel como modelo ejecutable de persistencia.
- PostgreSQL 16 en producción, integración y desarrollo con datos persistentes. SQLite para el arranque local y las pruebas rápidas. [Decisión de arquitectura](docs/04-engineering/adr/0002-database-environments.md).
- Pest para pruebas PHP y Playwright para flujos de navegador.

El diseño Java/Swing/WildFly del PDF queda reemplazado. Solo se conservan del documento original los requisitos, reglas de negocio, casos de uso y modelo conceptual que fueron normalizados en `docs/`.

## Inicio rápido

Prepara la conexión en `.env` antes de instalar. El ejemplo apunta a PostgreSQL. La guía incluye el servicio Docker y el arranque rápido con SQLite. [Configuración local](docs/04-engineering/local-development.md).

```powershell
composer setup
composer run dev
```

Comandos habituales:

```powershell
composer test
composer quality
composer test:pgsql
npm run build
npm run test:e2e
php artisan route:list --except-vendor
```

Consulta la [configuración local](docs/04-engineering/local-development.md), el [estado de los requisitos publicados](docs/01-requirements/traceability.md#estado-de-implementación) y las [herramientas de auditoría](docs/04-engineering/tooling.md).

## Clientes (RF-010 a RF-013)

Tras `php artisan migrate --no-interaction` y `php artisan db:seed --class=GenericCustomerSeeder --no-interaction`, inicia sesión como Administrador o Empleado y abre `/customers`. Desde **Nuevo cliente** registra nombres, apellidos, DNI de 8 dígitos, dirección y teléfono opcional. La lista permite buscar por nombre, teléfono o DNI, editar y cambiar el estado mediante confirmación. Una baja conserva el registro; el Cliente Genérico queda protegido contra cambios desde la interfaz.

Para probar un error, repite un DNI ya registrado: el formulario señala el campo y no crea otra persona. El recorrido vive en `CustomerController`, `SaveCustomer`, las solicitudes de `app/Http/Requests/Customers`, `CustomerPolicy` y `resources/views/customers`; lo comprueban `CustomerManagementTest` y `e2e/customers.spec.ts`.

## Caja y ventas

Con la conexión PostgreSQL del proyecto y las migraciones aplicadas, inicia sesión con una cuenta activa y abre **Caja**. Añade productos, selecciona el cliente y los medios de pago, y confirma la venta. Desde **Ventas** consulta el detalle o cancela con un motivo para devolver las existencias. El [estado de implementación](docs/01-requirements/implementation-status.md) identifica qué funciones faltan para completar la demo.

En **Pedidos** puedes registrar uno a domicilio o especial, editarlo mientras está en proceso y registrar su entrega y pago o su cancelación. Las órdenes y los comprobantes se abren como PDF. Los usuarios administradores pueden consultar **Reportes** y exportar las vistas diaria, mensual y de rotación.

El trabajador de Laravel procesa los PDF después de confirmar la operación. En arranques locales con `php artisan serve`, usa también `php artisan queue:work --no-interaction` para la generación en segundo plano. Si el archivo sigue pendiente, abrir el PDF lo genera.

## Categorías y parámetros

Ejecuta `php artisan migrate --no-interaction` para preparar el catálogo y los valores iniciales. Con una cuenta administradora, abre **Categorías** para crear, editar y cambiar el estado. Prueba un nombre duplicado para comprobar el mensaje de validación. La eliminación exige confirmación y solo está disponible cuando la categoría no tiene productos.

En **Parámetros** puedes ajustar el bloqueo de acceso y guardar valores para los pedidos. El aviso confirma el guardado y al recargar aparecen los valores persistidos. `CategoryController`, `ManageCategoryStatus` y `UpdateSystemParameters` enlazan estos formularios con la base. Los recorridos están cubiertos por `CatalogAndSettingsTest` y `e2e/catalog-settings.spec.ts`.

## Lectura obligatoria antes de implementar

1. `AGENTS.md`.
2. `docs/00-context/vision-scope.md`.
3. Los RF/RNF y reglas aplicables en `docs/01-requirements/`.
4. `docs/01-requirements/traceability.md` para mantener los identificadores en código y pruebas.
5. Arquitectura, dominio, base de datos, UI y contrato API según el área modificada.
6. `docs/04-engineering/tooling.md` antes de verificar cambios.

## Mapa de documentación

- `docs/00-context/`: visión, alcance, actores y glosario.
- `docs/01-requirements/`: requisitos, reglas de negocio y trazabilidad normalizada.
- `docs/02-analysis/`: casos de uso, máquinas de estado y dominio.
- `docs/03-design/`: arquitectura Laravel, persistencia, contrato API en Markdown y UI web.
- `docs/04-engineering/`: ADR, desarrollo local, herramientas, despliegue y calidad.
- `docs/05-validation/`: aceptación y plan de pruebas.
- [Aprendizaje — etapa 01](docs/06-aprendizaje/etapa-01/README.md): roadmap, cambios explicados, recorridos de ejecución, verificaciones y ejercicios por nivel.
- [Etapa 02 — acceso e interfaz Metis](docs/06-aprendizaje/etapa-02/README.md): login, dashboard, arquitectura de vistas, bloqueo y bitácora.
- [Etapa 03 — integración de Metis](docs/06-aprendizaje/etapa-03/README.md) documenta la adaptación de los componentes originales y cómo reproducir la comparación visual.
- [Etapa 04 — módulos web con Metis](docs/06-aprendizaje/etapa-04/README.md) documenta rutas, permisos, componentes reutilizables y ejercicios prácticos.
- [Etapa 05 — demostración local de Metis](docs/06-aprendizaje/etapa-05/README.md) explica cómo probar y editar los componentes con datos ficticios.
- [Etapa 06 — gestión de empleados](docs/06-aprendizaje/etapa-06/README.md) describe las opciones operativas de Empleados y cómo verificarlas.
- [Etapa 07 — catálogo de productos](docs/06-aprendizaje/etapa-07/README.md) explica el alta, las variantes, la consulta y las verificaciones del catálogo.
- [Etapa 08 — inventario y datos de prueba](docs/06-aprendizaje/etapa-08/README.md) explica cómo entrar con `php artisan serve` y usar los movimientos y alertas de stock.
- [Etapa 09 — revisión visual de Metis](docs/06-aprendizaje/etapa-09/README.md) reúne la comparación en navegador, los ajustes de accesibilidad y tres ejercicios de personalización.
- `docs/source/`: PDF original como evidencia, no como fuente diaria.

## Reglas de documentación

- Los Markdown son la fuente canónica para el desarrollo.
- El estado «Finalizado/Terminado» del PDF describe la elaboración académica, no la implementación.
- Las decisiones corregidas se registran en `docs/01-requirements/traceability.md` y `docs/04-engineering/adr/`.
- No se agregan funciones fuera de alcance: compras a proveedores, contabilidad, créditos, promociones, comercio electrónico, facturación fiscal o múltiples sucursales requieren requisitos nuevos.
- [API REST y comprobantes por WhatsApp](docs/03-design/api/README.md) documenta el contrato OpenAPI, los tokens de Sanctum y la ejecución del proveedor simulado.

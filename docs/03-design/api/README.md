# API REST y comprobantes por WhatsApp

## Etapa 1 — RNF-006

El contrato aprobado usa OpenAPI 3.0.4, JSON, PHP 8.5, Laravel 13, API Resources y tokens personales de Sanctum. En Swagger Editor puedes importar el YAML y revisar esquemas, ejemplos y errores. [Contrato OpenAPI](openapi.yaml) · [Swagger Editor](https://editor.swagger.io/)

| Operación | Qué permite | Capacidad del token |
| --- | --- | --- |
| `GET /api/v1/products` | Consulta paginada por nombre, categoría y modalidad. | `products:read` |
| `GET /api/v1/products/{productId}` | Existencias, tallas y presentaciones activas. | `products:read` |
| `POST /api/v1/sales` | Venta al contado con uno o más medios de pago. | `sales:write` |

Los Form Requests validan los datos y aplican los permisos de `ProductPolicy::viewAny()` y del Gate `access-sales`. `RegisterSale::handle()` reutiliza las reglas de precios, stock y pagos. El encabezado `Idempotency-Key` exige un UUID v4. La primera venta responde `201`; una repetición equivalente devuelve `200` y el mismo identificador. Reutilizar la clave con otro contenido devuelve `409`.

**Prueba personal de lectura.** Desde PowerShell y con Laravel en el puerto 8000, sustituye `TU_USUARIO` por una cuenta activa. El token dura 30 días. `--write` agrega permisos de venta y `--revoke` revoca los tokens de ese usuario con el nombre indicado.

```powershell
$cvApiToken = php artisan api:token TU_USUARIO revision-api --no-interaction
Invoke-RestMethod 'http://localhost:8000/api/v1/products?per_page=5' -Headers @{Authorization = "Bearer $cvApiToken"}
php artisan api:token TU_USUARIO revision-api --revoke --no-interaction
```

## Etapa 2 — RF-031 / CU-32

1. En una venta completada o un pedido entregado, abre **Enviar por WhatsApp**. Revisa el teléfono del cliente o ingrésalo para ese envío. La pantalla exige confirmar que el cliente autorizó ese número. El flujo excluye al Cliente Genérico.
2. `QueueReceiptWhatsApp::handle()` persiste el consentimiento, cifra el teléfono y programa `SendReceiptWhatsApp` después del commit. La transacción, el proveedor y el número normalizado identifican la solicitud. La clave de despacho permite distinguir un reintento manual de los trabajos anteriores.
3. El job comprueba que el operador conserva el permiso y que la transacción sigue en un estado elegible. Lee el PDF privado con `CommercialDocuments::receipt()`. El simulador registra un resultado local. El adaptador Meta sube el PDF y utiliza una plantilla de utilidad aprobada con encabezado de documento.
4. El estado **Aceptado por Meta** corresponde a la respuesta del proveedor. Un rechazo temporal confirmado se reintenta en cola. Un resultado incierto queda pendiente de verificación y conserva el bloqueo de repetición por ese número.

**Prueba personal de WhatsApp.** Con un comprobante de demostración de un cliente identificado, usa un número ficticio y confirma el consentimiento en el formulario. Procesa la cola y actualiza la pantalla para ver **Simulación completada**.

```powershell
php artisan queue:work database --queue=whatsapp --stop-when-empty --no-interaction
```

El simulador es el valor predeterminado. La activación real requiere otra autorización, `WHATSAPP_PROVIDER=meta`, `WHATSAPP_ALLOW_REAL_SENDS=true`, la versión de Graph, el ID del teléfono comercial, un secreto de Meta y la plantilla aprobada. Configura los secretos en el entorno operativo. [Meta WhatsApp Cloud API](https://developers.facebook.com/documentation/business-messaging/whatsapp/overview/)

## Archivos principales y pruebas

| Archivos | Responsabilidad |
| --- | --- |
| `routes/api.php`, `bootstrap/app.php`, `config/sanctum.php`, `app/Console/Commands/ManageApiToken.php` | Rutas, autenticación y operación de tokens. |
| `app/Http/Requests/Api/`, `app/Http/Controllers/Api/`, `app/Http/Resources/Api/` | Validación, consultas, escritura y serialización. |
| `app/Actions/Documents/QueueReceiptWhatsApp.php`, `app/Jobs/SendReceiptWhatsApp.php`, `config/services.php` | Cola, control de reintentos y selección del proveedor. |
| `app/Actions/Documents/*WhatsAppProvider.php`, `app/Http/Clients/MetaWhatsAppProvider.php`, `app/Models/ReceiptWhatsAppDelivery.php`, `resources/views/documents/whatsapp.blade.php` | Contrato, simulador, adaptador HTTP, persistencia e interfaz. |
| `database/migrations/*personal_access_tokens*` y `*whatsapp_receipt_deliveries*` | Tablas de tokens y envíos. |
| `tests/Feature/ApiContractTest.php`, `tests/Feature/ReceiptWhatsAppTest.php`, `tests/PostgreSQL/PostgreSQLSaleWorkflowTest.php`, `e2e/api-contract.spec.ts`, `e2e/orders.spec.ts` | Pruebas HTTP, PostgreSQL, simulación de Meta, cola y flujos de navegador. |

```powershell
composer check-platform-reqs
php artisan test --compact tests/Feature/ApiContractTest.php tests/Feature/ReceiptWhatsAppTest.php
npm run test:e2e -- e2e/api-contract.spec.ts e2e/orders.spec.ts --project=chromium --project=firefox --project=webkit --workers=1
```

La suite de PostgreSQL ejecuta `composer test:pgsql` con una base desechable `cv_pgsql_test`. Playwright arranca Laravel con una SQLite temporal y fuerza el proveedor simulado. [Configuración de desarrollo local](../../04-engineering/local-development.md)

La verificación local usó PHP 8.5.13. Pasaron 21 pruebas en PostgreSQL aislado y los recorridos de API y WhatsApp en Chromium, Firefox y WebKit, incluida la auditoría axe del formulario de envío.

Composer Audit reportó avisos en dependencias previas a Sanctum. La exposición pública de la API y la habilitación de Meta requieren revisar esos avisos.

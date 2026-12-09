# Etapa 02 — Acceso e interfaz Metis

Esta etapa inicia RF-001 a RF-004 y RNF-004. El acceso y la sesión son reales; clientes, productos, inventario, ventas y pedidos siguen pendientes. El dashboard muestra estados vacíos y no representa datos del negocio aún.

## Dónde está cada parte

| Archivo | Función |
|---|---|
| `routes/web.php` | `/` dirige al login o al dashboard según la sesión; define ingreso, panel y salida. |
| `resources/views/layouts/guest.blade.php` y `layouts/app.blade.php` | Estructuras HTML para acceso y zona autenticada. |
| `resources/views/components/layout/` | Barra lateral, navegación, barra superior, pie y tema reutilizables. |
| `resources/views/components/ui/` y `components/icon.blade.php` | Tarjetas de resumen, módulos e iconos de Bootstrap. |
| `config/ui.php` | Lista única de módulos visibles; solo el dashboard tiene ruta real. Los módulos administrativos se muestran solo al Administrador. |
| `resources/views/auth/login.blade.php` y `dashboard/index.blade.php` | Pantallas concretas basadas en el login dividido y el dashboard de Metis. |
| `resources/css/app.scss`, `resources/css/metis/` y `resources/js/app.js` | Estilos Metis/Bootstrap, menú móvil, búsqueda de secciones, tema y visibilidad de contraseña. |
| `app/Http/Requests/Auth/LoginRequest.php`, `app/Actions/Auth/AttemptLogin.php`, `app/Http/Controllers/Auth/AuthenticatedSessionController.php` | Validación, bloqueo, bitácora y sesión del lado del servidor. |
| `database/migrations/2026_12_04_*` y `app/Console/Commands/BootstrapAdministrator.php` | Tablas de acceso y creación privada de la primera cuenta. |

La adaptación usa la estructura y los estilos de `C:/Projects/metis-v1.0.0` sin añadir SPA a Laravel. El logotipo visual y los iconos proceden de Metis y Bootstrap Icons. `LICENSE.metis.md` conserva la licencia MIT y el crédito aparece en el pie de la interfaz.

## Cómo probarlo

En PowerShell, desde la raíz del proyecto:

```powershell
php artisan app:bootstrap-administrator
npm run build
php artisan serve --host=127.0.0.1
```

Ejecuta el primer comando **solo si aún no existe una cuenta**; te pedirá los datos y una contraseña privada. Abre la dirección mostrada por Artisan: `/` te llevará al login. Prueba **Mostrar/Ocultar** y entra. En `/dashboard` puedes contraer el menú, buscar secciones, abrir el menú móvil y cambiar el tema. En el menú de usuario, **Cerrar sesión** te devuelve al login. El menú muestra los módulos pendientes como texto, sin enlaces a páginas inexistentes.

El flujo del código es **Blade login → POST /login → LoginRequest → AttemptLogin → users/system_parameters/access_logs → sesión → Blade dashboard**. El JavaScript no decide si el usuario puede entrar. Una clave incorrecta devuelve un error genérico; después de tres fallos la cuenta queda bloqueada cinco minutos. Las cuentas antiguas con hash bcrypt requieren restablecer la clave por el futuro flujo administrativo.

Para repetir las verificaciones: `composer quality`, `npm run build` y `npm run test:e2e`. Playwright utiliza una aplicación temporal; no lee tus usuarios locales. La conexión SQL Server y los permisos completos por módulo siguen pendientes.

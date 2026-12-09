# Etapa 06 · Gestión de empleados

En **Administración → Empleados**, el Administrador puede registrar y editar empleados, desactivarlos o reactivarlos y buscar por nombre, teléfono, DNI o usuario. El alta genera las credenciales. En **Credenciales** se puede cambiar el usuario y generar otra clave provisional. La clave se muestra una vez y en la cuenta solo se guarda su hash Argon2id.

**Eliminar** pide confirmación. Si la cuenta tiene bitácora, transacciones u otros registros asociados, la pantalla enumera los impedimentos y permite volver al listado. La desactivación conserva el historial y corta el acceso. La acción de guardado persiste la persona y la cuenta en una transacción.

Laravel conecta las rutas `admin.employees.*` con `EmployeeController`, `UserPolicy`, los formularios Blade de `resources/views/admin/employees` y la acción `ManageEmployeeAccount`. Cobertura funcional de RF-006 a RF-009, RF-013 para empleados y RF-026/CU-08.

## Probarlo

Ejecuta `php artisan migrate:status` para comprobar la conexión local y `composer run dev` para iniciar la aplicación. Entra como Administrador y abre **Empleados → Nuevo empleado**. Guarda datos válidos, revisa las credenciales y recarga el listado para confirmar que la clave desaparece. Un DNI duplicado debe marcar el campo sin crear otra cuenta.

La base local PostgreSQL tenía las 30 migraciones aplicadas, una cuenta administradora activa y el Cliente Genérico. Las pruebas de empleados pasaron en SQLite y en una base temporal de SQL Server con el controlador PDO de Microsoft.

`composer quality` pasó con 82 pruebas, 94,7 % de cobertura de código y 100 % de tipos. Se verificaron los 56 escenarios de Playwright en cuatro perfiles. Cinco de Chromium pasaron al repetirlos tras una interrupción de red.

```powershell
php artisan test --compact tests/Feature/EmployeeManagementTest.php
npm.cmd run test:e2e -- e2e/employees.spec.ts
```

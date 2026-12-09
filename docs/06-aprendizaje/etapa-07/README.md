# Etapa 07 · Catálogo de productos

**Productos** muestra el catálogo disponible para ambos roles. Los filtros de nombre, categoría y modalidad se combinan al escribir o seleccionar. El nombre se busca sin distinguir mayúsculas ni acentos. El detalle de vestimenta muestra tallas y sus existencias. El de fraccionables muestra las cantidades y precios de sus presentaciones.

En **Administración → Administrar productos**, el administrador registra y edita las tres modalidades. El alta de unidad fija y vestimenta registra un movimiento por cada cantidad inicial positiva. Un fraccionable guarda el precio por presentación y comienza con stock cero en su unidad base. Después del alta, la modalidad y la unidad base quedan fijas y las existencias se conservan al editar. Las tallas nuevas empiezan en cero. Las tallas con stock o historial se pueden desactivar y las presentaciones referenciadas se conservan como inactivas al retirarlas.

La baja manual desactiva las variantes. Reactivar un producto habilita su categoría y comprueba su umbral. Las variantes se habilitan individualmente desde la edición. La eliminación conserva cualquier producto con movimientos, transacciones o alertas. El producto y sus variantes se eliminan en una sola transacción cuando carecen de esas dependencias.

La implementación cubre RF-017 a RF-025 y RF-026/CU-26 en las rutas de productos, los formularios Blade y las acciones del catálogo. El cálculo de umbral está conectado al catálogo. La entrada y el ajuste posterior de existencias y la gestión de alertas pertenecen al flujo de inventario.

La base local PostgreSQL quedó con 31 migraciones aplicadas. Pasó `composer quality` con 91 pruebas en SQLite, 95 % de cobertura de código y 100 % de tipos. También pasaron 12 pruebas de productos y categorías en SQL Server y 32 escenarios Playwright de catálogo y navegación en cuatro perfiles.

## Probarlo

Con la aplicación iniciada, abre **Administrar productos → Nuevo producto**, elige **Vestimenta**, registra dos tallas con cantidades iniciales y consulta el total. Intenta registrar una talla repetida en el mismo formulario para comprobar el mensaje de validación.

~~~powershell
php artisan migrate --no-interaction
composer run dev
php artisan test --compact tests/Feature/ProductCatalogTest.php
npm.cmd run test:e2e -- e2e/products.spec.ts
~~~

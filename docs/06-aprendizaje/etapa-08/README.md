# Etapa 08 · Inventario operativo y datos de prueba

El panel de Metis muestra clientes, productos activos, alertas pendientes para el administrador y un gráfico animado de productos por modalidad. El gráfico y las tarjetas usan datos guardados. Las transiciones respetan la preferencia de movimiento reducido. Las vistas de demostración se reservan al entorno automatizado de pruebas.

En **Inventario**, los dos roles consultan existencias y registran ingresos. Vestimenta pide una talla. Fraccionables pide una presentación y muestra su equivalencia exacta en la unidad base antes de guardar. El administrador puede descontar mediante un ajuste con motivo, consultar **Movimientos de inventario** con filtros combinables y procesar **Alertas de stock**. La reposición al umbral cierra la alerta. El procesamiento manual permite operar por debajo del umbral mientras quede stock y registra quién lo autorizó.

Las acciones de inventario bloquean el producto y verifican su versión antes de mover stock. La existencia, el movimiento y la alerta se guardan en una sola transacción. Una confirmación repetida con una versión anterior no duplica el movimiento. Cobertura de RF-027, RF-028, RF-029 y RF-039 para los movimientos actuales. Las salidas de ventas y pedidos se conectarán al mismo cálculo de umbral cuando se publiquen esos flujos.

## Abrir el servidor

~~~powershell
php artisan serve
~~~

Entra con la cuenta existente. Los recursos de Metis ya están compilados en este entorno. Tras editar CSS o JavaScript, vuelve a compilar con `npm.cmd run build`.

La semilla local carga clientes, categorías, productos de las tres modalidades, entradas, ajustes y alertas. Identifica sus registros con **[Prueba]**, se ejecuta de forma explícita y conserva los que ya existen con sus identificadores de prueba. Usa la cuenta administradora local existente para atribuir los movimientos.

PostgreSQL quedó con 4 clientes, 3 categorías, 8 productos y 19 movimientos de prueba, además de 2 alertas pendientes. Pasó `composer quality` con 102 pruebas, 95,5 % de cobertura de código y 100 % de tipos. También pasaron 12 pruebas de inventario en SQL Server y el recorrido Playwright de ingreso fraccionable en los cuatro perfiles.

~~~powershell
php artisan db:seed --class=LocalSampleDataSeeder --no-interaction
php artisan test --compact tests/Feature/InventoryOperationsTest.php
npm.cmd run test:e2e -- e2e/inventory.spec.ts
~~~

Para probar un caso válido, registra cuatro presentaciones de **[Prueba] Quinua** de 0,2500 kg y busca la entrada en **Movimientos de inventario**. Para comprobar la validación, intenta ajustar una cantidad superior a la existencia y verifica que el stock quede igual.

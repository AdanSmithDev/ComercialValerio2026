# Interfaz de Comercial's Valerio y caja de prueba

## Cambios por grupo

| Grupo | Archivos | Funcionamiento y personalización |
| --- | --- | --- |
| Identidad y administración | `DESIGN.md`, `resources/css/metis/themes/_valerio.scss`, `resources/css/metis/main.scss`, `resources/views/components/layout/topbar.blade.php` | El tema conecta los componentes existentes de Metis y Bootstrap con los colores, superficies, radios, tamaños y estados de Valerio. Ajusta los tokens al comienzo de `_valerio.scss` para cambiar ambos temas. |
| Panel | `resources/js/metis/components/stock-chart.js` | ApexCharts muestra la distribución real por modalidad y actualiza los colores cuando cambia el tema. La leyenda y el gráfico usan los mismos tokens. |
| Datos de caja | `routes/web.php`, `app/Http/Controllers/SalesPreviewController.php`, `e2e/support/seed.php` | La ruta GET existente conserva `preview-metis`. Carga productos, variantes, clientes y medios activos desde la SQLite temporal. Los registros de ejemplo vienen de `LocalSampleDataSeeder` y `GenericCustomerSeeder`. |
| Pantalla de caja | `resources/views/sales/create.blade.php`, `resources/views/components/sales/`, `resources/css/metis/pages/_point-of-sale.scss` | Separa catálogo y borrador. Cambia la proporción de escritorio en `.pos-workspace`, los tamaños en las variables de `.pos-page` y la asignación de imágenes en `sales/create.blade.php`. El catálogo cae a una columna de contenido en pantallas estrechas, con dos tarjetas por fila y un enlace directo al borrador. |
| Interacción de caja | `resources/js/metis/demo/point-of-sale.js`, `resources/js/metis/demo/setup.js` | Alpine filtra, limita cantidades al stock disponible y calcula la vista previa en céntimos. Una presentación consume su equivalencia de stock base y las tallas tienen stock propio. Una suspensión conserva un borrador en la pestaña. |
| Verificación | `e2e/point-of-sale.spec.ts`, `e2e/metis-demo.spec.ts`, `e2e/valerio/visual.spec.ts` | Prueban el recorrido de caja, los permisos, el desplazamiento y el resultado visual de escritorio en claro y oscuro, y en móvil. Usan el servidor temporal de Playwright. |

## Abrir la demostración

Desde una terminal PowerShell en el proyecto, ejecuta estos comandos para construir los recursos e iniciar el mismo servidor aislado de Playwright.

```powershell
npm run build
$env:METIS_DEMO = 'true'
$env:APP_URL = 'http://127.0.0.1:8766'
$demoKey = [byte[]]::new(32)
[System.Security.Cryptography.RandomNumberGenerator]::Fill($demoKey)
$env:APP_KEY = 'base64:' + [Convert]::ToBase64String($demoKey)
node e2e/support/serve.mjs 8766
```

Entra con `e2e-admin` o `e2e-employee` y la contraseña de prueba `password`. Abre `/sales/create?metis_demo=1` en el puerto 8766. Agrega arroz, elige una presentación de quinua y reparte el importe entre Efectivo y Yape. Prueba un error con una cantidad superior al stock. Usa **Suspender** y **Recuperar borrador** para comprobar la misma selección. Detén el servidor con Ctrl+C para cerrar la sesión de pruebas.

Para verificar cambios, ejecuta `npm run test:e2e -- e2e/point-of-sale.spec.ts`, `npm run test:a11y` y `npm run test:visual`. Revisa la imagen esperada, la actual y la diferencia antes de ejecutar `npm run test:visual:update`.

## Imágenes y referencias

`resources/images/pos-catalog.jpg` es una cuadrícula original de artículos ficticios generada con ImageGen integrado. El prompt definió nueve celdas cuadradas sobre fondo azul grisáceo, con un artículo centrado por celda, iluminación de estudio y sin marcas ni texto. Los artículos son arroz, aceite, azúcar rubia, agua, polo, delantal, quinua, tela y una bolsa de víveres. Se usa la cuadrícula como una sola imagen para las categorías, tarjetas y miniaturas del borrador.

La distribución de caja y la jerarquía del panel se compararon en el navegador con las referencias. [Panel de DreamsPOS](https://dreamspos.dreamstechnologies.com/retail-pos/html/index.html) · [POS 2 de DreamsPOS](https://dreamspos.dreamstechnologies.com/retail-pos/html/pos-2.html)

## Pendientes

La interfaz prepara un borrador en memoria. El registro, el cobro, las salidas de stock, la cancelación de ventas completadas y los comprobantes quedan pendientes de la implementación transaccional de RF-030 a RF-033. **Finalizar venta** está deshabilitado. La venta al contado usa descuento cero y no presenta el impuesto como cargo separado, según BR-048. La suspensión se pierde al recargar y no reserva stock.

La galería es ilustrativa y está ligada a los registros E2E. Un catálogo operativo con fotos necesitaría un origen de imágenes de productos y categorías. Vite advierte que el bloque existente de ApexCharts supera 500 kB minificados.

# Etapa 03 — Integración de Metis en Laravel

## Punto de partida

La etapa anterior usaba algunos estilos de Metis, pero sustituyó la composición original por tarjetas propias. También había retirado los gráficos y la tabla, reemplazado el buscador de resultados por un filtro del menú y duplicado parte del comportamiento del tema y la barra lateral.

Se tomó como referencia `C:\Projects\metis-v1.0.0\src-modern`. El manifiesto de esa copia identifica el paquete como Metis 3.6.0. Para ejecutarla se compiló una copia temporal, sin escribir en la carpeta de origen.

## Archivos y decisiones

| Área | Archivos y cambios |
|---|---|
| Vistas | `resources/views/layouts/app.blade.php` y `guest.blade.php` incorporan las dos estructuras de Metis. `auth/login.blade.php` conserva el login dividido y `dashboard/index.blade.php` recupera las cuatro tarjetas y las filas de gráficos, actividad y pedidos. |
| Componentes Blade | `resources/views/components/layout/` organiza encabezado, navegación, pie y tema. `components/ui/` contiene las tarjetas de indicadores y gráficos, la tabla de pedidos y el modal de registro. Se retiró la cuadrícula de módulos creada para la integración anterior. |
| Estilos | `resources/css/metis/` incorpora los parciales originales para las dos pantallas, incluidos los temas, el subconjunto de Bootstrap Icons y las reglas responsivas. `app.scss` aplica los pequeños ajustes de contenido: espacio superior, ancho del nombre de usuario y del panel informativo, y área de desplazamiento lateral. |
| JavaScript | `resources/js/metis/` reutiliza `SidebarManager`, `ThemeManager`, la fábrica de búsqueda, las opciones de `DashboardManager`, la paleta y los módulos de ApexCharts. `app.js` inicia esos componentes y los desplegables, tooltips y modales de Bootstrap. `auth.js` inicia el tema y las interacciones del formulario. |
| Recursos y dependencias | `vite.config.js` resuelve los alias Sass originales y compila dos entradas JavaScript y una hoja común. `package.json` y `package-lock.json` incorporan Alpine y ApexCharts, ambas usadas por Metis. Los SVG de Metis en `public/brand/` se enlazan con `asset()`. La licencia de la plantilla está en `LICENSE.metis.md`. |
| Navegación y pruebas | `config/ui.php` define las secciones por rol y los indicadores. `e2e/example.spec.ts` verifica que el tema elegido sobreviva a la recarga. Las pruebas Feature cubren la autenticación y las reglas de acceso existentes. |

Los gráficos mantienen las variantes de área, barras, dona, radial y mapa de árbol del original, con sus respectivos tamaños y estados vacíos de ApexCharts. La tabla conserva sus encabezados y un mensaje de ausencia de pedidos. El botón de alta abre el modal de Metis con el estado del módulo. Los controles de exportación y parámetros se habilitarán cuando existan esas operaciones. El formulario de acceso es más corto porque las opciones de cuenta y proveedores de la demostración requieren flujos que el proyecto todavía no ofrece.

## De la solicitud a la pantalla

1. Laravel selecciona el layout público o autenticado. Blade genera el HTML, las rutas nombradas y el menú permitido por el rol de la sesión. El formulario de ingreso sigue enviando usuario, contraseña y token CSRF a Laravel.
2. El encabezado aplica `data-bs-theme` antes del primer pintado. Vite resuelve las etiquetas de CSS y JavaScript mediante el manifiesto de compilación o el servidor de desarrollo. Bootstrap se genera con las variables Sass de Metis.
3. `auth.js` mejora el formulario con visibilidad de contraseña y estado de envío. `app.js` activa el menú lateral, el buscador, los controles de la barra superior y el modal. El buscador transforma las secciones que Blade ya mostró en resultados y marca las que todavía carecen de ruta.
4. El dashboard carga ApexCharts por separado. El administrador de gráficos monta las cinco opciones originales con series vacías. Los botones de periodo actualizan el intervalo seleccionado y su mensaje. La tabla y los indicadores se muestran desde Blade.
5. El tema persiste en el navegador. El menú de escritorio conserva su estado expandido o contraído. En móvil se abre sobre el contenido y se cierra con Escape o al tocar el fondo.

## Cómo repetir la integración

1. Abre `src-modern/index.html` y `src-modern/login.html` para localizar las clases, IDs y atributos que enlazan HTML, Sass y JavaScript.
2. Lleva el armazón a los layouts Blade y las secciones repetidas a componentes. Sustituye los enlaces estáticos por `route()` y conserva `@csrf` en los formularios POST.
3. Copia los parciales y módulos de Metis que se usan. Conserva el orden de imports Sass y los atributos que los scripts necesitan. Usa los cambios de aplicación en los puntos de entrada y en los componentes Blade.
4. Cambia los datos de demostración por datos del servidor o por un estado vacío. Para habilitar un enlace de negocio, implementa primero su ruta y sus permisos y registra su nombre en `config/ui.php`.
5. Instala y compila los recursos. Abre la URL que muestra Artisan y prueba el acceso con una cuenta local existente. Para comprobar el rechazo sin bloquear tu cuenta, utiliza un usuario de prueba.

   ```powershell
   npm ci --ignore-scripts
   npm run build
   php artisan serve --host=127.0.0.1 --no-interaction
   ```

6. Para comparar contra la referencia, copia la carpeta original a una ubicación temporal y ejecuta allí `npm ci --ignore-scripts`, `npm run build` y `npm run preview`. Compara el login y el dashboard con el mismo ancho y tema.

Referencias de implementación. [Blade 13](https://laravel.com/docs/13.x/blade), [Vite en Laravel 13](https://laravel.com/docs/13.x/vite) y [modos de color de Bootstrap 5.3](https://getbootstrap.com/docs/5.3/customize/color-modes/).

## Verificación y pendientes

- Se ejecutaron ambas compilaciones y se compararon el login y el dashboard en escritorio y a 390 px, en claro y oscuro. Se revisaron la cuadrícula, los botones, las tarjetas, la tabla y los recursos visibles. Los recorridos observados en el navegador no registraron errores de consola.
- Se verificaron el buscador por nombre y sin tilde, el cierre de resultados con Escape, los desplegables de usuario y notificaciones, el modal, la selección de periodo y la persistencia del menú y del tema. En móvil se comprobó el menú superpuesto y su cierre con Escape.
- `composer quality` pasó con 15 pruebas Pest, 91,7 % de cobertura y 100 % de cobertura de tipos. `npm run test:e2e` pasó 16 pruebas en Chromium, Firefox, WebKit y el perfil de tablet. La suite Playwright cubre el acceso público y su protección. Pest cubre el inicio y cierre de sesión para ambos roles y la representación del dashboard autenticado.
- Vite advierte del tamaño del módulo de gráficos. Se carga de forma diferida y solo en el dashboard.
- Quedan pendientes los datos reales de los módulos y la aceptación completa de RNF-004. La tipografía de referencia usa una base de 14 px para conservar las proporciones de Metis. El requisito general de 16 px y la evaluación de accesibilidad deberán reconciliarse antes de aceptar RNF-004.
- ApexCharts tiene condiciones de licencia propias. Sigue pendiente verificar cuál corresponde al negocio y al uso previsto antes de distribuir la aplicación. [Licencias de ApexCharts](https://apexcharts.com/license/).

# Etapa 09 · Revisión visual de Metis

RNF-004. La revisión usó Metis 3.6.0 en el checkout local `../metis-v1.0.0`, y Valerio con el servidor E2E y una SQLite temporal. Las capturas de Playwright MCP se guardan en `build/frontend-review/`. Las de escritorio se tomaron a 1280 × 900 y las móviles a 390 × 844. La carpeta está ignorada por Git.

| Pantalla | Metis | Valerio antes | Valerio después |
| --- | --- | --- | --- |
| Acceso | [Original](../../../build/frontend-review/metis-login.png) | [Antes](../../../build/frontend-review/antes-login.png) | [Después](../../../build/frontend-review/despues-login.png) |
| Layout y dashboard | [Original](../../../build/frontend-review/metis-dashboard.png) | [Antes](../../../build/frontend-review/antes-dashboard.png) | [Después](../../../build/frontend-review/despues-dashboard.png) · [Móvil oscuro](../../../build/frontend-review/despues-dashboard-oscuro-movil.png) |
| Clientes | [Referencia de Usuarios](../../../build/frontend-review/metis-listado.png) | [Antes](../../../build/frontend-review/antes-clientes.png) | [Después](../../../build/frontend-review/despues-clientes.png) |
| Productos e inventario | [Referencia de Productos](../../../build/frontend-review/metis-productos.png) | — | [Productos](../../../build/frontend-review/despues-productos.png) · [Inventario](../../../build/frontend-review/despues-inventario.png) |

## 1. Sistema de diseño, acceso y layout

Metis y Valerio comparten Inter, el panel de acceso dividido y la navegación lateral. Metis usa texto base de 14 px. En Valerio pasa a 16 px, los campos de acceso y el botón Entrar tienen un mínimo de 44 px, y el texto secundario obtiene más contraste en ambos temas. Se mantienen las credenciales gestionadas por administración, la opción de mostrar contraseña y el indicador de envío. Registro, sesión recordada, recuperación y acceso social son componentes de la plantilla que no tienen un flujo equivalente en Valerio.

La barra conserva el buscador, el cambio de tema y el menú de sesión. El acceso rápido por teclado y el menú según permisos ya formaban parte de Valerio. En móvil el menú lateral se desliza como en Metis, recibe el foco al abrirse y lo devuelve al botón con Escape. Si la navegación con Tab sale del menú, se retira la capa para dejar visible el siguiente control. La interfaz conserva la transición del menú y el fundido de página con la preferencia de movimiento reducido.

Archivos para personalizar

- `resources/css/metis/abstracts/_variables.scss` contiene el tamaño base y los colores de texto claro y oscuro.
- `resources/css/metis/pages/_login.scss` controla las dimensiones del formulario y su separación.
- `resources/css/metis/components/_navigation.scss`, `resources/css/metis/layout/_sidebar.scss` y `resources/js/metis/components/sidebar.js` definen la apariencia, altura y foco del menú.

## 2. Dashboard

El original combina indicadores, un gráfico de ingresos con selector de periodo y un panel de actividad reciente. Valerio muestra clientes registrados, productos activos y alertas según permisos. Se quitó el espacio superior reservado para el spinner de la plantilla y se colocaron las cifras por modalidad junto al gráfico en escritorio. En móvil aparecen primero los datos, luego el gráfico. Se usa el mismo conjunto de datos y el mismo adaptador de ApexCharts.

La distribución se ajusta con las columnas Bootstrap de `resources/views/dashboard/index.blade.php`. La animación de la dona se configura en `resources/js/metis/components/stock-chart.js`. Quedan para una revisión posterior la actualización de la paleta del gráfico al cambiar de tema sin recargar y la evaluación del peso de ApexCharts. La actividad, los periodos y las métricas de ventas requieren datos operativos antes de trasladarse al panel.

## 3. Módulos comerciales

La referencia de Productos, Usuarios y Pedidos de Metis combina indicadores, gráficos, búsqueda, filtros y acciones de muestra, como exportar o editar por lote. En Clientes, Productos e Inventario de Valerio, el trabajo empieza en los filtros y la tabla. El componente compartido `resources/views/components/modules/records.blade.php` separa visualmente el título de los filtros y el Sass de `resources/css/app.scss` iguala la altura de sus controles. El enlace de alertas de Inventario usa ahora la misma variante secundaria del dashboard para corregir su contraste en tema claro.

Las vistas de Ventas, Pedidos y Reportes están detrás del permiso de demostración. Esta etapa cubre la interfaz de los tres módulos operativos y deja la referencia de Pedidos para cuando se habilite su flujo real.

## Verificación y práctica

- Impeccable detectó discrepancias entre los tamaños declarados en `DESIGN.md` y el Sass. UI/UX Pro Max aportó las pautas de tamaño de objetivos y de foco visible mediante `npm run ui:search`. Chrome DevTools confirmó 16 px de base, campos de 44 px y ausencia de desbordamiento en el acceso móvil oscuro. El build de Vite conserva el aviso de ApexCharts.
- `npm run build` compila el Sass y JavaScript. `npm run test:a11y` revisa acceso, dashboard y los tres módulos operativos en ambos temas. `npm run test:e2e` incluye esos casos y los recorridos de negocio. `npm run test:visual` compara el acceso y el dashboard con las referencias locales de Chromium en Windows. Las auditorías automáticas se complementan con teclado, zoom y lectores de pantalla.
- El recorrido de las maquetas espera la gráfica operativa antes de navegar para evitar que Firefox aborte su importación. Axe espera el tema sin consultar el árbol accesible de esa gráfica. La compilación 1572 de Firefox usada por el proyecto tiene una [regresión conocida al combinar consultas ARIA de Playwright con Axe](https://github.com/microsoft/playwright/issues/44135).
- La última auditoría pasó los 20 casos de Axe en cuatro perfiles, cada caso en ambos temas. La suite completa previa al ajuste de Firefox pasó 83 de 84 casos. También pasaron las dos comparaciones visuales, las 102 pruebas de Pest y la compilación de Vite.
- **Práctica 1.** Cambia solo la separación vertical de la nota de ayuda del acceso en `_login.scss`. Compara 390 y 1280 px, y comprueba que la nota se lea con ambos temas.
- **Práctica 2.** En Clientes, busca un nombre inexistente y personaliza el mensaje vacío de esa vista. Verifica el resultado y pulsa **Limpiar** para recuperar el listado.
- **Práctica 3.** Abre el menú móvil con teclado, recorre sus enlaces y prueba Escape. Comprueba dónde queda el foco con y sin movimiento reducido.

---
name: Comercial's Valerio
description: Interfaz operativa de administración y caja de Comercial's Valerio
colors:
  primary: "#07688e"
  navigation: "#10243d"
  selected: "#d8f3fa"
  neutral-background: "#f2f8fc"
  neutral-panel: "#ffffff"
  neutral-border: "#cfe3ef"
  neutral-text: "#10243d"
  neutral-muted: "#4a637a"
  dark-primary: "#75d9ef"
  dark-background: "#121416"
  dark-panel: "#1c2024"
typography:
  body:
    fontFamily: "Inter, Segoe UI, sans-serif"
    fontSize: "1rem"
    lineHeight: 1.5
  heading:
    fontFamily: "Inter, Segoe UI, sans-serif"
    fontWeight: 700
rounded:
  sm: "0.85rem"
  md: "1.25rem"
spacing:
  1: "0.25rem"
  2: "0.5rem"
  4: "1rem"
  6: "1.5rem"
---

# Diseño de Comercial's Valerio

## Dirección visual

Valerio combina celeste suave, superficies blancas y texto de tinta. El tema oscuro usa carbón y grafito con acentos celestes. Los encabezados y la navegación lateral comparten ondas SVG. Los degradados, bordes y sombras distinguen las superficies y los controles. El icono de la pestaña usa el símbolo de tienda de Valerio.

## Tokens

`resources/css/metis/themes/_valerio.scss` reúne color, superficie, control y movimiento para el acceso y las páginas autenticadas. Cada tema define fondo, panel, superficie de apoyo, texto y foco. Los componentes consumen esos roles a través de variables de Bootstrap o de Valerio. Usar `--valerio-selection` y sus pares de texto y borde para una selección persistente. Las transiciones respetan la preferencia de movimiento reducido.

## Navegación y administración

La navegación indica la sección activa con un degradado celeste o turquesa oscuro. Los módulos usan un encabezado redondeado con ondas, icono e ilustración de tienda o cajas. Las tablas comparten encabezados con iconos, filas compactas, estados con texto e indicador, y desplazamiento horizontal en pantallas estrechas. El celeste identifica la edición, el gris las acciones secundarias, el rojo las eliminaciones y el verde las confirmaciones positivas.

## Acceso y dashboard

En el acceso, la fotografía turquesa cubre la pantalla y las auroras SVG enmarcan el formulario. Los colores propios del acceso se definen en `resources/css/metis/pages/_login.scss`. En pantallas compactas el formulario tiene prioridad y la fotografía permanece de fondo. El usuario puede mostrar la contraseña, cambiar de tema y recibe un aviso al detectar Bloq Mayús.

El dashboard usa los cinco gráficos de la demo para ver ingresos, altas de clientes, estados de pedidos, disponibilidad de inventario y subtotales por categoría. El resumen de ingresos permite elegir 7, 30, 90 días o un año. El gráfico de pedidos calcula el porcentaje de cada estado a partir de sus registros. Los indicadores distinguen clientes, productos, pedidos y alertas con tonos turquesa, celeste, ámbar y coral.

## Punto de venta

En escritorio, la caja usa una barra superior propia y dos paneles desplazables. El catálogo ocupa cerca de 65 % del ancho. La bandeja de venta reúne cliente, carrito, medios de pago y total. El total y las acciones quedan anclados en escritorio. En pantallas estrechas, el catálogo se apila sobre la bandeja y se añade un enlace directo al borrador.

Las categorías tienen imagen, nombre y contador. El buscador filtra por nombre o categoría y se combina con el selector de modalidad. Las tarjetas muestran existencias en su unidad, precio en soles y la acción de agregar o elegir variante. La confirmación de descarte protege el borrador y devuelve el foco al control correspondiente.

La caja operativa carga el catálogo desde Laravel. La revisión muestra el total y permite confirmar cuando el pago cuadra. Tras guardar, se abre el detalle de la venta. Los errores de validación se muestran en el diálogo y conservan el borrador. Una suspensión conserva el borrador en memoria de la página. El resumen omite el cobro de impuestos según BR-048. La muestra E2E usa una SQLite temporal y conserva el cobro deshabilitado.

## Controles y accesibilidad

Conservar Blade, Bootstrap, Metis y Alpine. Usar Bootstrap Icons con texto visible o nombre accesible. El foco debe distinguirse con ambos temas. Las transiciones de botones, filas y tarjetas respetan la preferencia de movimiento reducido. La caja permite recorrer las categorías con teclado, desplazamiento horizontal y flechas cuando corresponde.

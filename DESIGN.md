---
name: Comercial's Valerio
description: Interfaz operativa de administración y caja de Comercial's Valerio
colors:
  primary: "#0e675e"
  navigation: "#152f40"
  selected: "#fcf0d8"
  neutral-background: "#f2f5f7"
  neutral-panel: "#ffffff"
  neutral-border: "#d8e1e7"
  neutral-text: "#172b39"
  neutral-muted: "#506472"
  dark-primary: "#8edcc9"
  dark-background: "#101b24"
  dark-panel: "#182834"
typography:
  body:
    fontFamily: "Inter, Segoe UI, sans-serif"
    fontSize: "1rem"
    lineHeight: 1.5
  heading:
    fontFamily: "Inter, Segoe UI, sans-serif"
    fontWeight: 700
rounded:
  sm: "0.375rem"
  md: "0.75rem"
spacing:
  1: "0.25rem"
  2: "0.5rem"
  4: "1rem"
  6: "1.5rem"
---

# Diseño de Comercial's Valerio

## Dirección visual

La interfaz toma como referencia la separación entre navegación, indicadores y datos de DreamsPOS. La identidad de Valerio usa azul petróleo para la barra de caja, verde profundo para la acción principal y ámbar para la selección. Los listados y el catálogo usan superficies frías y bordes finos. Se mantiene la atribución de Metis.

## Tokens

`resources/css/metis/themes/_valerio.scss` reúne color, superficie, control y movimiento para las páginas autenticadas. Cada tema define fondo, panel, superficie de apoyo, texto y foco. Los componentes consumen esos roles a través de variables de Bootstrap o de Valerio. Usar `--valerio-selection` y sus pares de texto y borde para una selección persistente. El movimiento reduce cambios bruscos de color y respeta la preferencia de movimiento reducido.

## Navegación y administración

La marca se reconoce por la V sobre azul petróleo. La navegación indica la sección activa con un fondo ámbar. Los indicadores muestran primero el valor, con iconos que distinguen catálogo, clientes y avisos. El gráfico y su desglose conservan los datos del servidor. Las tablas reservan un fondo tenue para la cabecera y mantienen filtrado, paginación y acciones de cada módulo. Los formularios usan etiquetas visibles y foco persistente.

## Punto de venta

En escritorio, la caja usa una barra superior propia y dos paneles desplazables. El catálogo ocupa cerca de 65 % del ancho. La bandeja de venta reúne cliente, carrito, medios de pago y total. El total y las acciones quedan anclados en escritorio. En pantallas estrechas, el catálogo se apila sobre la bandeja y se añade un enlace directo al borrador.

Las categorías tienen imagen, nombre y contador. El buscador filtra por nombre o categoría y se combina con el selector de modalidad. Las tarjetas muestran existencias en su unidad, precio en soles y la acción de agregar o elegir variante. La confirmación de descarte protege el borrador y devuelve el foco al control correspondiente.

La caja está disponible como demostración E2E. Los valores reflejan el catálogo de la SQLite temporal. Una suspensión conserva el borrador en memoria de la página. El resumen usa impuesto cero y omite el cobro de impuestos según BR-048. La interfaz indica el estado del cobro y nunca confirma una transacción.

## Controles y accesibilidad

Conservar Blade, Bootstrap, Metis y Alpine. Usar Bootstrap Icons con texto visible o nombre accesible. El foco debe distinguirse con ambos temas y los estados seleccionados deben exponerse con atributos semánticos. Verificar el flujo con teclado, tanto en columna única como con paneles independientes. Reservar las sombras para los diálogos y otros elementos superpuestos.

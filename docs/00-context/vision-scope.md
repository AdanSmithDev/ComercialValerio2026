# Visión y alcance

## Problema

Comercial's Valerio registra manualmente ventas, productos y movimientos de inventario en cuadernos. Esto provoca errores y omisiones, pérdida o demora para recuperar información, atención lenta, poca trazabilidad, ausencia de reportes confiables y dificultad para controlar ingresos, egresos y abastecimiento.

El negocio familiar opera desde 1994, se formalizó en 2012 y vende víveres, ropa, calzado, medicinas, utensilios, hilos y otros artículos; además distribuye gas y agua a domicilio. La diversidad y el crecimiento del catálogo superaron la capacidad del método manual.

## Visión del sistema

Centralizar y automatizar la gestión operativa para que la propietaria y el personal puedan registrar transacciones con seguridad, mantener existencias coherentes, consultar historia y producir información útil para decisiones. La solución debe ser modular y permitir crecimiento sin reestructuración completa.

## Objetivos del proyecto

1. Analizar y reemplazar los procesos manuales que generan errores y retrasos.
2. Centralizar productos, clientes, empleados, ventas, pedidos, pagos e inventario.
3. Mantener trazabilidad de accesos, transacciones y movimientos de stock.
4. Automatizar comprobantes, órdenes de compra operativas y reportes diarios, mensuales y de rotación.
5. Mejorar la disponibilidad y calidad de la información para la administradora.

## Alcance funcional

- Autenticación por roles Administrador y Empleado, bloqueo configurable y bitácora inalterable de accesos.
- Gestión de empleados, clientes y categorías mediante alta, edición, activación/desactivación y eliminación condicionada.
- Gestión de productos de unidad fija, vestimenta por tallas y fraccionables por presentaciones.
- Entradas, ajustes, salidas, cancelaciones, alertas por umbral e historial de inventario.
- Ventas al contado con uno o más medios de pago y cliente genérico opcional.
- Pedidos a domicilio y pedidos especiales de ovillos, con reserva o descuento de stock según el flujo.
- Precios estándar y mayoristas calculados automáticamente.
- Comprobantes y órdenes en PDF, impresión y envío opcional por WhatsApp con confirmación.
- Consultas de transacciones y reportes diario, mensual y de rotación.
- Parámetros generales editables en ejecución.

## Fuera de alcance en la especificación actual

No existen requisitos completos para:

- compras o recepción desde proveedores;
- contabilidad, tesorería, presupuesto o tributación;
- crédito de clientes, fidelización o promociones;
- facturación electrónica fiscal;
- comercio electrónico o canales de venta en línea;
- gestión de más de un local;
- rutas, geolocalización o flota de reparto;
- capacidades adicionales del proveedor de WhatsApp distintas al envío confirmado de documentos.

Estos temas aparecen en la misión, el organigrama, los objetivos empresariales o las recomendaciones, pero no deben implementarse sin nuevos requisitos.

## Restricción de interpretación

El sistema objetivo es una aplicación web construida con Laravel 13 y PHP 8.5. Se accederá desde navegadores modernos en la red del negocio; no se desarrollará un cliente Java de escritorio. El DDD académico se conserva como guía de lenguaje y límites del dominio, pero la estructura técnica seguirá convenciones Laravel y un monolito modular.

Esta decisión no convierte los diseños del PDF en implementación existente. Cada RF deberá demostrarse mediante código, migraciones y pruebas trazables.

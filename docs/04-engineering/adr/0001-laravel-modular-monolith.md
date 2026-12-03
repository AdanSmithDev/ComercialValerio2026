# ADR-0001: Laravel como monolito modular

- Estado: Aceptada
- Fecha: 2026-08-18

## Contexto

El PDF propone Java 21, Swing, JAX-RS, WildFly, JPA y DDD multicapa. El repositorio real es Laravel 13/PHP 8.5 y el negocio prevé hasta tres usuarios concurrentes. Mantener dos plataformas o adoptar microservicios añade operación y duplicidad sin beneficio actual.

## Decisión

Construir una aplicación Laravel monolítica y modular. Usar estructura Laravel convencional agrupada por módulo, Actions por caso de uso, Form Requests, Policies, Eloquent y Domain solo para reglas complejas. No crear una capa de repositorios genérica sobre Eloquent.

## Consecuencias

- Una sola unidad de despliegue y transacciones fuertes.
- Menor distancia entre framework, código y herramientas instaladas.
- Los módulos deben protegerse mediante namespaces, pruebas y dependencias claras; no hay aislamiento de proceso.
- Java/Swing/WildFly/JPA quedan como diseño histórico descartado.

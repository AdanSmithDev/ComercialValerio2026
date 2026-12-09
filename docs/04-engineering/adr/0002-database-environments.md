# ADR-0002: SQL Server productivo y SQLite rápido

- Estado: Aceptada
- Fecha: 2026-08-18

## Contexto

La fuente diseña SQL Server, mientras el esqueleto Laravel y `phpunit.xml` usan SQLite. SQLite acelera el trabajo local, pero no reproduce bloqueos, collation, tipos e índices de SQL Server.

## Decisión

Mantener SQLite para las pruebas rápidas y el arranque inmediato. PostgreSQL 16 es una opción local persistente. Microsoft SQL Server es la base objetivo de producción y requiere una suite de integración antes de publicar. Las migraciones Laravel comparten el modelo y documentan el SQL específico por motor.

## Consecuencias

- Feedback local rápido sin perder validación del motor real.
- CI y entorno de integración necesitan SQL Server y drivers PHP compatibles.
- Una prueba que solo pasa en SQLite no cierra riesgos de concurrencia o compatibilidad SQL.

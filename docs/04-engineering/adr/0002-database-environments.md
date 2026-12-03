# ADR-0002: SQL Server productivo y SQLite rápido

- Estado: Aceptada
- Fecha: 2026-08-18

## Contexto

La fuente diseña SQL Server, mientras el esqueleto Laravel y `phpunit.xml` usan SQLite. SQLite acelera el trabajo local, pero no reproduce bloqueos, collation, tipos e índices de SQL Server.

## Decisión

Mantener SQLite para desarrollo y pruebas rápidas. Microsoft SQL Server será la base objetivo de producción y debe existir una suite de integración/pre-release contra él. Las migraciones Laravel serán portables y cualquier SQL específico quedará aislado/documentado.

## Consecuencias

- Feedback local rápido sin perder validación del motor real.
- CI y entorno de integración necesitan SQL Server y drivers PHP compatibles.
- Una prueba que solo pasa en SQLite no cierra riesgos de concurrencia o compatibilidad SQL.

# ADR-0002: Multitenancy en PostgreSQL mediante aislamiento por fila y Middleware JWT

- **Estado:** Aceptada
- **Fecha:** 04/12/2026
- **Decisores:** Autor del proyecto
- **Requerimientos relacionados:** `RF-001`, `RF-004`, `RF-010`, `RNF-001`, `RNF-012`

## Contexto

El sistema debe atender múltiples asociaciones (tenants) desde una instancia única de la API de Laravel con aislamiento estricto de datos y autenticación sin estado (*Stateless*).

## Decisión

Implementar aislamiento multitenant en **PostgreSQL** mediante columna discriminadora `tenant_id` a nivel de fila, gobernado por:
1. **Tokens JWT / Sanctum** que identifican la sesión y el tenant sin estado en el servidor.
2. **Middleware de Tenant** que decodifica el `tenant_id` del token y establece el contexto global por petición.
3. **Global Scopes de Eloquent** e índices compuestos en PostgreSQL para asegurar el filtrado automático en cada consulta y el rendimiento bajo concurrencia.

## Consecuencias

- **Positivas:** Aprovisionamiento inmediato de nuevos tenants (`RF-001`), compartición directa del catálogo `territorios` (`RF-010`), migraciones unificadas y prevención de fugas laterales entre clientes.
- **Negativas / Riesgos:** Exige prohibir consultas SQL crudas sin filtro de `tenant_id` y mantener cobertura de pruebas cruzadas sobre todos los endpoints (`RNF-001`).

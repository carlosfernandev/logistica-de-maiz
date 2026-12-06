---
name: laravel-api-mvp
description: Convenciones para implementar endpoints, migraciones, modelos y pruebas en el backend Laravel + PostgreSQL.
---

# Skill: Desarrollo Backend Laravel API + PostgreSQL

1. **Migraciones PostgreSQL:**
   - Toda tabla operativa debe incluir `$table->foreignId('tenant_id')->constrained()->cascadeOnDelete();` e índice compuesto `['tenant_id', 'id']`.
   - Excepción: `territorios` es catálogo compartido sin `tenant_id`.
   - Usar tipos decimales exactos para pesos y dinero (`decimal('qq', 10, 2)`, `decimal('monto', 12, 2)`).
2. **Modelos y Multitenancy:**
   - Aplicar el trait `BelongsToTenant` a todos los modelos operativos (`fail-closed`: lanza `MissingTenantContextException` si no hay `TenantContext` activo).
   - En jobs, comandos o servicios fuera de HTTP usar `TenantContext::run($tenantId, ...)`; para flujos globales autorizados (p. ej. login) usar `TenantContext::withoutTenantScope(...)`.
   - Proteger `MovimientoFinanciero` bloqueando el evento `deleting` en Eloquent (`return false;` o lanzando excepción).
3. **Controladores y Servicios:**
   - Usar `ApiResource` / `ResourceController` retornando siempre JSON y códigos HTTP semánticos (`200`, `201`, `401`, `403`, `404`, `422`).
   - Validar entrada con `FormRequest` acotando reglas `unique` y `exists` al `tenant_id` activo.
   - Encapsular flujos multi-tabla en clases dentro de `app/Services/` usando `DB::transaction()`.
4. **Pruebas:**
   - Cada endpoint debe incluir test en `tests/Feature/` verificando el caso exitoso y que `Tenant B` no pueda leer ni modificar registros de `Tenant A` (`404`).

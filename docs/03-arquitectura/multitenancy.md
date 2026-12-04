# Estrategia de Multitenancy y Aislamiento de Datos

> Versión 0.2 · 04/12/2026 · Decisión formalizada en [ADR-0002](adr/adr-0002-estrategia-multitenant.md)

## 1. Flujo de procesamiento transaccional por petición

Cada petición HTTP entrante sigue el flujo de seguridad y aislamiento en dos capas antes de ejecutar transacciones en PostgreSQL:

1. **Recepción de petición HTTP** con payload **JSON** y cabecera `Authorization: Bearer <token>`.
2. **Middleware Auth (`JWT / Sanctum`):** Valida la firma criptográfica del token sin estado (*Stateless*). Si es inválido o ausente, rechaza con `HTTP 401`.
3. **Middleware Tenant:** Decodifica/extrae el `tenant_id` asociado al usuario autenticado e inyecta el contexto global del tenant en el contenedor de servicios y en el ORM Eloquent.
4. **Apertura de transacción SQL (`DB::transaction`):** Garantiza atomicidad ACID en PostgreSQL para operaciones multi-tabla.
5. **Persistencia con Eloquent ORM:** Ejecuta consultas e inserciones filtradas automáticamente por `tenant_id` a nivel de fila.
6. **Commit y respuesta HTTP:** Confirma los cambios en PostgreSQL, despacha jobs asíncronos si aplica y retorna respuesta JSON (`HTTP 200` / `201`).

## 2. Reglas de implementación en Laravel + PostgreSQL

- **Columna `tenant_id` obligatoria:** Toda tabla operativa incluye llave foránea `tenant_id` (`NOT NULL`) con integridad referencial en PostgreSQL e índices compuestos `(tenant_id, id)`.
- **Trait `BelongsToTenant`:** Aplica un *Global Scope* en Eloquent (`WHERE tenant_id = ?`) y asigna automáticamente el `tenant_id` activo en el evento `creating`.
- **Catálogo compartido:** La tabla `territorios` carece de `tenant_id` y es de solo lectura para todos los tenants (`RF-010`).

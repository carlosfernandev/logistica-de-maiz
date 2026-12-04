# ADR-0001: Arquitectura API RESTful desacoplada en Laravel + SPA y PostgreSQL

- **Estado:** Aceptada
- **Fecha:** 04/12/2026
- **Decisores:** Autor del proyecto
- **Reemplaza:** `adr-0001-laravel-mvc-eloquent.md` (v0.1)

## Contexto

Los lineamientos técnicos del caso práctico (`U3 T4`) exigen un motor transaccional SaaS capaz de soportar alta concurrencia operativa, despliegue sin estado (*Stateless*), fuerte separación de responsabilidades entre interfaz y lógica de negocio, e integridad referencial estricta.

## Decisión

1. **API RESTful Stateless en Laravel:** Laravel actúa exclusivamente como controlador/API central comunicándose en formato **JSON** con un **Frontend SPA** desacoplado.
2. **Base de datos PostgreSQL:** Se selecciona **PostgreSQL** como motor relacional por su cumplimiento ACID, tipado estricto, integridad referencial nativa y soporte para migraciones versionadas deterministas.
3. **Diseño interno del backend:**
   - **Resource Controllers** con rutas RESTful protegidas e idempotentes (`/api/pedidos`, `/api/recepciones`, `/api/viajes`, etc.).
   - **Service Container (Inyección de Dependencias):** Extracción de la lógica transaccional compleja hacia clases de servicio inyectadas en los controladores para aislar transacciones y facilitar pruebas automatizadas.
   - **Laravel Jobs / Queues:** Delegación de generación de PDF y envío de notificaciones a *Workers* en segundo plano para garantizar respuestas HTTP inmediatas.

## Consecuencias

- **Positivas:** Escalabilidad independiente entre frontend y backend; contratos JSON claros; operaciones atómicas seguras en PostgreSQL; respuestas rápidas mediante procesamiento en cola.
- **Negativas / Riesgos:** Requiere gestionar CORS, autenticación por tokens (JWT/Sanctum) y contratos de API entre SPA y backend.

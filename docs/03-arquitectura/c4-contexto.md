# Arquitectura del sistema — Diagrama C4 (Nivel 1: Contexto y Contenedores)

> Versión 0.2 · 04/12/2026 · Parte del [SRS](../01-requerimientos/srs.md), sección 7

Representa la arquitectura desacoplada donde un **Cliente SPA** interactúa mediante **JSON sobre HTTPS** con la **API RESTful en Laravel**, respaldada por **PostgreSQL** y **Laravel Queues (Workers)**.

```mermaid
flowchart TB
    subgraph UsuariosDirectos["Usuarios directos (Con Token JWT/Sanctum por Tenant)"]
        Admin["Administrador / Jefe\n[Persona]\nConfigura tenant y precios, planifica\nrecolecciones y ventas, controla dinero y reportes"]
        Operativo["Recolector / Conductor\n[Persona]\nRegistra recepciones en finca, confirma\ncarga/entrega y reporta gastos de viaje"]
    end

    subgraph Plataforma["Plataforma SaaS Multitenant"]
        SPA["Frontend SPA\n[Aplicación Web Responsiva]\nInterfaz de usuario desacoplada"]
        API["Backend Laravel API\n[API RESTful Stateless · PHP]\nMiddlewares Auth/Tenant, Resource Controllers,\nService Container y ORM Eloquent"]
        Workers["Laravel Jobs / Queues\n[Workers Asíncronos]\nGeneración de PDF y envío de notificaciones"]
        DB[("PostgreSQL\n[Base de Datos Relacional]\nDatos transaccionales ACID aislados\npor tenant_id y catálogo Territorio")]
    end

    subgraph ActoresSinAcceso["Actores externos (Sin acceso en v1)"]
        Finquero["Finquero\n[Persona externa]\nEntrega maíz en finca y recibe pago"]
        Comprador["Comprador\n[Persona externa]\nRecibe maíz, entrega factura y paga"]
    end

    Admin -- "Usa interfaz web/móvil\n[HTTPS]" --> SPA
    Operativo -- "Usa interfaz móvil\n[HTTPS]" --> SPA
    SPA -- "Peticiones RESTful\n[JSON / Header Auth JWT]" --> API
    API -- "Consultas y transacciones SQL\n[Eloquent ORM]" --> DB
    API -. "Despacha tareas no bloqueantes\n[Cola]" .-> Workers
    Workers -- "Lee datos / registra estado" --> DB

    Finquero -. "Entrega grano y recibe pago\n(vía Recolector / Jefe)" .-> Operativo
    Comprador -. "Recibe despacho y liquida venta\n(vía Conductor / Jefe)" .-> Admin

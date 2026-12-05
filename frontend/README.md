# Frontend — Logística de Maíz

SPA independiente construida con React, TypeScript y Vite. Consume exclusivamente la API JSON de Laravel y mantiene el tenant activo a partir del usuario asociado al token Bearer.

## Requisitos

- Node.js 20 o superior y npm.
- API y PostgreSQL disponibles en `http://localhost:8000`.

## Inicio local

Desde este directorio:

```bash
npm install
cp .env.example .env.local
npm run dev
```

Abre `http://localhost:5173`. `VITE_API_BASE_URL` permite cambiar la URL base de la API. El backend permite este origen mediante `FRONTEND_URL`.

Para generar el bundle de producción:

```bash
npm run build
```

## Estructura

```text
src/
├── app/                  # Router, composición de la aplicación y sesión
├── features/
│   ├── auth/              # WF-01: login y servicios de autenticación
│   ├── dashboard/         # WF-02: métricas y acciones rápidas
│   ├── catalogos/         # FE-02: nodos, finqueros, compradores y camiones
│   ├── recoleccion/       # FE-02: órdenes, recepción física y precios
│   ├── viajes/            # FE-02: carga, consulta y cierre con merma
│   ├── ventas/            # FE-03: pedidos, estados, factura y comprobantes
│   └── finanzas/          # FE-03: saldos, pagos, cobros y reversas
├── shared/
│   ├── api/               # Cliente HTTP único, Bearer y manejo 401/403
│   ├── components/        # AppLayout y componentes visuales reutilizables
│   ├── constants/         # Navegación y permisos por rol
│   ├── styles/            # Tokens, reset mínimo y estilos de componentes compartidos
│   ├── types/             # Contratos JSON compartidos
│   └── utils/             # Formateo de moneda, quintales y fechas
├── main.tsx
└── styles.css
```

Cada feature mantiene sus páginas, componentes, servicios y tipos locales según los necesite. Las features pueden importar código desde `shared/`, pero no desde otras features. Los componentes React se mantienen por debajo de 200 líneas y delegan las llamadas API a sus servicios.

Los colores globales viven en `shared/styles/tokens.css`; `base.css` contiene solo el reset mínimo. Cada vista y componente visual importa su CSS Module co-ubicado para mantener aislados sus estilos.

## Autenticación y permisos

- El login usa `POST /api/login`; el token, usuario, rol y tenant quedan en `sessionStorage` durante la pestaña activa.
- Las solicitudes salen de `shared/api/httpClient.ts` con `Accept: application/json` y `Authorization: Bearer <token>`.
- Un `401` elimina la sesión y vuelve a Login; un `403` muestra una alerta de permisos.
- El tenant se resuelve desde el usuario del token. La SPA no selecciona el tenant mediante subdominio ni acepta un `tenant_id` enviado en formularios.
- Finanzas y sus saldos se muestran al rol `Jefe`, conforme a las autorizaciones de la API.

## Interfaz

La paleta y los patrones siguen [`docs/07-ui/ui-design.md`](../docs/07-ui/ui-design.md). `WF-01` a `WF-06` están implementados conforme a [`docs/06-wireframes/WIREFRAMES.md`](../docs/06-wireframes/WIREFRAMES.md). La interfaz prioriza móvil desde 360px, con controles táctiles amplios y disposición adaptable a escritorio. La captura de recepción contiene solo variables físicas; la aprobación de precio y los movimientos financieros son acciones separadas del Jefe.

La API actual no incluye listado de viajes ni de usuarios: el detalle se consulta por ID y el conductor se identifica con su ID numérico al crear un viaje.

La API de finanzas expone saldos agrupados y permite registrar/reversar movimientos, pero no ofrece consulta del historial. La SPA conserva en `sessionStorage` los movimientos creados en la sesión actual para presentar su trazabilidad; el historial anterior a esa sesión no se puede cargar desde el backend.

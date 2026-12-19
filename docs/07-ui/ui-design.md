# Guía de Diseño de Interfaz (UI Design System — Logística y Acopio)

> Versión 0.2 · 04/12/2026 · Referencia visual: set infográfico logístico (`image_ed7a3a.jpg`) · Aplicable a `FE-01`, `FE-02` y `FE-03`

Define el lenguaje visual, tokens de color, componentes de estado y reglas de composición para el **Frontend SPA (React + Vite)**, adaptando la estética de ilustración vectorial plana e infografía logística de la referencia al dominio agrícola de acopio de maíz.

## 1. Principios Visuales

1. **Estética Flat Vector & Infográfica (Sin ruido visual):** Superficies limpias y cálidas, bordes definidos (`1px` sólidos), ausencia de degradados complejos, sombras pesadas o efectos *glassmorphism*.
2. **Claridad Operativa y Alto Contraste (`RNF-004`, `RNF-005`):** Pensado para lectura rápida bajo luz solar en campo (pantallas móviles desde `360px`) y escaneo rápido de saldos y estados por el Jefe.
3. **Semántica Logística por Color y Forma:** Cada etapa del flujo (Acopio, Tránsito, Pago, Entrega, Alerta) utiliza insignias (*badges*) numeradas o geométricas con colores codificados consistentes.

## 2. Paleta de Color (Tokens CSS / Tailwind)

Extraída directamente de la composición cromática de la referencia logística:

| Token | Nombre | Hex | Uso en la interfaz |
|---|---|---|---|
| `--bg-canvas` | Crema Papel / Arena Suave | `#F8F4EC` | Fondo general de la aplicación (reduce fatiga visual frente al blanco puro). |
| `--bg-surface` | Blanco Marfil | `#FFFFFF` | Tarjetas de contenido, tablas de datos y modales. |
| `--text-primary` | Carbón Logístico | `#23272D` | Títulos, cifras clave (qq, montos en $) y texto principal. |
| `--text-secondary` | Gris Pizarra | `#5C6470` | Etiquetas de formulario, metadatos y subtítulos. |
| `--border-subtle` | Arena Borde | `#E2DACB` | Divisores de tablas, bordes de tarjetas e inputs. |
| `--brand-primary` | Azul Ruta / Tránsito | `#1D70B8` | Acción principal (CTA), enlaces activos, estado `Procesando` / `En Ruta`. |
| `--brand-accent` | Amarillo Maíz / Maquinaria | `#F2B705` | Indicadores de carga de camión, acopio de grano, estado `Pendiente`. |
| `--earth-kraft` | Kraft / Grano Seco | `#B68B5E` | Acentos secundarios de inventario en bodega / sacos / nodos físicos. |
| `--status-success` | Verde Acopio / Pagado | `#5CB85C` | Confirmaciones, estado `Pagado` / `Enviado`, saldo al día. |
| `--status-danger` | Rojo Alerta / Merma | `#D9534F` | Cancelaciones (`Cancelado`), advertencias de sobrepeso o precio fuera de rango. |
| `--status-info` | Cian Logístico | `#29A3B8` | Etiquetas de territorio (cantón/parroquia) y métricas de transporte. |

## 3. Tipografía y Jerarquía Numérica

- **Familia principal:** `Inter` o `Plus Jakarta Sans` (geométrica limpia, legible en pantallas pequeñas).
- **Datos numéricos y códigos (`tabular-nums`):** Aplicar `font-variant-numeric: tabular-nums` en todas las columnas de **quintales (`qq`)**, **porcentajes (`%` humedad/impurezas)**, **precios (`$`)** y **saldos** para garantizar alineación vertical perfecta.
- **Escala mínima:**
  - Título de pantalla: `20px` (`font-weight: 700`).
  - KPI / Cifra destacada (Stock o Saldo): `24px` (`font-weight: 700`).
  - Texto de cuerpo y celdas de tabla: `14px` (`font-weight: 400`).
  - Inputs táctiles en móvil (`WF-03`): altura mínima `44px` y fuente de `16px` (evita zoom automático en navegadores móviles).

## 4. Componentes Infográficos y Patrones de UI

Inspirados en los elementos visuales de la referencia:

1. **Stepper / Máquina de Estados del Pedido (`WF-05`):**
   - Representación horizontal mediante nodos numerados (`01 Pendiente` $\rightarrow$ `02 Pagado` $\rightarrow$ `03 Procesando` $\rightarrow$ `04 Enviado`) conectados por flechas direccionales, utilizando el código de color semántico (`#F2B705`, `#5CB85C`, `#1D70B8`, `#29A3B8`) y un botón de acción separado para `Cancelado` (`#D9534F`).
2. **Barra de Carga del Camión (`WF-04`):**
   - Barra de progreso horizontal segmentada que compara los quintales acumulados frente a la capacidad del camión, cambiando de `#1D70B8` (normal) a `#F2B705` (> 90 %) y `#D9534F` (exceso de capacidad, `RF-032`).
3. **Pins de Territorio y Nodos (`RF-011`, `RF-014`):**
   - Uso de insignias tipo marcador (*map-pin*) en tonos verde (`#5CB85C`), cian (`#29A3B8`) y kraft (`#B68B5E`) para distinguir visualmente `Finca`, `Centro de Acopio` y `Punto de Venta`.
4. **Iconografía:**
   - **Lucide React** (`stroke-width: 1.75px`), utilizando íconos concretos del dominio: `Truck` (viajes/camiones), `Warehouse` (bodega/acopio), `Wheat` o `Package` (lotes/quintales), `MapPin` (nodos/territorios), `Scale` (pesaje/merma) y `Wallet` / `Receipt` (finanzas/facturas).

## 5. Patrón de Navegación Orientada al Proceso, Centro de Comando y Comportamiento Móvil

### 5.1 Navegación Orientada al Proceso (Menú Lateral)

El menú lateral sigue el orden cronológico del flujo del grano, utilizando **títulos limpios sin prefijos numéricos ni corchetes**, y ocultando automáticamente las secciones restringidas según el rol autenticado (`Jefe`, `Admin`, `Recolector`, `Conductor`):

| Orden | Título en menú | Propósito operativo | Roles visibles |
|---:|---|---|---|
| 1 | **Panel de Control** | Resumen diario y bandejas accionables | `Jefe`, `Admin`, `Recolector`, `Conductor` |
| 2 | **Abastecimiento** | Órdenes de recolección y recepciones | `Jefe`, `Recolector` |
| 3 | **Logística y Acopio** | Viajes y seguimiento de carga | `Jefe`, `Admin`, `Conductor` |
| 4 | **Ventas y Entregas** | Pedidos de compradores | `Jefe`, `Admin` |
| 5 | **Caja y Saldos** | Cuentas por pagar y por cobrar | `Jefe` |
| 6 | **Configuración** | Catálogos (fincas, clientes, camiones) | `Jefe`, `Admin` |
| 7 | **Administración** | Gestión de usuarios operativos | `Admin` |

### 5.2 Bandejas Accionables en el Dashboard (`WF-02`)

Además de los KPIs principales (`tabular-nums`), el **Panel de Control** presenta bloques de **Tareas Pendientes Hoy** que enlazan directamente a la acción correspondiente:

- Recepciones pendientes de confirmación de precio final $\rightarrow$ enlace directo a **Abastecimiento** para aprobar precio.
- Comparativa de stock disponible frente a stock comprometido en pedidos.
- Pedidos pendientes/pagados con stock suficiente $\rightarrow$ botón directo a **Ventas y Entregas** para despachar.
- Entregas confirmadas con saldo pendiente de cobro $\rightarrow$ botón directo a **Caja y Saldos** para registrar el cobro.

### 5.3 Banner de Siguiente Paso (Next-Best-Action)

Las vistas de detalle (en especial `WF-05` **Ventas y Entregas**) incorporan un banner contextual que destaca **un único botón primario (`#1D70B8`)** con la siguiente acción lógica permitida:

- Si un pedido supera el stock disponible del nodo origen, se bloquea el despacho, se muestra la advertencia de faltante y se ofrece enlace directo a **Abastecimiento** para crear una orden de recolección.
- Al confirmar la entrega (`Enviado`), el banner muestra de inmediato el acceso directo para registrar el cobro en **Caja y Saldos**.

### 5.4 Selector de Vista Previa de Rol (`Jefe` / `Admin`)

Cuando el usuario autenticado tiene rol `Jefe` o `Admin`, la interfaz ofrece un **Selector de Vista Previa de Rol** (`Vista Jefe`, `Vista Recolector`, `Vista Conductor`) para inspeccionar el menú y las pantallas filtradas de cada rol sin cerrar sesión ni alterar el token activo.

### 5.5 Comportamiento Visual Móvil (`< 768px` / `360px`)

Para garantizar operación en campo sin desplazamiento horizontal (`RNF-004`, `RNF-005`):

- **Barra superior compacta (`56px`):** a la izquierda, botón hamburguesa (`Menu` con área táctil mínima `44×44 px`) + título corto de la vista o nombre truncado del tenant (`text-overflow: ellipsis`); a la derecha, insignia compacta de rol, botón de cierre de sesión y **atajo rápido en campo** para `Recolector` (`+ Recepción`) y `Conductor` (`Mi Viaje`).
- **Cajón deslizable (`268px`):** oculto por defecto (`translateX(-100%)`), superpuesto sobre `backdrop` semitransparente oscuro al abrirse, con **cierre automático** al seleccionar una ruta, tocar el `backdrop` o presionar `Escape`.
- **Ubicación de Vista Previa de Rol en móvil:** en pantallas `< 768px`, el selector se ubica dentro del cajón lateral para no saturar los `360px` superiores.

### 5.6 Onboarding por Rol (`Primeros pasos`, `/primeros-pasos`)

La aplicación incluye una pantalla permanente de guía de negocio accesible para los cuatro roles (`Jefe`, `Admin`, `Recolector`, `Conductor`) desde el menú lateral y desde un banner descartable en el Panel de Control:

- **Enfoque de dominio:** explica el flujo del grano y cuatro conceptos base (*acopio*, *quintal (qq)*, *merma* y *cuenta por pagar/cobrar*) sin alterar ni duplicar la lógica de permisos del backend.
- **Contenido aislado por rol:** filtra estrictamente por `user.rol`, detallando qué hace y qué no puede hacer cada rol, con enlaces directos a sus módulos operativos y miniaturas declarativas (`aria-hidden="true"`) construidas con tokens y CSS Modules.
- **Persistencia local por tenant y usuario:** almacena pasos completados, cierre del banner y última visita en `localStorage` bajo `maiz:onboarding:v1:<tenant_id>:<user_id>`, con acción **Reiniciar recorrido** que limpia únicamente esa clave sin afectar el token de sesión.

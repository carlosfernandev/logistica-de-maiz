# Riesgos, supuestos y dependencias

> Versión 0.1 (borrador) · 04/12/2026 · Parte del [SRS](../01-requerimientos/srs.md), sección 2.5

Identificación temprana de riesgos técnicos, operativos y legales del proyecto, junto con sus planes de mitigación y los supuestos bajo los cuales se planifica la versión 1.

## Matriz de riesgos

| ID | Riesgo | Categoría | Probabilidad | Impacto | Mitigación |
|---|---|---|---|---|---|
| **R-01** | **Falta de conectividad móvil en fincas rurales:** El recolector no tiene señal de datos al pesar el maíz y no puede registrar en tiempo real. | Operativo / Técnico | Alta | Medio | Permitir el registro diferido con captura manual de fecha y hora reales (`RF-021`). Dejar preparada la arquitectura para evolucionar a PWA con cola local en v2 (`RNF-003`). |
| **R-02** | **Fuga de datos entre tenants por error de consulta:** Una consulta SQL o reporte omite el filtro `tenant_id` y expone datos de otra asociación. | Seguridad | Baja | Crítico | Uso obligatorio del *trait* `BelongsToTenant` en Eloquent, prohibición de consultas `DB::table()` sin filtro explícito y pruebas automatizadas cruzadas (`RNF-001`). |
| **R-03** | **Baja adopción por usuarios de campo:** Recolectores o conductores con poca experiencia digital rechazan pantallas complejas. | Usabilidad | Media | Alto | Interfaces móviles minimalistas y de alto contraste (`RNF-005`), formularios cortos (< 60 s por recepción, `RNF-004`) y opción de operación centralizada por el Jefe (`PA-01`). |
| **R-04** | **Cuello de botella en el rol Jefe:** Al ser el único autorizado para negociar precios y autorizar dinero sin reemplazo (`PA-08`), su ausencia detiene liquidaciones. | Negocio | Media | Medio | Separar la captura física en campo (`RF-021`, ejecutada por el recolector) de la aprobación financiera (`RF-022`, ejecutada de forma asíncrona por el Jefe desde su móvil). |
| **R-05** | **Ambigüedad en cálculo de mermas y humedad:** Al no existir tabla fija de castigos (`PA-06`), pueden surgir disputas o errores de cálculo manual. | Negocio | Media | Medio | Registrar siempre los valores crudos de humedad (%) e impurezas (%) en la recepción (`RF-021`) y exigir motivo cuando el precio final salga de la banda piso/techo (`RF-026`). |
| **R-06** | **Incumplimiento de protección de datos personales:** Almacenar teléfonos y ubicaciones de finqueros sin base legal adecuada (`RNF-011`). | Legal | Baja | Alto | Verificar el alcance de la LOPDP de Ecuador antes del paso a producción, restringir el acceso a datos de finqueros por rol y aplicar cifrado en tránsito (HTTPS) y respaldos (`RNF-009`). |

## Supuestos del proyecto

- **S-01 (Hardware):** Los usuarios operan principalmente desde teléfonos inteligentes Android con navegador moderno y conectividad 3G/4G intermitente en zonas periurbanas/rurales.
- **S-02 (Unidad de medida):** Todas las transacciones comerciales del tenant se expresan en quintales (`qq`), asumiendo 100 libras salvo confirmación contraria en validación (`PA-01` pendiente).
- **S-03 (Facturación externa):** La asociación emite sus facturas electrónicas mediante herramientas externas del SRI y únicamente transcribe el número de comprobante al sistema (`RF-055`).
- **S-04 (Alcance financiero v1):** No existen anticipos a productores (`PA-04`) ni ventas a crédito a compradores (`PA-05`) durante la primera entrega.
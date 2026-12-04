La carpeta `docs/` va en la raíz del proyecto Laravel, al lado de `app/` y `tests/`. Laravel no trae nada con ese nombre, así que no hay conflicto. Mantenla fuera de `public/` para no exponerla.

## Organización de documentación

```
docs/
├── README.md                          índice y cómo leer la documentación
├── 01-requerimientos/
│   ├── srs.md                         introducción y descripción general
│   ├── glosario.md
│   ├── necesidades.md                 N-01 … N-05 con sus 5 porqués
│   ├── requerimientos-funcionales.md  RF por módulo
│   ├── requerimientos-no-funcionales.md
│   ├── preguntas-abiertas.md          con las respuestas del cliente
│   └── casos-de-uso/
│       ├── CU-01-registrar-recepcion.md
│       └── CU-02-despachar-venta.md
├── 02-modelos/
│   ├── modelo-de-dominio.md
│   ├── dfd-nivel-0.md                 (y luego dfd-nivel-1.md)
│   └── diagramas/                     fuentes del diagrama como código (.mmd / .puml)
├── 03-arquitectura/
│   ├── c4-contexto.md                 (luego c4-contenedores.md, c4-componentes.md)
│   ├── multitenancy.md
│   └── adr/
│       ├── 0001-laravel-mvc-con-eloquent.md
│       └── 0002-estrategia-multitenant.md
├── 04-pruebas/
│   ├── matriz-de-trazabilidad.md
│   └── casos-de-prueba/
│       └── CP-014-….md
└── 05-gestion/
    ├── control-de-cambios.md
    └── riesgos-y-supuestos.md
```

**Convenciones**

- Los números delante de las carpetas siguen el orden del proceso: requerimientos, modelos, arquitectura, pruebas y gestión.
- Los nombres van en minúsculas con guiones. Los IDs (RF-001, CU-01, CP-014) nunca se reutilizan: un requerimiento eliminado se marca como retirado, no se reasigna.
- Un caso de uso por archivo, para poder enlazarlo desde las pruebas.
- Los ADR (decisiones de arquitectura) llevan número y estado (propuesta, aceptada o reemplazada), y no se reescriben. Si cambias de decisión, creas otro ADR que reemplaza al anterior.
- Los diagramas se guardan como código dentro de `diagramas/`, como ya anotaste, y así se versionan con Git.
- Los requerimientos describen el qué y las decisiones técnicas van solo en `03-arquitectura/`.

**Equivalencia con el SRS actual**

| Sección del SRS | Archivo |
|---|---|
| 1 y 2 (introducción, descripción general) | `srs.md`, `glosario.md`, `necesidades.md` |
| 3, 11 y notas de diseño | `03-arquitectura/` |
| 4 y 5 (RF y RNF) | los dos archivos de requerimientos |
| 6 (casos de uso) | `casos-de-uso/` |
| 7 (dominio y diagramas) | `02-modelos/` y `c4-contexto.md` |
| 8 (MVP) | `srs.md` |
| 9 (trazabilidad) | `04-pruebas/matriz-de-trazabilidad.md` |
| 10 (preguntas abiertas) | `preguntas-abiertas.md` |

Laravel con MVC y Eloquent también afecta al SRS que ya escribí:

- La sección 11 habla de arquitectura hexagonal con dominio independiente del framework. Eloquent es Active Record: los modelos están ligados a la base de datos, así que esa nota ya no aplica.
- Con Eloquent, el aislamiento por tenant normalmente se resuelve con una columna `tenant_id` y filtros globales. RNF-001 se mantiene igual, pero la estrategia debe quedar registrada en `0002-estrategia-multitenant.md`.
- `0001-laravel-mvc-con-eloquent.md` registra la decisión que me acabas de dar.

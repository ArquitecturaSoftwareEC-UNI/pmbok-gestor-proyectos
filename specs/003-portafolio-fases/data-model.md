# Modelo de Datos MongoDB — Spec 003

**Base de datos:** MongoDB 7 (`mongodb/laravel-mongodb` v5)

---

## 1. Colección `projects`
Documento raíz del proyecto. Referencia a `users._id` mediante `manager_id` y embebe `deliverables` y `phase_approvals` para lecturas atómicas.

| Campo | Tipo | Obligatorio | Descripción |
|---|---|---|---|
| `_id` | ObjectId | Sí | Identificador único |
| `code` | string | Sí | Código único (ej. `PRJ-001`) |
| `name` | string | Sí | Nombre del proyecto |
| `description` | string | Sí | Descripción ejecutiva |
| `sponsor` | string | Sí | Patrocinador principal |
| `manager_id` | string | Sí | Referencia a `users._id` del gerente asignado |
| `manager_name` | string | Sí | Snapshot del nombre del gerente |
| `current_phase` | string | Sí | Fase actual (`inicio`, `planificacion`, `ejecucion`, `seguimiento_control`, `cierre`) |
| `phase_started_at` | ISODate | Sí | Fecha de ingreso a la fase actual |
| `status` | string | Sí | Estado (`activo`, `pausado`, `cerrado`) |
| `preliminary_budget` | float | Sí | Presupuesto preliminar |
| `start_date` | string \| null | No | Fecha preliminar de inicio |
| `end_date` | string \| null | No | Fecha preliminar de fin |
| `deliverables` | array\<object\> | Sí | Entregables embebidos (`code`, `name`, `phase`, `pmbok_domains`, `required`, `completed`, `completed_at`, `completed_by`) |
| `phase_approvals` | array\<object\> | Sí | Aprobaciones embebidas (`from_phase`, `to_phase`, `approved_by_id`, `approved_by_name`, `approved_at`, `comment`) |

**Índices recomendados:** `{ code: 1 }` (único), `{ manager_id: 1, current_phase: 1, status: 1 }`, `{ current_phase: 1, status: 1 }`.

---

## 2. Colección `phase_deliverable_templates`
| Campo | Tipo | Obligatorio | Descripción |
|---|---|---|---|
| `_id` | ObjectId | Sí | Identificador |
| `code` | string | Sí | Código único (ej. `INI-ACTA`) |
| `name` | string | Sí | Nombre del entregable |
| `phase` | string | Sí | Fase PMBOK |
| `pmbok_domains` | array\<string\> | Sí | Dominios de desempeño PMBOK 7 |
| `required` | bool | Sí | Obligatorio para avanzar de fase |

**Índice recomendado:** `{ phase: 1, code: 1 }` (único).

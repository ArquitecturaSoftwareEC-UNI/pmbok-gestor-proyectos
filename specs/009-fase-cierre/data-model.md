# Modelo de Datos — Spec 009 (MongoDB)

## Colección `project_closures`
| Campo | Tipo | Descripción |
|---|---|---|
| `_id` | ObjectId | Identificador único |
| `project_id` | string | ID del proyecto (relación 1:1) |
| `executive_summary` | string | Resumen ejecutivo del cierre |
| `objectives_achievement` | string | Cumplimiento de objetivos del Acta |
| `final_cost` | float | Costo final real del proyecto |
| `actual_end_date` | string | Fecha real de finalización (`YYYY-MM-DD`) |
| `handover_notes` | string\|null | Notas de transición operativa y liberación de recursos |
| `status` | string | `borrador` o `cerrado` |
| `sponsor_acceptance_name` | string\|null | Nombre del Sponsor que acepta el cierre |
| `closed_by_id` | string\|null | ID del usuario que ejecuta el cierre |
| `closed_by_name` | string\|null | Nombre del usuario que ejecuta el cierre |
| `closed_at` | datetime\|null | Fecha/hora de cierre formal |
| `closure_notes` | string\|null | Acta o comentario final de cierre |

## Colección `lessons_learned`
| Campo | Tipo | Descripción |
|---|---|---|
| `_id` | ObjectId | Identificador único |
| `project_id` | string | ID del proyecto |
| `category` | string | Área o dominio PMBOK (`Planificación`, `Equipo`, `Técnico`, etc.) |
| `type` | string | `exito` o `mejora` |
| `situation` | string | Situación o evento observado |
| `impact` | string | Impacto positivo o negativo |
| `recommendation` | string | Recomendación para futuros proyectos |
| `recorded_by_name` | string | Nombre del autor |

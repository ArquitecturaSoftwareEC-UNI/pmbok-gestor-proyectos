# Modelo de Datos — Spec 004 (MongoDB)

## Colección `project_charters`
| Campo | Tipo | Descripción |
|---|---|---|
| `_id` | ObjectId | Identificador único |
| `project_id` | string | ID del proyecto (relación 1:1) |
| `justification` | string | Propósito y justificación del proyecto |
| `objectives` | string | Objetivos medibles y criterios de éxito |
| `high_level_scope` | string | Alcance de alto nivel |
| `milestones_summary` | string\|null | Hitos principales |
| `assumptions` | string\|null | Supuestos clave |
| `constraints` | string\|null | Restricciones |
| `approved_budget` | float | Presupuesto aprobado preliminar |
| `development_approach` | string | `predictivo`, `hibrido` o `adaptativo` |
| `status` | string | `borrador` o `aprobada` |
| `sponsor_name` | string\|null | Nombre del Sponsor que aprueba |
| `approved_by_id` | string\|null | ID del usuario que registra la aprobación |
| `approved_by_name` | string\|null | Nombre del usuario que registra la aprobación |
| `approved_at` | datetime\|null | Fecha/hora de aprobación |
| `approval_notes` | string\|null | Notas o acta de aprobación |

## Colección `stakeholders`
| Campo | Tipo | Descripción |
|---|---|---|
| `_id` | ObjectId | Identificador único |
| `project_id` | string | ID del proyecto |
| `name` | string | Nombre del interesado |
| `role` | string | Rol o cargo |
| `organization` | string | Organización o área |
| `email` | string\|null | Correo electrónico |
| `power` | string | `bajo` o `alto` |
| `interest` | string | `bajo` o `alto` |
| `engagement_strategy` | string | Estrategia calculada por cuadrante Poder/Interés |
| `expectations` | string\|null | Expectativas o requisitos principales |

# Modelo de Datos — Spec 006 (MongoDB)

## Colección `planning_baselines`
Decisión de diseño: relación 1:1 por `project_id` con `wbs_items` y `schedule_milestones` embebidos para lectura atómica de la línea base completa, e `history` embebido para conservar versiones congeladas ante futuros cambios aprobados.

| Campo | Tipo | Descripción |
|---|---|---|
| `_id` | ObjectId | Identificador único |
| `project_id` | string | ID del proyecto (índice único lógico) |
| `version` | int | Versión de línea base (inicia en `1`) |
| `development_approach` | string | `predictivo`, `hibrido` o `adaptativo` |
| `tailoring_notes` | string\|null | Criterios de adaptación (tailoring) PMBOK 7 |
| `scope_statement` | string\|null | Enunciado detallado del alcance |
| `wbs_items` | array | Lista embebida `{code, title, deliverable, acceptance_criteria, estimated_hours}` |
| `planned_start_date` | string\|null | Fecha de inicio planificada (`YYYY-MM-DD`) |
| `planned_end_date` | string\|null | Fecha de fin planificada (`YYYY-MM-DD`) |
| `schedule_milestones` | array | Lista embebida `{name, due_date, deliverable_code, planned_value}` |
| `cost_baseline` | float | Línea base de presupuesto (BAC) |
| `status` | string | `borrador` o `aprobada` |
| `approved_by_id` | string\|null | ID del usuario que aprueba/congela |
| `approved_by_name` | string\|null | Nombre del usuario que aprueba/congela |
| `approved_at` | datetime\|null | Fecha/hora de congelamiento |
| `approval_notes` | string\|null | Comentario de aprobación |
| `history` | array | Instantáneas de versiones previas |

## Colección `project_risks`
Decisión de diseño: colección referenciada por `project_id` para permitir filtrado, ordenamiento por severidad y seguimiento continuo en fases posteriores.

| Campo | Tipo | Descripción |
|---|---|---|
| `_id` | ObjectId | Identificador único |
| `project_id` | string | ID del proyecto |
| `code` | string | Código del riesgo (ej. `RSK-01`) |
| `title` | string | Título corto del riesgo |
| `description` | string\|null | Descripción detallada |
| `category` | string | Categoría (`Técnico`, `Alcance`, `Cronograma`, `Costo`, `Equipo`, `Externo`) |
| `probability` | string | `bajo`, `medio` o `alto` |
| `impact` | string | `bajo`, `medio` o `alto` |
| `severity_score` | int | Puntuación `1..9` (`probabilidad * impacto`) |
| `severity_level` | string | `Bajo`, `Medio`, `Alto` o `Crítico` |
| `response_strategy` | string | `Mitigar`, `Evitar`, `Transferir`, `Aceptar` o `Explotar` |
| `mitigation_plan` | string | Plan de respuesta o mitigación |
| `owner` | string | Responsable del riesgo |
| `status` | string | Estado (`identificado`, `en_seguimiento`, `mitigado`, `cerrado`) |

## Colección `raci_entries`
Decisión de diseño: colección referenciada por `project_id` para gestión independiente de filas de la matriz RACI.

| Campo | Tipo | Descripción |
|---|---|---|
| `_id` | ObjectId | Identificador único |
| `project_id` | string | ID del proyecto |
| `activity` | string | Actividad o paquete de trabajo |
| `role_name` | string | Rol o integrante del equipo |
| `raci` | string | `R`, `A`, `C` o `I` |
| `notes` | string\|null | Aclaraciones de responsabilidad |

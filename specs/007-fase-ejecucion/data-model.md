# Modelo de Datos — Spec 007 (MongoDB)

## Colección `execution_deliverables`
Decisión de diseño: colección referenciada por `project_id` para permitir consultas, aceptación individual por el cliente y cálculo de valor ganado por entregable.

| Campo | Tipo | Descripción |
|---|---|---|
| `_id` | ObjectId | Identificador único |
| `project_id` | string | ID del proyecto |
| `wbs_code` | string | Código EDT/Backlog asociado |
| `title` | string | Nombre del entregable |
| `description` | string\|null | Descripción técnica |
| `acceptance_criteria` | string | Criterios de aceptación |
| `responsible_name` | string | Responsable de entrega |
| `planned_value` | float | Valor planificado asignado (PV) |
| `progress_percent` | int | Porcentaje de avance (`0..100`) |
| `status` | string | `pendiente`, `en_progreso`, `en_revision`, `aceptado`, `rechazado` |
| `client_accepted_by` | string\|null | Nombre del cliente o aprobador |
| `client_accepted_at` | datetime\|null | Fecha/hora de aceptación |
| `acceptance_notes` | string\|null | Observaciones de aceptación o rechazo |

## Colección `work_logs`
Decisión de diseño: colección referenciada por `project_id` para registrar bitácora cronológica de horas y costos reales (`AC`).

| Campo | Tipo | Descripción |
|---|---|---|
| `_id` | ObjectId | Identificador único |
| `project_id` | string | ID del proyecto |
| `deliverable_id` | string\|null | ID opcional del entregable asociado |
| `deliverable_code` | string\|null | Código del entregable asociado |
| `team_member` | string | Integrante del equipo |
| `work_date` | string | Fecha de trabajo (`YYYY-MM-DD`) |
| `hours_worked` | float | Horas invertidas |
| `actual_cost` | float | Costo real incurrido (`AC`) |
| `progress_summary` | string | Descripción del avance realizado |
| `recorded_by_id` | string | ID del usuario que registra |
| `recorded_by_name` | string | Nombre del usuario que registra |

## Colección `project_issues`
Decisión de diseño: colección referenciada por `project_id` para trazabilidad de impedimentos del equipo.

| Campo | Tipo | Descripción |
|---|---|---|
| `_id` | ObjectId | Identificador único |
| `project_id` | string | ID del proyecto |
| `code` | string | Código del impedimento (ej. `IMP-01`) |
| `title` | string | Título del impedimento |
| `severity` | string | `bajo`, `medio`, `alto` |
| `owner` | string | Responsable de resolución |
| `status` | string | `abierto`, `en_proceso`, `resuelto` |
| `resolution_notes` | string\|null | Acciones tomadas para resolverlo |
| `resolved_at` | datetime\|null | Fecha/hora de resolución |

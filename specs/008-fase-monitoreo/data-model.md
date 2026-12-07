# Modelo de Datos — Spec 008 (MongoDB)

## Colección `evm_measurements`
| Campo | Tipo | Descripción |
|---|---|---|
| `_id` | ObjectId | Identificador único |
| `project_id` | string | ID del proyecto |
| `measurement_date` | string | Fecha de corte (`YYYY-MM-DD`) |
| `bac` | float | Presupuesto a la conclusión (BAC) |
| `pv` | float | Valor planificado (PV) |
| `ev` | float | Valor ganado (EV) |
| `ac` | float | Costo real (AC) |
| `cv` | float | Variación de costo (`EV - AC`) |
| `sv` | float | Variación de cronograma (`EV - PV`) |
| `cpi` | float | Índice de desempeño de costo (`EV / AC`) |
| `spi` | float | Índice de desempeño de cronograma (`EV / PV`) |
| `eac` | float | Estimación a la conclusión (`BAC / CPI`) |
| `etc` | float | Estimación hasta concluir (`EAC - AC`) |
| `vac` | float | Variación a la conclusión (`BAC - EAC`) |
| `notes` | string\|null | Observaciones de análisis |
| `recorded_by_id` | string | ID del usuario que registra |
| `recorded_by_name` | string | Nombre del usuario que registra |

## Colección `change_requests`
| Campo | Tipo | Descripción |
|---|---|---|
| `_id` | ObjectId | Identificador único |
| `project_id` | string | ID del proyecto |
| `code` | string | Código de solicitud (ej. `SC-01`) |
| `title` | string | Título del cambio |
| `description` | string | Descripción del cambio |
| `impact_area` | string | `alcance`, `cronograma`, `costo` o `integral` |
| `cost_delta` | float | Variación monetaria solicitada |
| `schedule_delta_days` | int | Variación de plazo en días |
| `justification` | string | Justificación del cambio |
| `status` | string | `solicitada`, `aprobada` o `rechazada` |
| `requested_by_id` | string | ID del solicitante |
| `requested_by_name` | string | Nombre del solicitante |
| `reviewed_by_id` | string\|null | ID del revisor |
| `reviewed_by_name` | string\|null | Nombre del revisor |
| `reviewed_at` | datetime\|null | Fecha/hora de decisión |
| `review_notes` | string\|null | Comentarios de aprobación o rechazo |

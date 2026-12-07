# Modelo de Datos MongoDB — Spec 005 (CMI Básico)

**Base de datos:** MongoDB 7 (`mongodb/laravel-mongodb` v5)

---

## 1. Decisión arquitectónica: Proyección calculada en tiempo real vs. colección materializada
En el cierre del MVP (`005-cmi-basico`), el volumen de proyectos por organización es acotado y toda la información fuente ya reside en documentos atómicos de baja latencia:
- **`projects`:** `code`, `name`, `manager_id`, `manager_name`, `sponsor`, `current_phase`, `phase_started_at`, `status`, `preliminary_budget`, `start_date`, `end_date` y el arreglo embebido `deliverables`.
- **`project_charters`:** relación `1:1` por `project_id` con `status` (`borrador` / `aprobada`) y `approved_budget`.
- **`stakeholders`:** relación `1:N` por `project_id` para el conteo de interesados identificados.

**Decisión:** No se crea ninguna colección redundante en `005-cmi-basico`. `CmiService` proyecta los indicadores en tiempo real mediante **3 consultas en lote** (`projects`, `project_charters` con `whereIn('project_id', ...)` y `stakeholders` con `whereIn('project_id', ...)`), garantizando consistencia inmediata frente a cambios de fase o entregables y eliminando cualquier problema de consultas `N+1`. En la Spec `010-cmi-completo` se añadirá únicamente la colección de configuración de umbrales y snapshots históricos de KPIs/EVM.

```mermaid
erDiagram
    USERS ||--o{ PROJECTS : "manager_id"
    PROJECTS ||--o| PROJECT_CHARTERS : "project_id"
    PROJECTS ||--o{ STAKEHOLDERS : "project_id"
    PROJECTS {
        ObjectId _id
        string code
        string name
        string manager_id
        string manager_name
        string current_phase
        ISODate phase_started_at
        string status
        float preliminary_budget
        string end_date
        array deliverables
    }
    PROJECT_CHARTERS {
        ObjectId _id
        string project_id
        string status
        float approved_budget
    }
    STAKEHOLDERS {
        ObjectId _id
        string project_id
        string engagement_strategy
    }
```

---

## 2. Estructura de datos proyectada por `CmiService`

### 2.1 Proyección `ProjectCmiSnapshot` (arreglo tipado en memoria)
| Campo | Tipo | Origen / Regla de cálculo |
|---|---|---|
| `project` | `Project` | Documento raíz del proyecto |
| `phase` | `ProjectPhase` | Enum de `project.current_phase` |
| `status` | `ProjectStatus` | Enum de `project.status` |
| `days_in_phase` | `int` | Días enteros desde `phase_started_at` hasta `now()` (`>= 0`) |
| `phase_required_total` | `int` | Entregables `required = true` en `current_phase` |
| `phase_required_completed` | `int` | Entregables obligatorios completos en `current_phase` |
| `phase_required_pending` | `int` | `phase_required_total - phase_required_completed` |
| `phase_required_pct` | `float` | Porcentaje de avance obligatorio en la fase actual (`0..100`) |
| `total_deliverables` | `int` | Total de entregables embebidos en las 5 fases |
| `completed_deliverables` | `int` | Total de entregables con `completed = true` |
| `overall_pct` | `float` | Avance global de entregables del ciclo de vida (`0..100`) |
| `missing_required_names` | `list<string>` | Nombres de entregables obligatorios pendientes en la fase actual |
| `phase_breakdown` | `list<array>` | Conteo de completos y pendientes en cada una de las 5 fases PMBOK 7 |
| `charter_status` | `string` | `Sin redactar`, `Borrador` o `Aprobada` |
| `effective_budget` | `float` | `charter.approved_budget` si existe acta, o `project.preliminary_budget` |
| `stakeholders_count` | `int` | Cantidad de interesados registrados para el proyecto |
| `semaphore` | `HealthSemaphore` | `saludable`, `atencion` o `critico` según umbrales por defecto |
| `health_reason` | `string` | Explicación legible en español del estado del semáforo |
| `has_alert` | `bool` | `true` cuando `semaphore` es `critico` o `atencion` |

---

## 3. Índices de consulta aprovechados / recomendados
- `projects`: `{ manager_id: 1, current_phase: 1, status: 1 }` (listado CMI por gerente) y `{ current_phase: 1, status: 1 }` (agregación del portafolio).
- `project_charters`: `{ project_id: 1 }` (único).
- `stakeholders`: `{ project_id: 1 }`.

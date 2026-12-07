# Plan Técnico — Spec 006: Fase de Planificación

## Arquitectura MVC
- **Enums**:
  - Reutilización de `App\Enums\DevelopmentApproach`.
  - Nuevos: `BaselineStatus` (`borrador`, `aprobada`), `RiskLevel` (`bajo`, `medio`, `alto`), `RaciRole` (`R`, `A`, `C`, `I`).
- **Modelos MongoDB**:
  - `PlanningBaseline` (`planning_baselines`) con ítems de EDT/Backlog e hitos embebidos.
  - `ProjectRisk` (`project_risks`).
  - `RaciEntry` (`raci_entries`).
- **Servicio**:
  - `PlanningService`: gestión de alcance/enfoque, cronograma/presupuesto, aprobación/congelamiento de líneas base, CRUD de riesgos con cálculo de severidad, CRUD de matriz RACI, sincronización de entregables `PLA-ENFOQUE`, `PLA-CRONOGRAMA` y `PLA-RIESGOS` mediante `PhaseEngineService::setDeliverableState()`, y registro en `AuditLogService`.
- **Form Requests**:
  - `SaveScopeRequest`, `SaveScheduleBaselineRequest`, `ApproveBaselineRequest`, `StoreRiskRequest`, `StoreRaciRequest`.
- **Controlador delgado (sin herencia de `Controller`)**:
  - `ProjectPlanningController` con autorización vía `ProjectPolicy` (`view`, `managePhase`).
- **Vistas Blade (Tailwind CSS v4 + WCAG 2.2 AA)**:
  - `resources/views/projects/planning/show.blade.php`.
  - Enlace directo desde `resources/views/projects/show.blade.php`.
- **Pruebas TDD (Pest)**:
  - `tests/Unit/Services/PlanningServiceTest.php`
  - `tests/Feature/Projects/ProjectPlanningTest.php`

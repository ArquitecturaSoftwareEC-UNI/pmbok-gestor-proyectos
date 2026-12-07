# Plan Técnico — Spec 007: Fase de Ejecución

## Arquitectura MVC
- **Enums**:
  - Reutilización de `App\Enums\RiskLevel` para severidad de impedimentos.
  - Nuevos: `DeliverableStatus` (`pendiente`, `en_progreso`, `en_revision`, `aceptado`, `rechazado`) y `TeamIssueStatus` (`abierto`, `en_proceso`, `resuelto`).
- **Modelos MongoDB**:
  - `ExecutionDeliverable` (`execution_deliverables`).
  - `WorkLog` (`work_logs`).
  - `ProjectIssue` (`project_issues`).
- **Servicio**:
  - `ExecutionService`: gestión de entregables y aceptación del cliente, registro de avance/horas/costos reales, resumen de ejecución, gestión de impedimentos, sincronización de `EJE-ENTREGABLES` y `EJE-AVANCE` mediante `PhaseEngineService::setDeliverableState()`, y registro en `AuditLogService`.
- **Form Requests**:
  - `StoreExecutionDeliverableRequest`, `AcceptDeliverableRequest`, `RejectDeliverableRequest`, `StoreWorkLogRequest`, `StoreIssueRequest`, `ResolveIssueRequest`.
- **Controlador delgado (sin herencia de `Controller`)**:
  - `ProjectExecutionController` con autorización vía `ProjectPolicy` (`view`, `managePhase`).
- **Vistas Blade (Tailwind CSS v4 + WCAG 2.2 AA)**:
  - `resources/views/projects/execution/show.blade.php`.
  - Enlace directo desde `resources/views/projects/show.blade.php`.
- **Pruebas TDD (Pest)**:
  - `tests/Unit/Services/ExecutionServiceTest.php`
  - `tests/Feature/Projects/ProjectExecutionTest.php`

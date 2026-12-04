# Plan Técnico — Spec 004: Fase de Inicio

## Arquitectura MVC
- **Enums**: `DevelopmentApproach`, `CharterStatus`, `StakeholderLevel`.
- **Modelos MongoDB**: `ProjectCharter` (`project_charters`) y `Stakeholder` (`stakeholders`).
- **Servicios**:
  - Extensión de `PhaseEngineService::setDeliverableState()` para sincronización idempotente de entregables por código desde módulos de fase.
  - `InitiationService`: gestión del Acta de Constitución, aprobación del Sponsor, CRUD de interesados, generación de la Matriz Poder/Interés y auditoría.
- **Form Requests**: `SaveCharterRequest`, `ApproveCharterRequest`, `StoreStakeholderRequest`.
- **Controlador delgado**: `ProjectInitiationController` con autorización vía `ProjectPolicy`.
- **Vistas Blade (Tailwind CSS v4 + WCAG 2.2 AA)**:
  - `resources/views/projects/initiation/show.blade.php`
  - Enlace directo desde `resources/views/projects/show.blade.php`.
- **Pruebas TDD (Pest)**:
  - `tests/Unit/Services/InitiationServiceTest.php`
  - `tests/Feature/Projects/ProjectInitiationTest.php`

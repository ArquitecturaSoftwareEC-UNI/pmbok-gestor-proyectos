# Plan Técnico — Spec 009: Fase de Cierre

## Arquitectura MVC
- **Enums**: `ClosureStatus` (`borrador`, `cerrado`), `LessonType` (`exito`, `mejora`).
- **Modelos MongoDB**: `ProjectClosure` (`project_closures`), `LessonLearned` (`lessons_learned`).
- **Servicio**:
  - `ClosureService`: gestión del informe final de cierre, CRUD de lecciones aprendidas, cierre formal e inmutable del proyecto, sincronización de `CIE-INFORME` y `CIE-LECCIONES` mediante `PhaseEngineService::setDeliverableState()`, y registro en `AuditLogService`.
- **Form Requests**: `SaveClosureRequest`, `CloseProjectRequest`, `StoreLessonRequest`.
- **Controlador delgado (sin herencia de `Controller`)**: `ProjectClosureController` con autorización vía `ProjectPolicy`.
- **Vistas Blade (Tailwind CSS v4 + WCAG 2.2 AA)**:
  - `resources/views/projects/closure/show.blade.php`.
  - Enlace directo desde `resources/views/projects/show.blade.php`.
- **Pruebas TDD (Pest)**:
  - `tests/Unit/Services/ClosureServiceTest.php`
  - `tests/Feature/Projects/ProjectClosureTest.php`

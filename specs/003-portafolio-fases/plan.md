# Plan Técnico 003: Portafolio de proyectos y motor de fases

**Spec:** `specs/003-portafolio-fases/spec.md`
**Rama:** `003-portafolio-fases`
**Constitución:** `.specify/memory/constitution.md`

---

## 1. Arquitectura MVC (Laravel 12 + MongoDB)
- **Enums:**
  - `App\Enums\ProjectPhase`: `inicio`, `planificacion`, `ejecucion`, `seguimiento_control`, `cierre` con `label()`, `order()`, `next()`, `pmbokDomains()`, `values()`.
  - `App\Enums\ProjectStatus`: `activo`, `pausado`, `cerrado` con `label()`, `values()`.
- **Modelos MongoDB (`mongodb/laravel-mongodb` v5):**
  - `App\Models\Project`: colección `projects`, referencia `manager_id` a `users._id`, arrays embebidos `deliverables` y `phase_approvals`.
  - `App\Models\PhaseDeliverableTemplate`: colección `phase_deliverable_templates`.
- **Services:**
  - `App\Services\PhaseTemplateService`: defaults PMBOK 7 + CRUD de plantillas con auditoría.
  - `App\Services\ProjectService`: listado filtrado con aislamiento estricto por rol, creación y edición de proyectos con auditoría.
  - `App\Services\PhaseEngineService`: entregables por fase, cálculo de faltantes, alternancia controlada en fase actual y avance estricto con aprobación registrada y auditoría.
- **Policies:**
  - `App\Policies\ProjectPolicy` y `App\Policies\PhaseDeliverableTemplatePolicy`.
- **Form Requests:**
  - `StoreProjectRequest`, `UpdateProjectRequest`, `AdvancePhaseRequest`, `StorePhaseTemplateRequest`.
- **Controllers delgados:**
  - `ProjectController`, `ProjectPhaseController`, `Admin\PhaseTemplateController`.
- **Vistas Blade + Tailwind CSS (WCAG 2.2 AA):**
  - Portafolio filtrable (`/proyectos`), crear/editar proyecto, detalle con stepper accesible de las 5 fases PMBOK, checklist de entregables, historial de aprobaciones y gestión de plantillas (`/admin/entregables-fase`).

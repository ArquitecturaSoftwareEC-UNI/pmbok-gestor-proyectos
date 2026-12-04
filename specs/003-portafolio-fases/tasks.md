# Tareas 003: Portafolio de proyectos y motor de fases

**Rama:** `003-portafolio-fases`
**Regla TDD:** Tests escritos y validados con cobertura ≥ 80 % en `Services` y `Policies`.

---

## Fase 1: Enums, Modelos MongoDB y Policies
- [x] **T001** Crear `App\Enums\ProjectPhase` y `App\Enums\ProjectStatus`.
- [x] **T002** Crear modelos MongoDB `App\Models\Project` y `App\Models\PhaseDeliverableTemplate`.
- [x] **T003** Crear `App\Policies\ProjectPolicy` y `App\Policies\PhaseDeliverableTemplatePolicy` y registrarlas en `AppServiceProvider`.

## Fase 2: Tests primero (TDD)
- [x] **T004** `[P]` Tests unitarios: `PhaseEngineServiceTest`, `ProjectServiceTest` y `ProjectPolicyTest`.
- [x] **T005** `[P]` Tests de integración: `ProjectPortfolioTest`, `ProjectPhaseWorkflowTest` y `PhaseTemplateManagementTest`.

## Fase 3: Implementación MVC y Vistas Accesibles (WCAG 2.2 AA)
- [x] **T006** Implementar `PhaseTemplateService`, `ProjectService` y `PhaseEngineService`.
- [x] **T007** Implementar Form Requests (`StoreProjectRequest`, `UpdateProjectRequest`, `AdvancePhaseRequest`, `StorePhaseTemplateRequest`).
- [x] **T008** Implementar Controllers (`ProjectController`, `ProjectPhaseController`, `Admin\PhaseTemplateController`) y rutas en `routes/web.php`.
- [x] **T009** Crear vistas Blade accesibles en español (`projects/*`, `admin/phase-templates/index`) y actualizar navegación en `layouts/app.blade.php` y `dashboard.blade.php`.

## Fase 4: Verificación y PR
- [x] **T010** Compilar assets (`npm run build`), verificar estilo Pint y tipos Larastan, actualizar `CLAUDE.md` y subir rama `003-portafolio-fases` para PR a `main`.

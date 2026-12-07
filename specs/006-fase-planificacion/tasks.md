# Tareas — Spec 006: Fase de Planificación

- [x] Crear rama `006-fase-planificacion` desde `main` actualizado y documentación SDD (`spec.md`, `plan.md`, `data-model.md`, `tasks.md`).
- [ ] Escribir pruebas unitarias y de integración TDD (`PlanningServiceTest`, `ProjectPlanningTest`) antes de la implementación.
- [ ] Crear enums `BaselineStatus`, `RiskLevel`, `RaciRole`.
- [ ] Crear modelos MongoDB `PlanningBaseline`, `ProjectRisk`, `RaciEntry`.
- [ ] Implementar `PlanningService` con sincronización de `PLA-ENFOQUE`, `PLA-CRONOGRAMA`, `PLA-RIESGOS`, congelamiento de líneas base y auditoría.
- [ ] Crear Form Requests (`SaveScopeRequest`, `SaveScheduleBaselineRequest`, `ApproveBaselineRequest`, `StoreRiskRequest`, `StoreRaciRequest`), `ProjectPlanningController` y rutas en `routes/web.php`.
- [ ] Crear vista accesible `resources/views/projects/planning/show.blade.php` y enlazarla desde `resources/views/projects/show.blade.php`.
- [ ] Verificar Pint, Larastan nivel 5 (0 errores), Pest con cobertura ≥ 80 % y chequeo de observabilidad vía MCP (Prometheus/Grafana).
- [ ] Compilar assets (`npm run build`), hacer commit y push para PR de `006-fase-planificacion`.

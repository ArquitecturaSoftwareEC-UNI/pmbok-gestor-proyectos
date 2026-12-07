# Tareas — Spec 007: Fase de Ejecución

- [x] Crear rama `007-fase-ejecucion` desde `main` y documentación SDD (`spec.md`, `plan.md`, `data-model.md`, `tasks.md`).
- [ ] Escribir pruebas unitarias y de integración TDD (`ExecutionServiceTest`, `ProjectExecutionTest`) antes de la implementación.
- [ ] Crear enums `DeliverableStatus`, `TeamIssueStatus`.
- [ ] Crear modelos MongoDB `ExecutionDeliverable`, `WorkLog`, `ProjectIssue`.
- [ ] Implementar `ExecutionService` con sincronización de `EJE-ENTREGABLES` y `EJE-AVANCE`, resumen de horas/costos y auditoría.
- [ ] Crear Form Requests, `ProjectExecutionController` y rutas en `routes/web.php`.
- [ ] Crear vista accesible `resources/views/projects/execution/show.blade.php` y enlazarla desde `resources/views/projects/show.blade.php`.
- [ ] Verificar Pint, Larastan nivel 5 (0 errores), Pest con cobertura ≥ 80 % y observabilidad MCP antes del PR.

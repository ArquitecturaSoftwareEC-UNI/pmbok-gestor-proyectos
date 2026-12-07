# Tareas — Spec 008: Fase de Seguimiento y Control

- [x] Crear rama `008-fase-monitoreo` desde `main` y documentación SDD (`spec.md`, `plan.md`, `data-model.md`, `tasks.md`).
- [ ] Escribir pruebas unitarias y de integración TDD (`MonitoringServiceTest`, `ProjectMonitoringTest`) incluyendo casos numéricos EVM exactos.
- [ ] Crear enums `ChangeRequestStatus`, `ChangeImpactArea`.
- [ ] Crear modelos MongoDB `EvmMeasurement`, `ChangeRequest`.
- [ ] Implementar `MonitoringService` con cálculos EVM, control de cambios, sincronización de `SEG-EVM` y `SEG-CAMBIOS` y auditoría.
- [ ] Crear Form Requests, `ProjectMonitoringController` y rutas en `routes/web.php`.
- [ ] Crear vista accesible `resources/views/projects/monitoring/show.blade.php` y enlazarla desde `resources/views/projects/show.blade.php`.
- [ ] Verificar Pint, Larastan nivel 5 (0 errores), Pest con cobertura ≥ 80 % y observabilidad MCP antes del PR.

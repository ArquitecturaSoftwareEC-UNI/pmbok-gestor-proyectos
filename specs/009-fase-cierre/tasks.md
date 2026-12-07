# Tareas — Spec 009: Fase de Cierre

- [x] Crear rama `009-fase-cierre` desde `main` y documentación SDD (`spec.md`, `plan.md`, `data-model.md`, `tasks.md`).
- [ ] Escribir pruebas unitarias y de integración TDD (`ClosureServiceTest`, `ProjectClosureTest`) antes de la implementación.
- [ ] Crear enums `ClosureStatus`, `LessonType`.
- [ ] Crear modelos MongoDB `ProjectClosure`, `LessonLearned`.
- [ ] Implementar `ClosureService` con sincronización de `CIE-INFORME` y `CIE-LECCIONES`, cierre formal del proyecto (`ProjectStatus::Cerrado`) y auditoría.
- [ ] Crear Form Requests, `ProjectClosureController` y rutas en `routes/web.php`.
- [ ] Crear vista accesible `resources/views/projects/closure/show.blade.php` y enlazarla desde `resources/views/projects/show.blade.php`.
- [ ] Verificar Pint, Larastan nivel 5 (0 errores), Pest con cobertura ≥ 80 % y observabilidad MCP antes del PR.

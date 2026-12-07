# Tareas 010: CMI Completo PMBOK 7

- [x] Sincronizar `main` con `origin/main` y crear rama `010-cmi-completo`.
- [x] Documentar `spec.md`, `plan.md`, `tasks.md` y actualizar `CLAUDE.md`.
- [x] Crear `App\Services\CmiAnalyticsService` con carga por lotes de las 5 fases, 8 dominios PMBOK 7 y exportación CSV.
- [x] Extender `App\Services\CmiService` con analítica consolidada, reglas EVM de semáforo y filtros de portafolio.
- [x] Actualizar `App\Http\Controllers\CmiController` y `routes/web.php` con filtros y endpoints de exportación CSV.
- [x] Extender `resources/js/app.js` para gráficas de líneas (Curva S EVM) y actualizar `cmi/project.blade.php` y `cmi/portfolio.blade.php`.
- [x] Implementar pruebas unitarias (`CmiAnalyticsServiceTest`) y de integración (`CmiCompleteFlowTest`).
- [x] Compilar assets con Vite (`npm run build`), auditar Pint/Larastan/duplicación y subir rama para PR #11.

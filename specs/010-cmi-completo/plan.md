# Plan técnico 010: CMI Completo PMBOK 7

## Arquitectura
1. **`App\Services\CmiAnalyticsService`**:
   - Carga por lotes (`whereIn('project_id', $ids)`) las colecciones MongoDB de `PlanningBaseline`, `ProjectRisk`, `RaciEntry`, `ExecutionDeliverable`, `WorkLog`, `ProjectIssue`, `EvmMeasurement`, `ChangeRequest`, `ProjectClosure` y `LessonLearned`.
   - Calcula la cobertura de los **8 dominios de desempeño PMBOK 7**.
   - Genera reportes CSV RFC 4180 con BOM UTF-8 (`portfolioToCsv`, `projectToCsv`).
2. **`App\Services\CmiService`**:
   - Mantiene 100 % compatibilidad con los contratos de `005-cmi-basico`.
   - Integra `analytics` y `domains_breakdown` en `projectMetrics()`.
   - Enriquece `evaluateHealth()` con umbrales EVM (`< 0.80` crítico, `< 0.95` atención).
   - Agrega `portfolio_evm`, `filtered_projects`, `filters` y `available_managers` en `portfolioMetrics()`.
3. **`App\Http\Controllers\CmiController` y `routes/web.php`**:
   - Soporta filtros por query string (`fase`, `salud`, `gerente`) en `portfolio()`.
   - Expone `exportPortfolio()` y `exportProject()` con autorización mediante `Gate`.
4. **Frontend (`resources/js/app.js` y `resources/views/cmi/`)**:
   - Registra `LineController`, `LineElement` y `PointElement` en Chart.js para soportar `data-cmi-chart="line"` (Curva S EVM).
   - Actualiza `cmi/project.blade.php` y `cmi/portfolio.blade.php` manteniendo WCAG 2.2 AA.
5. **Pruebas TDD**:
   - `tests/Unit/Services/CmiAnalyticsServiceTest.php`
   - `tests/Feature/Cmi/CmiCompleteFlowTest.php`

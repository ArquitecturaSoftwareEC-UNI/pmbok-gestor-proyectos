# Tareas 005: Cuadro de Mando Integral (CMI) Básico

**Rama:** `005-cmi-basico`
**Regla TDD:** Escribir primero las pruebas automatizadas en Pest y verificar cobertura ≥ 80 % en `Services` y `Policies`.

---

## Fase 1: Especificación y Diseño SDD
- [x] **T001** Crear rama `005-cmi-basico` desde `main` actualizado y generar `spec.md`, `plan.md`, `data-model.md` y `tasks.md`.

## Fase 2: Tests primero (TDD)
- [x] **T002** `[P]` Ampliar `tests/Unit/Policies/ProjectPolicyTest.php` para validar `viewPortfolioCmi`.
- [x] **T003** `[P]` Crear `tests/Unit/Services/CmiServiceTest.php` probando días en fase, completitud de entregables, reglas numéricas de `HealthSemaphore` y agregación de portafolio sin duplicación CPD.
- [x] **T004** `[P]` Crear `tests/Feature/Projects/CmiDashboardTest.php` probando aislamiento por rol (`200` vs `403`) en `/portafolio/cmi`, `/proyectos/{proyecto}/cmi` y `/dashboard`.

## Fase 3: Implementación Backend MVC
- [x] **T005** Crear `App\Enums\HealthSemaphore` y añadir `viewPortfolioCmi` en `App\Policies\ProjectPolicy`.
- [x] **T006** Implementar `App\Services\CmiService` cumpliendo tipado estricto Larastan nivel 5.
- [x] **T007** Implementar `App\Http\Controllers\CmiController` (sin heredar de `Controller`), actualizar `DashboardController` y registrar rutas en `routes/web.php`.

## Fase 4: Frontend Accesible (WCAG 2.2 AA + Chart.js)
- [x] **T008** Instalar `chart.js` en `package.json`, configurar inicializador declarativo accesible en `resources/js/app.js` y compilar con Vite.
- [x] **T009** Crear vistas `resources/views/cmi/project.blade.php` y `resources/views/cmi/portfolio.blade.php` aplicando `modern-web-guidance` (`<article>`, `<progress>`, `role="region"` + tablas semánticas espejo y semáforos con icono + texto).
- [x] **T010** Actualizar navegación y accesos CMI en `layouts/app.blade.php`, `dashboard.blade.php`, `projects/index.blade.php` y `projects/show.blade.php`.

## Fase 5: Calidad, Observabilidad MCP y Entrega
- [x] **T011** Actualizar `CLAUDE.md`, verificar estilo Pint, Larastan nivel 5, Pest (`--coverage --min=80`) y métricas de observabilidad para entrega del PR `005-cmi-basico`.

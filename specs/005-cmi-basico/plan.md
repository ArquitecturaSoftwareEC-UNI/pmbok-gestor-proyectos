# Plan Técnico 005: Cuadro de Mando Integral (CMI) Básico

**Spec:** `specs/005-cmi-basico/spec.md`
**Rama:** `005-cmi-basico`
**Constitución:** `.specify/memory/constitution.md`

---

## 1. Arquitectura MVC (Laravel 12 + MongoDB 7)
- **Enum de dominio:**
  - `App\Enums\HealthSemaphore`: estados `saludable`, `atencion`, `critico` con etiquetas en español (`label()`), peso de severidad (`severityWeight()`), símbolo accesible no dependiente del color (`indicatorSymbol()`) y clases de alto contraste (`badgeClasses()`).
- **Autorización (`Policies`):**
  - `App\Policies\ProjectPolicy::viewPortfolioCmi(User $user)`: restringe el CMI consolidado del portafolio exclusivamente a usuarios activos con rol `Superadmin`.
  - Se reutiliza `App\Policies\ProjectPolicy::view(User $user, Project $project)` para el CMI individual de cada proyecto, asegurando aislamiento estricto por gerente.
- **Capa de negocio (`Services`):**
  - `App\Services\CmiService`: calcula en tiempo real métricas individuales de proyecto (`projectMetrics`), métricas aisladas para el panel del gerente (`managerDashboardMetrics`) y agregaciones ejecutivas del portafolio (`portfolioMetrics`) resolviendo actas (`ProjectCharter`) e interesados (`Stakeholder`) en lote para evitar consultas N+1. Diseñado como base extensible hacia `010-cmi-completo`.
- **Controladores independientes (sin herencia de `Controller`):**
  - `App\Http\Controllers\CmiController`: acciones delgadas `portfolio()` y `project(Project $proyecto)`.
  - `App\Http\Controllers\DashboardController`: inyecta `CmiService` para enriquecer `/dashboard` según el rol autenticado.
- **Vistas y visualización accesible (`Blade` + `Tailwind CSS v4` + `Chart.js`):**
  - **Justificación de dependencia (`chart.js` `^4.4.8`):** Requerida por `.specify/memory/constitution.md` (§8: *"librería JS para gráficas del CMI"*). Se integra mediante Vite con *tree-shaking* registrando únicamente `BarController`, `DoughnutController`, escalas y leyendas, leyendo datos desde atributos `data-chart-*` sin scripts inline y respetando `prefers-reduced-motion`.
  - Aplicación de las guías `modern-web-guidance` del proyecto (`card.md`, `progress.md`, `responsive-table.md`, `color.md` y `accessibility.md`): tarjetas `<article>`, barras nativas `<progress>`, regiones de tabla con `tabindex="0"` + `<caption>` + `<th scope="col">` como alternativa semántica de cada gráfica `<canvas>`, y enlace activo con `aria-current="page"`.

## 2. Estrategia de Pruebas (TDD con Pest)
- Reutilización de los helpers globales en `tests/Pest.php` (`createTestUser`, `createTestProject`, `createManagedProject`) para mantener 0 % de código duplicado en SonarCloud.
- `tests/Unit/Services/CmiServiceTest.php`: pruebas deterministas de umbrales del semáforo (días en fase, fecha fin vencida, estado pausado/cerrado, completitud de entregables) y agregaciones del portafolio.
- `tests/Unit/Policies/ProjectPolicyTest.php`: autorización de `viewPortfolioCmi`.
- `tests/Feature/Projects/CmiDashboardTest.php`: pruebas HTTP de aislamiento por rol (`200` vs `403`) en `/portafolio/cmi`, `/proyectos/{proyecto}/cmi` y `/dashboard`.

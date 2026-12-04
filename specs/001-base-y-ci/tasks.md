# Tareas 001: Base técnica y pipeline de calidad

**Rama:** `001-base-y-ci`
**Regla TDD:** Escribir los tests antes de la implementación del código de aplicación.

---

## Fase 1: Preparación de rama y entorno Docker
- [x] **T001** Verificar herramientas locales y crear la rama `001-base-y-ci`.
- [x] **T002** Inicializar proyecto Laravel 12 (`composer.json`, `package.json`, Tailwind CSS v4, `mongodb/laravel-mongodb`, `laravel/pint`, `larastan/larastan`, `pestphp/pest`).
- [x] **T003** Crear `docker/php/Dockerfile`, `docker/nginx/default.conf` y `docker-compose.yml` (`app`, `nginx`, `mongodb`, perfil `quality` con `sonarqube`).
- [x] **T004** Configurar `.env.example` para MongoDB y compilar assets frontend con Vite (`npm install && npm run build`).

## Fase 2: Tests primero (TDD)
- [x] **T005** `[P]` Escribir tests unitarios en `tests/Unit/Services/HealthCheckServiceTest.php` (conexión MongoDB OK, fallo de conexión y conexión no-MongoDB).
- [x] **T006** `[P]` Escribir tests de integración en `tests/Feature/HealthEndpointTest.php` (`GET /` en español 200/503, `GET /health` JSON 200/503).

## Fase 3: Implementación mínima (MVC + Blade accesible)
- [x] **T007** Implementar `App\Services\HealthCheckService` (usando `Connection::command(['ping' => 1])` de `mongodb/laravel-mongodb` v5).
- [x] **T008** Implementar `App\Http\Controllers\HealthController` y rutas `GET /` y `GET /health`.
- [x] **T009** Crear layout base `resources/views/layouts/app.blade.php` y vista `resources/views/status.blade.php` en español con Tailwind CSS y WCAG 2.2 AA.
- [ ] **T010** Ejecutar Pint, Larastan y Pest con cobertura ≥ 80 % (pendiente verificación en CI de GitHub Actions / Docker tras reconectar `docker-mcp`).

## Fase 4: Calidad estática, SonarQube y GitHub Actions
- [x] **T011** `[P]` Configurar `pint.json`, `phpstan.neon` y `sonar-project.properties`.
- [x] **T012** Crear `.github/workflows/ci.yml` con Pint, Larastan, Pest + cobertura Clover ≥ 80 %, SonarQube (Quality Gate bloqueante) y comentario automático en el PR.
- [x] **T013** Documentar instalación, `docker compose up`, variables de entorno y secretos de GitHub (`SONAR_TOKEN`, `SONAR_HOST_URL`) en `README.md` y actualizar `CLAUDE.md`.
- [ ] **T014** Abrir Pull Request `001-base-y-ci → main` en GitHub y verificar el comentario automático del pipeline y el Quality Gate.

# Plan Técnico 001: Base técnica y pipeline de calidad

**Spec:** `specs/001-base-y-ci/spec.md`
**Rama:** `001-base-y-ci`
**Constitución:** `.specify/memory/constitution.md`

---

## 1. Decisiones de stack y arquitectura
- **Framework Backend:** Laravel 12 (PHP 8.3/8.4) con arquitectura MVC simple:
  - `App\Services\HealthCheckService`: encapsula la verificación del estado de la aplicación y la conectividad con MongoDB (lógica testeable de forma aislada).
  - `App\Http\Controllers\HealthController`: controlador delgado que expone `GET /` (vista Blade en español accesible WCAG 2.2 AA) y `GET /health` (respuesta JSON para monitoreo y CI).
- **Frontend:** Vistas Blade + Tailwind CSS (compilado con Vite).
- **Base de datos:** MongoDB 7 con el driver PHP `ext-mongodb` y el paquete oficial `mongodb/laravel-mongodb`.
- **Calidad estática y pruebas:**
  - Estilo: **Laravel Pint** (`pint.json` con preset `laravel`).
  - Análisis estático: **Larastan / PHPStan** (`phpstan.neon`, nivel 5 mínimo).
  - Pruebas y cobertura: **Pest** (sobre PHPUnit) con Xdebug/PCOV generando `coverage.xml` (Clover) y `junit.xml`.
- **Contenedores locales (`docker-compose.yml`):**
  - `app`: PHP 8.3-FPM + Nginx (o PHP-CLI/Octane/FPM + Nginx) con `ext-mongodb` y `pcov`.
  - `mongodb`: MongoDB 7 con volumen persistente y healthcheck.
  - `sonarqube`: SonarQube Community Edition opcional bajo perfil `quality` (`docker compose --profile quality up`) para no sobrecargar RAM cuando solo se desarrolla.
- **CI/CD (`.github/workflows/ci.yml`):**
  - Disparador: `pull_request` hacia `main` y `push` a `main`.
  - Servicio en GitHub Actions: `mongo:7`.
  - Pasos en orden:
    1. Build de dependencias Composer + NPM/Vite.
    2. Análisis estático: `vendor/bin/pint --test` y `vendor/bin/phpstan analyse`.
    3. Tests con cobertura Clover (`coverage.xml`) y JUnit (`junit.xml`), verificando umbral ≥ 80 % en `app/Services`.
    4. Análisis en **SonarQube** (`sonar-project.properties`) con espera del **Quality Gate bloqueante** (`sonar.qualitygate.wait=true`).
    5. Comentario automático único (actualizable) en el PR con tabla de tests, porcentaje de cobertura y estado + enlace del Quality Gate.

## 2. Estructura de archivos prevista
```text
.
├── .github/workflows/ci.yml
├── docker/
│   ├── php/Dockerfile
│   └── nginx/default.conf
├── docker-compose.yml
├── sonar-project.properties
├── phpstan.neon
├── pint.json
├── app/
│   ├── Http/Controllers/HealthController.php
│   └── Services/HealthCheckService.php
├── resources/views/
│   ├── layouts/app.blade.php
│   └── status.blade.php
├── tests/
│   ├── Unit/Services/HealthCheckServiceTest.php
│   └── Feature/HealthEndpointTest.php
└── README.md
```

## 3. Verificación contra la Constitución
- **MVC simple (§8):** Controlador delgado + `HealthCheckService` sin capas innecesarias.
- **TDD (§4):** Los tests `HealthCheckServiceTest` y `HealthEndpointTest` se escriben antes de implementar el servicio y controlador.
- **Accesibilidad (§7):** Vista `status.blade.php` en español, landmarks semánticos (`<header>`, `<main>`, `<footer>`), contraste AA y foco visible.
- **Sin bloqueos (§9):** Todo se desarrolla en la rama `001-base-y-ci` y se integra por PR a `main`.

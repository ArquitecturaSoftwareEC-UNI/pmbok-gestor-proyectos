# Gestor de Proyectos de Software (PMBOK 7.ª edición)

Aplicación web académica (**UTPL** — organización `ArquitecturaSoftwareEC-UNI`) para la gestión de portafolios y proyectos de software siguiendo la **7.ª edición del PMBOK** y construida con **Spec-Driven Development (SDD)** y **Test-Driven Development (TDD)**.

## Stack Tecnológico
- **Backend:** PHP 8.3 + Laravel 12 (MVC limpio: Controllers independientes delgados, Policies, Form Requests, Services)
- **Frontend:** Blade + Tailwind CSS v4 + Vite 6 (100 % en español, Heurísticas de Nielsen y **WCAG 2.2 nivel AA**)
- **Base de datos:** MongoDB 7 (`mongodb/laravel-mongodb` v5)
- **Observabilidad:** Endpoint nativo `/metrics` + Prometheus + Grafana aprovisionado + verificación MCP
- **Calidad y Tests:** Laravel Pint, Larastan (PHPStan nivel 5), Pest (cobertura ≥ 80 %), SonarQube / SonarCloud Quality Gate
- **Entorno local:** Docker Compose

---

## Arranque rápido en local y datos de demostración

Requisitos previos: **Docker Desktop** en ejecución.

```bash
# 1. Copiar variables de entorno (solo la primera vez)
cp .env.example .env

# 2. Levantar aplicación, Nginx, MongoDB, Prometheus y Grafana
docker compose up -d --build

# 3. Cargar datos semilla de demostración (1 Superadmin, 3 Gerentes y 5 Proyectos PMBOK 7)
docker compose exec app php artisan db:seed
```

### Servicios expuestos en local
| Servicio | URL | Credenciales por defecto |
|---|---|---|
| **Aplicación Web (UI en español)** | http://localhost:8000 | Ver tabla de usuarios demo abajo |
| **Healthcheck JSON** | http://localhost:8000/health | Público |
| **Métricas Prometheus de la app** | http://localhost:8000/metrics | Scrape interno / local |
| **Prometheus UI** | http://localhost:9090 | Sin autenticación local |
| **Grafana UI (Dashboard PMBOK 7)** | http://localhost:3000 | `admin` / `pmbok_local_2026` |
| **SonarQube local** *(perfil opcional)* | http://localhost:9000 | `docker compose --profile quality up -d` |

### Usuarios de demostración (`php artisan db:seed`)
| Rol | Usuario | Correo | Contraseña |
|---|---|---|---|
| **Superadmin (Líder PMO)** | Líder de la PMO | `pmo@pmbok.local` | `PmoAdmin123!` |
| **Administrador (Gerente 1)** | Ana Torres | `gerente@pmbok.local` | `Gerente123!` |
| **Administrador (Gerente 2)** | Carlos Méndez | `carlos.mendez@pmbok.local` | `Gerente123!` |
| **Administrador (Gerente 3)** | Elena Rojas | `elena.rojas@pmbok.local` | `Gerente123!` |

---

## Variables de entorno principales (`.env.example`)
- `APP_ENV`, `APP_KEY`, `APP_LOCALE=es`, `APP_URL=http://localhost:8000`
- `DB_CONNECTION=mongodb`, `DB_DSN=mongodb://mongodb:27017`, `DB_DATABASE=pmbok_gestor`
- `APP_PORT=8000`, `MONGO_PORT=27017`, `PROMETHEUS_PORT=9090`, `GRAFANA_PORT=3000`, `SONAR_PORT=9000`

---

## Comandos de calidad y pruebas (dentro de Docker)

```bash
# Estilo de código (Laravel Pint)
docker compose exec app vendor/bin/pint --test

# Análisis estático (Larastan nivel 5)
docker compose exec app vendor/bin/phpstan analyse

# Pruebas automatizadas con umbral mínimo de cobertura (80 %)
docker compose exec app vendor/bin/pest --coverage --min=80

# Prueba de carga corta y validación del endpoint /metrics
docker compose exec app php scripts/load-test.php
```

---

## Configuración de CI/CD (GitHub Actions + SonarQube)

Cada Pull Request hacia `main` ejecuta automáticamente `.github/workflows/ci.yml` (Pint, Larastan, Pest con cobertura PCOV, prueba de carga, SonarQube Quality Gate bloqueante y comentario automático en el PR). Configura en GitHub (`Settings → Secrets and variables → Actions`):
- `SONAR_HOST_URL`: URL de SonarQube o SonarCloud (`https://sonarcloud.io`).
- `SONAR_TOKEN`: Token del proyecto en SonarQube / SonarCloud.

---

## Documentación del Proyecto
- [Constitución SDD del proyecto](.specify/memory/constitution.md)
- [Arquitectura en capas y Modelo de Datos MongoDB](docs/arquitectura-y-datos.md)
- [Guía de uso por rol y cumplimiento UX / WCAG 2.2 AA](docs/guia-uso-roles.md)
- [Guía de Observabilidad con Prometheus, Grafana y MCP](docs/observabilidad-mcp.md)
- `specs/NNN-nombre/`: Especificación (`spec.md`), plan técnico (`plan.md`), modelo de datos (`data-model.md`) y tareas (`tasks.md`) de cada entrega.

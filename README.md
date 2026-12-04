# Gestor de Proyectos de Software (PMBOK 7.ª edición)

Aplicación web académica (UTPL — organización `ArquitecturaSoftwareEC-UNI`) para la gestión de portafolios y proyectos de software siguiendo la **7.ª edición del PMBOK** y construida con **Spec-Driven Development (SDD)**.

## Stack Tecnológico
- **Backend:** Laravel (MVC: Controllers delgados, Policies, Form Requests, Services)
- **Frontend:** Blade + Tailwind CSS + Vite (en español, WCAG 2.2 AA)
- **Base de datos:** MongoDB 7 (`mongodb/laravel-mongodb`)
- **Calidad y Tests:** Laravel Pint, Larastan (PHPStan), Pest/PHPUnit (cobertura ≥ 80 %), SonarQube
- **Entorno local:** Docker Compose

## Arranque rápido en local (un solo comando)

Requisitos previos: **Docker Desktop** en ejecución.

```bash
# 1. Copiar variables de entorno (solo la primera vez)
cp .env.example .env

# 2. Levantar aplicación, Nginx y MongoDB
docker compose up -d --build
```

Una vez levantado:
- **Página de estado (UI en español):** http://localhost:8000
- **Endpoint de estado (JSON):** http://localhost:8000/health

### Levantar SonarQube en local (opcional)
```bash
docker compose --profile quality up -d
```
Disponible en http://localhost:9000.

## Comandos de calidad y pruebas (dentro de Docker)

```bash
# Estilo de código (Laravel Pint)
docker compose exec app vendor/bin/pint --test

# Análisis estático (Larastan)
docker compose exec app vendor/bin/phpstan analyse

# Pruebas con cobertura
docker compose exec app vendor/bin/pest --coverage --min=80
```

## Configuración de CI/CD (GitHub Actions + SonarQube)

Para habilitar el Quality Gate bloqueante de SonarQube en cada Pull Request, configura estos **Repository Secrets** en GitHub (`Settings → Secrets and variables → Actions`):
- `SONAR_HOST_URL`: URL de tu instancia de SonarQube o SonarCloud (`https://sonarcloud.io`).
- `SONAR_TOKEN`: Token de autenticación del proyecto en SonarQube/SonarCloud.

## Estructura SDD del repositorio
- `.specify/memory/constitution.md`: Constitución y reglas no negociables del proyecto.
- `specs/NNN-nombre/`: Especificación (`spec.md`), plan técnico (`plan.md`) y tareas (`tasks.md`) de cada entrega.
- `CLAUDE.md`: Guía de trabajo del equipo, reparto de specs y regla de observabilidad con MCP.

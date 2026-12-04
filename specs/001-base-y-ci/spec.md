# Especificación 001: Base técnica y pipeline de calidad

**Rama:** `001-base-y-ci`
**Iteración:** 1 (MVP)
**Depende de:** Constitución
**Responsable:** Líder

---

## 1. Propósito y contexto
Como equipo de desarrollo necesitamos una base ejecutable del sistema y un flujo de integración continua (CI) desde el primer Pull Request para que todo cambio futuro reciba retroalimentación automática de calidad antes de integrarse a `main`.

## 2. Usuarios y actores
- **Desarrollador del equipo:** levanta el entorno local con un solo comando, ejecuta tests y análisis estático en local, y abre Pull Requests.
- **Revisor / Líder del proyecto:** verifica en cada PR el resumen automático de pruebas, cobertura y Quality Gate antes de aprobar el merge.

## 3. Historias de usuario y criterios de aceptación

### HU-001: Arranque local reproducible y página de estado
**Como** desarrollador del equipo,
**quiero** levantar la aplicación y su base de datos en local con un solo comando y consultar una página de estado,
**para** comprobar en segundos que mi entorno funciona correctamente antes de empezar a programar.

**Criterios de aceptación:**
- [ ] Existe un único comando documentado para levantar la aplicación y sus servicios base en local.
- [ ] Al acceder a la ruta principal o de estado (`/`, `/health`), la aplicación responde correctamente en español mostrando el nombre del sistema, el estado de salud de la aplicación y la conectividad con la base de datos.
- [ ] Si la base de datos no está disponible, el endpoint de estado reporta el fallo de forma clara y controlada (código HTTP de error de servicio).

### HU-002: Pipeline automático de calidad en cada Pull Request
**Como** equipo de desarrollo,
**quiero** que cada Pull Request hacia `main` ejecute automáticamente análisis de estilo, análisis estático, pruebas automatizadas con cobertura y evaluación de calidad con umbral bloqueante,
**para** impedir que código con errores, vulnerabilidades o baja cobertura entre a la rama principal.

**Criterios de aceptación:**
- [ ] Todo PR hacia `main` ejecuta en orden: validación de estilo, análisis estático, suite de pruebas con informe de cobertura y análisis de calidad (Quality Gate).
- [ ] Si el análisis estático, las pruebas o el Quality Gate fallan, el pipeline falla y bloquea la integración del PR.
- [ ] La lógica base de la aplicación y el servicio de estado cuentan con pruebas unitarias y de integración con cobertura ≥ 80 %.

### HU-003: Comentario automático de calidad en el Pull Request
**Como** revisor de Pull Requests,
**quiero** ver un comentario automático actualizado en cada PR con el resumen de calidad,
**para** evaluar el estado del cambio sin tener que navegar por múltiples registros técnicos.

**Criterios de aceptación:**
- [ ] Al finalizar el pipeline, se publica (o actualiza, sin duplicar) un comentario automático en el PR con:
  - Resumen de pruebas ejecutadas (aprobadas/fallidas).
  - Porcentaje de cobertura de código.
  - Estado del Quality Gate (aprobado/fallido) con enlace directo al informe detallado.

## 4. Fuera de alcance (explícito)
- Autenticación, usuarios y roles (Spec `002`).
- Gestión de proyectos y fases PMBOK (Spec `003` a `009`).
- Monitoreo con Prometheus, Grafana y prueba de carga en CI (Spec `011`).

## 5. Requisitos no funcionales
- Interfaz de la página de estado completamente en español y accesible (contraste adecuado, estructura semántica HTML, foco visible — WCAG 2.2 AA).
- Documentación básica de arranque local y variables de entorno en `README.md`.
- Configuración lista para que los 3 integrantes del equipo reproduzcan exactamente el mismo entorno sin pasos manuales ocultos.

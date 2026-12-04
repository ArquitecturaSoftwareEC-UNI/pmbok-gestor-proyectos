# Plan Técnico — Spec 011: Observabilidad y Rendimiento

- **Servicio**: `app/Services/PrometheusMetricsService.php` (almacenamiento ligero en `Cache` sin dependencias externas extra; renderizado Prometheus text exposition + `summarySnapshot()`).
- **Middleware**: `app/Http/Middleware/RecordHttpMetrics.php` registrado globalmente en `bootstrap/app.php`.
- **Controlador y Ruta**: `app/Http/Controllers/MetricsController.php` + `GET /metrics` en `routes/web.php`.
- **Infraestructura Docker**:
  - `docker/prometheus/prometheus.yml`
  - `docker/grafana/provisioning/datasources/prometheus.yml`
  - `docker/grafana/provisioning/dashboards/dashboards.yml`
  - `docker/grafana/dashboards/pmbok-observabilidad.json`
  - Servicios `prometheus` y `grafana` en `docker-compose.yml`.
- **CI / Rendimiento**:
  - `scripts/load-test.php` + paso `perf` en `.github/workflows/ci.yml` + sección de rendimiento en el comentario automático del PR.
- **Documentación MCP**: `docs/observabilidad-mcp.md`.
- **Pruebas TDD**: `tests/Unit/Services/PrometheusMetricsServiceTest.php` y `tests/Feature/MetricsEndpointTest.php`.

# Spec 011: Observabilidad, Rendimiento y Verificación MCP (Prometheus + Grafana)

## Objetivo
Dotar a la aplicación PMBOK 7 de observabilidad completa en tiempo real y verificación automatizada de rendimiento para los 3 integrantes del equipo:

1. **Instrumentación Prometheus nativa en Laravel (`GET /metrics`)**:
   - Exposición en formato estándar `text/plain; version=0.0.4; charset=utf-8`.
   - Métricas HTTP recolectadas mediante middleware global (`RecordHttpMetrics`, excluyendo `/metrics`):
     - `pmbok_http_requests_total{method,route,status}` (counter)
     - `pmbok_http_errors_total{status_class}` (counter `4xx`/`5xx`)
     - `pmbok_http_request_duration_seconds_bucket{le=...}`, `_sum`, `_count` (histogram para cálculo de p95)
   - Métricas de recursos y negocio PMBOK:
     - `pmbok_php_memory_usage_bytes` y `pmbok_php_memory_peak_bytes`
     - `pmbok_mongodb_up` (1 = disponible, 0 = degradado)
     - `pmbok_projects_total{phase}` (proyectos agrupados por fase PMBOK)
     - `pmbok_users_active_total` (usuarios activos)
2. **Stack Prometheus + Grafana aprovisionado en Docker Compose**:
   - Prometheus scrapeando `nginx:80/metrics` cada 10s.
   - Grafana con datasource Prometheus y dashboard `PMBOK Gestor — Observabilidad y Rendimiento` preconfigurados automáticamente.
3. **Prueba de carga ligera en CI y reporte en PR**:
   - Script `scripts/load-test.php` que ejecuta 60 peticiones sobre endpoints clave y calcula latencia p95, RPS, tasa de error y memoria pico.
   - Comentario automático en Pull Request ampliado con tabla de rendimiento y observabilidad.
4. **Guía de configuración MCP de Grafana + Prometheus**:
   - Documentación en `docs/observabilidad-mcp.md` para habilitar la regla obligatoria de verificación previa al `git push` para los 3 integrantes.

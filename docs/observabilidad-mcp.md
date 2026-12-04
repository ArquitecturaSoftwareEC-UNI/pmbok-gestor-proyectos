# Guía de Observabilidad (Prometheus + Grafana + MCP)

Esta guía permite a los **3 integrantes del equipo** levantar la pila de observabilidad local y conectar su agente de IA al **MCP de Grafana** para cumplir la regla obligatoria de verificación previa al `git push` (`.specify/memory/constitution.md` y `CLAUDE.md`).

---

## 1. Levantar la pila completa con Docker Compose

Desde la raíz del repositorio:

```bash
docker compose up -d
```

Servicios disponibles:
- **Aplicación Laravel (Nginx + PHP-FPM):** `http://localhost:8000`
- **Métricas Prometheus de la app:** `http://localhost:8000/metrics`
- **Prometheus UI:** `http://localhost:9090` (scrapea `nginx:80/metrics` cada 10s)
- **Grafana UI:** `http://localhost:3000`
  - Usuario por defecto: `admin` (o `GRAFANA_ADMIN_USER`)
  - Contraseña por defecto: `pmbok_local_2026` (o `GRAFANA_ADMIN_PASSWORD`)
  - Dashboard aprovisionado automáticamente: **PMBOK 7 → PMBOK Gestor — Observabilidad y Rendimiento**

---

## 2. Generar un Service Account Token en Grafana (para el MCP)

1. Abre `http://localhost:3000` e inicia sesión.
2. Ve a **Administration → Users and access → Service accounts → Add service account**.
3. Nombre: `pmbok-mcp-agent`, Rol: `Viewer` (o `Admin` en entorno local).
4. Haz clic en **Add service account token** y copia el token generado.

---

## 3. Configurar el servidor MCP de Grafana (`mcp-grafana`)

Agrega la siguiente configuración en tu cliente MCP (Antigravity, Claude Code o Cursor):

```json
{
  "mcpServers": {
    "grafana": {
      "command": "docker",
      "args": [
        "run",
        "--rm",
        "-i",
        "--network",
        "pmbok-gestor-proyectos_pmbok-net",
        "-e",
        "GRAFANA_URL=http://pmbok-grafana:3000",
        "-e",
        "GRAFANA_API_KEY=<TU_SERVICE_ACCOUNT_TOKEN>",
        "mcp/grafana",
        "-t",
        "stdio"
      ]
    }
  }
}
```

> Si tu agente corre en la misma máquina donde Grafana expone el puerto `3000`, también puedes usar `GRAFANA_URL=http://host.docker.internal:3000` sin `--network`.

---

## 4. Verificación obligatoria antes de cada `git push`

Antes de subir una rama o abrir un Pull Request, verifica mediante el MCP de Grafana (o en `http://localhost:3000`):

1. **Disponibilidad MongoDB:** `pmbok_mongodb_up == 1`
2. **Errores HTTP 5xx:** `pmbok_http_errors_total{status_class="5xx"}` sin incrementos inesperados
3. **Latencia HTTP p95:** `< 500 ms` (`histogram_quantile(0.95, sum(rate(pmbok_http_request_duration_seconds_bucket[5m])) by (le))`)
4. **Prueba de carga local opcional:** `php scripts/load-test.php` (también se ejecuta automáticamente en GitHub Actions y publica el resumen en cada PR).

# Arquitectura del Sistema y Modelo de Datos MongoDB

Documento técnico de referencia elaborado bajo los lineamientos de arquitectura en capas (`senior-architect`) y la Constitución del proyecto (`.specify/memory/constitution.md`).

---

## 1. Arquitectura en Capas (Monolito Modular MVC en Laravel 12)

El sistema adopta una arquitectura **MVC limpia orientada a servicios de dominio**, diseñada para equipos pequeños (3 integrantes) con entregas incrementales mediante **Spec-Driven Development (SDD)**:

- **Presentación (`resources/views/`, `resources/css/`, `resources/js/`):** Vistas Blade en español con Tailwind CSS v4, componentes HTML5 nativos accesibles (`<dialog>`, `<progress>`, `<article>`, `<caption>`, regiones desplazables con `tabindex="0"`) conformes a **WCAG 2.2 AA**.
- **Transporte y Validación (`routes/web.php`, `app/Http/Middleware/`, `app/Http/Requests/`, `app/Http/Controllers/`):** Controladores delgados sin lógica de negocio, validación declarativa en `FormRequest` con localización `lang/es/` e instrumentación global en `RecordHttpMetrics`.
- **Autorización (`app/Policies/`):** Reglas explícitas de mínimo privilegio y aislamiento estricto por proyecto (`ProjectPolicy`, `UserPolicy`, `AuditLogPolicy`, `PhaseDeliverableTemplatePolicy`).
- **Dominio y Servicios (`app/Enums/`, `app/Services/`):** Motor secuencial de fases PMBOK 7 (`PhaseEngineService`), artefactos de Inicio (`InitiationService`), gestión de portafolio (`ProjectService`), plantillas (`PhaseTemplateService`), usuarios (`UserService`), auditoría inmutable (`AuditLogService`) y telemetría (`PrometheusMetricsService`, `HealthCheckService`).
- **Persistencia (`app/Models/`, MongoDB 7):** Modelos Eloquent sobre `mongodb/laravel-mongodb` v5 combinando embebido atómico y referencias controladas.

```mermaid
flowchart TD
    User["Usuario (Superadmin PMO / Gerente)"] --> Nginx["Nginx 1.27 (:8000)"]
    Nginx --> MW["Middlewares (Auth, EnsureUserIsActive, RecordHttpMetrics)"]
    MW --> Req["Form Requests + lang/es"]
    MW --> Pol["Policies (ProjectPolicy, UserPolicy)"]
    Req --> Ctrl["Controllers Delgados"]
    Pol --> Ctrl
    Ctrl --> Svc["Services de Dominio PMBOK 7"]
    Svc --> Eloquent["Modelos mongodb/laravel-mongodb v5"]
    Eloquent --> Mongo[("MongoDB 7 (:27017)")]
    Prom["Prometheus v2.55 (:9090)"] -->|"Scrape GET /metrics"| Nginx
    Grafana["Grafana 11.4 (:3000)"] --> Prom
```

---

## 2. Topología de Entorno y CI/CD

```mermaid
flowchart LR
    Dev["Pull Request en GitHub"] --> GHA["GitHub Actions (ci.yml)"]
    GHA --> Static["Laravel Pint + Larastan Nivel 5"]
    Static --> Tests["Pest + PCOV (Cobertura >= 80 %)"]
    Tests --> Perf["Load Test + Métricas /metrics"]
    Perf --> Sonar["SonarQube / SonarCloud Quality Gate"]
    Sonar --> Comment["Comentario Automático en PR"]
```

---

## 3. Modelo Documental en MongoDB 7 (Embebido vs. Referencia)

### 3.1 Diagrama de Relaciones Documentales

```mermaid
erDiagram
    USERS ||--o{ PROJECTS : "manager_id"
    USERS ||--o{ AUDIT_LOGS : "actor_id"
    PROJECTS ||--o| PROJECT_CHARTERS : "project_id"
    PROJECTS ||--o{ STAKEHOLDERS : "project_id"
    PROJECTS {
        ObjectId _id
        string code
        string name
        string sponsor
        string manager_id
        string manager_name
        string current_phase
        ISODate phase_started_at
        string status
        float preliminary_budget
        string start_date
        string end_date
        array deliverables
        array phase_approvals
    }
    PROJECT_CHARTERS {
        ObjectId _id
        string project_id
        string development_approach
        float approved_budget
        string status
        string sponsor_name
        ISODate approved_at
    }
    STAKEHOLDERS {
        ObjectId _id
        string project_id
        string name
        string power
        string interest
        string engagement_strategy
    }
    PHASE_DELIVERABLE_TEMPLATES {
        ObjectId _id
        string code
        string phase
        array pmbok_domains
        bool required
    }
    AUDIT_LOGS {
        ObjectId _id
        string actor_id
        string action
        string entity_type
        string entity_id
        object old_values
        object new_values
        ISODate created_at
    }
```

### 3.2 Justificación de Embebido vs. Referencia

| Estructura | Estrategia | Justificación técnica |
|---|---|---|
| `projects.deliverables[]` | **Embebido** | Cardinalidad acotada (~11–25 entregables por proyecto). Se lee y actualiza atómicamente junto al estado de la fase sin requerir `$lookup`. |
| `projects.phase_approvals[]` | **Embebido** | Máximo 4 transiciones secuenciales (`Inicio → Cierre`) inmutables que viajan siempre con la ficha del proyecto. |
| `audit_logs.old_values` / `new_values` | **Embebido** | Instantáneas históricas heterogéneas e inmutables ligadas 1:1 a cada evento auditado. |
| `projects.manager_id` + `manager_name` | **Referencia híbrida** | `manager_id` garantiza autorización exacta en `ProjectPolicy`, mientras `manager_name` evita joins en tablas paginadas del portafolio. |
| `project_charters` (`project_id`) | **Referencia `1:1`** | Documento narrativo extenso (alcance, objetivos, supuestos, restricciones y firma) que solo se carga en el módulo de Inicio o resúmenes ejecutivos. |
| `stakeholders` (`project_id`) | **Referencia `1:N`** | Colección abierta con altas y bajas individuales por proyecto y ordenamiento alfabético propio. |
| `audit_logs` | **Colección independiente** | Flujo *append-only* de crecimiento ilimitado consultado transversalmente con filtros por actor, entidad y acción. |

### 3.3 Catálogo Consolidado de Índices

- **`users`:** `{ email: 1 }` *(único)*, `{ role: 1, is_active: 1 }`
- **`password_reset_tokens`:** `{ email: 1 }`
- **`projects`:** `{ code: 1 }` *(único)*, `{ manager_id: 1, current_phase: 1, status: 1 }`, `{ current_phase: 1, status: 1 }`
- **`phase_deliverable_templates`:** `{ phase: 1, code: 1 }` *(único)*
- **`project_charters`:** `{ project_id: 1 }` *(único)*
- **`stakeholders`:** `{ project_id: 1, name: 1 }`
- **`audit_logs`:** `{ created_at: -1 }`, `{ action: 1, created_at: -1 }`, `{ entity_type: 1, entity_id: 1, created_at: -1 }`

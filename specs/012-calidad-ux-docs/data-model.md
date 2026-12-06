# Modelo Consolidado de Datos MongoDB — Spec 012

**Motor:** MongoDB 7 (`mongodb/laravel-mongodb` v5)

---

## 1. Criterio arquitectónico: Embebido vs. Referencia
Siguiendo el principio 8 de la Constitución y las guías de `senior-architect`:
- **Se embeben (`array<object>` dentro del documento padre)** aquellos subdocumentos acotados, de lectura conjunta obligatoria y ciclo de vida ligado 1:1 al agregado raíz:
  - `projects.deliverables`: checklist de entregables del proyecto (~11 a 25 ítems), leído siempre al mostrar el progreso de fase o calcular salud.
  - `projects.phase_approvals`: historial inmutable de las 4 compuertas de transición de fase.
  - `audit_logs.old_values` y `audit_logs.new_values`: instantáneas inmutables del cambio auditado.
- **Se referencian (colección independiente con clave foránea en `string`)** las entidades con cardinalidad abierta, ciclo CRUD propio o consultas transversales:
  - `users` ← referenciado por `projects.manager_id` (con snapshot `manager_name` para listados rápidos) y `audit_logs.actor_id`.
  - `project_charters` (`project_id`): documento extenso de Acta de Constitución con ciclo de aprobación independiente.
  - `stakeholders` (`project_id`): registro abierto `1:N` de interesados con adición/eliminación individual.
  - `audit_logs`: colección append-only de crecimiento continuo consultada y paginada globalmente por la PMO.

---

## 2. Mapa de Colecciones e Índices Recomendados

| Colección | Clave / Relaciones | Campos principales | Índices recomendados |
|---|---|---|---|
| `users` | `_id` (`ObjectId`) | `name`, `email`, `password`, `role` (`superadmin`\|`administrador`), `is_active` | `{ email: 1 }` único; `{ role: 1, is_active: 1 }` |
| `password_reset_tokens` | `email` | `email`, `token`, `created_at` | `{ email: 1 }` |
| `audit_logs` | `_id`; ref `actor_id`, `entity_id` | `actor_name`, `actor_email`, `action`, `entity_type`, `old_values`, `new_values`, `ip_address`, `created_at` | `{ created_at: -1 }`; `{ action: 1, created_at: -1 }`; `{ entity_type: 1, entity_id: 1 }` |
| `phase_deliverable_templates` | `_id` | `code`, `name`, `phase`, `pmbok_domains`, `required` | `{ phase: 1, code: 1 }` único |
| `projects` | `_id`; ref `manager_id` → `users._id` | `code`, `name`, `description`, `sponsor`, `manager_name`, `current_phase`, `phase_started_at`, `status`, `preliminary_budget`, `start_date`, `end_date`, `deliverables[]`, `phase_approvals[]` | `{ code: 1 }` único; `{ manager_id: 1, current_phase: 1, status: 1 }`; `{ current_phase: 1, status: 1 }` |
| `project_charters` | `_id`; ref `project_id` → `projects._id` (`1:1`) | `justification`, `objectives`, `high_level_scope`, `milestones_summary`, `assumptions`, `constraints`, `approved_budget`, `development_approach`, `status`, `sponsor_name`, `approved_by_id`, `approved_by_name`, `approved_at`, `approval_notes` | `{ project_id: 1 }` único |
| `stakeholders` | `_id`; ref `project_id` → `projects._id` (`1:N`) | `name`, `role`, `organization`, `email`, `power`, `interest`, `engagement_strategy`, `expectations` | `{ project_id: 1, name: 1 }` |

---

## 3. Dataset de Demostración (`DemoPortfolioSeeder`)

| Código | Proyecto | Gerente asignado | Fase PMBOK 7 | Estado / Señal |
|---|---|---|---|---|
| `PRJ-DEMO-01` | Portal Académico Omnicanal | Ana Torres (`gerente@pmbok.local`) | `inicio` | `activo` · Recién iniciado (Saludable) |
| `PRJ-DEMO-02` | Motor de Pagos Institucional | Ana Torres (`gerente@pmbok.local`) | `planificacion` | `pausado` · 19 días en fase (En atención) |
| `PRJ-DEMO-03` | Plataforma de Analítica Curricular | Carlos Méndez (`carlos.mendez@pmbok.local`) | `ejecucion` | `activo` · 36 días y fecha fin vencida (Crítico) |
| `PRJ-DEMO-04` | App Móvil de Servicios Estudiantiles | Carlos Méndez (`carlos.mendez@pmbok.local`) | `seguimiento_control` | `activo` · Entregables de fase al 100 % (Saludable) |
| `PRJ-DEMO-05` | Migración de Identidad Digital SSO | Elena Rojas (`elena.rojas@pmbok.local`) | `cierre` | `cerrado` · Ciclo completo aprobado (Cerrado) |

# Spec 007: Fase de Ejecución (PMBOK 7.ª edición)

## Objetivo
Implementar los artefactos formales de la **Fase 3: Ejecución** según PMBOK 7.ª edición (dominios *Entrega*, *Trabajo del proyecto* y *Equipo*; principios *Calidad*, *Entrega de valor*, *Equipo* y *Liderazgo*):

1. **Entregables de Ejecución y Aceptación del Cliente (`ExecutionDeliverable`)**:
   - Registro de entregables vinculados al código EDT/Backlog (`wbs_code`), criterios de aceptación, responsable, valor planificado (`planned_value`) y porcentaje de avance.
   - Flujo de aceptación formal del cliente: `pendiente` / `en_progreso` → `aceptado` (con nombre del cliente/aceptante, fecha y notas) o `rechazado` (con motivo).
   - Al contar con al menos un entregable aceptado formalmente por el cliente, se marca automáticamente como completado el entregable obligatorio `EJE-ENTREGABLES` si el proyecto está en fase Ejecución. Si ningún entregable queda en estado `aceptado`, vuelve a pendiente.

2. **Registro de Avance, Horas y Costos Reales (`WorkLog`)**:
   - Registro de jornadas trabajadas (`hours_worked`), costo real incurrido (`actual_cost` / AC), integrante del equipo, fecha y resumen de avance.
   - Cálculo de totales acumulados (horas totales, costo real total AC y valor ganado estimado EV según avance/aceptación de entregables).
   - Al registrar al menos una entrada de avance/costos, se marca automáticamente como completado el entregable obligatorio `EJE-AVANCE` si el proyecto está en fase Ejecución.

3. **Gestión de Impedimentos e Incidentes (`ProjectIssue`)**:
   - Registro y resolución de impedimentos operativos del equipo con severidad (`bajo`, `medio`, `alto`), responsable, estado (`abierto`, `resuelto`) y notas de resolución.

## Requisitos de Seguridad, Auditoría y Accesibilidad
- Aislamiento estricto por proyecto reutilizando `ProjectPolicy` (`view` para consulta, `managePhase` para edición/aceptación/CRUD).
- Prohibición de mutaciones en proyectos cerrados (`DomainException`).
- Registro obligatorio en `audit_logs` para `execution_deliverable.created`, `execution_deliverable.accepted`, `execution_deliverable.rejected`, `work_log.created`, `project_issue.created` y `project_issue.resolved`.
- Interfaz 100 % en español con accesibilidad WCAG 2.2 AA (etiquetas asociadas, encabezados jerárquicos, contraste AA, foco visible y alertas accesibles).

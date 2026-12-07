# Spec 006: Fase de Planificación (PMBOK 7.ª edición)

## Objetivo
Implementar los artefactos formales de la **Fase 2: Planificación** según PMBOK 7.ª edición (dominios *Planificación*, *Enfoque de desarrollo y ciclo de vida*, *Equipo* e *Incertidumbre*; principios *Administración*, *Equipo*, *Enfoque en el valor*, *Adaptabilidad y resiliencia*):

1. **Enfoque de Desarrollo, Alcance (EDT/Backlog) y Líneas Base (`PlanningBaseline`)**:
   - Selección/adaptación (tailoring) del enfoque de desarrollo (`Predictivo`, `Híbrido`, `Adaptativo`) con notas de adaptación.
   - Enunciado de alcance y descomposición en ítems de EDT / Backlog (código, título, entregable esperado, criterio de aceptación, horas estimadas).
   - Al guardar el alcance con al menos 1 ítem de EDT/Backlog, se marca automáticamente como completado el entregable obligatorio `PLA-ENFOQUE` si el proyecto está en fase Planificación.
   - Cronograma con fechas planificadas, hitos (nombre, fecha objetivo, código de entregable, valor planificado PV) y línea base de presupuesto (`cost_baseline` / BAC).
   - Al guardar el cronograma con al menos 1 hito y una línea base de presupuesto > 0, se marca automáticamente como completado el entregable obligatorio `PLA-CRONOGRAMA`.
   - **Aprobación y congelamiento de líneas base**: una vez aprobada (`status = aprobada`), la línea base queda congelada con versión, aprobador, fecha y notas. Cualquier intento posterior de modificar directamente alcance, cronograma o presupuesto lanza `DomainException` (solo modificable mediante solicitudes de cambio aprobadas en la fase de Seguimiento y control).

2. **Matriz RACI (`RaciEntry`) y Registro de Riesgos (`ProjectRisk`)**:
   - Registro de riesgos por proyecto: código, título, descripción, categoría, probabilidad (`bajo`/`medio`/`alto`), impacto (`bajo`/`medio`/`alto`), cálculo automático de puntuación de severidad (`1..9`) y nivel (`Bajo`, `Medio`, `Alto`, `Crítico`), estrategia de respuesta (`Mitigar`, `Evitar`, `Transferir`, `Aceptar`, `Explotar`), plan de mitigación y responsable.
   - Matriz RACI por actividad/entregable y rol/miembro del equipo (`R` Responsable, `A` Aprobador, `C` Consultado, `I` Informado).
   - Al contar con al menos 1 riesgo registrado **y** al menos 1 asignación RACI, se marca automáticamente como completado el entregable obligatorio `PLA-RIESGOS`. Si se eliminan todos los riesgos o todas las asignaciones RACI mientras el proyecto está en fase Planificación, vuelve a pendiente.

## Requisitos de Seguridad, Auditoría y Accesibilidad
- Aislamiento estricto por proyecto reutilizando `ProjectPolicy` (`view` para consulta, `managePhase` para edición/aprobación/CRUD).
- Prohibición de mutaciones en proyectos cerrados (`DomainException`).
- Prohibición de mutaciones directas sobre líneas base aprobadas/congeladas (`DomainException`).
- Registro obligatorio en `audit_logs` para `planning_baseline.scope_saved`, `planning_baseline.schedule_saved`, `planning_baseline.approved`, `risk.created`, `risk.deleted`, `raci.created` y `raci.deleted`.
- Interfaz 100 % en español con accesibilidad WCAG 2.2 AA (etiquetas asociadas, encabezados jerárquicos, contraste AA, foco visible, mensajes de estado/error con `role="alert"`).

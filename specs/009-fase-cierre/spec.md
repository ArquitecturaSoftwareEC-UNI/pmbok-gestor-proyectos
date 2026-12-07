# Spec 009: Fase de Cierre (PMBOK 7.ª edición)

## Objetivo
Implementar los artefactos formales de la **Fase 5: Cierre** según PMBOK 7.ª edición (dominios *Entrega* y *Medición*; principios *Administración*, *Valor* y *Calidad*):

1. **Informe Final de Cierre y Aceptación Formal (`ProjectClosure`)**:
   - Resumen ejecutivo de resultados, cumplimiento de objetivos respecto al Acta de Constitución, costo final real, fecha real de finalización, liberación de recursos y entrega operativa/transición.
   - Al guardar el informe final de cierre, se marca automáticamente como completado el entregable obligatorio `CIE-INFORME` si el proyecto está en fase Cierre.
   - **Cierre formal del proyecto**: requiere que el informe final y al menos una lección aprendida estén registrados (`CIE-INFORME` y `CIE-LECCIONES` completos). Registra el aprobador/Sponsor, fecha y notas de cierre, cambia el estado de `ProjectClosure` a `cerrado` y cambia `Project->status` a `cerrado` (inmutable para futuras ediciones).

2. **Lecciones Aprendidas Consolidadas (`LessonLearned`)**:
   - Registro por proyecto con categoría (`Planificación`, `Ejecución`, `Equipo`, `Técnico`, `Riesgos`, `Comunicación`), tipo (`éxito` o `mejora`), situación observada, impacto y recomendación accionable para futuros proyectos.
   - Al registrar al menos una lección aprendida, se marca automáticamente como completado el entregable obligatorio `CIE-LECCIONES` si el proyecto está en fase Cierre; si se eliminan todas mientras el proyecto sigue abierto, vuelve a pendiente.

## Requisitos de Seguridad, Auditoría y Accesibilidad
- Aislamiento estricto por proyecto reutilizando `ProjectPolicy` (`view` para consulta, `managePhase` para edición/cierre).
- Bloqueo total de mutaciones una vez que el proyecto pasa a estado `cerrado` (`DomainException`).
- Registro obligatorio en `audit_logs` para `closure.saved`, `lesson.created`, `lesson.deleted` y `project.closed`.
- Interfaz 100 % en español con accesibilidad WCAG 2.2 AA.

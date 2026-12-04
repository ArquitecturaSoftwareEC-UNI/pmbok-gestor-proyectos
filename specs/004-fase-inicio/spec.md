# Spec 004: Fase de Inicio (PMBOK 7.ª edición)

## Objetivo
Implementar los artefactos formales de la **Fase 1: Inicio** según PMBOK 7.ª edición (dominios *Interesados* y *Enfoque de desarrollo y ciclo de vida*; principios *Administración*, *Interesados* y *Valor*):

1. **Acta de Constitución del Proyecto (`ProjectCharter`)**:
   - Justificación, objetivos medibles, alcance de alto nivel, hitos principales, supuestos, restricciones, presupuesto aprobado preliminar y enfoque de desarrollo (`Predictivo`, `Híbrido`, `Adaptativo`).
   - Ciclo de vida del acta: `borrador` → `aprobada` (con firma/aprobación del Sponsor, notas y fecha).
   - Al aprobarse el acta, se marca automáticamente como completado el entregable obligatorio `INI-ACTA` del proyecto si se encuentra en fase Inicio.
2. **Registro de Interesados (`Stakeholder`) y Matriz Poder/Interés**:
   - Registro por proyecto con nombre, rol, organización, correo (opcional), nivel de poder (`bajo`/`alto`), nivel de interés (`bajo`/`alto`) y expectativas.
   - Cálculo automático de la estrategia de involucramiento según los 4 cuadrantes PMBOK:
     - Alto poder + Alto interés → **Gestionar de cerca**
     - Alto poder + Bajo interés → **Mantener satisfecho**
     - Bajo poder + Alto interés → **Mantener informado**
     - Bajo poder + Bajo interés → **Monitorear**
   - Al registrar al menos un interesado, se marca automáticamente `INI-INTERESADOS` como completado; si se eliminan todos los interesados mientras el proyecto está en fase Inicio, vuelve a pendiente.

## Requisitos de Seguridad, Auditoría y Accesibilidad
- Aislamiento estricto por proyecto reutilizando `ProjectPolicy` (`view` para consulta, `managePhase` para edición/aprobación/CRUD).
- Prohibición de mutaciones en proyectos cerrados (`DomainException`).
- Registro obligatorio en `audit_logs` para `charter.saved`, `charter.approved`, `stakeholder.created` y `stakeholder.deleted`.
- Interfaz 100 % en español con accesibilidad WCAG 2.2 AA (etiquetas asociadas, encabezados jerárquicos, contraste AA, foco visible).

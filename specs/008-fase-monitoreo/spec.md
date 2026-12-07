# Spec 008: Fase de Seguimiento y Control (PMBOK 7.ª edición)

## Objetivo
Implementar los artefactos formales de la **Fase 4: Seguimiento y control** según PMBOK 7.ª edición (dominios *Medición* e *Incertidumbre*; principios *Calidad*, *Sistema*, *Adaptabilidad y resiliencia* y *Cambio*):

1. **Medición de Valor Ganado (EVM — `EvmMeasurement`)**:
   - Registro de cortes de medición frente a líneas base con entradas: presupuesto total planificado (`BAC`), valor planificado (`PV`), valor ganado (`EV`) y costo real (`AC`).
   - Cálculo automático y verificable de las 7 métricas derivadas de EVM:
     - `CV = EV - AC` (variación de costo)
     - `SV = EV - PV` (variación de cronograma)
     - `CPI = EV / AC` (índice de desempeño de costo)
     - `SPI = EV / PV` (índice de desempeño de cronograma)
     - `EAC = BAC / CPI` (estimación a la conclusión)
     - `ETC = max(0, EAC - AC)` (estimación hasta concluir)
     - `VAC = BAC - EAC` (variación a la conclusión)
   - Al registrar al menos una medición EVM, se marca automáticamente como completado el entregable obligatorio `SEG-EVM` si el proyecto está en fase Seguimiento y control.

2. **Control Integrado de Cambios (`ChangeRequest`)**:
   - Solicitudes de cambio formales con código, título, descripción, área de impacto (`alcance`, `cronograma`, `costo`, `integral`), delta de presupuesto (`cost_delta`), delta de cronograma en días (`schedule_delta_days`) y justificación.
   - Flujo de decisión: `solicitada` → `aprobada` o `rechazada` con responsable, fecha y notas de revisión.
   - Al aprobar una solicitud de cambio, si existe una línea base congelada (`PlanningBaseline`), se conserva una instantánea de la versión previa en `history`, se incrementa `version` y se actualiza `cost_baseline` con el `cost_delta` aprobado.
   - Al resolver (aprobar o rechazar) al menos una solicitud de cambio, se marca automáticamente como completado el entregable obligatorio `SEG-CAMBIOS` si el proyecto está en fase Seguimiento y control.

## Requisitos de Seguridad, Auditoría y Accesibilidad
- Aislamiento estricto por proyecto reutilizando `ProjectPolicy` (`view` para consulta, `managePhase` para medición/cambios).
- Prohibición de mutaciones en proyectos cerrados (`DomainException`).
- Registro obligatorio en `audit_logs` para `evm.recorded`, `change_request.created`, `change_request.approved` y `change_request.rejected`.
- Interfaz 100 % en español con accesibilidad WCAG 2.2 AA.

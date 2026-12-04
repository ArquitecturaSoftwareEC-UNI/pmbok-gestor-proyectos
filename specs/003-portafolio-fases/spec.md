# Especificación 003: Portafolio de proyectos y motor de fases

**Rama:** `003-portafolio-fases`
**Iteración:** 1 (MVP)
**Depende de:** `002-usuarios-roles`
**Responsable:** Líder

---

## 1. Propósito y contexto
La organización necesita registrar sus proyectos de software, asignar un gerente responsable a cada uno y gobernar su avance a través de las **5 fases estrictas del ciclo de vida PMBOK 7.ª edición** (*Inicio → Planificación → Ejecución → Seguimiento y control → Cierre*), garantizando compuertas (*gates*) verificables con entregables obligatorios y aprobaciones registradas.

## 2. Actores
- **Superadmin (Líder de la PMO):** registra y edita proyectos, asigna gerentes, consulta todo el portafolio con filtros y configura los entregables obligatorios por fase.
- **Administrador (Gerente de proyecto):** consulta únicamente los proyectos que tiene asignados, marca el cumplimiento de entregables de la fase actual y registra/solicita el paso a la siguiente fase cuando cumple todos los entregables obligatorios.

## 3. Historias de usuario y criterios de aceptación

### HU-009: Registro, edición y consulta filtrable del portafolio
**Como** Superadmin,
**quiero** registrar proyectos de software, asignarles un gerente y consultar el portafolio con filtros por fase, gerente y estado,
**para** mantener visibilidad ejecutiva sobre todos los proyectos de la organización.

**Criterios de aceptación:**
- [ ] Solo el Superadmin puede crear y editar proyectos; un Administrador recibe `403`.
- [ ] Al crear un proyecto inicia automáticamente en la fase **Inicio** con los entregables configurados para las 5 fases.
- [ ] El listado del portafolio permite filtrar por fase, gerente y estado.
- [ ] Un Administrador solo ve sus proyectos asignados en el portafolio y recibe `403` si intenta acceder al detalle de un proyecto ajeno.

### HU-010: Entregables obligatorios configurables por fase
**Como** Superadmin,
**quiero** configurar la lista de entregables obligatorios por fase asociados a los dominios de desempeño PMBOK 7,
**para** estandarizar los requisitos mínimos de calidad antes de avanzar de fase.

**Criterios de aceptación:**
- [ ] El sistema dispone de entregables obligatorios predeterminados por fase (PMBOK 7) y permite al Superadmin añadir o eliminar entregables obligatorios por fase.
- [ ] Un Administrador no puede modificar la configuración global de plantillas (`403`).

### HU-011: Motor estricto de fases con compuerta de aprobación
**Como** Gerente de proyecto (o Superadmin),
**quiero** avanzar un proyecto a la siguiente fase únicamente cuando todos los entregables obligatorios de la fase actual estén completos y con una aprobación registrada,
**para** asegurar el cumplimiento estricto del ciclo de vida PMBOK 7.

**Criterios de aceptación:**
- [ ] Las fases se recorren estrictamente en orden: `Inicio → Planificación → Ejecución → Seguimiento y control → Cierre`. No se puede saltar ni retroceder de fase.
- [ ] Si falta al menos un entregable obligatorio de la fase actual, el avance queda bloqueado y se muestran los entregables pendientes.
- [ ] Al aprobar el paso de fase se registran obligatoriamente: fase origen, fase destino, fecha/hora, responsable y comentario de aprobación, y se guarda el evento en la bitácora de auditoría.
- [ ] La interfaz muestra en todo momento un indicador de progreso del ciclo de vida con la fase actual y los entregables pendientes para avanzar.

## 4. Requisitos no funcionales
- Interfaz completamente en español, responsive y accesible (**WCAG 2.2 AA**).
- Cobertura de pruebas ≥ 80 % en `Services` y `Policies`.

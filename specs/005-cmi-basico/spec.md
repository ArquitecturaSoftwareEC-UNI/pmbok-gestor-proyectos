# Especificación 005: Cuadro de Mando Integral (CMI) Básico de Proyecto y Portafolio

**Rama:** `005-cmi-basico`
**Iteración:** 1 (Cierre del MVP)
**Depende de:** `004-fase-inicio`
**Responsable:** Compañero 2 (CMI básico y UX/Entrega)

---

## 1. Propósito y contexto PMBOK 7.ª edición
Para cerrar el MVP, tanto cada Gerente de Proyecto como el Líder de la PMO necesitan visibilidad ejecutiva inmediata sobre el desempeño y la salud de los proyectos registrados sin esperar a las fases avanzadas de valor ganado. Siguiendo los dominios de desempeño **Medición**, **Entrega** e **Interesados** y los principios de **Enfocarse en el valor** y **Pensamiento sistémico** del **PMBOK 7.ª edición**, los cuadros de mando traducen los registros operativos (fases, compuertas, entregables obligatorios, Acta de Constitución e interesados) en señales tempranas accionables mediante un semáforo de salud con umbrales predeterminados explicables.

## 2. Actores y aislamiento
- **Superadmin (Líder de la PMO):** accede al **CMI consolidado del portafolio** (`/portafolio/cmi`), al resumen ejecutivo en `/dashboard` y puede consultar en modo lectura el **CMI individual** de cualquier proyecto (`/proyectos/{proyecto}/cmi`).
- **Administrador (Gerente de proyecto):** accede únicamente al **CMI individual** de los proyectos que tiene asignados (`/proyectos/{proyecto}/cmi`) y al resumen de sus propios proyectos en `/dashboard`. Recibe `403 Forbidden` si intenta consultar `/portafolio/cmi` o el CMI de un proyecto ajeno.

## 3. Historias de usuario y criterios de aceptación

### HU-012: Cuadro de Mando Integral (CMI) por proyecto
**Como** Gerente de proyecto (o Superadmin en consulta),
**quiero** visualizar de un vistazo el cuadro de mando integral de un proyecto con su fase actual, días transcurridos en la fase, entregables completos y pendientes, estado de Inicio y semáforo de salud,
**para** detectar desviaciones tempranas y saber qué falta antes de la siguiente compuerta de fase.

**Criterios de aceptación:**
- [x] Muestra la fase actual PMBOK 7, el progreso en las 5 fases, los días transcurridos en la fase actual (`phase_started_at`) y el estado operativo del proyecto.
- [x] Calcula y presenta los entregables completados y pendientes (tanto obligatorios de la fase actual como totales del ciclo de vida) junto con una gráfica de avance por fase y su tabla accesible equivalente.
- [x] Integra la síntesis de Fase Inicio (`004`): estado del Acta de Constitución, presupuesto aprobado frente al preliminar y total de interesados registrados.
- [x] Evalúa el **semáforo de salud** con umbrales predeterminados deterministas (`Saludable`, `En atención`, `Crítico`), mostrando color accesible, símbolo geométrico no dependiente del color y explicación textual del motivo.
- [x] Un Administrador recibe `403` al intentar abrir `/proyectos/{ajeno}/cmi`.

### HU-013: Cuadro de Mando Integral (CMI) consolidado del portafolio
**Como** Superadmin (Líder de la PMO),
**quiero** consultar un cuadro de mando gerencial de todo el portafolio con distribución por fase y por gerente, proyectos con alertas y acceso directo al CMI de cada proyecto,
**para** priorizar el acompañamiento de la PMO sobre los proyectos en riesgo.

**Criterios de aceptación:**
- [x] Exclusivo para `Superadmin`; un `Administrador` recibe `403` en `/portafolio/cmi`.
- [x] Presenta KPIs globales (total de proyectos, proyectos con alertas, avance promedio de entregables y presupuesto preliminar consolidado).
- [x] Incluye distribución de proyectos por las 5 fases PMBOK 7 y por gerente responsable (con gráficas interactivas y tablas semánticas accesibles).
- [x] Destaca los proyectos con alertas (`Crítico` y `En atención`) ordenados por severidad y antigüedad en la fase, con acceso directo al CMI de cada proyecto.

### HU-014: Panel principal (`/dashboard`) contextualizado por rol
**Como** usuario autenticado activo,
**quiero** ver en mi panel principal un resumen ejecutivo acorde a mi rol,
**para** ingresar directamente a los cuadros de mando que me corresponden sin exposición de datos ajenos.

**Criterios de aceptación:**
- [x] El `Superadmin` visualiza indicadores sintéticos del portafolio y acceso directo a `/portafolio/cmi`.
- [x] El `Administrador` visualiza exclusivamente las tarjetas de salud CMI de sus proyectos asignados (o un estado vacío orientativo si aún no tiene proyectos).

## 4. Reglas de negocio del Semáforo de Salud (umbrales predeterminados)
1. **Saludable (Verde · `●`):** proyecto en estado `cerrado`, **o** con el `100 %` de los entregables obligatorios de la fase actual completados (y sin fecha fin vencida), **o** proyecto `activo` dentro de ventana normal (`< 7` días en la fase actual, o `< 15` días con `>= 50 %` de entregables obligatorios de la fase completados) sin fecha preliminar de fin vencida.
2. **Crítico (Rojo · `◆`):** proyecto no cerrado cuya fecha preliminar de fin (`end_date`) ya venció (`< hoy`), **o** que acumula `>= 30` días en la fase actual manteniendo entregables obligatorios pendientes.
3. **En atención (Amarillo · `▲`):** proyecto en estado `pausado`, **o** con `15` a `29` días en la fase actual con entregables obligatorios pendientes, **o** con `>= 7` días en la fase actual y `< 50 %` de entregables obligatorios de la fase completados.

## 5. Requisitos no funcionales
- Interfaz 100 % en español, responsive y conforme a **WCAG 2.2 nivel AA** (contraste ≥ 4.5:1, semáforos con icono + texto además de color según WCAG 1.4.1, barras `<progress>` nativas etiquetadas y tablas accesibles para cada gráfica).
- Cobertura de pruebas automatizadas **≥ 80 %**, 0 errores en Larastan nivel 5 y 0 % de duplicación en SonarCloud.

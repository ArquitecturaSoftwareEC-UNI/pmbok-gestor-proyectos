# Constitución del Proyecto: Gestor de Proyectos de Software PMBOK

**Versión:** 1.0.0
**Fecha de ratificación:** 2026-12-03
**Aplica a:** Todas las especificaciones (`001` a `012`), planes técnicos, tareas y Pull Requests del repositorio `ArquitecturaSoftwareEC-UNI/pmbok-gestor-proyectos`.

---

## Principios No Negociables

### 1. Marco PMBOK 7.ª edición
- El ciclo de vida del proyecto es estricto y secuencial: **Inicio → Planificación → Ejecución → Seguimiento y control → Cierre**.
- Cada entregable se asocia explícitamente a uno o más de los **8 dominios de desempeño** del PMBOK 7 (*Interesados, Equipo, Enfoque de desarrollo y ciclo de vida, Planificación, Trabajo del proyecto, Entrega, Medición, Incertidumbre*).
- No se puede avanzar de fase sin completar todos los entregables obligatorios de la fase actual y sin una aprobación registrada (fecha, responsable y comentario).
- No estructurar el producto alrededor de los 49 procesos ni las 10 áreas de conocimiento de la 6.ª edición salvo petición expresa.

### 2. Aislamiento por proyecto y mínimo privilegio
- **Superadmin (Líder de la PMO):** gestiona usuarios, roles, catálogos/umbrales y consulta todo el portafolio en modo lectura y CMI consolidado.
- **Administrador (Gerente de proyecto):** únicamente ve y gestiona los proyectos que tiene asignados; jamás puede ver ni modificar proyectos de otros gerentes.
- Toda consulta y acción se autoriza por proyecto mediante **Policies/Gates** y debe estar cubierta por tests automatizados de autorización.

### 3. Trazabilidad y control de cambios
- Toda acción relevante (autenticación, gestión de usuarios/roles, aprobaciones de fase, cambios en entregables y líneas base) queda registrada en una **bitácora de auditoría** (`quién`, `qué`, `cuándo`, `valor anterior`, `valor nuevo`).
- Una vez aprobadas en Planificación, las líneas base de alcance, cronograma y costo quedan congeladas y **solo pueden modificarse mediante solicitudes de cambio aprobadas**, conservando el historial de versiones.

### 4. Desarrollo guiado por pruebas (Test-First / TDD)
- Los tests unitarios y de integración se escriben **antes** de la implementación en cada spec.
- Cobertura mínima obligatoria: **≥ 80 %** en la lógica de negocio (`Services`) y en las reglas de autorización (`Policies`).
- Todos los cálculos de Valor Ganado (**EVM**: PV, EV, AC, CV, SV, CPI, SPI, EAC, ETC, VAC) y KPIs del CMI se validan con casos numéricos conocidos.

### 5. Calidad continua en CI/CD
- Todo Pull Request hacia `main` ejecuta automáticamente el pipeline de GitHub Actions:
  1. Análisis estático (Laravel Pint + Larastan/PHPStan).
  2. Suite de tests con informe de cobertura.
  3. Análisis en **SonarQube** con **Quality Gate bloqueante** (si falla, no se puede hacer merge).
  4. *(A partir de la spec `011`)* Monitoreo en entorno efímero con prueba de carga corta, **Prometheus** y **Grafana**.
  5. **Comentario automático obligatorio en el PR** con el resumen de tests, cobertura, estado del Quality Gate (con enlace) y métricas/panel de observabilidad.

### 6. Observabilidad verificada vía MCP antes de subir cambios
- A partir de la integración de la spec **`011-observabilidad`**, antes de realizar `git push` o abrir/actualizar un PR al concluir una spec, el asistente de IA debe consultar **Prometheus y Grafana a través del MCP configurado**, mostrar al desarrollador un resumen comprensible en español (latencia p95, tasa de errores, RPS, memoria y alertas) y corregir cualquier anomalía detectada antes de subir el código.

### 7. Usabilidad y accesibilidad
- Cumplimiento de las **10 heurísticas de Nielsen** y **WCAG 2.2 nivel AA** (contraste, navegación por teclado, etiquetas en formularios, foco visible).
- Interfaz completamente en **español**, diseño responsive (escritorio y tableta como mínimo), navegación guiada por fases, validaciones en línea, estados vacíos útiles y confirmación en acciones destructivas.

### 8. Arquitectura MVC simple y mantenible
- **Backend:** Laravel (última versión estable) con arquitectura MVC limpia: Controllers delgados, Policies para autorización, Form Requests para validación y Services para la lógica de negocio.
- **Frontend:** Vistas Blade + Tailwind CSS + librería JS para gráficas del CMI.
- **Base de datos:** MongoDB mediante `mongodb/laravel-mongodb`, documentando decisiones de embebido vs. referencia e índices en `data-model.md`.
- **Simplicidad:** No añadir dependencias, patrones ni capas extra sin justificarlo explícitamente en el `plan.md` de la spec.

### 9. Specs pequeñas, incrementales y sin bloqueos entre compañeros
- Cada spec se desarrolla en su propia rama (`NNN-nombre`) y produce valor demostrable con datos semilla.
- No se aceptan commits directos a `main`; toda entrega pasa por Pull Request revisado y con checks en verde.

---

## Gobernanza
- Ningún `plan.md` ni `tasks.md` puede contradecir esta Constitución.
- Cualquier enmienda a estos principios requiere consenso del equipo y actualización explícita de la versión de este documento.

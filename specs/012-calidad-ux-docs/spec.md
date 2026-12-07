# Especificación 012: Auditoría de UX y Accesibilidad WCAG 2.2 AA, Datos de Demostración y Documentación Final

**Rama:** `012-calidad-ux-docs`
**Iteración:** 4 (Cierre transversal de calidad, UX y entrega)
**Depende de:** Base de portafolio, Fase Inicio y Observabilidad (`001`–`004`, `011`)
**Responsable:** Compañero 2 (CMI básico y UX/Entrega)

---

## 1. Propósito y contexto
Antes de la entrega final del producto académico, el sistema debe garantizar el cumplimiento transversal de las **10 heurísticas de usabilidad de Nielsen**, el estándar **WCAG 2.2 nivel AA**, una localización **100 % en español** sin fugas al inglés en validaciones o paginación, un conjunto reproducible de **datos semilla de demostración** que exhiba el ciclo de vida PMBOK 7.ª edición completo y la documentación técnica y operativa exigida en el pliego del proyecto.

## 2. Actores
- **Superadmin (Líder de la PMO):** explora el portafolio de demostración con múltiples gerentes, fases y estados, ejecuta acciones administrativas con confirmaciones accesibles y consulta la guía de su rol.
- **Administrador (Gerente de proyecto):** gestiona sus proyectos asignados con formularios accesibles, validaciones claras en español, prevención de pérdida de datos y guía paso a paso.
- **Equipo de evaluación / operaciones:** levanta la demostración con un comando y consulta el diagrama de arquitectura y el modelo consolidado de documentos MongoDB.

## 3. Historias de usuario y criterios de aceptación

### HU-025: Remediación de Usabilidad (Nielsen) y Accesibilidad WCAG 2.2 AA
**Como** usuario de la plataforma (con teclado o tecnologías de asistencia),
**quiero** contar con navegación accesible, confirmaciones modales seguras ante acciones críticas, preservación de datos al editar y mensajes 100 % en español,
**para** operar el sistema sin errores accidentales ni barreras de accesibilidad.

**Criterios de aceptación:**
- [x] Todos los mensajes del framework (validación, autenticación, contraseñas y paginación) responden en español mediante `lang/es/`.
- [x] Las acciones destructivas o irreversibles (desactivar/activar usuario, eliminar plantilla, eliminar interesado, aprobar Acta del Sponsor y avanzar de fase) solicitan confirmación en un diálogo modal nativo `<dialog>` accesible por teclado (`Esc`, foco inicial en opción segura «Cancelar»), eliminando manejadores `onsubmit="return confirm(...)"` inline.
- [x] El formulario de edición de proyectos conserva y permite actualizar `start_date` y `end_date` sin pérdida silenciosa de datos.
- [x] Los formularios exponen `aria-invalid`, `aria-describedby` hacia el mensaje de error correspondiente, `tabindex="-1"` en el destino del enlace de salto (`#contenido-principal`), `<caption>` y regiones desplazables por teclado (`tabindex="0"`) en tablas de datos, y campos en solo lectura cuando un proyecto está cerrado.

### HU-026: Datos semilla de demostración PMBOK 7 (`DatabaseSeeder`)
**Como** evaluador o integrante del equipo,
**quiero** poblar el entorno con `php artisan db:seed` generando **1 Superadmin**, **3 Gerentes** y **5 Proyectos** distribuidos en las distintas fases del PMBOK 7 y en diferentes estados operativos/salud,
**para** demostrar de inmediato el aislamiento por rol, el motor de fases, las actas e interesados sin carga manual.

**Criterios de aceptación:**
- [x] `DatabaseSeeder` es idempotente (`updateOrCreate`) y puede ejecutarse múltiples veces sin duplicar usuarios ni proyectos.
- [x] Crea exactamente **1 Superadmin** (`pmo@pmbok.local`), **3 Administradores/Gerentes** y **5 Proyectos** repartidos en `Inicio`, `Planificación`, `Ejecución`, `Seguimiento y control` y `Cierre`, abarcando estados saludables, en atención (pausado/demorado) y críticos (vencido/retrasado), con actas de constitución, interesados e historial de aprobaciones coherentes.

### HU-027: Documentación de arquitectura, modelo MongoDB y guía por rol
**Como** desarrollador o evaluador,
**quiero** disponer del diagrama de arquitectura, el modelo documental de MongoDB (embebido vs. referencia e índices), el `README.md` consolidado y una guía breve de uso para cada rol,
**para** instalar, auditar y operar la solución sin ambigüedad.

**Criterios de aceptación:**
- [x] `docs/arquitectura-y-datos.md` documenta la arquitectura en capas y despliegue con diagramas Mermaid y detalla todas las colecciones MongoDB, decisiones de embebido vs. referencia e índices.
- [x] `docs/guia-uso-roles.md` incluye credenciales semilla y flujos guiados para `Superadmin` y `Administrador`, más la matriz de cumplimiento Nielsen + WCAG 2.2 AA.
- [x] `README.md` integra arranque rápido, carga de datos de demostración, pruebas, CI/CD, observabilidad y enlaces a la documentación técnica.

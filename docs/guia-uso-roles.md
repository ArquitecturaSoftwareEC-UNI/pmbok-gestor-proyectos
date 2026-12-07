# Guía Breve de Uso por Rol y Cumplimiento UX / WCAG 2.2 AA

---

## 1. Usuarios y Credenciales de Demostración

Tras ejecutar `docker compose exec app php artisan db:seed`, el sistema dispone de **1 Superadmin**, **3 Gerentes de Proyecto** y **5 Proyectos** distribuidos en las 5 fases del **PMBOK 7.ª edición**:

| Rol en el sistema | Nombre | Correo electrónico | Contraseña | Alcance |
|---|---|---|---|---|
| **Superadmin (Líder PMO)** | Líder de la PMO | `pmo@pmbok.local` | `PmoAdmin123!` | Portafolio completo, usuarios, plantillas y bitácora de auditoría |
| **Administrador (Gerente)** | Ana Torres (Gerente Senior) | `gerente@pmbok.local` | `Gerente123!` | Proyectos `PRJ-DEMO-01` (Inicio) y `PRJ-DEMO-02` (Planificación) |
| **Administrador (Gerente)** | Carlos Méndez (Gerente Ágil) | `carlos.mendez@pmbok.local` | `Gerente123!` | Proyectos `PRJ-DEMO-03` (Ejecución) y `PRJ-DEMO-04` (Seguimiento y control) |
| **Administrador (Gerente)** | Elena Rojas (Gerente Infraestructura) | `elena.rojas@pmbok.local` | `Gerente123!` | Proyecto `PRJ-DEMO-05` (Cierre · archivado en solo lectura) |

---

## 2. Flujo de Trabajo del Superadmin (Líder de la PMO)

1. **Gestionar usuarios y roles (`/admin/usuarios`):**
   - Crea nuevas cuentas de gerentes o líderes PMO, actualiza datos o desactiva/activa cuentas mediante el diálogo modal de confirmación accesible.
2. **Configurar plantillas PMBOK 7 (`/admin/entregables-fase`):**
   - Revisa o amplía el catálogo de entregables obligatorios asociados a los 8 dominios de desempeño del PMBOK 7.ª edición.
3. **Administrar el portafolio (`/proyectos`):**
   - Registra nuevos proyectos asignando código único, sponsor, gerente responsable, presupuesto y fechas preliminares, y filtra todo el portafolio por **fase**, **estado** y **gerente**.
4. **Auditar trazabilidad (`/admin/auditoria`):**
   - Filtra la bitácora inmutable por acción (ej. `auth.login`, `project.phase_advanced`, `charter.approved`), tipo de entidad o correo del actor, inspeccionando valores anteriores y nuevos.

---

## 3. Flujo de Trabajo del Administrador (Gerente de Proyecto)

1. **Consultar proyectos asignados (`/dashboard` y `/proyectos`):**
   - Visualiza exclusivamente sus propios proyectos (el acceso directo por URL a proyectos de otros gerentes responde `403 Forbidden`).
2. **Ejecutar la Fase de Inicio (`/proyectos/{id}/inicio`):**
   - Redacta el **Acta de Constitución** eligiendo el enfoque de desarrollo (`Predictivo`, `Híbrido` o `Adaptativo`), objetivos, alcance, supuestos, restricciones y presupuesto.
   - Registra la **aprobación formal del Sponsor**, lo que completa automáticamente el entregable obligatorio `INI-ACTA`.
   - Registra a los **interesados**, clasificándolos automáticamente en la **Matriz Poder / Interés** (*Gestionar de cerca*, *Mantener satisfecho*, *Mantener informado*, *Monitorear*) y completando `INI-INTERESADOS`.
3. **Avanzar compuertas del ciclo de vida (`/proyectos/{id}`):**
   - Verifica el indicador visual de las 5 fases PMBOK 7 y la lista de entregables obligatorios pendientes.
   - Cuando el 100 % de los entregables obligatorios de la fase actual está completo, registra el comentario de aprobación y confirma en el diálogo modal el paso irreversible a la siguiente fase.

---

## 4. Matriz de Usabilidad (Nielsen) y Accesibilidad (WCAG 2.2 AA)

| Principio / Criterio | Implementación verificable en la aplicación |
|---|---|
| **Visibilidad del estado (Nielsen #1)** | Indicador paso a paso de las 5 fases PMBOK 7 con `aria-current="step"`, navegación activa con `aria-current="page"` y alertas con `role="status"` / `aria-live="polite"`. |
| **Relación con el mundo real e idioma (Nielsen #2 · WCAG 3.1.1)** | `<html lang="es">`, terminología oficial PMBOK 7 en español y paquete completo `lang/es/` para validaciones, paginación y autenticación. |
| **Prevención de errores y confirmación (Nielsen #5)** | Diálogo modal nativo `<dialog id="confirm-dialog">` con foco inicial en **«Cancelar»** (`autofocus`) y cierre con `Esc` antes de desactivar cuentas, eliminar registros, aprobar actas o avanzar fases. |
| **Navegación por teclado y salto de bloques (WCAG 2.1.1 · 2.4.1 · 2.4.7)** | Enlace «Saltar al contenido principal» apuntando a `<main id="contenido-principal" tabindex="-1">`, anillos `focus-visible:outline-2` de alto contraste y tablas anchas en contenedores `role="region"` con `tabindex="0"`. |
| **Etiquetas, errores y contraste (WCAG 1.4.3 · 3.3.1 · 4.1.2)** | Asociación explícita `<label for="...">`, atributos `aria-invalid` + `aria-describedby` hacia cada error en línea, `<caption>` y `<th scope="col">` en tablas, y paleta `slate-900`/`blue-700`/`emerald-900`/`red-900` con ratio ≥ 4.5:1. |
| **Protección de proyectos cerrados (Consistencia y prevención)** | Deshabilitación real de campos (`<fieldset disabled>`) e indicador explícito de modo de solo lectura cuando un proyecto alcanza el estado `Cerrado`. |

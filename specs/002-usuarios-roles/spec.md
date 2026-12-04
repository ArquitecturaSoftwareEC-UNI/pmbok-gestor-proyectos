# Especificación 002: Usuarios, roles, aislamiento y auditoría

**Rama:** `002-usuarios-roles`
**Iteración:** 1 (MVP)
**Depende de:** `001-base-y-ci`
**Responsable:** Líder

---

## 1. Propósito y contexto
El sistema requiere control de acceso basado en roles para separar la gobernanza global de la PMO (Superadmin) de la operación independiente de cada gerente de proyecto (Administrador), garantizando trazabilidad completa mediante una bitácora de auditoría consultable.

## 2. Actores y roles
- **Superadmin (Líder de la PMO):** administra usuarios (crear, editar, asignar rol, activar/desactivar), consulta y filtra la bitácora de auditoría global y tiene acceso de consulta a todos los proyectos.
- **Administrador (Gerente de proyecto):** inicia sesión, recupera su contraseña y únicamente puede acceder a los proyectos que tiene asignados; no puede administrar usuarios ni ver la bitácora global ni proyectos de otros gerentes.

## 3. Historias de usuario y criterios de aceptación

### HU-004: Inicio y cierre de sesión
**Como** usuario registrado (Superadmin o Administrador),
**quiero** iniciar y cerrar sesión con mi correo electrónico y contraseña,
**para** acceder de forma segura a las funciones permitidas por mi rol.

**Criterios de aceptación:**
- [ ] Un usuario activo con credenciales válidas inicia sesión y es redirigido al panel principal (`/dashboard`).
- [ ] Un usuario con credenciales inválidas recibe un mensaje de error claro en español sin revelar qué campo falló.
- [ ] Un usuario desactivado no puede iniciar sesión (y si es desactivado con sesión abierta, su acceso es bloqueado).
- [ ] Cada inicio y cierre de sesión queda registrado en la bitácora de auditoría.

### HU-005: Recuperación de contraseña
**Como** usuario que olvidó su contraseña,
**quiero** solicitar un enlace de recuperación a mi correo y definir una nueva contraseña,
**para** recuperar el acceso sin depender de soporte manual.

**Criterios de aceptación:**
- [ ] El usuario puede solicitar un enlace de recuperación ingresando su correo electrónico.
- [ ] Con un token válido, puede establecer una nueva contraseña (mínimo 8 caracteres, confirmada) y luego iniciar sesión con ella.
- [ ] El restablecimiento de contraseña queda registrado en la bitácora de auditoría.

### HU-006: Gestión de usuarios y roles (solo Superadmin)
**Como** Superadmin,
**quiero** crear usuarios, cambiar su rol (Superadmin / Administrador) y activarlos o desactivarlos,
**para** controlar quién gestiona los proyectos de la organización.

**Criterios de aceptación:**
- [ ] Solo el Superadmin puede listar, crear, editar, cambiar rol y activar/desactivar usuarios; un Administrador recibe acceso denegado (`403`).
- [ ] El Superadmin no puede desactivarse a sí mismo por accidente.
- [ ] Cada creación, edición, cambio de rol o cambio de estado queda registrada en la bitácora de auditoría con valores anteriores y nuevos.

### HU-007: Aislamiento por proyecto (regla transversal)
**Como** organización,
**quiero** que la política de autorización de proyectos garantice que un Administrador solo acceda a proyectos donde es el gerente asignado y nunca a proyectos de otros gerentes,
**para** asegurar confidencialidad e independencia entre proyectos desde la base del sistema.

**Criterios de aceptación:**
- [ ] Existe una regla central de autorización por proyecto (`access-project`) que concede acceso al Superadmin (en lectura) y al Administrador solo si el proyecto le pertenece; cualquier otro Administrador recibe acceso denegado (cubierto por tests unitarios).

### HU-008: Bitácora de auditoría consultable y filtrable
**Como** Superadmin,
**quiero** consultar la bitácora de auditoría y filtrarla por acción, usuario o entidad,
**para** auditar quién hizo qué, cuándo y qué valores cambiaron en el sistema.

**Criterios de aceptación:**
- [ ] Cada registro de auditoría almacena: actor (`quién`), acción (`qué`), fecha/hora (`cuándo`), entidad afectada, `old_values`, `new_values` e IP.
- [ ] Solo el Superadmin puede acceder a `/admin/auditoria`; un Administrador recibe `403`.
- [ ] La vista permite filtrar por acción y por tipo de entidad, mostrando resultados paginados en orden cronológico inverso.

## 4. Requisitos no funcionales
- Interfaz completamente en español, responsive y accesible (**WCAG 2.2 AA**): etiquetas asociadas a cada campo, errores en línea con `aria-invalid`, foco visible y confirmación en acciones destructivas (desactivar usuario).
- Cobertura de pruebas ≥ 80 % en `Services` y `Policies`.

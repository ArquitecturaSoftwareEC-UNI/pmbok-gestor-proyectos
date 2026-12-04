# Plan Técnico 002: Usuarios, roles, aislamiento y auditoría

**Spec:** `specs/002-usuarios-roles/spec.md`
**Rama:** `002-usuarios-roles`
**Constitución:** `.specify/memory/constitution.md`

---

## 1. Arquitectura MVC (Laravel 12 + MongoDB)
- **Enum:** `App\Enums\UserRole` (`superadmin`, `administrador`) con etiquetas legibles en español.
- **Modelos MongoDB (`mongodb/laravel-mongodb` v5):**
  - `App\Models\User` extiende `MongoDB\Laravel\Auth\User` + `Notifiable`.
  - `App\Models\AuditLog` extiende `MongoDB\Laravel\Eloquent\Model` (registro inmutable de auditoría).
- **Services (lógica de negocio testeable):**
  - `App\Services\AuditLogService`: `record(...)` y `search(array $filters, int $perPage = 15)` para registrar y consultar la bitácora.
  - `App\Services\UserService`: `create(...)`, `update(...)`, `toggleActive(...)` con registro automático en `AuditLogService` guardando `old_values` y `new_values`.
- **Policies y Gates (autorización):**
  - `App\Policies\UserPolicy`: solo Superadmin gestiona usuarios; impide que el Superadmin se desactive a sí mismo.
  - `App\Policies\AuditLogPolicy`: solo Superadmin consulta la bitácora.
  - Gate `access-project` en `AppServiceProvider`: permite al Superadmin ver cualquier proyecto y al Administrador únicamente proyectos donde `manager_id === (string) $user->getKey()` (reutilizable por las specs `003` a `010`).
- **Middleware:**
  - `App\Http\Middleware\EnsureUserIsActive`: cierra sesión y redirige a `/login` si el usuario autenticado fue desactivado.
- **Form Requests (validación en español):**
  - `LoginRequest`, `ForgotPasswordRequest`, `ResetPasswordRequest`, `StoreUserRequest`, `UpdateUserRequest`.
- **Controllers delgados:**
  - `Auth\LoginController`, `Auth\PasswordResetController`, `DashboardController`, `Admin\UserController`, `Admin\AuditLogController`.
- **Vistas Blade + Tailwind CSS (WCAG 2.2 AA):**
  - Layout actualizado con barra de navegación contextual según rol y botón de cierre de sesión.
  - Vistas en español para login, recuperación de contraseña, dashboard, CRUD de usuarios y bitácora filtrable.

## 2. Verificación contra la Constitución
- **Aislamiento y mínimo privilegio (§2):** Policies + Gate `access-project` probados con tests unitarios y de integración.
- **Trazabilidad (§3):** Todas las acciones de auth y gestión de usuarios generan registros en `audit_logs`.
- **TDD (§4):** Tests unitarios (Services + Policies + Gate) y de integración (Auth, Users, AuditLog) escritos antes/junto a la implementación, cobertura ≥ 80 %.
- **Accesibilidad (§7):** Etiquetas `<label for>`, `aria-invalid`, `aria-describedby`, roles `alert`/`status` y foco visible en todas las vistas.

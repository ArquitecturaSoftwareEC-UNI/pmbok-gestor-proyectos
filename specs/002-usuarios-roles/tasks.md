# Tareas 002: Usuarios, roles, aislamiento y auditoría

**Rama:** `002-usuarios-roles`
**Regla TDD:** Tests escritos y validados junto con cobertura ≥ 80 % en `Services` y `Policies`.

---

## Fase 1: Configuración Auth + Modelos + Enum + Policies
- [x] **T001** Configurar `config/auth.php`, `config/hashing.php` y `config/mail.php` para MongoDB.
- [x] **T002** Crear enum `App\Enums\UserRole` (`superadmin`, `administrador`).
- [x] **T003** Crear modelos MongoDB `App\Models\User` (`MongoDB\Laravel\Auth\User`) y `App\Models\AuditLog`.
- [x] **T004** Crear `App\Policies\UserPolicy`, `App\Policies\AuditLogPolicy`, Gate `access-project` en `AppServiceProvider` y middleware `EnsureUserIsActive`.

## Fase 2: Tests primero (TDD)
- [x] **T005** `[P]` Tests unitarios `AuditLogServiceTest`, `UserServiceTest` y `UserPolicyTest` (incluyendo aislamiento de proyectos).
- [x] **T006** `[P]` Tests de integración `LoginTest`, `PasswordResetTest`, `UserManagementTest` y `AuditLogTest`.

## Fase 3: Implementación MVC y Vistas Accesibles (WCAG 2.2 AA)
- [x] **T007** Implementar `App\Services\AuditLogService` y `App\Services\UserService`.
- [x] **T008** Implementar Form Requests (`LoginRequest`, `ForgotPasswordRequest`, `ResetPasswordRequest`, `StoreUserRequest`, `UpdateUserRequest`).
- [x] **T009** Implementar Controllers (`LoginController`, `PasswordResetController`, `DashboardController`, `UserController`, `AuditLogController`) y rutas en `routes/web.php`.
- [x] **T010** Crear vistas Blade en español (`login`, `forgot-password`, `reset-password`, `dashboard`, `admin/users/*`, `admin/audit-logs/index`) y seeder inicial `InitialUsersSeeder`.

## Fase 4: Verificación y PR
- [x] **T011** Compilar assets (`npm run build`), verificar estilo Pint y tipos Larastan, actualizar `CLAUDE.md` y subir rama `002-usuarios-roles` para PR a `main`.

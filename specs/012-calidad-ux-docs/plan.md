# Plan Técnico 012: UX, Accesibilidad WCAG 2.2 AA, Datos Demo y Documentación

**Spec:** `specs/012-calidad-ux-docs/spec.md`
**Rama:** `012-calidad-ux-docs`
**Constitución:** `.specify/memory/constitution.md`

---

## 1. Aplicación de las Skills del Proyecto
- **`modern-web-guidance`:**
  - `guides/ui-components/dialog.md` (Regla 1): implementación de `<dialog id="confirm-dialog" aria-labelledby="confirm-dialog-title">` nativo abierto con `showModal()`, sin atributos redundantes `role="dialog"` / `aria-modal`, con `autofocus` en el botón seguro («Cancelar») y reglas `overscroll-behavior: contain` en `dialog:modal` y `dialog::backdrop`. Sustituye los atributos inline `onsubmit="return confirm(...)"` evitando roturas por comillas y riesgos de XSS en atributos.
  - `guides/accessibility/accessibility.md` y `accessible-error-announcement.md`: incorporación de `tabindex="-1"` en `<main id="contenido-principal">`, `aria-current="page"` en navegación activa, `<caption>` + contenedores `role="region"` con `tabindex="0"` en tablas anchas, asociación `aria-invalid` + `aria-describedby` en formularios y deshabilitación real (`@disabled`) de controles cuando el usuario no puede editar la fase (proyectos cerrados).
- **`pmbok-project-management`:**
  - Diseño realista del portafolio semilla (`DemoPortfolioSeeder`) cubriendo las 5 fases secuenciales del PMBOK 7.ª edición, los 3 enfoques de desarrollo (`Predictivo`, `Híbrido`, `Adaptativo`), la matriz Poder/Interés de interesados y las compuertas de aprobación trazables.
- **`senior-architect`:**
  - Elaboración de diagramas Mermaid de componentes/capas y topología Docker, más registro estructurado de decisiones de modelado documental en MongoDB 7 (`docs/arquitectura-y-datos.md`).

## 2. Componentes Técnicos a Implementar / Actualizar
1. **Localización (`lang/es/`):** `auth.php`, `passwords.php`, `pagination.php` y `validation.php` con nombres de atributos del dominio PMBOK en español.
2. **Integridad al editar proyectos:** restaurar `start_date` y `end_date` en `resources/views/projects/edit.blade.php` y preservar valores existentes en `App\Services\ProjectService::update()` cuando no se envíen en llamadas parciales.
3. **UX y Accesibilidad en vistas y JS:**
   - Modal `<dialog>` reutilizable en `layouts/app.blade.php` + controlador ligero de `form[data-confirm]` en `resources/js/app.js` + reglas CSS en `resources/css/app.css`.
   - Mejoras ARIA, tablas accesibles y confirmaciones en `admin/users/index.blade.php`, `admin/phase-templates/index.blade.php`, `admin/audit-logs/index.blade.php`, `projects/index.blade.php`, `projects/create.blade.php`, `projects/edit.blade.php`, `projects/show.blade.php` y `projects/initiation/show.blade.php`.
4. **Seeders de demostración (`database/seeders/`):**
   - `DatabaseSeeder.php` invocando `InitialUsersSeeder` y `DemoPortfolioSeeder`.
   - `DemoPortfolioSeeder.php` sembrando de forma idempotente 1 Superadmin, 3 Gerentes y 5 Proyectos en las 5 fases PMBOK 7 con actas, interesados y bitácora.
5. **Documentación (`README.md`, `docs/arquitectura-y-datos.md`, `docs/guia-uso-roles.md`, `CLAUDE.md`).**
6. **Pruebas TDD (`tests/Feature/DemoAndAccessibilityTest.php`):** validación integral de semillas, localización en español, preservación de fechas y atributos WCAG 2.2 AA.

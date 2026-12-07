# Tareas 012: Auditoría UX y Accesibilidad WCAG 2.2 AA, Datos Demo y Documentación

**Rama:** `012-calidad-ux-docs`
**Regla TDD:** Escribir pruebas automatizadas primero y mantener cobertura ≥ 80 %, Pint limpio y Larastan nivel 5 en 0 errores.

---

## Fase 1: Especificación y Diseño SDD
- [x] **T001** Crear rama `012-calidad-ux-docs` desde `main` y redactar `spec.md`, `plan.md`, `data-model.md` y `tasks.md`.

## Fase 2: Tests primero (TDD)
- [x] **T002** `[P]` Crear `tests/Feature/DemoAndAccessibilityTest.php` verificando `DatabaseSeeder` idempotente (1 Superadmin, 3 Gerentes, 5 Proyectos en las 5 fases PMBOK 7), mensajes `lang/es/`, preservación de fechas al editar proyecto y estructura WCAG 2.2 AA (`<dialog>` nativo, `tabindex="-1"`, sin `onsubmit` inline).

## Fase 3: Localización, UX (Nielsen) y Accesibilidad WCAG 2.2 AA
- [x] **T003** `[P]` Crear paquetes de idioma en `lang/es/{auth,passwords,pagination,validation}.php`.
- [x] **T004** Corregir preservación de `start_date` y `end_date` en `ProjectService::update()` y restaurar campos con atributos ARIA en `resources/views/projects/edit.blade.php`.
- [x] **T005** Incorporar diálogo modal nativo `<dialog id="confirm-dialog">` en `layouts/app.blade.php`, manejador `data-confirm` en `resources/js/app.js`, estilos `overscroll-behavior` en `resources/css/app.css` y homologar atributos WCAG 2.2 AA en las vistas Blade.

## Fase 4: Datos Semilla de Demostración
- [x] **T006** Implementar `Database\Seeders\DemoPortfolioSeeder` y `Database\Seeders\DatabaseSeeder` (1 Superadmin, 3 Gerentes y 5 Proyectos completos con actas, interesados y aprobaciones).

## Fase 5: Documentación Final y Entrega
- [x] **T007** `[P]` Crear `docs/arquitectura-y-datos.md`, `docs/guia-uso-roles.md` y actualizar `README.md` y `CLAUDE.md`.
- [x] **T008** Verificar cumplimiento de Pint, Larastan nivel 5 y cobertura de pruebas para entrega en Pull Request.

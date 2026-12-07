# Plan Técnico — Spec 008: Fase de Seguimiento y Control

## Arquitectura MVC
- **Enums**: `ChangeRequestStatus` (`solicitada`, `aprobada`, `rechazada`), `ChangeImpactArea` (`alcance`, `cronograma`, `costo`, `integral`).
- **Modelos MongoDB**: `EvmMeasurement` (`evm_measurements`), `ChangeRequest` (`change_requests`).
- **Servicio**:
  - `MonitoringService`: cálculo EVM (`PV`, `EV`, `AC`, `CV`, `SV`, `CPI`, `SPI`, `EAC`, `ETC`, `VAC`), gestión de mediciones EVM, flujo de solicitudes de cambio con versionado de línea base si existe, sincronización de `SEG-EVM` y `SEG-CAMBIOS` mediante `PhaseEngineService::setDeliverableState()`, y auditoría.
- **Form Requests**: `StoreEvmMeasurementRequest`, `StoreChangeRequestRequest`, `ReviewChangeRequestRequest`.
- **Controlador delgado (sin herencia de `Controller`)**: `ProjectMonitoringController` con autorización vía `ProjectPolicy`.
- **Vistas Blade (Tailwind CSS v4 + WCAG 2.2 AA)**:
  - `resources/views/projects/monitoring/show.blade.php`.
  - Enlace directo desde `resources/views/projects/show.blade.php`.
- **Pruebas TDD (Pest)**:
  - `tests/Unit/Services/MonitoringServiceTest.php`
  - `tests/Feature/Projects/ProjectMonitoringTest.php`

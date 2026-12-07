# Especificación 010: Cuadro de Mando Integral (CMI) Completo PMBOK 7

**Rama:** `010-cmi-completo`
**Iteración:** 3 (Cierre integral del sistema)
**Depende de:** `005-cmi-basico`, `006-fase-planificacion`, `007-fase-ejecucion`, `008-fase-monitoreo`, `009-fase-cierre`
**Responsable:** Líder del proyecto

---

## 1. Propósito y contexto PMBOK 7.ª edición
Con las 5 fases secuenciales del ciclo de vida operativas (`004` Inicio, `006` Planificación, `007` Ejecución, `008` Monitoreo y Control, `009` Cierre), el Cuadro de Mando Integral evoluciona desde el MVP (`005`) hacia un **CMI ejecutivo completo** alineado con el dominio de desempeño **Medición** y los principios de **Enfocarse en el valor**, **Pensamiento sistémico** y **Navegar la complejidad** del **PMBOK 7.ª edición**.

El CMI completo unifica en una sola vista de proyecto y de portafolio:
- Índices de **Valor Ganado (EVM)**: `CPI`, `SPI`, `BAC`, `PV`, `EV`, `AC`, `EAC`, `ETC`, `VAC` y **Curva S** interactiva.
- Consolidado operativo de **Planificación** (línea base, riesgos altos/críticos, matriz RACI), **Ejecución** (entregables aceptados, horas, costo real, impedimentos abiertos), **Monitoreo** (solicitudes de cambio pendientes/aprobadas e impacto presupuestario) y **Cierre** (estado de cierre formal y lecciones aprendidas).
- Cobertura de los **8 dominios de desempeño del PMBOK 7.ª edición**.
- **Filtros ejecutivos** en el portafolio (por fase, semáforo de salud y gerente) y **exportación CSV** (UTF-8 con BOM para Excel) tanto del portafolio como de cada proyecto.

## 2. Actores y control de acceso
- **Superadmin (Líder de la PMO):** acceso total al CMI consolidado del portafolio (`/portafolio/cmi`), a sus filtros, a la exportación CSV del portafolio (`/portafolio/cmi/exportar`) y al CMI / exportación CSV de cualquier proyecto.
- **Administrador (Gerente de proyecto):** acceso exclusivo al CMI (`/proyectos/{proyecto}/cmi`) y exportación CSV (`/proyectos/{proyecto}/cmi/exportar`) de sus proyectos asignados. Recibe `403 Forbidden` en `/portafolio/cmi`, `/portafolio/cmi/exportar` y en rutas de proyectos ajenos.

## 3. Historias de usuario y criterios de aceptación

### HU-028: CMI completo de proyecto con EVM, Curva S y 8 dominios PMBOK 7
- [x] Muestra la última medición EVM (`CPI`, `SPI`, `BAC`, `EV`, `AC`, `EAC`, `VAC`) y la gráfica de líneas **Curva S (PV, EV, AC)** con tabla espejo accesible.
- [x] Integra métricas operativas de las 5 fases (`004`, `006`, `007`, `008`, `009`) y accesos directos a cada módulo de fase.
- [x] Calcula y muestra el cumplimiento por los **8 dominios de desempeño del PMBOK 7.ª edición** con barras `<progress>` accesibles.
- [x] Incorpora alertas automáticas de semáforo por desviación EVM (`CPI`/`SPI < 0.80` → `Crítico`; `< 0.95` → `En atención`) manteniendo retrocompatibilidad con `005`.

### HU-029: CMI consolidado del portafolio con indicadores EVM y filtros
- [x] Presenta KPIs agregados del portafolio: `CPI` y `SPI` promedio, costo real acumulado, riesgos altos/críticos, impedimentos abiertos, cambios pendientes y lecciones aprendidas.
- [x] Permite filtrar la tabla general del portafolio por `fase`, `salud` y `gerente` con controles accesibles.

### HU-030: Exportación CSV ejecutiva de portafolio y proyecto
- [x] `GET /portafolio/cmi/exportar` (solo `Superadmin`) descarga `cmi-portafolio-pmbok.csv` en UTF-8 con BOM respetando los filtros activos.
- [x] `GET /proyectos/{proyecto}/cmi/exportar` (`Superadmin` o gerente asignado) descarga `cmi-proyecto-{codigo}.csv` con KPIs, serie EVM y desglose por fase.

## 4. Requisitos no funcionales
- Interfaz 100 % en español, responsive y conforme a **WCAG 2.2 AA**.
- 0 errores en Laravel Pint y Larastan nivel 5, cobertura ≥ 80 % en Pest y Quality Gate de SonarCloud en verde.

# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Estado del proyecto

Proyecto académico (UTPL) de gestión de proyectos de software basado en **PMBOK 7.ª edición** y desarrollado con **Spec-Driven Development (SDD)** usando GitHub Spec Kit.
- **Fase actual:** Specs `001-base-y-ci`, `002-usuarios-roles`, `003-portafolio-fases`, `004-fase-inicio` y `011-observabilidad` integradas en `main`. Spec `012-calidad-ux-docs` implementada en rama `012-calidad-ux-docs` (auditoría UX/Nielsen y WCAG 2.2 AA con `<dialog>` nativo accesible, localización `lang/es/`, seeders demostrativos con 1 Superadmin + 3 Gerentes + 5 Proyectos PMBOK 7 y documentación integral de arquitectura, datos y roles).
- Actualiza este archivo cada vez que se integre una spec a `main`.

## Organización del equipo (3 integrantes — Opción A)

- **Líder:** `001`, `002`, `003`, `004`, `011` (arranque y observabilidad) y `010` (CMI completo al final).
- **Compañero 1 (Fases PMBOK):** `006` → `007` → `008` → `009`.
- **Compañero 2 (CMI básico y UX/Entrega):** `005` y `012`.

### Flujo de trabajo obligatorio en Git
- Nunca hacer `push` directo a `main`. Cada spec se desarrolla en su propia rama (`NNN-nombre`, por ejemplo `001-base-y-ci`) y se integra mediante Pull Request.
- Cada spec sigue el ciclo SDD: `spec.md` → aclaraciones → `plan.md` → `tasks.md` → implementación con tests primero (TDD) → PR con Quality Gate en verde.

## Regla obligatoria de observabilidad (MCP Prometheus + Grafana)

A partir de que la spec **`011-observabilidad`** esté integrada en `main`, **antes de hacer `git push` o abrir/actualizar un Pull Request** al finalizar cualquier spec:
1. La IA DEBE levantar/verificar el entorno local (`docker compose up`) y ejecutar la prueba de carga corta.
2. La IA DEBE consultar **Prometheus y Grafana mediante el servidor MCP configurado** para revisar:
   - Latencia p95
   - Tasa de errores HTTP (4xx/5xx)
   - Peticiones por segundo (RPS)
   - Uso de memoria y alertas activas
3. La IA DEBE presentar un resumen claro en español sencillo al desarrollador indicando si los valores están en verde o si hay alertas.
4. Si existe alguna anomalía, error o degradación fuera de umbral, la IA DEBE investigar y corregir el problema **antes** de subir los cambios a GitHub.

## Marco de referencia: PMBOK 7.ª edición

Todos los entregables de gestión de proyectos siguen la **7.ª edición del PMBOK**: 12 principios, 8 dominios de desempeño (interesados, equipo, enfoque de desarrollo y ciclo de vida, planificación, trabajo del proyecto, entrega, medición, incertidumbre), modelos/métodos/artefactos y adaptación (tailoring). No estructurar el trabajo por los 49 procesos ni las 10 áreas de conocimiento de la 6.ª edición salvo petición expresa.

## Skills del proyecto

Las skills viven en `.claude/skills/` y se instalaron con el CLI `skills`; `skills-lock.json` fija el repositorio de origen, el commit y el hash de cada una. No edites a mano las carpetas de skills: reinstala o actualiza con el CLI.

```bash
# Instalar una skill para Claude Code en este proyecto
npx skills add <url-del-repo> --skill <nombre> -a claude-code -y
```

| Skill | Origen | Uso |
|---|---|---|
| `pmbok-project-management` | zzafergok/skills | Inicio, planificación, riesgos, cambios, seguimiento y cierre de proyectos |
| `senior-architect` | alirezarezvani/claude-skills | Decisiones de arquitectura, ADRs, diagramas Mermaid (incluye scripts Python en `scripts/`) |
| `modern-web-guidance` | GoogleChrome/modern-web-guidance | Buenas prácticas actuales de HTML/CSS/JS del lado del cliente |
| `chrome-extensions` | GoogleChrome/modern-web-guidance | Extensiones de Chrome con Manifest V3 |

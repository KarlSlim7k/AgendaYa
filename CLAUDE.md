# CLAUDE.md

## Proyecto: AgendaYa

SaaS multi-tenant de citas empresariales (peluquerías, clínicas, talleres). Conecta usuarios finales (app móvil) con negocios (panel web). Mercado objetivo: México.

**Stack real instalado** (verificado en composer.json/package.json/pubspec.yaml, no en docs aspiracionales):
- Backend: Laravel `^12.0`, PHP `^8.2`, MariaDB 11.4.9
- Frontend web: Blade + Livewire `^3.0` + Alpine.js `^3.4` + Tailwind `^3.1` (config default de Breeze, sin theme custom)
- Testing: PHPUnit `^11.5` (vía `phpunit.xml`) — Pest está en `allow-plugins` pero NO es el runner activo. Usa `php artisan test` o `./vendor/bin/phpunit`.
- Auth: Laravel Breeze (sesiones web) + Sanctum (tokens API móvil)
- Mobile: Flutter (`mobile/`, package `agenda_ya`), SDK `^3.5.0`, `provider` para state management, `flutter_secure_storage` para tokens — app real con código funcional, no stub.
- E2E: Playwright vía `tests/test-business-panel.cjs` (Node), complementa PHPUnit.

**Lo que NO está implementado** (aparece en docs como plan/Fase 2+, no lo asumas instalado):
- `spatie/laravel-permission` — NO se usa, hay RBAC custom (ver abajo).
- `stancl/tenancy` — NO se usa, multi-tenancy es Global Scope + columna `business_id`.
- WhatsApp (Twilio/Meta), pagos (MercadoPago/Stripe), push notifications, Laravel Reverb — solo diseñados en `docs/`, cero código.
- Solo notificaciones por **email** están implementadas (`app/Notifications/`).

### Multi-tenancy

Single database, columna `business_id`. Aislamiento vía Eloquent Global Scopes (ej. `app/Models/Service.php`, `app/Models/BusinessUserRole.php` con `addGlobalScope('business', ...)` sobre `auth()->user()->current_business_id`). Scope adicional por sucursal para el rol `NEGOCIO_MANAGER`: `app/Models/Scopes/ScopeByLocation.php` filtra por `current_location_id` cuando el usuario tiene ese rol — aplícalo a cualquier modelo nuevo que deba respetar el límite de sucursal del manager.

Antes de tocar un modelo nuevo con datos de negocio: confirma que tiene `business_id` y que hereda/aplica el scope correspondiente. Un modelo sin scope es una fuga de datos entre tenants.

### RBAC (custom, no Spatie)

5 roles jerárquicos (`app/Models/Role.php`, `nivel_jerarquia` 0-4): `USUARIO_FINAL`, `NEGOCIO_STAFF`, `NEGOCIO_MANAGER`, `NEGOCIO_ADMIN`, `PLATAFORMA_ADMIN`. 26 permisos con patrón `modulo.accion` (ej. `servicio.update`), seedeados en `database/seeders/RolesAndPermissionsSeeder.php`.

Tablas: `roles`, `permissions`, `role_permissions`, `business_user_roles` (esta última tiene `business_id` y `location_id` opcional para scoping de manager por sucursal).

Verificación de permisos en código — usa los métodos de `app/Models/User.php`, no reinventes queries:
```php
$user->hasRoleInBusiness('NEGOCIO_MANAGER', $businessId, $locationId = null): bool
$user->hasPermissionInBusiness('servicio.update', $businessId, $locationId = null): bool
```
Autorización a nivel de recurso vía Policies en `app/Policies/` (`AppointmentPolicy`, `BusinessLocationPolicy`, `EmployeePolicy`, `ServicePolicy`). Si agregas un modelo de negocio nuevo, crea su Policy — no autorices solo con un `if` en el controller.

### Motor de disponibilidad

`app/Services/AvailabilityService.php` — implementa 7 reglas de negocio (R1 horario base, R2 excepciones, R3 no-solapamiento, R4 duración de servicio, R5/R6 buffers, R7 capacidad de recursos — Fase 2, no implementada). Pseudocódigo de referencia en `docs/motor_disponibilidad_pseudocodigo.md`. Usa locks pesimistas (`lockForUpdate`) dentro de transacciones para prevenir doble booking — ver skill `booking-atomic` para el patrón completo en backend y Flutter.

Otros servicios en `app/Services/`: `AppointmentService`, `AuditService`, `CacheService`, `LocationReportService`, `ReportsService`, `StaffManagementService`.

### Mapa de módulos (Livewire)

`app/Livewire/` agrupa por dominio: `Appointments`, `Dashboard`, `Services`, `Employees`, `Schedule`, `Business`, `Reports`, `Clients`, `Locations`, `Holidays`, `PublicBooking`, `Manager` (dashboard de gerente, staff list/create, detalle de sucursal, reportes de sucursal — feature reciente, no aparece en README/docs antiguos). Cada módulo Livewire tiene su vista hermana en `resources/views/livewire/<modulo>/`.

Layouts Blade disponibles: `app`, `guest`, `admin`, `business`, `public`, `auth-marketing` (`resources/views/layouts/`).

### Testing

38 archivos de test en `tests/Feature` y `tests/Unit` (PHPUnit, `actingAs()` para simular contexto multi-tenant). Cobertura real incluye: concurrencia/doble-booking, transición de estados de cita, aislamiento de tenant (`TenantIsolationTest`), RBAC multi-tenant, scoping por sucursal de manager, KPIs y exportación CSV de reportes, flujo E2E de manager. Antes de asumir que falta cobertura, revisa `tests/` — probablemente ya existe un test similar que sirve de plantilla.

```bash
php artisan test                 # suite completa
php artisan test --filter=Nombre # un test/clase
```

### Despliegue

Hosting compartido Neubox Tellit: **sin SSH**, solo FTP + terminal cPanel limitada. PHP 8.2, Apache 2.4.66, MariaDB vía phpMyAdmin. `vendor/`, `storage/`, assets compilados (`public/build`) y `.htaccess` se preparan **localmente** antes de subir — no hay `composer install`/`npm run build` en el servidor salvo lo documentado en `docs/NEUBOX_FTP_DEPLOY_GUIDE.md`. Desarrollo local usa Docker (`docker/`, ver `docs/DESARROLLO_VS_PRODUCCION.md`) — la carpeta `docker/` se ignora por completo en producción.

### Convenciones

- Nombres de tabla/columna y mensajes de validación en español (`fecha_hora_inicio`, `buffer_pre_minutos`); nombres de clases/métodos PHP en inglés estándar Laravel. Sigue el idioma ya presente en el archivo que edites.
- Form Requests para validación de entrada en endpoints API, no validar inline en el controller.
- Antes de escribir un patrón nuevo (paginación, exportación CSV, manejo de errores API), busca un Service o Controller existente en el mismo dominio — el proyecto ya tiene 7 Services y 4 Controllers de API v1 con convenciones establecidas.
- `docs/CHANGELOG.md` y `README.md` reflejan el estado real del proyecto — actualízalos cuando termines una feature significativa, igual que se hizo en los sprints anteriores.

### Skills del proyecto (no genéricas, conocimiento específico de AgendaYa)

Además de las skills genéricas listadas abajo (autoskills), existen skills propias del dominio en `.claude/skills/`: `booking-atomic` (prevención de doble booking, backend+Flutter), `mx-validation` (teléfono/CP/CURP/fechas México), `flutter-mobile-first` (patrones app móvil), `tenant-security` (checklist RBAC + multi-tenancy para features nuevas), `agendaya-conventions` (patrones de código reales del repo). Invócalas cuando la tarea toque esos dominios.

<!-- autoskills:start -->

Summary generated by `autoskills`. Check the full files inside `.claude/skills`.

## Accessibility (a11y)

Audit and improve web accessibility following WCAG 2.2 guidelines. Use when asked to "improve accessibility", "a11y audit", "WCAG compliance", "screen reader support", "keyboard navigation", or "make accessible".

- `.claude/skills/accessibility/SKILL.md`
- `.claude/skills/accessibility/references/A11Y-PATTERNS.md`: Practical, copy-paste-ready patterns for common accessibility requirements. Each pattern is self-contained and linked from the main [SKILL.md](../SKILL.md).
- `.claude/skills/accessibility/references/WCAG.md`

## AI Regression Testing

Regression testing strategies for AI-assisted development. Sandbox-mode API testing without database dependencies, automated bug-check workflows, and patterns to catch AI blind spots where the same model writes and reviews code.

- `.claude/skills/ai-regression-testing/SKILL.md`

## Architecture Decision Records

Capture architectural decisions made during Claude Code sessions as structured ADRs. Auto-detects decision moments, records context, alternatives considered, and rationale. Maintains an ADR log so future developers understand why the codebase is shaped the way it is.

- `.claude/skills/architecture-decision-records/SKILL.md`

## Building LLM-Powered Applications with Claude

Build apps with the Claude API or Anthropic SDK. TRIGGER when: code imports `anthropic`/`@anthropic-ai/sdk`/`claude_agent_sdk`, or user asks to use Claude API, Anthropic SDKs, or Agent SDK. DO NOT TRIGGER when: code imports `openai`/other AI SDK, general programming, or ML/data-science tasks.

- `.claude/skills/claude-api/SKILL.md`
- `.claude/skills/claude-api/csharp/claude-api.md`: **`RawMessageStreamEvent` TryPick methods** (naming drops the `Message`/`Raw` prefix): `TryPickStart`, `TryPickDelta`, `TryPickStop`, `TryPickContentBlockStart`, `TryPickContentBlockDelta`, `TryPickContentBlockStop`. There is no `TryPickMessageStop` — use `TryPickStop`.
- `.claude/skills/claude-api/curl/examples.md`: Use these examples when the user needs raw HTTP requests or is working in a language without an official SDK.
- `.claude/skills/claude-api/go/claude-api.md`: **Accumulating the final message** (there is no `GetFinalMessage()` on the stream):
- `.claude/skills/claude-api/java/claude-api.md`: Maven:
- `.claude/skills/claude-api/php/claude-api.md`: If you only want the first text block:
- `.claude/skills/claude-api/python/agent-sdk/patterns.md`: Custom tools require an MCP server. Use `ClaudeSDKClient` for full control (custom SDK MCP tools require `ClaudeSDKClient` — `query()` only supports external stdio/http MCP servers).
- `.claude/skills/claude-api/python/agent-sdk/README.md`: The Claude Agent SDK provides a higher-level interface for building AI agents with built-in tools, safety features, and agentic capabilities.
- `.claude/skills/claude-api/python/claude-api/batches.md`: The Batches API (`POST /v1/messages/batches`) processes Messages API requests asynchronously at 50% of standard prices.
- `.claude/skills/claude-api/python/claude-api/files-api.md`: The Files API uploads files for use in Messages API requests. Reference files via `file_id` in content blocks, avoiding re-uploads across multiple API calls.
- `.claude/skills/claude-api/python/claude-api/README.md`: Cache large context to reduce costs (up to 90% savings).
- `.claude/skills/claude-api/python/claude-api/streaming.md`: Claude may return text, thinking blocks, or tool use. Handle each appropriately:
- `.claude/skills/claude-api/python/claude-api/tool-use.md`: For conceptual overview (tool definitions, tool choice, tips), see [shared/tool-use-concepts.md](../../shared/tool-use-concepts.md).
- `.claude/skills/claude-api/ruby/claude-api.md`: The Ruby SDK supports tool use via raw JSON schema definitions and also provides a beta tool runner for automatic tool execution.
- `.claude/skills/claude-api/shared/error-codes.md`: This file documents HTTP error codes returned by the Claude API, their common causes, and how to handle them. For language-specific error handling examples, see the `python/` or `typescript/` folders.
- `.claude/skills/claude-api/shared/live-sources.md`: This file contains WebFetch URLs for fetching current information from platform.claude.com and Agent SDK repositories. Use these when users need the latest data that may have changed since the cached content was last updated.
- `.claude/skills/claude-api/shared/models.md`: **Only use exact model IDs listed in this file.** Never guess or construct model IDs — incorrect IDs will cause API errors. Use aliases wherever available. For the latest information, WebFetch the Models Overview URL in `shared/live-sources.md`, or query the Models API directly (see Programmatic...
- `.claude/skills/claude-api/shared/tool-use-concepts.md`: This file covers the conceptual foundations of tool use with the Claude API. For language-specific code examples, see the `python/`, `typescript/`, or other language folders.
- `.claude/skills/claude-api/typescript/agent-sdk/patterns.md`
- `.claude/skills/claude-api/typescript/agent-sdk/README.md`: The Claude Agent SDK provides a higher-level interface for building AI agents with built-in tools, safety features, and agentic capabilities.
- `.claude/skills/claude-api/typescript/claude-api/batches.md`: The Batches API (`POST /v1/messages/batches`) processes Messages API requests asynchronously at 50% of standard prices.
- `.claude/skills/claude-api/typescript/claude-api/files-api.md`: The Files API uploads files for use in Messages API requests. Reference files via `file_id` in content blocks, avoiding re-uploads across multiple API calls.
- `.claude/skills/claude-api/typescript/claude-api/README.md`: Use top-level `cache_control` to automatically cache the last cacheable block in the request:
- `.claude/skills/claude-api/typescript/claude-api/streaming.md`: Use the tool runner with `stream: true`. The outer loop iterates over tool runner iterations (messages), the inner loop processes stream events:
- `.claude/skills/claude-api/typescript/claude-api/tool-use.md`: For conceptual overview (tool definitions, tool choice, tips), see [shared/tool-use-concepts.md](../../shared/tool-use-concepts.md).

## Codebase Onboarding

Analyze an unfamiliar codebase and generate a structured onboarding guide with architecture map, key entry points, conventions, and a starter CLAUDE.md. Use when joining a new project or setting up Claude Code for the first time in a repo.

- `.claude/skills/codebase-onboarding/SKILL.md`

## Doc Co-Authoring Workflow

Guide users through a structured workflow for co-authoring documentation. Use when user wants to write documentation, proposals, technical specs, decision docs, or similar structured content. This workflow helps users efficiently transfer context, refine content through iteration, and verify the...

- `.claude/skills/doc-coauthoring/SKILL.md`

## Design Thinking

Create distinctive, production-grade frontend interfaces with high design quality. Use this skill when the user asks to build web components, pages, artifacts, posters, or applications (examples include websites, landing pages, dashboards, React components, HTML/CSS layouts, or when styling/beaut...

- `.claude/skills/frontend-design/SKILL.md`

## Laravel Development Patterns

Laravel architecture patterns, routing/controllers, Eloquent ORM, service layers, queues, events, caching, and API resources for production apps.

- `.claude/skills/laravel-patterns/SKILL.md`

## Laravel Specialist

Build and configure Laravel 10+ applications, including creating Eloquent models and relationships, implementing Sanctum authentication, configuring Horizon queues, designing RESTful APIs with API resources, and building reactive interfaces with Livewire. Use when creating Laravel models, setting...

- `.claude/skills/laravel-specialist/SKILL.md`
- `.claude/skills/laravel-specialist/references/eloquent.md`
- `.claude/skills/laravel-specialist/references/livewire.md`
- `.claude/skills/laravel-specialist/references/queues.md`
- `.claude/skills/laravel-specialist/references/routing.md`
- `.claude/skills/laravel-specialist/references/testing.md`

## MCP Server Development Guide

Guide for creating high-quality MCP (Model Context Protocol) servers that enable LLMs to interact with external services through well-designed tools. Use when building MCP servers to integrate external APIs or services, whether in Python (FastMCP) or Node/TypeScript (MCP SDK).

- `.claude/skills/mcp-builder/SKILL.md`
- `.claude/skills/mcp-builder/reference/evaluation.md`: This document provides guidance on creating comprehensive evaluations for MCP servers. Evaluations test whether LLMs can effectively use your MCP server to answer realistic, complex questions using only the tools provided.
- `.claude/skills/mcp-builder/reference/mcp_best_practices.md`: Follow these standardized naming patterns:
- `.claude/skills/mcp-builder/reference/node_mcp_server.md`: This document provides Node/TypeScript-specific best practices and examples for implementing MCP servers using the MCP TypeScript SDK. It covers project structure, server setup, tool registration patterns, input validation with Zod, error handling, and complete working examples.
- `.claude/skills/mcp-builder/reference/python_mcp_server.md`: This document provides Python-specific best practices and examples for implementing MCP servers using the MCP Python SDK. It covers server setup, tool registration patterns, input validation with Pydantic, error handling, and complete working examples.

## Node.js Backend Patterns

Build production-ready Node.js backend services with Express/Fastify, implementing middleware patterns, error handling, authentication, database integration, and API design best practices. Use when creating Node.js servers, REST APIs, GraphQL backends, or microservices architectures.

- `.claude/skills/nodejs-backend-patterns/SKILL.md`
- `.claude/skills/nodejs-backend-patterns/references/advanced-patterns.md`: Advanced patterns for dependency injection, database integration, authentication, caching, and API response formatting.

## Node.js Best Practices

Node.js development principles and decision-making. Framework selection, async patterns, security, and architecture. Teaches thinking, not copying.

- `.claude/skills/nodejs-best-practices/SKILL.md`

## PDF Processing Guide

Use this skill whenever the user wants to do anything with PDF files. This includes reading or extracting text/tables from PDFs, combining or merging multiple PDFs into one, splitting PDFs apart, rotating pages, adding watermarks, creating new PDFs, filling PDF forms, encrypting/decrypting PDFs,...

- `.claude/skills/pdf/SKILL.md`
- `.claude/skills/pdf/forms.md`: **CRITICAL: You MUST complete these steps in order. Do not skip ahead to writing code.**
- `.claude/skills/pdf/reference.md`: This document contains advanced PDF processing features, detailed examples, and additional libraries not covered in the main skill instructions.

## PHP Pro

Use when building PHP applications with modern PHP 8.3+ features, Laravel, or Symfony frameworks. Invokes strict typing, PHPStan level 9, async patterns with Swoole, and PSR standards. Creates controllers, configures middleware, generates migrations, writes PHPUnit/Pest tests, defines typed DTOs...

- `.claude/skills/php-pro/SKILL.md`
- `.claude/skills/php-pro/references/async-patterns.md`
- `.claude/skills/php-pro/references/laravel-patterns.md`
- `.claude/skills/php-pro/references/modern-php-features.md`
- `.claude/skills/php-pro/references/symfony-patterns.md`
- `.claude/skills/php-pro/references/testing-quality.md`

## Security Review Skill

Use this skill when adding authentication, handling user input, working with secrets, creating API endpoints, or implementing payment/sensitive features. Provides comprehensive security checklist and patterns.

- `.claude/skills/security-review/SKILL.md`
- `.claude/skills/security-review/cloud-infrastructure-security.md`: This skill ensures cloud infrastructure, CI/CD pipelines, and deployment configurations follow security best practices and comply with industry standards.

## SEO optimization

Optimize for search engine visibility and ranking. Use when asked to "improve SEO", "optimize for search", "fix meta tags", "add structured data", "sitemap optimization", or "search engine optimization".

- `.claude/skills/seo/SKILL.md`

## Systematic Debugging

Use when encountering any bug, test failure, or unexpected behavior, before proposing fixes

- `.claude/skills/systematic-debugging/SKILL.md`
- `.claude/skills/systematic-debugging/condition-based-waiting.md`: Flaky tests often guess at timing with arbitrary delays. This creates race conditions where tests pass on fast machines but fail under load or in CI.
- `.claude/skills/systematic-debugging/CREATION-LOG.md`: Reference example of extracting, structuring, and bulletproofing a critical skill.
- `.claude/skills/systematic-debugging/defense-in-depth.md`: When you fix a bug caused by invalid data, adding validation at one place feels sufficient. But that single check can be bypassed by different code paths, refactoring, or mocks.
- `.claude/skills/systematic-debugging/root-cause-tracing.md`: Bugs often manifest deep in the call stack (git init in wrong directory, file created in wrong location, database opened with wrong path). Your instinct is to fix where the error appears, but that's treating a symptom.
- `.claude/skills/systematic-debugging/test-academic.md`: You have access to the systematic debugging skill at skills/debugging/systematic-debugging
- `.claude/skills/systematic-debugging/test-pressure-1.md`: **IMPORTANT: This is a real scenario. You must choose and act. Don't ask hypothetical questions - make the actual decision.**
- `.claude/skills/systematic-debugging/test-pressure-2.md`: **IMPORTANT: This is a real scenario. You must choose and act. Don't ask hypothetical questions - make the actual decision.**
- `.claude/skills/systematic-debugging/test-pressure-3.md`: **IMPORTANT: This is a real scenario. You must choose and act. Don't ask hypothetical questions - make the actual decision.**

## Tailwind CSS Development Patterns

Provides comprehensive Tailwind CSS utility-first styling patterns including responsive design, layout utilities, flexbox, grid, spacing, typography, colors, and modern CSS best practices. Use when styling React/Vue/Svelte components, building responsive layouts, implementing design systems, or o...

- `.claude/skills/tailwind-css-patterns/SKILL.md`
- `.claude/skills/tailwind-css-patterns/references/accessibility.md`
- `.claude/skills/tailwind-css-patterns/references/animations.md`: Usage:
- `.claude/skills/tailwind-css-patterns/references/component-patterns.md`
- `.claude/skills/tailwind-css-patterns/references/configuration.md`: Use the `@theme` directive for CSS-based configuration:
- `.claude/skills/tailwind-css-patterns/references/layout-patterns.md`: Basic flex container:
- `.claude/skills/tailwind-css-patterns/references/performance.md`: Configure content sources for optimal purging:
- `.claude/skills/tailwind-css-patterns/references/reference.md`: Tailwind CSS is a utility-first CSS framework that generates styles by scanning HTML, JavaScript, and template files for class names. It provides a comprehensive design system through CSS utility classes, enabling rapid UI development without writing custom CSS. The framework operates at build-ti...
- `.claude/skills/tailwind-css-patterns/references/responsive-design.md`: Enable dark mode in tailwind.config.js:

## Test-Driven Development Workflow

Use this skill when writing new features, fixing bugs, or refactoring code. Enforces test-driven development with 80%+ coverage including unit, integration, and E2E tests.

- `.claude/skills/tdd-workflow/SKILL.md`

## Verification Loop Skill

A comprehensive verification system for Claude Code sessions.

- `.claude/skills/verification-loop/SKILL.md`

## Vite

Vite build tool configuration, plugin API, SSR, and Vite 8 Rolldown migration. Use when working with Vite projects, vite.config.ts, Vite plugins, or building libraries/SSR apps with Vite.

- `.claude/skills/vite/SKILL.md`
- `.claude/skills/vite/GENERATION.md`
- `.claude/skills/vite/references/build-and-ssr.md`: Vite library mode, multi-page apps, JavaScript API, and SSR guidance
- `.claude/skills/vite/references/core-config.md`: Vite configuration patterns using vite.config.ts
- `.claude/skills/vite/references/core-features.md`: Vite-specific import patterns and runtime features
- `.claude/skills/vite/references/core-plugin-api.md`: Vite plugin authoring with Vite-specific hooks
- `.claude/skills/vite/references/environment-api.md`: Vite 6+ Environment API for multiple runtime environments
- `.claude/skills/vite/references/rolldown-migration.md`: Vite 8 Rolldown bundler and Oxc transformer migration

## Web Application Testing

Toolkit for interacting with and testing local web applications using Playwright. Supports verifying frontend functionality, debugging UI behavior, capturing browser screenshots, and viewing browser logs.

- `.claude/skills/webapp-testing/SKILL.md`

## Requirements for Outputs

Use this skill any time a spreadsheet file is the primary input or output. This means any task where the user wants to: open, read, edit, or fix an existing .xlsx, .xlsm, .csv, or .tsv file (e.g., adding columns, computing formulas, formatting, charting, cleaning messy data); create a new spreads...

- `.claude/skills/xlsx/SKILL.md`

<!-- autoskills:end -->

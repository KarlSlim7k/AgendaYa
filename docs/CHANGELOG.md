# Changelog - AgendaYa

Todos los cambios importantes del proyecto se documentan en este archivo.

El formato está basado en [Keep a Changelog](https://keepachangelog.com/es/1.0.0/),
y este proyecto adhiere a [Versionamiento Semántico](https://semver.org/lang/es/).

---

## [Beta Cerrada — Pulido UX + API] - 2026-06-20

> Cierre de los pendientes de UX/pulido tras el hardening de seguridad.

### ✨ Agregado
- **Ordenamiento en listings API** — `sort_by` / `sort_order` (lista blanca de columnas, anti-inyección) en `GET /services`, `/employees`, `/locations` vía trait `Api\Concerns\SortsQuery`.
- **`PUT /api/v1/exceptions/{exception}`** — Editar excepciones de horario (antes solo crear/borrar). `UpdateScheduleExceptionRequest` + RBAC `sucursal.update`.
- **Subida de imágenes** — `POST /uploads/business-logo` y `POST /uploads/employee-avatar/{employee}` (disco público, jpg/png/webp ≤2 MB, borra el archivo anterior si era local). Reemplaza el flujo de solo-URL-texto para logos y avatares.
- **`docs/API_REFERENCE.md`** — Referencia completa de la API v1 (auth, RBAC, formato de errores, todos los grupos de endpoints) para la beta.

### 🐛 Corregido
- **Tests flaky por fecha** — `AvailabilityPageTest::day_endpoint...` y `EndToEndUserFlowTest::test_full_discovery...` usaban `Carbon::tomorrow()` y fallaban los sábados (mañana=domingo, sin horario). Ahora usan un día hábil determinista (`next(MONDAY)`).

### ✅ Verificado (ya existía, audit desactualizado)
- Empty states y modales de confirmación de borrado en los paneles Livewire de servicios/empleados ya estaban implementados, incluyendo guard de citas futuras y verificación de tenant en `ServicesList::delete` / `EmployeesList::delete`.

### 🧪 Tests
- Nuevos: `UploadApiTest` (4), sort en `ServiceApiTest` (2), update de excepción en `ScheduleApiTest` (1).
- **Suite: 486 tests verdes, 0 fallos.**

---

## [Hardening Beta Cerrada — Seguridad + CRUD + Verificación] - 2026-06-20

> Endurecimiento previo a beta cerrada: RBAC real en la API, CRUD de negocio/sucursal, verificación de correo y varios fixes de robustez.

### 🔒 Seguridad
- **RBAC real en la API** — `AppServiceProvider` ya no define los Gates de permisos como `fn => true`. Cada permiso (`servicio.*`, `empleado.*`, `sucursal.*`, `cita.*`, etc.) se valida contra `business_user_roles` del negocio activo vía `User::hasPermissionInBusiness`, con verificación de pertenencia al tenant cuando se pasa el recurso. **Antes, cualquier usuario autenticado podía crear/editar/borrar recursos de cualquier negocio.**
- **6 Form Requests con `authorize()` stub** (`StoreServiceRequest`, `UpdateServiceRequest`, `StoreEmployeeRequest`, `UpdateEmployeeRequest`, `StoreScheduleTemplateRequest`, `StoreScheduleExceptionRequest`) — ahora hacen `->can('permiso')` real en vez de `return true`.
- **`ScheduleController`** — descomentados los `$this->authorize('sucursal.read|update')` en index/update/destroy de templates y excepciones.
- **Verificación de correo real** — `AuthController::register` ya no auto-verifica (`email_verified_at = now()` eliminado); ahora envía notificación de verificación. Nuevos endpoints: `GET /auth/email/verify/{id}/{hash}` (firmado) y `POST /auth/email/verification-notification` (reenvío, throttled). Reservar una cita requiere correo verificado (`EMAIL_NOT_VERIFIED`, 403).

### ✨ Agregado
- **CRUD API de Negocio** — `POST/GET/PUT/DELETE /api/v1/business` (controlador `Api\V1\BusinessController`). `POST` es onboarding: crea el negocio en estado `pending` y asigna al usuario como `NEGOCIO_ADMIN` (`BusinessService::createForOwner`). `estado` de aprobación no es editable por el negocio. Autorización vía `BusinessPolicy`.
- **CRUD API de Sucursal** — `apiResource('locations')` (controlador `Api\V1\LocationController`, `LocationResource`). Respeta Global Scope por negocio y `BusinessLocationPolicy` (admin del negocio o manager de su sucursal). Validación de CP de 5 dígitos, zona horaria, lat/long.
- **`AppointmentController::bulkCancel` / `bulkConfirm`** — Implementados los métodos que solo existían como rutas (antes 500). Saltan citas de otro tenant o con transición inválida; reportan `procesadas`/`omitidas`.
- **`config/cors.php`** — Configuración CORS para la API (orígenes vía `CORS_ALLOWED_ORIGINS`).

### 🐛 Corregido
- **`EmployeeController::destroy`** — Bloquea (422 `EMPLOYEE_HAS_FUTURE_APPOINTMENTS`) la baja de empleados con citas futuras activas, evitando referencias huérfanas.
- **Manejo de excepciones API** — `bootstrap/app.php` fuerza respuestas JSON para todo `api/*` (sin depender del header `Accept`) y mapea `ModelNotFoundException` a 404 JSON limpio en vez de stack trace.

### 🧪 Tests
- Nuevos: `BusinessLocationCrudTest`, `EmailVerificationApiTest`, denegación RBAC en `ServiceApiTest`, bulk + booking-gate en `AppointmentRBACTest`, guard de empleado en `EmployeeApiTest`.
- Corregido `CompleteBusinessFlowTest` para seedear permisos reales (dependía del Gate permisivo).
- **Suite: 477 tests verdes.** (2 fallos pre-existentes en `AvailabilityPageTest`/`EndToEndUserFlowTest` por dependencia de fecha — asumen slots "mañana" con horarios Lun–Sáb, fallan los sábados; no relacionados con estos cambios.)

---

## [Reportes — Fixes] - 2026-06-19

> Correcciones en el sistema de reportes: export API roto, XLSX placeholder eliminado, duplicación de servicios resuelta.

### 🐛 Corregido
- **`ReportsController::exportAppointments`** — Ruta `GET /api/v1/business/export/appointments` ahora retorna CSV correctamente (antes 500 error por método faltante). Soporta filtros por fecha, servicio, empleado, estado.
- **`EmployeeController::exportEmployees`** — Ruta `GET /api/v1/business/export/employees` ahora retorna CSV de empleados (antes 500 error). Columnas: ID, Nombre, Email, Teléfono, Estado, Servicios.
- **`LocationReportsController::exportAppointments`** — Eliminado `?formato=xlsx` que siempre generaba CSV (xlsx nunca fue implementado). Ahora siempre CSV.

### ♻️ Refactor
- **Duplicación ReportsService/LocationReportService resuelta** — 8 métodos de métricas por sucursal ahora viven en `LocationReportService` como fuente única de verdad. `ReportsService` inyecta `LocationReportService` y delega. Se eliminan ~300 líneas de lógica duplicada.
- **`ReportsService::resolveBusiness()`** — Extractor para evitar duplicación de validación de negocio activo.

### 🧪 Tests
- **ManagerFlowTest** — Corregido test `manager_can_export_reports` para usar `$this->get()` + `assertStatus(200)` en vez de `getJson()` + workaround (StreamedResponse no tiene `status()`).
- **Suite completa: 462 tests, 0 fallos.**

---

## [PLATAFORMA_ADMIN — Superadmin de Plataforma] - 2026-06-19

> Módulo de mejora del panel superadmin existente (10 tabs). Agrega configuración Livewire, gestión de administradores de plataforma, atajos de teclado y tests.

### ✨ Agregado

#### Backend (3 Livewire components nuevos)
- **`Platform/PlatformSettings`** — Convierte los 5 toggles Alpine.js de configuración a Livewire con guardado instantáneo vía `toggle()` y `save()`. Persistencia con `PlatformSetting::updateOrCreate()`. Layout admin con breadcrumbs.
- **`Platform/PlatformAdminList`** — Lista de administradores de plataforma con search por nombre/email, avatar con iniciales, fecha de creación, botón "Remover" con confirmación, protección auto-removal. Join via `platform_admins.email = users.email`.
- **`Platform/PlatformAdminCreate`** — Formulario con nombre, email, contraseña y confirmación. Validación completa (required, email unique, password min:8, confirmación match). Crea User + inserta en `platform_admins` en transacción.

#### Frontend (3 vistas nuevas)
- `livewire/platform/platform-settings.blade.php` — Toggles reactivos con wire:click, wire:loading, breadcrumbs
- `livewire/platform/platform-admin-list.blade.php` — Tabla responsive con search, remove button, empty state
- `livewire/platform/platform-admin-create.blade.php` — Formulario con validación inline

#### Rutas (3 nuevas, bajo `admin.platform.*`)
- `GET /admin/platform/settings` → PlatformSettings
- `GET /admin/platform/admins` → PlatformAdminList
- `GET /admin/platform/admins/create` → PlatformAdminCreate

#### Admin Layout (mejoras)
- **Livewire habilitado** — `@livewireStyles` + `@livewireScripts` añadidos
- **Keyboard shortcuts** — Alt+D/N/U/C/A/R/F/H/J/L para cada sección del panel. Panel de ayuda visual con botón en sidebar
- **`{{ $slot }}` soporte** — Livewire components pueden renderizar en admin layout
- **Breadcrumbs dinámicos** — 3 niveles vía layout data (`$breadcrumbs`, `$sectionLabel`, `$title`)
- **Sidebar** — Nuevo link "Administradores" en sección Plataforma

#### Tests (15 nuevos)
- `Platform/PlatformSettingsTest` (6 tests) — view, auth required, toggle email, toggle whatsapp, save all settings, RBAC (403)
- `Platform/PlatformAdminManagementTest` (9 tests) — list view, shows current admin, auth required, RBAC, create page, create admin, validation required, password confirm, email unique

### Suite completa
- **445 tests** pasando (430 → +15), **17 fallos pre-existentes**, 0 regresiones.

---

## [NEGOCIO_ADMIN — Administrador del Negocio] - 2026-06-19

> Módulo completo del rol NEGOCIO_ADMIN (tenant admin). Panel de administración con gestión multi-sucursal de staff/roles, dashboard business-wide, configuración del negocio (reglas de reserva, cancelaciones, marca).

### ✨ Agregado

#### Backend (4 Livewire components nuevos + Service extendido)
- **`Admin/AdminDashboard`** — KPIs business-wide (citas, ingresos, ocupación, clientes), tendencias, top servicios, rendimiento empleados (agregado multi-location), citas de hoy, resumen por sucursal, period selector
- **`Admin/AdminStaffList`** — Lista multi-sucursal con search por nombre/email, role dropdown inline (STAFF/FINAL/MANAGER), remove con confirm, location badge
- **`Admin/AdminStaffCreate`** — Form con ubicación y role selector, validación complete, redirect a staff list
- **`Admin/AdminBusinessSettings`** — 3 tabs: Booking Rules, Cancellation Policies, Branding, preview de colores en vivo, persistencia en `businesses.meta` JSON
- **`StaffManagementService`** — Nuevos métodos `getAvailableRolesForAdmin()`, params `$roleName`, `$isAdmin` en métodos existentes

#### Frontend (4 vistas nuevas)
- `livewire/admin/admin-dashboard.blade.php` — Dashboard con KPIs, charts, lista citas del día
- `livewire/admin/admin-staff-list.blade.php` — Staff list con tabla responsive, role dropdown, remove
- `livewire/admin/admin-staff-create.blade.php` — Formulario con selectores de ubicación y rol
- `livewire/admin/admin-business-settings.blade.php` — Settings con selectores, sliders, toggles, color pickers

#### Rutas (4 nuevas, bajo `business.admin.*`)
- `GET /business/admin/dashboard` → AdminDashboard
- `GET /business/admin/staff` → AdminStaffList
- `GET /business/admin/staff/create` → AdminStaffCreate
- `GET /business/admin/settings` → AdminBusinessSettings

#### Sidebar + Layout
- Nueva sección "Administración" para NEGOCIO_ADMIN con Dashboard, Staff Management, Configuración
- Mantiene secciones Principal (Panel General, Citas, Clientes, Servicios, Empleados) y Gestión
- Breadcrumbs para 4 rutas admin
- Atajos teclado: Alt+U (Staff Management), Alt+O (Configuración)
- Ayuda visual de shortcuts actualizada para admin

#### Tests (24 nuevos)
- `Admin/RBACAdminTest` (7 tests) — acceso admin, 403 para STAFF/MANAGER/FINAL, auth required
- `Admin/AdminStaffManagementTest` (9 tests) — roles disponibles, create staff/manager, cross-location, update role, remove, self-removal, reuse existing user
- `Admin/AdminDashboardTest` (5 tests) — view, KPIs, today appointments, RBAC
- `Admin/AdminBusinessSettingsTest` (5 tests) — view, tabs, RBAC, persist meta, defaults

### Suite completa
- **430 tests** pasando (406 → +24), **17 fallos pre-existentes**, 0 regresiones.

---

## [NEGOCIO_STAFF — Staff/Empleado] - 2026-06-19

> Módulo completo del rol NEGOCIO_STAFF (empleado del negocio). Dashboard personal con KPIs, toggle de disponibilidad, mis citas con acciones inline, perfil con estadísticas y servicios asignados.

### ✨ Agregado

#### Backend (3 Livewire components nuevos)
- `Staff/StaffDashboard` — KPIs personales, citas del día con botones inline (confirmar/completar/cancelar/no-show), toggle estado empleado (disponible/no_disponible/vacaciones), notificaciones contextuales
- `Staff/StaffAppointments` — Tabs (Hoy/Próximas/Pendientes/Pasadas/Canceladas), búsqueda por cliente/servicio, paginación, modal detalle, acciones inline, filtro estricto por employee_id
- `Staff/StaffProfile` — Header con datos del empleado, toggle de estado, stats grid (hoy/semana/mes/total), servicios asignados vía pivot employee_services, últimas citas completadas

#### Frontend (3 vistas nuevas)
- `livewire/staff/staff-dashboard.blade.php` — Dashboard personal con KPIs y acciones
- `livewire/staff/staff-appointments.blade.php` — Mis Citas con tabs, búsqueda, modales
- `livewire/staff/staff-profile.blade.php` — Perfil con stats y servicios asignados

#### Rutas (3 nuevas)
- `GET /business/staff/dashboard` → StaffDashboard (nombre: `business.staff.dashboard`)
- `GET /business/staff/appointments` → StaffAppointments (nombre: `business.staff.appointments`)
- `GET /business/staff/profile` → StaffProfile (nombre: `business.staff.profile`)

#### Sidebar
- Sidebar simplificado para staff con enlaces a Dashboard, Mis Citas, Mi Perfil, Clientes, Calendario y Horarios
- Breadcrumbs actualizados para staff routes
- Atajos de teclado adaptados al rol

#### Tests (22 nuevos)
- `StaffDashboardTest` (7 tests) — greeting, KPIs, status toggle, auth, 403
- `StaffAppointmentsTest` (7 tests) — load, employee isolation, tabs, status badges, auth, 403
- `StaffProfileTest` (8 tests) — load, name, role, stats, toggle, no-employee, auth, 403

### 🐛 Arreglado
- **`loadServices` query ambigua** — `Employee::services()` hacía join con pivot `employee_services` sin prefijo en `id` y `activo`, causando `Column 'id' in SELECT is ambiguous` y `Unknown column 'activo'` en MySQL. Ahora usa `services.id`, `services.activo`.

### Suite completa
- **406 tests** pasando (384 → +22), **17 fallos pre-existentes**, 0 regresiones.

---

## [USUARIO_FINAL — Cliente Web] - 2026-06-18

> Implementación completa del flujo del cliente final (USUARIO_FINAL). 6 fases en orden: Mis Citas → Discovery → Perfil → Disponibilidad → Notificaciones → PWA + QA. Ver `docs/usuario_final/IMPLEMENTACION_2026_06.md` para detalles.

### ✨ Agregado

#### Backend (15 archivos nuevos)
- `Api/Public/AvailabilityController` — endpoints `businesses`, `summary`, `day` para calendar grid
- `Api/V1/MyAppointmentsController` — listar, detalle, cancelar, reagendar, export iCal
- `Api/V1/NotificationController` — bandeja, marcar leída, preferencias, recent
- `Web/AvailabilityPageController`, `ProfilePageController`, `ManifestController` (PWA)
- `AppointmentRescheduleService`, `NotificationService`
- `AppointmentRescheduled` notification
- `Resources/Public/AppointmentListResource`, `AppointmentDetailResource`, `BusinessListResource`, `BusinessDetailResource`
- `Requests/Appointment/RescheduleAppointmentRequest`, `Profile/UpdateClientProfileRequest`

#### Migraciones (3)
- `add_slug_and_discovery_fields_to_businesses_table` — slug único, sitio_web, rating, total_reseñas
- `add_notification_preferences_to_users_table` — JSON preferences
- `add_leida_en_to_notification_logs_table` — índice user_id + leida_en

#### Frontend (12 archivos nuevos)
- `resources/js/availability.js`, `businesses.js`, `my-appointments.js`, `notifications.js`, `profile.js`, `pwa.js`
- `resources/views/businesses/{index,show}.blade.php` — discovery con SEO
- `resources/views/availability/index.blade.php` — calendar grid mensual
- `resources/views/my-appointments/index.blade.php` — bandeja cliente
- `resources/views/profile/client.blade.php` — perfil dedicado + validación +52
- `resources/views/notifications/index.blade.php` — preferencias + filtros
- `resources/views/layouts/partials/notification-bell.blade.php` — campana con polling 30s
- `resources/views/layouts/partials/pwa-meta.blade.php` + `errors/offline.blade.php`
- `public/icons/icon-192.png`, `public/icons/icon-512.png` — PWA icons

#### Rutas (35 nuevas)
- 11 web: `/negocios`, `/n/{slug}`, `/disponibilidad`, `/mis-citas`, `/mi-cuenta`, `/notificaciones`, `/manifest.json`, `/sw.js`, `/offline`, `/icons/*`
- 21 API: `/api/v1/businesses/*`, `/api/v1/public/availability/*`, `/api/v1/my/appointments/*`, `/api/v1/my/notifications/*`

#### Tests (100 nuevos)
- `MyAppointmentsApiTest` (15) — auth, list, detail, cancel, reschedule, export iCal
- `PublicBusinessDiscoveryTest` (14) — filtros, sort, paginación, autorización
- `ClientProfileTest` (15) — update, validación +52, cambio password, soft delete
- `AvailabilityPageTest` (13) — calendar grid, summary, day, validaciones
- `UserNotificationsTest` (16) — bandeja, unread count, preferencias, log
- `AppointmentRescheduleTest` (9) — reagendar, validaciones, anti-doble-booking
- `PwaRoutesTest` (10) — manifest, SW, icons, headers
- `EndToEndUserFlowTest` (8) — flujo completo discovery → booking → lifecycle → export

### 🐛 Arreglado

- **Bug emails**: `notifiable->name` no existe en `User` (campo es `nombre`). Saludos quedaban vacíos. Ahora usa `nombre ?? name ?? 'cliente'`.
- **Bug BookingPage**: ignoraba `$businessSlug` de la URL, usaba primer business aprobado. Ahora respeta slug.
- **Bug links**: emails apuntaban a `/appointments` (inexistente). Ahora `/mis-citas`.
- **Bug retro-compatibilidad Resources**: agregados aliases (`estado`, `total_services`, `total_employees`, `locations`) para no romper `BusinessSearchTest` pre-existente.

### 🚀 Performance & DX

- **iCal RFC 5545** válido con escape correcto de caracteres especiales y límite 75 chars por línea
- **Reagendar atómico** con `lockForUpdate()` en transacción para evitar race conditions
- **NotificationService** centralizado con respeto a `notification_preferences` del usuario antes de enviar
- **Service Worker** con estrategia mixta: network-first para API/navegación, cache-first para assets
- **PWA shortcuts** (Mis citas / Negocios / Mi cuenta) para acceso rápido desde home screen
- **SEO local**: Schema.org JSON-LD con tipo `LocalBusiness` para Google My Business
- **Lighthouse CI** configurado con assertions para Performance, Accessibility, Best Practices, SEO y PWA

---

## [Manager — Gerente de Sucursal] - 2026-05-24

> Nota: estas entradas se reconstruyeron desde `git log` porque el changelog no se actualizó entre Sprint 3 y esta fecha. Mantén este archivo al día con cada feature significativa — ver `CLAUDE.md`.

### ✨ Agregado

#### Backend
- `app/Models/Scopes/ScopeByLocation.php`: aislamiento automático por sucursal para el rol `NEGOCIO_MANAGER`
- `app/Services/LocationReportService.php` y `StaffManagementService.php`
- `Http/Controllers/Manager/StaffController.php`, `LocationMetricsController.php`, `LocationReportsController.php`
- Invitación de staff con auditoría (`AuditService`, `AuditLog`) y soporte multi-sucursal

#### Frontend (Livewire)
- `app/Livewire/Manager/`: `ManagerDashboard`, `ManagerLocationDetail`, `ManagerStaffList`, `ManagerStaffCreate`, `ManagerReports`

#### Tests (manager-p1 a manager-p6)
- p1: tests de seguridad cross-location + fix de factory
- p2: tests de componentes Livewire + fix de `ManagerStaffList`
- p3: 16 tests de KPIs por sucursal
- p4: staff management — invitación, audit trail, multi-sucursal
- p5: 22 tests de reportes de sucursal y exportación CSV
- p6: flujo E2E completo + suite de regresión RBAC

### 🔧 Corregido
- `phpunit.result.cache` y `test-results/` agregados a `.gitignore`

---

## [Sprint 5 — App Móvil] - 2026-04-12 a 2026-04-13

> Reconstruido desde `git log` (commits "fase 0" a "fase 6 mobile"). La app Flutter en `mobile/` tiene código funcional real, no es un scaffold.

### ✨ Agregado
- App Flutter `agenda_ya`: estructura completa (fases 0-6) — auth, navegación, servicios HTTP (Dio/http), almacenamiento seguro de tokens, notificaciones locales programadas
- Integración con APIs Sanctum existentes
- Tests unitarios y de integración Flutter (`mobile/integration_test/`)
- CI dedicado para Flutter (análisis estático, integration tests headless con `xvfb-run`, setup Java 17 para Gradle) — marcado como no bloqueante tras estabilización

### 🔧 Corregido
- Errores de compilación Flutter, warnings de `flutter analyze`
- Dependencias nativas faltantes en CI (`libsecret-1-dev` para `flutter_secure_storage_linux`, deps de GTK)

---

## [Sprint 3] - 2026-01-18

### ✨ Agregado

#### Componentes Livewire
- **AppointmentsList:** Lista paginada de citas con filtros (estado, fechas, búsqueda)
- **CreateAppointment:** Wizard de 3 pasos para crear citas con validación en tiempo real
- **BusinessDashboard:** Panel con 6 KPIs, 3 gráficos y lista de próximas citas
- **ScheduleManagement:** Gestión de horarios semanales y excepciones (feriados, vacaciones)

#### Vistas
- `/appointments` - Lista de citas
- `/appointments/create` - Formulario de creación de citas
- `/dashboard` - Dashboard con métricas del negocio
- `/schedules` - Gestión de horarios y excepciones

#### Funcionalidades
- Modal de detalles de cita con información completa
- Selector de período (hoy/semana/mes/año) en dashboard
- Toggle de días activos/inactivos en horarios
- Generación dinámica de slots disponibles
- Auto-creación de usuarios en flujo de reserva
- Badges de color para estados de cita
- Loading states con `wire:loading`
- Validación de disponibilidad en tiempo real

#### Tests
- 5 tests de `CreateAppointment` component
- Tests de integración con `AvailabilityService`
- Validación de wizard multi-paso

#### Seeders
- `TestUserWithBusinessSeeder`: Crea usuario con negocio completo para testing
- Script `verify_sprint3.php`: Verificación automatizada de componentes

### 🔧 Corregido

#### Modelo User
- Agregado `current_business_id` al array `$fillable` (causaba que no se guardara con `update()`)

#### Tests
- Corrección de assertions en `CreateAppointmentTest` para Livewire 3
- Cambio de callback functions a método `contains()` directo
- Agregado `$this->user->refresh()` después de actualizar usuario
- Simplificación de validaciones de test

#### Configuración
- **SESSION_DOMAIN:** Cambiado de `.tudominio.com` a `null` para desarrollo local
- **APP_URL:** Actualizado de `https://tudominio.com` a `http://127.0.0.1:8000`
- **SANCTUM_STATEFUL_DOMAINS:** Agregados `localhost,127.0.0.1`

#### Sesiones
- Limpieza de archivos de caché y sesiones
- Corrección de error 419 CSRF en login

### 📊 Estadísticas
- **Tests:** 105 pasando (613 assertions)
- **Duración:** 3.82s
- **Líneas de código:** +2,342 líneas
- **Componentes:** 4 nuevos componentes Livewire
- **Vistas:** 8 nuevas vistas Blade

---

## [Sprint 2] - 2026-01-17

### ✨ Agregado

#### API REST Completa
- Endpoints CRUD para Services, Employees, Schedules
- Endpoint público `/api/v1/availability/slots`
- API Resources para respuestas estructuradas
- Paginación en listados

#### Motor de Disponibilidad
- Servicio `AvailabilityService` con 7 reglas de negocio
- Generación de slots con respeto a horarios base
- Validación de excepciones (feriados, vacaciones)
- Prevención de solapamiento con buffers
- Caché de slots por 5 minutos

#### Sistema RBAC
- 5 roles implementados: USUARIO_FINAL, NEGOCIO_STAFF, NEGOCIO_MANAGER, NEGOCIO_ADMIN, PLATAFORMA_ADMIN
- 18 permisos granulares
- Middleware de autorización
- Policies por recurso
- Global Scopes multi-tenant

#### Tests
- 100 tests implementados (605 assertions)
- Tests de concurrencia (doble booking)
- Tests de RBAC multi-tenant
- Tests de transiciones de estado
- Tests del motor de disponibilidad

### 🔧 Corregido
- Optimización de queries N+1 con eager loading
- Validación de rangos de fecha (máximo 30 días)
- Mejora de índices para queries de disponibilidad

---

## [Sprint 1] - 2026-01-16

### ✨ Agregado

#### Base de Datos
- 15 tablas principales implementadas
- Migraciones para MariaDB/MySQL
- Factories para todos los modelos
- Seeders de datos iniciales
- Índices optimizados para multi-tenancy

#### Modelos Eloquent
- 12 modelos con relaciones definidas
- Global Scopes para multi-tenancy
- Soft Deletes en tablas críticas
- Casts y mutators

#### Autenticación
- Laravel Breeze instalado
- Sanctum para API móvil
- Registro y login funcionando
- Email verification

#### Configuración Inicial
- Estructura de proyecto Laravel 11
- Tailwind CSS configurado
- Livewire 3 instalado
- Variables de entorno definidas

---

## [Sprint 0] - 2026-01-15

### 📋 Planeación

#### Documentación
- Diseño de base de datos completo
- ERD conceptual y lógico
- Especificación de índices
- Matriz RBAC detallada
- Plan de desarrollo de 6 sprints

#### Definición de Arquitectura
- Multi-tenancy: Single Database + business_id
- Stack tecnológico: Laravel + Livewire + Alpine.js
- Patrón de permisos: módulo.acción
- Estrategia de caché

#### Mockups y Wireframes
- Flujo de usuario final
- Panel de administración
- Wizard de alta de negocio

---

## Formato

### Tipos de Cambios
- **✨ Agregado:** Para funcionalidades nuevas
- **🔧 Corregido:** Para corrección de bugs
- **♻️ Cambiado:** Para cambios en funcionalidades existentes
- **🗑️ Obsoleto:** Para funcionalidades que serán eliminadas
- **❌ Eliminado:** Para funcionalidades eliminadas
- **🔒 Seguridad:** Para vulnerabilidades corregidas
- **📊 Rendimiento:** Para mejoras de performance

---

**Última actualización:** 24 de Mayo de 2026

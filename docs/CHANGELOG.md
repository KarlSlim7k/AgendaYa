# Changelog - AgendaYa

Todos los cambios importantes del proyecto se documentan en este archivo.

El formato está basado en [Keep a Changelog](https://keepachangelog.com/es/1.0.0/),
y este proyecto adhiere a [Versionamiento Semántico](https://semver.org/lang/es/).

---

## [Accesibilidad, validación MX y fix de timezone — Fase 4 remediación auditoría] - 2026-06-23

> Cierra la auditoría de seguridad iniciada el 2026-06-22. Detalle completo en `docs/PLAN_REMEDIACION_AUDITORIA.md`.

### 🔴 Corregido (crítico, hallazgo nuevo — no estaba en el alcance original)
- **`config/app.php` no existía → `APP_TIMEZONE=America/Mexico_City` era inerte, runtime corría en UTC.** Confirmado con tinker (`config('app.timezone')` devolvía `'UTC'`). Esto rompía `after:now` en `StoreAppointmentRequest`/`RescheduleAppointmentRequest`: una reserva para "hoy 2pm" se rechazaba como "no es fecha futura" cada vez que la hora UTC actual ya había pasado las 14:00 (es decir, ~8am o más en CDMX) — un bug que se disparaba constantemente, no un edge case. Publicado `config/app.php` con `'timezone' => env('APP_TIMEZONE', 'UTC')` (también activa `APP_LOCALE`/`APP_FAKER_LOCALE`/`APP_MAINTENANCE_DRIVER`, igual de inertes antes). Además, `BookingPage::loadAvailableTimes()`/`bookAppointment()` parseaban fecha/hora sin zona horaria explícita — corregido para usar `$location->zona_horaria` (mismo patrón ya correcto en `AvailabilityService`), así sucursales en zonas distintas a la default (Tijuana, Mazatlán) también guardan la hora exacta seleccionada.

### 🟠 Corregido
- **Validación de teléfono/CP mexicanos ausente o inconsistente (H17)** — `RegisterUserRequest`, `CreateStaffRequest`, `BusinessProfile`, `LocationsList` solo validaban `string|max:N`, sin formato ni lada real. Nuevas reglas `App\Rules\MexicoPhoneRule` (formato `+52` + 10 dígitos + lada real, catálogo completo) y `App\Rules\MexicoPostalCodeRule` (5 dígitos en rango oficial), basadas en la skill `mx-validation` del proyecto. `UpdateClientProfileRequest` (el único que ya validaba algo) se actualizó al mismo Rule para agregar validación de lada real sin perder su exigencia de prefijo `+52` ya probada.
- **A11y: labels sin asociar a su control (H16)** — 26 vistas Livewire usan `<label>` pero solo 7 usan `for=`/`id=` en todo el proyecto; de las vistas prioritarias (reportes/manager/admin/platform), 8 archivos tenían labels completamente sin asociar (`appointments-report`, `manager-location-detail`, `manager-reports`, `manager-staff-list`, `admin-business-settings`, `admin-staff-list`, `platform-admin-list`, `platform-settings`) — confirmado que 3 formularios "Create" ya seguían el patrón correcto, usados como referencia. Agregado `id`/`for` a ~20 pares; 3 toggles (`auto_confirm`, `require_reason`, settings dinámicos de plataforma) tenían su texto descriptivo en un `<p>` hermano FUERA del `<label>` que envuelve el checkbox — accesible-name vacío para lectores de pantalla — corregido con `aria-label`. Select de cambio de rol por fila en `admin-staff-list` (sin ningún label) recibió `aria-label` dinámico con el nombre del usuario.
- Verificado en este alcance: sin imágenes sin `alt`, sin botones solo-ícono sin texto accesible (10 candidatos del heurístico, los 10 eran falsos positivos), sin `focus:outline-none` sin reemplazo visible.

### 🧪 Tests
- Nuevos: `BookingPageTimezoneTest` (3 tests — config wireup, rechazo incorrecto de reserva same-day, hora exacta por zona de sucursal), `MexicoPostalCodeRuleTest` (Unit), regresión de lada inválida y de prefijo faltante en `AuthApiTest`. A11y verificado renderizando en navegador real (Playwright headless contra `php artisan serve`) con sesión autenticada — confirmado `label[for]`→`id` resuelve y `aria-label` se renderiza; verificación cross-tab adicional vía `Livewire::test()->html()` (más confiable que clicks de navegador para este caso puntual).
- Suite completa: 488/489 (1 fallo preexistente no relacionado, igual que Fases 1-3).

### Nota — observación no confirmada, fuera de este alcance
Durante la verificación visual se observó que el cambio de pestañas (`wire:click="$set('activeTab', ...)"`) en `admin-business-settings` no disparaba la actualización de Livewire al hacer click real en un navegador headless contra `php artisan serve`, pese a que `window.Livewire` cargaba correctamente — la consola mostraba "Detected multiple instances of Alpine running". **No se confirmó si es un bug real de producción o un artefacto de `php artisan serve`/assets de Vite en modo dev** (el entorno de desarrollo documentado usa Docker, no `artisan serve`, y no hay assets de producción compilados en este sandbox). Verificado igualmente que el HTML generado es correcto vía `Livewire::test()`, así que no bloqueó el cierre de esta fase. Si se quiere descartar como bug real, probar el click de pestañas en el entorno Docker o en producción.

---

## [Calidad y rendimiento — Fase 3 remediación auditoría] - 2026-06-22

> Cierra los hallazgos medios de calidad/rendimiento tras Fase 1 y 2. Detalle completo en `docs/PLAN_REMEDIACION_AUDITORIA.md`.

### 🟠 Corregido
- **Rutas bulk rotas (H10)** — `POST /api/v1/business/appointments/bulk-cancel|bulk-confirm` apuntaban a métodos inexistentes en `AppointmentController` (500 al invocar). La feature ya existe y funciona vía Livewire (`AppointmentsList::bulkCancelAppointments()`/`bulkConfirmAppointments()`, usada por el panel real); estas rutas API no tenían ningún consumidor. Eliminadas en vez de implementadas duplicadas.

### 🟡 Corregido
- **Bug `$user->name` en login API (H11)** — `AuthController::login()` devolvía `$user->name` (siempre null; el modelo usa `nombre`). `register()` ya usaba el campo correcto. Test de regresión agregado (antes solo verificaba la estructura del JSON, no el valor).
- **Manifest Vite fabricado en runtime (H12)** — `bootstrap/app.php` creaba un `public/build/manifest.json` falso si faltaba, sirviendo assets rotos como si el deploy estuviera bien. Eliminado: ahora solo loguea y deja que Laravel renderice su página de error normal. (De paso: la vista `errors.500` referenciada en el código viejo nunca existió — habría enmascarado el error real con un "view not found".)
- **`RoleMiddleware` repetía queries de schema (H13)** — `business_user_roles.deleted_at` se consultaba 4 veces y `roles` (tabla) 2 veces en una sola ejecución del middleware. **No se eliminaron los `Schema::has*()`** como sugería el plan original — son los que sostienen la compatibilidad con esquemas "legacy" que `AdminDashboardRolesSectionTest` simula activamente (columna `roles.name` en vez de `nombre`, tabla `business_user_roles` ausente). Se dedupe cada chequeo a una sola vez por request en vez de repetirlo.
- **Endpoint público de disponibilidad sin límites (H14)** — `Api/Public/AvailabilityController::businesses()` cargaba todos los negocios aprobados sin paginar/cachear/limitar. El frontend (`resources/js/availability.js:86`) espera `json.data` como array plano para un selector — paginación real de Laravel anidaría la respuesta (`data.data`) y rompería esa lectura sin un cambio de JS no verificable en esta sesión. En su lugar: `limit(100)` + cache de 60s (`CacheService::remember`) + `throttle:30,1` en las 3 rutas `public/availability/*`. Misma protección práctica, sin romper el contrato de respuesta.
- **`ScopeByLocation` repetía queries de rol (H15)** — `hasRoleInBusiness('NEGOCIO_MANAGER', ...)` se consultaba en cada query de `Appointment`/`Employee` dentro de un mismo request. Memoizado vía `app()->instance()` (no una propiedad `static`, que filtraría estado entre tests de PHPUnit corriendo en el mismo proceso) — se reinicia limpio por request/test.

### 🧪 Tests
- Nuevos/ampliados: valor de `name` en `AuthApiTest`, throttle en `AvailabilityPageTest`, conteo de queries de rol en `LocationScopeTest`.
- Suite completa: 480/481 (1 fallo preexistente no relacionado, igual que Fases 1-2).

---

## [Seguridad — Fase 1 remediación auditoría] - 2026-06-22

> Cierra los hallazgos críticos/altos de la auditoría de seguridad: gate de RBAC que aprobaba todo, reportes/horarios sin permiso de rol, tokens Sanctum sin expiración, login sin rate limit. Detalle completo en `docs/PLAN_REMEDIACION_AUDITORIA.md`.

### 🔴 Corregido (crítico)
- **`AppServiceProvider::boot()`** — Eliminado `Gate::define('servicio.*'|'empleado.*'|'agenda.*'|'cita.*', fn() => true)`, un stub de desarrollo que aprobaba TODAS las operaciones sin importar rol/permiso. `ServiceController` y `EmployeeController` ahora enrutan a `ServicePolicy`/`EmployeePolicy` reales (`authorize('viewAny'|'create'|'view'|'update'|'delete', ...)`). `store()`/`update()` no tenían NINGÚN check de autorización antes de este fix.
- **`routes/api.php` — reportes y export de negocio** (`business/dashboard`, `business/reports/*`, `business/export/*`) — sin restricción de rol; `NEGOCIO_STAFF` podía leer/exportar PII de clientes (nombre, email) en CSV. Ahora `role:NEGOCIO_ADMIN,NEGOCIO_MANAGER`.
- **`ScheduleController`** — TODOs de RBAC nunca implementados; cualquier rol de negocio modificaba horarios/excepciones de sucursal. Ahora rutas `locations/{location}/schedules|exceptions` + `schedules/{template}` + `exceptions/{exception}` requieren `role:NEGOCIO_ADMIN,NEGOCIO_MANAGER`.

### 🟠 Corregido (alto)
- **Sanctum sin expiración** — tokens de la app móvil (`createToken('mobile-app')`) nunca expiraban. Publicado `config/sanctum.php`, `'expiration' => env('SANCTUM_EXPIRATION', 525600)` (1 año). Abilities por scope quedan pendientes (requiere coordinación con app Flutter, ver plan de remediación Fase 1 nota).
- **Login/registro API sin rate limit** — `POST /api/v1/auth/login|register` ahora con `throttle:6,1`.

### 🧪 Tests
- Nuevos: `ServiceEmployeeRbacTest`, `ReportsRbacTest`, regresión de expiración y throttle en `AuthApiTest`, caso STAFF en `ScheduleApiTest`.
- Suite completa: 475/476 (1 fallo preexistente no relacionado en `BasicSystemTest::homepage_loads_successfully`, landing page rediseñada sin actualizar el test).

---

## [Seguridad — Fase 2 remediación auditoría] - 2026-06-22

> Endurecimiento multi-tenant y limpieza de configuración tras Fase 1. Detalle completo en `docs/PLAN_REMEDIACION_AUDITORIA.md`.

### 🟠 Corregido
- **Global Scope a prueba de fallos (H5)** — `Service`, `Appointment`, `Employee`, `BusinessLocation` ya no dejan la query sin filtrar cuando `current_business_id` es null: nuevo `app/Models/Scopes/TenantScope.php` vacía el resultado si el usuario tiene roles de negocio pero sesión inconsistente. `BusinessUserRole` se excluye deliberadamente (es la tabla de bootstrapping de negocio usada por el redirect de `/dashboard`; endurecerla rompía el login recién arreglado en `f70c3ab`). Efecto colateral detectado y corregido: `withoutGlobalScope('business')` en `LocationReportService`/`ReportsService` apuntaba a la clave string vieja y dejó de funcionar al migrar a scope por clase — quedó silenciosamente sin remover el scope, produciendo `ambiguous column business_id` en queries con join. Actualizado a `withoutGlobalScope(TenantScope::class)`.
- **Middleware `tenant.isolation` (H6)** — estaba aliasado pero nunca usado en ninguna ruta. Al intentar activarlo se descubrió que su check central usaba `property_exists()` sobre atributos mágicos de Eloquent (siempre `false` — los atributos viven en `$attributes`, no son propiedades PHP declaradas): el middleware era código muerto desde su creación, nunca funcionó. Corregido a `isset()`. Activado en `/schedules/{template}` y `/exceptions/{exception}`, donde cierra un hueco real: `ScheduleTemplate`/`ScheduleException` no tienen Global Scope propio, así que sin esto un `NEGOCIO_MANAGER` podía editar el horario de una sucursal que no era la suya (mismo negocio).
- **Logging con credenciales/PII en producción (H7)** — más amplio de lo identificado en la auditoría original: además del handler de `PDOException` en `bootstrap/app.php`, se encontró un listener de queries SQL en `AppServiceProvider::register()` que volcaba **SQL + bindings de TODAS las queries** a disco en producción (no solo errores), y `LoginRequest::authenticate()` que logueaba host/puerto/BD/usuario/password-set **y el email intentado en cada login**, sin condición alguna. Todo el bloque `#region agent log` (instrumentación de depuración con `sessionId: 'debug-session'`) eliminado de `bootstrap/app.php`, `AppServiceProvider`, `LoginRequest`.
- **Cabeceras de seguridad (H8)** — `public/.htaccess`: agregadas `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Strict-Transport-Security`. Pendiente verificar con `curl -I` en Neubox (no hay Apache en este entorno de desarrollo).
- **Autorización en acciones Livewire (H9)** — confirmado empíricamente (no solo teorizado): `mount()` solo corre en el GET inicial; `boot()` corre en cada ciclo, incluidas las llamadas a `/livewire/update` que disparan acciones — y esa ruta NO hereda el middleware `role:` de la página. Nuevo trait `App\Livewire\Concerns\AuthorizesBusinessRole` (`authorizeRoles()`) agregado a `boot()` en los 8 componentes Admin/Manager de negocio; los 3 componentes `Platform/*` usan el Gate `platform-admin` ya existente directamente. Probado con escenario realista: rol revocado a mitad de sesión, la siguiente acción se bloquea aunque el montaje inicial fue legítimo.

### 🧪 Tests
- Nuevos: regresión H5 en `TenantIsolationTest`, regresión H6 (manager cross-location) en `ScheduleApiTest`, regresión H9 (re-chequeo de rol en acción Livewire) en `ManagerLivewireTest`.
- Suite completa: 478/479 (1 fallo preexistente no relacionado, igual que en Fase 1).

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

# Plan de Remediación — Auditoría Integral AgendaYa (Plataforma Web)

> **Propósito:** documento de contexto para Claude Code. Cada tarea es autocontenida:
> contexto, archivos/líneas, cambio concreto, criterio de aceptación y test.
> Excluye app móvil Flutter. Stack: Laravel ^12, PHP ^8.2, Livewire ^3, Sanctum + Breeze, MariaDB.
>
> **Origen:** auditoría de seguridad/calidad/escalabilidad/RBAC realizada 2026-06-22.
> **Orden de ejecución:** por fases. No saltar fases — cada una asume la anterior cerrada.
> **Regla del repo:** RBAC custom (no Spatie). Verificar permisos con
> `User::hasPermissionInBusiness()` / `hasRoleInBusiness()` y Policies en `app/Policies/`.
> Multi-tenancy = `business_id` + Global Scopes. Actualizar `docs/CHANGELOG.md` al cerrar cada fase.

---

## Resumen de hallazgos por severidad

| # | Severidad | Hallazgo | Fase |
|---|-----------|----------|------|
| H1b | 🔴 Crítico | **[RESUELTO 2026-06-22]** `AppServiceProvider::boot()` tenía `Gate::define('servicio.*'\|'empleado.*'\|'agenda.*'\|'cita.*', fn()=>true)` — stub de desarrollo que aprobaba TODO sin importar rol. Descubierto al implementar H1/H2; era la causa raíz real. `ServiceController`/`EmployeeController` además no tenían `authorize()` en `store()`/`update()`. | 1 |
| H1 | 🔴 Alto | API `business/*` reports/export sin RBAC → STAFF lee reportes y exporta PII de clientes | 1 |
| H2 | 🔴 Alto | `ScheduleController` sin RBAC (TODOs) → STAFF modifica horarios | 1 |
| H3 | 🟠 Alto | Tokens Sanctum sin expiración ni abilities | 1 |
| H4 | 🟠 Alto | API login/register sin rate limit (fuerza bruta) | 1 |
| H5 | 🟠 Medio | Global Scope se desactiva si `current_business_id` null | 2 |
| H6 | 🟠 Medio | Middleware `tenant.isolation` aliased pero nunca usado | 2 |
| H7 | 🟠 Medio | DB config (host/user) volcada a logs + bloques debug en prod | 2 |
| H8 | 🟡 Medio | Cabeceras de seguridad mínimas (.htaccess) | 2 |
| H9 | 🟠 Medio | Acciones Livewire pueden saltar middleware `role:` | 2 |
| H10 | 🟠 Alto | Rutas `bulkCancel`/`bulkConfirm` → métodos inexistentes (500) | 3 |
| H11 | 🟡 Medio | Bug `$user->name` vs `nombre` en login API | 3 |
| H12 | 🟡 Medio | Manifest Vite escrito en runtime en producción | 3 |
| H13 | 🟡 Medio | `RoleMiddleware` introspección de schema por request | 3 |
| H14 | 🟡 Medio | Endpoint público `availability/businesses` sin paginación/throttle | 3 |
| H15 | 🟡 Bajo | `ScopeByLocation` consulta rol por cada query | 3 |
| H16 | 🟡 Medio | A11y sin auditar (vistas reportes/formularios) | 4 |
| H17 | 🔵 Bajo | Validación MX / zona horaria a confirmar | 4 |

---

## FASE 1 — Seguridad crítica (bloqueante, hacer primero)

> **Estado: ✅ CERRADA — 2026-06-22.** Detalle de implementación real (difiere en algunos
> puntos de la propuesta original abajo) y aprendizajes quedan documentados en cada tarea.
> Suite: 475/476 (1 fallo preexistente no relacionado, `BasicSystemTest`).

Objetivo: cerrar escalamiento de privilegios, fuga de PII y debilidades de autenticación API.

### Tarea 1.0 — Eliminar Gate stub que aprueba todo (H1b — hallazgo nuevo, no estaba en el alcance original) ✅
**Descubierto al implementar 1.1/1.2.** `app/Providers/AppServiceProvider.php` tenía
`Gate::define($permission, fn($user) => true)` para `servicio.*`/`empleado.*`/`agenda.*`/`cita.*`
("Gates temporales para desarrollo" — nunca se reemplazaron). Esto bypaseaba `ServicePolicy`/
`EmployeePolicy` (que sí estaban bien escritas) para cualquier `$this->authorize('servicio.read')`
de tipo string-bare. Además `ServiceController::store/update` y `EmployeeController::store/update`
no llamaban `authorize()` en absoluto.

**Implementado:** loop de `Gate::define` eliminado. Controllers cambiados a
`$this->authorize('viewAny'|'create'|'view'|'update'|'delete', Model::class|$model)` para
enrutar a las Policies reales. Test: `tests/Feature/Api/ServiceEmployeeRbacTest.php`.

---

### Tarea 1.1 — RBAC en API de reportes y export (H1) ✅
**Contexto:** `routes/api.php:141-154` grupo `business/*` (dashboard, reports/*, export/appointments, export/employees) y `:122-138` grupo `manager/*` (metrics, reports, export) solo bajo `auth:sanctum`. Sin `role:` ni verificación de permiso. `ReportsController` scopea por `currentBusiness` pero no checa rol → un `NEGOCIO_STAFF` puede descargar CSV con nombre+email de clientes (`app/Http/Controllers/Api/ReportsController.php:160-176`).

**Cambio:**
1. En `routes/api.php`, envolver el grupo `business/*` con `->middleware('role:NEGOCIO_ADMIN,NEGOCIO_MANAGER')`.
2. El grupo `manager/*` ya tiene `role:NEGOCIO_MANAGER` — verificar que aplica a TODAS sus subrutas (metrics, reports, export).
3. En `ReportsController` y `EmployeeController::exportEmployees`, añadir `abort_unless($request->user()->hasPermissionInBusiness('reporte.read', $business->id), 403)` al inicio (o crear Policy/Gate `reporte.read`).
4. Confirmar que el permiso `reporte.read` exista en `RolesAndPermissionsSeeder.php`; si no, agregarlo y asignarlo solo a ADMIN/MANAGER.

**Criterio de aceptación:** `NEGOCIO_STAFF` autenticado recibe 403 en todos los endpoints de reporte/export. `NEGOCIO_ADMIN`/`MANAGER` siguen accediendo.

**Test:** crear `tests/Feature/Api/ReportsRbacTest.php` — STAFF → 403, ADMIN → 200, export CSV solo para ADMIN/MANAGER. Verificar que CSV no se sirve a STAFF.

**Implementado (real):** se usó `role:NEGOCIO_ADMIN,NEGOCIO_MANAGER` en la ruta (paso 1) — NO
se agregó el check `hasPermissionInBusiness('reporte.read', ...)` dentro del controller (paso 3).
Razón: se intentó, pero rompió `ManagerFlowTest::manager_can_export_reports` — ese test (y otros
como `ManagerRbacTest`) construyen el Role ad-hoc con `Role::firstOrCreate()` sin correr
`RolesAndPermissionsSeeder`, por lo que la tabla `permissions`/`role_permissions` queda vacía y
`hasPermissionInBusiness()` siempre da `false` aunque el rol sea correcto. **Convención real del
repo:** el `manager/*` API group ya protegía así (solo `role:`, sin check de permiso interno) —
se siguió el mismo patrón en `business/*` para consistencia. Si en el futuro se quiere granularidad
por permiso (no solo por rol) en reportes, hay que migrar esos tests a sembrar el seeder primero.
El nombre del permiso seedeado es `reportes.read` (con "s"), no `reporte.read` como decía este plan.

---

### Tarea 1.2 — RBAC en ScheduleController (H2) ✅
**Contexto:** `app/Http/Controllers/Api/V1/ScheduleController.php` — métodos `indexTemplates`, `updateTemplate`, `indexExceptions`, `destroyException` tienen `// TODO: Implement RBAC Gate`. Solo validan tenant (`business_id`), no rol. Rutas `routes/api.php:104-116` sin `role:`. Cualquier usuario de negocio (incl. STAFF) crea/edita/borra horarios.

**Cambio:**
1. En cada método de `ScheduleController` reemplazar el TODO por autorización real:
   - lectura: `$this->authorize('sucursal.read')` o `hasPermissionInBusiness('sucursal.read', $businessId)`.
   - escritura (`storeTemplate`, `updateTemplate`, `storeException`, `destroyException`): `hasPermissionInBusiness('sucursal.update', $businessId)`.
2. Mantener las verificaciones de tenant existentes (`$location->business_id !== current_business_id`).
3. Añadir `role:NEGOCIO_ADMIN,NEGOCIO_MANAGER` a las rutas `locations/{location}/schedules`, `/exceptions`, `/schedules/{template}`, `/exceptions/{exception}`.
4. **Nota tenant:** `ScheduleTemplate` y `ScheduleException` NO tienen Global Scope ni `business_id` (se atan vía `business_location_id`). El route-model binding resuelve cross-tenant — la verificación manual `$template->businessLocation->business_id` debe permanecer obligatoria. Documentar en el modelo.

**Criterio de aceptación:** STAFF → 403 al modificar horarios; ADMIN/MANAGER → 200; usuario de otro tenant → 403 aunque adivine el ID.

**Test:** `tests/Feature/Api/ScheduleApiTest.php` (ampliar) — cross-tenant 403, STAFF 403, MANAGER 200.

**Implementado (real):** mismo ajuste que 1.1 — solo `role:NEGOCIO_ADMIN,NEGOCIO_MANAGER` en
las rutas, TODOs reemplazados (eliminados, no por `hasPermissionInBusiness` para mantener
consistencia con el resto de la Fase 1). Verificación de tenant manual existente se conservó intacta.

---

### Tarea 1.3 — Sanctum: expiración + abilities (H3) ✅ (expiración) / ⏸️ (abilities, diferido)
**Contexto:** `app/Http/Controllers/Api/Auth/AuthController.php:32,72` crean tokens con `createToken('mobile-app')` sin abilities (→ `['*']`). No existe `config/sanctum.php` publicado → `expiration = null` (nunca expira). Token robado = acceso total permanente.

**Cambio:**
1. Publicar config: `php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"`.
2. En `config/sanctum.php` setear `'expiration' => 525600` (1 año) o el valor de negocio; añadir `SANCTUM_EXPIRATION` a `.env.example`.
3. Definir abilities mínimas en `createToken('mobile-app', ['appointments:read', 'appointments:write', 'profile'])` según lo que la app móvil necesita.
4. Verificar que los endpoints sensibles usen `$request->user()->tokenCan('...')` donde aplique (no romper la app móvil — coordinar abilities con lo que consume).

**Criterio de aceptación:** token expira; endpoints respetan abilities; suite móvil (`tests/Feature/Api/Auth/AuthApiTest.php`) sigue verde.

**Test:** test de token expirado → 401; token sin ability → 403.

**Implementado (real):** solo expiración. `config/sanctum.php` publicado,
`'expiration' => env('SANCTUM_EXPIRATION', 525600)`, `SANCTUM_EXPIRATION` en `.env.example`.
Test de regresión en `AuthApiTest::token_expira_segun_config_sanctum` (usa `$this->travel()`).
**Abilities NO implementadas** — definir abilities reales (`appointments:read`, etc.) y aplicar
`tokenCan()` en endpoints requiere saber exactamente qué llama la app Flutter hoy; hacerlo a
ciegas desde el lado del backend arriesga romper la app móvil sin poder probarlo en esta sesión
(que excluye explícitamente `mobile/`). **Pendiente, requiere sesión de trabajo coordinada con
el código Flutter** (revisar qué endpoints consume `mobile/lib/`, definir scopes, agregar
middleware `abilities:` solo donde aplique, probar contra la app real antes de mergear).

---

### Tarea 1.4 — Rate limit en API auth (H4) ✅
**Contexto:** `routes/api.php:21-22` (`/auth/login`, `/auth/register`) sin `throttle`. Web sí (`app/Http/Requests/Auth/LoginRequest.php:120`). Vector de fuerza bruta vía API móvil.

**Cambio:** añadir `->middleware('throttle:6,1')` a `/auth/login` y `/auth/register` (o un limiter nombrado `api-auth` en `bootstrap/app.php`/`AppServiceProvider`). Considerar throttle por email+IP como en `LoginRequest::throttleKey()`.

**Criterio de aceptación:** 7º intento en 1 min → 429.

**Test:** `tests/Feature/Api/Auth/AuthApiTest.php` — loop de logins fallidos → 429.

**Implementado (real):** tal cual lo planeado. `throttle:6,1` envolviendo `/auth/register` y
`/auth/login`. Test `AuthApiTest::login_se_limita_a_6_intentos_por_minuto`.

---

## FASE 2 — Endurecimiento multi-tenant y configuración

> **Estado: ✅ CERRADA — 2026-06-22.** Suite: 478/479 (1 fallo preexistente no relacionado).
> Esta fase resultó más involucrada de lo esperado: 2.1 destapó un bug de recursión infinita
> propio + un efecto colateral en dos Services que dependían de la clave string del scope
> viejo; 2.2 destapó que el middleware nunca funcionó (bug pre-existente, no solo "no usado");
> 2.3 se amplió a dos hallazgos no listados originalmente (logger SQL en producción,
> credenciales+email en cada login). Detalle en cada tarea.

### Tarea 2.1 — Global Scope a prueba de fallos (H5) ✅
**Contexto:** `app/Models/Service.php:43-47`, `Appointment.php:74-79`, `Employee.php:38-44`, `BusinessLocation.php:78-82`, `BusinessUserRole.php:58-64` — el `where('business_id', ...)` solo se aplica si `current_business_id` está seteado. Si es null → SIN filtro = todos los tenants. La defensa depende de un valor que puede faltar.

**Cambio:**
1. Crear un trait/scope reutilizable (ej. `app/Models/Scopes/BusinessScope.php`) que centralice la lógica.
2. Comportamiento seguro: si el usuario está autenticado, es de negocio (tiene businessRoles) y `current_business_id` es null → forzar `whereRaw('1=0')` (resultado vacío) en lugar de no filtrar. Para invitados/no-auth mantener comportamiento actual (endpoints públicos ya filtran explícito).
3. Reemplazar las 5 implementaciones duplicadas de `booted()` por el scope compartido.

**Criterio de aceptación:** usuario de negocio sin `current_business_id` no ve datos de ningún tenant; `TenantIsolationTest` pasa.

**Test:** ampliar `tests/Feature/TenantIsolationTest.php` — usuario con business roles pero `current_business_id=null` → queries vacías.

**Implementado (real):** `app/Models/Scopes/TenantScope.php` creado y aplicado a Service/
Appointment/Employee/BusinessLocation. **`BusinessUserRole` deliberadamente excluido** —
es la tabla que `routes/web.php`'s `/dashboard` redirect usa para DESCUBRIR el negocio del
usuario antes de que `current_business_id` esté seteado (el commit `f70c3ab`, inmediatamente
anterior a esta sesión, arregló ese flujo exacto). Endurecerla habría rota ese login.

Dos bugs reales encontrados al implementar:
1. **Recursión infinita** — el branch "forzar vacío" llama `$user->businessRoles()->exists()`,
   que internamente consulta `BusinessUserRole`; si esa tabla tuviera el mismo scope aplicado,
   reentraría infinitamente. Resuelto excluyendo `BusinessUserRole` del scope (punto anterior).
2. **`ambiguous column business_id`** — `LocationReportService` y `ReportsService` llamaban
   `Model::withoutGlobalScope('business')` (clave string del scope viejo). Al migrar a
   `addGlobalScope(new TenantScope)`, Laravel registra la clave como `TenantScope::class`,
   no `'business'` — esas llamadas dejaron de remover el scope sin avisar, y el scope
   re-agregaba un `where('business_id', ...)` sin qualificar dentro de joins/subqueries.
   Corregido: todas las llamadas a `withoutGlobalScope('business')` contra estos 4 modelos
   actualizadas a `withoutGlobalScope(TenantScope::class)`.
3. Además, `TenantScope` necesitó un guard `Schema::hasTable('business_user_roles')` —
   un test existente (`AdminDashboardRolesSectionTest`) simula un schema "legacy" dropeando
   esa tabla a propósito; sin el guard, el scope explotaba con "no such table".

---

### Tarea 2.2 — Activar middleware `tenant.isolation` (H6) ✅
**Contexto:** `bootstrap/app.php:16` aliasa `tenant.isolation => TenantIsolation` pero `grep routes/` confirma que NO se usa en ninguna ruta. Capa de defensa muerta.

**Cambio:**
1. Revisar `app/Http/Middleware/TenantIsolation.php` — entender qué valida.
2. Aplicarlo a los grupos de rutas de negocio (web `business/*`, API autenticada con contexto de negocio).
3. Si está obsoleto/redundante con el scope, documentar y eliminar el alias. No dejar código muerto.

**Criterio de aceptación:** middleware aplicado y con test, o eliminado con justificación en CHANGELOG.

**Test:** test de que un request sin contexto de tenant válido es rechazado.

**Implementado (real):** al revisar qué valida (paso 1), se descubrió que el middleware
**nunca funcionó, desde su creación** — su check usaba `property_exists($parameter, 'business_id')`,
pero los atributos de Eloquent son mágicos (`__get`/`__isset` sobre `$attributes`), no
propiedades PHP declaradas: `property_exists()` da `false` siempre, el `if` jamás entraba.
Corregido a `isset($parameter->business_id)`. Aplicado (no a todas las rutas — la mayoría ya
quedan protegidas por su propio Global Scope/Policy, sería redundante) específicamente a
`/schedules/{template}` y `/exceptions/{exception}`: estos son los ÚNICOS dos endpoints donde
agrega protección real, porque `ScheduleTemplate`/`ScheduleException` no tienen Global Scope
propio — sin esto, un `NEGOCIO_MANAGER` podía editar el horario de una sucursal ajena dentro
del mismo negocio.

---

### Tarea 2.3 — Quitar logging de debug con credenciales (H7) ✅ (ampliada)
**Contexto:** `bootstrap/app.php:23-56` el handler de `\PDOException` loguea `host`, `username`, `database` de la conexión. Bloques con `sessionId:'debug-session'`, `runId`, `hypothesisId` son artefactos de depuración en producción. `:88-130` el handler de Vite manifest crea archivos en runtime.

**Cambio:**
1. Eliminar del log los campos `db_config` (host/username/database) — loguear solo el código de error genérico.
2. Quitar los bloques `// #region agent log` con metadata de debug.
3. Ver Tarea 3.3 para el handler de Vite.

**Criterio de aceptación:** logs no contienen host/usuario/nombre de DB; sin claves `debug-session`.

**Test:** revisión manual + `grep` en código asegurando que no quedan referencias a `db_config`/`debug-session`.

**Implementado (real):** lo planeado en `bootstrap/app.php` (PDOException + Vite handlers,
comportamiento del fallback de Vite intacto, solo se limpió el logging) **más dos hallazgos
nuevos, más graves, encontrados al hacer el grep final**:
- `AppServiceProvider::register()` tenía un `$db->listen(...)` que logueaba **SQL + bindings
  de TODAS las queries** cuando `app()->environment('production')` — es decir, siempre en
  producción, sin relación con `APP_DEBUG`. Eliminado por completo (era puro ruido de debug,
  sin valor funcional).
- `LoginRequest::authenticate()` logueaba `db_host`/`db_port`/`db_database`/`db_username`/
  `db_password_set` **y el email intentado**, en cada intento de login, sin ninguna condición.
  Eliminado; el catch de `\PDOException` (sí útil, errores de conexión) se mantuvo pero
  limpiado de la misma metadata de debug.
- Verificación final: `grep -rn "debug-session\|db_config\|hypothesisId"` en `app/` y
  `bootstrap/` → limpio.

---

### Tarea 2.4 — Cabeceras de seguridad (H8) ✅
**Contexto:** `public/.htaccess:38` solo tiene CSP `upgrade-insecure-requests`. Faltan `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, HSTS.

**Cambio:** añadir en `public/.htaccess` (Apache shared Neubox):
```apache
Header always set X-Frame-Options "SAMEORIGIN"
Header always set X-Content-Type-Options "nosniff"
Header always set Referrer-Policy "strict-origin-when-cross-origin"
Header always set Strict-Transport-Security "max-age=31536000; includeSubDomains"
```
Verificar que el módulo `mod_headers` esté disponible en Neubox (documentado en `docs/NEUBOX_FTP_DEPLOY_GUIDE.md`). CSP completa: evaluar más adelante (Livewire/Alpine usan inline scripts).

**Criterio de aceptación:** headers presentes en respuesta (verificar con `curl -I`).

**Test:** manual con `curl -I` contra entorno staging.

**Implementado (real):** tal cual lo planeado, los 4 headers agregados. **No verificado con
`curl -I` real** — no hay Apache corriendo en este entorno de desarrollo/sandbox. Pendiente
verificar en el próximo deploy a Neubox.

---

### Tarea 2.5 — Re-verificar autorización en acciones Livewire (H9) ✅
**Contexto:** componentes full-page (`app/Livewire/Admin/AdminBusinessSettings.php`, `app/Livewire/Manager/ManagerStaffCreate.php`, etc.) cargan vía ruta con `role:`, pero las actualizaciones de Livewire v3 pegan a `/livewire/update`, que por defecto solo lleva middleware `web` — no el `role:` de la ruta original. Si la acción (`save()`) no re-verifica, un usuario con sesión podría invocar la acción sin el rol.

**Cambio:**
1. **Primero confirmar** el comportamiento real: revisar `config/livewire.php` y si hay `Livewire::setUpdateRoute` con middleware persistente. Livewire v3 propaga middleware de la ruta para componentes montados en ruta SOLO si está configurado.
2. Si NO está garantizado: añadir verificación de autorización en `mount()` Y en cada acción sensible (`save()`, `delete()`, etc.) de componentes admin/manager/staff:
   ```php
   public function mount(): void {
       abort_unless(auth()->user()?->hasRoleInBusiness('NEGOCIO_ADMIN', auth()->user()->current_business_id), 403);
       // ...
   }
   ```
3. Patrón reutilizable: trait `AuthorizesBusinessRole` o usar `$this->authorize()` con Policy.

**Criterio de aceptación:** invocar la acción de un componente sin el rol (simulando request a `/livewire/update`) → 403.

**Test:** `tests/Feature/ManagerLivewireTest.php` (ampliar) — usuario sin rol llama acción → 403.

**Implementado (real):** confirmado EMPÍRICAMENTE (no solo leyendo `config/livewire.php`,
que no tiene `setUpdateRoute` custom) con un componente Livewire de prueba descartable:
`mount()` corre una sola vez; `boot()` corre en mount Y en cada `->call()` posterior
(confirmado con contadores: mount=1 siempre, boot=1→2 tras un solo `->call()`). Esto es lo que
hace a `boot()` el lugar correcto — no `mount()` como sugería el plan original.

Trait `app/Livewire/Concerns/AuthorizesBusinessRole.php` con `authorizeRoles(string ...$roles)`,
agregado en `boot()` de: `Admin/AdminBusinessSettings`, `Admin/AdminDashboard`,
`Admin/AdminStaffCreate`, `Admin/AdminStaffList` (NEGOCIO_ADMIN); `Manager/ManagerDashboard`,
`Manager/ManagerLocationDetail`, `Manager/ManagerReports`, `Manager/ManagerStaffCreate`,
`Manager/ManagerStaffList` (NEGOCIO_MANAGER). Los 3 componentes `Platform/*`
(`PlatformSettings`, `PlatformAdminCreate`, `PlatformAdminList`) NO usan este trait — su
autorización real no depende de `business_user_roles`/`current_business_id` (un
PLATAFORMA_ADMIN puede existir solo en la tabla `platform_admins`), así que se les agregó
`abort_unless(Gate::allows('platform-admin'), 403)` en `boot()`, reusando el Gate ya definido
en `AppServiceProvider`.

**Test:** intenté primero un test "usuario nunca autorizado llama `Livewire::test()` desde
cero" — funciona en producción pero choca con una rareza del arnés de testing de Livewire al
abortar durante el montaje inicial (un usuario real nunca llegaría ahí: sin GET exitoso no hay
snapshot firmado que enviar a `/livewire/update`). Test real, más representativo de la amenaza:
manager legítimo monta el componente, su rol se revoca a mitad de sesión (DB), la siguiente
`->call('save')` se bloquea — `ManagerLivewireTest::test_manager_staff_create_rechecks_role_on_every_action_call`.

---

## FASE 3 — Calidad de código y rendimiento

> **Estado: ✅ CERRADA — 2026-06-22.** Suite: 480/481 (1 fallo preexistente no relacionado).
> Dos tareas (3.4, 3.5) se desviaron del plan original tras verificar contra el código real:
> 3.4 NO eliminó los `Schema::has*` (rompía un test de schema legacy ya existente, mismo
> patrón de riesgo que se aprendió en la Fase 2); 3.5 NO implementó paginación real (el
> frontend JS espera un array plano, paginar habría roto el contrato de respuesta sin poder
> verificar un fix de JS en esta sesión). Ambas usaron una alternativa que logra la misma
> protección práctica sin el riesgo. Detalle en cada tarea.

### Tarea 3.1 — Rutas bulk rotas (H10) ✅
**Contexto:** `routes/api.php:148-149` apuntan a `AppointmentController@bulkCancel`/`bulkConfirm`, métodos que NO existen → 500 (BadMethodCall) al invocar.

**Cambio:** decidir e implementar:
- Si la feature se necesita: implementar `bulkCancel(Request)` y `bulkConfirm(Request)` en `app/Http/Controllers/Api/V1/AppointmentController.php` con validación de IDs, autorización por cada cita (Policy `update`/`cancel`), y transacción. Respetar permiso de negocio.
- Si no: eliminar ambas rutas.

**Criterio de aceptación:** no hay ruta que apunte a método inexistente; si se implementa, requiere permiso `cita.update` y respeta tenant.

**Test:** test de bulk con citas de otro tenant → 403; éxito para ADMIN.

**Implementado (real):** eliminadas. Antes de decidir, se verificó si la feature tenía algún
consumidor: `app/Livewire/Appointments/AppointmentsList.php:115,143` ya implementa
`bulkCancelAppointments()`/`bulkConfirmAppointments()` completos y en uso real por el panel
de negocio. Las rutas API rotas no tenían NINGÚN consumidor (ni Blade, ni JS, ni mobile) —
implementar una segunda versión REST de una feature que ya funciona habría sido duplicación
especulativa. Eliminadas del `business/*` group en `routes/api.php`.

---

### Tarea 3.2 — Bug `$user->name` (H11) ✅
**Contexto:** `app/Http/Controllers/Api/Auth/AuthController.php:73` el login devuelve `$user->name` (null; el modelo usa `nombre`). `register` (`:37`) sí usa `nombre`.

**Cambio:** cambiar `$user->name` → `$user->nombre` en la respuesta de `login()`.

**Criterio de aceptación:** respuesta de login incluye `name` con el nombre real.

**Test:** `AuthApiTest` — assert `response['user']['name']` == nombre del user.

**Implementado (real):** tal cual lo planeado. El test existente solo verificaba la
ESTRUCTURA del JSON (`'user' => ['id','name','email','telefono']`), nunca el VALOR — por eso
el bug pasó desapercibido. Se agregó `assertJsonPath('user.name', 'Juan Pérez')`.

---

### Tarea 3.3 — Manifest Vite en runtime (H12) ✅
**Contexto:** `bootstrap/app.php:88-130` el handler crea `public/build/manifest.json` falso en producción si falta. Enmascara fallos de deploy; assets rotos servidos como "ok".

**Cambio:** eliminar la creación de manifest en runtime. El manifest debe generarse en `npm run build` localmente y subirse por FTP (ya documentado en `docs/NEUBOX_FTP_DEPLOY_GUIDE.md`). Dejar solo un mensaje de error claro si falta.

**Criterio de aceptación:** ausencia de manifest → error explícito en logs, no creación silenciosa.

**Implementado (real):** tal cual lo planeado, con un hallazgo extra: la vista `errors.500`
que el código viejo referenciaba en su segundo fallback (`response()->view('errors.500', ...)`)
**no existe en el proyecto** (`resources/views/errors/` solo tiene `offline.blade.php`). Ese
camino, de haberse ejecutado, habría lanzado un "View not found" enmascarando el error real
con uno completamente distinto. Ahora simplemente loguea y relanza la excepción —
en producción (`APP_DEBUG=false`) Laravel ya muestra su página de error genérica, sin
necesidad de una vista propia.

---

### Tarea 3.4 — RoleMiddleware: introspección de schema (H13) ✅ (ajustada)
**Contexto:** `app/Http/Middleware/RoleMiddleware.php` ejecuta múltiples `Schema::hasTable()`/`hasColumn()` en CADA request (hot path). Lógica defensiva de migración que ya no aplica con schema estable.

**Cambio:** eliminar los `Schema::has*` asumiendo schema estable (las columnas `current_business_id`, `location_id`, `nombre` ya existen). Si se quiere mantener compatibilidad, cachear las capacidades una vez (ej. `Cache::rememberForever`). Simplificar la lógica de auto-asignación de `current_business_id`.

**Criterio de aceptación:** middleware no consulta `information_schema` por request; todos los tests de rol siguen verdes (`RoleMiddlewareLocationTest`, `ManagerRbacTest`, `RBACAdminTest`).

**Test:** suite RBAC existente debe pasar sin cambios de comportamiento.

**Implementado (real, distinto del plan):** **NO se eliminaron los `Schema::has*()`**. El plan
asumía "schema estable", pero `AdminDashboardRolesSectionTest::test_roles_section_supports_legacy_roles_schema_with_name_column`
dropea `business_user_roles`/`roles`/`permissions`/`role_permissions` a propósito y recrea
`roles` con columna `name` (no `nombre`) para simular un esquema legacy — y ese flujo pasa
por una ruta gateada con `role:PLATAFORMA_ADMIN`, es decir, por este mismo middleware. Eliminar
los guards habría roto ese test (mismo patrón de riesgo que `TenantScope` en la Fase 2,
Tarea 2.1). En vez de eso: se contó cuántas veces se repetía cada chequeo dentro de una sola
ejecución — `business_user_roles.deleted_at` se llamaba **4 veces** y `roles` (tabla) 2 veces.
Cada chequeo distinto ahora se resuelve una sola vez en variables locales y se reutiliza;
mismo comportamiento, ~7 queries de metadata menos por request que llega a este middleware.

---

### Tarea 3.5 — Endpoint público paginado + throttle (H14) ✅ (ajustada)
**Contexto:** `app/Http/Controllers/Api/Public/AvailabilityController.php:35-49` `businesses()` carga TODOS los negocios approved con servicios y locations, sin paginar, sin throttle, sin auth. DoS / lento al escalar.

**Cambio:**
1. Paginar (`->paginate(20)`) o limitar + filtros (ciudad/categoría).
2. Cachear el listado (`CacheService`) con TTL corto.
3. Añadir `throttle:30,1` a las rutas `public/availability/*` (`routes/api.php:36-40`).

**Criterio de aceptación:** respuesta paginada; throttle activo; tiempo de respuesta acotado con muchos negocios.

**Test:** `tests/Feature/Api/AvailabilityApiTest.php` — verificar paginación y 429 al exceder.

**Implementado (real, distinto del plan):** **NO se implementó `->paginate()`**.
`resources/js/availability.js:86` hace `this.businesses = json.data || []` — espera `data`
como array plano para un selector de filtros. La paginación de Laravel anida la respuesta
(`data: {data: [...], links:{...}, meta:{...}}`), lo que habría roto esa línea de JS sin
poder verificar un fix correspondiente en navegador dentro de esta sesión. En su lugar:
`->limit(100)` (acota el costo de la query sin cambiar la forma de la respuesta) +
`CacheService::remember('public.availability.businesses', 60, ...)` (absorbe picos de
tráfico, dato público idéntico para todos los visitantes) + `throttle:30,1` en las 3 rutas
`public/availability/*`. Test agregado en `AvailabilityPageTest` (no `AvailabilityApiTest`,
que cubre `/availability/slots`, un controlador distinto) en lugar de en el archivo que el
plan original mencionaba.

---

### Tarea 3.6 — ScopeByLocation: cachear rol (H15) ✅
**Contexto:** `app/Models/Scopes/ScopeByLocation.php:19` llama `hasRoleInBusiness()` (query a DB) en cada select de `Appointment`/`Employee`. Overhead N consultas.

**Cambio:** cachear si el usuario es MANAGER en el request actual (ej. propiedad memoizada en `User` o `Cache` por request), evitando re-query por cada modelo.

**Criterio de aceptación:** una sola resolución de rol por request; `LocationScopeTest` verde.

**Test:** `tests/Feature/LocationScopeTest.php` debe pasar; opcional assert de conteo de queries.

**Implementado (real):** memoizado con `app()->instance($cacheKey, ...)`, **no** con una
propiedad `static` en la clase del scope — un `static` filtraría el valor cacheado entre
métodos de test (todo un run de PHPUnit comparte un solo proceso PHP), pudiendo devolver un
booleano obsoleto de un test anterior con un `user_id` reciclado por `RefreshDatabase`. El
contenedor de Laravel sí se recrea por test (y por request real en PHP-FPM sin Octane), así
que es el lugar seguro para memoizar. Clave de cache incluye `user_id` + `current_business_id`.
Test de conteo de queries agregado: 2 queries a `Appointment`+`Employee` en el mismo request
→ exactamente 1 query de rol (antes serían 2).

---

## FASE 4 — Accesibilidad, i18n y validaciones MX

> **Estado: ✅ CERRADA — 2026-06-23.** Suite: 488/489 (1 fallo preexistente no relacionado).
> Auditoría completa cerrada (Fases 1-4). Esta fase encontró el hallazgo más grave de toda
> la auditoría, fuera del alcance original: `config/app.php` no existía, `APP_TIMEZONE` era
> inerte, runtime corría en UTC — rompiendo reservas same-day constantemente. Ver Tarea 4.2.

### Tarea 4.1 — Auditoría A11y WCAG 2.2 (H16) ✅
**Contexto:** no auditado a fondo. 15 vistas con `<table>`; formularios densos en reportes/admin. Usar skill `accessibility`.

**Cambio:** auditar y corregir en vistas prioritarias (`resources/views/livewire/reports/*`, `resources/views/livewire/manager/*`, formularios admin):
- `<label>` asociados a inputs.
- Contraste de color (Tailwind `text-gray-400` sobre fondo claro suele fallar).
- Roles ARIA en tablas/modales, navegación por teclado, foco visible.
- Estados vacíos y de error accesibles.

**Criterio de aceptación:** vistas prioritarias pasan auditoría axe/lighthouse sin errores críticos.

**Implementado (real):** no se corrió axe/lighthouse (no disponible en el sandbox); auditoría
manual por código + verificación en navegador real. Hallazgo clave: 26 vistas Livewire usan
`<label>` en todo el proyecto, solo 7 usan `for=`/`id=` — de las vistas prioritarias, 8 archivos
(`appointments-report`, `manager-location-detail`, `manager-reports`, `manager-staff-list`,
`admin-business-settings`, `admin-staff-list`, `platform-admin-list`, `platform-settings`)
tenían labels sin asociar; 3 formularios "Create" ya seguían el patrón correcto (usados de
referencia). Agregado `id`/`for` a ~20 pares + `aria-label` a 3 toggles cuyo texto descriptivo
vivía en un `<p>` hermano FUERA del `<label>` (accessible-name vacío) + `aria-label` dinámico al
select de cambio de rol sin ningún label en `admin-staff-list`. Verificado: sin imágenes sin
`alt`, sin botones solo-ícono sin texto accesible, sin `focus:outline-none` sin reemplazo.
Contraste de color NO verificado a fondo (requiere herramienta de medición real, no inspección
de clases Tailwind). Verificado en navegador real (`php artisan serve` + Playwright headless,
sesión autenticada) que `label[for]` resuelve a su `id` y que los `aria-label` se renderizan.

**Nota (no bloqueante):** al verificar clicks de cambio de pestaña en navegador headless, no se
disparó la actualización de Livewire pese a que `window.Livewire` cargaba bien (consola: "Detected
multiple instances of Alpine running"). No se confirmó si es bug real o artefacto de
`php artisan serve`/Vite dev (el entorno documentado usa Docker). El HTML generado por cada
pestaña SÍ se verificó correcto vía `Livewire::test()->set('activeTab', ...)->html()`, evitando
depender del click del navegador para cerrar esta tarea. Si se quiere descartar como bug real,
probar en Docker o producción.

---

### Tarea 4.2 — Validación MX y zona horaria (H17) ✅
**Contexto:** a confirmar. Citas en UTC; locations con `zona_horaria`. Usar skill `mx-validation`.

**Cambio:**
1. Verificar que `RegisterUserRequest`, `CreateStaffRequest`, perfiles validen teléfono `+52`, CP y RFC con reglas MX.
2. Confirmar conversión UTC→zona local consistente en vistas de citas/reportes.

**Criterio de aceptación:** validaciones MX aplicadas; fechas mostradas en zona de la sucursal.

**Implementado (real) — incluye el hallazgo más grave de toda la auditoría:**

1. **Validación MX (parte "esperada" de la tarea):** `app/Rules/MexicoPhoneRule.php` (formato
   `+52` + 10 dígitos + catálogo real de ladas, copiado de la skill `mx-validation`) y
   `app/Rules/MexicoPostalCodeRule.php` (5 dígitos en rango oficial por estado). Aplicadas a
   `RegisterUserRequest`, `CreateStaffRequest`, `BusinessProfile`, `LocationsList` (ninguno
   validaba formato antes, solo `string|max:N`). `UpdateClientProfileRequest` (el único que ya
   validaba algo, con regex simple `+52` + 10 dígitos) se migró al mismo Rule — mismo
   requisito de prefijo (no se debilitó, los tests negativos existentes lo confirman), más
   validación de lada real encima. RFC en `BusinessProfile` ya tenía regex correcta, sin tocar.
   CURP no se implementó — no existe ningún campo `curp` en el schema, habría sido especulativo.

2. **Zona horaria (parte "a confirmar" de la tarea) — resultó ser el hallazgo más grave de
   toda la auditoría, no listado en el alcance original:** `config/app.php` no existe en el
   proyecto. Confirmado con tinker que `config('app.timezone')` devolvía `'UTC'` pese a
   `.env`'s `APP_TIMEZONE=America/Mexico_City` — el framework cae a su default interno
   (`'UTC'`) cuando ese archivo de config no existe, ignorando el `.env` por completo.
   **Impacto real:** `StoreAppointmentRequest`/`RescheduleAppointmentRequest` usan
   `after:now`; con el runtime en UTC, una reserva para "hoy 2pm" se comparaba contra
   `now()` en UTC (6 horas adelante de la hora real de México) y se rechazaba como pasada
   cada vez que ya habían pasado las 14:00 UTC (~8am CDMX) — es decir, la mayor parte del día.
   Esto no es un edge case: cualquier reserva de tarde fallaba la mayoría de las mañanas.
   **Fix:** publicado `config/app.php` con `'timezone' => env('APP_TIMEZONE', 'UTC')` (Laravel
   12 minimal skeleton; de paso activa `APP_LOCALE`/`APP_FAKER_LOCALE`/`APP_MAINTENANCE_DRIVER`,
   igual de inertes). Verificado con tinker que `now()` y `date_default_timezone_get()` ahora
   sí reflejan `America/Mexico_City`. Además, `BookingPage::loadAvailableTimes()` y
   `bookAppointment()` parseaban fecha/hora con `Carbon::parse()` sin zona explícita — se
   corrigió para pasar `$location->zona_horaria` (mismo patrón ya correcto y existente en
   `AvailabilityService`), de modo que sucursales en zonas distintas a la default (Tijuana,
   Mazatlán) también guarden la hora exacta que el cliente seleccionó, no la hora "naive"
   interpretada con el huso global.
   **Decisión de alcance:** se ofreció al usuario elegir entre arreglar ahora, diferir como
   hallazgo nuevo, o un fix mínimo solo en la validación — eligió arreglar ahora dado que es
   el flujo más crítico del producto (reservar citas) y el bug se dispara con frecuencia.

**Test:** `BookingPageTimezoneTest` — confirma que `config('app.timezone')` resuelve
correctamente, que una reserva same-day-tarde ya no se rechaza como pasada, y que la hora
guardada coincide exactamente con la seleccionada para una sucursal en zona distinta
(América/Tijuana). `MexicoPostalCodeRuleTest` (Unit) + regresión de lada inválida y de
prefijo faltante en `AuthApiTest`.

---

## Cobertura de tests a agregar (transversal)

- `tests/Feature/Api/ReportsRbacTest.php` — H1.
- Ampliar `ScheduleApiTest` — H2 (cross-tenant + rol).
- Ampliar `AuthApiTest` — H3 (expiración/abilities), H4 (throttle), H11 (nombre).
- Ampliar `TenantIsolationTest` — H5.
- Ampliar `ManagerLivewireTest` — H9.
- Ampliar `AvailabilityApiTest` — H14.

Ejecutar `php artisan test` tras cada fase. Mantener verde la suite completa.

---

## Notas para Claude Code

- **No usar Spatie ni stancl/tenancy** — RBAC y multi-tenancy son custom (ver `CLAUDE.md`).
- Antes de tocar un modelo nuevo: confirmar `business_id` + Global Scope (ver skill `tenant-security`).
- Validación de entrada vía Form Requests, no inline (skill `agendaya-conventions`).
- Doble booking: patrón `lockForUpdate` + transacción ya correcto en `AppointmentService` (skill `booking-atomic`) — no romperlo.
- Actualizar `docs/CHANGELOG.md` y `README.md` al cerrar cada fase.
- Despliegue Neubox: sin SSH, FTP only (`docs/NEUBOX_FTP_DEPLOY_GUIDE.md`). `vendor/`, `public/build`, `.htaccess` se preparan localmente.

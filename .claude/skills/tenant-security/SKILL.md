---
name: tenant-security
description: Checklist de seguridad RBAC + multi-tenancy específico de AgendaYa — qué verificar antes de mergear cualquier modelo, endpoint o componente Livewire nuevo que toque datos de negocio.
---

## Qué hago

Verifico que código nuevo (modelo, controller, Livewire, Policy) respete el aislamiento multi-tenant y el RBAC custom de AgendaYa. No es una guía genérica de OWASP — son las reglas reales de este repo, con archivos concretos.

## Cuándo usarme

- Se crea un modelo Eloquent con datos de negocio (cualquier tabla con `business_id`)
- Se crea un endpoint API o ruta web nueva
- Se crea un componente Livewire que lista/edita datos de un negocio
- Se agrega un rol, permiso o regla de scoping nueva
- Se revisa un PR que toca `app/Models/`, `app/Http/Controllers/`, `app/Livewire/`, `app/Policies/`

## El problema real (no hipotético)

Este proyecto es single-database con `business_id` como columna de aislamiento. No hay un framework de tenancy (`stancl/tenancy` NO está instalado) que lo haga por ti — cada modelo es responsable de su propio scope. Un modelo sin Global Scope es una fuga de datos entre negocios: cualquier query directa (`Model::all()`, `Model::find($id)`) devuelve filas de TODOS los tenants si nadie filtra por `business_id`.

## Checklist obligatorio para un modelo nuevo con `business_id`

1. ¿Tiene columna `business_id` en su migración? Si maneja datos por sucursal, ¿tiene también `business_location_id` o `location_id`?
2. ¿Aplica un Global Scope que filtre por `auth()->user()->current_business_id`? Patrón real, copiado de `app/Models/Service.php`:
   ```php
   protected static function booted(): void
   {
       static::addGlobalScope('business', function (Builder $builder) {
           if (auth()->check() && auth()->user()->current_business_id) {
               $builder->where('business_id', auth()->user()->current_business_id);
           }
       });
   }
   ```
3. Si el modelo es relevante para `NEGOCIO_MANAGER` (gerente de sucursal), ¿aplica también `App\Models\Scopes\ScopeByLocation`? Ese scope filtra por `current_location_id` SOLO cuando el usuario tiene el rol `NEGOCIO_MANAGER` en ese negocio — no rompe el acceso de `NEGOCIO_ADMIN`/`PLATAFORMA_ADMIN`, que ven todas las sucursales.
4. ¿Existe una `*Policy` en `app/Policies/` para este modelo? Si no, créala — no autorices con un `if` suelto en el controller o componente Livewire. Ver `AppointmentPolicy`, `BusinessLocationPolicy`, `EmployeePolicy`, `ServicePolicy` como plantilla.
5. ¿El Form Request del endpoint valida `business_id`/`location_id` contra lo que el usuario autenticado puede tocar, en vez de confiar en lo que envía el cliente?

## RBAC: roles y permisos reales

5 roles jerárquicos (`app/Models/Role.php`, `nivel_jerarquia` 0→4): `USUARIO_FINAL`, `NEGOCIO_STAFF`, `NEGOCIO_MANAGER`, `NEGOCIO_ADMIN`, `PLATAFORMA_ADMIN`.

26 permisos con patrón `modulo.accion` (`database/seeders/RolesAndPermissionsSeeder.php`). Tablas: `roles`, `permissions`, `role_permissions`, `business_user_roles` (esta última lleva `business_id` + `location_id` opcional).

No reinventes queries de autorización — usa los métodos existentes en `app/Models/User.php`:

```php
$user->hasRoleInBusiness('NEGOCIO_MANAGER', $businessId, $locationId = null): bool
$user->hasPermissionInBusiness('servicio.update', $businessId, $locationId = null): bool
```

Si necesitas un permiso nuevo, agrégalo al seeder con el patrón `modulo.accion` y asígnalo a los roles correctos en `assignPermissionsToRoles()` — no lo hardcodees como string suelto en un `Gate::define`.

## Anti-patrones encontrados/evitar

- Query directa a un modelo con `business_id` sin pasar por el Global Scope (ej. dentro de un Job o comando Artisan que corre sin `auth()`, donde el scope no aplica — ahí filtra explícitamente por `business_id`).
- Controlador que confía en `$request->business_id` del payload en vez de `auth()->user()->current_business_id` para decidir qué negocio se edita.
- Componente Livewire que carga una colección con `Model::all()` en vez de la relación scoped (`$business->services` o el query ya filtrado).
- Permiso nuevo usado en código pero nunca seedeado — falla en silencio (la query de permiso simplemente no encuentra match y niega acceso; difícil de debuggear).

## Tests que debes añadir/actualizar

El repo ya tiene plantillas — no escribas desde cero:
- `tests/Feature/TenantIsolationTest.php` — aislamiento entre negocios distintos
- `tests/Feature/AppointmentRBACTest.php` — verificación de permisos por rol
- `tests/Feature/Api/ManagerCrossLocationSecurityTest.php` — un `NEGOCIO_MANAGER` de la sucursal A no debe ver/editar datos de la sucursal B
- `tests/Feature/LocationScopeTest.php` y `RoleMiddlewareLocationTest.php` — scoping por sucursal

Para un modelo/endpoint nuevo, el mínimo aceptable es: un test que confirme que un usuario del Negocio A no puede leer/escribir datos del Negocio B, y (si aplica) que un `NEGOCIO_MANAGER` de una sucursal no puede tocar otra sucursal del mismo negocio.

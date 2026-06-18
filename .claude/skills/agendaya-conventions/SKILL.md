---
name: agendaya-conventions
description: Convenciones de código reales del repo AgendaYa — estructura de Controllers/Requests/Resources/Services, patrones Livewire, testing, y trampas específicas (ColumnResolver, nombres de columna ES/EN). Úsalo antes de escribir código nuevo en el backend Laravel.
---

## Qué hago

Documento los patrones que ya existen en este repo, para que el código nuevo se vea como si lo hubiera escrito quien escribió el resto — no para imponer un estilo genérico de Laravel.

## Cuándo usarme

- Se agrega un endpoint API nuevo (Controller + Form Request + Resource)
- Se agrega un componente Livewire nuevo
- Se agrega lógica de negocio no trivial (¿va en el modelo, en un Service, o en el controller?)
- Se escribe un test Feature/Unit nuevo
- Algo falla raro con nombres de columna de roles/permisos

## Trampa #1: nombres de columna de `roles`/`permissions` no son fijos

`app/Support/ColumnResolver.php` existe porque la columna de nombre en `roles`/`permissions` es `nombre` en algunas migraciones y `name` en datos cargados por SQL directo. **Nunca hardcodees `->where('nombre', ...)` o `->where('name', ...)` en queries contra esas tablas** — usa:

```php
use App\Support\ColumnResolver;

$roleCol = ColumnResolver::roleNameColumn();       // 'nombre' o 'name' según el esquema real
$permCol = ColumnResolver::permissionNameColumn();
Role::where($roleCol, 'NEGOCIO_MANAGER')->first();
```

Si ves un query roto contra `roles`/`permissions` con un nombre de columna que "debería" existir pero no, esta es la causa más probable.

## Capas: dónde va la lógica

- **Controller** (`app/Http/Controllers/Api/V1|Manager|Auth|Public/`): solo orquesta — valida con Form Request, llama al Service o al modelo, devuelve un Resource. Si tu controller tiene más de ~20 líneas de lógica, esa lógica probablemente debería ser un Service.
- **Service** (`app/Services/`): lógica de negocio reusable (`AvailabilityService`, `AppointmentService`, `AuditService`, `CacheService`, `LocationReportService`, `ReportsService`, `StaffManagementService`). Si tu feature nueva tiene reglas de negocio no triviales o se va a llamar desde más de un controller/componente, créale un Service.
- **Policy** (`app/Policies/`): autorización a nivel de recurso. Ver skill `tenant-security` para el detalle de qué debe verificar.
- **Form Request** (`app/Http/Requests/<Dominio>/Store*Request.php`, `Update*Request.php`): toda validación de entrada de API vive aquí, no inline en el controller. Sigue la convención de carpeta por dominio (`Appointment/`, `Employee/`, `Schedule/`, `Service/`, `Auth/`).
- **API Resource** (`app/Http/Resources/`): toda respuesta JSON pasa por un Resource, nunca se devuelve un modelo Eloquent crudo con `response()->json($model)`.

## Livewire

- Un componente por archivo en `app/Livewire/<Dominio>/`, vista hermana 1:1 en `resources/views/livewire/<dominio>/` (kebab-case del nombre de clase).
- Traits compartidos en `app/Livewire/Concerns/` — ej. `UsesBusinessLayout` para renderizar dentro del layout `layouts.business` con título/sección configurables:
  ```php
  use App\Livewire\Concerns\UsesBusinessLayout;
  class MiComponente extends Component {
      use UsesBusinessLayout;
      public function render() {
          return $this->renderInBusinessLayout('livewire.mi-dominio.mi-componente', [...], title: 'Mi Título');
      }
  }
  ```
  Antes de escribir tu propio `->layout(...)` a mano, revisa si el trait ya cubre el caso.
- Componentes de `Manager/` siguen el patrón `mount()` carga datos iniciales + `updated<Prop>()` para reactividad en búsquedas/filtros (ver `ManagerStaffList.php`).

## Testing

PHPUnit, no Pest (ver `CLAUDE.md`). Convenciones reales:
- `actingAs($user)` para simular contexto autenticado — el multi-tenancy depende de `auth()->user()->current_business_id`, así que un test sin `actingAs` correcto no está probando el aislamiento real.
- Factories en `database/factories/` para construir escenarios (negocio + sucursales + staff + citas) en vez de seeders pesados dentro del test.
- Convención de nombre de archivo: `<Dominio><Aspecto>Test.php` (ej. `AppointmentRBACTest`, `LocationKpisTest`, `ManagerCrossLocationSecurityTest`) — agrupa por dominio+aspecto, no un único `FeatureTest.php` gigante.
- Antes de escribir un test desde cero, busca en `tests/Feature/` un archivo del mismo dominio — es más rápido extender un test existente que inventar la configuración de negocio/usuario desde cero.

## Idioma: qué va en español y qué en inglés

- Nombres de tabla, columna y mensajes de validación/error visibles al usuario: **español** (`fecha_hora_inicio`, `buffer_pre_minutos`, "El teléfono debe tener 10 dígitos").
- Nombres de clase, método, variable PHP: **inglés** estándar Laravel (`AvailabilityService`, `generateSlots()`).
- Si un archivo ya mezcla ambos (común en este repo), sigue el patrón del archivo que estás editando en vez de "corregir" el idioma — no es inconsistencia accidental, es la convención establecida.

# NEGOCIO_ADMIN Full Suite — Implementation Plan

## Overview

3 nuevas áreas para NEGOCIO_ADMIN (nivel 3): **Admin Staff Management** (multi-sucursal), **Admin Dashboard** (KPIs tenant-wide), **Business Settings** (reglas booking, branding). Todos usan `UsesBusinessLayout` trait siguiendo el patrón de `Manager/*` y `Staff/*`.

---

## 1. Archivos a Crear

### Livewire Components (4)
| Archivo | Propósito |
|---------|-----------|
| `app/Livewire/Admin/AdminDashboard.php` | Dashboard con KPIs business-wide |
| `app/Livewire/Admin/AdminStaffList.php` | Lista de staff multi-sucursal con role dropdown |
| `app/Livewire/Admin/AdminStaffCreate.php` | Form crear staff con location + role selector |
| `app/Livewire/Admin/AdminBusinessSettings.php` | Config negocio (booking rules, branding) |

### Blade Views (4)
| Archivo | Propósito |
|---------|-----------|
| `resources/views/livewire/admin/admin-dashboard.blade.php` | Dashboard UI |
| `resources/views/livewire/admin/admin-staff-list.blade.php` | Staff list + role dropdown + remove |
| `resources/views/livewire/admin/admin-staff-create.blade.php` | Form crear staff |
| `resources/views/livewire/admin/admin-business-settings.blade.php` | Settings form con 3 secciones |

### Tests (4)
| Archivo | Propósito |
|---------|-----------|
| `tests/Feature/Admin/AdminStaffManagementTest.php` | CRUD staff, cross-location, RBAC |
| `tests/Feature/Admin/AdminDashboardTest.php` | Dashboard KPI access |
| `tests/Feature/Admin/AdminBusinessSettingsTest.php` | Settings CRUD, meta JSON |
| `tests/Feature/Admin/RBACAdminTest.php` | Route-level RBAC |

---

## 2. Archivos a Modificar

### `app/Services/StaffManagementService.php`
- `getAvailableRolesForAdmin()` — retorna STAFF + USUARIO_FINAL + MANAGER
- `addStaffToLocation()` — nuevo param `?string $roleName = null`
- `updateStaffRole()` — nuevo param `bool $isAdmin = false` (bypassea level guard)
- `removeStaffFromLocation()` — nuevo param `bool $isAdmin = false` (permite remover MANAGER)

### `routes/web.php`
- Nuevo subgrupo `business/admin/` con middleware `role:NEGOCIO_ADMIN`
- 4 rutas: dashboard, staff, staff/create, settings
- Redirect en `/dashboard` para NEGOCIO_ADMIN → `business.admin.dashboard`

### `resources/views/layouts/business.blade.php`
- Sidebar: nueva sección "Administración" con Dashboard, Staff Management, Configuración
- Breadcrumbs para 4 rutas admin (dashboard, staff, staff.create, settings)
- Atajos teclado: Alt+U (Staff), Alt+O (Settings)
- Detección `$isAdmin`, `$isAdminRoute`

---

## 3. Detalle Componentes

### StaffManagementService
```php
getAvailableRolesForAdmin(): Collection  // STAFF + FINAL + MANAGER
addStaffToLocation(..., ?string $roleName = null): BusinessUserRole
updateStaffRole(..., bool $isAdmin = false): BusinessUserRole
removeStaffFromLocation(..., bool $isAdmin = false): bool
```

### AdminStaffList
- Renderiza todos los `BusinessUserRole` del negocio con nivel <= 3
- Search por nombre/email
- Role dropdown con `wire:change="changeRole(assignmentId, newRoleId)"`
- Remove con `wire:confirm`
- Ubicación visible como badge

### AdminStaffCreate
- Form: nombre, email, teléfono
- Location selector (todas las sucursales activas)
- Role selector (STAFF / USUARIO_FINAL / MANAGER)
- Validate + `addStaffToLocation()` → redirect a staff list

### AdminDashboard
- Period selector (today/week/month/year)
- KPIs: total appointments, revenue, unique clients, occupancy rate, cancellation rate
- Revenue trend chart
- Today's appointments (all locations)
- Employee performance table
- Recent activity (audit log)

### AdminBusinessSettings
- Settings stored en `businesses.meta` JSON
- 3 secciones: Booking Rules, Cancellation Policies, Branding
- Booking: min notice, max days ahead, auto-confirm
- Cancellation: free period, late cancel fee %, require reason
- Branding: primary_color, accent_color, custom logo

---

## 4. Tests (esperados)

| Suite | Tests | Aserciones |
|-------|-------|------------|
| AdminStaffManagementTest | 9 | CRUD staff, assign manager, cross-location, role validation |
| AdminDashboardTest | 5 | View, KPIs, employee perf, today apts, RBAC |
| AdminBusinessSettingsTest | 7 | View, update booking/cancellation/branding, persist, defaults, validation |
| RBACAdminTest | 4 | STAFF/MANAGER/FINAL can't access, ADMIN can |

Total: ~25 tests nuevos

---

## 5. Orden de Ejecución

```
1. StaffManagementService (foundation — otros dependen)
2. Livewire components (paralelo: StaffList + StaffCreate)
3. Blade views (paralelo con #2)
4. Routes + Layout (sidebar, breadcrumbs, shortcuts)
5. Tests
```

---

## 6. Verificación

- `php artisan test tests/Feature/Admin/` — todos pasan
- Login como NEGOCIO_ADMIN → sidebar muestra "Administración"
- Admin puede crear NEGOCIO_MANAGER desde el panel
- Settings persisten en `businesses.meta`
- `/business/admin/*` retorna 403 para STAFF y MANAGER
- Suite completa: 0 regresiones

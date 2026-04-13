# Plan de desarrollo por fases — Rol NEGOCIO_MANAGER

## Objetivo

Definir e implementar el alcance funcional completo de **NEGOCIO_MANAGER** (gerente de sucursal), asegurando que el rol opere con aislamiento real por sucursal, panel web útil para operación diaria y métricas accionables.

## Estado actual resumido

- El rol `NEGOCIO_MANAGER` existe y ya tiene permisos en RBAC.
- Hay módulos web funcionales (citas, empleados, servicios, horarios, reportes).
- El scope hoy se aplica principalmente por `business_id`.
- La base de producción ya incluye `business_user_roles.location_id`, por lo que se puede completar el aislamiento por sucursal.

## Alcance del rol NEGOCIO_MANAGER

Incluye:
- Operación de su sucursal: citas, agenda, empleados, horarios, excepciones y reportes.
- Lectura de servicios y datos del negocio (según política definida).
- KPIs operativos/comerciales de su sucursal.

No incluye:
- Administración total del negocio multi-sucursal.
- Configuración global de plataforma.
- Gestión de pagos de plataforma (si aplica a otro rol).

---

## Fase 0 — Hardening de datos y RBAC por sucursal

### Backend / Base de datos
1. Estandarizar contrato de datos del rol:
   - `business_user_roles`: `user_id`, `business_id`, `role_id`, `location_id`.
2. Validar integridad:
   - `location_id` debe pertenecer al `business_id` asignado.
3. Definir query base de autorización por sucursal:
   - `user_id + business_id + role + location_id`.

### Entregables
- Reglas de asignación de manager documentadas.
- Script SQL de validación de inconsistencias (roles sin sucursal, sucursal cruzada).

### Criterio de aceptación
- No existe NEGOCIO_MANAGER activo sin `location_id` válido.

---

## Fase 1 — Enforcement técnico del scope por sucursal

### Backend
1. Middleware y políticas:
   - Extender `RoleMiddleware` / `PermissionMiddleware` para considerar `location_id` cuando el rol sea manager.
2. Controllers y Services:
   - Aplicar filtros por sucursal en consultas críticas (`appointments`, `employees`, `schedule_*`, `reports`).
3. Form Requests:
   - Reemplazar `authorize(): true` pendientes por validaciones de permiso reales.
4. Auditoría:
   - Loggear `user_id`, `business_id`, `location_id` en acciones de manager.

### Entregables
- Matriz de endpoints con regla de acceso por sucursal.
- Pruebas de seguridad de acceso cruzado entre sucursales.

### Criterio de aceptación
- Un manager no puede leer/modificar información fuera de su sucursal.

---

## Fase 2 — Interfaces core del manager (frontend web)

### UI/UX
1. Dashboard de sucursal (home del manager).
2. Módulos operativos:
   - Citas (lista/calendario/detalle/cambio de estado).
   - Empleados (CRUD según permisos definidos).
   - Horarios y excepciones.
   - Clientes (lectura operativa).
3. Estados UX:
   - Loading, empty states, errores y mensajes de permiso denegado.

### Entregables
- Navegación por rol con menú limpio para manager.
- Vistas optimizadas para flujo diario (apertura de agenda, atención, cierre).

### Criterio de aceptación
- Un manager puede operar su sucursal completa desde el panel sin depender de NEGOCIO_ADMIN.

---

## Fase 3 — Dashboard y KPIs de sucursal

### KPIs mínimos recomendados
1. Citas del día / semana / mes.
2. Tasa de ocupación.
3. Tasa de cancelación.
4. Tasa de no-show.
5. Ingresos por período.
6. Ticket promedio.
7. Servicios top.
8. Productividad por empleado.
9. Clientes nuevos vs recurrentes.

### Backend analítico
- Queries agregadas por `business_id + location_id`.
- Cache por período con invalidación al cambio de citas/horarios.

### Entregables
- Dashboard visual con filtros por período.
- Endpoint/API interna de métricas de sucursal.

### Criterio de aceptación
- KPIs coherentes contra datos de citas reales y sin mezclar otras sucursales.

---

## Fase 4 — Gestión de usuarios operativos de sucursal

### Funcionalidad
1. Alta y edición de personal operativo (staff).
2. Asignación/reasignación controlada de usuarios a sucursal.
3. Flujo de invitación y activación de cuenta.
4. Trazabilidad de cambios de rol.

### Seguridad
- Restricción de escalación de privilegios:
  - Manager no debe asignar roles superiores.

### Entregables
- Pantalla de “Usuarios de sucursal”.
- Reglas de negocio documentadas para asignaciones.

### Criterio de aceptación
- Todas las altas/ediciones de usuarios respetan jerarquía y scope.

---

## Fase 5 — Reportes operativos y exportables

### Módulos de reporte
1. Reporte de citas (estado, servicio, empleado, rango de fecha).
2. Reporte de ingresos.
3. Reporte de desempeño de empleados.
4. Reporte de cancelaciones/no-show con causas.

### Exportación
- CSV/XLSX de reportes filtrados por sucursal.

### Entregables
- Pantalla de reportes + export.
- Definición de columnas estándar por reporte.

### Criterio de aceptación
- Exportes consistentes con filtros aplicados y sin fuga de datos de otras sucursales.

---

## Fase 6 — Calidad, seguridad y salida a producción

### QA técnico
1. Tests unitarios y feature para permisos por sucursal.
2. Casos de regresión RBAC (manager vs admin vs staff).
3. Pruebas E2E de flujos críticos:
   - operar agenda
   - gestionar empleados
   - consultar KPIs

### Operación
- Checklist de release y smoke tests post-deploy.
- Monitoreo de endpoints críticos y errores 403/422.

### Criterio de aceptación
- Flujo completo del manager estable en producción con controles de acceso correctos.

---

## Backlog técnico recomendado

1. Crear `ScopeByLocation` reutilizable para modelos controlados por sucursal.
2. Normalizar policy checks en controllers API y Livewire actions.
3. Consolidar catálogo de permisos efectivos del manager (evitar duplicidad doc/código).
4. Unificar naming de columnas de roles (`name` vs `nombre`) en estrategia de compatibilidad.

## Dependencias clave

- Confirmar política final de permisos sobre servicios para manager (solo lectura o edición parcial).
- Definir si manager puede editar perfil de negocio o solo datos de sucursal.
- Alinear reportes financieros con fuente de verdad de pagos (cuando entre fase de cobros).

## Métricas de éxito del plan

1. 0 accesos cross-sucursal en pruebas de seguridad.
2. Reducción de tiempo operativo diario del manager (agenda + seguimiento).
3. Cobertura de pruebas RBAC por sucursal en módulos críticos.
4. Adopción del dashboard por usuarios manager (uso semanal).


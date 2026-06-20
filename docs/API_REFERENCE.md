# AgendaYa — Referencia de API v1

API REST para la app móvil (Flutter) y clientes web. Base URL: `/api/v1`.

## Autenticación

Tokens **Bearer** vía Laravel Sanctum. Tras `login`/`register` se devuelve un `token`; envíalo en cada request protegido:

```
Authorization: Bearer {token}
Accept: application/json
```

Multi-tenant: las operaciones de negocio actúan sobre el **negocio activo** del usuario (`current_business_id`). El token define el contexto; no se pasa `business_id` en la mayoría de endpoints de gestión.

## Formato de errores

Todas las rutas `api/*` devuelven JSON (sin importar el header `Accept`).

| Código | Significado |
|--------|-------------|
| `401` | No autenticado (token ausente/ inválido) |
| `403` | Sin permiso (RBAC) o recurso de otro tenant |
| `404` | Recurso no encontrado — `{ "message": "Recurso no encontrado", "code": "NOT_FOUND" }` |
| `409` | Conflicto (slot ya reservado) |
| `422` | Validación — `{ "message": "...", "errors": { "campo": ["..."] } }` |

Errores de negocio incluyen un `code` legible: `EMAIL_NOT_VERIFIED`, `EMPLOYEE_HAS_FUTURE_APPOINTMENTS`, `SERVICE_HAS_EMPLOYEES`, `INVALID_STATE_TRANSITION`, `SLOT_NOT_AVAILABLE`.

## RBAC

5 roles (`USUARIO_FINAL`, `NEGOCIO_STAFF`, `NEGOCIO_MANAGER`, `NEGOCIO_ADMIN`, `PLATAFORMA_ADMIN`). Cada endpoint de gestión exige un permiso `modulo.accion` evaluado contra el negocio activo. Un `403` sin cuerpo de validación = falta de permiso.

---

## Auth y verificación

| Método | Ruta | Auth | Descripción |
|--------|------|------|-------------|
| POST | `/auth/register` | — | Registrar usuario. Devuelve `token` y `user.email_verified=false`. **Envía correo de verificación.** |
| POST | `/auth/login` | — | Login. Devuelve `token`. |
| POST | `/auth/logout` | Bearer | Revoca el token actual. |
| GET | `/user/profile` | Bearer | Perfil del usuario (incluye `email_verified_at`). |
| GET | `/auth/email/verify/{id}/{hash}` | URL firmada | Verifica el correo (enlace del email). |
| POST | `/auth/email/verification-notification` | Bearer | Reenvía el correo de verificación (throttle 6/min). |

**Registro** `POST /auth/register`
```json
{ "name": "Ana", "email": "ana@x.mx", "password": "secreto12", "password_confirmation": "secreto12", "telefono": "+525511112222" }
```

> ⚠️ Reservar una cita exige correo verificado. Si no, `POST /appointments` responde `403 { "code": "EMAIL_NOT_VERIFIED" }`.

---

## Negocios (descubrimiento público — sin auth)

| Método | Ruta | Descripción |
|--------|------|-------------|
| GET | `/businesses` | Lista de negocios aprobados. Filtros: `category`, `search`, `location`, `sort` (`recent\|rating\|name`), `per_page`. |
| GET | `/businesses/{id}` | Detalle del negocio. |
| GET | `/businesses/by-slug/{slug}` | Detalle por slug. |
| GET | `/businesses/{id}/services` | Servicios del negocio. |
| GET | `/businesses/filters/categories` · `/businesses/filters/cities` | Catálogos de filtros. |

## Gestión del negocio activo (Bearer)

| Método | Ruta | Permiso / rol | Descripción |
|--------|------|---------------|-------------|
| POST | `/business` | usuario autenticado | **Onboarding**: crea el negocio (`estado=pending`) y deja al usuario como `NEGOCIO_ADMIN`. |
| GET | `/business` | rol en el negocio | Datos del negocio activo. |
| PUT/PATCH | `/business` | `NEGOCIO_ADMIN` | Actualiza datos. `estado` (aprobación) **no** es editable aquí. |
| DELETE | `/business` | `NEGOCIO_ADMIN` + `negocio.delete` | Soft delete. |

`POST /business` (campos obligatorios: `nombre`, `telefono`, `email`, `categoria`):
```json
{ "nombre": "Barbería El Corte", "telefono": "+525512345678", "email": "hola@elcorte.mx", "categoria": "peluqueria", "rfc": "XAXX010101000" }
```

## Sucursales (Bearer)

| Método | Ruta | Permiso | Notas |
|--------|------|---------|-------|
| GET | `/locations` | `sucursal.read` | Filtros `activo`, `search`; sort `nombre\|ciudad\|created_at`. |
| POST | `/locations` | `sucursal.create` (`NEGOCIO_ADMIN`) | Crea en el negocio activo. |
| GET | `/locations/{location}` | policy `view` | |
| PUT/PATCH | `/locations/{location}` | policy `update` (admin o manager de la sucursal) | |
| DELETE | `/locations/{location}` | `sucursal.delete` (`NEGOCIO_ADMIN`) | Soft delete. |

Obligatorios al crear: `nombre`, `direccion`, `ciudad`, `estado`, `codigo_postal` (5 dígitos). `zona_horaria` por defecto `America/Mexico_City`.

## Servicios (Bearer)

| Método | Ruta | Permiso |
|--------|------|---------|
| GET | `/services` | `servicio.read` — filtros `activo`, `search`; sort `nombre\|precio\|duracion_minutos\|created_at` |
| POST | `/services` | `servicio.create` |
| GET | `/services/{service}` | `servicio.read` |
| PUT/PATCH | `/services/{service}` | `servicio.update` |
| DELETE | `/services/{service}` | `servicio.delete` — bloquea si tiene empleados (`SERVICE_HAS_EMPLOYEES`) |

## Empleados (Bearer)

| Método | Ruta | Permiso |
|--------|------|---------|
| GET | `/employees` | `empleado.read` — filtros `estado`, `search`, `service_id`; sort `nombre\|estado\|created_at` |
| POST | `/employees` | `empleado.create` — requiere `service_ids[]` |
| GET | `/employees/{employee}` | `empleado.read` |
| PUT/PATCH | `/employees/{employee}` | `empleado.update` |
| DELETE | `/employees/{employee}` | `empleado.delete` — bloquea si tiene citas futuras activas (`EMPLOYEE_HAS_FUTURE_APPOINTMENTS`, 422) |

## Horarios y excepciones (Bearer)

| Método | Ruta | Permiso |
|--------|------|---------|
| GET | `/locations/{location}/schedules` | `sucursal.read` |
| POST | `/locations/{location}/schedules` | `sucursal.update` — upsert por `dia_semana` |
| PUT | `/schedules/{template}` | `sucursal.update` |
| GET | `/locations/{location}/exceptions` | `sucursal.read` — filtros `fecha_desde`, `fecha_hasta`, `tipo` |
| POST | `/locations/{location}/exceptions` | `sucursal.update` |
| PUT | `/exceptions/{exception}` | `sucursal.update` |
| DELETE | `/exceptions/{exception}` | `sucursal.update` |

## Disponibilidad (público)

| Método | Ruta | Descripción |
|--------|------|-------------|
| GET | `/availability/slots` | Slots para `business_id`, `service_id`, `location_id`, `fecha`. |
| GET | `/public/availability/businesses` · `/summary` · `/day` | Discovery de disponibilidad (vista standalone). |

## Citas

**Como cliente (`USUARIO_FINAL`)**

| Método | Ruta | Notas |
|--------|------|-------|
| GET | `/appointments` | Mis citas. Filtros `estado`, `futuras`, `pasadas`. |
| POST | `/appointments` | Reservar. **Exige correo verificado.** Lock pesimista anti doble-booking. |
| GET | `/appointments/{id}` | Detalle (policy `view`). |
| PATCH | `/appointments/{id}/cancel` | Cancelar (policy `cancel`). |
| GET | `/my/appointments` · `/my/appointments/{id}` | Listado/detalle enriquecido. |
| PATCH | `/my/appointments/{id}/cancel` · `/reschedule` | Cancelar / reagendar. |
| GET | `/my/appointments/export.ics` | Exportar a calendario (iCal). |

**Como staff/negocio**

| Método | Ruta | Permiso |
|--------|------|---------|
| PATCH | `/appointments/{appointment}` | `update` (policy) — cambia estado / notas internas |
| POST | `/business/appointments/bulk-cancel` | `cita.update` — body `{ "appointment_ids": [..], "motivo_cancelacion": "..." }` |
| POST | `/business/appointments/bulk-confirm` | `cita.update` — body `{ "appointment_ids": [..] }` |

Respuesta bulk: `{ "procesadas": [...], "omitidas": [{ "id", "motivo" }], "total_procesadas", "total_omitidas" }`. Omite citas de otro tenant o con transición inválida.

Transiciones de estado válidas: `pending → confirmed|cancelled`; `confirmed → completed|cancelled|no_show`. Inválida → `422 INVALID_STATE_TRANSITION`.

## Subida de imágenes (Bearer, multipart/form-data)

| Método | Ruta | Permiso | Campo |
|--------|------|---------|-------|
| POST | `/uploads/business-logo` | `NEGOCIO_ADMIN` | `imagen` (jpg/png/webp, ≤2 MB) |
| POST | `/uploads/employee-avatar/{employee}` | `empleado.update` | `imagen` |

Respuesta: `{ "message", "url", "data": { ...recurso } }`. La `url` queda guardada en `logo_url` / `avatar_url`. Requiere disco `public` enlazado (`php artisan storage:link` o symlink manual en deploy).

## Manager (rol `NEGOCIO_MANAGER`)

Bajo `/manager`: gestión de staff (`/manager/staff`), métricas y reportes de su sucursal (`/manager/dashboard`, `/manager/kpis`, `/manager/reports/*`, `/manager/export/*`).

## Reportes del negocio (Bearer)

Bajo `/business`: `/dashboard`, `/reports/appointments`, `/reports/services`, `/reports/chart-data`, `/export/appointments`, `/export/employees` (CSV).

## Notificaciones (Bearer)

`/my/notifications` — `PATCH mark-all-read`, `PATCH {id}/read`, `PATCH preferences`.

---

> Generado para la beta cerrada. Lista completa de rutas: `php artisan route:list --path=api`.

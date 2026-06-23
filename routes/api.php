<?php

use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\Public\AvailabilityController as PublicAvailabilityController;
use App\Http\Controllers\Api\Public\BusinessController;
use App\Http\Controllers\Api\V1\AppointmentController;
use App\Http\Controllers\Api\V1\AvailabilityController;
use App\Http\Controllers\Api\V1\EmployeeController;
use App\Http\Controllers\Api\V1\ScheduleController;
use App\Http\Controllers\Api\V1\ServiceController;
use App\Http\Controllers\Api\ReportsController;
use App\Http\Controllers\Manager\StaffController;
use App\Http\Controllers\Manager\LocationMetricsController;
use App\Http\Controllers\Manager\LocationReportsController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Rutas públicas
Route::prefix('v1')->group(function () {
    // Autenticación móvil
    Route::middleware('throttle:6,1')->group(function () {
        Route::post('/auth/register', [AuthController::class, 'register']);
        Route::post('/auth/login', [AuthController::class, 'login']);
    });
    
    // Búsqueda de negocios (público)
    Route::get('/businesses', [BusinessController::class, 'index']);
    Route::get('/businesses/filters/categories', [BusinessController::class, 'categories']);
    Route::get('/businesses/filters/cities', [BusinessController::class, 'cities']);
    Route::get('/businesses/by-slug/{slug}', [BusinessController::class, 'showBySlug']);
    Route::get('/businesses/{id}', [BusinessController::class, 'show']);
    Route::get('/businesses/{id}/services', [BusinessController::class, 'services']);
    
    // Disponibilidad pública (sin autenticación)
    Route::get('/availability/slots', [AvailabilityController::class, 'slots']);

    // Discovery de disponibilidad (vista standalone /disponibilidad)
    Route::prefix('public/availability')->middleware('throttle:30,1')->group(function () {
        Route::get('businesses', [PublicAvailabilityController::class, 'businesses']);
        Route::get('summary', [PublicAvailabilityController::class, 'summary']);
        Route::get('day', [PublicAvailabilityController::class, 'day']);
    });
});

// Rutas protegidas con Sanctum
Route::middleware('auth:sanctum')->group(function () {
    // Usuario autenticado
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    // API v1
    Route::prefix('v1')->group(function () {
        // Logout
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/user/profile', [AuthController::class, 'profile']);

        // Mis citas (USUARIO_FINAL)
        Route::prefix('my')->name('api.my.')->group(function () {
            Route::get('appointments/export.ics', [\App\Http\Controllers\Api\V1\MyAppointmentsController::class, 'exportIcal'])->name('appointments.export.ical');
            Route::get('appointments', [\App\Http\Controllers\Api\V1\MyAppointmentsController::class, 'index'])->name('appointments.index');
            Route::get('appointments/{id}', [\App\Http\Controllers\Api\V1\MyAppointmentsController::class, 'show'])->name('appointments.show');
            Route::patch('appointments/{id}/cancel', [\App\Http\Controllers\Api\V1\MyAppointmentsController::class, 'cancel'])->name('appointments.cancel');
            Route::patch('appointments/{id}/reschedule', [\App\Http\Controllers\Api\V1\MyAppointmentsController::class, 'reschedule'])->name('appointments.reschedule');
        });

        // Notificaciones (USUARIO_FINAL)
        Route::prefix('my/notifications')->name('api.my.notifications.')->group(function () {
            Route::get('unread-count', [\App\Http\Controllers\Api\V1\NotificationController::class, 'unreadCount'])->name('unread_count');
            Route::get('recent', [\App\Http\Controllers\Api\V1\NotificationController::class, 'recent'])->name('recent');
            Route::patch('mark-all-read', [\App\Http\Controllers\Api\V1\NotificationController::class, 'markAllRead'])->name('mark_all_read');
            Route::patch('{id}/read', [\App\Http\Controllers\Api\V1\NotificationController::class, 'markAsRead'])->name('read');
            Route::get('preferences', [\App\Http\Controllers\Api\V1\NotificationController::class, 'getPreferences'])->name('preferences');
            Route::patch('preferences', [\App\Http\Controllers\Api\V1\NotificationController::class, 'updatePreferences'])->name('preferences.update');
            Route::get('', [\App\Http\Controllers\Api\V1\NotificationController::class, 'index'])->name('index');
        });

        // Citas
        Route::apiResource('appointments', AppointmentController::class)->only(['index', 'store', 'show', 'update'])->names([
            'index' => 'api.appointments.index',
            'store' => 'api.appointments.store',
            'show' => 'api.appointments.show',
            'update' => 'api.appointments.update',
        ]);
        Route::patch('/appointments/{appointment}/cancel', [AppointmentController::class, 'cancel'])->name('api.appointments.cancel');

        // Servicios
        Route::apiResource('services', ServiceController::class)->names([
            'index' => 'api.services.index',
            'store' => 'api.services.store',
            'show' => 'api.services.show',
            'update' => 'api.services.update',
            'destroy' => 'api.services.destroy',
        ]);

        // Empleados
        Route::apiResource('employees', EmployeeController::class)->names([
            'index' => 'api.employees.index',
            'store' => 'api.employees.store',
            'show' => 'api.employees.show',
            'update' => 'api.employees.update',
            'destroy' => 'api.employees.destroy',
        ]);

        // Horarios de sucursales (solo ADMIN/MANAGER - cambia disponibilidad de toda la sucursal)
        Route::prefix('locations/{location}')->middleware('role:NEGOCIO_ADMIN,NEGOCIO_MANAGER')->group(function () {
            // Templates (horarios base)
            Route::get('/schedules', [ScheduleController::class, 'indexTemplates']);
            Route::post('/schedules', [ScheduleController::class, 'storeTemplate']);

            // Excepciones
            Route::get('/exceptions', [ScheduleController::class, 'indexExceptions']);
            Route::post('/exceptions', [ScheduleController::class, 'storeException']);
        });

        // Actualizar/eliminar templates y excepciones.
        // tenant.isolation: ScheduleTemplate/ScheduleException no tienen Global Scope
        // (solo se atan a business_location_id), así que es la única capa que evita
        // que un NEGOCIO_MANAGER edite el horario de una sucursal que no es la suya.
        Route::middleware(['role:NEGOCIO_ADMIN,NEGOCIO_MANAGER', 'tenant.isolation'])->group(function () {
            Route::put('/schedules/{template}', [ScheduleController::class, 'updateTemplate']);
            Route::delete('/exceptions/{exception}', [ScheduleController::class, 'destroyException']);
        });

        // Manager - Staff
        Route::middleware('role:NEGOCIO_MANAGER')->prefix('manager')->group(function () {
            Route::apiResource('staff', StaffController::class)->only(['index', 'store', 'update', 'destroy']);
        });

        // Manager - Location Metrics & Reports
        Route::prefix('manager')->middleware('role:NEGOCIO_MANAGER')->group(function () {
            Route::get('/dashboard', [LocationMetricsController::class, 'dashboard']);
            Route::get('/appointments', [LocationMetricsController::class, 'appointments']);
            Route::get('/kpis', [LocationMetricsController::class, 'kpis']);
            Route::get('/chart-data', [LocationMetricsController::class, 'chartData']);

            Route::get('/reports/appointments', [LocationReportsController::class, 'appointments']);
            Route::get('/reports/revenue', [LocationReportsController::class, 'revenue']);
            Route::get('/reports/employees', [LocationReportsController::class, 'employees']);
            Route::get('/reports/cancellations', [LocationReportsController::class, 'cancellations']);
            Route::get('/export/appointments', [LocationReportsController::class, 'exportAppointments']);
            Route::get('/export/revenue', [LocationReportsController::class, 'exportRevenue']);
            Route::get('/export/employees', [LocationReportsController::class, 'exportEmployees']);
            Route::get('/export/cancellations', [LocationReportsController::class, 'exportCancellations']);
        });

        // Reportes y métricas (solo ADMIN/MANAGER - contiene PII de clientes)
        Route::prefix('business')->middleware('role:NEGOCIO_ADMIN,NEGOCIO_MANAGER')->group(function () {
            Route::get('/dashboard', [ReportsController::class, 'dashboard']);
            Route::get('/reports/appointments', [ReportsController::class, 'appointments']);
            Route::get('/reports/services', [ReportsController::class, 'topServices']);
            Route::get('/reports/chart-data', [ReportsController::class, 'chartData']);
            Route::get('/export/appointments', [ReportsController::class, 'exportAppointments']);
            Route::get('/export/employees', [EmployeeController::class, 'exportEmployees']);
        });

    });
});

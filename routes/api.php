<?php

use App\Http\Controllers\Api\Auth\AuthController;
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
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/login', [AuthController::class, 'login']);
    
    // Búsqueda de negocios (público)
    Route::get('/businesses', [BusinessController::class, 'index']);
    Route::get('/businesses/{id}', [BusinessController::class, 'show']);
    Route::get('/businesses/{id}/services', [BusinessController::class, 'services']);
    
    // Disponibilidad pública (sin autenticación)
    Route::get('/availability/slots', [AvailabilityController::class, 'slots']);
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

        // Horarios de sucursales
        Route::prefix('locations/{location}')->group(function () {
            // Templates (horarios base)
            Route::get('/schedules', [ScheduleController::class, 'indexTemplates']);
            Route::post('/schedules', [ScheduleController::class, 'storeTemplate']);

            // Excepciones
            Route::get('/exceptions', [ScheduleController::class, 'indexExceptions']);
            Route::post('/exceptions', [ScheduleController::class, 'storeException']);
        });

        // Actualizar/eliminar templates y excepciones
        Route::put('/schedules/{template}', [ScheduleController::class, 'updateTemplate']);
        Route::delete('/exceptions/{exception}', [ScheduleController::class, 'destroyException']);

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

        // Reportes y métricas
        Route::prefix('business')->group(function () {
            Route::get('/dashboard', [ReportsController::class, 'dashboard']);
            Route::get('/reports/appointments', [ReportsController::class, 'appointments']);
            Route::get('/reports/services', [ReportsController::class, 'topServices']);
            Route::get('/reports/chart-data', [ReportsController::class, 'chartData']);
            
            // Bulk operations
            Route::post('/appointments/bulk-cancel', [AppointmentController::class, 'bulkCancel']);
            Route::post('/appointments/bulk-confirm', [AppointmentController::class, 'bulkConfirm']);
            
            // Export
            Route::get('/export/appointments', [ReportsController::class, 'exportAppointments']);
            Route::get('/export/employees', [EmployeeController::class, 'exportEmployees']);
        });
    });
});

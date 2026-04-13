<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Business\BusinessDashboardController;
use App\Http\Controllers\ProfileController;
use App\Livewire\Appointments\AppointmentCalendar;
use App\Livewire\Appointments\AppointmentsList;
use App\Livewire\Appointments\CreateAppointmentForm;
use App\Livewire\Business\BusinessProfile;
use App\Livewire\Clients\ClientsList;
use App\Livewire\Holidays\HolidaysList;
use App\Livewire\Locations\LocationsList;
use App\Livewire\Reports\AppointmentsReport;
use App\Livewire\Services\ServicesList;
use App\Livewire\Services\CreateEditService;
use App\Livewire\Employees\EmployeesList;
use App\Livewire\Employees\CreateEditEmployee;
use App\Livewire\Schedule\ManageSchedule;
use App\Livewire\Schedule\ManageExceptions;
use App\Livewire\Manager\ManagerDashboard;
use App\Livewire\Manager\ManagerLocationDetail;
use App\Livewire\Manager\ManagerStaffList;
use App\Livewire\Manager\ManagerStaffCreate;
use App\Livewire\Manager\ManagerReports;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Public booking route
Route::get('/booking/{businessSlug}', \App\Livewire\PublicBooking\BookingPage::class)->name('public.booking');

Route::middleware(['auth', 'verified'])->group(function () {
    // Dashboard principal - redirige segun rol
    Route::get('/dashboard', function (Request $request) {
        $user = $request->user();

        if (Gate::forUser($user)->allows('platform-admin')) {
            return redirect()->route('admin.dashboard');
        }

        $userRole = $user->businessRoles()
            ->where('business_id', $user->current_business_id)
            ->with('role')
            ->first()?->role?->nombre ?? 'USUARIO_FINAL';

        if ($userRole === 'NEGOCIO_MANAGER') {
            return redirect()->route('business.manager.dashboard');
        }

        return redirect()->route('business.dashboard');
    })->name('dashboard');

    // Rutas de NEGOCIO_ADMIN (panel de negocio)
    Route::prefix('business')
        ->name('business.')
        ->middleware(['auth', 'role:NEGOCIO_ADMIN,NEGOCIO_MANAGER,NEGOCIO_STAFF'])
        ->group(function () {
            Route::get('/dashboard', [BusinessDashboardController::class, 'index'])->name('dashboard');
            Route::get('/profile', BusinessProfile::class)->name('profile');
            Route::get('/clients', ClientsList::class)->name('clients.index');
            Route::get('/appointments', AppointmentsList::class)->name('appointments.index');
            Route::get('/appointments/calendar', AppointmentCalendar::class)->name('appointments.calendar');
            Route::get('/appointments/create', CreateAppointmentForm::class)->name('appointments.create');
            Route::get('/services', ServicesList::class)->name('services.index');
            Route::get('/services/create', CreateEditService::class)->name('services.create');
            Route::get('/services/{serviceId}/edit', CreateEditService::class)->name('services.edit');
            Route::get('/employees', EmployeesList::class)->name('employees.index');
            Route::get('/employees/create', CreateEditEmployee::class)->name('employees.create');
            Route::get('/employees/{employeeId}/edit', CreateEditEmployee::class)->name('employees.edit');
            Route::get('/schedules', ManageSchedule::class)->name('schedules.index');
            Route::get('/schedules/exceptions', ManageExceptions::class)->name('schedules.exceptions');
            Route::get('/holidays', HolidaysList::class)->name('holidays.index');
            Route::get('/locations', LocationsList::class)->name('locations.index');
            Route::get('/reports', AppointmentsReport::class)->name('reports.index');
        });

    // Rutas de NEGOCIO_MANAGER (panel de sucursal)
    Route::prefix('business/manager')
        ->name('business.manager.')
        ->middleware(['auth', 'role:NEGOCIO_MANAGER'])
        ->group(function () {
            Route::get('/dashboard', ManagerDashboard::class)->name('dashboard');
            Route::get('/location', ManagerLocationDetail::class)->name('location');
            Route::get('/staff', ManagerStaffList::class)->name('staff');
            Route::get('/staff/create', ManagerStaffCreate::class)->name('staff.create');
            Route::get('/reports', ManagerReports::class)->name('reports');
        });

    // Perfil de usuario
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:PLATAFORMA_ADMIN'])
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::post('/businesses/{id}/approve', [DashboardController::class, 'approveBusiness'])
            ->whereNumber('id')
            ->name('businesses.approve');
        Route::post('/businesses/{id}/suspend', [DashboardController::class, 'suspendBusiness'])
            ->whereNumber('id')
            ->name('businesses.suspend');
        Route::get('/businesses/{id}', [DashboardController::class, 'showBusiness'])
            ->whereNumber('id')
            ->name('businesses.show');
        Route::post('/settings', [DashboardController::class, 'updateSettings'])->name('settings.update');
        Route::post('/failed-jobs/{id}/retry', [DashboardController::class, 'retryFailedJob'])
            ->whereNumber('id')
            ->name('jobs.retry');
        Route::patch('/role-assignments/{id}', [DashboardController::class, 'updateRoleAssignment'])
            ->whereNumber('id')
            ->name('role-assignments.update');
        Route::delete('/role-assignments/{id}', [DashboardController::class, 'destroyRoleAssignment'])
            ->whereNumber('id')
            ->name('role-assignments.destroy');
    });

require __DIR__.'/auth.php';

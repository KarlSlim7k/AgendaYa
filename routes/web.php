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
use App\Livewire\Staff\StaffDashboard;
use App\Livewire\Staff\StaffAppointments;
use App\Livewire\Staff\StaffProfile;
use App\Livewire\Admin\AdminDashboard;
use App\Livewire\Admin\AdminStaffList;
use App\Livewire\Admin\AdminStaffCreate;
use App\Livewire\Admin\AdminBusinessSettings;
use App\Livewire\Platform\PlatformSettings;
use App\Livewire\Platform\PlatformAdminList;
use App\Livewire\Platform\PlatformAdminCreate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// PWA endpoints (servidos desde root para scope correcto)
Route::get('/manifest.json', [\App\Http\Controllers\Web\ManifestController::class, 'manifest'])
    ->name('pwa.manifest');
Route::get('/sw.js', [\App\Http\Controllers\Web\ManifestController::class, 'serviceWorker'])
    ->name('pwa.sw');
Route::get('/offline', function () {
    return response()->view('errors.offline');
})->name('pwa.offline');

// PWA icons (servidos via ruta para que funcionen en testing)
// En producci\u00f3n, el servidor web sirve /public/icons/*.png directamente
Route::get('/icons/{filename}', function (string $filename) {
    $allowed = ['icon-192.png', 'icon-512.png'];
    if (! in_array($filename, $allowed, true)) {
        abort(404);
    }
    $path = public_path('icons/' . $filename);
    if (! file_exists($path)) {
        abort(404);
    }
    return response(file_get_contents($path), 200, ['Content-Type' => 'image/png']);
})->where('filename', 'icon-(192|512)\.png');

// Public booking route
Route::get('/booking/{businessSlug}', \App\Livewire\PublicBooking\BookingPage::class)->name('public.booking');

// Mis citas (USUARIO_FINAL) - página web
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/mis-citas', function () {
        return view('my-appointments.index');
    })->name('my.appointments');

    Route::get('/mi-cuenta', [\App\Http\Controllers\Web\ProfilePageController::class, 'show'])
        ->name('client.profile');

    Route::patch('/mi-cuenta', [\App\Http\Controllers\ProfileController::class, 'updateClient'])
        ->name('client.profile.update');

    Route::delete('/mi-cuenta', [\App\Http\Controllers\ProfileController::class, 'destroy'])
        ->name('client.profile.destroy');
});

// Discovery público de negocios (USUARIO_FINAL)
Route::get('/negocios', function (\Illuminate\Http\Request $request, \App\Http\Controllers\Web\SeoController $seo) {
    return view('businesses.index', [
        'seo' => $seo->businessesIndex(),
    ]);
})->name('businesses.index');

// Bandeja de notificaciones (USUARIO_FINAL)
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/notificaciones', function () {
        return view('notifications.index');
    })->name('notifications.index');
});

// Legal (público)
Route::get('/terminos', function () {
    return view('legal.terms');
})->name('legal.terms');

Route::get('/privacidad', function () {
    return view('legal.privacy');
})->name('legal.privacy');

Route::get('/n/{slug}', function (string $slug, \App\Http\Controllers\Web\SeoController $seo) {
    return view('businesses.show', [
        'slug' => $slug,
        'seo' => $seo->businessDetail(request(), $slug),
    ]);
})->name('businesses.show');

// Disponibilidad standalone (USUARIO_FINAL)
Route::get('/disponibilidad', [\App\Http\Controllers\Web\AvailabilityPageController::class, 'show'])
    ->name('availability.index');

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

        if ($userRole === 'NEGOCIO_ADMIN') {
            return redirect()->route('business.admin.dashboard');
        }

        if ($userRole === 'NEGOCIO_MANAGER') {
            return redirect()->route('business.manager.dashboard');
        }

        if ($userRole === 'NEGOCIO_STAFF') {
            return redirect()->route('business.staff.dashboard');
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

            // Rutas de NEGOCIO_STAFF (panel personal)
            Route::prefix('staff')
                ->name('staff.')
                ->middleware(['auth', 'role:NEGOCIO_STAFF'])
                ->group(function () {
                    Route::get('/dashboard', StaffDashboard::class)->name('dashboard');
                    Route::get('/appointments', StaffAppointments::class)->name('appointments');
                    Route::get('/profile', StaffProfile::class)->name('profile');
                });

            // Rutas de NEGOCIO_ADMIN (gestión avanzada del negocio)
            Route::prefix('admin')
                ->name('admin.')
                ->middleware(['auth', 'role:NEGOCIO_ADMIN'])
                ->group(function () {
                    Route::get('/dashboard', AdminDashboard::class)->name('dashboard');
                    Route::get('/staff', AdminStaffList::class)->name('staff');
                    Route::get('/staff/create', AdminStaffCreate::class)->name('staff.create');
                    Route::get('/settings', AdminBusinessSettings::class)->name('settings');
                });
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

        // Plataforma (Livewire components)
        Route::prefix('platform')
            ->name('platform.')
            ->group(function () {
                Route::get('/settings', PlatformSettings::class)->name('settings');
                Route::get('/admins', PlatformAdminList::class)->name('admins');
                Route::get('/admins/create', PlatformAdminCreate::class)->name('admins.create');
            });
    });

require __DIR__.'/auth.php';

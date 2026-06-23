<?php

namespace App\Providers;

use App\Models\Appointment;
use App\Models\BusinessLocation;
use App\Models\Employee;
use App\Models\Service;
use App\Policies\BusinessLocationPolicy;
use App\Policies\EmployeePolicy;
use App\Policies\ServicePolicy;
use App\Services\ReportsService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    protected $policies = [
        Employee::class => EmployeePolicy::class,
        BusinessLocation::class => BusinessLocationPolicy::class,
        Service::class => ServicePolicy::class,
    ];

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('platform-admin', function ($user) {
            if (! $user) {
                return false;
            }

            $hasPlatformRole = false;
            if (Schema::hasTable('business_user_roles') && Schema::hasTable('roles')) {
                $roleNameColumn = null;
                if (Schema::hasColumn('roles', 'nombre')) {
                    $roleNameColumn = 'nombre';
                } elseif (Schema::hasColumn('roles', 'name')) {
                    $roleNameColumn = 'name';
                }

                if ($roleNameColumn !== null) {
                    $platformRoleQuery = DB::table('business_user_roles as bur')
                        ->join('roles as r', 'r.id', '=', 'bur.role_id')
                        ->where('bur.user_id', $user->id)
                        ->where('r.'.$roleNameColumn, 'PLATAFORMA_ADMIN');

                    if (Schema::hasColumn('business_user_roles', 'deleted_at')) {
                        $platformRoleQuery->whereNull('bur.deleted_at');
                    }

                    $hasPlatformRole = $platformRoleQuery->exists();
                }
            }

            if ($hasPlatformRole) {
                return true;
            }

            if (! Schema::hasTable('platform_admins')) {
                return false;
            }

            // La tabla platform_admins puede usar email o user_id según el esquema del servidor
            $platformAdminQuery = DB::table('platform_admins');

            if (Schema::hasColumn('platform_admins', 'email')) {
                $platformAdminQuery->where('email', $user->email);
            } elseif (Schema::hasColumn('platform_admins', 'user_id')) {
                $platformAdminQuery->where('user_id', $user->id);
            } else {
                return false;
            }

            if (Schema::hasColumn('platform_admins', 'activo')) {
                $platformAdminQuery->where('activo', true);
            }

            if (Schema::hasColumn('platform_admins', 'deleted_at')) {
                $platformAdminQuery->whereNull('deleted_at');
            }

            return $platformAdminQuery->exists();
        });

        Appointment::created(function (Appointment $appointment) {
            if ($appointment->business_id && $appointment->location_id) {
                app(ReportsService::class)->invalidateLocationCache(
                    $appointment->business_id,
                    $appointment->location_id
                );
            }
        });

        Appointment::updated(function (Appointment $appointment) {
            if ($appointment->business_id && $appointment->location_id) {
                app(ReportsService::class)->invalidateLocationCache(
                    $appointment->business_id,
                    $appointment->location_id
                );
            }
        });

        Appointment::deleted(function (Appointment $appointment) {
            if ($appointment->business_id && $appointment->location_id) {
                app(ReportsService::class)->invalidateLocationCache(
                    $appointment->business_id,
                    $appointment->location_id
                );
            }
        });
    }
}

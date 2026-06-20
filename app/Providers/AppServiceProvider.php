<?php

namespace App\Providers;

use App\Models\Appointment;
use App\Models\Business;
use App\Models\BusinessLocation;
use App\Models\Employee;
use App\Models\Service;
use App\Policies\BusinessLocationPolicy;
use App\Policies\BusinessPolicy;
use App\Policies\EmployeePolicy;
use App\Policies\ServicePolicy;
use App\Services\ReportsService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    protected $policies = [
        Business::class => BusinessPolicy::class,
        Employee::class => EmployeePolicy::class,
        BusinessLocation::class => BusinessLocationPolicy::class,
        Service::class => ServicePolicy::class,
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        // #region agent log
        // Mejorar configuración de PDO para MariaDB
        $this->app->resolving('db', function ($db) {
            $db->listen(function ($query) {
                // Logging de consultas SQL para debug
                if (config('app.debug') || app()->environment('production')) {
                    Log::debug('SQL Query Debug', [
                        'sessionId' => 'debug-session',
                        'runId' => 'sql-query',
                        'hypothesisId' => 'F',
                        'location' => 'AppServiceProvider::register',
                        'message' => 'Consulta SQL ejecutada',
                        'data' => [
                            'sql' => $query->sql,
                            'bindings' => $query->bindings,
                            'time' => $query->time,
                            'connection' => $query->connectionName,
                        ],
                        'timestamp' => now()->timestamp * 1000,
                    ]);
                }
            });
        });
        // #endregion
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // RBAC real: cada permiso se valida contra business_user_roles del negocio activo
        // del usuario (ver User::hasPermissionInBusiness). Lista canónica seedeada en
        // RolesAndPermissionsSeeder.
        $permissions = [
            'negocio.create', 'negocio.read', 'negocio.update', 'negocio.delete',
            'sucursal.create', 'sucursal.read', 'sucursal.update', 'sucursal.delete',
            'servicio.read', 'servicio.create', 'servicio.update', 'servicio.delete',
            'empleado.read', 'empleado.create', 'empleado.update', 'empleado.delete',
            'agenda.read', 'agenda.create', 'agenda.update', 'agenda.delete',
            'cita.read', 'cita.create', 'cita.update', 'cita.delete',
            'reportes.read',
            'perfil.read', 'perfil.create', 'perfil.update',
        ];

        foreach ($permissions as $permission) {
            Gate::define($permission, function ($user, $model = null) use ($permission) {
                $businessId = $user->current_business_id;

                if (! $businessId) {
                    return false;
                }

                // Si se pasa un recurso del negocio, validar pertenencia al tenant
                if (is_object($model) && isset($model->business_id)
                    && (int) $model->business_id !== (int) $businessId) {
                    return false;
                }

                return $user->hasPermissionInBusiness($permission, $businessId);
            });
        }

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

        // #region agent log
        // Instrumentación para debug: Verificar configuración de Vite
        try {
            $viteInstance = app(\Illuminate\Foundation\Vite::class);
            $buildDir = 'build';
            $manifestPath = public_path($buildDir.'/manifest.json');

            Log::info('Vite Debug - Verificando manifest', [
                'sessionId' => 'debug-session',
                'runId' => 'initial',
                'hypothesisId' => 'A',
                'location' => 'AppServiceProvider::boot',
                'message' => 'Verificando ruta del manifest',
                'data' => [
                    'public_path' => public_path(),
                    'build_directory' => $buildDir,
                    'manifest_path' => $manifestPath,
                    'manifest_exists' => file_exists($manifestPath),
                    'manifest_readable' => is_readable($manifestPath),
                    'public_dir_exists' => is_dir(public_path()),
                    'build_dir_exists' => is_dir(public_path($buildDir)),
                ],
                'timestamp' => now()->timestamp * 1000,
            ]);
        } catch (\Exception $e) {
            Log::error('Vite Debug - Error al verificar manifest', [
                'sessionId' => 'debug-session',
                'runId' => 'initial',
                'hypothesisId' => 'A',
                'location' => 'AppServiceProvider::boot',
                'message' => 'Error al verificar manifest',
                'data' => [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ],
                'timestamp' => now()->timestamp * 1000,
            ]);
        }
        // #endregion
    }
}

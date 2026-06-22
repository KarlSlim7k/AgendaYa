<?php

namespace Database\Seeders;

use App\Models\Business;
use App\Models\BusinessLocation;
use App\Models\BusinessUserRole;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class BusinessUserRoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $businesses = Business::where('estado', 'approved')->get();

        // Mapeo explícito por email (no por posición): el orden de inserción de
        // `users` no está garantizado entre motores de BD ni es estable si otro
        // seeder crea un User antes de UserSeeder (ver PlatformAdminSeeder).
        $adminEmails = ['carlos.martinez@example.com', 'maria.garcia@example.com', 'jose.rodriguez@example.com', 'ana.lopez@example.com'];
        $managerEmails = ['luis.gonzalez@example.com', 'laura.hernandez@example.com'];
        $staffEmails = ['miguel.diaz@example.com', 'sofia.morales@example.com', 'pedro.jimenez@example.com', 'isabel.mendoza@example.com'];

        $users = User::whereIn('email', array_merge($adminEmails, $managerEmails, $staffEmails))
            ->get()
            ->keyBy('email');

        $roleStaff = Role::where('nombre', 'NEGOCIO_STAFF')->first();
        $roleManager = Role::where('nombre', 'NEGOCIO_MANAGER')->first();
        $roleAdmin = Role::where('nombre', 'NEGOCIO_ADMIN')->first();

        $assignedCount = 0;
        $assignedByAdmin = $users[$adminEmails[0]]->id;

        // Asignar NEGOCIO_ADMIN a cada negocio (primeros 4 negocios aprobados)
        foreach ($businesses->take(4) as $index => $business) {
            BusinessUserRole::create([
                'user_id' => $users[$adminEmails[$index]]->id,
                'business_id' => $business->id,
                'role_id' => $roleAdmin->id,
                'assigned_by' => null, // Auto-asignado
                'asignado_el' => now()->subDays(rand(30, 90)),
            ]);
            $assignedCount++;
        }

        // Asignar NEGOCIO_MANAGER a algunas sucursales
        $estilos = $businesses->where('nombre', 'Estilos Modernos')->first();
        if ($estilos) {
            $estilosLocation = BusinessLocation::where('business_id', $estilos->id)->where('activo', true)->first();
            BusinessUserRole::create([
                'user_id' => $users[$managerEmails[0]]->id,
                'business_id' => $estilos->id,
                'role_id' => $roleManager->id,
                'location_id' => $estilosLocation?->id,
                'assigned_by' => $assignedByAdmin,
                'asignado_el' => now()->subDays(rand(15, 45)),
            ]);
            $assignedCount++;
        }

        $clinica = $businesses->where('nombre', 'Clínica San Rafael')->first();
        if ($clinica) {
            $clinicaLocation = BusinessLocation::where('business_id', $clinica->id)->where('activo', true)->first();
            BusinessUserRole::create([
                'user_id' => $users[$managerEmails[1]]->id,
                'business_id' => $clinica->id,
                'role_id' => $roleManager->id,
                'location_id' => $clinicaLocation?->id,
                'assigned_by' => $assignedByAdmin,
                'asignado_el' => now()->subDays(rand(15, 45)),
            ]);
            $assignedCount++;
        }

        // Asignar NEGOCIO_STAFF a empleados
        $taller = $businesses->where('nombre', 'Taller Mecánico Rodríguez')->first();
        if ($taller) {
            BusinessUserRole::create([
                'user_id' => $users[$staffEmails[0]]->id,
                'business_id' => $taller->id,
                'role_id' => $roleStaff->id,
                'assigned_by' => $assignedByAdmin,
                'asignado_el' => now()->subDays(rand(5, 30)),
            ]);
            $assignedCount++;

            BusinessUserRole::create([
                'user_id' => $users[$staffEmails[1]]->id,
                'business_id' => $taller->id,
                'role_id' => $roleStaff->id,
                'assigned_by' => $assignedByAdmin,
                'asignado_el' => now()->subDays(rand(5, 30)),
            ]);
            $assignedCount++;
        }

        $spa = $businesses->where('nombre', 'Spa Relax Total')->first();
        if ($spa) {
            BusinessUserRole::create([
                'user_id' => $users[$staffEmails[2]]->id,
                'business_id' => $spa->id,
                'role_id' => $roleStaff->id,
                'assigned_by' => $assignedByAdmin,
                'asignado_el' => now()->subDays(rand(5, 30)),
            ]);
            $assignedCount++;

            BusinessUserRole::create([
                'user_id' => $users[$staffEmails[3]]->id,
                'business_id' => $spa->id,
                'role_id' => $roleStaff->id,
                'assigned_by' => $assignedByAdmin,
                'asignado_el' => now()->subDays(rand(5, 30)),
            ]);
            $assignedCount++;
        }

        // Los usuarios restantes (11-35) son USUARIO_FINAL sin asignación a negocios
        // (tendrán este rol por defecto cuando reserven su primera cita)

        $this->command->info("✅ {$assignedCount} roles asignados (4 ADMIN, 2 MANAGER, 4 STAFF)");
        $this->command->info('   25 usuarios restantes como USUARIO_FINAL (sin asignación explícita)');
    }
}

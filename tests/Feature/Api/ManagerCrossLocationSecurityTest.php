<?php

namespace Tests\Feature\Api;

use App\Models\Business;
use App\Models\BusinessLocation;
use App\Models\BusinessUserRole;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;
use Tests\Traits\CreatesManagerUser;

/**
 * Pruebas de seguridad cross-location para endpoints /api/v1/manager/*
 *
 * Verifica que un manager sólo puede operar sobre su propia sucursal
 * y no puede leer ni modificar datos de otra sucursal o negocio.
 */
class ManagerCrossLocationSecurityTest extends TestCase
{
    use CreatesManagerUser, RefreshDatabase;

    private Business $businessA;
    private Business $businessB;
    private BusinessLocation $locationA1;
    private BusinessLocation $locationA2;
    private BusinessLocation $locationB1;
    private User $managerA1;
    private User $managerA2;
    private User $managerB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\RolesAndPermissionsSeeder']);

        $this->businessA = Business::factory()->create(['estado' => 'approved']);
        $this->businessB = Business::factory()->create(['estado' => 'approved']);

        $this->locationA1 = BusinessLocation::factory()->create([
            'business_id' => $this->businessA->id,
            'nombre'      => 'Sucursal A1',
            'activo'      => true,
        ]);
        $this->locationA2 = BusinessLocation::factory()->create([
            'business_id' => $this->businessA->id,
            'nombre'      => 'Sucursal A2',
            'activo'      => true,
        ]);
        $this->locationB1 = BusinessLocation::factory()->create([
            'business_id' => $this->businessB->id,
            'nombre'      => 'Sucursal B1',
            'activo'      => true,
        ]);

        $this->managerA1 = $this->createManagerUser($this->businessA, $this->locationA1);
        $this->managerA2 = $this->createManagerUser($this->businessA, $this->locationA2);
        $this->managerB  = $this->createManagerUser($this->businessB, $this->locationB1);
    }

    private function actingAsSanctum(User $user): void
    {
        Sanctum::actingAs($user);
    }

    // ─── /api/v1/manager/dashboard ──────────────────────────────────────────

    public function test_manager_can_access_own_dashboard(): void
    {
        $this->actingAsSanctum($this->managerA1);

        $response = $this->getJson('/api/v1/manager/dashboard');

        $response->assertStatus(200);
    }

    public function test_unauthenticated_user_cannot_access_manager_dashboard(): void
    {
        $response = $this->getJson('/api/v1/manager/dashboard');

        $response->assertStatus(401);
    }

    public function test_staff_cannot_access_manager_dashboard(): void
    {
        $staff = $this->createStaffUser($this->businessA, $this->locationA1);
        $this->actingAsSanctum($staff);

        $response = $this->getJson('/api/v1/manager/dashboard');

        $response->assertStatus(403);
    }

    public function test_admin_without_manager_role_cannot_access_manager_dashboard(): void
    {
        $admin = $this->createAdminUser($this->businessA);
        $this->actingAsSanctum($admin);

        $response = $this->getJson('/api/v1/manager/dashboard');

        $response->assertStatus(403);
    }

    // ─── /api/v1/manager/appointments ───────────────────────────────────────

    public function test_manager_appointments_returns_own_location_data(): void
    {
        $this->actingAsSanctum($this->managerA1);

        $response = $this->getJson('/api/v1/manager/appointments');

        $response->assertStatus(200);
    }

    public function test_manager_without_location_cannot_access_appointments(): void
    {
        $managerNoLocation = User::factory()->create([
            'current_business_id' => $this->businessA->id,
            'current_location_id' => null,
        ]);
        $role = Role::where('nombre', 'NEGOCIO_MANAGER')->first();
        BusinessUserRole::create([
            'user_id'     => $managerNoLocation->id,
            'business_id' => $this->businessA->id,
            'role_id'     => $role->id,
            'location_id' => null,
            'asignado_el' => now(),
        ]);
        $this->actingAsSanctum($managerNoLocation);

        $response = $this->getJson('/api/v1/manager/appointments');

        $response->assertStatus(403);
    }

    // ─── /api/v1/manager/kpis ───────────────────────────────────────────────

    public function test_manager_can_access_own_location_kpis(): void
    {
        $this->actingAsSanctum($this->managerA1);

        $response = $this->getJson('/api/v1/manager/kpis');

        $response->assertStatus(200);
    }

    public function test_manager_with_wrong_business_context_cannot_access_kpis(): void
    {
        // Asignamos current_business_id a un negocio en el que no tiene rol de manager
        $this->managerA1->update([
            'current_business_id' => $this->businessB->id,
            'current_location_id' => $this->locationB1->id,
        ]);
        $this->actingAsSanctum($this->managerA1);

        $response = $this->getJson('/api/v1/manager/kpis');

        // No tiene rol NEGOCIO_MANAGER en businessB → 403
        $response->assertStatus(403);
    }

    // ─── /api/v1/manager/staff ──────────────────────────────────────────────

    public function test_manager_can_list_staff_at_own_location(): void
    {
        $this->actingAsSanctum($this->managerA1);

        $response = $this->getJson('/api/v1/manager/staff');

        $response->assertStatus(200);
    }

    public function test_manager_can_create_staff_at_own_location(): void
    {
        $this->actingAsSanctum($this->managerA1);

        $response = $this->postJson('/api/v1/manager/staff', [
            'nombre'   => 'Staff Prueba',
            'email'    => 'staff.prueba@test.com',
            'telefono' => '+525512345678',
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('users', ['email' => 'staff.prueba@test.com']);
    }

    public function test_create_staff_fails_without_required_fields(): void
    {
        $this->actingAsSanctum($this->managerA1);

        $response = $this->postJson('/api/v1/manager/staff', []);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['nombre', 'email']);
    }

    public function test_cross_location_manager_cannot_modify_other_location_staff(): void
    {
        // Staff creado en locationA2
        $staffInA2 = User::factory()->create();
        $staffRole = Role::where('nombre', 'NEGOCIO_STAFF')->first();
        BusinessUserRole::create([
            'user_id'     => $staffInA2->id,
            'business_id' => $this->businessA->id,
            'role_id'     => $staffRole->id,
            'location_id' => $this->locationA2->id,
            'asignado_el' => now(),
        ]);

        // managerA1 (locationA1) intenta modificar el staff de locationA2
        $this->actingAsSanctum($this->managerA1);

        $response = $this->putJson("/api/v1/manager/staff/{$staffInA2->id}", [
            'role' => 'NEGOCIO_STAFF',
        ]);

        // No encontrará al staff en su location → 404 o 422
        $this->assertContains($response->status(), [404, 422]);
    }

    public function test_manager_cannot_escalate_staff_role_to_admin(): void
    {
        $staffUser = User::factory()->create();
        $staffRole = Role::where('nombre', 'NEGOCIO_STAFF')->first();
        BusinessUserRole::create([
            'user_id'     => $staffUser->id,
            'business_id' => $this->businessA->id,
            'role_id'     => $staffRole->id,
            'location_id' => $this->locationA1->id,
            'asignado_el' => now(),
        ]);

        $this->actingAsSanctum($this->managerA1);

        $response = $this->putJson("/api/v1/manager/staff/{$staffUser->id}", [
            'role' => 'NEGOCIO_ADMIN',
        ]);

        $response->assertStatus(422);
    }

    public function test_manager_cannot_remove_staff_from_other_business(): void
    {
        $staffInB = User::factory()->create();
        $staffRole = Role::where('nombre', 'NEGOCIO_STAFF')->first();
        BusinessUserRole::create([
            'user_id'     => $staffInB->id,
            'business_id' => $this->businessB->id,
            'role_id'     => $staffRole->id,
            'location_id' => $this->locationB1->id,
            'asignado_el' => now(),
        ]);

        $this->actingAsSanctum($this->managerA1);

        $response = $this->deleteJson("/api/v1/manager/staff/{$staffInB->id}");

        $this->assertContains($response->status(), [404, 422]);
    }

    // ─── /api/v1/manager/reports/* ──────────────────────────────────────────

    public function test_manager_can_access_own_location_reports(): void
    {
        $this->actingAsSanctum($this->managerA1);

        $response = $this->getJson('/api/v1/manager/reports/appointments');

        $response->assertStatus(200);
    }

    public function test_staff_cannot_access_manager_reports(): void
    {
        $staff = $this->createStaffUser($this->businessA, $this->locationA1);
        $this->actingAsSanctum($staff);

        $response = $this->getJson('/api/v1/manager/reports/appointments');

        $response->assertStatus(403);
    }

    public function test_manager_from_other_business_cannot_access_reports(): void
    {
        // managerB con contexto cambiado a businessA (ataque por manipulación de contexto)
        $this->managerB->update([
            'current_business_id' => $this->businessA->id,
            'current_location_id' => $this->locationA1->id,
        ]);
        $this->actingAsSanctum($this->managerB);

        $response = $this->getJson('/api/v1/manager/reports/appointments');

        // Sin rol manager en businessA → 403
        $response->assertStatus(403);
    }
}

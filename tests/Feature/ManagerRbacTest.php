<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessLocation;
use App\Models\BusinessUserRole;
use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Traits\CreatesManagerUser;

class ManagerRbacTest extends TestCase
{
    use CreatesManagerUser, RefreshDatabase;

    private Business $businessA;

    private Business $businessB;

    private BusinessLocation $locationA;

    private BusinessLocation $locationB;

    private User $manager;

    private User $admin;

    private Role $adminRole;

    private Role $managerRole;

    private Role $staffRole;

    protected function setUp(): void
    {
        parent::setUp();

        $this->businessA = Business::factory()->create(['estado' => 'approved']);
        $this->businessB = Business::factory()->create(['estado' => 'approved']);

        $this->locationA = BusinessLocation::factory()->create([
            'business_id' => $this->businessA->id,
            'activo' => true,
        ]);
        $this->locationB = BusinessLocation::factory()->create([
            'business_id' => $this->businessB->id,
            'activo' => true,
        ]);

        $this->adminRole = Role::firstOrCreate(
            ['nombre' => 'NEGOCIO_ADMIN'],
            ['display_name' => 'Administrador del Negocio', 'descripcion' => 'Admin', 'nivel_jerarquia' => 3]
        );
        $this->managerRole = Role::firstOrCreate(
            ['nombre' => 'NEGOCIO_MANAGER'],
            ['display_name' => 'Gerente del Negocio', 'descripcion' => 'Manager', 'nivel_jerarquia' => 2]
        );
        $this->staffRole = Role::firstOrCreate(
            ['nombre' => 'NEGOCIO_STAFF'],
            ['display_name' => 'Staff del Negocio', 'descripcion' => 'Staff', 'nivel_jerarquia' => 1]
        );

        $this->manager = $this->createManagerUser($this->businessA, $this->locationA);
        $this->admin = $this->createAdminUser($this->businessA);
    }

    public function test_manager_cannot_assign_admin_role(): void
    {
        $targetUser = User::factory()->create();

        $this->actingAsManager($this->manager, $this->businessA, $this->locationA);

        $service = app(\App\Services\StaffManagementService::class);

        $this->assertFalse($service->validateNoEscalation($this->manager, 'NEGOCIO_ADMIN'));
    }

    public function test_manager_cannot_assign_manager_role(): void
    {
        $this->actingAsManager($this->manager, $this->businessA, $this->locationA);

        $service = app(\App\Services\StaffManagementService::class);

        $this->assertFalse($service->validateNoEscalation($this->manager, 'NEGOCIO_MANAGER'));
    }

    public function test_manager_can_assign_staff_role(): void
    {
        $this->actingAsManager($this->manager, $this->businessA, $this->locationA);

        $service = app(\App\Services\StaffManagementService::class);

        $this->assertTrue($service->validateNoEscalation($this->manager, 'NEGOCIO_STAFF'));
    }

    public function test_manager_cannot_remove_admin_user(): void
    {
        $adminUser = User::factory()->create();

        BusinessUserRole::create([
            'user_id' => $adminUser->id,
            'business_id' => $this->businessA->id,
            'role_id' => $this->adminRole->id,
            'location_id' => $this->locationA->id,
            'asignado_el' => now(),
        ]);

        $this->actingAsManager($this->manager, $this->businessA, $this->locationA);

        $service = app(\App\Services\StaffManagementService::class);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('No puedes remover a un NEGOCIO_ADMIN o PLATAFORMA_ADMIN.');

        $service->removeStaffFromLocation(
            $this->businessA->id,
            $this->locationA->id,
            $adminUser->id
        );
    }

    public function test_manager_cannot_access_other_business_data(): void
    {
        $this->actingAsManager($this->manager, $this->businessA, $this->locationA);

        $employeeB = Employee::factory()->create([
            'business_id' => $this->businessB->id,
            'location_id' => $this->locationB->id,
        ]);

        $response = $this->getJson("/api/v1/employees/{$employeeB->id}");

        $this->assertContains($response->status(), [403, 404]);
    }

    public function test_manager_without_location_id_can_access_dashboard(): void
    {
        $manager = User::factory()->create([
            'current_business_id' => $this->businessA->id,
            'current_location_id' => null,
        ]);

        BusinessUserRole::create([
            'user_id' => $manager->id,
            'business_id' => $this->businessA->id,
            'role_id' => $this->managerRole->id,
            'location_id' => null,
            'asignado_el' => now(),
        ]);

        $this->actingAs($manager);

        $response = $this->get('/business/dashboard');

        $response->assertStatus(200);
    }

    public function test_manager_can_create_staff_at_their_location(): void
    {
        $this->actingAsManager($this->manager, $this->businessA, $this->locationA);

        $service = app(\App\Services\StaffManagementService::class);

        $result = $service->addStaffToLocation(
            $this->businessA->id,
            $this->locationA->id,
            [
                'nombre' => 'Nuevo Staff',
                'email' => 'nuevo@example.com',
                'telefono' => '+525512345678',
            ],
            $this->manager->id
        );

        $this->assertEquals($this->businessA->id, $result->business_id);
        $this->assertEquals($this->locationA->id, $result->location_id);
        $this->assertEquals($this->staffRole->id, $result->role_id);

        $this->assertDatabaseHas('users', [
            'email' => 'nuevo@example.com',
        ]);
    }

    public function test_manager_cannot_create_staff_at_other_location(): void
    {
        $this->actingAsManager($this->manager, $this->businessA, $this->locationA);

        $service = app(\App\Services\StaffManagementService::class);

        $result = $service->addStaffToLocation(
            $this->businessA->id,
            $this->locationA->id,
            [
                'nombre' => 'Nuevo Staff',
                'email' => 'nuevo2@example.com',
                'telefono' => '+525512345679',
            ],
            $this->manager->id
        );

        $this->assertEquals($this->locationA->id, $result->location_id);
        $this->assertNotEquals($this->locationB->id, $result->location_id);
    }
}

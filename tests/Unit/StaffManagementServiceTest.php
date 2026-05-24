<?php

namespace Tests\Unit;

use App\Models\Business;
use App\Models\BusinessLocation;
use App\Models\BusinessUserRole;
use App\Models\Role;
use App\Models\User;
use App\Services\StaffManagementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Traits\CreatesManagerUser;

class StaffManagementServiceTest extends TestCase
{
    use CreatesManagerUser, RefreshDatabase;

    private Business $business;

    private BusinessLocation $location1;

    private BusinessLocation $location2;

    private StaffManagementService $service;

    private Role $staffRole;

    private Role $adminRole;

    private Role $managerRole;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->business = Business::factory()->create(['estado' => 'approved']);
        $this->location1 = BusinessLocation::factory()->create([
            'business_id' => $this->business->id,
            'nombre' => 'Sucursal Uno',
            'activo' => true,
        ]);
        $this->location2 = BusinessLocation::factory()->create([
            'business_id' => $this->business->id,
            'nombre' => 'Sucursal Dos',
            'activo' => true,
        ]);

        $this->staffRole = Role::firstOrCreate(
            ['nombre' => 'NEGOCIO_STAFF'],
            ['display_name' => 'Staff del Negocio', 'descripcion' => 'Staff', 'nivel_jerarquia' => 1]
        );
        $this->adminRole = Role::firstOrCreate(
            ['nombre' => 'NEGOCIO_ADMIN'],
            ['display_name' => 'Administrador del Negocio', 'descripcion' => 'Admin', 'nivel_jerarquia' => 3]
        );
        $this->managerRole = Role::firstOrCreate(
            ['nombre' => 'NEGOCIO_MANAGER'],
            ['display_name' => 'Gerente del Negocio', 'descripcion' => 'Manager', 'nivel_jerarquia' => 2]
        );

        $this->manager = $this->createManagerUser($this->business, $this->location1);
        $this->actingAs($this->manager);

        $this->service = app(StaffManagementService::class);
    }

    public function test_list_location_staff_returns_only_location_users(): void
    {
        $staff1 = User::factory()->create();
        BusinessUserRole::create([
            'user_id' => $staff1->id,
            'business_id' => $this->business->id,
            'role_id' => $this->staffRole->id,
            'location_id' => $this->location1->id,
            'asignado_el' => now(),
        ]);

        $staff2 = User::factory()->create();
        BusinessUserRole::create([
            'user_id' => $staff2->id,
            'business_id' => $this->business->id,
            'role_id' => $this->staffRole->id,
            'location_id' => $this->location2->id,
            'asignado_el' => now(),
        ]);

        $result = $this->service->listLocationStaff($this->business->id, $this->location1->id);

        $location1UserIds = $result->pluck('user_id')->toArray();
        $this->assertContains($staff1->id, $location1UserIds);
        $this->assertNotContains($staff2->id, $location1UserIds);
    }

    public function test_add_staff_creates_user_if_not_exists(): void
    {
        $result = $this->service->addStaffToLocation(
            $this->business->id,
            $this->location1->id,
            [
                'nombre' => 'Staff Nuevo',
                'email' => 'nuevo@example.com',
                'telefono' => '+525512345678',
            ],
            $this->manager->id
        );

        $this->assertDatabaseHas('users', [
            'email' => 'nuevo@example.com',
            'nombre' => 'Staff Nuevo',
        ]);

        $this->assertEquals($this->staffRole->id, $result->role_id);
        $this->assertEquals($this->location1->id, $result->location_id);
    }

    public function test_add_staff_finds_existing_user_by_email(): void
    {
        $existingUser = User::factory()->create([
            'email' => 'existente@example.com',
        ]);

        $result = $this->service->addStaffToLocation(
            $this->business->id,
            $this->location1->id,
            [
                'nombre' => 'Otro Nombre',
                'email' => 'existente@example.com',
                'telefono' => '+525512345678',
            ],
            $this->manager->id
        );

        $this->assertEquals($existingUser->id, $result->user_id);
        $this->assertEquals('existente@example.com', $result->user->email);
    }

    public function test_add_staff_assigns_to_correct_location(): void
    {
        $result = $this->service->addStaffToLocation(
            $this->business->id,
            $this->location1->id,
            [
                'nombre' => 'Staff Sucursal 1',
                'email' => 's1@example.com',
                'telefono' => '+525512345678',
            ],
            $this->manager->id
        );

        $this->assertEquals($this->business->id, $result->business_id);
        $this->assertEquals($this->location1->id, $result->location_id);
    }

    public function test_update_staff_role_validates_no_escalation(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('No tienes permiso para asignar este rol.');

        $staffUser = User::factory()->create();
        $bur = BusinessUserRole::create([
            'user_id' => $staffUser->id,
            'business_id' => $this->business->id,
            'role_id' => $this->staffRole->id,
            'location_id' => $this->location1->id,
            'asignado_el' => now(),
        ]);

        $this->service->updateStaffRole(
            $this->business->id,
            $this->location1->id,
            $staffUser->id,
            'NEGOCIO_ADMIN',
            $this->manager->id
        );
    }

    public function test_remove_staff_soft_deletes_assignment(): void
    {
        $staffUser = User::factory()->create();
        BusinessUserRole::create([
            'user_id' => $staffUser->id,
            'business_id' => $this->business->id,
            'role_id' => $this->staffRole->id,
            'location_id' => $this->location1->id,
            'asignado_el' => now(),
        ]);

        $result = $this->service->removeStaffFromLocation(
            $this->business->id,
            $this->location1->id,
            $staffUser->id
        );

        $this->assertTrue($result);

        $this->assertDatabaseMissing('business_user_roles', [
            'user_id' => $staffUser->id,
            'business_id' => $this->business->id,
            'location_id' => $this->location1->id,
        ]);
    }

    public function test_cannot_remove_admin_from_location(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('No puedes remover a un NEGOCIO_ADMIN o PLATAFORMA_ADMIN.');

        $adminUser = User::factory()->create();
        BusinessUserRole::create([
            'user_id' => $adminUser->id,
            'business_id' => $this->business->id,
            'role_id' => $this->adminRole->id,
            'location_id' => $this->location1->id,
            'asignado_el' => now(),
        ]);

        $this->service->removeStaffFromLocation(
            $this->business->id,
            $this->location1->id,
            $adminUser->id
        );
    }
}

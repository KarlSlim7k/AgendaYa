<?php

namespace Tests\Feature\Admin;

use App\Models\Business;
use App\Models\BusinessLocation;
use App\Models\BusinessUserRole;
use App\Models\Role;
use App\Models\User;
use App\Services\StaffManagementService;
use Database\Factories\BusinessLocationFactory;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Traits\CreatesManagerUser;

class AdminStaffManagementTest extends TestCase
{
    use RefreshDatabase, CreatesManagerUser;

    private Business $business;
    private BusinessLocation $location;
    private BusinessLocation $location2;
    private User $admin;
    private StaffManagementService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->business = Business::factory()->create(['estado' => 'approved']);
        $this->location = BusinessLocation::factory()->create([
            'business_id' => $this->business->id,
            'activo' => true,
        ]);
        $this->location2 = BusinessLocation::factory()->create([
            'business_id' => $this->business->id,
            'activo' => true,
        ]);

        $this->admin = $this->createAdminUser($this->business);
        $this->service = app(StaffManagementService::class);
    }

    /** @test */
    public function get_available_roles_for_admin_returns_staff_final_manager(): void
    {
        $roles = $this->service->getAvailableRolesForAdmin();
        $roleNames = $roles->pluck('nombre')->toArray();

        $this->assertContains('NEGOCIO_STAFF', $roleNames);
        $this->assertContains('USUARIO_FINAL', $roleNames);
        $this->assertContains('NEGOCIO_MANAGER', $roleNames);
    }

    /** @test */
    public function admin_can_create_staff_with_negocio_staff_role(): void
    {
        $result = $this->service->addStaffToLocation(
            $this->business->id,
            $this->location->id,
            ['nombre' => 'Staff User', 'email' => 'staff@test.com', 'telefono' => '+525511111111'],
            $this->admin->id,
        );

        $this->assertEquals('NEGOCIO_STAFF', $result->role->nombre);
        $this->assertEquals('staff@test.com', $result->user->email);
    }

    /** @test */
    public function admin_can_create_staff_with_negocio_manager_role(): void
    {
        $result = $this->service->addStaffToLocation(
            $this->business->id,
            $this->location->id,
            ['nombre' => 'Manager User', 'email' => 'manager@test.com', 'telefono' => '+525522222222'],
            $this->admin->id,
            'NEGOCIO_MANAGER'
        );

        $this->assertEquals('NEGOCIO_MANAGER', $result->role->nombre);
        $this->assertEquals('manager@test.com', $result->user->email);
    }

    /** @test */
    public function admin_can_create_staff_in_different_location(): void
    {
        $result = $this->service->addStaffToLocation(
            $this->business->id,
            $this->location2->id,
            ['nombre' => 'Cross Location', 'email' => 'cross@test.com'],
            $this->admin->id,
            'NEGOCIO_STAFF'
        );

        $this->assertEquals($this->location2->id, $result->location_id);
    }

    /** @test */
    public function admin_can_update_staff_role(): void
    {
        $staff = $this->service->addStaffToLocation(
            $this->business->id,
            $this->location->id,
            ['nombre' => 'Upgrade User', 'email' => 'upgrade@test.com'],
            $this->admin->id,
        );

        $result = $this->service->updateStaffRole(
            $this->business->id,
            $this->location->id,
            $staff->user_id,
            'NEGOCIO_MANAGER',
            $this->admin->id,
            true
        );

        $this->assertEquals('NEGOCIO_MANAGER', $result->role->nombre);
    }

    /** @test */
    public function admin_can_remove_staff_from_location(): void
    {
        $staff = $this->service->addStaffToLocation(
            $this->business->id,
            $this->location->id,
            ['nombre' => 'Remove User', 'email' => 'remove@test.com'],
            $this->admin->id,
        );

        $result = $this->service->removeStaffFromLocation(
            $this->business->id,
            $this->location->id,
            $staff->user_id
        );

        $this->assertTrue($result);

        $this->assertDatabaseMissing('business_user_roles', [
            'id' => $staff->id,
        ]);
    }

    /** @test */
    public function admin_cannot_remove_themselves(): void
    {
        $assignment = BusinessUserRole::where('user_id', $this->admin->id)->first();

        $this->expectException(\RuntimeException::class);

        $this->service->removeStaffFromLocation(
            $this->business->id,
            $this->location->id,
            $this->admin->id
        );
    }

    /** @test */
    public function existing_user_email_reuses_user(): void
    {
        $existing = User::factory()->create(['email' => 'exists@test.com']);

        $result = $this->service->addStaffToLocation(
            $this->business->id,
            $this->location->id,
            ['nombre' => 'Exists User', 'email' => 'exists@test.com'],
            $this->admin->id,
            'NEGOCIO_MANAGER'
        );

        $this->assertEquals($existing->id, $result->user_id);
    }
}

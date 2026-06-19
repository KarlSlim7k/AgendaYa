<?php

namespace Tests\Feature\Admin;

use App\Models\Business;
use App\Models\BusinessLocation;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Traits\CreatesManagerUser;

class RBACAdminTest extends TestCase
{
    use RefreshDatabase, CreatesManagerUser;

    private Business $business;
    private BusinessLocation $location;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->business = Business::factory()->create(['estado' => 'approved']);
        $this->location = BusinessLocation::factory()->create([
            'business_id' => $this->business->id,
            'activo' => true,
        ]);
    }

    /** @test */
    public function negocio_admin_can_access_admin_dashboard(): void
    {
        $admin = $this->createAdminUser($this->business);
        $this->actingAs($admin);

        $response = $this->get(route('business.admin.dashboard'));
        $response->assertStatus(200);
    }

    /** @test */
    public function negocio_admin_can_access_staff_management(): void
    {
        $admin = $this->createAdminUser($this->business);
        $this->actingAs($admin);

        $response = $this->get(route('business.admin.staff'));
        $response->assertStatus(200);
    }

    /** @test */
    public function negocio_admin_can_access_admin_settings(): void
    {
        $admin = $this->createAdminUser($this->business);
        $this->actingAs($admin);

        $response = $this->get(route('business.admin.settings'));
        $response->assertStatus(200);
    }

    /** @test */
    public function negocio_staff_cannot_access_admin_routes(): void
    {
        $staff = $this->createStaffUser($this->business, $this->location);
        $this->actingAs($staff);

        $this->get(route('business.admin.dashboard'))->assertStatus(403);
        $this->get(route('business.admin.staff'))->assertStatus(403);
        $this->get(route('business.admin.settings'))->assertStatus(403);
    }

    /** @test */
    public function negocio_manager_cannot_access_admin_routes(): void
    {
        $manager = $this->createManagerUser($this->business, $this->location);
        $this->actingAs($manager);

        $this->get(route('business.admin.dashboard'))->assertStatus(403);
        $this->get(route('business.admin.staff'))->assertStatus(403);
        $this->get(route('business.admin.settings'))->assertStatus(403);
    }

    /** @test */
    public function usuariofinal_cannot_access_admin_routes(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->get(route('business.admin.dashboard'))->assertStatus(403);
        $this->get(route('business.admin.staff'))->assertStatus(403);
        $this->get(route('business.admin.settings'))->assertStatus(403);
    }

    /** @test */
    public function admin_dashboard_requires_auth(): void
    {
        $response = $this->get(route('business.admin.dashboard'));
        $response->assertRedirect(route('login'));
    }
}

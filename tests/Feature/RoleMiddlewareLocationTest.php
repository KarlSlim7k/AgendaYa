<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessLocation;
use App\Models\BusinessUserRole;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Traits\CreatesManagerUser;

class RoleMiddlewareLocationTest extends TestCase
{
    use CreatesManagerUser, RefreshDatabase;

    private Business $business;

    private BusinessLocation $location;

    private Role $managerRole;

    private Role $adminRole;

    protected function setUp(): void
    {
        parent::setUp();

        $this->business = Business::factory()->create(['estado' => 'approved']);
        $this->location = BusinessLocation::factory()->create([
            'business_id' => $this->business->id,
            'activo' => true,
        ]);

        $this->managerRole = Role::firstOrCreate(
            ['nombre' => 'NEGOCIO_MANAGER'],
            ['display_name' => 'Gerente del Negocio', 'descripcion' => 'Manager', 'nivel_jerarquia' => 2]
        );
        $this->adminRole = Role::firstOrCreate(
            ['nombre' => 'NEGOCIO_ADMIN'],
            ['display_name' => 'Administrador del Negocio', 'descripcion' => 'Admin', 'nivel_jerarquia' => 3]
        );
    }

    public function test_role_middleware_auto_assigns_location_id_for_manager(): void
    {
        $manager = User::factory()->create([
            'current_business_id' => null,
            'current_location_id' => null,
        ]);

        BusinessUserRole::create([
            'user_id' => $manager->id,
            'business_id' => $this->business->id,
            'role_id' => $this->managerRole->id,
            'location_id' => $this->location->id,
            'asignado_el' => now(),
        ]);

        $this->actingAs($manager);

        $response = $this->get('/business/dashboard');

        $this->assertNotEquals(403, $response->getStatusCode());

        $manager->refresh();
        $this->assertEquals($this->location->id, $manager->current_location_id);
    }

    public function test_role_middleware_allows_manager_without_location_assignment(): void
    {
        $manager = User::factory()->create([
            'current_business_id' => null,
            'current_location_id' => null,
        ]);

        BusinessUserRole::create([
            'user_id' => $manager->id,
            'business_id' => $this->business->id,
            'role_id' => $this->managerRole->id,
            'location_id' => null,
            'asignado_el' => now(),
        ]);

        $this->actingAs($manager);

        $response = $this->get('/business/dashboard');

        // Manager sin location_id puede acceder al dashboard general
        $response->assertStatus(200);
    }

    public function test_role_middleware_allows_admin_without_location_id(): void
    {
        $admin = User::factory()->create([
            'current_business_id' => $this->business->id,
            'current_location_id' => null,
            'email_verified_at' => now(),
        ]);

        BusinessUserRole::create([
            'user_id' => $admin->id,
            'business_id' => $this->business->id,
            'role_id' => $this->adminRole->id,
            'location_id' => null,
            'asignado_el' => now(),
        ]);

        $this->actingAs($admin);

        $this->assertTrue($admin->hasRoleInBusiness('NEGOCIO_ADMIN', $this->business->id));

        $this->assertNull($admin->current_location_id);
    }
}

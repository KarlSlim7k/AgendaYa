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

class BusinessLocationCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\RolesAndPermissionsSeeder']);
    }

    private function adminFor(Business $business): User
    {
        $user = User::factory()->create(['current_business_id' => $business->id]);
        $role = Role::where('nombre', 'NEGOCIO_ADMIN')->first();
        BusinessUserRole::create([
            'user_id' => $user->id,
            'business_id' => $business->id,
            'role_id' => $role->id,
        ]);

        return $user->fresh();
    }

    /** @test */
    public function it_creates_a_business_and_makes_caller_admin()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/business', [
            'nombre' => 'Barbería El Corte',
            'categoria' => 'peluqueria',
            'email' => 'contacto@elcorte.mx',
            'telefono' => '+525512345678',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.nombre', 'Barbería El Corte')
            ->assertJsonPath('data.estado', 'pending');

        $businessId = $response->json('data.id');

        $this->assertDatabaseHas('business_user_roles', [
            'user_id' => $user->id,
            'business_id' => $businessId,
        ]);
        $this->assertEquals($businessId, $user->fresh()->current_business_id);
    }

    /** @test */
    public function it_updates_the_active_business_but_ignores_estado()
    {
        $business = Business::factory()->create(['estado' => 'approved', 'nombre' => 'Viejo']);
        Sanctum::actingAs($this->adminFor($business));

        $response = $this->putJson('/api/v1/business', [
            'nombre' => 'Nuevo Nombre',
            'estado' => 'suspended', // debe ignorarse
        ]);

        $response->assertOk()->assertJsonPath('data.nombre', 'Nuevo Nombre');
        $this->assertEquals('approved', $business->fresh()->estado);
    }

    /** @test */
    public function it_denies_business_update_to_non_admin()
    {
        $business = Business::factory()->create(['estado' => 'approved']);
        $staff = User::factory()->create(['current_business_id' => $business->id]);
        $role = Role::where('nombre', 'NEGOCIO_STAFF')->first();
        BusinessUserRole::create([
            'user_id' => $staff->id,
            'business_id' => $business->id,
            'role_id' => $role->id,
        ]);

        Sanctum::actingAs($staff->fresh());

        $this->putJson('/api/v1/business', ['nombre' => 'Hackeado'])
            ->assertForbidden();
    }

    /** @test */
    public function it_creates_a_location_in_the_active_business()
    {
        $business = Business::factory()->create(['estado' => 'approved']);
        Sanctum::actingAs($this->adminFor($business));

        $response = $this->postJson('/api/v1/locations', [
            'nombre' => 'Sucursal Centro',
            'direccion' => 'Av. Juárez 100',
            'ciudad' => 'CDMX',
            'estado' => 'Ciudad de México',
            'codigo_postal' => '06000',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.nombre', 'Sucursal Centro')
            ->assertJsonPath('data.business_id', $business->id);

        $this->assertDatabaseHas('business_locations', [
            'nombre' => 'Sucursal Centro',
            'business_id' => $business->id,
            'zona_horaria' => 'America/Mexico_City',
        ]);
    }

    /** @test */
    public function it_validates_codigo_postal_format()
    {
        $business = Business::factory()->create(['estado' => 'approved']);
        Sanctum::actingAs($this->adminFor($business));

        $this->postJson('/api/v1/locations', [
            'nombre' => 'Sucursal Mala',
            'direccion' => 'Calle X',
            'ciudad' => 'CDMX',
            'estado' => 'CDMX',
            'codigo_postal' => 'ABC',
        ])->assertStatus(422)->assertJsonValidationErrors('codigo_postal');
    }

    /** @test */
    public function it_prevents_updating_location_from_another_business()
    {
        $businessA = Business::factory()->create(['estado' => 'approved']);
        $businessB = Business::factory()->create(['estado' => 'approved']);
        $locationB = BusinessLocation::factory()->create(['business_id' => $businessB->id]);

        Sanctum::actingAs($this->adminFor($businessA));

        // El Global Scope de BusinessLocation impide ver la sucursal ajena → 404
        $this->putJson("/api/v1/locations/{$locationB->id}", ['nombre' => 'Robada'])
            ->assertNotFound();
    }

    /** @test */
    public function it_soft_deletes_a_location()
    {
        $business = Business::factory()->create(['estado' => 'approved']);
        $location = BusinessLocation::factory()->create(['business_id' => $business->id]);

        Sanctum::actingAs($this->adminFor($business));

        $this->deleteJson("/api/v1/locations/{$location->id}")->assertOk();
        $this->assertSoftDeleted('business_locations', ['id' => $location->id]);
    }
}

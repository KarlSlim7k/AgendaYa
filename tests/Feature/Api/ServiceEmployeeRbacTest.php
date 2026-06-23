<?php

namespace Tests\Feature\Api;

use App\Models\Business;
use App\Models\BusinessLocation;
use App\Models\BusinessUserRole;
use App\Models\Employee;
use App\Models\Role;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Regresión: AppServiceProvider tenía Gate::define('servicio.*'|'empleado.*', fn() => true)
 * que aprobaba TODAS las operaciones sin importar el rol. Este test fija el comportamiento
 * correcto enrutando a ServicePolicy/EmployeePolicy reales.
 */
class ServiceEmployeeRbacTest extends TestCase
{
    use RefreshDatabase;

    protected Business $business;
    protected BusinessLocation $location;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\RolesAndPermissionsSeeder']);

        $this->business = Business::factory()->create(['estado' => 'approved']);
        $this->location = BusinessLocation::factory()->create(['business_id' => $this->business->id]);
    }

    protected function userWithRole(string $roleName, ?int $locationId = null): User
    {
        $user = User::factory()->create();
        $role = Role::where('nombre', $roleName)->first();

        BusinessUserRole::create([
            'user_id' => $user->id,
            'business_id' => $this->business->id,
            'role_id' => $role->id,
            'location_id' => $locationId,
        ]);

        $user->current_business_id = $this->business->id;
        if ($locationId) {
            $user->current_location_id = $locationId;
        }
        $user->save();

        return $user->refresh();
    }

    /** @test */
    public function staff_cannot_create_service()
    {
        Sanctum::actingAs($this->userWithRole('NEGOCIO_STAFF'));

        $response = $this->postJson('/api/v1/services', [
            'nombre' => 'Intento de staff',
            'duracion_minutos' => 30,
            'precio' => 100,
        ]);

        $response->assertForbidden();
    }

    /** @test */
    public function staff_cannot_update_service()
    {
        $service = Service::factory()->create(['business_id' => $this->business->id]);

        Sanctum::actingAs($this->userWithRole('NEGOCIO_STAFF'));

        $response = $this->putJson("/api/v1/services/{$service->id}", [
            'nombre' => 'Actualizado por staff',
        ]);

        $response->assertForbidden();
    }

    /** @test */
    public function staff_cannot_delete_service()
    {
        $service = Service::factory()->create(['business_id' => $this->business->id]);

        Sanctum::actingAs($this->userWithRole('NEGOCIO_STAFF'));

        $response = $this->deleteJson("/api/v1/services/{$service->id}");

        $response->assertForbidden();
    }

    /** @test */
    public function manager_cannot_create_or_update_or_delete_service()
    {
        Sanctum::actingAs($this->userWithRole('NEGOCIO_MANAGER', $this->location->id));

        $this->postJson('/api/v1/services', [
            'nombre' => 'Intento de manager',
            'duracion_minutos' => 30,
            'precio' => 100,
        ])->assertForbidden();

        $service = Service::factory()->create(['business_id' => $this->business->id]);

        $this->putJson("/api/v1/services/{$service->id}", ['nombre' => 'x'])->assertForbidden();
        $this->deleteJson("/api/v1/services/{$service->id}")->assertForbidden();
    }

    /** @test */
    public function admin_can_create_update_delete_service()
    {
        Sanctum::actingAs($this->userWithRole('NEGOCIO_ADMIN'));

        $created = $this->postJson('/api/v1/services', [
            'nombre' => 'Servicio admin',
            'duracion_minutos' => 30,
            'precio' => 100,
        ])->assertCreated();

        $serviceId = $created->json('data.id');

        $this->putJson("/api/v1/services/{$serviceId}", ['nombre' => 'Editado'])->assertOk();
        $this->deleteJson("/api/v1/services/{$serviceId}")->assertOk();
    }

    /** @test */
    public function staff_cannot_create_update_or_delete_employee()
    {
        $service = Service::factory()->create(['business_id' => $this->business->id]);

        Sanctum::actingAs($this->userWithRole('NEGOCIO_STAFF'));

        $this->postJson('/api/v1/employees', [
            'nombre' => 'Empleado staff',
            'email' => 'staff-emp@example.com',
            'service_ids' => [$service->id],
        ])->assertForbidden();

        $employee = Employee::factory()->create([
            'business_id' => $this->business->id,
            'location_id' => $this->location->id,
        ]);

        $this->putJson("/api/v1/employees/{$employee->id}", ['nombre' => 'x'])->assertForbidden();
        $this->deleteJson("/api/v1/employees/{$employee->id}")->assertForbidden();
    }

    /** @test */
    public function manager_can_manage_employees_only_in_own_location()
    {
        $otherLocation = BusinessLocation::factory()->create(['business_id' => $this->business->id]);

        Sanctum::actingAs($this->userWithRole('NEGOCIO_MANAGER', $this->location->id));

        $ownEmployee = Employee::factory()->create([
            'business_id' => $this->business->id,
            'location_id' => $this->location->id,
        ]);

        $otherEmployee = Employee::factory()->create([
            'business_id' => $this->business->id,
            'location_id' => $otherLocation->id,
        ]);

        $this->putJson("/api/v1/employees/{$ownEmployee->id}", ['nombre' => 'Editado por manager'])
            ->assertOk();

        // ScopeByLocation filtra al employee de otra sucursal antes de llegar a la Policy: 404, no 403.
        $this->putJson("/api/v1/employees/{$otherEmployee->id}", ['nombre' => 'No deberia poder'])
            ->assertNotFound();
    }
}

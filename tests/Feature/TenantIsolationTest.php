<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Business;
use App\Models\BusinessLocation;
use App\Models\BusinessUserRole;
use App\Models\Employee;
use App\Models\Role;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Traits\CreatesManagerUser;

class TenantIsolationTest extends TestCase
{
    use CreatesManagerUser, RefreshDatabase;

    private Business $businessA;

    private Business $businessB;

    private BusinessLocation $locationA1;

    private BusinessLocation $locationA2;

    private BusinessLocation $locationB1;

    protected function setUp(): void
    {
        parent::setUp();

        $this->businessA = Business::factory()->create(['estado' => 'approved']);
        $this->businessB = Business::factory()->create(['estado' => 'approved']);

        $this->locationA1 = BusinessLocation::factory()->create([
            'business_id' => $this->businessA->id,
            'nombre' => 'Sucursal A1',
            'activo' => true,
        ]);
        $this->locationA2 = BusinessLocation::factory()->create([
            'business_id' => $this->businessA->id,
            'nombre' => 'Sucursal A2',
            'activo' => true,
        ]);
        $this->locationB1 = BusinessLocation::factory()->create([
            'business_id' => $this->businessB->id,
            'nombre' => 'Sucursal B1',
            'activo' => true,
        ]);
    }

    public function test_tenant_isolation_prevents_cross_business_access(): void
    {
        $adminA = $this->createAdminUser($this->businessA);

        $employeeB = Employee::factory()->create([
            'business_id' => $this->businessB->id,
            'location_id' => $this->locationB1->id,
        ]);

        $this->actingAs($adminA);

        $response = $this->getJson("/api/v1/employees/{$employeeB->id}");

        $this->assertContains($response->status(), [403, 404]);
    }

    public function test_tenant_isolation_prevents_cross_location_access_for_manager(): void
    {
        $manager = $this->createManagerUser($this->businessA, $this->locationA1);

        $service = Service::factory()->create(['business_id' => $this->businessA->id]);
        $employeeA2 = Employee::factory()->create([
            'business_id' => $this->businessA->id,
            'location_id' => $this->locationA2->id,
        ]);

        $appointmentA2 = Appointment::factory()->create([
            'business_id' => $this->businessA->id,
            'business_location_id' => $this->locationA2->id,
            'employee_id' => $employeeA2->id,
            'service_id' => $service->id,
        ]);

        $this->actingAsManager($manager, $this->businessA, $this->locationA1);

        $response = $this->getJson("/api/v1/appointments/{$appointmentA2->id}");

        $this->assertContains($response->status(), [403, 404]);
    }

    public function test_admin_can_access_all_locations_in_their_business(): void
    {
        $admin = $this->createAdminUser($this->businessA);

        $service = Service::factory()->create(['business_id' => $this->businessA->id]);
        $employeeA1 = Employee::factory()->create([
            'business_id' => $this->businessA->id,
            'location_id' => $this->locationA1->id,
        ]);
        $employeeA2 = Employee::factory()->create([
            'business_id' => $this->businessA->id,
            'location_id' => $this->locationA2->id,
        ]);

        Appointment::factory()->create([
            'business_id' => $this->businessA->id,
            'business_location_id' => $this->locationA1->id,
            'employee_id' => $employeeA1->id,
            'service_id' => $service->id,
        ]);
        Appointment::factory()->create([
            'business_id' => $this->businessA->id,
            'business_location_id' => $this->locationA2->id,
            'employee_id' => $employeeA2->id,
            'service_id' => $service->id,
        ]);

        $this->actingAs($admin);

        $appointments = Appointment::all();

        $this->assertCount(2, $appointments);
    }

    public function test_business_user_without_current_business_id_sees_no_tenant_data(): void
    {
        // Usuario con rol de negocio (NEGOCIO_ADMIN) pero current_business_id vacío
        // (sesión inconsistente). El Global Scope debe vaciar el resultado en vez
        // de dejarlo sin filtrar (lo que filtraría todos los tenants).
        $admin = $this->createAdminUser($this->businessA);
        $admin->current_business_id = null;
        $admin->save();

        Service::factory()->create(['business_id' => $this->businessA->id]);
        Service::factory()->create(['business_id' => $this->businessB->id]);
        Employee::factory()->create([
            'business_id' => $this->businessA->id,
            'location_id' => $this->locationA1->id,
        ]);
        BusinessLocation::factory()->create(['business_id' => $this->businessA->id]);

        $this->actingAs($admin->refresh());

        $this->assertCount(0, Service::all());
        $this->assertCount(0, Employee::all());
        $this->assertCount(0, BusinessLocation::all());
        $this->assertCount(0, Appointment::all());
    }

    public function test_platform_admin_bypasses_tenant_isolation(): void
    {
        $platformAdmin = User::factory()->create([
            'current_business_id' => $this->businessA->id,
        ]);

        $platformRole = Role::firstOrCreate(
            ['nombre' => 'PLATAFORMA_ADMIN'],
            ['display_name' => 'Administrador de Plataforma', 'descripcion' => 'Superadmin', 'nivel_jerarquia' => 4]
        );

        BusinessUserRole::create([
            'user_id' => $platformAdmin->id,
            'business_id' => $this->businessA->id,
            'role_id' => $platformRole->id,
            'asignado_el' => now(),
        ]);

        $this->actingAs($platformAdmin);

        $response = $this->get('/admin/dashboard');

        $response->assertSuccessful();
    }
}

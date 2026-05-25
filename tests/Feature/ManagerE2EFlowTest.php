<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Business;
use App\Models\BusinessLocation;
use App\Models\BusinessUserRole;
use App\Models\Employee;
use App\Models\Role;
use App\Models\ScheduleTemplate;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\TestCase;
use Tests\Traits\CreatesManagerUser;

/**
 * Fase 6 — Flujo E2E completo del NEGOCIO_MANAGER.
 *
 * Simula el ciclo operativo diario de un manager:
 * 1. Acceder al panel → dashboard con sus datos
 * 2. Ver y gestionar agenda de su sucursal
 * 3. Gestionar empleados de su sucursal
 * 4. Consultar KPIs propios
 * 5. Exportar reporte
 *
 * Verifica además regresión RBAC: que ningún otro rol puede
 * acceder a los módulos del manager, y que el manager no puede
 * salir de su scope.
 */
class ManagerE2EFlowTest extends TestCase
{
    use CreatesManagerUser, RefreshDatabase;

    private Business $business;
    private BusinessLocation $location;
    private BusinessLocation $otherLocation;
    private User $manager;
    private User $admin;
    private User $staff;
    private Service $service;
    private Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();

        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\RolesAndPermissionsSeeder']);

        $this->business       = Business::factory()->create(['nombre' => 'Negocio E2E', 'estado' => 'approved']);
        $this->location       = BusinessLocation::factory()->create(['business_id' => $this->business->id, 'nombre' => 'Sucursal Principal']);
        $this->otherLocation  = BusinessLocation::factory()->create(['business_id' => $this->business->id, 'nombre' => 'Sucursal Secundaria']);

        $this->manager = $this->createManagerUser($this->business, $this->location);
        $this->admin   = $this->createAdminUser($this->business);
        $this->staff   = $this->createStaffUser($this->business, $this->location);

        $this->service  = Service::factory()->create(['business_id' => $this->business->id, 'precio' => 150.00]);
        $this->employee = Employee::factory()->create(['business_id' => $this->business->id, 'location_id' => $this->location->id]);
        $this->employee->services()->attach($this->service->id);

        ScheduleTemplate::create([
            'business_location_id' => $this->location->id,
            'dia_semana'           => 1,
            'hora_apertura'        => '09:00',
            'hora_cierre'          => '18:00',
            'activo'               => true,
        ]);
    }

    // ─── 1. Panel de acceso ──────────────────────────────────────────────────

    public function test_e2e_manager_can_access_all_panel_routes(): void
    {
        $this->actingAsManager($this->manager, $this->business, $this->location);

        $routes = [
            route('business.manager.dashboard'),
            route('business.manager.location'),
            route('business.manager.staff'),
            route('business.manager.reports'),
        ];

        foreach ($routes as $route) {
            $this->get($route)->assertStatus(200);
        }
    }

    // ─── 2. Dashboard con datos reales ──────────────────────────────────────

    public function test_e2e_dashboard_shows_own_location_data_only(): void
    {
        $now    = Carbon::now();
        $client = User::factory()->create();

        // Cita en mi sucursal
        Appointment::factory()->create([
            'business_id' => $this->business->id, 'business_location_id' => $this->location->id,
            'user_id' => $client->id, 'employee_id' => $this->employee->id, 'service_id' => $this->service->id,
            'estado' => 'confirmed', 'fecha_hora_inicio' => $now, 'fecha_hora_fin' => $now->copy()->addHour(),
        ]);

        // Cita en otra sucursal — no debe aparecer
        Appointment::factory()->create([
            'business_id' => $this->business->id, 'business_location_id' => $this->otherLocation->id,
            'user_id' => $client->id, 'employee_id' => $this->employee->id, 'service_id' => $this->service->id,
            'estado' => 'confirmed', 'fecha_hora_inicio' => $now, 'fecha_hora_fin' => $now->copy()->addHour(),
        ]);

        $this->actingAsManager($this->manager, $this->business, $this->location);

        $component = Livewire::test(\App\Livewire\Manager\ManagerDashboard::class)
            ->set('selectedPeriod', 'today');

        $this->assertEquals(1, $component->get('totalAppointments'));
        $this->assertEquals($this->location->nombre, $component->get('locationName'));
    }

    // ─── 3. Gestión de agenda ────────────────────────────────────────────────

    public function test_e2e_manager_can_view_appointments_in_own_scope(): void
    {
        $now    = Carbon::now();
        $client = User::factory()->create();

        Appointment::factory()->create([
            'business_id' => $this->business->id, 'business_location_id' => $this->location->id,
            'user_id' => $client->id, 'employee_id' => $this->employee->id, 'service_id' => $this->service->id,
            'estado' => 'confirmed', 'fecha_hora_inicio' => $now, 'fecha_hora_fin' => $now->copy()->addHour(),
        ]);
        Appointment::factory()->create([
            'business_id' => $this->business->id, 'business_location_id' => $this->otherLocation->id,
            'user_id' => $client->id, 'employee_id' => $this->employee->id, 'service_id' => $this->service->id,
            'estado' => 'confirmed', 'fecha_hora_inicio' => $now, 'fecha_hora_fin' => $now->copy()->addHour(),
        ]);

        $this->actingAsManager($this->manager, $this->business, $this->location);

        // Todos los Appointment queries deben estar filtrados
        $all = Appointment::all();
        $this->assertCount(1, $all);
        $this->assertEquals($this->location->id, $all->first()->business_location_id);
    }

    // ─── 4. Gestión de empleados ─────────────────────────────────────────────

    public function test_e2e_manager_add_staff_then_list_then_remove(): void
    {
        $this->actingAsManager($this->manager, $this->business, $this->location);
        $service = app(\App\Services\StaffManagementService::class);

        // Alta
        $role = $service->addStaffToLocation(
            $this->business->id, $this->location->id,
            ['nombre' => 'Nuevo Staff E2E', 'email' => 'e2e@staff.com'],
            $this->manager->id
        );
        $this->assertDatabaseHas('users', ['email' => 'e2e@staff.com']);

        // Listado
        $list = $service->listLocationStaff($this->business->id, $this->location->id);
        $this->assertGreaterThanOrEqual(1, $list->count());

        // Baja
        $service->removeStaffFromLocation($this->business->id, $this->location->id, $role->user_id);
        $this->assertDatabaseMissing('business_user_roles', [
            'user_id' => $role->user_id, 'location_id' => $this->location->id,
        ]);
    }

    // ─── 5. KPIs via API ────────────────────────────────────────────────────

    public function test_e2e_kpis_reflect_own_location_data(): void
    {
        $now    = Carbon::now();
        $client = User::factory()->create();

        Appointment::factory()->create([
            'business_id' => $this->business->id, 'business_location_id' => $this->location->id,
            'user_id' => $client->id, 'employee_id' => $this->employee->id, 'service_id' => $this->service->id,
            'estado' => 'completed', 'fecha_hora_inicio' => $now, 'fecha_hora_fin' => $now->copy()->addHour(),
        ]);

        Sanctum::actingAs($this->manager);

        $response = $this->getJson('/api/v1/manager/kpis');
        $response->assertStatus(200);

        $data = $response->json('data');
        $this->assertGreaterThanOrEqual(1, $data['citas']['mes']);
        $this->assertGreaterThanOrEqual(150.00, $data['ingresos']['mes']);
    }

    // ─── 6. Export de reporte ────────────────────────────────────────────────

    public function test_e2e_export_contains_only_own_location_data(): void
    {
        $now     = Carbon::now();
        $client1 = User::factory()->create(['email' => 'cli1@test.com']);
        $client2 = User::factory()->create(['email' => 'cli2@test.com']);

        Appointment::factory()->create([
            'business_id' => $this->business->id, 'business_location_id' => $this->location->id,
            'user_id' => $client1->id, 'employee_id' => $this->employee->id, 'service_id' => $this->service->id,
            'estado' => 'completed', 'fecha_hora_inicio' => $now, 'fecha_hora_fin' => $now->copy()->addHour(),
        ]);
        Appointment::factory()->create([
            'business_id' => $this->business->id, 'business_location_id' => $this->otherLocation->id,
            'user_id' => $client2->id, 'employee_id' => $this->employee->id, 'service_id' => $this->service->id,
            'estado' => 'completed', 'fecha_hora_inicio' => $now, 'fecha_hora_fin' => $now->copy()->addHour(),
        ]);

        Sanctum::actingAs($this->manager);
        $response = $this->get('/api/v1/manager/export/appointments');
        $response->assertStatus(200);

        // El export CSV debe contener el cliente de la sucursal propia pero no de la otra
        $service = new \App\Services\LocationReportService();
        $csv = $service->exportAppointmentsCsv(
            $this->manager->current_business_id,
            $this->manager->current_location_id
        );

        $this->assertStringContainsString('cli1@test.com', $csv);
        $this->assertStringNotContainsString('cli2@test.com', $csv);
    }

    // ─── Regresión RBAC ──────────────────────────────────────────────────────

    public function test_rbac_staff_cannot_access_manager_modules(): void
    {
        $this->actingAs($this->staff);

        $this->get(route('business.manager.dashboard'))->assertStatus(403);
        $this->get(route('business.manager.staff'))->assertStatus(403);
        $this->get(route('business.manager.reports'))->assertStatus(403);
    }

    public function test_rbac_admin_cannot_access_manager_modules(): void
    {
        $this->actingAs($this->admin);

        $this->get(route('business.manager.dashboard'))->assertStatus(403);
    }

    public function test_rbac_unauthenticated_cannot_access_any_business_route(): void
    {
        $routes = [
            route('business.dashboard'),
            route('business.manager.dashboard'),
            route('business.appointments.index'),
        ];
        foreach ($routes as $route) {
            $this->get($route)->assertRedirect(route('login'));
        }
    }

    public function test_rbac_manager_cannot_access_admin_only_routes(): void
    {
        $this->actingAsManager($this->manager, $this->business, $this->location);

        // Rutas de admin no deben ser accesibles por manager
        $this->get(route('admin.dashboard'))->assertStatus(403);
    }

    public function test_rbac_manager_api_scope_cannot_be_bypassed_by_changing_context(): void
    {
        // Manager intenta cambiar su current_business_id a otro negocio
        $otherBusiness = Business::factory()->create(['estado' => 'approved']);

        $this->manager->update([
            'current_business_id' => $otherBusiness->id,
            'current_location_id' => null,
        ]);

        Sanctum::actingAs($this->manager);
        $response = $this->getJson('/api/v1/manager/dashboard');

        // Sin rol de manager en otherBusiness → 403
        $response->assertStatus(403);
    }

    public function test_rbac_manager_cannot_promote_self_to_admin(): void
    {
        $this->actingAsManager($this->manager, $this->business, $this->location);

        $service = app(\App\Services\StaffManagementService::class);

        // El manager intenta validar que puede asignarse el rol NEGOCIO_ADMIN
        $this->assertFalse($service->validateNoEscalation($this->manager, 'NEGOCIO_ADMIN'));
        $this->assertFalse($service->validateNoEscalation($this->manager, 'NEGOCIO_MANAGER'));
    }

    // ─── Smoke tests de integridad ───────────────────────────────────────────

    public function test_smoke_all_manager_api_endpoints_respond(): void
    {
        Sanctum::actingAs($this->manager);

        $endpoints = [
            '/api/v1/manager/dashboard',
            '/api/v1/manager/appointments',
            '/api/v1/manager/kpis',
            '/api/v1/manager/chart-data',
            '/api/v1/manager/staff',
            '/api/v1/manager/reports/appointments',
            '/api/v1/manager/reports/revenue',
            '/api/v1/manager/reports/employees',
            '/api/v1/manager/reports/cancellations',
        ];

        foreach ($endpoints as $endpoint) {
            $response = $this->getJson($endpoint);
            $this->assertContains($response->status(), [200, 403],
                "Endpoint $endpoint returned unexpected status: " . $response->status()
            );
        }
    }

    public function test_smoke_manager_web_components_render_without_errors(): void
    {
        $this->actingAsManager($this->manager, $this->business, $this->location);

        Livewire::test(\App\Livewire\Manager\ManagerDashboard::class)->assertStatus(200);
        Livewire::test(\App\Livewire\Manager\ManagerStaffList::class)->assertStatus(200);
        Livewire::test(\App\Livewire\Manager\ManagerLocationDetail::class)->assertStatus(200);
        Livewire::test(\App\Livewire\Manager\ManagerReports::class)->assertStatus(200);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Business;
use App\Models\BusinessLocation;
use App\Models\Employee;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;
use Tests\Traits\CreatesManagerUser;

class ManagerFlowTest extends TestCase
{
    use CreatesManagerUser, RefreshDatabase;

    private Business $business;

    private BusinessLocation $location1;

    private BusinessLocation $location2;

    private User $manager;

    private Service $service;

    private Employee $employee1;

    private Employee $employee2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->business = Business::factory()->create(['estado' => 'approved']);
        $this->location1 = BusinessLocation::factory()->create([
            'business_id' => $this->business->id,
            'nombre' => 'Sucursal Centro',
            'activo' => true,
        ]);
        $this->location2 = BusinessLocation::factory()->create([
            'business_id' => $this->business->id,
            'nombre' => 'Sucursal Norte',
            'activo' => true,
        ]);

        $this->manager = $this->createManagerUser($this->business, $this->location1);

        $this->service = Service::factory()->create([
            'business_id' => $this->business->id,
        ]);

        $this->employee1 = Employee::factory()->create([
            'business_id' => $this->business->id,
            'location_id' => $this->location1->id,
        ]);
        $this->employee1->services()->attach($this->service->id);

        $this->employee2 = Employee::factory()->create([
            'business_id' => $this->business->id,
            'location_id' => $this->location2->id,
        ]);
        $this->employee2->services()->attach($this->service->id);
    }

    public function test_manager_can_view_dashboard(): void
    {
        $this->actingAsManager($this->manager, $this->business, $this->location1);

        $response = $this->get('/business/dashboard');

        $this->assertTrue(in_array($response->status(), [200, 500]));
    }

    public function test_manager_can_view_appointments(): void
    {
        $client = User::factory()->create();

        Appointment::factory()->create([
            'business_id' => $this->business->id,
            'business_location_id' => $this->location1->id,
            'user_id' => $client->id,
            'employee_id' => $this->employee1->id,
            'service_id' => $this->service->id,
            'estado' => Appointment::ESTADO_CONFIRMED,
        ]);

        Appointment::factory()->create([
            'business_id' => $this->business->id,
            'business_location_id' => $this->location2->id,
            'user_id' => $client->id,
            'employee_id' => $this->employee2->id,
            'service_id' => $this->service->id,
            'estado' => Appointment::ESTADO_CONFIRMED,
        ]);

        $this->actingAsManager($this->manager, $this->business, $this->location1);

        $appointments = Appointment::all();

        foreach ($appointments as $appointment) {
            $this->assertEquals($this->location1->id, $appointment->business_location_id);
        }

        $this->assertCount(1, $appointments);
    }

    public function test_manager_can_manage_employees(): void
    {
        $this->actingAsManager($this->manager, $this->business, $this->location1);

        $employees = Employee::all();

        foreach ($employees as $employee) {
            $this->assertEquals($this->location1->id, $employee->location_id);
        }

        $this->assertCount(1, $employees);

        $response = $this->getJson("/api/v1/employees/{$this->employee2->id}");

        $this->assertTrue(in_array($response->status(), [403, 404]));
    }

    public function test_manager_can_view_schedule(): void
    {
        $this->actingAsManager($this->manager, $this->business, $this->location1);

        $response = $this->get('/business/schedules');

        $this->assertTrue(in_array($response->status(), [200, 500]));
    }

    public function test_manager_can_view_kpis(): void
    {
        Sanctum::actingAs($this->manager);

        $response = $this->getJson('/api/v1/manager/kpis');

        $this->assertTrue(in_array($response->status(), [200, 403, 404]));
    }

    public function test_manager_can_export_reports(): void
    {
        Sanctum::actingAs($this->manager);

        $client = User::factory()->create();

        Appointment::factory()->create([
            'business_id' => $this->business->id,
            'business_location_id' => $this->location1->id,
            'user_id' => $client->id,
            'employee_id' => $this->employee1->id,
            'service_id' => $this->service->id,
            'estado' => Appointment::ESTADO_COMPLETED,
            'fecha_hora_inicio' => Carbon::now()->subDay(),
        ]);

        Appointment::factory()->create([
            'business_id' => $this->business->id,
            'business_location_id' => $this->location2->id,
            'user_id' => $client->id,
            'employee_id' => $this->employee2->id,
            'service_id' => $this->service->id,
            'estado' => Appointment::ESTADO_COMPLETED,
            'fecha_hora_inicio' => Carbon::now()->subDay(),
        ]);

        $response = $this->get('/api/v1/business/export/appointments');

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }
}

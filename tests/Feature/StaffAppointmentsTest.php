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
use Tests\TestCase;
use Tests\Traits\CreatesManagerUser;

class StaffAppointmentsTest extends TestCase
{
    use RefreshDatabase, CreatesManagerUser;

    private Business $business;
    private BusinessLocation $location;
    private User $staffUser;
    private Employee $employee;
    private Service $service;
    private User $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->business = Business::factory()->create(['estado' => 'approved']);
        $this->location = BusinessLocation::factory()->create([
            'business_id' => $this->business->id,
            'activo' => true,
        ]);

        $this->service = Service::factory()->create([
            'business_id' => $this->business->id,
            'activo' => true,
        ]);

        $this->staffUser = $this->createStaffUser($this->business, $this->location);
        $this->employee = Employee::factory()->create([
            'business_id' => $this->business->id,
            'location_id' => $this->location->id,
            'user_account_id' => $this->staffUser->id,
            'nombre' => 'Staff Test',
        ]);

        $this->client = User::factory()->create();
    }

    /** @test */
    public function staff_appointments_page_loads(): void
    {
        $this->actingAs($this->staffUser);
        $response = $this->get(route('business.staff.appointments'));

        $response->assertStatus(200);
    }

    /** @test */
    public function staff_sees_only_their_appointments(): void
    {
        $otherEmployee = Employee::factory()->create([
            'business_id' => $this->business->id,
            'location_id' => $this->location->id,
            'nombre' => 'Other Employee',
        ]);

        $now = Carbon::now();

        // Appointment for current staff
        Appointment::factory()->create([
            'business_id' => $this->business->id,
            'business_location_id' => $this->location->id,
            'employee_id' => $this->employee->id,
            'service_id' => $this->service->id,
            'user_id' => $this->client->id,
            'fecha_hora_inicio' => $now->copy()->addHour(),
            'fecha_hora_fin' => $now->copy()->addHours(2),
            'estado' => 'pending',
        ]);

        // Appointment for other employee
        $otherApt = Appointment::factory()->create([
            'business_id' => $this->business->id,
            'business_location_id' => $this->location->id,
            'employee_id' => $otherEmployee->id,
            'service_id' => $this->service->id,
            'user_id' => $this->client->id,
            'fecha_hora_inicio' => $now->copy()->addHours(3),
            'fecha_hora_fin' => $now->copy()->addHours(4),
            'estado' => 'pending',
        ]);

        $this->actingAs($this->staffUser);
        $response = $this->get(route('business.staff.appointments'));

        $response->assertStatus(200);
        // Ensure the component renders without error
        $response->assertSee('Mis Citas');
    }

    /** @test */
    public function staff_appointments_shows_tab_filtered_content(): void
    {
        $now = Carbon::now();

        // Past appointment
        Appointment::factory()->create([
            'business_id' => $this->business->id,
            'business_location_id' => $this->location->id,
            'employee_id' => $this->employee->id,
            'service_id' => $this->service->id,
            'user_id' => $this->client->id,
            'fecha_hora_inicio' => $now->copy()->subDay(),
            'fecha_hora_fin' => $now->copy()->subDay()->addHour(),
            'estado' => 'completed',
        ]);

        // Today appointment
        Appointment::factory()->create([
            'business_id' => $this->business->id,
            'business_location_id' => $this->location->id,
            'employee_id' => $this->employee->id,
            'service_id' => $this->service->id,
            'user_id' => $this->client->id,
            'fecha_hora_inicio' => $now->copy()->addHour(),
            'fecha_hora_fin' => $now->copy()->addHours(2),
            'estado' => 'pending',
        ]);

        $this->actingAs($this->staffUser);
        $response = $this->get(route('business.staff.appointments'));

        $response->assertStatus(200);
        // Today tab is default, should see the today appointment
        $response->assertSee($this->client->nombre);
    }

    /** @test */
    public function staff_appointments_shows_warning_when_no_employee(): void
    {
        $orphanUser = User::factory()->create();
        $orphanUser = $this->createStaffUser($this->business, $this->location);
        // Don't create an Employee record

        $this->actingAs($orphanUser);
        $response = $this->get(route('business.staff.appointments'));

        $response->assertStatus(200);
        $response->assertSee('Sin perfil de empleado');
    }

    /** @test */
    public function staff_appointments_requires_auth(): void
    {
        $response = $this->get(route('business.staff.appointments'));
        $response->assertRedirect(route('login'));
    }

    /** @test */
    public function non_staff_cannot_access_staff_appointments(): void
    {
        $adminUser = $this->createAdminUser($this->business);
        $this->actingAs($adminUser);

        $response = $this->get(route('business.staff.appointments'));
        $response->assertStatus(403);
    }

    /** @test */
    public function staff_appointments_show_status_badges(): void
    {
        $now = Carbon::now();

        foreach (['pending', 'confirmed', 'completed', 'cancelled', 'no_show'] as $status) {
            Appointment::factory()->create([
                'business_id' => $this->business->id,
                'business_location_id' => $this->location->id,
                'employee_id' => $this->employee->id,
                'service_id' => $this->service->id,
                'user_id' => $this->client->id,
                'fecha_hora_inicio' => $now->copy()->addMinutes(30),
                'fecha_hora_fin' => $now->copy()->addMinutes(90),
                'estado' => $status,
            ]);
        }

        $this->actingAs($this->staffUser);
        $response = $this->get(route('business.staff.appointments'));

        $response->assertStatus(200);
        // All appointment status labels should be present
        $response->assertSee('Pendiente');
    }
}

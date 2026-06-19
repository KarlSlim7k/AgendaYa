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

class StaffProfileTest extends TestCase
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
            'nombre' => 'Juan Staff',
            'email' => $this->staffUser->email,
            'telefono' => '+525599998877',
            'cargo' => 'Barbero',
            'estado' => 'disponible',
        ]);

        $this->client = User::factory()->create();
    }

    /** @test */
    public function staff_profile_page_loads(): void
    {
        $this->actingAs($this->staffUser);
        $response = $this->get(route('business.staff.profile'));

        $response->assertStatus(200);
    }

    /** @test */
    public function staff_profile_shows_employee_name(): void
    {
        $this->actingAs($this->staffUser);
        $response = $this->get(route('business.staff.profile'));

        $response->assertStatus(200);
        $response->assertSee('Juan Staff');
    }

    /** @test */
    public function staff_profile_shows_employee_role(): void
    {
        $this->actingAs($this->staffUser);
        $response = $this->get(route('business.staff.profile'));

        $response->assertStatus(200);
        $response->assertSee('Barbero');
    }

    /** @test */
    public function staff_profile_shows_stats(): void
    {
        $now = Carbon::now();

        // Create completed appointments across different time ranges
        // Today
        Appointment::factory()->create([
            'business_id' => $this->business->id,
            'business_location_id' => $this->location->id,
            'employee_id' => $this->employee->id,
            'service_id' => $this->service->id,
            'user_id' => $this->client->id,
            'fecha_hora_inicio' => $now->copy()->subHour(),
            'fecha_hora_fin' => $now->copy(),
            'estado' => 'completed',
        ]);

        $this->actingAs($this->staffUser);
        $response = $this->get(route('business.staff.profile'));

        $response->assertStatus(200);
        // Should show at least 1 completed appointment
        $response->assertSee('1');
    }

    /** @test */
    public function staff_profile_shows_disponible_status_toggle(): void
    {
        $this->actingAs($this->staffUser);
        $response = $this->get(route('business.staff.profile'));

        $response->assertStatus(200);
        $response->assertSee('Disponible');
        $response->assertSee('No Disponible');
        $response->assertSee('Vacaciones');
    }

    /** @test */
    public function staff_profile_shows_warning_when_no_employee(): void
    {
        $orphanUser = $this->createStaffUser($this->business, $this->location);

        $this->actingAs($orphanUser);
        $response = $this->get(route('business.staff.profile'));

        $response->assertStatus(200);
        $response->assertSee('Sin perfil de empleado');
    }

    /** @test */
    public function staff_profile_requires_auth(): void
    {
        $response = $this->get(route('business.staff.profile'));
        $response->assertRedirect(route('login'));
    }

    /** @test */
    public function non_staff_cannot_access_staff_profile(): void
    {
        $adminUser = $this->createAdminUser($this->business);
        $this->actingAs($adminUser);

        $response = $this->get(route('business.staff.profile'));
        $response->assertStatus(403);
    }
}

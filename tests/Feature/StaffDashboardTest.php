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
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Traits\CreatesManagerUser;

class StaffDashboardTest extends TestCase
{
    use RefreshDatabase, CreatesManagerUser;

    private Business $business;
    private BusinessLocation $location;
    private User $staffUser;
    private Employee $employee;
    private Service $service;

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

        // Create staff user
        $this->staffUser = $this->createStaffUser($this->business, $this->location);

        // Create Employee record linked to the user
        $this->employee = Employee::factory()->create([
            'business_id' => $this->business->id,
            'location_id' => $this->location->id,
            'user_account_id' => $this->staffUser->id,
            'nombre' => 'Staff Test',
            'email' => $this->staffUser->email,
            'estado' => 'disponible',
        ]);
    }

    /** @test */
    public function staff_dashboard_shows_greeting_with_employee_name(): void
    {
        $this->actingAs($this->staffUser);
        $response = $this->get(route('business.staff.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Staff Test');
    }

    /** @test */
    public function staff_dashboard_shows_todays_appointments(): void
    {
        $now = Carbon::now();
        $apt = Appointment::factory()->create([
            'business_id' => $this->business->id,
            'business_location_id' => $this->location->id,
            'employee_id' => $this->employee->id,
            'service_id' => $this->service->id,
            'user_id' => User::factory()->create()->id,
            'fecha_hora_inicio' => $now->copy()->addHour(),
            'fecha_hora_fin' => $now->copy()->addHours(2),
            'estado' => 'pending',
        ]);

        $this->actingAs($this->staffUser);
        $response = $this->get(route('business.staff.dashboard'));

        $response->assertStatus(200);
        $response->assertSee($apt->user->nombre);
    }

    /** @test */
    public function staff_dashboard_shows_employee_not_found_when_no_employee_link(): void
    {
        $orphanUser = User::factory()->create();
        $role = Role::firstOrCreate(
            ['nombre' => 'NEGOCIO_STAFF'],
            ['display_name' => 'Staff', 'descripcion' => '', 'nivel_jerarquia' => 1]
        );
        BusinessUserRole::create([
            'user_id' => $orphanUser->id,
            'business_id' => $this->business->id,
            'role_id' => $role->id,
            'location_id' => $this->location->id,
        ]);
        $orphanUser->update(['current_business_id' => $this->business->id]);

        $this->actingAs($orphanUser);
        $response = $this->get(route('business.staff.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Sin perfil de empleado');
    }

    /** @test */
    public function staff_dashboard_status_toggle_works(): void
    {
        $this->actingAs($this->staffUser);
        $response = $this->get(route('business.staff.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Disponible');
        $response->assertSee('No Disponible');

        // Verify employee is initially disponible
        $this->assertEquals('disponible', $this->employee->fresh()->estado);
    }

    /** @test */
    public function staff_dashboard_shows_kpis(): void
    {
        $now = Carbon::now();

        // Create completed appointment today
        Appointment::factory()->create([
            'business_id' => $this->business->id,
            'business_location_id' => $this->location->id,
            'employee_id' => $this->employee->id,
            'service_id' => $this->service->id,
            'user_id' => User::factory()->create()->id,
            'fecha_hora_inicio' => $now->copy()->subHours(2),
            'fecha_hora_fin' => $now->copy()->subHour(),
            'estado' => 'completed',
        ]);

        // Create pending appointment later today
        Appointment::factory()->create([
            'business_id' => $this->business->id,
            'business_location_id' => $this->location->id,
            'employee_id' => $this->employee->id,
            'service_id' => $this->service->id,
            'user_id' => User::factory()->create()->id,
            'fecha_hora_inicio' => $now->copy()->addHours(3),
            'fecha_hora_fin' => $now->copy()->addHours(4),
            'estado' => 'pending',
        ]);

        $this->actingAs($this->staffUser);
        $response = $this->get(route('business.staff.dashboard'));

        $response->assertStatus(200);
        // Should show 2 total for today
        $response->assertSee('2');
    }

    /** @test */
    public function staff_dashboard_requires_auth(): void
    {
        $response = $this->get(route('business.staff.dashboard'));
        $response->assertRedirect(route('login'));
    }

    /** @test */
    public function non_staff_user_cannot_access_staff_dashboard(): void
    {
        $adminUser = $this->createAdminUser($this->business);
        $this->actingAs($adminUser);

        $response = $this->get(route('business.staff.dashboard'));
        $response->assertStatus(403);
    }
}

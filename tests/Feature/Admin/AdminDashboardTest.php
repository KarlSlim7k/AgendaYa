<?php

namespace Tests\Feature\Admin;

use App\Models\Appointment;
use App\Models\Business;
use App\Models\BusinessLocation;
use App\Models\Employee;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Traits\CreatesManagerUser;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase, CreatesManagerUser;

    private Business $business;
    private BusinessLocation $location;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->business = Business::factory()->create(['estado' => 'approved']);
        $this->location = BusinessLocation::factory()->create([
            'business_id' => $this->business->id,
            'activo' => true,
        ]);

        $this->admin = $this->createAdminUser($this->business);
    }

    /** @test */
    public function admin_can_view_dashboard(): void
    {
        $this->actingAs($this->admin);
        $response = $this->get(route('business.admin.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Panel de Administración');
    }

    /** @test */
    public function admin_dashboard_shows_kpi_cards(): void
    {
        $service = Service::factory()->create([
            'business_id' => $this->business->id,
            'activo' => true,
            'precio' => 100,
        ]);
        $employee = Employee::factory()->create([
            'business_id' => $this->business->id,
            'location_id' => $this->location->id,
        ]);
        $client = User::factory()->create();

        Appointment::factory()->count(3)->create([
            'business_id' => $this->business->id,
            'business_location_id' => $this->location->id,
            'employee_id' => $employee->id,
            'service_id' => $service->id,
            'user_id' => $client->id,
            'fecha_hora_inicio' => Carbon::now()->addHour(),
            'fecha_hora_fin' => Carbon::now()->addHours(2),
            'estado' => 'completed',
        ]);

        $this->actingAs($this->admin);
        $response = $this->get(route('business.admin.dashboard'));

        $response->assertStatus(200);
    }

    /** @test */
    public function admin_dashboard_shows_today_appointments(): void
    {
        $service = Service::factory()->create([
            'business_id' => $this->business->id,
            'activo' => true,
        ]);
        $employee = Employee::factory()->create([
            'business_id' => $this->business->id,
            'location_id' => $this->location->id,
        ]);
        $client = User::factory()->create();

        Appointment::factory()->create([
            'business_id' => $this->business->id,
            'business_location_id' => $this->location->id,
            'employee_id' => $employee->id,
            'service_id' => $service->id,
            'user_id' => $client->id,
            'fecha_hora_inicio' => Carbon::now()->addHour(),
            'fecha_hora_fin' => Carbon::now()->addHours(2),
            'estado' => 'pending',
        ]);

        $this->actingAs($this->admin);
        $response = $this->get(route('business.admin.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Citas de Hoy');
    }

    /** @test */
    public function manager_cannot_access_admin_dashboard(): void
    {
        $manager = $this->createManagerUser($this->business, $this->location);
        $this->actingAs($manager);

        $this->get(route('business.admin.dashboard'))->assertStatus(403);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Business;
use App\Models\BusinessLocation;
use App\Models\Employee;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Tests\Traits\CreatesManagerUser;

class LocationScopeTest extends TestCase
{
    use CreatesManagerUser, RefreshDatabase;

    private Business $business;

    private BusinessLocation $location1;

    private BusinessLocation $location2;

    private User $manager;

    private User $admin;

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

        $this->service = Service::factory()->create([
            'business_id' => $this->business->id,
        ]);

        $this->employee1 = Employee::factory()->create([
            'business_id' => $this->business->id,
            'location_id' => $this->location1->id,
        ]);
        $this->employee2 = Employee::factory()->create([
            'business_id' => $this->business->id,
            'location_id' => $this->location2->id,
        ]);

        $this->manager = $this->createManagerUser($this->business, $this->location1);
        $this->admin = $this->createAdminUser($this->business);
    }

    public function test_manager_can_only_see_appointments_at_their_location(): void
    {
        $client = User::factory()->create();

        Appointment::factory()->create([
            'business_id' => $this->business->id,
            'business_location_id' => $this->location1->id,
            'user_id' => $client->id,
            'employee_id' => $this->employee1->id,
            'service_id' => $this->service->id,
        ]);

        Appointment::factory()->create([
            'business_id' => $this->business->id,
            'business_location_id' => $this->location2->id,
            'user_id' => $client->id,
            'employee_id' => $this->employee2->id,
            'service_id' => $this->service->id,
        ]);

        $this->actingAsManager($this->manager, $this->business, $this->location1);

        $appointments = Appointment::all();

        foreach ($appointments as $appointment) {
            $this->assertEquals($this->location1->id, $appointment->business_location_id);
        }

        $this->assertCount(1, $appointments);
    }

    public function test_manager_can_only_see_employees_at_their_location(): void
    {
        $this->actingAsManager($this->manager, $this->business, $this->location1);

        $employees = Employee::all();

        foreach ($employees as $employee) {
            $this->assertEquals($this->location1->id, $employee->location_id);
        }

        $this->assertCount(1, $employees);
    }

    public function test_admin_can_see_all_locations_data(): void
    {
        $client = User::factory()->create();

        Appointment::factory()->create([
            'business_id' => $this->business->id,
            'business_location_id' => $this->location1->id,
            'user_id' => $client->id,
            'employee_id' => $this->employee1->id,
            'service_id' => $this->service->id,
        ]);

        Appointment::factory()->create([
            'business_id' => $this->business->id,
            'business_location_id' => $this->location2->id,
            'user_id' => $client->id,
            'employee_id' => $this->employee2->id,
            'service_id' => $this->service->id,
        ]);

        $this->actingAs($this->admin);

        $appointments = Appointment::all();

        $this->assertCount(2, $appointments);
    }

    public function test_staff_sees_only_assigned_data(): void
    {
        $staff = $this->createStaffUser($this->business, $this->location1);

        $client = User::factory()->create();

        Appointment::factory()->create([
            'business_id' => $this->business->id,
            'business_location_id' => $this->location1->id,
            'user_id' => $client->id,
            'employee_id' => $this->employee1->id,
            'service_id' => $this->service->id,
        ]);

        Appointment::factory()->create([
            'business_id' => $this->business->id,
            'business_location_id' => $this->location2->id,
            'user_id' => $client->id,
            'employee_id' => $this->employee2->id,
            'service_id' => $this->service->id,
        ]);

        $this->actingAs($staff);

        $appointments = Appointment::all();

        $this->assertCount(2, $appointments);
    }

    public function test_cross_location_access_returns_403(): void
    {
        $client = User::factory()->create();

        $location2Appointment = Appointment::factory()->create([
            'business_id' => $this->business->id,
            'business_location_id' => $this->location2->id,
            'user_id' => $client->id,
            'employee_id' => $this->employee2->id,
            'service_id' => $this->service->id,
        ]);

        $this->actingAsManager($this->manager, $this->business, $this->location1);

        $response = $this->getJson("/api/v1/appointments/{$location2Appointment->id}");

        $this->assertContains($response->status(), [403, 404]);
    }

    /**
     * Regresión H15: ScopeByLocation consultaba hasRoleInBusiness() (1 query)
     * en CADA aplicación del scope. Con dos queries por separado contra
     * Appointment, antes eran 2 queries de rol; memoizado, debe ser 1.
     */
    public function test_manager_role_check_is_memoized_across_queries_in_same_request(): void
    {
        $this->actingAsManager($this->manager, $this->business, $this->location1);

        $roleQueries = 0;
        DB::listen(function ($query) use (&$roleQueries) {
            if (str_contains($query->sql, 'business_user_roles') && str_contains($query->sql, 'role_id')) {
                $roleQueries++;
            }
        });

        Appointment::all();
        Employee::all();

        $this->assertEquals(1, $roleQueries);
    }
}

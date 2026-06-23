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

/**
 * Regresión: /api/v1/business/dashboard|reports/*|export/* no tenían restricción de rol
 * ni de permiso, exponiendo PII de clientes (nombre, email) a NEGOCIO_STAFF.
 */
class ReportsRbacTest extends TestCase
{
    use RefreshDatabase;

    protected Business $business;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\RolesAndPermissionsSeeder']);

        $this->business = Business::factory()->create(['estado' => 'approved']);
        BusinessLocation::factory()->create(['business_id' => $this->business->id]);
    }

    protected function userWithRole(string $roleName): User
    {
        $user = User::factory()->create();
        $role = Role::where('nombre', $roleName)->first();

        BusinessUserRole::create([
            'user_id' => $user->id,
            'business_id' => $this->business->id,
            'role_id' => $role->id,
        ]);

        $user->current_business_id = $this->business->id;
        $user->save();

        return $user->refresh();
    }

    /** @test */
    public function staff_cannot_access_business_reports()
    {
        Sanctum::actingAs($this->userWithRole('NEGOCIO_STAFF'));

        $this->getJson('/api/v1/business/dashboard')->assertForbidden();
        $this->getJson('/api/v1/business/reports/services')->assertForbidden();
        $this->getJson('/api/v1/business/reports/chart-data')->assertForbidden();
        $this->getJson('/api/v1/business/export/employees')->assertForbidden();
    }

    /** @test */
    public function staff_cannot_export_appointments_csv()
    {
        Sanctum::actingAs($this->userWithRole('NEGOCIO_STAFF'));

        $this->get('/api/v1/business/export/appointments')->assertForbidden();
    }

    /** @test */
    public function admin_can_access_business_reports()
    {
        Sanctum::actingAs($this->userWithRole('NEGOCIO_ADMIN'));

        $this->getJson('/api/v1/business/dashboard')->assertOk();
        $this->getJson('/api/v1/business/reports/services')->assertOk();
    }

    /** @test */
    public function manager_can_access_business_reports()
    {
        Sanctum::actingAs($this->userWithRole('NEGOCIO_MANAGER'));

        $this->getJson('/api/v1/business/dashboard')->assertOk();
    }
}

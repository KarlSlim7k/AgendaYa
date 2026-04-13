<?php

namespace Tests\Unit;

use App\Models\AuditLog;
use App\Models\Business;
use App\Models\BusinessLocation;
use App\Models\BusinessUserRole;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;
use Tests\Traits\CreatesManagerUser;

class AuditLogTest extends TestCase
{
    use RefreshDatabase, CreatesManagerUser;

    private Business $business;
    private BusinessLocation $location;
    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->business = Business::factory()->create(['estado' => 'approved']);
        $this->location = BusinessLocation::factory()->create([
            'business_id' => $this->business->id,
            'activo' => true,
        ]);

        $this->manager = $this->createManagerUser($this->business, $this->location);
        $this->actingAs($this->manager);
    }

    public function test_audit_log_captures_manager_action(): void
    {
        $auditService = app(AuditService::class);

        $log = $auditService->log('staff_created');

        $this->assertEquals($this->manager->id, $log->user_id);
        $this->assertEquals('staff_created', $log->action);
    }

    public function test_audit_log_includes_location_id(): void
    {
        $auditService = app(AuditService::class);

        $log = $auditService->log('appointment_updated');

        $this->assertEquals($this->business->id, $log->business_id);
        $this->assertEquals($this->location->id, $log->location_id);
    }

    public function test_audit_log_captures_old_and_new_values(): void
    {
        $staffRole = Role::firstOrCreate(
            ['nombre' => 'NEGOCIO_STAFF'],
            ['display_name' => 'Staff del Negocio', 'descripcion' => 'Staff', 'nivel_jerarquia' => 1]
        );

        $oldValues = ['role_id' => $staffRole->id, 'role_name' => 'NEGOCIO_STAFF'];
        $newValues = ['role_id' => 999, 'role_name' => 'OTHER_ROLE'];

        $auditService = app(AuditService::class);

        $log = $auditService->log('staff_role_updated', null, $oldValues, $newValues);

        $this->assertEquals($oldValues, $log->old_values);
        $this->assertEquals($newValues, $log->new_values);
    }
}

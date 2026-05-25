<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Business;
use App\Models\BusinessLocation;
use App\Models\BusinessUserRole;
use App\Models\Role;
use App\Models\User;
use App\Notifications\StaffInvitation;
use App\Services\StaffManagementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;
use Tests\Traits\CreatesManagerUser;

/**
 * Tests de Fase 4: Gestión de usuarios operativos de sucursal.
 *
 * - Alta y edición de personal
 * - Invitación por email a usuarios nuevos
 * - Trazabilidad de cambios de rol via AuditLog
 * - Restricción de escalación de privilegios
 * - Reasignación entre sucursales
 */
class StaffManagementPhase4Test extends TestCase
{
    use CreatesManagerUser, RefreshDatabase;

    private Business $business;
    private BusinessLocation $location1;
    private BusinessLocation $location2;
    private StaffManagementService $service;
    private Role $staffRole;
    private Role $managerRole;
    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\RolesAndPermissionsSeeder']);

        $this->business   = Business::factory()->create(['estado' => 'approved']);
        $this->location1  = BusinessLocation::factory()->create(['business_id' => $this->business->id, 'nombre' => 'L1']);
        $this->location2  = BusinessLocation::factory()->create(['business_id' => $this->business->id, 'nombre' => 'L2']);

        $this->staffRole   = Role::where('nombre', 'NEGOCIO_STAFF')->first();
        $this->managerRole = Role::where('nombre', 'NEGOCIO_MANAGER')->first();

        $this->manager = $this->createManagerUser($this->business, $this->location1);
        $this->actingAs($this->manager);

        $this->service = app(StaffManagementService::class);
    }

    // ─── Alta de personal ────────────────────────────────────────────────────

    public function test_add_new_user_creates_account_with_staff_role(): void
    {
        $result = $this->service->addStaffToLocation(
            $this->business->id, $this->location1->id,
            ['nombre' => 'Juan Staff', 'email' => 'juan@staff.com'],
            $this->manager->id
        );

        $this->assertDatabaseHas('users', ['email' => 'juan@staff.com']);
        $this->assertEquals($this->staffRole->id, $result->role_id);
        $this->assertEquals($this->location1->id, $result->location_id);
        $this->assertEquals($this->manager->id, $result->assigned_by);
    }

    public function test_add_existing_user_reuses_account(): void
    {
        $existing = User::factory()->create(['email' => 'ya@existe.com']);

        $result = $this->service->addStaffToLocation(
            $this->business->id, $this->location1->id,
            ['nombre' => 'Otro Nombre', 'email' => 'ya@existe.com'],
            $this->manager->id
        );

        $this->assertEquals($existing->id, $result->user_id);
        // No se crea un usuario duplicado
        $this->assertEquals(1, User::where('email', 'ya@existe.com')->count());
    }

    public function test_add_staff_fails_if_already_assigned(): void
    {
        $user = User::factory()->create();
        BusinessUserRole::create([
            'user_id' => $user->id, 'business_id' => $this->business->id,
            'role_id' => $this->staffRole->id, 'location_id' => $this->location1->id,
            'asignado_el' => now(),
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('El usuario ya tiene el rol de STAFF en esta sucursal.');

        $this->service->addStaffToLocation(
            $this->business->id, $this->location1->id,
            ['nombre' => $user->nombre, 'email' => $user->email],
            $this->manager->id
        );
    }

    public function test_same_user_can_be_staff_in_different_locations(): void
    {
        $user = User::factory()->create();

        $r1 = $this->service->addStaffToLocation(
            $this->business->id, $this->location1->id,
            ['nombre' => $user->nombre, 'email' => $user->email],
            $this->manager->id
        );
        $r2 = $this->service->addStaffToLocation(
            $this->business->id, $this->location2->id,
            ['nombre' => $user->nombre, 'email' => $user->email],
            $this->manager->id
        );

        $this->assertEquals($user->id, $r1->user_id);
        $this->assertEquals($user->id, $r2->user_id);
        $this->assertNotEquals($r1->id, $r2->id);
    }

    // ─── Invitación por email ────────────────────────────────────────────────

    public function test_new_staff_user_receives_invitation_email(): void
    {
        Notification::fake();

        $this->service->addStaffToLocation(
            $this->business->id, $this->location1->id,
            ['nombre' => 'Invitado', 'email' => 'invitado@test.com'],
            $this->manager->id
        );

        Notification::assertSentTo(
            User::where('email', 'invitado@test.com')->first(),
            StaffInvitation::class
        );
    }

    public function test_existing_user_does_not_receive_invitation_email(): void
    {
        Notification::fake();

        $existing = User::factory()->create();

        $this->service->addStaffToLocation(
            $this->business->id, $this->location1->id,
            ['nombre' => $existing->nombre, 'email' => $existing->email],
            $this->manager->id
        );

        Notification::assertNotSentTo($existing, StaffInvitation::class);
    }

    public function test_invitation_email_contains_business_and_location_info(): void
    {
        Notification::fake();

        $this->service->addStaffToLocation(
            $this->business->id, $this->location1->id,
            ['nombre' => 'Test Staff', 'email' => 'test@invite.com'],
            $this->manager->id
        );

        Notification::assertSentTo(
            User::where('email', 'test@invite.com')->first(),
            StaffInvitation::class,
            function (StaffInvitation $notification) {
                $mail = $notification->toMail(new User());
                $subject = $mail->subject;
                return str_contains($subject, $this->business->nombre);
            }
        );
    }

    // ─── Trazabilidad en AuditLog ────────────────────────────────────────────

    public function test_add_staff_creates_audit_log_entry(): void
    {
        $this->service->addStaffToLocation(
            $this->business->id, $this->location1->id,
            ['nombre' => 'Auditado', 'email' => 'audit@test.com'],
            $this->manager->id
        );

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'staff_created',
            'business_id' => $this->business->id,
        ]);
    }

    public function test_update_role_creates_audit_log_with_old_and_new_values(): void
    {
        $staffUser = User::factory()->create();
        BusinessUserRole::create([
            'user_id' => $staffUser->id, 'business_id' => $this->business->id,
            'role_id' => $this->staffRole->id, 'location_id' => $this->location1->id,
            'asignado_el' => now(),
        ]);

        $usuarioFinalRole = Role::where('nombre', 'USUARIO_FINAL')->first();
        $this->service->updateStaffRole(
            $this->business->id, $this->location1->id,
            $staffUser->id, 'USUARIO_FINAL', $this->manager->id
        );

        $log = AuditLog::where('action', 'staff_role_updated')->first();
        $this->assertNotNull($log);
        $this->assertEquals($this->staffRole->id, $log->old_values['role_id']);
        $this->assertEquals($usuarioFinalRole->id, $log->new_values['role_id']);
    }

    public function test_remove_staff_creates_audit_log(): void
    {
        $staffUser = User::factory()->create();
        BusinessUserRole::create([
            'user_id' => $staffUser->id, 'business_id' => $this->business->id,
            'role_id' => $this->staffRole->id, 'location_id' => $this->location1->id,
            'asignado_el' => now(),
        ]);

        $this->service->removeStaffFromLocation(
            $this->business->id, $this->location1->id, $staffUser->id
        );

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'staff_removed',
            'business_id' => $this->business->id,
        ]);
    }

    // ─── Restricción de escalación ───────────────────────────────────────────

    public function test_cannot_assign_manager_role_to_staff(): void
    {
        $staffUser = User::factory()->create();
        BusinessUserRole::create([
            'user_id' => $staffUser->id, 'business_id' => $this->business->id,
            'role_id' => $this->staffRole->id, 'location_id' => $this->location1->id,
            'asignado_el' => now(),
        ]);

        $this->expectException(\RuntimeException::class);
        $this->service->updateStaffRole(
            $this->business->id, $this->location1->id,
            $staffUser->id, 'NEGOCIO_MANAGER', $this->manager->id
        );
    }

    public function test_cannot_assign_admin_role_to_staff(): void
    {
        $staffUser = User::factory()->create();
        BusinessUserRole::create([
            'user_id' => $staffUser->id, 'business_id' => $this->business->id,
            'role_id' => $this->staffRole->id, 'location_id' => $this->location1->id,
            'asignado_el' => now(),
        ]);

        $this->expectException(\RuntimeException::class);
        $this->service->updateStaffRole(
            $this->business->id, $this->location1->id,
            $staffUser->id, 'NEGOCIO_ADMIN', $this->manager->id
        );
    }

    public function test_validate_no_escalation_allows_staff_and_usuario_final(): void
    {
        $this->assertTrue($this->service->validateNoEscalation($this->manager, 'NEGOCIO_STAFF'));
        $this->assertTrue($this->service->validateNoEscalation($this->manager, 'USUARIO_FINAL'));
    }

    public function test_validate_no_escalation_blocks_manager_and_admin(): void
    {
        $this->assertFalse($this->service->validateNoEscalation($this->manager, 'NEGOCIO_MANAGER'));
        $this->assertFalse($this->service->validateNoEscalation($this->manager, 'NEGOCIO_ADMIN'));
    }

    // ─── Listado y búsqueda ──────────────────────────────────────────────────

    public function test_list_staff_returns_only_target_location(): void
    {
        $s1 = User::factory()->create(['nombre' => 'Alpha']);
        $s2 = User::factory()->create(['nombre' => 'Beta']);

        BusinessUserRole::create(['user_id' => $s1->id, 'business_id' => $this->business->id, 'role_id' => $this->staffRole->id, 'location_id' => $this->location1->id, 'asignado_el' => now()]);
        BusinessUserRole::create(['user_id' => $s2->id, 'business_id' => $this->business->id, 'role_id' => $this->staffRole->id, 'location_id' => $this->location2->id, 'asignado_el' => now()]);

        $result = $this->service->listLocationStaff($this->business->id, $this->location1->id);

        $userIds = $result->pluck('user_id')->toArray();
        $this->assertContains($s1->id, $userIds);
        $this->assertNotContains($s2->id, $userIds);
    }

    public function test_list_staff_search_by_name(): void
    {
        $alpha = User::factory()->create(['nombre' => 'AlphaUser']);
        $beta  = User::factory()->create(['nombre' => 'BetaUser']);

        BusinessUserRole::create(['user_id' => $alpha->id, 'business_id' => $this->business->id, 'role_id' => $this->staffRole->id, 'location_id' => $this->location1->id, 'asignado_el' => now()]);
        BusinessUserRole::create(['user_id' => $beta->id, 'business_id' => $this->business->id, 'role_id' => $this->staffRole->id, 'location_id' => $this->location1->id, 'asignado_el' => now()]);

        $result = $this->service->listLocationStaff($this->business->id, $this->location1->id, 'Alpha');

        $this->assertCount(1, $result);
        $this->assertEquals($alpha->id, $result->first()->user_id);
    }

    public function test_get_available_roles_only_returns_allowed_roles(): void
    {
        $roles = $this->service->getAvailableRolesForManager();

        $names = $roles->pluck('nombre')->toArray();
        $this->assertContains('NEGOCIO_STAFF', $names);
        $this->assertContains('USUARIO_FINAL', $names);
        $this->assertNotContains('NEGOCIO_MANAGER', $names);
        $this->assertNotContains('NEGOCIO_ADMIN', $names);
    }
}

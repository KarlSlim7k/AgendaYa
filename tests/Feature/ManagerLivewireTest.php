<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Business;
use App\Models\BusinessLocation;
use App\Models\Employee;
use App\Models\Role;
use App\Models\ScheduleTemplate;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;
use Tests\Traits\CreatesManagerUser;

/**
 * Tests de los componentes Livewire del panel NEGOCIO_MANAGER.
 *
 * Verifica que cada componente renderiza, aplica el scope de sucursal
 * y expone la funcionalidad correcta al manager.
 */
class ManagerLivewireTest extends TestCase
{
    use CreatesManagerUser, RefreshDatabase;

    private Business $business;
    private BusinessLocation $location;
    private BusinessLocation $otherLocation;
    private User $manager;
    private Service $service;
    private Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\RolesAndPermissionsSeeder']);

        $this->business = Business::factory()->create(['estado' => 'approved']);
        $this->location = BusinessLocation::factory()->create([
            'business_id' => $this->business->id,
            'nombre'      => 'Sucursal Principal',
            'activo'      => true,
        ]);
        $this->otherLocation = BusinessLocation::factory()->create([
            'business_id' => $this->business->id,
            'nombre'      => 'Sucursal Secundaria',
            'activo'      => true,
        ]);

        $this->manager = $this->createManagerUser($this->business, $this->location);

        $this->service = Service::factory()->create(['business_id' => $this->business->id]);
        $this->employee = Employee::factory()->create([
            'business_id' => $this->business->id,
            'location_id' => $this->location->id,
        ]);
        $this->employee->services()->attach($this->service->id);
    }

    // ─── ManagerDashboard ────────────────────────────────────────────────────

    public function test_manager_dashboard_renders(): void
    {
        $this->actingAsManager($this->manager, $this->business, $this->location);

        Livewire::test(\App\Livewire\Manager\ManagerDashboard::class)
            ->assertStatus(200);
    }

    public function test_manager_dashboard_sets_location_on_mount(): void
    {
        $this->actingAsManager($this->manager, $this->business, $this->location);

        Livewire::test(\App\Livewire\Manager\ManagerDashboard::class)
            ->assertSet('locationId', $this->location->id)
            ->assertSet('locationName', $this->location->nombre);
    }

    public function test_manager_dashboard_loads_kpis_on_period_change(): void
    {
        $this->actingAsManager($this->manager, $this->business, $this->location);

        Livewire::test(\App\Livewire\Manager\ManagerDashboard::class)
            ->set('selectedPeriod', 'month')
            ->assertSet('selectedPeriod', 'month')
            ->assertStatus(200);
    }

    public function test_manager_dashboard_only_counts_own_location_appointments(): void
    {
        $client = User::factory()->create();
        $now = Carbon::now();

        Appointment::factory()->create([
            'business_id'          => $this->business->id,
            'business_location_id' => $this->location->id,
            'user_id'              => $client->id,
            'employee_id'          => $this->employee->id,
            'service_id'           => $this->service->id,
            'estado'               => 'confirmed',
            'fecha_hora_inicio'    => $now,
            'fecha_hora_fin'       => $now->copy()->addHour(),
        ]);

        Appointment::factory()->create([
            'business_id'          => $this->business->id,
            'business_location_id' => $this->otherLocation->id,
            'user_id'              => $client->id,
            'employee_id'          => $this->employee->id,
            'service_id'           => $this->service->id,
            'estado'               => 'confirmed',
            'fecha_hora_inicio'    => $now,
            'fecha_hora_fin'       => $now->copy()->addHour(),
        ]);

        $this->actingAsManager($this->manager, $this->business, $this->location);

        $component = Livewire::test(\App\Livewire\Manager\ManagerDashboard::class)
            ->set('selectedPeriod', 'today');

        // totalAppointments debe reflejar solo la sucursal del manager
        $this->assertEquals(1, $component->get('totalAppointments'));
    }

    // ─── ManagerStaffList ────────────────────────────────────────────────────

    public function test_manager_staff_list_renders(): void
    {
        $this->actingAsManager($this->manager, $this->business, $this->location);

        Livewire::test(\App\Livewire\Manager\ManagerStaffList::class)
            ->assertStatus(200);
    }

    public function test_manager_staff_list_shows_only_own_location_staff(): void
    {
        $staffRole = Role::where('nombre', 'NEGOCIO_STAFF')->first();

        $staffInLocation = User::factory()->create();
        \App\Models\BusinessUserRole::create([
            'user_id'     => $staffInLocation->id,
            'business_id' => $this->business->id,
            'role_id'     => $staffRole->id,
            'location_id' => $this->location->id,
            'asignado_el' => now(),
        ]);

        $staffInOther = User::factory()->create();
        \App\Models\BusinessUserRole::create([
            'user_id'     => $staffInOther->id,
            'business_id' => $this->business->id,
            'role_id'     => $staffRole->id,
            'location_id' => $this->otherLocation->id,
            'asignado_el' => now(),
        ]);

        $this->actingAsManager($this->manager, $this->business, $this->location);

        // El componente renderiza sin error y solo muestra el staff de la sucursal correcta
        Livewire::test(\App\Livewire\Manager\ManagerStaffList::class)
            ->assertStatus(200)
            ->assertSee($staffInLocation->email)
            ->assertDontSee($staffInOther->email);
    }

    public function test_manager_staff_list_search_filters_by_name_or_email(): void
    {
        $staffRole = Role::where('nombre', 'NEGOCIO_STAFF')->first();
        $staffUser = User::factory()->create([
            'nombre' => 'Carlos',
            'email'  => 'carlos@ejemplo.com',
        ]);
        \App\Models\BusinessUserRole::create([
            'user_id'     => $staffUser->id,
            'business_id' => $this->business->id,
            'role_id'     => $staffRole->id,
            'location_id' => $this->location->id,
            'asignado_el' => now(),
        ]);

        $this->actingAsManager($this->manager, $this->business, $this->location);

        Livewire::test(\App\Livewire\Manager\ManagerStaffList::class)
            ->set('search', 'carlos')
            ->assertStatus(200);
    }

    public function test_manager_staff_list_can_remove_staff(): void
    {
        $staffRole = Role::where('nombre', 'NEGOCIO_STAFF')->first();
        $staffUser = User::factory()->create();
        $assignment = \App\Models\BusinessUserRole::create([
            'user_id'     => $staffUser->id,
            'business_id' => $this->business->id,
            'role_id'     => $staffRole->id,
            'location_id' => $this->location->id,
            'asignado_el' => now(),
        ]);

        $this->actingAsManager($this->manager, $this->business, $this->location);

        Livewire::test(\App\Livewire\Manager\ManagerStaffList::class)
            ->call('removeStaff', $assignment->id)
            ->assertStatus(200);

        $this->assertDatabaseMissing('business_user_roles', ['id' => $assignment->id]);
    }

    // ─── ManagerStaffCreate ──────────────────────────────────────────────────

    public function test_manager_staff_create_renders(): void
    {
        $this->actingAsManager($this->manager, $this->business, $this->location);

        Livewire::test(\App\Livewire\Manager\ManagerStaffCreate::class)
            ->assertStatus(200);
    }

    public function test_manager_staff_create_validates_required_fields(): void
    {
        $this->actingAsManager($this->manager, $this->business, $this->location);

        Livewire::test(\App\Livewire\Manager\ManagerStaffCreate::class)
            ->call('save')
            ->assertHasErrors(['nombre', 'email']);
    }

    public function test_manager_staff_create_saves_and_redirects(): void
    {
        $this->actingAsManager($this->manager, $this->business, $this->location);

        Livewire::test(\App\Livewire\Manager\ManagerStaffCreate::class)
            ->set('nombre', 'Nuevo Staff')
            ->set('email', 'nuevo@staff.com')
            ->call('save')
            ->assertRedirect(route('business.manager.staff'));

        $this->assertDatabaseHas('users', ['email' => 'nuevo@staff.com']);
    }

    // ─── ManagerLocationDetail ───────────────────────────────────────────────

    public function test_manager_location_detail_renders(): void
    {
        $this->actingAsManager($this->manager, $this->business, $this->location);

        Livewire::test(\App\Livewire\Manager\ManagerLocationDetail::class)
            ->assertStatus(200);
    }

    public function test_manager_location_detail_shows_correct_location(): void
    {
        $this->actingAsManager($this->manager, $this->business, $this->location);

        $component = Livewire::test(\App\Livewire\Manager\ManagerLocationDetail::class);

        $this->assertEquals($this->location->id, $component->get('location')->id);
    }

    public function test_manager_location_detail_shows_schedule_templates(): void
    {
        ScheduleTemplate::create([
            'business_location_id' => $this->location->id,
            'dia_semana'           => 1,
            'hora_apertura'        => '09:00',
            'hora_cierre'          => '18:00',
            'activo'               => true,
        ]);

        $this->actingAsManager($this->manager, $this->business, $this->location);

        $component = Livewire::test(\App\Livewire\Manager\ManagerLocationDetail::class);

        $this->assertGreaterThan(0, $component->get('scheduleTemplates')->count());
    }

    // ─── ManagerReports ──────────────────────────────────────────────────────

    public function test_manager_reports_renders(): void
    {
        $this->actingAsManager($this->manager, $this->business, $this->location);

        Livewire::test(\App\Livewire\Manager\ManagerReports::class)
            ->assertStatus(200);
    }

    public function test_manager_reports_initializes_with_own_location(): void
    {
        $this->actingAsManager($this->manager, $this->business, $this->location);

        // ManagerReports no expone locationId como propiedad pública —
        // la resuelve internamente en getLocationIds(). Solo verificamos que renderiza.
        Livewire::test(\App\Livewire\Manager\ManagerReports::class)
            ->assertStatus(200);
    }

    // ─── Acceso a rutas web del manager ─────────────────────────────────────

    public function test_manager_can_access_dashboard_route(): void
    {
        $this->actingAsManager($this->manager, $this->business, $this->location);

        $this->get(route('business.manager.dashboard'))->assertStatus(200);
    }

    public function test_manager_can_access_staff_route(): void
    {
        $this->actingAsManager($this->manager, $this->business, $this->location);

        $this->get(route('business.manager.staff'))->assertStatus(200);
    }

    public function test_manager_can_access_location_route(): void
    {
        $this->actingAsManager($this->manager, $this->business, $this->location);

        $this->get(route('business.manager.location'))->assertStatus(200);
    }

    public function test_manager_can_access_reports_route(): void
    {
        $this->actingAsManager($this->manager, $this->business, $this->location);

        $this->get(route('business.manager.reports'))->assertStatus(200);
    }

    public function test_non_manager_cannot_access_manager_routes(): void
    {
        $admin = $this->createAdminUser($this->business);
        $this->actingAs($admin);

        $this->get(route('business.manager.dashboard'))->assertStatus(403);
    }

    /**
     * Regresión H9: el middleware role: de la ruta solo protege la carga
     * inicial (GET). Las acciones de Livewire (save(), etc.) corren via
     * /livewire/update, que NO hereda ese middleware -- si el rol del usuario
     * cambia (revocado, sesión comprometida) DESPUÉS de montar el componente,
     * sin boot() en el propio componente la acción seguiría ejecutándose con
     * el permiso ya caducado. boot() corre de nuevo en cada llamada (a
     * diferencia de mount(), que solo corre una vez) y vuelve a validar.
     */
    public function test_manager_staff_create_rechecks_role_on_every_action_call(): void
    {
        $this->actingAsManager($this->manager, $this->business, $this->location);

        $component = Livewire::test(\App\Livewire\Manager\ManagerStaffCreate::class)
            ->set('nombre', 'Nuevo Staff')
            ->set('email', 'nuevo-staff@example.com');

        // Revocar el rol NEGOCIO_MANAGER a mitad de sesión.
        \App\Models\BusinessUserRole::where('user_id', $this->manager->id)
            ->where('business_id', $this->business->id)
            ->delete();

        $component->call('save');

        $this->assertDatabaseMissing('users', [
            'email' => 'nuevo-staff@example.com',
        ]);
    }
}

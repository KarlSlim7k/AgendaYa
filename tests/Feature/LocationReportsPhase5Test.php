<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Business;
use App\Models\BusinessLocation;
use App\Models\Employee;
use App\Models\Service;
use App\Models\User;
use App\Services\LocationReportService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;
use Tests\Traits\CreatesManagerUser;

/**
 * Tests de Fase 5: Reportes operativos y exportables CSV.
 *
 * - Reporte de citas con filtros (estado, servicio, empleado, fechas)
 * - Reporte de ingresos
 * - Reporte de desempeño de empleados
 * - Reporte de cancelaciones
 * - Exports CSV: contenido y columnas correctas
 * - Aislamiento por sucursal en todos los reportes
 */
class LocationReportsPhase5Test extends TestCase
{
    use CreatesManagerUser, RefreshDatabase;

    private LocationReportService $service;
    private Business $business;
    private BusinessLocation $locationA;
    private BusinessLocation $locationB;
    private Service $svc;
    private Employee $employee;
    private User $client;
    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\RolesAndPermissionsSeeder']);

        $this->service   = new LocationReportService();
        $this->business  = Business::factory()->create(['estado' => 'approved']);
        $this->locationA = BusinessLocation::factory()->create(['business_id' => $this->business->id, 'nombre' => 'A']);
        $this->locationB = BusinessLocation::factory()->create(['business_id' => $this->business->id, 'nombre' => 'B']);
        $this->svc       = Service::factory()->create(['business_id' => $this->business->id, 'precio' => 300.00]);
        $this->employee  = Employee::factory()->create(['business_id' => $this->business->id, 'location_id' => $this->locationA->id]);
        $this->client    = User::factory()->create();
        $this->manager   = $this->createManagerUser($this->business, $this->locationA);
    }

    private function appt(array $overrides = []): Appointment
    {
        $now = Carbon::now();
        return Appointment::factory()->create(array_merge([
            'business_id'          => $this->business->id,
            'business_location_id' => $this->locationA->id,
            'user_id'              => $this->client->id,
            'employee_id'          => $this->employee->id,
            'service_id'           => $this->svc->id,
            'estado'               => 'completed',
            'fecha_hora_inicio'    => $now,
            'fecha_hora_fin'       => $now->copy()->addHour(),
        ], $overrides));
    }

    // ─── getAppointmentsReport ───────────────────────────────────────────────

    public function test_appointments_report_returns_only_own_location(): void
    {
        $this->appt();
        $this->appt(['business_location_id' => $this->locationB->id]);

        $result = $this->service->getAppointmentsReport($this->business->id, $this->locationA->id)->get();

        $this->assertCount(1, $result);
        $this->assertEquals($this->locationA->id, $result->first()->business_location_id);
    }

    public function test_appointments_report_filters_by_estado(): void
    {
        $this->appt(['estado' => 'completed']);
        $this->appt(['estado' => 'cancelled']);

        $result = $this->service->getAppointmentsReport(
            $this->business->id, $this->locationA->id,
            estado: 'completed'
        )->get();

        $this->assertCount(1, $result);
        $this->assertEquals('completed', $result->first()->estado);
    }

    public function test_appointments_report_filters_by_employee(): void
    {
        $employee2 = Employee::factory()->create([
            'business_id' => $this->business->id,
            'location_id' => $this->locationA->id,
        ]);
        $this->appt();
        $this->appt(['employee_id' => $employee2->id]);

        $result = $this->service->getAppointmentsReport(
            $this->business->id, $this->locationA->id,
            employeeId: $this->employee->id
        )->get();

        $this->assertCount(1, $result);
        $this->assertEquals($this->employee->id, $result->first()->employee_id);
    }

    public function test_appointments_report_filters_by_date_range(): void
    {
        $now = Carbon::now();
        $this->appt(['fecha_hora_inicio' => $now, 'fecha_hora_fin' => $now->copy()->addHour()]);
        $this->appt(['fecha_hora_inicio' => $now->copy()->subMonths(2), 'fecha_hora_fin' => $now->copy()->subMonths(2)->addHour()]);

        $result = $this->service->getAppointmentsReport(
            $this->business->id, $this->locationA->id,
            fechaInicio: $now->copy()->subDays(1)
        )->get();

        $this->assertCount(1, $result);
    }

    // ─── getRevenueReport ────────────────────────────────────────────────────

    public function test_revenue_report_only_includes_own_location(): void
    {
        $now = Carbon::now();
        $this->appt(['fecha_hora_inicio' => $now, 'fecha_hora_fin' => $now->copy()->addHour()]);
        $this->appt(['business_location_id' => $this->locationB->id, 'fecha_hora_inicio' => $now, 'fecha_hora_fin' => $now->copy()->addHour()]);

        $reportA = $this->service->getRevenueReport($this->business->id, $this->locationA->id);
        $reportB = $this->service->getRevenueReport($this->business->id, $this->locationB->id);

        // Cada report solo debe tener datos de su propia sucursal
        $this->assertArrayHasKey('por_servicio', $reportA);
        $totalA = array_sum(array_column($reportA['por_servicio'], 'ingreso_total'));
        $totalB = array_sum(array_column($reportB['por_servicio'], 'ingreso_total'));
        $this->assertEquals(300.00, $totalA);
        $this->assertEquals(300.00, $totalB);
    }

    public function test_revenue_report_structure(): void
    {
        $report = $this->service->getRevenueReport($this->business->id, $this->locationA->id);

        $this->assertArrayHasKey('por_servicio', $report);
        $this->assertArrayHasKey('por_empleado', $report);
    }

    // ─── getEmployeePerformanceReport ────────────────────────────────────────

    public function test_employee_performance_report_only_includes_own_location(): void
    {
        $now = Carbon::now();
        $this->appt(['estado' => 'completed', 'fecha_hora_inicio' => $now, 'fecha_hora_fin' => $now->copy()->addHour()]);

        $employeeB = Employee::factory()->create(['business_id' => $this->business->id, 'location_id' => $this->locationB->id]);
        $this->appt(['business_location_id' => $this->locationB->id, 'employee_id' => $employeeB->id, 'fecha_hora_inicio' => $now, 'fecha_hora_fin' => $now->copy()->addHour()]);

        $reportA = $this->service->getEmployeePerformanceReport($this->business->id, $this->locationA->id);
        $reportB = $this->service->getEmployeePerformanceReport($this->business->id, $this->locationB->id);

        // getEmployeePerformanceReport usa key 'id' no 'employee_id'
        $idsA = array_column($reportA, 'id');
        $idsB = array_column($reportB, 'id');

        $this->assertContains($this->employee->id, $idsA);
        $this->assertNotContains($this->employee->id, $idsB);
        $this->assertContains($employeeB->id, $idsB);
    }

    // ─── getCancellationReport ───────────────────────────────────────────────

    public function test_cancellation_report_only_includes_own_location(): void
    {
        $now = Carbon::now();
        $this->appt(['estado' => 'cancelled', 'fecha_hora_inicio' => $now, 'fecha_hora_fin' => $now->copy()->addHour()]);
        $this->appt(['estado' => 'cancelled', 'business_location_id' => $this->locationB->id, 'fecha_hora_inicio' => $now, 'fecha_hora_fin' => $now->copy()->addHour()]);

        $reportA = $this->service->getCancellationReport($this->business->id, $this->locationA->id);
        $reportB = $this->service->getCancellationReport($this->business->id, $this->locationB->id);

        // getCancellationReport usa key 'total' (no 'total_cancelaciones')
        $this->assertEquals(1, $reportA['total']);
        $this->assertEquals(1, $reportB['total']);
    }

    // ─── Export CSV ──────────────────────────────────────────────────────────

    public function test_export_appointments_csv_has_headers(): void
    {
        $csv = $this->service->exportAppointmentsCsv($this->business->id, $this->locationA->id);
        $firstLine = explode("\n", $csv)[0];

        $this->assertStringContainsString('ID', $firstLine);
        $this->assertStringContainsString('Fecha', $firstLine);
        $this->assertStringContainsString('Cliente', $firstLine);
        $this->assertStringContainsString('Estado', $firstLine);
    }

    public function test_export_appointments_csv_contains_appointment_data(): void
    {
        $now = Carbon::now();
        $this->appt(['fecha_hora_inicio' => $now, 'fecha_hora_fin' => $now->copy()->addHour()]);

        $csv = $this->service->exportAppointmentsCsv($this->business->id, $this->locationA->id);

        $this->assertStringContainsString($this->client->email, $csv);
        $this->assertStringContainsString('completed', $csv);
    }

    public function test_export_appointments_csv_excludes_other_locations(): void
    {
        $now = Carbon::now();
        $clientB = User::factory()->create(['email' => 'only_b@test.com']);
        $this->appt(['business_location_id' => $this->locationB->id, 'user_id' => $clientB->id, 'fecha_hora_inicio' => $now, 'fecha_hora_fin' => $now->copy()->addHour()]);

        $csvA = $this->service->exportAppointmentsCsv($this->business->id, $this->locationA->id);

        $this->assertStringNotContainsString('only_b@test.com', $csvA);
    }

    public function test_export_revenue_csv_has_headers(): void
    {
        $csv = $this->service->exportRevenueCsv($this->business->id, $this->locationA->id);
        $firstLine = explode("\n", $csv)[0];

        $this->assertStringContainsString('Servicio', $firstLine);
        $this->assertStringContainsString('Ingreso', $firstLine);
    }

    public function test_export_employee_performance_csv_has_headers(): void
    {
        $csv = $this->service->exportEmployeePerformanceCsv($this->business->id, $this->locationA->id);
        $firstLine = explode("\n", $csv)[0];

        $this->assertStringContainsString('Empleado', $firstLine);
    }

    public function test_export_cancellations_csv_has_headers(): void
    {
        $csv = $this->service->exportCancellationCsv($this->business->id, $this->locationA->id);
        $firstLine = explode("\n", $csv)[0];

        $this->assertStringContainsString('Fecha', $firstLine);
    }

    // ─── API endpoints HTTP ──────────────────────────────────────────────────

    public function test_reports_api_appointments_returns_200(): void
    {
        Sanctum::actingAs($this->manager);
        $response = $this->getJson('/api/v1/manager/reports/appointments');
        $response->assertStatus(200)->assertJsonStructure(['data']);
    }

    public function test_reports_api_revenue_returns_200(): void
    {
        Sanctum::actingAs($this->manager);
        $response = $this->getJson('/api/v1/manager/reports/revenue');
        $response->assertStatus(200)->assertJsonStructure(['data']);
    }

    public function test_reports_api_employees_returns_200(): void
    {
        Sanctum::actingAs($this->manager);
        $response = $this->getJson('/api/v1/manager/reports/employees');
        $response->assertStatus(200)->assertJsonStructure(['data']);
    }

    public function test_reports_api_cancellations_returns_200(): void
    {
        Sanctum::actingAs($this->manager);
        $response = $this->getJson('/api/v1/manager/reports/cancellations');
        $response->assertStatus(200)->assertJsonStructure(['data']);
    }

    public function test_export_api_appointments_returns_csv_stream(): void
    {
        Sanctum::actingAs($this->manager);
        $response = $this->getJson('/api/v1/manager/export/appointments');
        $response->assertStatus(200);
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
    }

    public function test_export_api_requires_manager_role(): void
    {
        $staff = $this->createStaffUser($this->business, $this->locationA);
        Sanctum::actingAs($staff);
        $this->getJson('/api/v1/manager/export/appointments')->assertStatus(403);
    }

    public function test_reports_api_validates_date_format(): void
    {
        Sanctum::actingAs($this->manager);
        $response = $this->getJson('/api/v1/manager/reports/appointments?fecha_inicio=not-a-date');
        $response->assertStatus(422);
    }

    public function test_reports_api_validates_estado_values(): void
    {
        Sanctum::actingAs($this->manager);
        $response = $this->getJson('/api/v1/manager/reports/appointments?estado=invalid_state');
        $response->assertStatus(422);
    }
}

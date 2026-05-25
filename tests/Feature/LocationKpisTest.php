<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Business;
use App\Models\BusinessLocation;
use App\Models\Employee;
use App\Models\Service;
use App\Models\User;
use App\Services\ReportsService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tests de Fase 3: KPIs y métricas de sucursal.
 *
 * Verifica que los métodos de ReportsService para sucursal retornan
 * valores correctos y no mezclan datos de otras sucursales.
 */
class LocationKpisTest extends TestCase
{
    use RefreshDatabase;

    private ReportsService $service;
    private Business $business;
    private BusinessLocation $locationA;
    private BusinessLocation $locationB;
    private Service $svc;
    private Employee $employee;
    private User $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new ReportsService();

        $this->business  = Business::factory()->create();
        $this->locationA = BusinessLocation::factory()->create(['business_id' => $this->business->id, 'nombre' => 'A']);
        $this->locationB = BusinessLocation::factory()->create(['business_id' => $this->business->id, 'nombre' => 'B']);
        $this->svc       = Service::factory()->create(['business_id' => $this->business->id, 'precio' => 200.00]);
        $this->employee  = Employee::factory()->create(['business_id' => $this->business->id, 'location_id' => $this->locationA->id]);
        $this->client    = User::factory()->create();
    }

    private function appointment(array $overrides = []): Appointment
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

    // ─── Appointment metrics ─────────────────────────────────────────────────

    public function test_appointment_metrics_counts_only_own_location(): void
    {
        $now = Carbon::now();
        // hoy solo cuenta pending/confirmed — usamos 'confirmed'
        $this->appointment(['estado' => 'confirmed']);
        $this->appointment(['estado' => 'confirmed', 'business_location_id' => $this->locationB->id]);

        $metrics = $this->service->getLocationAppointmentMetrics(
            $this->business->id, $this->locationA->id
        );

        $this->assertEquals(1, $metrics['hoy']);
    }

    public function test_appointment_metrics_counts_week_and_month(): void
    {
        $now = Carbon::now();
        $this->appointment(['estado' => 'completed', 'fecha_hora_inicio' => $now, 'fecha_hora_fin' => $now->copy()->addHour()]);
        $this->appointment(['estado' => 'confirmed', 'fecha_hora_inicio' => $now->copy()->subDays(2), 'fecha_hora_fin' => $now->copy()->subDays(2)->addHour()]);

        $metrics = $this->service->getLocationAppointmentMetrics(
            $this->business->id, $this->locationA->id
        );

        $this->assertGreaterThanOrEqual(1, $metrics['mes']);
    }

    // ─── Revenue metrics ─────────────────────────────────────────────────────

    public function test_revenue_metrics_only_counts_completed_appointments(): void
    {
        $now = Carbon::now();
        $this->appointment(['estado' => 'completed', 'fecha_hora_inicio' => $now, 'fecha_hora_fin' => $now->copy()->addHour()]);
        $this->appointment(['estado' => 'cancelled', 'fecha_hora_inicio' => $now, 'fecha_hora_fin' => $now->copy()->addHour()]);

        $metrics = $this->service->getLocationRevenueMetrics(
            $this->business->id, $this->locationA->id
        );

        $this->assertEquals(200.00, $metrics['mes']);
        $this->assertEquals(1, $metrics['citas_completadas']);
        $this->assertEquals(200.00, $metrics['promedio_cita']);
    }

    public function test_revenue_metrics_does_not_mix_locations(): void
    {
        $now = Carbon::now();
        $this->appointment(['fecha_hora_inicio' => $now, 'fecha_hora_fin' => $now->copy()->addHour()]);
        $this->appointment([
            'business_location_id' => $this->locationB->id,
            'fecha_hora_inicio'    => $now,
            'fecha_hora_fin'       => $now->copy()->addHour(),
        ]);

        $metricsA = $this->service->getLocationRevenueMetrics($this->business->id, $this->locationA->id);
        $metricsB = $this->service->getLocationRevenueMetrics($this->business->id, $this->locationB->id);

        $this->assertEquals(200.00, $metricsA['mes']);
        $this->assertEquals(200.00, $metricsB['mes']);
        $this->assertEquals(1, $metricsA['citas_completadas']);
        $this->assertEquals(1, $metricsB['citas_completadas']);
    }

    public function test_revenue_promedio_cita_is_zero_when_no_completed(): void
    {
        $metrics = $this->service->getLocationRevenueMetrics(
            $this->business->id, $this->locationA->id
        );

        $this->assertEquals(0, $metrics['promedio_cita']);
        $this->assertEquals(0, $metrics['mes']);
    }

    // ─── Client metrics ──────────────────────────────────────────────────────

    public function test_client_metrics_counts_unique_clients(): void
    {
        $now = Carbon::now();
        $client2 = User::factory()->create();

        $this->appointment(['fecha_hora_inicio' => $now, 'fecha_hora_fin' => $now->copy()->addHour()]);
        $this->appointment(['user_id' => $client2->id, 'fecha_hora_inicio' => $now, 'fecha_hora_fin' => $now->copy()->addHour()]);
        // Mismo cliente de nuevo — no debe duplicarse
        $this->appointment(['fecha_hora_inicio' => $now->copy()->addDays(1), 'fecha_hora_fin' => $now->copy()->addDays(1)->addHour()]);

        $metrics = $this->service->getLocationClientMetrics(
            $this->business->id, $this->locationA->id
        );

        $this->assertEquals(2, $metrics['unicos_mes']);
    }

    public function test_client_metrics_identifies_new_clients(): void
    {
        $now = Carbon::now();
        $this->appointment(['fecha_hora_inicio' => $now, 'fecha_hora_fin' => $now->copy()->addHour()]);

        $metrics = $this->service->getLocationClientMetrics(
            $this->business->id, $this->locationA->id
        );

        $this->assertEquals(1, $metrics['nuevos_mes']);
    }

    public function test_client_metrics_does_not_mix_locations(): void
    {
        $now = Carbon::now();
        $clientB = User::factory()->create();
        $this->appointment(['fecha_hora_inicio' => $now, 'fecha_hora_fin' => $now->copy()->addHour()]);
        $this->appointment([
            'user_id'              => $clientB->id,
            'business_location_id' => $this->locationB->id,
            'fecha_hora_inicio'    => $now,
            'fecha_hora_fin'       => $now->copy()->addHour(),
        ]);

        $metricsA = $this->service->getLocationClientMetrics($this->business->id, $this->locationA->id);
        $metricsB = $this->service->getLocationClientMetrics($this->business->id, $this->locationB->id);

        $this->assertEquals(1, $metricsA['unicos_mes']);
        $this->assertEquals(1, $metricsB['unicos_mes']);
    }

    // ─── Top services ────────────────────────────────────────────────────────

    public function test_top_services_returns_services_by_count(): void
    {
        $now = Carbon::now();
        $svc2 = Service::factory()->create(['business_id' => $this->business->id, 'precio' => 100]);

        // svc2 tiene 2 citas, svc tiene 1
        $this->appointment(['service_id' => $svc2->id, 'fecha_hora_inicio' => $now, 'fecha_hora_fin' => $now->copy()->addHour()]);
        $this->appointment(['service_id' => $svc2->id, 'fecha_hora_inicio' => $now->copy()->addDay(), 'fecha_hora_fin' => $now->copy()->addDay()->addHour()]);
        $this->appointment(['fecha_hora_inicio' => $now, 'fecha_hora_fin' => $now->copy()->addHour()]);

        $topServices = $this->service->getLocationTopServices(
            $this->business->id, $this->locationA->id, 5
        );

        $this->assertCount(2, $topServices);
        // Key real: 'servicio_id' y 'cantidad'
        $this->assertEquals($svc2->id, $topServices[0]['servicio_id']);
        $this->assertEquals(2, $topServices[0]['cantidad']);
    }

    public function test_top_services_excludes_other_locations(): void
    {
        $now = Carbon::now();
        $this->appointment(['business_location_id' => $this->locationB->id, 'fecha_hora_inicio' => $now, 'fecha_hora_fin' => $now->copy()->addHour()]);
        $this->appointment(['business_location_id' => $this->locationB->id, 'fecha_hora_inicio' => $now->copy()->addDay(), 'fecha_hora_fin' => $now->copy()->addDay()->addHour()]);
        $this->appointment(['fecha_hora_inicio' => $now, 'fecha_hora_fin' => $now->copy()->addHour()]);

        $topA = $this->service->getLocationTopServices($this->business->id, $this->locationA->id, 5);
        $topB = $this->service->getLocationTopServices($this->business->id, $this->locationB->id, 5);

        $this->assertEquals(1, $topA[0]['cantidad']);
        $this->assertEquals(2, $topB[0]['cantidad']);
    }

    // ─── Employee productivity ───────────────────────────────────────────────

    public function test_employee_productivity_counts_completed_appointments(): void
    {
        $now = Carbon::now();
        $this->appointment(['estado' => 'completed', 'fecha_hora_inicio' => $now, 'fecha_hora_fin' => $now->copy()->addHour()]);
        $this->appointment(['estado' => 'completed', 'fecha_hora_inicio' => $now->copy()->addDay(), 'fecha_hora_fin' => $now->copy()->addDay()->addHour()]);
        $this->appointment(['estado' => 'cancelled', 'fecha_hora_inicio' => $now, 'fecha_hora_fin' => $now->copy()->addHour()]);

        $productivity = $this->service->getLocationEmployeeProductivity(
            $this->business->id, $this->locationA->id
        );

        $this->assertCount(1, $productivity);
        // Key real: 'completadas'
        $this->assertEquals(2, $productivity[0]['completadas']);
        $this->assertEquals(1, $productivity[0]['canceladas']);
    }

    public function test_employee_productivity_only_includes_location_employees(): void
    {
        $employeeB = Employee::factory()->create([
            'business_id' => $this->business->id,
            'location_id' => $this->locationB->id,
        ]);
        $now = Carbon::now();
        $this->appointment(['employee_id' => $employeeB->id, 'business_location_id' => $this->locationB->id, 'fecha_hora_inicio' => $now, 'fecha_hora_fin' => $now->copy()->addHour()]);

        $productivityA = $this->service->getLocationEmployeeProductivity($this->business->id, $this->locationA->id);
        $productivityB = $this->service->getLocationEmployeeProductivity($this->business->id, $this->locationB->id);

        // locationA incluye su propio employee (0 citas), locationB incluye employeeB (1 cita)
        $this->assertCount(1, $productivityA);
        $this->assertEquals($this->employee->id, $productivityA[0]['id']);
        $this->assertEquals(0, $productivityA[0]['completadas']);

        $this->assertCount(1, $productivityB);
        $this->assertEquals($employeeB->id, $productivityB[0]['id']);
        $this->assertEquals(1, $productivityB[0]['completadas']);
    }

    // ─── Dashboard metrics aggregate ─────────────────────────────────────────

    public function test_dashboard_metrics_returns_all_sections(): void
    {
        $metrics = $this->service->getLocationDashboardMetrics(
            $this->business->id, $this->locationA->id
        );

        $this->assertArrayHasKey('citas', $metrics);
        $this->assertArrayHasKey('ingresos', $metrics);
        $this->assertArrayHasKey('clientes', $metrics);
        $this->assertArrayHasKey('operacion', $metrics);
        $this->assertArrayHasKey('top_servicios', $metrics);
        $this->assertArrayHasKey('productividad_empleados', $metrics);
    }

    public function test_dashboard_metrics_are_zero_when_no_data(): void
    {
        $metrics = $this->service->getLocationDashboardMetrics(
            $this->business->id, $this->locationA->id
        );

        $this->assertEquals(0, $metrics['citas']['hoy']);
        $this->assertEquals(0, $metrics['ingresos']['mes']);
        $this->assertEquals(0, $metrics['clientes']['unicos_mes']);
    }

    // ─── Metrics by period ───────────────────────────────────────────────────

    public function test_metrics_by_period_returns_correct_structure(): void
    {
        // getLocationMetricsByPeriod devuelve getLocationDashboardMetrics + periodo + chart_data
        $metrics = $this->service->getLocationMetricsByPeriod(
            $this->business->id, $this->locationA->id, 'month'
        );

        $this->assertArrayHasKey('citas', $metrics);
        $this->assertArrayHasKey('ingresos', $metrics);
        $this->assertArrayHasKey('periodo', $metrics);
        $this->assertArrayHasKey('chart_data', $metrics);
        $this->assertEquals('month', $metrics['periodo']);
    }

    public function test_metrics_by_period_today_counts_only_today(): void
    {
        $now = Carbon::now();
        $this->appointment(['estado' => 'confirmed', 'fecha_hora_inicio' => $now, 'fecha_hora_fin' => $now->copy()->addHour()]);
        $this->appointment(['estado' => 'confirmed', 'fecha_hora_inicio' => $now->copy()->subDays(5), 'fecha_hora_fin' => $now->copy()->subDays(5)->addHour()]);

        $metrics = $this->service->getLocationMetricsByPeriod(
            $this->business->id, $this->locationA->id, 'today'
        );

        // hoy solo cuenta pending/confirmed — el de subDays(5) no debe aparecer en 'hoy'
        $this->assertEquals(1, $metrics['citas']['hoy']);
    }
}

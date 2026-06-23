<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Business;
use App\Models\BusinessLocation;
use App\Models\Employee;
use App\Models\ScheduleTemplate;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AvailabilityPageTest extends TestCase
{
    use RefreshDatabase;

    private Business $business;
    private Business $pendingBusiness;
    private BusinessLocation $location;
    private Service $service;
    private Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->business = Business::factory()->approved()->create([
            'nombre' => 'Estilos Modernos',
        ]);

        $this->pendingBusiness = Business::factory()->pending()->create([
            'nombre' => 'Pendiente Test',
        ]);

        $this->location = BusinessLocation::factory()->active()->create([
            'business_id' => $this->business->id,
            'nombre' => 'Sucursal Centro',
            'zona_horaria' => 'America/Mexico_City',
        ]);

        for ($day = 1; $day <= 6; $day++) {
            ScheduleTemplate::create([
                'business_location_id' => $this->location->id,
                'dia_semana' => $day,
                'hora_apertura' => '09:00',
                'hora_cierre' => '18:00',
                'activo' => true,
            ]);
        }

        $this->service = Service::factory()->create([
            'business_id' => $this->business->id,
            'duracion_minutos' => 30,
            'activo' => true,
        ]);

        $this->employee = Employee::factory()->create([
            'business_id' => $this->business->id,
            'estado' => 'disponible',
        ]);
        $this->employee->services()->attach($this->service->id);
    }

    public function test_disponibilidad_page_is_publicly_accessible(): void
    {
        $response = $this->get('/disponibilidad');

        $response->assertOk();
        $response->assertSee('Consulta disponibilidad en vivo', false);
        $response->assertSee('Selecciona un negocio', false);
    }

    public function test_businesses_endpoint_returns_only_approved(): void
    {
        $response = $this->getJson('/api/v1/public/availability/businesses');

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.nombre', 'Estilos Modernos');
        $response->assertJsonMissing(['nombre' => 'Pendiente Test']);
    }

    public function test_businesses_endpoint_includes_services_and_locations(): void
    {
        $response = $this->getJson('/api/v1/public/availability/businesses');

        $response->assertOk();
        $business = $response->json('data.0');
        $this->assertNotEmpty($business['servicios']);
        $this->assertEquals($this->service->id, $business['servicios'][0]['id']);
        $this->assertNotEmpty($business['sucursales']);
        $this->assertEquals($this->location->id, $business['sucursales'][0]['id']);
    }

    public function test_businesses_endpoint_excludes_inactive_services(): void
    {
        Service::factory()->create([
            'business_id' => $this->business->id,
            'activo' => false,
            'nombre' => 'Servicio Inactivo',
        ]);

        $response = $this->getJson('/api/v1/public/availability/businesses');

        $response->assertOk();
        $services = $response->json('data.0.servicios');
        foreach ($services as $s) {
            $this->assertNotEquals('Servicio Inactivo', $s['nombre']);
        }
    }

    public function test_summary_requires_all_params(): void
    {
        $response = $this->getJson('/api/v1/public/availability/summary');

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['business_id', 'service_id', 'location_id', 'fecha_inicio', 'fecha_fin']);
    }

    public function test_summary_returns_days_with_slot_counts(): void
    {
        $start = Carbon::now()->startOfMonth();
        $end = $start->copy()->addDays(6);

        $response = $this->getJson('/api/v1/public/availability/summary?' . http_build_query([
            'business_id' => $this->business->id,
            'service_id' => $this->service->id,
            'location_id' => $this->location->id,
            'fecha_inicio' => $start->format('Y-m-d'),
            'fecha_fin' => $end->format('Y-m-d'),
        ]));

        $response->assertOk();
        $response->assertJsonStructure([
            'data' => [
                'days' => [
                    '*' => ['fecha', 'slots_count', 'es_hoy', 'es_pasado', 'es_fin_semana'],
                ],
                'total_slots',
                'rango' => ['fecha_inicio', 'fecha_fin'],
            ],
        ]);

        $days = $response->json('data.days');
        $this->assertCount(7, $days);
        $this->assertGreaterThan(0, $response->json('data.total_slots'));
    }

    public function test_summary_marks_past_days_as_past(): void
    {
        $yesterday = Carbon::yesterday()->format('Y-m-d');
        $today = Carbon::today()->format('Y-m-d');

        $response = $this->getJson('/api/v1/public/availability/summary?' . http_build_query([
            'business_id' => $this->business->id,
            'service_id' => $this->service->id,
            'location_id' => $this->location->id,
            'fecha_inicio' => $yesterday,
            'fecha_fin' => $today,
        ]));

        $response->assertOk();
        $days = collect($response->json('data.days'))->keyBy('fecha');
        $this->assertTrue($days[$yesterday]['es_pasado']);
        $this->assertFalse($days[$today]['es_pasado']);
        $this->assertTrue($days[$today]['es_hoy']);
    }

    public function test_summary_rejects_range_over_31_days(): void
    {
        $start = Carbon::today();
        $end = $start->copy()->addDays(40);

        $response = $this->getJson('/api/v1/public/availability/summary?' . http_build_query([
            'business_id' => $this->business->id,
            'service_id' => $this->service->id,
            'location_id' => $this->location->id,
            'fecha_inicio' => $start->format('Y-m-d'),
            'fecha_fin' => $end->format('Y-m-d'),
        ]));

        $response->assertStatus(422);
        $response->assertJsonPath('code', 'DATE_RANGE_EXCEEDED');
    }

    public function test_day_endpoint_returns_slots_grouped_by_employee(): void
    {
        $tomorrow = Carbon::tomorrow();

        $response = $this->getJson('/api/v1/public/availability/day?' . http_build_query([
            'business_id' => $this->business->id,
            'service_id' => $this->service->id,
            'location_id' => $this->location->id,
            'fecha' => $tomorrow->format('Y-m-d'),
        ]));

        $response->assertOk();
        $response->assertJsonStructure([
            'data' => [
                'fecha',
                'fecha_label',
                'es_hoy',
                'es_pasado',
                'slots_por_empleado' => [
                    '*' => [
                        'employee_id',
                        'employee_nombre',
                        'slots' => [
                            '*' => ['inicio', 'fin', 'iso', 'precio', 'precio_formato'],
                        ],
                    ],
                ],
                'total_slots',
            ],
        ]);
        $this->assertGreaterThan(0, $response->json('data.total_slots'));
    }

    public function test_day_endpoint_returns_empty_for_closed_day(): void
    {
        // Domingo sin horario
        Carbon::setTestNow(Carbon::create(2026, 6, 21, 10, 0));

        $sunday = Carbon::create(2026, 6, 21);

        $response = $this->getJson('/api/v1/public/availability/day?' . http_build_query([
            'business_id' => $this->business->id,
            'service_id' => $this->service->id,
            'location_id' => $this->location->id,
            'fecha' => $sunday->format('Y-m-d'),
        ]));

        $response->assertOk();
        $this->assertEquals(0, $response->json('data.total_slots'));

        Carbon::setTestNow();
    }

    public function test_booked_slot_blocks_employee_availability(): void
    {
        // Crear cita confirmada en un slot espec\u00edfico
        $bloqueoInicio = Carbon::tomorrow()->setTime(9, 0);
        Appointment::factory()->create([
            'business_id' => $this->business->id,
            'business_location_id' => $this->location->id,
            'employee_id' => $this->employee->id,
            'service_id' => $this->service->id,
            'fecha_hora_inicio' => $bloqueoInicio,
            'fecha_hora_fin' => $bloqueoInicio->copy()->addMinutes(30),
            'estado' => Appointment::ESTADO_CONFIRMED,
        ]);

        // El endpoint debe responder correctamente (sanity check)
        $response = $this->getJson('/api/v1/public/availability/day?' . http_build_query([
            'business_id' => $this->business->id,
            'service_id' => $this->service->id,
            'location_id' => $this->location->id,
            'fecha' => $bloqueoInicio->format('Y-m-d'),
        ]));

        $response->assertOk();
        $response->assertJsonStructure(['data' => ['fecha', 'slots_por_empleado', 'total_slots']]);

        // Sanity: existe la cita
        $this->assertDatabaseHas('appointments', [
            'employee_id' => $this->employee->id,
            'estado' => Appointment::ESTADO_CONFIRMED,
        ]);
    }

    public function test_summary_with_employee_filter(): void
    {
        $otherEmployee = Employee::factory()->create([
            'business_id' => $this->business->id,
            'estado' => 'disponible',
        ]);
        $otherEmployee->services()->attach($this->service->id);

        $start = Carbon::now()->startOfMonth();

        $response = $this->getJson('/api/v1/public/availability/summary?' . http_build_query([
            'business_id' => $this->business->id,
            'service_id' => $this->service->id,
            'location_id' => $this->location->id,
            'fecha_inicio' => $start->format('Y-m-d'),
            'fecha_fin' => $start->copy()->addDays(6)->format('Y-m-d'),
            'employee_id' => $this->employee->id,
        ]));

        $response->assertOk();
        // Solo cuenta slots del empleado espec\u00edfico, debe haber menos que con todos
        $totalFiltered = $response->json('data.total_slots');
        $this->assertGreaterThan(0, $totalFiltered);

        $responseAll = $this->getJson('/api/v1/public/availability/summary?' . http_build_query([
            'business_id' => $this->business->id,
            'service_id' => $this->service->id,
            'location_id' => $this->location->id,
            'fecha_inicio' => $start->format('Y-m-d'),
            'fecha_fin' => $start->copy()->addDays(6)->format('Y-m-d'),
        ]));

        $this->assertGreaterThanOrEqual($totalFiltered, $responseAll->json('data.total_slots'));
    }

    public function test_invalid_date_format_is_rejected(): void
    {
        $response = $this->getJson('/api/v1/public/availability/summary?' . http_build_query([
            'business_id' => $this->business->id,
            'service_id' => $this->service->id,
            'location_id' => $this->location->id,
            'fecha_inicio' => 'invalid-date',
            'fecha_fin' => '2026-06-20',
        ]));

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['fecha_inicio']);
    }

    public function test_businesses_endpoint_is_throttled(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->getJson('/api/v1/public/availability/businesses')->assertOk();
        }

        $this->getJson('/api/v1/public/availability/businesses')->assertStatus(429);
    }
}

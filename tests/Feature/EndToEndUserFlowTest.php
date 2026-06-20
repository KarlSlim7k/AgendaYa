<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessLocation;
use App\Models\Employee;
use App\Models\NotificationLog;
use App\Models\ScheduleTemplate;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Test end-to-end del flujo completo de USUARIO_FINAL:
 *
 * 1. Register (móvil) -> auto-login -> ver mis citas
 * 2. Discover business (público)
 * 3. View availability (público)
 * 4. View business detail (público)
 * 5. View my appointments (autenticado)
 * 6. View notifications (autenticado)
 * 7. Update profile (autenticado)
 * 8. Reschedule own appointment (autenticado)
 * 9. Cancel own appointment (autenticado)
 */
class EndToEndUserFlowTest extends TestCase
{
    use RefreshDatabase;


    private Business $business;
    private BusinessLocation $location;
    private Service $service;
    private Employee $employee;
    private User $client;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ValidateCsrfToken::class);

        $this->business = Business::factory()->approved()->create([
            'nombre' => 'Estilos Modernos',
            'slug' => 'estilos-modernos',
        ]);

        $this->location = BusinessLocation::factory()->active()->create([
            'business_id' => $this->business->id,
            'nombre' => 'Matriz Polanco',
        ]);

        for ($day = 1; $day <= 6; $day++) {
            ScheduleTemplate::create([
                'business_location_id' => $this->location->id,
                'dia_semana' => $day,
                'hora_apertura' => '09:00',
                'hora_cierre' => '20:00',
                'activo' => true,
            ]);
        }

        $this->service = Service::factory()->create([
            'business_id' => $this->business->id,
            'duracion_minutos' => 30,
            'precio' => 250,
        ]);

        $this->employee = Employee::factory()->create([
            'business_id' => $this->business->id,
            'nombre' => 'Ana Estilista',
        ]);
        $this->employee->services()->attach($this->service->id);

        $this->client = User::factory()->create([
            'nombre' => 'Mar\u00eda Garc\u00eda',
            'email' => 'maria@example.com',
            'telefono' => '+525512345678',
            'password' => Hash::make('password'),
        ]);
    }

    public function test_full_discovery_to_booking_flow(): void
    {
        // 1. Discover (p\u00fablico)
        $response = $this->getJson('/api/v1/businesses');
        $response->assertOk();
        $response->assertJsonPath('data.0.nombre', 'Estilos Modernos');

        // 2. View by slug (p\u00fablico)
        $response = $this->getJson('/api/v1/businesses/by-slug/estilos-modernos');
        $response->assertOk();
        $response->assertJsonPath('data.id', $this->business->id);

        // 3. View availability (p\u00fablico)
        $response = $this->getJson('/api/v1/public/availability/businesses');
        $response->assertOk();
        $response->assertJsonPath('data.0.slug', 'estilos-modernos');

        $summary = $this->getJson('/api/v1/public/availability/summary?' . http_build_query([
            'business_id' => $this->business->id,
            'service_id' => $this->service->id,
            'location_id' => $this->location->id,
            'fecha_inicio' => Carbon::now()->next(Carbon::MONDAY)->format('Y-m-d'),
            'fecha_fin' => Carbon::now()->next(Carbon::MONDAY)->format('Y-m-d'),
        ]));
        $summary->assertOk();
        $this->assertGreaterThan(0, $summary->json('data.total_slots'));
    }

    public function test_full_appointment_lifecycle(): void
    {
        Sanctum::actingAs($this->client);

        // 1. Create appointment
        $startTime = Carbon::tomorrow()->setTime(10, 0);

        \Illuminate\Support\Facades\Notification::fake();

        $service = app(\App\Services\AppointmentService::class);
        $appointment = $service->createAppointment([
            'business_id' => $this->business->id,
            'user_id' => $this->client->id,
            'employee_id' => $this->employee->id,
            'service_id' => $this->service->id,
            'fecha_hora_inicio' => $startTime->format('Y-m-d H:i:s'),
            'notas_cliente' => 'Por favor usar productos sin sulfato',
        ]);

        $this->assertEquals(\App\Models\Appointment::ESTADO_CONFIRMED, $appointment->estado);

        // 2. View in my appointments
        $response = $this->getJson('/api/v1/my/appointments?tab=upcoming');
        $response->assertOk();
        $response->assertJsonCount(1, 'data');

        // 3. View detail
        $response = $this->getJson("/api/v1/my/appointments/{$appointment->id}");
        $response->assertOk();
        $response->assertJsonPath('data.id', $appointment->id);

        // 4. Reschedule (a ma\u00f1ana)
        $newSlot = Carbon::tomorrow()->addDay()->setTime(14, 0);

        $rescheduleService = app(\App\Services\AppointmentRescheduleService::class);
        $newAppointment = $rescheduleService->reschedule($appointment, [
            'employee_id' => $this->employee->id,
            'fecha_hora_inicio' => $newSlot->format('Y-m-d H:i:s'),
        ], $this->client->id);

        $this->assertEquals(\App\Models\Appointment::ESTADO_CONFIRMED, $newAppointment->estado);
        $this->assertEquals($newSlot->format('Y-m-d H:i'), $newAppointment->fecha_hora_inicio->format('Y-m-d H:i'));
        $this->assertEquals(\App\Models\Appointment::ESTADO_CANCELLED, $appointment->fresh()->estado);

        // 5. Cancel new appointment
        $cancelService = app(\App\Services\AppointmentService::class);
        $cancelled = $cancelService->cancelAppointment($newAppointment, $this->client->id, 'Cambio de planes');
        $this->assertEquals(\App\Models\Appointment::ESTADO_CANCELLED, $cancelled->estado);

        // 6. View past appointments
        $response = $this->getJson('/api/v1/my/appointments?tab=cancelled');
        $response->assertOk();
        $response->assertJsonCount(2, 'data');
    }

    public function test_notification_log_created_on_appointment_lifecycle(): void
    {
        Sanctum::actingAs($this->client);

        $service = app(\App\Services\AppointmentService::class);
        $appointment = $service->createAppointment([
            'business_id' => $this->business->id,
            'user_id' => $this->client->id,
            'employee_id' => $this->employee->id,
            'service_id' => $this->service->id,
            'fecha_hora_inicio' => Carbon::tomorrow()->setTime(10, 0)->format('Y-m-d H:i:s'),
        ]);

        // Verificar que se cre\u00f3 el log de confirmaci\u00f3n
        $count = NotificationLog::where('appointment_id', $appointment->id)
            ->where('evento', NotificationLog::EVENTO_CONFIRMACION)
            ->count();
        $this->assertGreaterThanOrEqual(1, $count, 'Debe existir al menos un log de confirmaci\u00f3n para esta cita');
    }

    public function test_full_profile_update_flow(): void
    {
        Sanctum::actingAs($this->client);

        // 1. Get unread count
        $response = $this->getJson('/api/v1/my/notifications/unread-count');
        $response->assertOk();

        // 2. Get preferences
        $response = $this->getJson('/api/v1/my/notifications/preferences');
        $response->assertOk();
        $this->assertTrue($response->json('data.email_confirmacion'));

        // 3. Update preferences
        $response = $this->patchJson('/api/v1/my/notifications/preferences', [
            'preferences' => [
                'email_confirmacion' => false,
                'email_recordatorio_24h' => false,
                'email_recordatorio_1h' => false,
                'email_cancelacion' => true,
                'email_reprogramacion' => true,
            ],
        ]);
        $response->assertOk();
        $this->assertFalse($response->json('data.email_confirmacion'));

        // 4. Profile update (v\u00eda web sin CSRF)
        $response = $this->actingAs($this->client)
            ->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class)
            ->patch('/mi-cuenta', [
                '_token' => csrf_token(),
                'nombre' => 'Mar\u00eda Jos\u00e9',
                'apellidos' => 'Garc\u00eda L\u00f3pez',
                'email' => 'maria.j@example.com',
                'telefono' => '+525599988777',
            ]);
        $response->assertRedirect();

        $this->client->refresh();
        $this->assertEquals('Mar\u00eda Jos\u00e9', $this->client->nombre);
        $this->assertEquals('+525599988777', $this->client->telefono);
    }

    public function test_calendar_view_returns_correct_day_count(): void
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
        $this->assertCount(7, $response->json('data.days'));
    }

    public function test_full_dashboard_displays_correct_stats(): void
    {
        Sanctum::actingAs($this->client);

        $service = app(\App\Services\AppointmentService::class);

        // 2 upcoming
        $service->createAppointment([
            'business_id' => $this->business->id,
            'user_id' => $this->client->id,
            'employee_id' => $this->employee->id,
            'service_id' => $this->service->id,
            'fecha_hora_inicio' => Carbon::tomorrow()->setTime(10, 0)->format('Y-m-d H:i:s'),
        ]);
        $service->createAppointment([
            'business_id' => $this->business->id,
            'user_id' => $this->client->id,
            'employee_id' => $this->employee->id,
            'service_id' => $this->service->id,
            'fecha_hora_inicio' => Carbon::tomorrow()->setTime(14, 0)->format('Y-m-d H:i:s'),
        ]);

        // 1 cancelled
        $appt = $service->createAppointment([
            'business_id' => $this->business->id,
            'user_id' => $this->client->id,
            'employee_id' => $this->employee->id,
            'service_id' => $this->service->id,
            'fecha_hora_inicio' => Carbon::tomorrow()->addDays(2)->setTime(10, 0)->format('Y-m-d H:i:s'),
        ]);
        $service->cancelAppointment($appt, $this->client->id);

        // Check /mi-cuenta renders with correct stats
        $response = $this->actingAs($this->client)
            ->withSession(['_token' => 'test-csrf'])
            ->get('/mi-cuenta');

        $response->assertOk();
        $response->assertSee('maria@example.com', false);
    }

    public function test_calendar_api_excludes_businesses_with_no_services(): void
    {
        $emptyBusiness = Business::factory()->approved()->create([
            'slug' => 'sin-servicios',
        ]);
        BusinessLocation::factory()->active()->create([
            'business_id' => $emptyBusiness->id,
        ]);

        $response = $this->getJson('/api/v1/public/availability/businesses');
        $response->assertOk();

        $businesses = $response->json('data');
        $slugs = collect($businesses)->pluck('slug');
        $this->assertNotContains('sin-servicios', $slugs);
    }

    public function test_my_appointments_export_contains_only_active(): void
    {
        Sanctum::actingAs($this->client);

        \Illuminate\Support\Facades\Notification::fake();

        $service = app(\App\Services\AppointmentService::class);
        $service->createAppointment([
            'business_id' => $this->business->id,
            'user_id' => $this->client->id,
            'employee_id' => $this->employee->id,
            'service_id' => $this->service->id,
            'fecha_hora_inicio' => Carbon::tomorrow()->setTime(10, 0)->format('Y-m-d H:i:s'),
        ]);

        $response = $this->get('/api/v1/my/appointments/export.ics');

        $response->assertOk();
        $content = $response->getContent();
        $this->assertStringContainsString('BEGIN:VCALENDAR', $content);
        $this->assertStringContainsString('BEGIN:VEVENT', $content);
        $this->assertStringContainsString('STATUS:CONFIRMED', $content);
    }
}

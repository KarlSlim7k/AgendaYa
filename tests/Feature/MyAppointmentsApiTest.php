<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Business;
use App\Models\BusinessLocation;
use App\Models\BusinessUserRole;
use App\Models\Employee;
use App\Models\Role;
use App\Models\ScheduleTemplate;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MyAppointmentsApiTest extends TestCase
{
    use RefreshDatabase;

    private User $client;
    private User $otherClient;
    private Business $business;
    private Service $service;
    private Employee $employee;
    private BusinessLocation $location;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);

        $this->business = Business::factory()->approved()->create();
        $this->location = BusinessLocation::factory()->active()->create([
            'business_id' => $this->business->id,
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
        ]);

        $this->employee = Employee::factory()->create([
            'business_id' => $this->business->id,
        ]);
        $this->employee->services()->attach($this->service->id);

        $this->client = User::factory()->create();
        $this->otherClient = User::factory()->create();
    }

    private function createAppointment(User $user, string $estado, Carbon $fecha): Appointment
    {
        return Appointment::factory()->create([
            'business_id' => $this->business->id,
            'business_location_id' => $this->location->id,
            'user_id' => $user->id,
            'employee_id' => $this->employee->id,
            'service_id' => $this->service->id,
            'fecha_hora_inicio' => $fecha,
            'fecha_hora_fin' => $fecha->copy()->addMinutes(30),
            'estado' => $estado,
        ]);
    }

    public function test_unauthenticated_user_is_rejected(): void
    {
        $response = $this->getJson('/api/v1/my/appointments');
        $response->assertStatus(401);
    }

    public function test_authenticated_user_can_list_their_appointments(): void
    {
        $this->createAppointment($this->client, Appointment::ESTADO_CONFIRMED, Carbon::now()->addDays(2));
        $this->createAppointment($this->client, Appointment::ESTADO_PENDING, Carbon::now()->addDays(3));
        $this->createAppointment($this->otherClient, Appointment::ESTADO_CONFIRMED, Carbon::now()->addDays(4));

        Sanctum::actingAs($this->client);

        $response = $this->getJson('/api/v1/my/appointments?tab=upcoming');

        $response->assertOk();
        $response->assertJsonCount(2, 'data');
        $this->assertEquals(2, $response->json('meta.total'));
    }

    public function test_user_cannot_see_other_users_appointments(): void
    {
        $this->createAppointment($this->otherClient, Appointment::ESTADO_CONFIRMED, Carbon::now()->addDays(2));

        Sanctum::actingAs($this->client);

        $response = $this->getJson('/api/v1/my/appointments');

        $response->assertOk();
        $response->assertJsonCount(0, 'data');
    }

    public function test_upcoming_tab_excludes_past_appointments(): void
    {
        $this->createAppointment($this->client, Appointment::ESTADO_CONFIRMED, Carbon::now()->addDays(2));
        $this->createAppointment($this->client, Appointment::ESTADO_COMPLETED, Carbon::now()->subDays(2));

        Sanctum::actingAs($this->client);

        $response = $this->getJson('/api/v1/my/appointments?tab=upcoming');

        $response->assertJsonCount(1, 'data');
    }

    public function test_past_tab_includes_completed_appointments(): void
    {
        $this->createAppointment($this->client, Appointment::ESTADO_CONFIRMED, Carbon::now()->addDays(2));
        $this->createAppointment($this->client, Appointment::ESTADO_COMPLETED, Carbon::now()->subDays(2));

        Sanctum::actingAs($this->client);

        $response = $this->getJson('/api/v1/my/appointments?tab=past');

        $response->assertJsonCount(1, 'data');
        $this->assertEquals('completed', $response->json('data.0.estado'));
    }

    public function test_cancelled_tab_only_returns_cancelled_appointments(): void
    {
        $this->createAppointment($this->client, Appointment::ESTADO_CANCELLED, Carbon::now()->subDays(1));
        $this->createAppointment($this->client, Appointment::ESTADO_CONFIRMED, Carbon::now()->addDays(2));

        Sanctum::actingAs($this->client);

        $response = $this->getJson('/api/v1/my/appointments?tab=cancelled');

        $response->assertJsonCount(1, 'data');
        $this->assertEquals('cancelled', $response->json('data.0.estado'));
    }

    public function test_search_filter_finds_appointments_by_business_name(): void
    {
        $appt = $this->createAppointment($this->client, Appointment::ESTADO_CONFIRMED, Carbon::now()->addDays(2));

        Sanctum::actingAs($this->client);

        $response = $this->getJson('/api/v1/my/appointments?tab=upcoming&search=' . urlencode($this->business->nombre));

        $response->assertJsonCount(1, 'data');
    }

    public function test_show_returns_appointment_detail(): void
    {
        $appt = $this->createAppointment($this->client, Appointment::ESTADO_CONFIRMED, Carbon::now()->addDays(2));

        Sanctum::actingAs($this->client);

        $response = $this->getJson("/api/v1/my/appointments/{$appt->id}");

        if ($response->status() >= 500) {
            dump($response->getContent());
        }

        $response->assertOk();
        $response->assertJsonPath('data.id', $appt->id);
        $response->assertJsonPath('data.business.nombre', $this->business->nombre);
        $response->assertJsonPath('data.service.nombre', $this->service->nombre);
        $response->assertJsonPath('data.employee.nombre', $this->employee->nombre);
        $this->assertArrayHasKey('export_links', $response->json('data'));
        $this->assertArrayHasKey('actions', $response->json('data'));
    }

    public function test_show_returns_404_for_other_user_appointment(): void
    {
        $appt = $this->createAppointment($this->otherClient, Appointment::ESTADO_CONFIRMED, Carbon::now()->addDays(2));

        Sanctum::actingAs($this->client);

        $response = $this->getJson("/api/v1/my/appointments/{$appt->id}");

        $response->assertStatus(404);
    }

    public function test_user_can_cancel_their_appointment(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        $appt = $this->createAppointment($this->client, Appointment::ESTADO_CONFIRMED, Carbon::now()->addDays(3));

        Sanctum::actingAs($this->client);

        $response = $this->patchJson("/api/v1/my/appointments/{$appt->id}/cancel", [
            'motivo_cancelacion' => 'No puedo asistir',
        ]);

        if ($response->status() >= 500) {
            dump($response->getContent());
        }

        $response->assertOk();
        $this->assertEquals(Appointment::ESTADO_CANCELLED, $appt->fresh()->estado);
        $this->assertEquals('No puedo asistir', $appt->fresh()->motivo_cancelacion);
        $this->assertEquals($this->client->id, $appt->fresh()->cancelada_por_user_id);
    }

    public function test_cannot_cancel_less_than_one_hour_before(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        $appt = $this->createAppointment($this->client, Appointment::ESTADO_CONFIRMED, Carbon::now()->addMinutes(30));

        Sanctum::actingAs($this->client);

        $response = $this->patchJson("/api/v1/my/appointments/{$appt->id}/cancel");

        $response->assertStatus(422);
        $response->assertJsonPath('code', 'TOO_LATE_TO_CANCEL');
        $this->assertEquals(Appointment::ESTADO_CONFIRMED, $appt->fresh()->estado);
    }

    public function test_cannot_cancel_already_cancelled_appointment(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        $appt = $this->createAppointment($this->client, Appointment::ESTADO_CANCELLED, Carbon::now()->addDays(2));

        Sanctum::actingAs($this->client);

        $response = $this->patchJson("/api/v1/my/appointments/{$appt->id}/cancel");

        $response->assertStatus(422);
    }

    public function test_user_cannot_cancel_other_user_appointment(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        $appt = $this->createAppointment($this->otherClient, Appointment::ESTADO_CONFIRMED, Carbon::now()->addDays(2));

        Sanctum::actingAs($this->client);

        $response = $this->patchJson("/api/v1/my/appointments/{$appt->id}/cancel");

        $response->assertStatus(404);
        $this->assertEquals(Appointment::ESTADO_CONFIRMED, $appt->fresh()->estado);
    }

    public function test_export_ical_returns_valid_calendar(): void
    {
        $this->createAppointment($this->client, Appointment::ESTADO_CONFIRMED, Carbon::now()->addDays(2));
        $this->createAppointment($this->client, Appointment::ESTADO_CANCELLED, Carbon::now()->addDays(3));

        Sanctum::actingAs($this->client);

        $response = $this->get('/api/v1/my/appointments/export.ics');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/calendar; charset=utf-8');
        $content = $response->getContent();
        $this->assertStringContainsString('BEGIN:VCALENDAR', $content);
        $this->assertStringContainsString('END:VCALENDAR', $content);
        $this->assertStringContainsString('BEGIN:VEVENT', $content);
        $this->assertStringContainsString('STATUS:CONFIRMED', $content);
        $this->assertStringNotContainsString('STATUS:CANCELLED', $content);
    }

    public function test_list_includes_can_cancel_and_can_reschedule_flags(): void
    {
        $farFuture = $this->createAppointment($this->client, Appointment::ESTADO_CONFIRMED, Carbon::now()->addDays(5));
        $nearFuture = $this->createAppointment($this->client, Appointment::ESTADO_CONFIRMED, Carbon::now()->addMinutes(30));
        $completed = $this->createAppointment($this->client, Appointment::ESTADO_COMPLETED, Carbon::now()->subDays(2));

        Sanctum::actingAs($this->client);

        $response = $this->getJson('/api/v1/my/appointments?tab=all');

        $response->assertOk();
        $items = collect($response->json('data'))->keyBy('id');

        $this->assertTrue($items[$farFuture->id]['puede_cancelar']);
        $this->assertTrue($items[$farFuture->id]['puede_reagendar']);
        $this->assertFalse($items[$nearFuture->id]['puede_cancelar']);
        $this->assertFalse($items[$completed->id]['puede_cancelar']);
    }
}

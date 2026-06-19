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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private User $otherUser;
    private Business $business;
    private Service $service;
    private BusinessLocation $location;
    private Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'nombre' => 'Juan',
            'email' => 'juan@example.com',
        ]);

        $this->otherUser = User::factory()->create([
            'email' => 'other@example.com',
        ]);

        $this->business = Business::factory()->approved()->create();
        $this->location = BusinessLocation::factory()->active()->create(['business_id' => $this->business->id]);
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
            'activo' => true,
        ]);
        $this->employee = Employee::factory()->create(['business_id' => $this->business->id]);
        $this->employee->services()->attach($this->service->id);
    }

    private function createNotification(User $user, string $evento, bool $unread = true, ?\App\Models\Appointment $appointment = null): NotificationLog
    {
        return NotificationLog::create([
            'user_id' => $user->id,
            'business_id' => $this->business->id,
            'appointment_id' => $appointment?->id,
            'tipo' => NotificationLog::TIPO_EMAIL,
            'evento' => $evento,
            'estado' => NotificationLog::ESTADO_ENVIADO,
            'intentos' => 1,
            'ultimo_intento' => now(),
            'leida_en' => $unread ? null : now(),
        ]);
    }

    public function test_unauthenticated_user_cannot_list_notifications(): void
    {
        $response = $this->getJson('/api/v1/my/notifications');
        $response->assertStatus(401);
    }

    public function test_user_can_list_their_own_notifications(): void
    {
        $this->createNotification($this->user, NotificationLog::EVENTO_CONFIRMACION);
        $this->createNotification($this->user, NotificationLog::EVENTO_RECORDATORIO_24H);
        $this->createNotification($this->otherUser, NotificationLog::EVENTO_CONFIRMACION);

        Sanctum::actingAs($this->user);

        $response = $this->getJson('/api/v1/my/notifications');

        $response->assertOk();
        $response->assertJsonCount(2, 'data');
        $this->assertEquals(2, $response->json('meta.total'));
    }

    public function test_user_cannot_see_other_users_notifications(): void
    {
        $this->createNotification($this->otherUser, NotificationLog::EVENTO_CONFIRMACION);

        Sanctum::actingAs($this->user);

        $response = $this->getJson('/api/v1/my/notifications');

        $response->assertOk();
        $response->assertJsonCount(0, 'data');
    }

    public function test_filter_unread_only(): void
    {
        $this->createNotification($this->user, NotificationLog::EVENTO_CONFIRMACION, true);
        $this->createNotification($this->user, NotificationLog::EVENTO_RECORDATORIO_24H, false);

        Sanctum::actingAs($this->user);

        $response = $this->getJson('/api/v1/my/notifications?filter=unread');

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
        $this->assertTrue($response->json('data.0.is_unread'));
    }

    public function test_filter_read_only(): void
    {
        $this->createNotification($this->user, NotificationLog::EVENTO_CONFIRMACION, true);
        $this->createNotification($this->user, NotificationLog::EVENTO_RECORDATORIO_24H, false);

        Sanctum::actingAs($this->user);

        $response = $this->getJson('/api/v1/my/notifications?filter=read');

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
        $this->assertFalse($response->json('data.0.is_unread'));
    }

    public function test_unread_count_endpoint(): void
    {
        $this->createNotification($this->user, NotificationLog::EVENTO_CONFIRMACION, true);
        $this->createNotification($this->user, NotificationLog::EVENTO_RECORDATORIO_24H, true);
        $this->createNotification($this->user, NotificationLog::EVENTO_CANCELACION, false);

        Sanctum::actingAs($this->user);

        $response = $this->getJson('/api/v1/my/notifications/unread-count');

        $response->assertOk();
        $response->assertJsonPath('data.unread', 2);
    }

    public function test_user_can_mark_single_notification_as_read(): void
    {
        $notif = $this->createNotification($this->user, NotificationLog::EVENTO_CONFIRMACION, true);

        Sanctum::actingAs($this->user);

        $response = $this->patchJson("/api/v1/my/notifications/{$notif->id}/read");

        $response->assertOk();
        $this->assertNotNull($notif->fresh()->leida_en);
    }

    public function test_user_cannot_mark_other_user_notification_as_read(): void
    {
        $notif = $this->createNotification($this->otherUser, NotificationLog::EVENTO_CONFIRMACION, true);

        Sanctum::actingAs($this->user);

        $response = $this->patchJson("/api/v1/my/notifications/{$notif->id}/read");

        $response->assertStatus(404);
        $this->assertNull($notif->fresh()->leida_en);
    }

    public function test_user_can_mark_all_notifications_as_read(): void
    {
        $this->createNotification($this->user, NotificationLog::EVENTO_CONFIRMACION, true);
        $this->createNotification($this->user, NotificationLog::EVENTO_RECORDATORIO_24H, true);
        $this->createNotification($this->user, NotificationLog::EVENTO_CANCELACION, true);

        Sanctum::actingAs($this->user);

        $response = $this->patchJson('/api/v1/my/notifications/mark-all-read');

        $response->assertOk();
        $response->assertJsonPath('data.marked', 3);

        $this->assertEquals(0, NotificationLog::query()->forUser($this->user->id)->unread()->count());
    }

    public function test_get_preferences_returns_defaults(): void
    {
        Sanctum::actingAs($this->user);

        $response = $this->getJson('/api/v1/my/notifications/preferences');

        $response->assertOk();
        $data = $response->json('data');
        $this->assertTrue($data['email_confirmacion']);
        $this->assertTrue($data['email_recordatorio_24h']);
        $this->assertTrue($data['email_cancelacion']);
    }

    public function test_user_can_update_preferences(): void
    {
        Sanctum::actingAs($this->user);

        $response = $this->patchJson('/api/v1/my/notifications/preferences', [
            'preferences' => [
                'email_confirmacion' => false,
                'email_recordatorio_24h' => false,
                'email_recordatorio_1h' => true,
                'email_cancelacion' => true,
                'email_reprogramacion' => true,
            ],
        ]);

        $response->assertOk();
        $this->assertFalse($response->json('data.email_confirmacion'));
        $this->assertFalse($response->json('data.email_recordatorio_24h'));
        $this->assertTrue($response->json('data.email_recordatorio_1h'));

        $this->user->refresh();
        $this->assertFalse($this->user->notification_preferences['email_confirmacion']);
    }

    public function test_recent_endpoint_returns_limited_set(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->createNotification($this->user, NotificationLog::EVENTO_CONFIRMACION, true);
            usleep(1000);
        }

        Sanctum::actingAs($this->user);

        $response = $this->getJson('/api/v1/my/notifications/recent?limit=3');

        $response->assertOk();
        $response->assertJsonCount(3, 'data');
        $response->assertJsonPath('meta.unread_count', 10);
    }

    public function test_notificaciones_page_requires_auth(): void
    {
        $response = $this->get('/notificaciones');
        $response->assertRedirect(route('login'));
    }

    public function test_notificaciones_page_renders_for_authenticated(): void
    {
        $response = $this->actingAs($this->user)
            ->withSession(['_token' => 'test-csrf'])
            ->get('/notificaciones');

        $response->assertOk();
        $response->assertSee('Notificaciones', false);
        $response->assertSee('Marcar todas', false);
    }

    public function test_notification_includes_business_and_appointment_data(): void
    {
        $appointment = \App\Models\Appointment::factory()->create([
            'user_id' => $this->user->id,
            'business_id' => $this->business->id,
            'employee_id' => $this->employee->id,
            'service_id' => $this->service->id,
        ]);

        $notif = $this->createNotification($this->user, NotificationLog::EVENTO_CONFIRMACION, true, $appointment);

        Sanctum::actingAs($this->user);

        $response = $this->getJson('/api/v1/my/notifications');

        $response->assertOk();
        $item = $response->json('data.0');
        $this->assertEquals($this->business->id, $item['business']['id']);
        $this->assertEquals($this->business->nombre, $item['business']['nombre']);
        $this->assertEquals($appointment->id, $item['appointment']['id']);
        $this->assertNotNull($item['link']);
    }

    public function test_email_notification_uses_nombre_field(): void
    {
        $appointment = \App\Models\Appointment::factory()->create([
            'user_id' => $this->user->id,
            'business_id' => $this->business->id,
            'employee_id' => $this->employee->id,
            'service_id' => $this->service->id,
        ]);

        $notif = new \App\Notifications\AppointmentConfirmed($appointment);
        $mail = $notif->toMail($this->user);

        // El bug pre-existente era $notifiable->name (que no existe en User,
        // porque el campo real se llama 'nombre'). El fix usa
        // $notifiable->nombre ?? $notifiable->name ?? 'cliente' como fallback.
        // Verificamos que NO quede el greeting vacío (¡Hola !).
        $this->assertNotEmpty($mail->greeting, 'El greeting no debe estar vacío');
        $this->assertStringNotContainsString('¡Hola !', $mail->greeting);

        // Y que el greeting incluya el nombre del usuario O el fallback "cliente"
        $this->assertTrue(
            str_contains($mail->greeting, $this->user->nombre) || str_contains($mail->greeting, 'cliente'),
            'Greeting debe contener el nombre del usuario o el fallback'
        );
    }
}

<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Business;
use App\Models\BusinessLocation;
use App\Models\Employee;
use App\Models\ScheduleTemplate;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ClientProfileTest extends TestCase
{
    use RefreshDatabase;

    private User $client;
    private User $otherClient;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = User::factory()->create([
            'nombre' => 'Juan',
            'apellidos' => 'Pérez López',
            'email' => 'juan@example.com',
            'telefono' => '+525512345678',
            'password' => Hash::make('password'),
        ]);

        $this->otherClient = User::factory()->create([
            'email' => 'other@example.com',
        ]);
    }

    private function csrfRequest()
    {
        return $this->withSession(['_token' => 'test-csrf-token'])
            ->withHeaders(['X-CSRF-TOKEN' => 'test-csrf-token', 'X-Requested-With' => 'XMLHttpRequest']);
    }

    private function createAppointment(User $user, string $estado, Carbon $fecha): Appointment
    {
        $business = Business::factory()->approved()->create();
        $location = BusinessLocation::factory()->active()->create(['business_id' => $business->id]);
        for ($day = 1; $day <= 6; $day++) {
            ScheduleTemplate::create([
                'business_location_id' => $location->id,
                'dia_semana' => $day,
                'hora_apertura' => '09:00',
                'hora_cierre' => '20:00',
                'activo' => true,
            ]);
        }
        $service = Service::factory()->create(['business_id' => $business->id, 'duracion_minutos' => 30]);
        $employee = Employee::factory()->create(['business_id' => $business->id]);

        return Appointment::factory()->create([
            'business_id' => $business->id,
            'business_location_id' => $location->id,
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'service_id' => $service->id,
            'fecha_hora_inicio' => $fecha,
            'fecha_hora_fin' => $fecha->copy()->addMinutes(30),
            'estado' => $estado,
        ]);
    }

    public function test_unauthenticated_user_redirected_to_login(): void
    {
        $response = $this->get('/mi-cuenta');

        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_view_profile_page(): void
    {
        $response = $this->actingAs($this->client)->get('/mi-cuenta');

        $response->assertOk();
        $response->assertSee('juan@example.com');
        $response->assertSee('Juan');
        $response->assertSee('Informaci&oacute;n personal', false);
        $response->assertSee('Cambiar contraseña', false);
        $response->assertSee('Tu actividad', false);
    }

    public function test_profile_shows_correct_stats(): void
    {
        $this->createAppointment($this->client, Appointment::ESTADO_CONFIRMED, Carbon::now()->addDays(2));
        $this->createAppointment($this->client, Appointment::ESTADO_CONFIRMED, Carbon::now()->addDays(3));
        $this->createAppointment($this->client, Appointment::ESTADO_COMPLETED, Carbon::now()->subDays(5));
        $this->createAppointment($this->client, Appointment::ESTADO_CANCELLED, Carbon::now()->subDays(10));

        $response = $this->actingAs($this->client)->get('/mi-cuenta');

        $response->assertOk();
        $response->assertSee('2', false);
        $response->assertSee('1', false);
    }

    public function test_user_can_update_profile(): void
    {
        $response = $this->csrfRequest()->actingAs($this->client)->patch('/mi-cuenta', [
            'nombre' => 'Juan Carlos',
            'apellidos' => 'Pérez',
            'email' => 'juanc@example.com',
            'telefono' => '+525598765432',
        ]);

        $response->assertRedirect(route('client.profile'));
        $response->assertSessionHas('status', 'profile-updated');

        $this->client->refresh();
        $this->assertEquals('Juan Carlos', $this->client->nombre);
        $this->assertEquals('+525598765432', $this->client->telefono);
        $this->assertEquals('juanc@example.com', $this->client->email);
    }

    public function test_email_change_resets_verification(): void
    {
        $this->client->update(['email_verified_at' => now()]);

        $this->csrfRequest()->actingAs($this->client)->patch('/mi-cuenta', [
            'nombre' => 'Juan',
            'email' => 'newemail@example.com',
            'telefono' => '+525512345678',
        ]);

        $this->client->refresh();
        $this->assertNull($this->client->email_verified_at);
    }

    public function test_invalid_phone_format_is_rejected(): void
    {
        $response = $this->csrfRequest()->actingAs($this->client)
            ->from('/mi-cuenta')
            ->patch('/mi-cuenta', [
                'nombre' => 'Juan',
                'email' => 'juan@example.com',
                'telefono' => '5512345678',
            ]);

        $response->assertRedirect('/mi-cuenta');
        $response->assertSessionHasErrors('telefono');
    }

    public function test_phone_must_start_with_country_code(): void
    {
        $response = $this->csrfRequest()->actingAs($this->client)->patch('/mi-cuenta', [
            'nombre' => 'Juan',
            'email' => 'juan@example.com',
            'telefono' => '+15551234567',
        ]);

        $response->assertSessionHasErrors('telefono');
    }

    public function test_duplicate_email_is_rejected(): void
    {
        $response = $this->csrfRequest()->actingAs($this->client)->patch('/mi-cuenta', [
            'nombre' => 'Juan',
            'email' => $this->otherClient->email,
            'telefono' => '+525512345678',
        ]);

        $response->assertSessionHasErrors('email');
    }

    public function test_nombre_min_length(): void
    {
        $response = $this->csrfRequest()->actingAs($this->client)->patch('/mi-cuenta', [
            'nombre' => 'J',
            'email' => 'juan@example.com',
            'telefono' => '+525512345678',
        ]);

        $response->assertSessionHasErrors('nombre');
    }

    public function test_user_can_change_password(): void
    {
        $response = $this->csrfRequest()->actingAs($this->client)->patch('/mi-cuenta', [
            'nombre' => 'Juan',
            'email' => 'juan@example.com',
            'telefono' => '+525512345678',
            'current_password' => 'password',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ]);

        $response->assertSessionHas('status', 'profile-updated');

        $this->client->refresh();
        $this->assertTrue(Hash::check('newpassword123', $this->client->password));
    }

    public function test_incorrect_current_password_is_rejected(): void
    {
        $response = $this->csrfRequest()->actingAs($this->client)->patch('/mi-cuenta', [
            'nombre' => 'Juan',
            'email' => 'juan@example.com',
            'telefono' => '+525512345678',
            'current_password' => 'wrong-password',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ]);

        $response->assertSessionHasErrors('current_password');
    }

    public function test_new_password_requires_confirmation(): void
    {
        $response = $this->csrfRequest()->actingAs($this->client)->patch('/mi-cuenta', [
            'nombre' => 'Juan',
            'email' => 'juan@example.com',
            'telefono' => '+525512345678',
            'current_password' => 'password',
            'password' => 'newpassword123',
            'password_confirmation' => 'different-password',
        ]);

        $response->assertSessionHasErrors('password');
    }

    public function test_weak_password_is_rejected(): void
    {
        $response = $this->csrfRequest()->actingAs($this->client)->patch('/mi-cuenta', [
            'nombre' => 'Juan',
            'email' => 'juan@example.com',
            'telefono' => '+525512345678',
            'current_password' => 'password',
            'password' => 'short',
            'password_confirmation' => 'short',
        ]);

        $response->assertSessionHasErrors('password');
    }

    public function test_user_can_delete_their_account(): void
    {
        $clientId = $this->client->id;
        $response = $this->csrfRequest()->actingAs($this->client)->delete('/mi-cuenta', [
            'password' => 'password',
        ]);

        $response->assertRedirect('/');
        $this->assertGuest();
        $this->assertSoftDeleted('users', ['id' => $clientId]);
    }

    public function test_delete_account_requires_correct_password(): void
    {
        $response = $this->csrfRequest()->actingAs($this->client)->from('/mi-cuenta')->delete('/mi-cuenta', [
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect('/mi-cuenta');
        $response->assertSessionHasErrorsIn('userDeletion', 'password');
        $this->assertDatabaseHas('users', ['id' => $this->client->id]);
    }
}

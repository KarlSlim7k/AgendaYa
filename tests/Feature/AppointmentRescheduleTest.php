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
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AppointmentRescheduleTest extends TestCase
{
    use RefreshDatabase;

    private User $client;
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

        for ($day = 0; $day <= 6; $day++) {
            ScheduleTemplate::create([
                'business_location_id' => $this->location->id,
                'dia_semana' => $day,
                'hora_apertura' => '09:00',
                'hora_cierre' => '21:00',
                'activo' => true,
            ]);
        }

        $this->service = Service::factory()->create([
            'business_id' => $this->business->id,
            'duracion_minutos' => 30,
            'buffer_pre_minutos' => 0,
            'buffer_post_minutos' => 0,
            'requiere_confirmacion' => false,
        ]);

        $this->employee = Employee::factory()->create([
            'business_id' => $this->business->id,
        ]);
        $this->employee->services()->attach($this->service->id);

        $this->client = User::factory()->create();
    }

    private function createAppointment(Carbon $fecha, string $estado = Appointment::ESTADO_CONFIRMED): Appointment
    {
        return Appointment::factory()->create([
            'business_id' => $this->business->id,
            'business_location_id' => $this->location->id,
            'user_id' => $this->client->id,
            'employee_id' => $this->employee->id,
            'service_id' => $this->service->id,
            'fecha_hora_inicio' => $fecha,
            'fecha_hora_fin' => $fecha->copy()->addMinutes(30),
            'estado' => $estado,
            'confirmada_en' => $estado === Appointment::ESTADO_CONFIRMED ? now() : null,
        ]);
    }

    public function test_user_can_reschedule_to_free_slot(): void
    {
        Notification::fake();
        $oldAppt = $this->createAppointment(Carbon::now()->addDays(3)->setTime(10, 0));
        $newSlot = Carbon::now()->addDays(4)->setTime(14, 0);

        Sanctum::actingAs($this->client);

        $response = $this->patchJson("/api/v1/my/appointments/{$oldAppt->id}/reschedule", [
            'employee_id' => $this->employee->id,
            'fecha_hora_inicio' => $newSlot->toIso8601String(),
        ]);

        $response->assertOk();
        $response->assertJsonPath('data.estado', Appointment::ESTADO_CONFIRMED);
        $response->assertJsonPath('message', 'Cita reagendada exitosamente.');

        // Old appointment cancelled
        $this->assertEquals(Appointment::ESTADO_CANCELLED, $oldAppt->fresh()->estado);
        $this->assertEquals('Reagendada por el cliente', $oldAppt->fresh()->motivo_cancelacion);

        // New appointment created
        $newAppt = Appointment::where('user_id', $this->client->id)
            ->where('estado', '!=', Appointment::ESTADO_CANCELLED)
            ->first();
        $this->assertNotNull($newAppt);
        $this->assertEquals($newSlot->copy()->setSecond(0)->format('Y-m-d H:i'), $newAppt->fecha_hora_inicio->format('Y-m-d H:i'));
    }

    public function test_reschedule_sends_notification(): void
    {
        Notification::fake();
        $oldAppt = $this->createAppointment(Carbon::now()->addDays(3)->setTime(10, 0));
        $newSlot = Carbon::now()->addDays(4)->setTime(14, 0);

        Sanctum::actingAs($this->client);

        $this->patchJson("/api/v1/my/appointments/{$oldAppt->id}/reschedule", [
            'employee_id' => $this->employee->id,
            'fecha_hora_inicio' => $newSlot->toIso8601String(),
        ]);

        Notification::assertSentTo($this->client, \App\Notifications\AppointmentRescheduled::class);
    }

    public function test_reschedule_to_occupied_slot_fails(): void
    {
        Notification::fake();
        // Old appointment to reschedule
        $oldAppt = $this->createAppointment(Carbon::now()->addDays(3)->setTime(10, 0));

        // Slot is occupied by another appointment at the same time on another day
        $newSlot = Carbon::now()->addDays(4)->setTime(14, 0);
        $this->createAppointment($newSlot);

        Sanctum::actingAs($this->client);

        $response = $this->patchJson("/api/v1/my/appointments/{$oldAppt->id}/reschedule", [
            'employee_id' => $this->employee->id,
            'fecha_hora_inicio' => $newSlot->toIso8601String(),
        ]);

        $response->assertStatus(409);
        $response->assertJsonPath('code', 'SLOT_NOT_AVAILABLE');
        $this->assertEquals(Appointment::ESTADO_CONFIRMED, $oldAppt->fresh()->estado);
    }

    public function test_cannot_reschedule_less_than_two_hours_before(): void
    {
        Notification::fake();
        $oldAppt = $this->createAppointment(Carbon::now()->addMinutes(30));

        Sanctum::actingAs($this->client);

        $response = $this->patchJson("/api/v1/my/appointments/{$oldAppt->id}/reschedule", [
            'employee_id' => $this->employee->id,
            'fecha_hora_inicio' => Carbon::now()->addDays(2)->toIso8601String(),
        ]);

        $response->assertStatus(422);
        $response->assertJsonPath('code', 'TOO_LATE_TO_RESCHEDULE');
    }

    public function test_cannot_reschedule_cancelled_appointment(): void
    {
        Notification::fake();
        $oldAppt = $this->createAppointment(Carbon::now()->addDays(2), Appointment::ESTADO_CANCELLED);

        Sanctum::actingAs($this->client);

        $response = $this->patchJson("/api/v1/my/appointments/{$oldAppt->id}/reschedule", [
            'employee_id' => $this->employee->id,
            'fecha_hora_inicio' => Carbon::now()->addDays(3)->toIso8601String(),
        ]);

        $response->assertStatus(422);
        $response->assertJsonPath('code', 'INVALID_STATE_FOR_RESCHEDULE');
    }

    public function test_cannot_reschedule_with_employee_from_other_business(): void
    {
        Notification::fake();
        $oldAppt = $this->createAppointment(Carbon::now()->addDays(3)->setTime(10, 0));

        $otherBusiness = Business::factory()->approved()->create();
        $otherEmployee = Employee::factory()->create([
            'business_id' => $otherBusiness->id,
        ]);

        Sanctum::actingAs($this->client);

        $response = $this->patchJson("/api/v1/my/appointments/{$oldAppt->id}/reschedule", [
            'employee_id' => $otherEmployee->id,
            'fecha_hora_inicio' => Carbon::now()->addDays(4)->toIso8601String(),
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['employee_id']);
    }

    public function test_cannot_reschedule_to_past_date(): void
    {
        Notification::fake();
        $oldAppt = $this->createAppointment(Carbon::now()->addDays(3)->setTime(10, 0));

        Sanctum::actingAs($this->client);

        $response = $this->patchJson("/api/v1/my/appointments/{$oldAppt->id}/reschedule", [
            'employee_id' => $this->employee->id,
            'fecha_hora_inicio' => Carbon::now()->subDay()->toIso8601String(),
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['fecha_hora_inicio']);
    }

    public function test_user_cannot_reschedule_other_user_appointment(): void
    {
        Notification::fake();
        $otherClient = User::factory()->create();
        $oldAppt = Appointment::factory()->create([
            'business_id' => $this->business->id,
            'business_location_id' => $this->location->id,
            'user_id' => $otherClient->id,
            'employee_id' => $this->employee->id,
            'service_id' => $this->service->id,
            'fecha_hora_inicio' => Carbon::now()->addDays(3)->setTime(10, 0),
            'fecha_hora_fin' => Carbon::now()->addDays(3)->setTime(10, 30),
            'estado' => Appointment::ESTADO_CONFIRMED,
        ]);

        Sanctum::actingAs($this->client);

        $response = $this->patchJson("/api/v1/my/appointments/{$oldAppt->id}/reschedule", [
            'employee_id' => $this->employee->id,
            'fecha_hora_inicio' => Carbon::now()->addDays(4)->toIso8601String(),
        ]);

        $response->assertStatus(404);
    }

    public function test_rescheduled_appointment_links_back_to_old(): void
    {
        Notification::fake();
        $oldAppt = $this->createAppointment(Carbon::now()->addDays(3)->setTime(10, 0));
        $newSlot = Carbon::now()->addDays(4)->setTime(14, 0);

        Sanctum::actingAs($this->client);

        $this->patchJson("/api/v1/my/appointments/{$oldAppt->id}/reschedule", [
            'employee_id' => $this->employee->id,
            'fecha_hora_inicio' => $newSlot->toIso8601String(),
        ]);

        $oldFresh = $oldAppt->fresh();
        $this->assertArrayHasKey('rescheduled_to_id', (array) $oldFresh->custom_data);
    }
}

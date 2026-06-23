<?php

namespace Tests\Feature;

use App\Livewire\PublicBooking\BookingPage;
use App\Models\Appointment;
use App\Models\Business;
use App\Models\BusinessLocation;
use App\Models\Employee;
use App\Models\ScheduleTemplate;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Regresión H17: config/app.php no existía, así que APP_TIMEZONE=America/Mexico_City
 * en .env era inerte — el runtime corría en UTC. Esto rompía "after:now" para
 * reservas del mismo día (rechazadas como "pasado" por la diferencia de 6h) y
 * BookingPage::bookAppointment() guardaba la hora mal interpretada para
 * sucursales en cualquier zona horaria distinta del default del servidor.
 */
class BookingPageTimezoneTest extends TestCase
{
    use RefreshDatabase;

    public function test_app_timezone_env_is_actually_wired_up(): void
    {
        $this->assertSame('America/Mexico_City', config('app.timezone'));
        $this->assertSame('America/Mexico_City', date_default_timezone_get());
    }

    public function test_same_day_afternoon_booking_is_not_rejected_as_past(): void
    {
        // Son las 10am en México (hora real, no UTC) — reservar 2pm hoy debe
        // validarse como futuro. Antes del fix, "after:now" comparaba el string
        // naive contra now() en UTC y rechazaba esto incorrectamente.
        Carbon::setTestNow(Carbon::parse('2026-06-23 10:00:00', 'America/Mexico_City'));

        $validator = \Illuminate\Support\Facades\Validator::make(
            ['fecha_hora_inicio' => '2026-06-23 14:00:00'],
            ['fecha_hora_inicio' => 'date|after:now']
        );

        $this->assertTrue($validator->passes());

        Carbon::setTestNow();
    }

    public function test_booking_stores_the_exact_time_selected_regardless_of_location_timezone(): void
    {
        // Sucursal en Tijuana (America/Tijuana), distinta del default del
        // servidor (America/Mexico_City) — prueba que se usa zona_horaria de
        // la sucursal, no la global, al guardar la cita.
        $business = Business::factory()->approved()->create();
        $location = BusinessLocation::factory()->active()->create([
            'business_id' => $business->id,
            'zona_horaria' => 'America/Tijuana',
        ]);
        $service = Service::factory()->create(['business_id' => $business->id]);
        $employee = Employee::factory()->create([
            'business_id' => $business->id,
            'location_id' => $location->id,
        ]);
        $employee->services()->attach($service->id);

        $targetDate = Carbon::now('America/Tijuana')->addWeek()->startOfWeek()->addDay()->format('Y-m-d');

        ScheduleTemplate::factory()->forDay(Carbon::parse($targetDate)->dayOfWeek)->create([
            'business_location_id' => $location->id,
            'hora_apertura' => '08:00',
            'hora_cierre' => '20:00',
        ]);

        $component = Livewire::test(BookingPage::class, ['businessSlug' => $business->slug])
            ->call('selectService', $service->id)
            ->call('selectLocation', $location->id)
            ->call('selectEmployee', $employee->id)
            ->call('selectDate', $targetDate)
            ->call('selectTime', '15:30')
            ->set('customerName', 'Cliente Prueba')
            ->set('customerEmail', 'cliente.tijuana@example.com')
            ->set('customerPhone', '+526641234567')
            ->call('bookAppointment');

        $appointment = Appointment::where('user_id', '!=', null)
            ->whereHas('user', fn ($q) => $q->where('email', 'cliente.tijuana@example.com'))
            ->first();

        $this->assertNotNull($appointment, 'La cita no se creó');
        $this->assertSame('15:30', $appointment->fecha_hora_inicio->format('H:i'));
    }
}

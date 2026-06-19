<?php

namespace App\Jobs;

use App\Models\Appointment;
use App\Models\NotificationLog;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class SendAppointmentReminders implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(NotificationService $notificationService): void
    {
        if (! Schema::hasTable('appointments') || ! Schema::hasTable('notification_logs')) {
            return;
        }

        $now = Carbon::now();
        $in24Hours = $now->copy()->addHours(24);
        $in1Hour = $now->copy()->addHour();

        // Recordatorio 24h: citas entre 23h y 25h desde ahora
        $this->sendRemindersInWindow(
            $notificationService,
            $now->copy()->addHours(23),
            $now->copy()->addHours(25),
            NotificationLog::EVENTO_RECORDATORIO_24H,
            24,
        );

        // Recordatorio 1h: citas entre 50min y 70min desde ahora
        $this->sendRemindersInWindow(
            $notificationService,
            $now->copy()->addMinutes(50),
            $now->copy()->addMinutes(70),
            NotificationLog::EVENTO_RECORDATORIO_1H,
            1,
        );
    }

    private function sendRemindersInWindow(
        NotificationService $service,
        Carbon $windowStart,
        Carbon $windowEnd,
        string $evento,
        int $hoursUntil,
    ): void {
        $appointments = Appointment::query()
            ->whereIn('estado', [Appointment::ESTADO_CONFIRMED, Appointment::ESTADO_PENDING])
            ->whereBetween('fecha_hora_inicio', [$windowStart, $windowEnd])
            ->whereDoesntHave('notificationLogs', function ($query) use ($evento) {
                $query->where('evento', $evento)
                    ->where('estado', NotificationLog::ESTADO_ENVIADO)
                    ->where('created_at', '>=', now()->subHours(23));
            })
            ->with(['user', 'service', 'employee', 'business', 'location'])
            ->get();

        foreach ($appointments as $appointment) {
            try {
                $service->sendReminder($appointment, $hoursUntil);
            } catch (\Exception $e) {
                Log::error('Error enviando recordatorio cita #' . $appointment->id . ': ' . $e->getMessage());
            }
        }
    }
}

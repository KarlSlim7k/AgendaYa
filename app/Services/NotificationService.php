<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\NotificationLog;
use App\Models\User;
use App\Notifications\AppointmentCancelled;
use App\Notifications\AppointmentConfirmed;
use App\Notifications\AppointmentReminder;
use App\Notifications\AppointmentRescheduled;
use Illuminate\Support\Facades\Schema;

/**
 * Servicio centralizado para enviar notificaciones al cliente y
 * registrarlas en notification_logs.
 *
 * Respeta las preferencias del usuario (notification_preferences).
 */
class NotificationService
{
    /**
     * Mapa evento => preference key
     */
    private const EVENTO_PREFERENCE = [
        NotificationLog::EVENTO_CONFIRMACION => 'email_confirmacion',
        NotificationLog::EVENTO_CANCELACION => 'email_cancelacion',
        NotificationLog::EVENTO_REPROGRAMACION => 'email_reprogramacion',
        NotificationLog::EVENTO_RECORDATORIO_24H => 'email_recordatorio_24h',
        NotificationLog::EVENTO_RECORDATORIO_1H => 'email_recordatorio_1h',
    ];

    public function sendConfirmation(Appointment $appointment): ?NotificationLog
    {
        if (! $this->shouldSend($appointment->user, NotificationLog::EVENTO_CONFIRMACION)) {
            return null;
        }
        $appointment->user->notify(new AppointmentConfirmed($appointment));
        return $this->log($appointment, NotificationLog::TIPO_EMAIL, NotificationLog::EVENTO_CONFIRMACION);
    }

    public function sendCancellation(Appointment $appointment, ?string $reason = null): ?NotificationLog
    {
        if (! $this->shouldSend($appointment->user, NotificationLog::EVENTO_CANCELACION)) {
            return null;
        }
        $appointment->user->notify(new AppointmentCancelled($appointment, $reason));
        return $this->log($appointment, NotificationLog::TIPO_EMAIL, NotificationLog::EVENTO_CANCELACION, [
            'reason' => $reason,
        ]);
    }

    public function sendReschedule(Appointment $newAppointment, Appointment $oldAppointment): ?NotificationLog
    {
        if (! $this->shouldSend($newAppointment->user, NotificationLog::EVENTO_REPROGRAMACION)) {
            return null;
        }
        $newAppointment->user->notify(new AppointmentRescheduled($newAppointment, $oldAppointment));
        return $this->log($newAppointment, NotificationLog::TIPO_EMAIL, NotificationLog::EVENTO_REPROGRAMACION, [
            'old_appointment_id' => $oldAppointment->id,
            'new_appointment_id' => $newAppointment->id,
        ]);
    }

    public function sendReminder(Appointment $appointment, int $hoursUntil): ?NotificationLog
    {
        $evento = $hoursUntil <= 1
            ? NotificationLog::EVENTO_RECORDATORIO_1H
            : NotificationLog::EVENTO_RECORDATORIO_24H;

        if (! $this->shouldSend($appointment->user, $evento)) {
            return null;
        }

        $appointment->user->notify(new AppointmentReminder($appointment, $hoursUntil));
        return $this->log($appointment, NotificationLog::TIPO_EMAIL, $evento, [
            'hours_until' => $hoursUntil,
        ]);
    }

    private function shouldSend(User $user, string $evento): bool
    {
        $prefKey = self::EVENTO_PREFERENCE[$evento] ?? null;
        if (! $prefKey) {
            return true;
        }
        return $user->acceptsNotification($prefKey);
    }

    private function log(Appointment $appointment, string $tipo, string $evento, array $metadata = []): ?NotificationLog
    {
        if (! Schema::hasTable('notification_logs')) {
            return null;
        }

        return NotificationLog::create([
            'user_id' => $appointment->user_id,
            'business_id' => $appointment->business_id,
            'appointment_id' => $appointment->id,
            'tipo' => $tipo,
            'evento' => $evento,
            'estado' => NotificationLog::ESTADO_ENVIADO,
            'intentos' => 1,
            'ultimo_intento' => now(),
            'metadata' => $metadata,
        ]);
    }
}

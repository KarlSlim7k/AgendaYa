<?php

namespace App\Notifications;

use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AppointmentRescheduled extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Appointment $newAppointment,
        public Appointment $oldAppointment
    ) {}

    public function via($notifiable)
    {
        return ['mail'];
    }

    public function toMail($notifiable)
    {
        $new = $this->newAppointment->load(['service', 'employee', 'business', 'location']);
        $old = $this->oldAppointment;

        $message = (new MailMessage)
            ->subject('Cita Reagendada - ' . $new->business->nombre)
            ->greeting('Hola ' . $notifiable->nombre)
            ->line('Tu cita ha sido reagendada exitosamente.')
            ->line('')
            ->line('**Nueva fecha y hora:**')
            ->line('Servicio: ' . $new->service->nombre)
            ->line('Empleado: ' . $new->employee->nombre)
            ->line('Fecha: ' . $new->fecha_hora_inicio->format('d/m/Y'))
            ->line('Hora: ' . $new->fecha_hora_inicio->format('H:i'))
            ->line('Ubicaci\u00f3n: ' . ($new->location?->nombre ?? $new->business->nombre));

        if ($old->fecha_hora_inicio) {
            $message->line('')
                ->line('**Horario anterior cancelado:**')
                ->line($old->fecha_hora_inicio->format('d/m/Y H:i'));
        }

        return $message
            ->action('Ver mis citas', url('/mis-citas'))
            ->line('Si necesitas cancelar o volver a reagendar, puedes hacerlo desde tu panel de citas.')
            ->salutation('Saludos, ' . $new->business->nombre);
    }
}

<?php

namespace App\Notifications;

use App\Models\Business;
use App\Models\BusinessLocation;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class StaffInvitation extends Notification
{
    public function __construct(
        private readonly string $temporaryPassword,
        private readonly Business $business,
        private readonly BusinessLocation $location
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $loginUrl = url('/login');

        return (new MailMessage)
            ->subject('Invitación al panel de ' . $this->business->nombre)
            ->greeting('¡Hola ' . $notifiable->nombre . '!')
            ->line('Has sido agregado como personal en **' . $this->business->nombre . '** — Sucursal **' . $this->location->nombre . '**.')
            ->line('Tus credenciales de acceso temporales:')
            ->line('**Email:** ' . $notifiable->email)
            ->line('**Contraseña temporal:** ' . $this->temporaryPassword)
            ->action('Iniciar sesión', $loginUrl)
            ->line('Por seguridad, cambia tu contraseña después de iniciar sesión.');
    }
}

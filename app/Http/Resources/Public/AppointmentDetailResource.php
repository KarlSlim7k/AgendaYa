<?php

namespace App\Http\Resources\Public;

use App\Models\Appointment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Recurso completo para el detalle de una cita del usuario final.
 * Incluye datos para reagendar, exportar y acciones disponibles.
 */
class AppointmentDetailResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var Appointment $appointment */
        $appointment = $this->resource;

        $list = (new AppointmentListResource($appointment))->toArray($request);

        $list['notas_cliente'] = $appointment->notas_cliente;
        $list['confirmada_en'] = $appointment->confirmada_en?->toIso8601String();
        $list['completada_en'] = $appointment->completada_en?->toIso8601String();
        $list['custom_data'] = $appointment->custom_data;
        $list['duration_minutes'] = $appointment->fecha_hora_inicio && $appointment->fecha_hora_fin
            ? $appointment->fecha_hora_inicio->diffInMinutes($appointment->fecha_hora_fin)
            : null;
        $list['hours_until'] = $appointment->fecha_hora_inicio
            ? round(max(0, now()->diffInHours($appointment->fecha_hora_inicio, false)), 1)
            : null;

        $list['actions'] = [
            'can_cancel' => $this->canBeCancelledByClient($appointment),
            'can_reschedule' => $this->canBeRescheduledByClient($appointment),
            'can_export' => true,
            'cancel_reason_required' => $appointment->fecha_hora_inicio
                ? $appointment->fecha_hora_inicio->lt(now()->addHours(24))
                : false,
        ];

        $list['export_links'] = [
            'ical' => route('api.my.appointments.export.ical'),
            'google' => $this->googleCalendarUrl($appointment),
        ];

        return $list;
    }

    private function canBeCancelledByClient(Appointment $appointment): bool
    {
        if (! in_array($appointment->estado, [Appointment::ESTADO_PENDING, Appointment::ESTADO_CONFIRMED], true)) {
            return false;
        }

        if (! $appointment->fecha_hora_inicio) {
            return false;
        }

        return $appointment->fecha_hora_inicio->gt(now()->addHour());
    }

    private function canBeRescheduledByClient(Appointment $appointment): bool
    {
        if (! in_array($appointment->estado, [Appointment::ESTADO_PENDING, Appointment::ESTADO_CONFIRMED], true)) {
            return false;
        }

        if (! $appointment->fecha_hora_inicio) {
            return false;
        }

        return $appointment->fecha_hora_inicio->gt(now()->addHours(2));
    }

    private function googleCalendarUrl(Appointment $appointment): ?string
    {
        if (! $appointment->fecha_hora_inicio || ! $appointment->fecha_hora_fin) {
            return null;
        }

        $serviceName = $appointment->service?->nombre ?? 'Cita';
        $businessName = $appointment->business?->nombre ?? '';
        $location = $appointment->location;
        $locationText = $location
            ? "{$location->nombre} - {$location->direccion}, {$location->ciudad}"
            : $businessName;

        $params = http_build_query([
            'action' => 'TEMPLATE',
            'text' => "{$serviceName} - {$businessName}",
            'dates' => $appointment->fecha_hora_inicio->format('Ymd\THis') . '/' . $appointment->fecha_hora_fin->format('Ymd\THis'),
            'details' => "Reservado en {$businessName}. C\u00f3digo: " . ($appointment->codigo_confirmacion ?? 'N/A'),
            'location' => $locationText,
        ]);

        return 'https://calendar.google.com/calendar/render?' . $params;
    }
}

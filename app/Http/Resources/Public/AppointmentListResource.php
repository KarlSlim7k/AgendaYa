<?php

namespace App\Http\Resources\Public;

use App\Models\Appointment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Recurso compacto para listados de citas del usuario final.
 */
class AppointmentListResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var Appointment $appointment */
        $appointment = $this->resource;

        return [
            'id' => $appointment->id,
            'business_id' => $appointment->business_id,
            'business' => [
                'id' => $appointment->business?->id,
                'nombre' => $appointment->business?->nombre,
                'logo_url' => $appointment->business?->logo_url,
                'telefono' => $appointment->business?->telefono,
            ],
            'service' => [
                'id' => $appointment->service?->id,
                'nombre' => $appointment->service?->nombre,
                'duracion_minutos' => $appointment->service?->duracion_minutos,
                'precio' => (float) ($appointment->service?->precio ?? 0),
            ],
            'employee' => [
                'id' => $appointment->employee?->id,
                'nombre' => $appointment->employee?->nombre,
            ],
            'location' => [
                'id' => $appointment->location?->id,
                'nombre' => $appointment->location?->nombre,
                'direccion' => $appointment->location?->direccion,
                'ciudad' => $appointment->location?->ciudad,
            ],
            'fecha_hora_inicio' => $appointment->fecha_hora_inicio?->toIso8601String(),
            'fecha_hora_fin' => $appointment->fecha_hora_fin?->toIso8601String(),
            'estado' => $appointment->estado,
            'estado_label' => $this->estadoLabel($appointment),
            'codigo_confirmacion' => $appointment->codigo_confirmacion,
            'puede_cancelar' => $this->canBeCancelledByClient($appointment),
            'puede_reagendar' => $this->canBeRescheduledByClient($appointment),
            'fecha_cancelacion' => $appointment->cancelada_en?->toIso8601String(),
            'motivo_cancelacion' => $this->when(
                $appointment->estado === Appointment::ESTADO_CANCELLED,
                $appointment->motivo_cancelacion
            ),
        ];
    }

    private function estadoLabel(Appointment $appointment): string
    {
        return match ($appointment->estado) {
            Appointment::ESTADO_PENDING => 'Pendiente',
            Appointment::ESTADO_CONFIRMED => 'Confirmada',
            Appointment::ESTADO_COMPLETED => 'Completada',
            Appointment::ESTADO_CANCELLED => 'Cancelada',
            Appointment::ESTADO_NO_SHOW => 'No asisti\u00f3',
            default => 'Desconocido',
        };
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
}

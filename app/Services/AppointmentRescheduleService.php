<?php

namespace App\Services;

use App\Exceptions\SlotNotAvailableException;
use App\Models\Appointment;
use App\Models\Employee;
use App\Models\Service;
use App\Notifications\AppointmentRescheduled;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Servicio para reagendar citas del usuario final con validaci\u00f3n at\u00f3mica.
 *
 * Garantiza:
 * - Lock pesimista para evitar doble booking.
 * - Cancelaci\u00f3n de la cita vieja (estado cancelled) y creaci\u00f3n de una nueva.
 * - Notificaci\u00f3n al cliente con la cita nueva.
 * - Invalidaci\u00f3n de cach\u00e9 de disponibilidad.
 */
class AppointmentRescheduleService
{
    public function __construct(
        private AvailabilityService $availabilityService,
        private AppointmentService $appointmentService,
        private NotificationService $notificationService
    ) {}

    /**
     * @param  array{employee_id: int, fecha_hora_inicio: string|Carbon, notas_cliente?: string|null}  $newData
     * @throws SlotNotAvailableException
     */
    public function reschedule(Appointment $oldAppointment, array $newData, int $rescheduledByUserId): Appointment
    {
        return DB::transaction(function () use ($oldAppointment, $newData, $rescheduledByUserId) {
            $service = Service::findOrFail($oldAppointment->service_id);
            $newStart = $newData['fecha_hora_inicio'] instanceof Carbon
                ? $newData['fecha_hora_inicio']
                : Carbon::parse($newData['fecha_hora_inicio']);
            $newEnd = $newStart->copy()->addMinutes($service->duracion_minutos);

            $employeeId = (int) $newData['employee_id'];

            // Lock pesimista sobre citas existentes del empleado en la ventana del nuevo slot
            $windowStart = $newStart->copy()->subMinutes($service->buffer_pre_minutos + 60);
            $windowEnd = $newEnd->copy()->addMinutes($service->buffer_post_minutos + 60);

            $conflictingAppointments = Appointment::where('employee_id', $employeeId)
                ->where('id', '!=', $oldAppointment->id)
                ->whereBetween('fecha_hora_inicio', [$windowStart, $windowEnd])
                ->whereIn('estado', [Appointment::ESTADO_PENDING, Appointment::ESTADO_CONFIRMED])
                ->lockForUpdate()
                ->get();

            foreach ($conflictingAppointments as $conflict) {
                $conflictService = $conflict->service;
                $conflictStart = $conflict->fecha_hora_inicio->copy()
                    ->subMinutes($conflictService->buffer_pre_minutos);
                $conflictEnd = $conflict->fecha_hora_fin->copy()
                    ->addMinutes($conflictService->buffer_post_minutos);

                $newStartBuf = $newStart->copy()->subMinutes($service->buffer_pre_minutos);
                $newEndBuf = $newEnd->copy()->addMinutes($service->buffer_post_minutos);

                if (! ($newEndBuf->lte($conflictStart) || $newStartBuf->gte($conflictEnd))) {
                    throw new SlotNotAvailableException(
                        'El horario seleccionado ya no est\u00e1 disponible. Por favor elige otro.'
                    );
                }
            }

            // Validar que el slot est\u00e9 dentro de horario laboral con el motor de disponibilidad
            $isAvailable = $this->availabilityService->validateSlot(
                $oldAppointment->business_id,
                $service->id,
                $employeeId,
                $newStart
            );

            if (! $isAvailable) {
                throw new SlotNotAvailableException(
                    'El horario seleccionado est\u00e1 fuera del horario laboral.'
                );
            }

            // Cancelar la cita vieja (sin notificar, lo hacemos al final con datos nuevos)
            $oldAppointment->cambiarEstado(Appointment::ESTADO_CANCELLED, [
                'cancelada_por_user_id' => $rescheduledByUserId,
                'motivo_cancelacion' => 'Reagendada por el cliente',
            ]);

            // Crear la cita nueva
            $newAppointment = Appointment::create([
                'business_id' => $oldAppointment->business_id,
                'business_location_id' => $oldAppointment->business_location_id,
                'user_id' => $oldAppointment->user_id,
                'employee_id' => $employeeId,
                'service_id' => $service->id,
                'fecha_hora_inicio' => $newStart,
                'fecha_hora_fin' => $newEnd,
                'estado' => $service->requiere_confirmacion
                    ? Appointment::ESTADO_PENDING
                    : Appointment::ESTADO_CONFIRMED,
                'notas_cliente' => $newData['notas_cliente'] ?? $oldAppointment->notas_cliente,
                'custom_data' => $oldAppointment->custom_data,
                'confirmada_en' => ! $service->requiere_confirmacion ? now() : null,
            ]);

            // Vincular la cita vieja con la nueva para trazabilidad
            $oldAppointment->custom_data = array_merge(
                (array) $oldAppointment->custom_data,
                ['rescheduled_to_id' => $newAppointment->id]
            );
            $oldAppointment->save();

            // Invalidar cach\u00e9 de disponibilidad
            $this->invalidateCache(
                $oldAppointment->business_id,
                $service->id,
                $oldAppointment->fecha_hora_inicio
            );
            $this->invalidateCache(
                $oldAppointment->business_id,
                $service->id,
                $newStart
            );

            // Notificar al cliente
            $newAppointment->load(['user', 'service', 'employee', 'business', 'location']);
            $newAppointment->user->notify(new AppointmentRescheduled($newAppointment, $oldAppointment));

            Log::info('Appointment rescheduled', [
                'old_appointment_id' => $oldAppointment->id,
                'new_appointment_id' => $newAppointment->id,
                'user_id' => $rescheduledByUserId,
                'business_id' => $oldAppointment->business_id,
            ]);

            return $newAppointment;
        });
    }

    private function invalidateCache(int $businessId, int $serviceId, Carbon $fecha): void
    {
        $cacheKey = "slots:{$businessId}:{$serviceId}:{$fecha->format('Y-m-d')}";
        cache()->forget($cacheKey);
    }
}

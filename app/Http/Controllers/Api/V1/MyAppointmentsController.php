<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Appointment\RescheduleAppointmentRequest;
use App\Http\Resources\Public\AppointmentDetailResource;
use App\Http\Resources\Public\AppointmentListResource;
use App\Models\Appointment;
use App\Services\AppointmentRescheduleService;
use App\Services\AppointmentService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class MyAppointmentsController extends Controller
{
    public function __construct(
        private AppointmentService $appointmentService,
        private AppointmentRescheduleService $rescheduleService
    ) {}

    /**
     * Lista las citas del usuario autenticado con filtros.
     *
     * GET /api/v1/my/appointments
     * Query params:
     * - tab: upcoming | past | cancelled | all (default: upcoming)
     * - per_page: int (default: 15)
     * - search: string (busca en business.nombre y service.nombre)
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();
        $tab = $request->input('tab', 'upcoming');

        $query = Appointment::withoutGlobalScopes()
            ->with(['business', 'service', 'employee', 'location'])
            ->where('user_id', $user->id);

        match ($tab) {
            'upcoming' => $query->whereIn('estado', [Appointment::ESTADO_PENDING, Appointment::ESTADO_CONFIRMED])
                ->where('fecha_hora_inicio', '>=', now()),
            'past' => $query->whereIn('estado', [Appointment::ESTADO_COMPLETED, Appointment::ESTADO_NO_SHOW])
                ->orWhere(function ($q) {
                    $q->whereIn('estado', [Appointment::ESTADO_PENDING, Appointment::ESTADO_CONFIRMED])
                        ->where('fecha_hora_inicio', '<', now());
                }),
            'cancelled' => $query->where('estado', Appointment::ESTADO_CANCELLED),
            default => null,
        };

        if ($request->filled('search')) {
            $search = '%' . $request->search . '%';
            $query->where(function ($q) use ($search) {
                $q->whereHas('business', fn($b) => $b->where('nombre', 'like', $search))
                    ->orWhereHas('service', fn($s) => $s->where('nombre', 'like', $search))
                    ->orWhereHas('employee', fn($e) => $e->where('nombre', 'like', $search));
            });
        }

        $orderColumn = $tab === 'past' || $tab === 'cancelled' ? 'fecha_hora_inicio' : 'fecha_hora_inicio';
        $orderDirection = $tab === 'upcoming' ? 'asc' : 'desc';
        $query->orderBy($orderColumn, $orderDirection);

        $perPage = min((int) $request->input('per_page', 15), 50);
        $appointments = $query->paginate($perPage);

        return AppointmentListResource::collection($appointments);
    }

    /**
     * Detalle completo de una cita del usuario.
     *
     * GET /api/v1/my/appointments/{id}
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $appointment = Appointment::withoutGlobalScopes()
            ->with(['business', 'service', 'employee', 'location'])
            ->where('user_id', $request->user()->id)
            ->findOrFail($id);

        return response()->json([
            'data' => new AppointmentDetailResource($appointment),
        ]);
    }

    /**
     * Cancela una cita del usuario.
     *
     * PATCH /api/v1/my/appointments/{id}/cancel
     */
    public function cancel(Request $request, int $id): JsonResponse
    {
        $appointment = Appointment::withoutGlobalScopes()
            ->where('user_id', $request->user()->id)
            ->findOrFail($id);

        $request->validate([
            'motivo_cancelacion' => ['nullable', 'string', 'max:500'],
        ]);

        if (! in_array($appointment->estado, [Appointment::ESTADO_PENDING, Appointment::ESTADO_CONFIRMED], true)) {
            return response()->json([
                'message' => 'Solo se pueden cancelar citas pendientes o confirmadas.',
                'code' => 'INVALID_STATE_FOR_CANCEL',
            ], 422);
        }

        if ($appointment->fecha_hora_inicio && $appointment->fecha_hora_inicio->lt(now()->addHour())) {
            return response()->json([
                'message' => 'No puedes cancelar una cita con menos de 1 hora de antelaci\u00f3n. Contacta directamente al negocio.',
                'code' => 'TOO_LATE_TO_CANCEL',
            ], 422);
        }

        try {
            $updated = $this->appointmentService->cancelAppointment(
                $appointment->fresh(),
                $request->user()->id,
                $request->input('motivo_cancelacion')
            );

            return response()->json([
                'message' => 'Cita cancelada exitosamente.',
                'data' => new AppointmentDetailResource($updated->load(['business', 'service', 'employee', 'location'])),
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'code' => 'INVALID_STATE_TRANSITION',
            ], 422);
        }
    }

    /**
     * Reagenda una cita del usuario a un nuevo horario.
     *
     * PATCH /api/v1/my/appointments/{id}/reschedule
     */
    public function reschedule(RescheduleAppointmentRequest $request, int $id): JsonResponse
    {
        $appointment = Appointment::withoutGlobalScopes()
            ->where('user_id', $request->user()->id)
            ->findOrFail($id);

        if (! in_array($appointment->estado, [Appointment::ESTADO_PENDING, Appointment::ESTADO_CONFIRMED], true)) {
            return response()->json([
                'message' => 'Solo se pueden reagendar citas pendientes o confirmadas.',
                'code' => 'INVALID_STATE_FOR_RESCHEDULE',
            ], 422);
        }

        if ($appointment->fecha_hora_inicio && $appointment->fecha_hora_inicio->lt(now()->addHours(2))) {
            return response()->json([
                'message' => 'No puedes reagendar una cita con menos de 2 horas de antelaci\u00f3n.',
                'code' => 'TOO_LATE_TO_RESCHEDULE',
            ], 422);
        }

        try {
            $updated = $this->rescheduleService->reschedule($appointment, [
                'employee_id' => $request->integer('employee_id'),
                'fecha_hora_inicio' => Carbon::parse($request->input('fecha_hora_inicio')),
                'notas_cliente' => $request->input('notas_cliente'),
            ], $request->user()->id);

            return response()->json([
                'message' => 'Cita reagendada exitosamente.',
                'data' => new AppointmentDetailResource($updated->load(['business', 'service', 'employee', 'location'])),
            ]);
        } catch (\App\Exceptions\SlotNotAvailableException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'code' => 'SLOT_NOT_AVAILABLE',
            ], 409);
        }
    }

    /**
     * Exporta las citas del usuario en formato iCal (.ics) RFC 5545.
     *
     * GET /api/v1/my/appointments/export.ics
     */
    public function exportIcal(Request $request): Response
    {
        $user = $request->user();
        $appointments = Appointment::withoutGlobalScopes()
            ->with(['business', 'service', 'employee', 'location'])
            ->where('user_id', $user->id)
            ->whereNotIn('estado', [Appointment::ESTADO_CANCELLED])
            ->where('fecha_hora_inicio', '>=', now()->subDays(7))
            ->orderBy('fecha_hora_inicio', 'asc')
            ->get();

        $ical = $this->buildIcal($user, $appointments);

        return response($ical, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="agendaya-mis-citas.ics"',
        ]);
    }

    private function buildIcal($user, $appointments): string
    {
        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//AgendaYa//Mis Citas//ES',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'X-WR-CALNAME:Mis Citas - AgendaYa',
        ];

        $dtstamp = now()->format('Ymd\THis\Z');

        foreach ($appointments as $appointment) {
            $start = $appointment->fecha_hora_inicio?->utc();
            $end = $appointment->fecha_hora_fin?->utc();

            if (! $start || ! $end) {
                continue;
            }

            $serviceName = $appointment->service?->nombre ?? 'Cita';
            $businessName = $appointment->business?->nombre ?? '';
            $employeeName = $appointment->employee?->nombre ?? '';
            $location = $appointment->location;

            $descriptionParts = ["Reservado en {$businessName}."];
            if ($employeeName) {
                $descriptionParts[] = "Atendido por: {$employeeName}.";
            }
            if ($appointment->codigo_confirmacion) {
                $descriptionParts[] = "C\u00f3digo: {$appointment->codigo_confirmacion}.";
            }

            $description = implode(' ', $descriptionParts);
            $locationText = $location
                ? "{$location->nombre}, {$location->direccion}, {$location->ciudad}"
                : $businessName;

            $lines[] = 'BEGIN:VEVENT';
            $lines[] = 'UID:' . $appointment->id . '@agendaya.mx';
            $lines[] = 'DTSTAMP:' . $dtstamp;
            $lines[] = 'DTSTART:' . $start->format('Ymd\THis\Z');
            $lines[] = 'DTEND:' . $end->format('Ymd\THis\Z');
            $lines[] = 'SUMMARY:' . $this->escapeIcal("{$serviceName} - {$businessName}");
            $lines[] = 'DESCRIPTION:' . $this->escapeIcal($description);
            $lines[] = 'LOCATION:' . $this->escapeIcal($locationText);
            $lines[] = 'STATUS:' . ($appointment->estado === Appointment::ESTADO_CONFIRMED ? 'CONFIRMED' : 'TENTATIVE');
            $lines[] = 'END:VEVENT';
        }

        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", $lines) . "\r\n";
    }

    private function escapeIcal(string $text): string
    {
        $escaped = str_replace(
            ['\\', ',', ';', "\n", "\r"],
            ['\\\\', '\\,', '\\;', '\\n', ''],
            $text
        );

        return mb_substr($escaped, 0, 75);
    }
}

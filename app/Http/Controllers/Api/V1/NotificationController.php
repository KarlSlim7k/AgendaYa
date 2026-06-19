<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Business;
use App\Models\NotificationLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class NotificationController extends Controller
{
    /**
     * Lista las notificaciones del usuario autenticado.
     *
     * GET /api/v1/my/notifications
     * Query:
     *  - filter: all | unread | read (default: all)
     *  - tipo: email | web_push | whatsapp | sms (opcional)
     *  - per_page: int (default: 15)
     */
    public function index(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        $query = NotificationLog::query()
            ->forUser($userId)
            ->with(['business:id,nombre,slug,logo_url', 'appointment:id,fecha_hora_inicio,estado']);

        $filter = $request->input('filter', 'all');
        match ($filter) {
            'unread' => $query->unread(),
            'read' => $query->read(),
            default => null,
        };

        if ($request->filled('tipo')) {
            $query->ofType($request->tipo);
        }

        $perPage = min((int) $request->input('per_page', 15), 50);
        $logs = $query->orderByDesc('created_at')->paginate($perPage);

        return response()->json([
            'data' => $logs->getCollection()->map(fn(NotificationLog $log) => $this->transform($log))->values(),
            'meta' => [
                'current_page' => $logs->currentPage(),
                'per_page' => $logs->perPage(),
                'total' => $logs->total(),
                'last_page' => $logs->lastPage(),
            ],
        ]);
    }

    /**
     * GET /api/v1/my/notifications/unread-count
     */
    public function unreadCount(Request $request): JsonResponse
    {
        $count = NotificationLog::query()
            ->forUser($request->user()->id)
            ->unread()
            ->count();

        return response()->json([
            'data' => [
                'unread' => $count,
            ],
        ]);
    }

    /**
     * GET /api/v1/my/notifications/recent
     * \u00datiles para el dropdown del header (no paginadas).
     */
    public function recent(Request $request): JsonResponse
    {
        $logs = NotificationLog::query()
            ->forUser($request->user()->id)
            ->with(['business:id,nombre,slug'])
            ->orderByDesc('created_at')
            ->limit((int) $request->input('limit', 5))
            ->get();

        return response()->json([
            'data' => $logs->map(fn(NotificationLog $log) => $this->transform($log))->values(),
            'meta' => [
                'unread_count' => NotificationLog::query()
                    ->forUser($request->user()->id)
                    ->unread()
                    ->count(),
            ],
        ]);
    }

    /**
     * PATCH /api/v1/my/notifications/{id}/read
     */
    public function markAsRead(Request $request, int $id): JsonResponse
    {
        $log = NotificationLog::query()
            ->forUser($request->user()->id)
            ->findOrFail($id);

        $log->markAsRead();

        return response()->json([
            'data' => [
                'id' => $log->id,
                'leida_en' => $log->leida_en?->toIso8601String(),
            ],
        ]);
    }

    /**
     * PATCH /api/v1/my/notifications/mark-all-read
     */
    public function markAllRead(Request $request): JsonResponse
    {
        $updated = NotificationLog::query()
            ->forUser($request->user()->id)
            ->unread()
            ->update(['leida_en' => now()]);

        return response()->json([
            'data' => [
                'marked' => $updated,
            ],
        ]);
    }

    /**
     * GET /api/v1/my/notifications/preferences
     */
    public function getPreferences(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $request->user()->notificationPreferences(),
        ]);
    }

    /**
     * PATCH /api/v1/my/notifications/preferences
     */
    public function updatePreferences(Request $request): JsonResponse
    {
        $allowed = array_keys(\App\Models\User::DEFAULT_NOTIFICATION_PREFERENCES);

        $validated = $request->validate([
            'preferences' => ['required', 'array'],
            'preferences.*' => ['boolean'],
        ]);

        $cleaned = [];
        foreach ($allowed as $key) {
            $cleaned[$key] = (bool) ($validated['preferences'][$key] ?? false);
        }

        $user = $request->user();
        $user->notification_preferences = $cleaned;
        $user->save();

        return response()->json([
            'data' => $user->notificationPreferences(),
        ]);
    }

    private function transform(NotificationLog $log): array
    {
        return [
            'id' => $log->id,
            'tipo' => $log->tipo,
            'evento' => $log->evento,
            'icon' => $log->icon,
            'color' => $log->color,
            'titulo' => $this->eventTitle($log),
            'mensaje' => $this->eventMessage($log),
            'created_at' => $log->created_at->toIso8601String(),
            'created_at_human' => $log->created_at->diffForHumans(),
            'leida_en' => $log->leida_en?->toIso8601String(),
            'is_unread' => $log->isUnread(),
            'business' => $log->business ? [
                'id' => $log->business->id,
                'nombre' => $log->business->nombre,
                'slug' => $log->business->slug,
                'logo_url' => $log->business->logo_url,
            ] : null,
            'appointment' => $log->appointment ? [
                'id' => $log->appointment->id,
                'codigo_confirmacion' => $log->appointment->codigo_confirmacion,
                'fecha_hora_inicio' => $log->appointment->fecha_hora_inicio?->toIso8601String(),
                'estado' => $log->appointment->estado,
            ] : null,
            'link' => $this->eventLink($log),
        ];
    }

    private function eventTitle(NotificationLog $log): string
    {
        $businessName = $log->business?->nombre ?? 'el negocio';
        return match ($log->evento) {
            NotificationLog::EVENTO_CONFIRMACION => 'Cita confirmada',
            NotificationLog::EVENTO_CANCELACION => 'Cita cancelada',
            NotificationLog::EVENTO_REPROGRAMACION => 'Cita reagendada',
            NotificationLog::EVENTO_RECORDATORIO_24H => 'Recordatorio: ma\u00f1ana tienes cita',
            NotificationLog::EVENTO_RECORDATORIO_1H => 'Recordatorio: en 1 hora tienes cita',
            default => 'Notificaci\u00f3n',
        };
    }

    private function eventMessage(NotificationLog $log): string
    {
        $businessName = $log->business?->nombre ?? 'el negocio';
        $appointmentDate = $log->appointment?->fecha_hora_inicio?->format('d/m/Y H:i');
        return match ($log->evento) {
            NotificationLog::EVENTO_CONFIRMACION => "Tu cita en {$businessName} fue confirmada" . ($appointmentDate ? " para el {$appointmentDate}" : '') . '.',
            NotificationLog::EVENTO_CANCELACION => "Tu cita en {$businessName} fue cancelada.",
            NotificationLog::EVENTO_REPROGRAMACION => "Tu cita en {$businessName} fue reagendada" . ($appointmentDate ? " para el {$appointmentDate}" : '') . '.',
            NotificationLog::EVENTO_RECORDATORIO_24H => "No olvides tu cita en {$businessName}" . ($appointmentDate ? " ma\u00f1ana a las {$log->appointment->fecha_hora_inicio->format('H:i')}" : '') . '.',
            NotificationLog::EVENTO_RECORDATORIO_1H => "Tu cita en {$businessName} es en 1 hora" . ($appointmentDate ? " ({$log->appointment->fecha_hora_inicio->format('H:i')})" : '') . '.',
            default => 'Tienes una nueva notificaci\u00f3n.',
        };
    }

    private function eventLink(NotificationLog $log): ?string
    {
        if (! $log->appointment) {
            return null;
        }
        return url('/mis-citas?cita=' . $log->appointment_id);
    }
}

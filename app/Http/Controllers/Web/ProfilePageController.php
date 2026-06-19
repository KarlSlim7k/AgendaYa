<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Renderiza la p\u00e1gina /mi-cuenta para USUARIO_FINAL.
 *
 * Re\u00fane datos del usuario, estad\u00edsticas de citas y estado de verificaci\u00f3n
 * para que la vista blade dedicada los muestre con el dark theme del proyecto.
 */
class ProfilePageController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();

        $stats = [
            'proximas' => Appointment::withoutGlobalScopes()
                ->where('user_id', $user->id)
                ->whereIn('estado', [Appointment::ESTADO_PENDING, Appointment::ESTADO_CONFIRMED])
                ->where('fecha_hora_inicio', '>=', now())
                ->count(),
            'completadas' => Appointment::withoutGlobalScopes()
                ->where('user_id', $user->id)
                ->where('estado', Appointment::ESTADO_COMPLETED)
                ->count(),
            'canceladas' => Appointment::withoutGlobalScopes()
                ->where('user_id', $user->id)
                ->where('estado', Appointment::ESTADO_CANCELLED)
                ->count(),
            'total' => Appointment::withoutGlobalScopes()
                ->where('user_id', $user->id)
                ->count(),
        ];

        return view('profile.client', [
            'user' => $user,
            'stats' => $stats,
            'emailVerified' => $user->hasVerifiedEmail(),
            'memberSince' => $user->created_at,
        ]);
    }
}

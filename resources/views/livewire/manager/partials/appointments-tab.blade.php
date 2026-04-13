@php
    $statusClasses = [
        'pending'   => 'bg-amber-500/15 text-amber-200 ring-1 ring-amber-500/30',
        'confirmed' => 'bg-blue-500/15 text-blue-200 ring-1 ring-blue-500/30',
        'completed' => 'bg-emerald-500/15 text-emerald-200 ring-1 ring-emerald-500/30',
        'cancelled' => 'bg-rose-500/15 text-rose-200 ring-1 ring-rose-500/30',
        'no_show'   => 'bg-slate-500/15 text-slate-300 ring-1 ring-slate-500/30',
    ];
    $statusLabels = [
        'pending'   => 'Pendiente',
        'confirmed' => 'Confirmada',
        'completed' => 'Completada',
        'cancelled' => 'Cancelada',
        'no_show'   => 'No Show',
    ];
    $appointments = $reportData ?? [];
@endphp

@if(!empty($appointments))
    <div class="flex items-center gap-2 rounded-xl border border-emerald-500/20 bg-emerald-500/10 px-4 py-3 mb-4">
        <svg class="h-4 w-4 shrink-0 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        <span class="text-sm text-emerald-300">
            Se encontraron <span class="font-bold">{{ count($appointments) }}</span> citas
        </span>
    </div>
@endif

<div class="overflow-x-auto">
    <table class="min-w-full">
        <thead>
            <tr class="border-b border-slate-800">
                <th class="px-6 py-3 text-left text-[10px] font-bold uppercase tracking-widest text-slate-500">Fecha/Hora</th>
                <th class="px-6 py-3 text-left text-[10px] font-bold uppercase tracking-widest text-slate-500">Cliente</th>
                <th class="px-6 py-3 text-left text-[10px] font-bold uppercase tracking-widest text-slate-500">Servicio</th>
                <th class="px-6 py-3 text-left text-[10px] font-bold uppercase tracking-widest text-slate-500">Empleado</th>
                <th class="px-6 py-3 text-left text-[10px] font-bold uppercase tracking-widest text-slate-500">Estado</th>
                <th class="px-6 py-3 text-left text-[10px] font-bold uppercase tracking-widest text-slate-500">Precio</th>
            </tr>
        </thead>
        <tbody>
            @forelse($appointments as $appointment)
                <tr class="border-b border-slate-800/60 transition hover:bg-slate-800/30">
                    <td class="px-6 py-4">
                        <p class="text-sm text-white">{{ $appointment['fecha_hora_inicio'] ?? '' }}</p>
                    </td>
                    <td class="px-6 py-4">
                        <p class="text-sm font-semibold text-white">{{ $appointment['user']['nombre'] ?? ($appointment['user']['name'] ?? 'N/A') }}</p>
                        <p class="text-xs text-slate-500">{{ $appointment['user']['email'] ?? '' }}</p>
                    </td>
                    <td class="px-6 py-4 text-sm text-slate-300">{{ $appointment['service']['nombre'] ?? 'N/A' }}</td>
                    <td class="px-6 py-4 text-sm text-slate-300">{{ $appointment['employee']['nombre'] ?? 'N/A' }}</td>
                    <td class="px-6 py-4">
                        <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold {{ $statusClasses[$appointment['estado'] ?? ''] ?? '' }}">
                            {{ $statusLabels[$appointment['estado'] ?? ''] ?? ($appointment['estado'] ?? '') }}
                        </span>
                    </td>
                    <td class="px-6 py-4 text-sm font-semibold text-emerald-400">${{ number_format($appointment['service']['precio'] ?? 0, 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-6 py-14 text-center">
                        <div class="flex flex-col items-center">
                            <div class="rounded-full bg-slate-800/60 p-5">
                                <svg class="h-10 w-10 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                            </div>
                            <p class="mt-4 text-sm font-semibold text-slate-300">No se encontraron citas</p>
                            <p class="mt-1 text-xs text-slate-500">Prueba con diferentes filtros</p>
                        </div>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@php
    $statusClasses = [
        'cancelled' => 'bg-rose-500/15 text-rose-200 ring-1 ring-rose-500/30',
        'no_show'   => 'bg-slate-500/15 text-slate-300 ring-1 ring-slate-500/30',
    ];
    $statusLabels = [
        'cancelled' => 'Cancelada',
        'no_show'   => 'No Show',
    ];
@endphp

@if(!empty($reportData['detalles']))
    <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-3">
        <div class="rounded-xl border border-slate-800 bg-slate-900/60 p-4">
            <p class="text-xs font-bold uppercase tracking-widest text-slate-500">Total Cancelaciones</p>
            <p class="mt-1 text-2xl font-bold text-rose-400">{{ $reportData['total'] ?? 0 }}</p>
        </div>
        <div class="rounded-xl border border-slate-800 bg-slate-900/60 p-4">
            <p class="text-xs font-bold uppercase tracking-widest text-slate-500">Canceladas</p>
            <p class="mt-1 text-2xl font-bold text-rose-300">{{ $reportData['por_tipo']['cancelled'] ?? 0 }}</p>
        </div>
        <div class="rounded-xl border border-slate-800 bg-slate-900/60 p-4">
            <p class="text-xs font-bold uppercase tracking-widest text-slate-500">No Show</p>
            <p class="mt-1 text-2xl font-bold text-slate-300">{{ $reportData['por_tipo']['no_show'] ?? 0 }}</p>
        </div>
    </div>

    @if(!empty($reportData['por_motivo']))
        <h3 class="mb-3 text-sm font-bold text-white">Resumen por Motivo</h3>
        <div class="overflow-x-auto mb-6">
            <table class="min-w-full">
                <thead>
                    <tr class="border-b border-slate-800">
                        <th class="px-6 py-3 text-left text-[10px] font-bold uppercase tracking-widest text-slate-500">Motivo</th>
                        <th class="px-6 py-3 text-right text-[10px] font-bold uppercase tracking-widest text-slate-500">Cantidad</th>
                        <th class="px-6 py-3 text-right text-[10px] font-bold uppercase tracking-widest text-slate-500">Canceladas</th>
                        <th class="px-6 py-3 text-right text-[10px] font-bold uppercase tracking-widest text-slate-500">No Show</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($reportData['por_motivo'] as $row)
                        <tr class="border-b border-slate-800/60 transition hover:bg-slate-800/30">
                            <td class="px-6 py-3 text-sm text-white">{{ $row['motivo'] }}</td>
                            <td class="px-6 py-3 text-sm text-right text-slate-300">{{ $row['cantidad'] }}</td>
                            <td class="px-6 py-3 text-sm text-right text-rose-300">{{ $row['canceladas'] }}</td>
                            <td class="px-6 py-3 text-sm text-right text-slate-400">{{ $row['no_show'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <h3 class="mb-3 text-sm font-bold text-white">Detalle de Cancelaciones</h3>
    <div class="overflow-x-auto">
        <table class="min-w-full">
            <thead>
                <tr class="border-b border-slate-800">
                    <th class="px-6 py-3 text-left text-[10px] font-bold uppercase tracking-widest text-slate-500">Fecha</th>
                    <th class="px-6 py-3 text-left text-[10px] font-bold uppercase tracking-widest text-slate-500">Cliente</th>
                    <th class="px-6 py-3 text-left text-[10px] font-bold uppercase tracking-widest text-slate-500">Servicio</th>
                    <th class="px-6 py-3 text-left text-[10px] font-bold uppercase tracking-widest text-slate-500">Empleado</th>
                    <th class="px-6 py-3 text-left text-[10px] font-bold uppercase tracking-widest text-slate-500">Estado</th>
                    <th class="px-6 py-3 text-left text-[10px] font-bold uppercase tracking-widest text-slate-500">Motivo</th>
                </tr>
            </thead>
            <tbody>
                @foreach($reportData['detalles'] as $row)
                    <tr class="border-b border-slate-800/60 transition hover:bg-slate-800/30">
                        <td class="px-6 py-4 text-sm text-white">{{ $row['fecha'] }}</td>
                        <td class="px-6 py-4 text-sm text-slate-300">{{ $row['cliente'] }}</td>
                        <td class="px-6 py-4 text-sm text-slate-300">{{ $row['servicio'] }}</td>
                        <td class="px-6 py-4 text-sm text-slate-300">{{ $row['empleado'] }}</td>
                        <td class="px-6 py-4">
                            <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold {{ $statusClasses[$row['estado']] ?? '' }}">
                                {{ $statusLabels[$row['estado']] ?? $row['estado'] }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-sm text-slate-400">{{ $row['motivo'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@else
    <div class="flex flex-col items-center py-14">
        <div class="rounded-full bg-slate-800/60 p-5">
            <svg class="h-10 w-10 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
        </div>
        <p class="mt-4 text-sm font-semibold text-slate-300">No se encontraron cancelaciones</p>
        <p class="mt-1 text-xs text-slate-500">Las cancelaciones y no shows aparecerán aquí</p>
    </div>
@endif
@if(!empty($reportData['por_servicio']) || !empty($reportData['por_empleado']))
    @php
        $totalIngresos = collect($reportData['por_servicio'] ?? [])->sum('ingreso_total');
        $totalCitas = collect($reportData['por_servicio'] ?? [])->sum('cantidad');
    @endphp

    <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-3">
        <div class="rounded-xl border border-slate-800 bg-slate-900/60 p-4">
            <p class="text-xs font-bold uppercase tracking-widest text-slate-500">Ingresos Totales</p>
            <p class="mt-1 text-2xl font-bold text-emerald-400">${{ number_format($totalIngresos, 2) }}</p>
        </div>
        <div class="rounded-xl border border-slate-800 bg-slate-900/60 p-4">
            <p class="text-xs font-bold uppercase tracking-widest text-slate-500">Citas Completadas</p>
            <p class="mt-1 text-2xl font-bold text-white">{{ $totalCitas }}</p>
        </div>
        <div class="rounded-xl border border-slate-800 bg-slate-900/60 p-4">
            <p class="text-xs font-bold uppercase tracking-widest text-slate-500">Ticket Promedio</p>
            <p class="mt-1 text-2xl font-bold text-white">${{ $totalCitas > 0 ? number_format($totalIngresos / $totalCitas, 2) : '0.00' }}</p>
        </div>
    </div>

    <h3 class="mb-3 text-sm font-bold text-white">Ingresos por Servicio</h3>
    <div class="overflow-x-auto mb-6">
        <table class="min-w-full">
            <thead>
                <tr class="border-b border-slate-800">
                    <th class="px-6 py-3 text-left text-[10px] font-bold uppercase tracking-widest text-slate-500">Servicio</th>
                    <th class="px-6 py-3 text-right text-[10px] font-bold uppercase tracking-widest text-slate-500">Cantidad</th>
                    <th class="px-6 py-3 text-right text-[10px] font-bold uppercase tracking-widest text-slate-500">Ingreso Total</th>
                    <th class="px-6 py-3 text-right text-[10px] font-bold uppercase tracking-widest text-slate-500">Ticket Promedio</th>
                </tr>
            </thead>
            <tbody>
                @foreach($reportData['por_servicio'] ?? [] as $row)
                    <tr class="border-b border-slate-800/60 transition hover:bg-slate-800/30">
                        <td class="px-6 py-3 text-sm text-white">{{ $row['nombre'] }}</td>
                        <td class="px-6 py-3 text-sm text-right text-slate-300">{{ $row['cantidad'] }}</td>
                        <td class="px-6 py-3 text-sm text-right font-semibold text-emerald-400">${{ number_format($row['ingreso_total'], 2) }}</td>
                        <td class="px-6 py-3 text-sm text-right text-slate-300">${{ number_format($row['ticket_promedio'], 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if(!empty($reportData['por_empleado']))
        <h3 class="mb-3 text-sm font-bold text-white">Ingresos por Empleado</h3>
        <div class="overflow-x-auto">
            <table class="min-w-full">
                <thead>
                    <tr class="border-b border-slate-800">
                        <th class="px-6 py-3 text-left text-[10px] font-bold uppercase tracking-widest text-slate-500">Empleado</th>
                        <th class="px-6 py-3 text-right text-[10px] font-bold uppercase tracking-widest text-slate-500">Cantidad</th>
                        <th class="px-6 py-3 text-right text-[10px] font-bold uppercase tracking-widest text-slate-500">Ingreso Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($reportData['por_empleado'] ?? [] as $row)
                        <tr class="border-b border-slate-800/60 transition hover:bg-slate-800/30">
                            <td class="px-6 py-3 text-sm text-white">{{ $row['nombre'] }}</td>
                            <td class="px-6 py-3 text-sm text-right text-slate-300">{{ $row['cantidad'] }}</td>
                            <td class="px-6 py-3 text-sm text-right font-semibold text-emerald-400">${{ number_format($row['ingreso_total'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@else
    <div class="flex flex-col items-center py-14">
        <div class="rounded-full bg-slate-800/60 p-5">
            <svg class="h-10 w-10 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.403 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.403-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
        </div>
        <p class="mt-4 text-sm font-semibold text-slate-300">No se encontraron datos de ingresos</p>
        <p class="mt-1 text-xs text-slate-500">Prueba con un rango de fechas diferente</p>
    </div>
@endif
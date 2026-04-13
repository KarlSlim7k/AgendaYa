@if(!empty($reportData))
    <div class="overflow-x-auto">
        <table class="min-w-full">
            <thead>
                <tr class="border-b border-slate-800">
                    <th class="px-6 py-3 text-left text-[10px] font-bold uppercase tracking-widest text-slate-500">Empleado</th>
                    <th class="px-6 py-3 text-right text-[10px] font-bold uppercase tracking-widest text-slate-500">Citas Total</th>
                    <th class="px-6 py-3 text-right text-[10px] font-bold uppercase tracking-widest text-slate-500">Completadas</th>
                    <th class="px-6 py-3 text-right text-[10px] font-bold uppercase tracking-widest text-slate-500">Canceladas</th>
                    <th class="px-6 py-3 text-right text-[10px] font-bold uppercase tracking-widest text-slate-500">No Show</th>
                    <th class="px-6 py-3 text-right text-[10px] font-bold uppercase tracking-widest text-slate-500">Ingresos</th>
                    <th class="px-6 py-3 text-right text-[10px] font-bold uppercase tracking-widest text-slate-500">Productividad</th>
                </tr>
            </thead>
            <tbody>
                @foreach($reportData as $row)
                    <tr class="border-b border-slate-800/60 transition hover:bg-slate-800/30">
                        <td class="px-6 py-4 text-sm font-semibold text-white">{{ $row['nombre'] }}</td>
                        <td class="px-6 py-4 text-sm text-right text-slate-300">{{ $row['citas_total'] }}</td>
                        <td class="px-6 py-4 text-sm text-right">
                            <span class="text-emerald-400 font-semibold">{{ $row['completadas'] }}</span>
                        </td>
                        <td class="px-6 py-4 text-sm text-right text-rose-300">{{ $row['canceladas'] }}</td>
                        <td class="px-6 py-4 text-sm text-right text-slate-400">{{ $row['no_show'] }}</td>
                        <td class="px-6 py-4 text-sm text-right font-semibold text-emerald-400">${{ number_format($row['ingresos'], 2) }}</td>
                        <td class="px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <div class="h-1.5 w-16 rounded-full bg-slate-800 overflow-hidden">
                                    <div class="h-full rounded-full bg-emerald-500" style="width: {{ min($row['productividad'], 100) }}%"></div>
                                </div>
                                <span class="text-sm font-semibold @if($row['productividad'] >= 70) text-emerald-400 @elseif($row['productividad'] >= 50) text-amber-400 @else text-rose-400 @endif">{{ $row['productividad'] }}%</span>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@else
    <div class="flex flex-col items-center py-14">
        <div class="rounded-full bg-slate-800/60 p-5">
            <svg class="h-10 w-10 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M10 2a4 4 0 1 0 0 8 4 4 0 0 0 0-8zM4 14a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v2a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1v-2z"/>
            </svg>
        </div>
        <p class="mt-4 text-sm font-semibold text-slate-300">No se encontraron datos de empleados</p>
        <p class="mt-1 text-xs text-slate-500">Prueba con un rango de fechas diferente</p>
    </div>
@endif
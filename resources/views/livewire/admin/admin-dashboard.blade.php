<div class="space-y-6">
    @if(session('message'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)"
             class="rounded-xl border border-emerald-500/20 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300">
            {{ session('message') }}
        </div>
    @endif

    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-lg font-bold text-white">Panel de Administración</h2>
            <p class="text-sm text-slate-400">Métricas generales del negocio</p>
        </div>
        <div class="flex gap-1.5 rounded-xl border border-slate-800 bg-slate-950/60 p-1.5">
            @foreach(['today' => 'Hoy', 'week' => 'Semana', 'month' => 'Mes', 'year' => 'Año'] as $key => $label)
                <button wire:click="$set('selectedPeriod', '{{ $key }}')"
                        class="rounded-lg px-4 py-1.5 text-sm font-medium transition-all duration-200 {{ $selectedPeriod === $key ? 'bg-emerald-600 text-white shadow-lg shadow-emerald-600/25' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                    {{ $label }}
                </button>
            @endforeach
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        {{-- Total Citas --}}
        <div class="group relative overflow-hidden rounded-xl border border-slate-800 bg-gradient-to-br from-slate-900 to-slate-950 p-6 transition hover:border-indigo-500/40">
            <div class="relative flex items-start justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-widest text-slate-500">Total Citas</p>
                    <p class="mt-2 text-4xl font-extrabold tracking-tight text-white">{{ $kpis['total_appointments'] ?? 0 }}</p>
                </div>
                <div class="rounded-xl bg-indigo-500/15 p-3 ring-1 ring-indigo-500/30">
                    <svg class="h-6 w-6 text-indigo-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                </div>
            </div>
        </div>

        {{-- Ingresos --}}
        <div class="group relative overflow-hidden rounded-xl border border-slate-800 bg-gradient-to-br from-slate-900 to-slate-950 p-6 transition hover:border-emerald-500/40">
            <div class="relative flex items-start justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-widest text-slate-500">Ingresos</p>
                    <p class="mt-2 text-4xl font-extrabold tracking-tight text-emerald-300">${{ number_format($kpis['revenue'] ?? 0, 0) }}</p>
                </div>
                <div class="rounded-xl bg-emerald-500/15 p-3 ring-1 ring-emerald-500/30">
                    <svg class="h-6 w-6 text-emerald-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
        </div>

        {{-- Ocupación --}}
        <div class="group relative overflow-hidden rounded-xl border border-slate-800 bg-gradient-to-br from-slate-900 to-slate-950 p-6 transition hover:border-cyan-500/40">
            <div class="relative flex items-start justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-widest text-slate-500">Ocupación</p>
                    <p class="mt-2 text-4xl font-extrabold tracking-tight text-cyan-300">{{ $kpis['occupancy_rate'] ?? 0 }}%</p>
                </div>
                <div class="rounded-xl bg-cyan-500/15 p-3 ring-1 ring-cyan-500/30">
                    <svg class="h-6 w-6 text-cyan-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                    </svg>
                </div>
            </div>
        </div>

        {{-- Clientes Únicos --}}
        <div class="group relative overflow-hidden rounded-xl border border-slate-800 bg-gradient-to-br from-slate-900 to-slate-950 p-6 transition hover:border-violet-500/40">
            <div class="relative flex items-start justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-widest text-slate-500">Clientes</p>
                    <p class="mt-2 text-4xl font-extrabold tracking-tight text-violet-300">{{ $kpis['unique_clients'] ?? 0 }}</p>
                </div>
                <div class="rounded-xl bg-violet-500/15 p-3 ring-1 ring-violet-500/30">
                    <svg class="h-6 w-6 text-violet-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                </div>
            </div>
        </div>
    </div>

    {{-- Status breakdown + Top services + Employee perf --}}
    <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
        {{-- Status breakdown --}}
        <div class="rounded-xl border border-slate-800 bg-slate-900/60 p-6">
            <h3 class="mb-5 text-sm font-semibold uppercase tracking-widest text-slate-400">Estado de Citas</h3>
            @php
                $statusColors = [
                    'pending'   => ['bg' => 'bg-amber-500/15', 'text' => 'text-amber-200', 'dot' => 'bg-amber-400', 'bar' => 'bg-amber-400', 'label' => 'Pendientes'],
                    'confirmed' => ['bg' => 'bg-blue-500/15', 'text' => 'text-blue-200', 'dot' => 'bg-blue-400', 'bar' => 'bg-blue-400', 'label' => 'Confirmadas'],
                    'completed' => ['bg' => 'bg-emerald-500/15','text' => 'text-emerald-200','dot' => 'bg-emerald-400','bar' => 'bg-emerald-400','label' => 'Completadas'],
                    'cancelled' => ['bg' => 'bg-rose-500/15','text' => 'text-rose-200','dot' => 'bg-rose-400','bar' => 'bg-rose-400','label' => 'Canceladas'],
                    'no_show'   => ['bg' => 'bg-orange-500/15','text' => 'text-orange-200','dot' => 'bg-orange-400','bar' => 'bg-orange-400','label' => 'No Show'],
                ];
                $totalStatus = array_sum($appointmentsByStatus) ?: 1;
            @endphp
            <div class="space-y-4">
                @foreach($appointmentsByStatus as $status => $count)
                    @php
                        $c = $statusColors[$status] ?? ['bg' => 'bg-slate-600/20', 'text' => 'text-slate-300', 'dot' => 'bg-slate-400', 'bar' => 'bg-slate-500', 'label' => $status];
                        $pct = round(($count / $totalStatus) * 100);
                    @endphp
                    <div>
                        <div class="mb-1.5 flex items-center justify-between text-sm">
                            <div class="flex items-center gap-2">
                                <span class="h-2 w-2 rounded-full {{ $c['dot'] }}"></span>
                                <span class="text-slate-300">{{ $c['label'] }}</span>
                            </div>
                            <span class="font-bold text-white">{{ $count }}</span>
                        </div>
                        <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-800">
                            <div class="h-1.5 rounded-full {{ $c['bar'] }} transition-all duration-500" style="width: {{ $pct }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Top Services --}}
        <div class="rounded-xl border border-slate-800 bg-slate-900/60 p-6">
            <h3 class="mb-5 text-sm font-semibold uppercase tracking-widest text-slate-400">Servicios Más Solicitados</h3>
            @if(count($topServices) > 0)
                @php $maxVal = array_column($topServices, 'cantidad'); $maxService = count($maxVal) > 0 ? max($maxVal) : 1; @endphp
                <div class="space-y-4">
                    @foreach($topServices as $i => $service)
                        <div>
                            <div class="mb-1.5 flex items-center justify-between text-sm">
                                <div class="flex items-center gap-2">
                                    <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-emerald-500/20 text-[10px] font-bold text-emerald-300">{{ $i + 1 }}</span>
                                    <span class="text-slate-300">{{ $service['nombre'] }}</span>
                                </div>
                                <span class="font-bold text-white">{{ $service['cantidad'] ?? $service['total'] }}</span>
                            </div>
                            <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-800">
                                <div class="h-1.5 rounded-full bg-gradient-to-r from-emerald-600 to-emerald-400 transition-all duration-500"
                                     style="width: {{ (($service['cantidad'] ?? $service['total']) / $maxService) * 100 }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-sm text-slate-500">Sin datos disponibles</p>
            @endif
        </div>

        {{-- Employee Performance --}}
        <div class="rounded-xl border border-slate-800 bg-slate-900/60 p-6">
            <h3 class="mb-5 text-sm font-semibold uppercase tracking-widest text-slate-400">Rendimiento por Empleado</h3>
            @if(count($employeePerformance) > 0)
                @php $maxEmp = max(array_column($employeePerformance, 'completadas')); $maxEmp = $maxEmp ?: 1; @endphp
                <div class="space-y-4">
                    @foreach($employeePerformance as $emp)
                        <div>
                            <div class="mb-1.5 flex items-center justify-between text-sm">
                                <div class="flex items-center gap-2">
                                    <div class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-blue-500/20 text-[10px] font-bold text-blue-300">
                                        {{ strtoupper(substr($emp['nombre'] ?? '', 0, 1)) }}
                                    </div>
                                    <span class="text-slate-300">{{ $emp['nombre'] ?? 'Unknown' }}</span>
                                </div>
                                <span class="font-bold text-white">{{ $emp['completadas'] }}</span>
                            </div>
                            <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-800">
                                <div class="h-1.5 rounded-full bg-gradient-to-r from-blue-600 to-blue-400 transition-all duration-500"
                                     style="width: {{ $maxEmp > 0 ? ($emp['completadas'] / $maxEmp) * 100 : 0 }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-sm text-slate-500">Sin datos disponibles</p>
            @endif
        </div>
    </div>

    {{-- Resumen por sucursal --}}
    <div class="rounded-xl border border-slate-800 bg-slate-900/60 p-6">
        <h3 class="mb-5 text-sm font-semibold uppercase tracking-widest text-slate-400">Resumen por Sucursal</h3>
        @if(count($locationSummaries) > 0)
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($locationSummaries as $loc)
                    <div class="rounded-lg bg-slate-800/40 p-4">
                        <p class="text-sm font-semibold text-white">{{ $loc['name'] }}</p>
                        <div class="mt-3 flex items-center justify-between text-xs">
                            <span class="text-slate-400">Citas: <strong class="text-white">{{ $loc['appointments'] }}</strong></span>
                            <span class="text-slate-400">Ingresos: <strong class="text-emerald-300">${{ number_format($loc['revenue'], 0) }}</strong></span>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <p class="text-sm text-slate-500">Sin sucursales activas.</p>
        @endif
    </div>

    {{-- Citas de Hoy --}}
    <div class="overflow-hidden rounded-xl border border-slate-800 bg-slate-900/60">
        <div class="flex items-center justify-between border-b border-slate-800 px-6 py-4">
            <div>
                <h3 class="font-bold text-white">Citas de Hoy</h3>
                <p class="text-xs text-slate-500">{{ \Carbon\Carbon::today()->isoFormat('dddd, D [de] MMMM') }}</p>
            </div>
            @if(count($todayAppointments) > 0)
                <span class="rounded-full bg-emerald-500/15 px-2.5 py-0.5 text-xs font-bold text-emerald-300">{{ count($todayAppointments) }} citas</span>
            @endif
        </div>
        <div class="divide-y divide-slate-800/60">
            @forelse($todayAppointments as $apt)
                @php
                    $statusLabel = match($apt['estado']) {
                        'pending' => 'Pendiente', 'confirmed' => 'Confirmada', 'completed' => 'Completada',
                        'cancelled' => 'Cancelada', 'no_show' => 'No Asistió', default => $apt['estado'],
                    };
                    $statusClass = match($apt['estado']) {
                        'pending' => 'bg-amber-500/15 text-amber-200', 'confirmed' => 'bg-blue-500/15 text-blue-200',
                        'completed' => 'bg-emerald-500/15 text-emerald-200', 'cancelled' => 'bg-rose-500/15 text-rose-200',
                        'no_show' => 'bg-orange-500/15 text-orange-200', default => 'bg-slate-600/20 text-slate-300',
                    };
                    $initial1 = substr($apt['user']['nombre'] ?? 'U', 0, 1);
                    $initial2 = substr($apt['user']['apellidos'] ?? '', 0, 1);
                @endphp
                <div class="flex items-center justify-between gap-4 px-6 py-4 transition hover:bg-slate-800/30">
                    <div class="flex items-center gap-4">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-emerald-500/20 to-emerald-600/10 text-sm font-bold text-emerald-300 ring-1 ring-emerald-500/20">
                            {{ strtoupper($initial1 . $initial2) }}
                        </div>
                        <div>
                            <p class="text-sm font-semibold text-white">{{ $apt['user']['nombre'] ?? 'N/A' }} {{ $apt['user']['apellidos'] ?? '' }}</p>
                            <p class="text-xs text-slate-400">{{ $apt['service']['nombre'] ?? '' }} · {{ $apt['location']['nombre'] ?? '' }}</p>
                            @if(!empty($apt['employee']))
                                <p class="text-xs text-slate-500">con {{ $apt['employee']['nombre'] }}</p>
                            @endif
                        </div>
                    </div>
                    <div class="flex shrink-0 flex-col items-end gap-1.5">
                        <p class="text-sm font-bold text-white">{{ \Carbon\Carbon::parse($apt['fecha_hora_inicio'])->format('H:i') }}</p>
                        <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold {{ $statusClass }}">{{ $statusLabel }}</span>
                    </div>
                </div>
            @empty
                <div class="flex flex-col items-center justify-center px-6 py-14 text-center">
                    <div class="rounded-full bg-slate-800/60 p-5">
                        <svg class="h-10 w-10 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </div>
                    <p class="mt-4 text-sm font-semibold text-slate-300">Sin citas para hoy</p>
                    <p class="mt-1 text-xs text-slate-500">Las citas de hoy aparecerán aquí.</p>
                </div>
            @endforelse
        </div>
    </div>
</div>

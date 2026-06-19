<div class="space-y-6">
    @if(!$employee)
        <div class="rounded-xl border border-amber-800/50 bg-amber-900/20 p-6 text-center">
            <div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-full bg-amber-500/15">
                <svg class="h-7 w-7 text-amber-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <h3 class="text-lg font-bold text-amber-200">Sin perfil de empleado</h3>
            <p class="mt-1 text-sm text-amber-300/70">Tu cuenta de usuario no está vinculada a un perfil de empleado.</p>
        </div>
    @else
        {{-- Header --}}
        <div class="rounded-xl border border-slate-800 bg-gradient-to-br from-slate-900 to-slate-950 p-6">
            <div class="flex flex-col items-center gap-4 sm:flex-row">
                <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-full bg-emerald-600/20 text-2xl font-bold text-emerald-300 ring-4 ring-emerald-600/20">
                    {{ strtoupper(substr($employee->nombre, 0, 1)) }}
                </div>
                <div class="flex-1 text-center sm:text-left">
                    <h2 class="text-xl font-bold text-white">{{ $employee->nombre }}</h2>
                    <p class="text-sm text-slate-400">{{ $employee->cargo ?? 'Staff' }}</p>
                    <div class="mt-1 flex flex-wrap justify-center gap-3 sm:justify-start">
                        <span class="inline-flex items-center gap-1 text-xs text-slate-500">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                            </svg>
                            {{ $employee->email }}
                        </span>
                        @if($employee->telefono)
                            <span class="inline-flex items-center gap-1 text-xs text-slate-500">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                                </svg>
                                {{ $employee->telefono }}
                            </span>
                        @endif
                    </div>
                </div>
                <div class="flex gap-1.5">
                    @foreach(['disponible' => ['label' => 'Disponible', 'color' => 'emerald'], 'no_disponible' => ['label' => 'No Disponible', 'color' => 'amber'], 'vacaciones' => ['label' => 'Vacaciones', 'color' => 'blue']] as $key => $btn)
                        <button wire:click="toggleStatus('{{ $key }}')"
                                class="rounded-lg px-3 py-1.5 text-xs font-semibold transition-all duration-200
                                       {{ $employeeStatus === $key
                                           ? "bg-{$btn['color']}-600 text-white shadow-lg shadow-{$btn['color']}-600/25"
                                           : 'bg-slate-800 text-slate-400 hover:bg-slate-700 hover:text-white' }}">
                            {{ $btn['label'] }}
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Stats Grid --}}
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
            <div class="rounded-xl border border-slate-800 bg-slate-900/60 p-5 text-center">
                <p class="text-3xl font-extrabold text-emerald-300">{{ $todayCount }}</p>
                <p class="mt-1 text-xs text-slate-500">Hoy</p>
            </div>
            <div class="rounded-xl border border-slate-800 bg-slate-900/60 p-5 text-center">
                <p class="text-3xl font-extrabold text-blue-300">{{ $weekCount }}</p>
                <p class="mt-1 text-xs text-slate-500">Esta semana</p>
            </div>
            <div class="rounded-xl border border-slate-800 bg-slate-900/60 p-5 text-center">
                <p class="text-3xl font-extrabold text-white">{{ $monthCount }}</p>
                <p class="mt-1 text-xs text-slate-500">Este mes</p>
            </div>
            <div class="rounded-xl border border-slate-800 bg-slate-900/60 p-5 text-center">
                <p class="text-3xl font-extrabold text-indigo-300">{{ $totalAllTime }}</p>
                <p class="mt-1 text-xs text-slate-500">Total</p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            {{-- Assigned Services --}}
            <div class="rounded-xl border border-slate-800 bg-slate-900/60 p-5">
                <h3 class="mb-4 text-sm font-bold uppercase tracking-wider text-slate-400">Servicios Asignados</h3>
                @if(count($assignedServices) > 0)
                    <div class="space-y-2">
                        @foreach($assignedServices as $svc)
                            <div class="flex items-center justify-between rounded-lg bg-slate-800/40 px-4 py-2.5">
                                <span class="text-sm font-medium text-white">{{ $svc['nombre'] }}</span>
                                <span class="text-xs text-slate-400">{{ $svc['duracion_minutos'] }}min · ${{ number_format($svc['precio'], 0) }}</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-sm text-slate-500">Sin servicios asignados</p>
                @endif
            </div>

            {{-- Recent Activity --}}
            <div class="rounded-xl border border-slate-800 bg-slate-900/60 p-5">
                <h3 class="mb-4 text-sm font-bold uppercase tracking-wider text-slate-400">Últimas Citas Completadas</h3>
                @if(count($recentAppointments) > 0)
                    <div class="space-y-2">
                        @foreach($recentAppointments as $apt)
                            <div class="flex items-center justify-between rounded-lg bg-slate-800/40 px-4 py-2.5">
                                <div>
                                    <p class="text-sm font-medium text-white">{{ $apt['user']['nombre'] ?? 'Cliente' }}</p>
                                    <p class="text-xs text-slate-500">{{ $apt['service']['nombre'] ?? 'Sin servicio' }}</p>
                                </div>
                                <span class="text-xs text-slate-400">{{ \Carbon\Carbon::parse($apt['fecha_hora_inicio'])->format('d/m H:i') }}</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-sm text-slate-500">Sin actividad reciente</p>
                @endif
            </div>
        </div>
    @endif
</div>

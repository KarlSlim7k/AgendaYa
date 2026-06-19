<div class="space-y-6">
    @if(!$employee)
        <div class="rounded-xl border border-amber-800/50 bg-amber-900/20 p-6 text-center">
            <div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-full bg-amber-500/15">
                <svg class="h-7 w-7 text-amber-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <h3 class="text-lg font-bold text-amber-200">Sin perfil de empleado</h3>
            <p class="mt-1 text-sm text-amber-300/70">Tu cuenta de usuario no está vinculada a un perfil de empleado. Contacta al administrador del negocio.</p>
        </div>
    @else
        {{-- Status Bar --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between rounded-xl border border-slate-800 bg-slate-900/60 p-4">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-full bg-emerald-600/20 text-sm font-bold text-emerald-300">
                    {{ strtoupper(substr($employee->nombre, 0, 1)) }}
                </div>
                <div>
                    <h2 class="text-lg font-bold text-white">¡Bienvenido, {{ $employee->nombre }}!</h2>
                    <p class="text-xs text-slate-400">{{ $employee->cargo ?? 'Staff' }}</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Estado:</span>
                <div class="flex gap-1">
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

        {{-- Notifications --}}
        @foreach($notifications as $note)
            <div class="rounded-xl border border-emerald-800/40 bg-emerald-900/15 p-4 text-sm text-emerald-200">
                <div class="flex items-center gap-2">
                    <svg class="h-4 w-4 shrink-0 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    {{ $note['message'] }}
                </div>
            </div>
        @endforeach

        {{-- KPIs --}}
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div class="rounded-xl border border-slate-800 bg-gradient-to-br from-slate-900 to-slate-950 p-5">
                <p class="text-xs font-semibold uppercase tracking-widest text-slate-500">Hoy</p>
                <p class="mt-1 text-3xl font-extrabold text-white">{{ $totalToday }}</p>
                <p class="text-xs text-slate-500">citas programadas</p>
            </div>
            <div class="rounded-xl border border-slate-800 bg-gradient-to-br from-slate-900 to-slate-950 p-5">
                <p class="text-xs font-semibold uppercase tracking-widest text-slate-500">Pendientes</p>
                <p class="mt-1 text-3xl font-extrabold text-amber-300">{{ $pendingToday }}</p>
                <p class="text-xs text-slate-500">por atender</p>
            </div>
            <div class="rounded-xl border border-slate-800 bg-gradient-to-br from-slate-900 to-slate-950 p-5">
                <p class="text-xs font-semibold uppercase tracking-widest text-slate-500">Completadas</p>
                <p class="mt-1 text-3xl font-extrabold text-emerald-300">{{ $completedToday }}</p>
                <p class="text-xs text-slate-500">hoy</p>
            </div>
            <div class="rounded-xl border border-slate-800 bg-gradient-to-br from-slate-900 to-slate-950 p-5">
                <p class="text-xs font-semibold uppercase tracking-widest text-slate-500">Próximas</p>
                <p class="mt-1 text-3xl font-extrabold text-blue-300">{{ $upcomingWeek }}</p>
                <p class="text-xs text-slate-500">esta semana</p>
            </div>
        </div>

        {{-- Today's Appointments --}}
        <div class="rounded-xl border border-slate-800 bg-slate-900/60">
            <div class="border-b border-slate-800 px-5 py-4">
                <h3 class="font-bold text-white">Citas de Hoy</h3>
            </div>
            <div class="divide-y divide-slate-800/60">
                @forelse($todayAppointments as $apt)
                    @php
                        $start = \Carbon\Carbon::parse($apt['fecha_hora_inicio']);
                        $end = \Carbon\Carbon::parse($apt['fecha_hora_fin']);
                        $isPast = $start->isPast() && !$start->isToday();
                        $statusColors = [
                            'pending' => 'bg-amber-500/15 text-amber-300 ring-amber-500/30',
                            'confirmed' => 'bg-blue-500/15 text-blue-300 ring-blue-500/30',
                            'completed' => 'bg-emerald-500/15 text-emerald-300 ring-emerald-500/30',
                            'cancelled' => 'bg-rose-500/15 text-rose-300 ring-rose-500/30',
                            'no_show' => 'bg-red-500/15 text-red-300 ring-red-500/30',
                        ];
                        $statusLabel = [
                            'pending' => 'Pendiente',
                            'confirmed' => 'Confirmada',
                            'completed' => 'Completada',
                            'cancelled' => 'Cancelada',
                            'no_show' => 'No Show',
                        ];
                    @endphp
                    <div class="flex items-center justify-between gap-3 px-5 py-3.5 transition hover:bg-slate-800/30">
                        <div class="flex min-w-0 items-center gap-3">
                            <div class="hidden shrink-0 text-center sm:block">
                                <p class="text-lg font-bold text-white">{{ $start->format('H:i') }}</p>
                                <p class="text-[10px] text-slate-500">{{ $start->format('h:i') !== $end->format('h:i') ? $end->format('H:i') : '' }}</p>
                            </div>
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-blue-500/20 to-blue-600/10 text-xs font-bold text-blue-300 ring-1 ring-blue-500/20">
                                {{ strtoupper(substr($apt['user']['nombre'] ?? '?', 0, 1) . substr($apt['user']['apellidos'] ?? '', 0, 1)) }}
                            </div>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-white">
                                    {{ $apt['user']['nombre'] ?? 'Cliente' }} {{ $apt['user']['apellidos'] ?? '' }}
                                </p>
                                <p class="truncate text-xs text-slate-400">{{ $apt['service']['nombre'] ?? 'Sin servicio' }}</p>
                                @if(!empty($apt['notas_cliente']))
                                    <p class="truncate text-[10px] text-slate-500 italic">"{{ $apt['notas_cliente'] }}"</p>
                                @endif
                            </div>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[10px] font-semibold ring-1 {{ $statusColors[$apt['estado']] ?? 'bg-slate-800 text-slate-400' }}">
                                {{ $statusLabel[$apt['estado']] ?? $apt['estado'] }}
                            </span>

                            @if(in_array($apt['estado'], ['pending', 'confirmed']))
                                <div class="flex gap-1">
                                    @if($apt['estado'] === 'pending')
                                        <button wire:click="confirmAppointment({{ $apt['id'] }})"
                                                wire:confirm="¿Confirmar esta cita?"
                                                class="rounded-lg bg-blue-600 px-2.5 py-1.5 text-[10px] font-semibold text-white transition hover:bg-blue-700"
                                                title="Confirmar">
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                            </svg>
                                        </button>
                                    @endif
                                    @if($apt['estado'] === 'confirmed')
                                        <button wire:click="completeAppointment({{ $apt['id'] }})"
                                                wire:confirm="¿Marcar como completada?"
                                                class="rounded-lg bg-emerald-600 px-2.5 py-1.5 text-[10px] font-semibold text-white transition hover:bg-emerald-700"
                                                title="Completar">
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                            </svg>
                                        </button>
                                        <button wire:click="markNoShow({{ $apt['id'] }})"
                                                wire:confirm="¿Marcar como No Show?"
                                                class="rounded-lg bg-red-600 px-2.5 py-1.5 text-[10px] font-semibold text-white transition hover:bg-red-700"
                                                title="No Show">
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/>
                                            </svg>
                                        </button>
                                    @endif
                                    <button wire:click="confirmCancel({{ $apt['id'] }})"
                                            class="rounded-lg bg-rose-600/80 px-2.5 py-1.5 text-[10px] font-semibold text-white transition hover:bg-rose-700"
                                            title="Cancelar">
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/>
                                        </svg>
                                    </button>
                                </div>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="flex flex-col items-center py-12 text-center">
                        <div class="rounded-full bg-slate-800/60 p-4">
                            <svg class="h-8 w-8 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <p class="mt-3 text-sm font-semibold text-slate-400">Sin citas para hoy</p>
                        <p class="text-xs text-slate-600">Disfruta tu día libre 🎉</p>
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Cancel Modal --}}
        @if($cancellingAppointment)
            <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/80 p-4" wire:click.self="$set('cancellingAppointment', null)">
                <div class="w-full max-w-md rounded-xl border border-slate-700 bg-slate-900 p-6 shadow-2xl" @click.stop>
                    <h3 class="text-lg font-bold text-white">Cancelar Cita</h3>
                    <p class="mt-1 text-sm text-slate-400">¿Por qué se cancela esta cita?</p>
                    <textarea wire:model="cancelReason" rows="2"
                              class="mt-4 w-full rounded-lg border border-slate-700 bg-slate-800 px-3 py-2 text-sm text-white placeholder-slate-500 focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500"
                              placeholder="Motivo de cancelación (opcional)"></textarea>
                    <div class="mt-4 flex justify-end gap-2">
                        <button wire:click="$set('cancellingAppointment', null)"
                                class="rounded-lg border border-slate-700 px-4 py-2 text-sm font-medium text-slate-300 transition hover:bg-slate-800">
                            Volver
                        </button>
                        <button wire:click="cancelAppointment"
                                class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-rose-700">
                            Cancelar Cita
                        </button>
                    </div>
                </div>
            </div>
        @endif

        {{-- Upcoming This Week --}}
        @if(count($upcomingAppointments) > 0)
            <div class="rounded-xl border border-slate-800 bg-slate-900/60">
                <div class="border-b border-slate-800 px-5 py-4">
                    <h3 class="font-bold text-white">Próximas Citas (esta semana)</h3>
                </div>
                <div class="divide-y divide-slate-800/60">
                    @foreach($upcomingAppointments as $apt)
                        @php $start = \Carbon\Carbon::parse($apt['fecha_hora_inicio']); @endphp
                        <div class="flex items-center justify-between px-5 py-3 transition hover:bg-slate-800/30">
                            <div class="flex items-center gap-3">
                                <div class="shrink-0 text-center">
                                    <p class="text-sm font-bold text-white">{{ $start->format('D') }}</p>
                                    <p class="text-xs text-slate-400">{{ $start->format('d/m') }}</p>
                                </div>
                                <div class="flex h-8 w-8 items-center justify-center rounded-full bg-blue-500/20 text-xs font-bold text-blue-300">
                                    {{ strtoupper(substr($apt['user']['nombre'] ?? '?', 0, 1)) }}
                                </div>
                                <div>
                                    <p class="text-sm font-semibold text-white">{{ $apt['user']['nombre'] ?? 'Cliente' }} {{ $apt['user']['apellidos'] ?? '' }}</p>
                                    <p class="text-xs text-slate-400">{{ $apt['service']['nombre'] ?? 'Sin servicio' }} · {{ $start->format('H:i') }}</p>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    @endif
</div>

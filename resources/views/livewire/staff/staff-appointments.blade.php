<div class="space-y-5">
    @if(!$employee)
        <div class="rounded-xl border border-amber-800/50 bg-amber-900/20 p-6 text-center">
            <h3 class="text-lg font-bold text-amber-200">Sin perfil de empleado</h3>
            <p class="mt-1 text-sm text-amber-300/70">Tu cuenta no está vinculada a un perfil de empleado.</p>
        </div>
    @else
        {{-- Tabs + Search --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-wrap gap-1.5 rounded-xl border border-slate-800 bg-slate-950/60 p-1.5">
                @foreach(['today' => 'Hoy', 'upcoming' => 'Próximas', 'pending' => 'Pendientes', 'past' => 'Pasadas', 'cancelled' => 'Canceladas'] as $key => $label)
                    <button wire:click="selectTab('{{ $key }}')"
                            class="rounded-lg px-3.5 py-1.5 text-xs font-semibold transition-all duration-200
                                   {{ $tab === $key
                                       ? 'bg-emerald-600 text-white shadow-lg shadow-emerald-600/25'
                                       : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                        {{ $label }}
                    </button>
                @endforeach
            </div>
            <div class="relative">
                <svg class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input wire:model.live.debounce.300ms="search" type="text" placeholder="Buscar cliente o servicio..."
                       class="w-full rounded-lg border border-slate-700 bg-slate-800/60 py-2 pl-10 pr-3 text-sm text-white placeholder-slate-500 focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500 sm:w-64">
            </div>
        </div>

        {{-- Appointments List --}}
        <div class="overflow-hidden rounded-xl border border-slate-800 bg-slate-900/60">
            <div class="divide-y divide-slate-800/60">
                @php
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
                @forelse($appointments as $apt)
                    <div class="flex items-center justify-between gap-3 px-5 py-3.5 transition hover:bg-slate-800/30">
                        <button wire:click="showDetail({{ $apt->id }})" class="flex min-w-0 flex-1 items-center gap-3 text-left">
                            <div class="hidden shrink-0 text-center sm:block">
                                <p class="text-lg font-bold text-white">{{ $apt->fecha_hora_inicio->format('H:i') }}</p>
                                <p class="text-[10px] text-slate-500">{{ $apt->fecha_hora_fin->format('H:i') }}</p>
                            </div>
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-blue-500/20 to-blue-600/10 text-xs font-bold text-blue-300 ring-1 ring-blue-500/20">
                                {{ strtoupper(substr($apt->user->nombre ?? '?', 0, 1) . substr($apt->user->apellidos ?? '', 0, 1)) }}
                            </div>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-white">{{ $apt->user->nombre ?? 'Cliente' }} {{ $apt->user->apellidos ?? '' }}</p>
                                <p class="truncate text-xs text-slate-400">{{ $apt->service->nombre ?? 'Sin servicio' }}</p>
                                <p class="text-[10px] text-slate-500">{{ $apt->fecha_hora_inicio->format('d/m/Y') }}</p>
                            </div>
                        </button>
                        <div class="flex shrink-0 items-center gap-2">
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[10px] font-semibold ring-1 {{ $statusColors[$apt->estado] ?? 'bg-slate-800 text-slate-400' }}">
                                {{ $statusLabel[$apt->estado] ?? $apt->estado }}
                            </span>
                            @if(in_array($apt->estado, ['pending', 'confirmed']))
                                <div class="flex gap-1">
                                    @if($apt->estado === 'pending')
                                        <button wire:click="confirmAppointment({{ $apt->id }})" wire:confirm="¿Confirmar?"
                                                class="rounded-lg bg-blue-600 px-2 py-1.5 text-[10px] font-semibold text-white hover:bg-blue-700"
                                                title="Confirmar">
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                        </button>
                                    @endif
                                    @if($apt->estado === 'confirmed')
                                        <button wire:click="completeAppointment({{ $apt->id }})" wire:confirm="¿Completar?"
                                                class="rounded-lg bg-emerald-600 px-2 py-1.5 text-[10px] font-semibold text-white hover:bg-emerald-700" title="Completar">
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                        </button>
                                        <button wire:click="markNoShow({{ $apt->id }})" wire:confirm="¿No Show?"
                                                class="rounded-lg bg-red-600 px-2 py-1.5 text-[10px] font-semibold text-white hover:bg-red-700" title="No Show">
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                                        </button>
                                    @endif
                                    <button wire:click="confirmCancel({{ $apt->id }})"
                                            class="rounded-lg bg-rose-600/80 px-2 py-1.5 text-[10px] font-semibold text-white hover:bg-rose-700" title="Cancelar">
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </button>
                                </div>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="flex flex-col items-center py-14 text-center">
                        <div class="rounded-full bg-slate-800/60 p-4">
                            <svg class="h-8 w-8 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <p class="mt-3 text-sm font-semibold text-slate-400">Sin citas en esta sección</p>
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Pagination --}}
        @if($appointments->hasPages())
            <div class="mt-4">
                {{ $appointments->links() }}
            </div>
        @endif

        {{-- Detail Modal --}}
        @if($selectedAppointment)
            <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/80 p-4" wire:click.self="closeDetail">
                <div class="w-full max-w-lg rounded-xl border border-slate-700 bg-slate-900 p-6 shadow-2xl" @click.stop>
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-white">Detalle de Cita</h3>
                        <button wire:click="closeDetail" class="text-slate-400 hover:text-white">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                    <div class="mt-5 space-y-4">
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Cliente</p>
                                <p class="text-sm font-semibold text-white">{{ $selectedAppointment['user']['nombre'] ?? 'N/A' }} {{ $selectedAppointment['user']['apellidos'] ?? '' }}</p>
                            </div>
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Servicio</p>
                                <p class="text-sm font-semibold text-white">{{ $selectedAppointment['service']['nombre'] ?? 'N/A' }}</p>
                            </div>
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Fecha</p>
                                <p class="text-sm text-white">{{ \Carbon\Carbon::parse($selectedAppointment['fecha_hora_inicio'])->format('d/m/Y') }}</p>
                            </div>
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Horario</p>
                                <p class="text-sm text-white">
                                    {{ \Carbon\Carbon::parse($selectedAppointment['fecha_hora_inicio'])->format('H:i') }} -
                                    {{ \Carbon\Carbon::parse($selectedAppointment['fecha_hora_fin'])->format('H:i') }}
                                </p>
                            </div>
                            @if(!empty($selectedAppointment['location']))
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Ubicación</p>
                                <p class="text-sm text-white">{{ $selectedAppointment['location']['nombre'] ?? 'N/A' }}</p>
                            </div>
                            @endif
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Estado</p>
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 {{ $statusColors[$selectedAppointment['estado']] ?? 'bg-slate-800 text-slate-400' }}">
                                    {{ $statusLabel[$selectedAppointment['estado']] ?? $selectedAppointment['estado'] }}
                                </span>
                            </div>
                        </div>
                        @if(!empty($selectedAppointment['notas_cliente']))
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Notas del cliente</p>
                                <p class="mt-1 text-sm italic text-slate-300">"{{ $selectedAppointment['notas_cliente'] }}"</p>
                            </div>
                        @endif
                        @if(!empty($selectedAppointment['notas_internas']))
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Notas internas</p>
                                <p class="mt-1 text-sm text-slate-300">{{ $selectedAppointment['notas_internas'] }}</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @endif

        {{-- Cancel Modal --}}
        @if($confirmingCancel)
            <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/80 p-4" wire:click.self="$set('confirmingCancel', null)">
                <div class="w-full max-w-md rounded-xl border border-slate-700 bg-slate-900 p-6 shadow-2xl" @click.stop>
                    <h3 class="text-lg font-bold text-white">Cancelar Cita</h3>
                    <p class="mt-1 text-sm text-slate-400">Motivo de cancelación:</p>
                    <textarea wire:model="cancelReason" rows="2"
                              class="mt-3 w-full rounded-lg border border-slate-700 bg-slate-800 px-3 py-2 text-sm text-white placeholder-slate-500 focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500"
                              placeholder="Opcional"></textarea>
                    <div class="mt-4 flex justify-end gap-2">
                        <button wire:click="$set('confirmingCancel', null)"
                                class="rounded-lg border border-slate-700 px-4 py-2 text-sm font-medium text-slate-300 hover:bg-slate-800">Volver</button>
                        <button wire:click="cancelAppointment"
                                class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700">Cancelar Cita</button>
                    </div>
                </div>
            </div>
        @endif
    @endif
</div>

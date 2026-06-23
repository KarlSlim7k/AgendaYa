<div class="space-y-6">
    @if(session('message'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)"
             class="rounded-xl border border-emerald-500/20 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300">
            {{ session('message') }}
        </div>
    @endif

    @if(session('error'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)"
             class="rounded-xl border border-rose-500/20 bg-rose-500/10 px-4 py-3 text-sm text-rose-300">
            {{ session('error') }}
        </div>
    @endif

    @if($location)
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <div class="rounded-xl border border-slate-800 bg-slate-900/60 p-6">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-sm font-semibold uppercase tracking-widest text-slate-400">Informacion de Sucursal</h3>
                    <button wire:click="toggleEdit"
                            class="rounded-lg border border-slate-700 px-3 py-1.5 text-xs font-medium text-slate-300 transition hover:border-emerald-500/50 hover:text-emerald-300">
                        {{ $editMode ? 'Cancelar' : 'Editar' }}
                    </button>
                </div>

                @if($editMode)
                    <form wire:submit="save" class="space-y-4">
                        <div>
                            <label for="location-nombre" class="mb-1.5 block text-xs font-semibold uppercase tracking-widest text-slate-500">Nombre</label>
                            <input type="text" id="location-nombre" wire:model="form.nombre"
                                   class="w-full rounded-xl border border-slate-700 bg-slate-800/60 px-4 py-2.5 text-sm text-white placeholder-slate-500 transition focus:border-emerald-500/50 focus:ring-1 focus:ring-emerald-500/30 focus:outline-none">
                            @error('form.nombre') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="location-direccion" class="mb-1.5 block text-xs font-semibold uppercase tracking-widest text-slate-500">Direccion</label>
                            <input type="text" id="location-direccion" wire:model="form.direccion"
                                   class="w-full rounded-xl border border-slate-700 bg-slate-800/60 px-4 py-2.5 text-sm text-white placeholder-slate-500 transition focus:border-emerald-500/50 focus:ring-1 focus:ring-emerald-500/30 focus:outline-none">
                            @error('form.direccion') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="location-telefono" class="mb-1.5 block text-xs font-semibold uppercase tracking-widest text-slate-500">Telefono</label>
                            <input type="text" id="location-telefono" wire:model="form.telefono"
                                   class="w-full rounded-xl border border-slate-700 bg-slate-800/60 px-4 py-2.5 text-sm text-white placeholder-slate-500 transition focus:border-emerald-500/50 focus:ring-1 focus:ring-emerald-500/30 focus:outline-none">
                            @error('form.telefono') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
                        </div>

                        <div class="flex items-center gap-3 pt-2">
                            <button type="submit" wire:loading.attr="disabled"
                                    class="rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700 disabled:opacity-50">
                                <span wire:loading.remove>Guardar Cambios</span>
                                <span wire:loading>Guardando...</span>
                            </button>
                            <button type="button" wire:click="toggleEdit"
                                    class="rounded-xl border border-slate-700 px-5 py-2.5 text-sm font-medium text-slate-300 transition hover:bg-slate-800">
                                Cancelar
                            </button>
                        </div>
                    </form>
                @else
                    <div class="space-y-4">
                        <div class="flex items-center justify-between rounded-lg bg-slate-800/40 px-4 py-3">
                            <span class="text-sm text-slate-400">Nombre</span>
                            <span class="text-sm font-semibold text-white">{{ $location->nombre }}</span>
                        </div>
                        <div class="flex items-center justify-between rounded-lg bg-slate-800/40 px-4 py-3">
                            <span class="text-sm text-slate-400">Direccion</span>
                            <span class="text-sm font-semibold text-white">{{ $location->direccion }}</span>
                        </div>
                        <div class="flex items-center justify-between rounded-lg bg-slate-800/40 px-4 py-3">
                            <span class="text-sm text-slate-400">Ciudad</span>
                            <span class="text-sm font-semibold text-white">{{ $location->ciudad }}</span>
                        </div>
                        <div class="flex items-center justify-between rounded-lg bg-slate-800/40 px-4 py-3">
                            <span class="text-sm text-slate-400">Telefono</span>
                            <span class="text-sm font-semibold text-white">{{ $location->telefono ?? 'No asignado' }}</span>
                        </div>
                        <div class="flex items-center justify-between rounded-lg bg-slate-800/40 px-4 py-3">
                            <span class="text-sm text-slate-400">Zona Horaria</span>
                            <span class="text-sm font-semibold text-white">{{ $location->zona_horaria }}</span>
                        </div>
                        <div class="flex items-center justify-between rounded-lg bg-slate-800/40 px-4 py-3">
                            <span class="text-sm text-slate-400">Estado</span>
                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-bold {{ $location->activo ? 'bg-emerald-500/15 text-emerald-200 ring-1 ring-emerald-500/30' : 'bg-rose-500/15 text-rose-200 ring-1 ring-rose-500/30' }}">
                                {{ $location->activo ? 'Activa' : 'Inactiva' }}
                            </span>
                        </div>
                    </div>
                @endif
            </div>

            <div class="space-y-6">
                <div class="rounded-xl border border-slate-800 bg-slate-900/60 p-6">
                    <h3 class="mb-5 text-sm font-semibold uppercase tracking-widest text-slate-400">Horario de Atencion</h3>
                    @if(count($scheduleTemplates) > 0)
                        @php
                            $diaNames = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miercoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sabado', 7 => 'Domingo'];
                        @endphp
                        <div class="space-y-2">
                            @foreach($scheduleTemplates as $template)
                                <div class="flex items-center justify-between rounded-lg bg-slate-800/40 px-4 py-2.5">
                                    <span class="text-sm text-slate-300">{{ $diaNames[$template->dia_semana] ?? 'Dia ' . $template->dia_semana }}</span>
                                    <span class="text-sm font-semibold text-white">{{ $template->hora_apertura }} - {{ $template->hora_cierre }}</span>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="flex flex-col items-center justify-center py-8 text-center">
                            <div class="rounded-full bg-slate-800 p-4">
                                <svg class="h-6 w-6 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                            </div>
                            <p class="mt-3 text-sm text-slate-500">Sin horario configurado</p>
                        </div>
                    @endif
                </div>

                <div class="rounded-xl border border-slate-800 bg-slate-900/60 p-6">
                    <h3 class="mb-5 text-sm font-semibold uppercase tracking-widest text-slate-400">Excepciones Proximas</h3>
                    @if(count($exceptions) > 0)
                        <div class="space-y-2">
                            @foreach($exceptions as $exception)
                                <div class="flex items-center justify-between rounded-lg bg-slate-800/40 px-4 py-2.5">
                                    <div>
                                        <p class="text-sm font-semibold text-white">{{ \Carbon\Carbon::parse($exception->fecha)->isoFormat('D MMM Y') }}</p>
                                        @if($exception->motivo)
                                            <p class="text-xs text-slate-400">{{ $exception->motivo }}</p>
                                        @endif
                                    </div>
                                    <div class="flex items-center gap-2">
                                        @if($exception->todo_el_dia)
                                            <span class="rounded-full bg-rose-500/15 px-2 py-0.5 text-[10px] font-bold text-rose-200 ring-1 ring-rose-500/30">Todo el dia</span>
                                        @else
                                            <span class="text-xs text-slate-300">{{ $exception->hora_inicio }} - {{ $exception->hora_fin }}</span>
                                        @endif
                                        <span class="rounded-full {{ $exception->tipo === 'cierre' ? 'bg-rose-500/15 text-rose-200 ring-1 ring-rose-500/30' : 'bg-amber-500/15 text-amber-200 ring-1 ring-amber-500/30' }} px-2 py-0.5 text-[10px] font-bold">
                                            {{ $exception->tipo === 'cierre' ? 'Cierre' : 'Modificar' }}
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="flex flex-col items-center justify-center py-6 text-center">
                            <p class="text-sm text-slate-500">Sin excepciones proximas</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route('business.manager.dashboard') }}"
               class="rounded-xl border border-slate-700 px-4 py-2 text-sm font-medium text-slate-300 transition hover:bg-slate-800 hover:text-white">
                Volver al Dashboard
            </a>
        </div>
    @else
        <div class="flex flex-col items-center justify-center py-20 text-center">
            <div class="rounded-full bg-slate-800 p-6">
                <svg class="h-12 w-12 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
            </div>
            <p class="mt-4 text-sm font-semibold text-slate-300">No tienes una sucursal asignada</p>
            <p class="mt-1 text-xs text-slate-500">Contacta al administrador para que te asigne una sucursal.</p>
        </div>
    @endif
</div>
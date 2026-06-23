<div class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-lg font-bold text-white">Reportes de Sucursal</h2>
            <p class="text-sm text-slate-400">Análisis y métricas de tu sucursal</p>
        </div>
        <div class="flex items-center gap-2">
            <button wire:click="export('appointments')"
                    class="inline-flex items-center gap-2 rounded-lg border border-slate-700 px-3 py-2 text-xs font-semibold text-slate-300 transition hover:bg-slate-800 hover:text-white">
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                Exportar CSV
            </button>
        </div>
    </div>

    <div class="rounded-xl border border-slate-800 bg-slate-900/60 p-6">
        <h3 class="mb-4 text-xs font-bold uppercase tracking-widest text-slate-500">Filtros</h3>
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-5">
            <div>
                <label for="mreport-fecha-inicio" class="block text-xs font-semibold uppercase tracking-wide text-slate-400 mb-1.5">Fecha Inicio</label>
                <input type="date" id="mreport-fecha-inicio" wire:model.live="fechaInicio"
                       class="w-full rounded-lg border border-slate-700 bg-slate-900/40 px-3 py-2.5 text-sm text-white focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500 [color-scheme:dark]">
            </div>
            <div>
                <label for="mreport-fecha-fin" class="block text-xs font-semibold uppercase tracking-wide text-slate-400 mb-1.5">Fecha Fin</label>
                <input type="date" id="mreport-fecha-fin" wire:model.live="fechaFin"
                       class="w-full rounded-lg border border-slate-700 bg-slate-900/40 px-3 py-2.5 text-sm text-white focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500 [color-scheme:dark]">
            </div>
            @if($activeTab === 'appointments')
                <div>
                    <label for="mreport-service-id" class="block text-xs font-semibold uppercase tracking-wide text-slate-400 mb-1.5">Servicio</label>
                    <select id="mreport-service-id" wire:model.live="serviceId"
                            class="w-full rounded-lg border border-slate-700 bg-slate-900/40 px-3 py-2.5 text-sm text-white focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                        <option value="" class="bg-slate-900">Todos los servicios</option>
                        @foreach($services as $service)
                            <option value="{{ $service->id }}" class="bg-slate-900">{{ $service->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="mreport-employee-id" class="block text-xs font-semibold uppercase tracking-wide text-slate-400 mb-1.5">Empleado</label>
                    <select id="mreport-employee-id" wire:model.live="employeeId"
                            class="w-full rounded-lg border border-slate-700 bg-slate-900/40 px-3 py-2.5 text-sm text-white focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                        <option value="" class="bg-slate-900">Todos los empleados</option>
                        @foreach($employees as $employee)
                            <option value="{{ $employee->id }}" class="bg-slate-900">{{ $employee->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="mreport-estado" class="block text-xs font-semibold uppercase tracking-wide text-slate-400 mb-1.5">Estado</label>
                    <select id="mreport-estado" wire:model.live="estado"
                            class="w-full rounded-lg border border-slate-700 bg-slate-900/40 px-3 py-2.5 text-sm text-white focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                        <option value="" class="bg-slate-900">Todos los estados</option>
                        <option value="pending" class="bg-slate-900">Pendiente</option>
                        <option value="confirmed" class="bg-slate-900">Confirmada</option>
                        <option value="completed" class="bg-slate-900">Completada</option>
                        <option value="cancelled" class="bg-slate-900">Cancelada</option>
                        <option value="no_show" class="bg-slate-900">No Show</option>
                    </select>
                </div>
            @endif
        </div>
        <div class="mt-4">
            <button wire:click="resetFilters"
                    class="inline-flex items-center gap-2 rounded-lg border border-slate-700 px-4 py-2 text-sm font-medium text-slate-400 transition hover:bg-slate-800 hover:text-white">
                Limpiar Filtros
            </button>
        </div>
    </div>

    <div class="rounded-xl border border-slate-800 bg-slate-900/60">
        <div class="flex border-b border-slate-800">
            @php
                $tabs = [
                    'appointments' => ['label' => 'Citas', 'icon' => '<svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path d="M5.75 2a.75.75 0 0 1 .75.75V4h7V2.75a.75.75 0 0 1 1.5 0V4h.75A2.25 2.25 0 0 1 18 6.25v9.5A2.25 2.25 0 0 1 15.75 18h-11.5A2.25 2.25 0 0 1 2 15.75v-9.5A2.25 2.25 0 0 1 4.25 4H5V2.75A.75.75 0 0 1 5.75 2Z" /></svg>'],
                    'revenue' => ['label' => 'Ingresos', 'icon' => '<svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path d="M10.75 2.75a.75.75 0 0 0-1.5 0v5.5h-5.5a.75.75 0 0 0 0 1.5h5.5v5.5a.75.75 0 0 0 1.5 0v-5.5h5.5a.75.75 0 0 0 0-1.5h-5.5v-5.5Z" /></svg>'],
                    'employees' => ['label' => 'Empleados', 'icon' => '<svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path d="M10 2a4 4 0 1 0 0 8 4 4 0 0 0 0-8ZM4 14a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v2a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1v-2Z" /></svg>'],
                    'cancellations' => ['label' => 'Cancelaciones', 'icon' => '<svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16ZM8.28 7.22a.75.75 0 0 0-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 1 0 1.06 1.06L10 11.06l1.72 1.72a.75.75 0 1 0 1.06-1.06L11.06 10l1.72-1.72a.75.75 0 0 0-1.06-1.06L10 8.94 8.28 7.22Z" clip-rule="evenodd" /></svg>'],
                ];
            @endphp
            @foreach($tabs as $key => $tab)
                <button wire:click="$set('activeTab', '{{ $key }}')" wire:click="loadReport"
                        class="flex items-center gap-2 border-b-2 px-4 py-3 text-sm font-medium transition {{ $activeTab === $key ? 'border-emerald-500 text-emerald-400' : 'border-transparent text-slate-400 hover:border-slate-600 hover:text-slate-200' }}">
                    {!! $tab['icon'] !!}
                    <span>{{ $tab['label'] }}</span>
                </button>
            @endforeach
        </div>

        <div class="p-6">
            <div wire:loading.flex class="flex items-center justify-center py-12">
                <svg class="h-8 w-8 animate-spin text-emerald-500" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                </svg>
            </div>

            <div wire:loading.remove>
                @if($activeTab === 'appointments')
                    @include('livewire.manager.partials.appointments-tab')
                @elseif($activeTab === 'revenue')
                    @include('livewire.manager.partials.revenue-tab')
                @elseif($activeTab === 'employees')
                    @include('livewire.manager.partials.employees-tab')
                @elseif($activeTab === 'cancellations')
                    @include('livewire.manager.partials.cancellations-tab')
                @endif
            </div>
        </div>
    </div>
</div>
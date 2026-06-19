@extends('layouts.public', ['title' => 'Mis Citas - AgendaYa'])

@section('content')
<meta name="csrf-token" content="{{ csrf_token() }}">

<div class="min-h-screen" x-data="myAppointments()" x-init="init()">
    <div class="mx-auto max-w-5xl px-4 py-8 md:px-6 md:py-12">

        {{-- Header --}}
        <div class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-3xl font-bold text-white md:text-4xl">Mis Citas</h1>
                <p class="mt-2 text-sm text-slate-400">Consulta, reagenda o cancela tus citas</p>
            </div>
            <a href="{{ url('/') }}" class="inline-flex items-center justify-center gap-2 rounded-lg bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-emerald-600/30 transition hover:bg-emerald-500">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Nueva cita
            </a>
        </div>

        {{-- Tabs --}}
        <div class="mb-6 border-b border-slate-800">
            <nav class="flex flex-wrap gap-1" role="tablist">
                <template x-for="tab in tabs" :key="tab.key">
                    <button @click="switchTab(tab.key)"
                            :class="activeTab === tab.key
                                ? 'border-emerald-500 text-emerald-400'
                                : 'border-transparent text-slate-400 hover:text-slate-200'"
                            class="border-b-2 px-4 py-3 text-sm font-medium transition">
                        <span x-text="tab.label"></span>
                        <span x-show="counts[tab.key] !== undefined"
                              class="ml-2 inline-flex items-center justify-center rounded-full bg-slate-800 px-2 py-0.5 text-xs"
                              :class="activeTab === tab.key ? 'bg-emerald-500/20 text-emerald-300' : ''"
                              x-text="counts[tab.key]"></span>
                    </button>
                </template>
            </nav>
        </div>

        {{-- Search --}}
        <div class="mb-6">
            <div class="relative">
                <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input type="search" x-model.debounce.300ms="search" @input="reload()"
                       placeholder="Buscar por negocio, servicio o empleado..."
                       class="w-full rounded-lg border border-slate-700 bg-slate-900/60 py-2.5 pl-10 pr-4 text-sm text-white placeholder-slate-500 focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
            </div>
        </div>

        {{-- Loading --}}
        <div x-show="loading" class="flex items-center justify-center py-16">
            <svg class="h-8 w-8 animate-spin text-emerald-500" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
        </div>

        {{-- Empty --}}
        <div x-show="!loading && appointments.length === 0" x-cloak class="rounded-xl border border-slate-800 bg-slate-900/40 p-12 text-center">
            <svg class="mx-auto mb-4 h-12 w-12 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            <h3 class="text-lg font-semibold text-slate-300" x-text="emptyTitle"></h3>
            <p class="mt-1 text-sm text-slate-500" x-text="emptyMessage"></p>
        </div>

        {{-- List --}}
        <div x-show="!loading && appointments.length > 0" x-cloak class="space-y-4">
            <template x-for="apt in appointments" :key="apt.id">
                <div class="group rounded-xl border border-slate-800 bg-slate-900/60 p-5 transition hover:border-slate-700">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div class="flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-lg font-bold text-white" x-text="apt.service.nombre"></h3>
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                      :class="statusBadgeClass(apt.estado)" x-text="apt.estado_label"></span>
                            </div>
                            <p class="mt-1 text-sm text-slate-400">
                                <span class="font-medium text-slate-300" x-text="apt.business.nombre"></span>
                                <span class="mx-1">•</span>
                                <span x-text="'Con ' + apt.employee.nombre"></span>
                            </p>
                            <div class="mt-3 flex flex-wrap gap-x-5 gap-y-2 text-sm text-slate-300">
                                <div class="flex items-center gap-1.5">
                                    <svg class="h-4 w-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                    <span x-text="formatDate(apt.fecha_hora_inicio)"></span>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <svg class="h-4 w-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    <span x-text="formatTime(apt.fecha_hora_inicio) + ' - ' + formatTime(apt.fecha_hora_fin)"></span>
                                </div>
                                <div class="flex items-center gap-1.5" x-show="apt.location && apt.location.nombre">
                                    <svg class="h-4 w-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    <span x-text="(apt.location ? apt.location.nombre : '') + (apt.location && apt.location.ciudad ? ', ' + apt.location.ciudad : '')"></span>
                                </div>
                            </div>
                            <div x-show="apt.codigo_confirmacion" class="mt-3 inline-flex items-center gap-1.5 rounded-md bg-slate-800/60 px-2 py-1 text-xs">
                                <span class="text-slate-500">C&oacute;digo:</span>
                                <span class="font-mono font-medium text-emerald-300" x-text="apt.codigo_confirmacion"></span>
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-2 sm:flex-col sm:items-end">
                            <button @click="openDetail(apt)" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-700 bg-slate-800/60 px-3 py-1.5 text-xs font-medium text-slate-200 transition hover:bg-slate-700">
                                Ver detalle
                            </button>
                            <button @click="exportIcal()" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-700 bg-slate-800/60 px-3 py-1.5 text-xs font-medium text-slate-200 transition hover:bg-slate-700">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                Exportar
                            </button>
                            <button x-show="apt.puede_reagendar" @click="openReschedule(apt)"
                                    class="inline-flex items-center gap-1.5 rounded-lg bg-violet-600/90 px-3 py-1.5 text-xs font-medium text-white transition hover:bg-violet-500">
                                Reagendar
                            </button>
                            <button x-show="apt.puede_cancelar" @click="confirmCancel(apt)"
                                    class="inline-flex items-center gap-1.5 rounded-lg bg-rose-600/90 px-3 py-1.5 text-xs font-medium text-white transition hover:bg-rose-500">
                                Cancelar
                            </button>
                        </div>
                    </div>
                </div>
            </template>

            {{-- Pagination --}}
            <div x-show="pagination.last_page > 1" class="mt-6 flex items-center justify-between">
                <button @click="goToPage(pagination.current_page - 1)" :disabled="pagination.current_page <= 1"
                        class="rounded-lg border border-slate-700 bg-slate-800/60 px-3 py-1.5 text-sm text-slate-200 disabled:opacity-40">
                    &laquo; Anterior
                </button>
                <span class="text-sm text-slate-400">
                    P&aacute;gina <span x-text="pagination.current_page"></span> de <span x-text="pagination.last_page"></span>
                </span>
                <button @click="goToPage(pagination.current_page + 1)" :disabled="pagination.current_page >= pagination.last_page"
                        class="rounded-lg border border-slate-700 bg-slate-800/60 px-3 py-1.5 text-sm text-slate-200 disabled:opacity-40">
                    Siguiente &raquo;
                </button>
            </div>
        </div>

        {{-- Detail modal --}}
        <div x-show="showDetail" x-cloak @keydown.escape.window="closeDetail()"
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4 backdrop-blur-sm"
             x-transition.opacity>
            <div @click.outside="closeDetail()" class="w-full max-w-2xl rounded-2xl border border-slate-800 bg-slate-900 shadow-2xl">
                <div class="flex items-center justify-between border-b border-slate-800 px-6 py-4">
                    <h3 class="text-lg font-bold text-white">Detalle de la cita</h3>
                    <button @click="closeDetail()" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-800 hover:text-white">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <div class="max-h-[70vh] overflow-y-auto p-6" x-show="currentDetail">
                    <template x-if="currentDetail">
                        <div class="space-y-4">
                            <div>
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                      :class="statusBadgeClass(currentDetail.estado)" x-text="currentDetail.estado_label"></span>
                            </div>
                            <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Negocio</dt>
                                    <dd class="mt-1 text-sm text-slate-200" x-text="currentDetail.business.nombre"></dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Servicio</dt>
                                    <dd class="mt-1 text-sm text-slate-200" x-text="currentDetail.service.nombre + ' (' + currentDetail.service.duracion_minutos + ' min)'"></dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Empleado</dt>
                                    <dd class="mt-1 text-sm text-slate-200" x-text="currentDetail.employee.nombre"></dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Fecha y hora</dt>
                                    <dd class="mt-1 text-sm text-slate-200" x-text="formatDate(currentDetail.fecha_hora_inicio) + ' ' + formatTime(currentDetail.fecha_hora_inicio)"></dd>
                                </div>
                                <div class="sm:col-span-2" x-show="currentDetail.location && currentDetail.location.nombre">
                                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Ubicaci&oacute;n</dt>
                                    <dd class="mt-1 text-sm text-slate-200" x-text="(currentDetail.location ? currentDetail.location.nombre : '') + ' - ' + (currentDetail.location ? currentDetail.location.direccion : '') + (currentDetail.location && currentDetail.location.ciudad ? ', ' + currentDetail.location.ciudad : '')"></dd>
                                </div>
                                <div x-show="currentDetail.notas_cliente" class="sm:col-span-2">
                                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Tus notas</dt>
                                    <dd class="mt-1 text-sm text-slate-200" x-text="currentDetail.notas_cliente"></dd>
                                </div>
                                <div class="sm:col-span-2" x-show="currentDetail.motivo_cancelacion">
                                    <dt class="text-xs font-semibold uppercase tracking-wide text-rose-500">Motivo de cancelaci&oacute;n</dt>
                                    <dd class="mt-1 text-sm text-slate-200" x-text="currentDetail.motivo_cancelacion"></dd>
                                </div>
                            </dl>
                            <div class="border-t border-slate-800 pt-4" x-show="currentDetail.export_links && currentDetail.export_links.google">
                                <a :href="currentDetail.export_links.google" target="_blank"
                                   class="inline-flex items-center gap-2 rounded-lg border border-slate-700 bg-slate-800/60 px-3 py-2 text-sm text-slate-200 transition hover:bg-slate-700">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                    A&ntilde;adir a Google Calendar
                                </a>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        {{-- Cancel confirmation modal --}}
        <div x-show="showCancelConfirm" x-cloak @keydown.escape.window="showCancelConfirm = false"
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4 backdrop-blur-sm">
            <div @click.outside="showCancelConfirm = false" class="w-full max-w-md rounded-2xl border border-slate-800 bg-slate-900 p-6 shadow-2xl">
                <h3 class="text-lg font-bold text-white">Cancelar cita</h3>
                <p class="mt-2 text-sm text-slate-400">&iquest;Est&aacute;s seguro? Esta acci&oacute;n no se puede deshacer.</p>
                <div class="mt-4">
                    <label class="block text-xs font-semibold uppercase tracking-wide text-slate-400">Motivo (opcional)</label>
                    <textarea x-model="cancelReason" rows="3" class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-900/60 px-3 py-2 text-sm text-white focus:border-emerald-500 focus:outline-none"></textarea>
                </div>
                <div class="mt-6 flex justify-end gap-2">
                    <button @click="showCancelConfirm = false" class="rounded-lg border border-slate-700 px-4 py-2 text-sm text-slate-200 hover:bg-slate-800">Cancelar</button>
                    <button @click="doCancel()" :disabled="cancelLoading"
                            class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-500 disabled:opacity-50">
                        <span x-show="!cancelLoading">S&iacute;, cancelar</span>
                        <span x-show="cancelLoading">Cancelando...</span>
                    </button>
                </div>
            </div>
        </div>

        {{-- Reschedule modal --}}
        <div x-show="showReschedule" x-cloak @keydown.escape.window="closeReschedule()"
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4 backdrop-blur-sm">
            <div @click.outside="closeReschedule()" class="w-full max-w-lg rounded-2xl border border-slate-800 bg-slate-900 p-6 shadow-2xl">
                <h3 class="text-lg font-bold text-white">Reagendar cita</h3>
                <p class="mt-1 text-sm text-slate-400">Selecciona nueva fecha y hora.</p>
                <div class="mt-5 space-y-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wide text-slate-400">Empleado</label>
                        <select x-model="rescheduleData.employee_id" class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-900/60 px-3 py-2 text-sm text-white focus:border-emerald-500 focus:outline-none">
                            <option value="">Selecciona...</option>
                            <option x-show="currentDetail" :value="currentDetail.employee.id" x-text="'(Mismo) ' + currentDetail.employee.nombre"></option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wide text-slate-400">Nueva fecha y hora</label>
                        <input type="datetime-local" x-model="rescheduleData.fecha_hora_inicio"
                               :min="minDateTime"
                               class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-900/60 px-3 py-2 text-sm text-white focus:border-emerald-500 focus:outline-none [color-scheme:dark]">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wide text-slate-400">Notas (opcional)</label>
                        <textarea x-model="rescheduleData.notas_cliente" rows="2" class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-900/60 px-3 py-2 text-sm text-white focus:border-emerald-500 focus:outline-none"></textarea>
                    </div>
                    <div x-show="rescheduleError" class="rounded-lg border border-rose-500/30 bg-rose-500/10 p-3 text-sm text-rose-300" x-text="rescheduleError"></div>
                </div>
                <div class="mt-6 flex justify-end gap-2">
                    <button @click="closeReschedule()" class="rounded-lg border border-slate-700 px-4 py-2 text-sm text-slate-200 hover:bg-slate-800">Cancelar</button>
                    <button @click="doReschedule()" :disabled="rescheduleLoading"
                            class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-500 disabled:opacity-50">
                        <span x-show="!rescheduleLoading">Confirmar reagendado</span>
                        <span x-show="rescheduleLoading">Reagendando...</span>
                    </button>
                </div>
            </div>
        </div>

        {{-- Toast --}}
        <div x-show="toast.show" x-cloak x-transition
             :class="toast.type === 'error' ? 'bg-rose-600' : 'bg-emerald-600'"
             class="fixed bottom-6 right-6 z-50 rounded-lg px-5 py-3 text-sm font-medium text-white shadow-lg">
            <span x-text="toast.message"></span>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
window.csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
</script>
@vite(['resources/js/my-appointments.js'])
@endpush

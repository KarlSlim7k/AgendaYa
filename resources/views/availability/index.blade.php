@extends('layouts.public', ['title' => $seo['title']])

@push('head')
<meta name="description" content="{{ $seo['description'] }}">
<link rel="canonical" href="{{ $seo['canonical'] }}">
@endpush

@section('content')
<div x-data="availabilityExplorer()" x-init="init()" class="min-h-screen">
    {{-- Hero --}}
    <section class="border-b border-slate-800/70 bg-gradient-to-br from-slate-950 via-slate-900 to-slate-950 px-4 py-12 md:px-6 md:py-14">
        <div class="mx-auto max-w-5xl text-center">
            <h1 class="text-3xl font-bold text-white md:text-5xl">Consulta disponibilidad en vivo</h1>
            <p class="mx-auto mt-3 max-w-2xl text-base text-slate-400 md:text-lg">
                Encuentra el horario perfecto para tu próxima cita. Sin compromiso, explora antes de reservar.
            </p>
        </div>
    </section>

    <div class="mx-auto max-w-6xl px-4 py-8 md:px-6 md:py-10">
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-[320px_1fr]">

            {{-- Sidebar filtros --}}
            <aside class="lg:sticky lg:top-4 lg:self-start">
                <div class="rounded-xl border border-slate-800 bg-slate-900/40 p-5">
                    <h2 class="text-sm font-bold uppercase tracking-wide text-slate-300">Filtros</h2>

                    <div class="mt-5">
                        <label class="block text-xs font-semibold uppercase tracking-wide text-slate-400">Negocio</label>
                        <select x-model="filters.businessId" @change="onBusinessChange()"
                                class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-900/60 px-3 py-2 text-sm text-white focus:border-emerald-500 focus:outline-none">
                            <option value="">Selecciona un negocio</option>
                            <template x-for="biz in businesses" :key="biz.id">
                                <option :value="biz.id" x-text="biz.nombre"></option>
                            </template>
                        </select>
                    </div>

                    <div class="mt-4">
                        <label class="block text-xs font-semibold uppercase tracking-wide text-slate-400">Servicio</label>
                        <select x-model="filters.serviceId" @change="onServiceChange()"
                                :disabled="!selectedBusiness"
                                class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-900/60 px-3 py-2 text-sm text-white focus:border-emerald-500 focus:outline-none disabled:opacity-50">
                            <option value="">Selecciona un servicio</option>
                            <template x-for="serv in availableServices" :key="serv.id">
                                <option :value="serv.id" x-text="serv.nombre + ' (' + serv.duracion_minutos + ' min - ' + serv.precio_formato + ')'"></option>
                            </template>
                        </select>
                    </div>

                    <div class="mt-4">
                        <label class="block text-xs font-semibold uppercase tracking-wide text-slate-400">Sucursal</label>
                        <select x-model="filters.locationId" @change="reload()"
                                :disabled="!selectedBusiness"
                                class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-900/60 px-3 py-2 text-sm text-white focus:border-emerald-500 focus:outline-none disabled:opacity-50">
                            <option value="">Todas las sucursales</option>
                            <template x-for="loc in availableLocations" :key="loc.id">
                                <option :value="loc.id" x-text="loc.nombre + ' (' + loc.ciudad + ')'"></option>
                            </template>
                        </select>
                    </div>

                    <div x-show="selectedService" x-cloak class="mt-5 rounded-lg border border-emerald-500/30 bg-emerald-500/10 p-3 text-xs">
                        <p class="font-semibold text-emerald-200">Duraci&oacute;n: <span x-text="selectedService ? selectedService.duracion_minutos : 0"></span> min</p>
                        <p class="mt-1 text-emerald-300/80">Precio: <span class="font-semibold text-white" x-text="selectedService ? selectedService.precio_formato : ''"></span></p>
                    </div>

                    <button x-show="selectedBusiness && selectedService" @click="goToBooking()"
                            class="mt-5 w-full rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-emerald-600/30 transition hover:bg-emerald-500">
                        Reservar este servicio
                    </button>
                </div>
            </aside>

            {{-- Calendar --}}
            <main>
                <div x-show="!selectedBusiness" class="rounded-xl border border-slate-800 bg-slate-900/40 p-12 text-center">
                    <svg class="mx-auto mb-4 h-16 w-16 text-slate-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    <h3 class="text-lg font-semibold text-slate-300">Selecciona un negocio y servicio</h3>
                    <p class="mt-1 text-sm text-slate-500">Empieza eligiendo un negocio en el panel lateral para ver su disponibilidad.</p>
                </div>

                <div x-show="selectedBusiness && !selectedService" x-cloak class="rounded-xl border border-slate-800 bg-slate-900/40 p-12 text-center">
                    <h3 class="text-lg font-semibold text-slate-300">Selecciona un servicio</h3>
                    <p class="mt-1 text-sm text-slate-500">Elige el servicio que te interesa para ver los horarios disponibles.</p>
                </div>

                <div x-show="selectedBusiness && selectedService" x-cloak>
                    {{-- Month navigation --}}
                    <div class="mb-4 flex items-center justify-between">
                        <button @click="prevMonth()" :disabled="!canGoPrev"
                                class="rounded-lg border border-slate-700 bg-slate-800/60 px-3 py-1.5 text-sm text-slate-200 hover:bg-slate-800 disabled:opacity-40">
                            &laquo; Mes anterior
                        </button>
                        <h2 class="text-lg font-bold text-white" x-text="monthLabel"></h2>
                        <button @click="nextMonth()" class="rounded-lg border border-slate-700 bg-slate-800/60 px-3 py-1.5 text-sm text-slate-200 hover:bg-slate-800">
                            Mes siguiente &raquo;
                        </button>
                    </div>

                    <div x-show="loading" class="flex items-center justify-center py-12">
                        <svg class="h-8 w-8 animate-spin text-emerald-500" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </div>

                    {{-- Calendar grid --}}
                    <div x-show="!loading" class="grid grid-cols-2 gap-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5">
                        <template x-for="day in monthDays" :key="day.fecha">
                            <button @click="selectDay(day)"
                                    :disabled="day.es_pasado || day.slots_count === 0"
                                    :class="selectedDay === day.fecha ? 'border-emerald-500 bg-emerald-500/15' : (day.es_pasado || day.slots_count === 0) ? 'border-slate-800/60 bg-slate-900/20 opacity-50' : 'border-slate-800 bg-slate-900/40 hover:border-emerald-500/50 hover:bg-slate-900/70'"
                                    class="group rounded-xl border p-3 text-left transition">
                                <div class="flex items-start justify-between">
                                    <div>
                                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400" x-text="formatShortDay(day.fecha)"></p>
                                        <p class="mt-1 text-2xl font-bold text-white" x-text="formatDayNumber(day.fecha)"></p>
                                    </div>
                                    <span x-show="day.es_hoy" class="rounded-full bg-emerald-500/20 px-2 py-0.5 text-xs font-semibold text-emerald-300">Hoy</span>
                                </div>
                                <p class="mt-3 text-xs"
                                   :class="day.slots_count === 0 ? 'text-slate-600' : 'text-emerald-300'"
                                   x-text="day.slots_count + (day.slots_count === 1 ? ' slot disponible' : ' slots disponibles')"></p>
                            </button>
                        </template>
                    </div>

                    {{-- Day slots detail --}}
                    <div x-show="selectedDay && !loading" x-cloak class="mt-6 rounded-xl border border-slate-800 bg-slate-900/40 p-5">
                        <div class="flex items-center justify-between">
                            <h3 class="text-base font-bold text-white" x-text="dayDetailLabel"></h3>
                            <button @click="selectedDay = null" class="text-xs text-slate-400 hover:text-white">Cerrar</button>
                        </div>

                        <div x-show="loadingDay" class="py-8 text-center">
                            <svg class="mx-auto h-6 w-6 animate-spin text-emerald-500" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                        </div>

                        <div x-show="!loadingDay && daySlots.length === 0" class="py-8 text-center text-sm text-slate-500">
                            No hay horarios disponibles para este d&iacute;a.
                        </div>

                        <div x-show="!loadingDay && daySlots.length > 0" class="mt-4 space-y-3">
                            <template x-for="emp in daySlots" :key="emp.employee_id">
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-400" x-text="'Con ' + emp.employee_nombre"></p>
                                    <div class="mt-2 flex flex-wrap gap-2">
                                        <template x-for="slot in emp.slots" :key="slot.iso">
                                            <button @click="bookSlot(emp, slot)"
                                                    class="rounded-lg border border-slate-700 bg-slate-800/60 px-3 py-2 text-sm font-medium text-white transition hover:border-emerald-500 hover:bg-emerald-500/10 hover:text-emerald-300"
                                                    x-text="slot.inicio"></button>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    {{-- Toast --}}
    <div x-show="toast.show" x-cloak x-transition
         :class="toast.type === 'error' ? 'bg-rose-600' : 'bg-emerald-600'"
         class="fixed bottom-6 right-6 z-50 rounded-lg px-5 py-3 text-sm font-medium text-white shadow-lg">
        <span x-text="toast.message"></span>
    </div>
</div>
@endsection

@push('scripts')
@vite(['resources/js/availability.js'])
@endpush

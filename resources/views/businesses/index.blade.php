@extends('layouts.public', ['title' => $seo['title']])

@push('head')
<meta name="description" content="{{ $seo['description'] }}">
<link rel="canonical" href="{{ $seo['canonical'] }}">
@if(!empty($seo['og']['image']))
<meta property="og:image" content="{{ $seo['og']['image'] }}">
@endif
@endpush

@section('content')
<div x-data="businessesDiscovery()" x-init="init()" class="min-h-screen">

    {{-- Hero --}}
    <section class="border-b border-slate-800/70 bg-gradient-to-br from-slate-950 via-slate-900 to-slate-950 px-4 py-12 md:px-6 md:py-16">
        <div class="mx-auto max-w-5xl text-center">
            <h1 class="text-3xl font-bold text-white md:text-5xl">Encuentra tu próxima cita</h1>
            <p class="mx-auto mt-3 max-w-2xl text-base text-slate-400 md:text-lg">
                Descubre peluquerías, clínicas, talleres, spas y más. Reserva en línea en segundos.
            </p>
            <div class="mx-auto mt-8 max-w-2xl">
                <div class="relative">
                    <input type="search" x-model.debounce.300ms="filters.search" @input="reload()"
                           placeholder="Buscar por nombre o servicio..."
                           class="w-full rounded-xl border border-slate-700 bg-slate-900/60 py-3 pl-12 pr-4 text-base text-white placeholder-slate-500 focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                </div>
            </div>
        </div>
    </section>

    <div class="mx-auto max-w-7xl px-4 py-8 md:px-6 md:py-12">
        <div class="grid grid-cols-1 gap-8 lg:grid-cols-[260px_1fr]">

            <aside class="lg:sticky lg:top-4 lg:self-start">
                <div class="rounded-xl border border-slate-800 bg-slate-900/40 p-5">
                    <h2 class="text-sm font-bold uppercase tracking-wide text-slate-300">Filtros</h2>

                    <div class="mt-5">
                        <label class="block text-xs font-semibold uppercase tracking-wide text-slate-400">Categoría</label>
                        <div class="mt-2 space-y-1.5">
                            <button @click="setCategory('')"
                                    :class="!filters.category ? 'bg-emerald-600 text-white' : 'bg-slate-800/60 text-slate-300 hover:bg-slate-800'"
                                    class="block w-full rounded-lg px-3 py-2 text-left text-sm font-medium transition">
                                Todas
                            </button>
                            <template x-for="cat in categories" :key="cat.value">
                                <button @click="setCategory(cat.value)"
                                        :class="filters.category === cat.value ? 'bg-emerald-600 text-white' : 'bg-slate-800/60 text-slate-300 hover:bg-slate-800'"
                                        class="block w-full rounded-lg px-3 py-2 text-left text-sm font-medium transition"
                                        x-text="cat.label"></button>
                            </template>
                        </div>
                    </div>

                    <div class="mt-5">
                        <label class="block text-xs font-semibold uppercase tracking-wide text-slate-400">Ciudad</label>
                        <select x-model="filters.location" @change="reload()"
                                class="mt-2 w-full rounded-lg border border-slate-700 bg-slate-900/60 px-3 py-2 text-sm text-white focus:border-emerald-500 focus:outline-none">
                            <option value="">Todas las ciudades</option>
                            <template x-for="city in cities" :key="city">
                                <option :value="city" x-text="city"></option>
                            </template>
                        </select>
                    </div>

                    <div class="mt-5">
                        <label class="block text-xs font-semibold uppercase tracking-wide text-slate-400">Ordenar por</label>
                        <select x-model="filters.sort" @change="reload()"
                                class="mt-2 w-full rounded-lg border border-slate-700 bg-slate-900/60 px-3 py-2 text-sm text-white focus:border-emerald-500 focus:outline-none">
                            <option value="recent">Más recientes</option>
                            <option value="rating">Mejor calificados</option>
                            <option value="name">Nombre A-Z</option>
                        </select>
                    </div>

                    <button @click="resetFilters()"
                            x-show="hasFilters"
                            class="mt-5 w-full rounded-lg border border-slate-700 px-3 py-2 text-sm font-medium text-slate-300 hover:bg-slate-800">
                        Limpiar filtros
                    </button>
                </div>
            </aside>

            <main>
                <div class="mb-4 flex items-center justify-between">
                    <p class="text-sm text-slate-400">
                        <span class="font-semibold text-white" x-text="pagination.total || 0"></span>
                        <span x-text="(pagination.total === 1) ? ' negocio encontrado' : ' negocios encontrados'"></span>
                    </p>
                </div>

                <div x-show="loading" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    <template x-for="i in 6" :key="i">
                        <div class="animate-pulse rounded-xl border border-slate-800 bg-slate-900/40 p-5">
                            <div class="h-32 rounded-lg bg-slate-800"></div>
                            <div class="mt-4 h-4 w-3/4 rounded bg-slate-800"></div>
                            <div class="mt-2 h-3 w-1/2 rounded bg-slate-800"></div>
                        </div>
                    </template>
                </div>

                <div x-show="!loading && businesses.length === 0" class="rounded-xl border border-slate-800 bg-slate-900/40 p-12 text-center">
                    <h3 class="text-lg font-semibold text-slate-300">No encontramos negocios</h3>
                    <p class="mt-1 text-sm text-slate-500">Intenta con otros filtros o limpia la búsqueda.</p>
                    <button @click="resetFilters()" class="mt-6 inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-500">
                        Limpiar filtros
                    </button>
                </div>

                <div x-show="!loading && businesses.length > 0" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    <template x-for="biz in businesses" :key="biz.id">
                        <a :href="biz.urls.detalle"
                           class="group block overflow-hidden rounded-xl border border-slate-800 bg-slate-900/40 transition hover:border-emerald-500/50 hover:bg-slate-900/60">
                            <div class="relative h-36 overflow-hidden bg-gradient-to-br from-emerald-900/40 to-slate-900">
                                <img x-show="biz.logo_url" :src="biz.logo_url" :alt="biz.nombre"
                                     class="h-full w-full object-cover opacity-80 transition group-hover:opacity-100"
                                     x-on:error="$el.style.display='none'"
                                <div x-show="!biz.logo_url" class="flex h-full items-center justify-center text-5xl font-bold text-emerald-300/40"
                                     x-text="biz.nombre.substring(0, 2).toUpperCase()"></div>
                                <div class="absolute right-2 top-2 inline-flex items-center gap-1 rounded-full bg-slate-950/80 px-2 py-1 text-xs font-medium text-white backdrop-blur">
                                    <span x-text="biz.categoria_label"></span>
                                </div>
                            </div>
                            <div class="p-4">
                                <h3 class="text-base font-bold text-white group-hover:text-emerald-300" x-text="biz.nombre"></h3>
                                <p class="mt-1 text-xs text-slate-400" x-text="biz.descripcion"></p>
                                <div class="mt-3 flex items-center justify-between border-t border-slate-800 pt-3">
                                    <div class="flex items-center gap-3 text-xs text-slate-400">
                                        <span x-show="biz.total_sucursales > 0">
                                            <span x-text="biz.total_sucursales + (biz.total_sucursales === 1 ? ' suc.' : ' sucs.')"></span>
                                        </span>
                                        <span x-show="biz.total_servicios > 0">
                                            <span x-text="biz.total_servicios + ' serv.'"></span>
                                        </span>
                                    </div>
                                    <div x-show="biz.calificacion_promedio" class="flex items-center gap-1 text-xs">
                                        <span class="font-semibold text-amber-300" x-text="Number(biz.calificacion_promedio).toFixed(1)"></span>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </template>
                </div>

                <div x-show="!loading && pagination.last_page > 1" class="mt-8 flex items-center justify-between">
                    <button @click="goToPage(pagination.current_page - 1)" :disabled="pagination.current_page <= 1"
                            class="rounded-lg border border-slate-700 bg-slate-800/60 px-4 py-2 text-sm text-slate-200 disabled:opacity-40">
                        « Anterior
                    </button>
                    <span class="text-sm text-slate-400">
                        Página <span x-text="pagination.current_page"></span> de <span x-text="pagination.last_page"></span>
                    </span>
                    <button @click="goToPage(pagination.current_page + 1)" :disabled="pagination.current_page >= pagination.last_page"
                            class="rounded-lg border border-slate-700 bg-slate-800/60 px-4 py-2 text-sm text-slate-200 disabled:opacity-40">
                        Siguiente »
                    </button>
                </div>
            </main>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@vite(['resources/js/businesses.js'])
@endpush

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
    <section class="dot-grid border-b border-ink/10 px-4 py-12 md:px-6 md:py-16">
        <div class="mx-auto max-w-5xl text-center">
            <p class="mb-4 inline-flex items-center gap-2 rounded-full border border-ink/15 bg-paper px-4 py-1.5 text-xs font-semibold uppercase tracking-[0.18em] text-ink-soft">
                <span class="h-1.5 w-1.5 rounded-full bg-terracotta"></span>
                Directorio de negocios
            </p>
            <h1 class="font-display text-3xl font-medium text-ink md:text-5xl">Encuentra tu próxima cita</h1>
            <p class="mx-auto mt-3 max-w-2xl text-base text-ink-soft md:text-lg">
                Descubre peluquerías, clínicas, talleres, spas y más. Reserva en línea en segundos.
            </p>
            <div class="mx-auto mt-8 max-w-2xl">
                <div class="relative">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-ink-soft">
                        <circle cx="10" cy="10" r="6"/><line x1="20" y1="20" x2="14.5" y2="14.5"/>
                    </svg>
                    <input type="search" x-model.debounce.300ms="filters.search" @input="reload()"
                           placeholder="Buscar por nombre o servicio..."
                           class="w-full rounded-xl border-2 border-ink bg-paper py-3 pl-12 pr-4 text-base text-ink placeholder-ink-soft/60 focus:outline-none focus:ring-2 focus:ring-terracotta">
                </div>
            </div>
        </div>
    </section>

    <div class="mx-auto max-w-7xl px-4 py-8 md:px-6 md:py-12">
        <div class="grid grid-cols-1 gap-8 lg:grid-cols-[260px_1fr]">

            <aside class="lg:sticky lg:top-20 lg:self-start">
                <div class="rounded-xl border-2 border-ink bg-paper p-5">
                    <h2 class="text-xs font-bold uppercase tracking-wide text-ink-soft">Filtros</h2>

                    <div class="mt-5">
                        <label class="block text-xs font-semibold uppercase tracking-wide text-ink-soft">Categoría</label>
                        <div class="mt-2 space-y-1.5">
                            <button @click="setCategory('')"
                                    :class="!filters.category ? 'bg-ink text-paper' : 'bg-paper-dark text-ink-soft hover:bg-ink/10'"
                                    class="block w-full rounded-lg px-3 py-2 text-left text-sm font-medium transition">
                                Todas
                            </button>
                            <template x-for="cat in categories" :key="cat.value">
                                <button @click="setCategory(cat.value)"
                                        :class="filters.category === cat.value ? 'bg-ink text-paper' : 'bg-paper-dark text-ink-soft hover:bg-ink/10'"
                                        class="block w-full rounded-lg px-3 py-2 text-left text-sm font-medium transition"
                                        x-text="cat.label"></button>
                            </template>
                        </div>
                    </div>

                    <div class="mt-5">
                        <label class="block text-xs font-semibold uppercase tracking-wide text-ink-soft">Ciudad</label>
                        <select x-model="filters.location" @change="reload()"
                                class="mt-2 w-full rounded-lg border-2 border-ink/20 bg-paper px-3 py-2 text-sm text-ink focus:border-terracotta focus:outline-none">
                            <option value="">Todas las ciudades</option>
                            <template x-for="city in cities" :key="city">
                                <option :value="city" x-text="city"></option>
                            </template>
                        </select>
                    </div>

                    <div class="mt-5">
                        <label class="block text-xs font-semibold uppercase tracking-wide text-ink-soft">Ordenar por</label>
                        <select x-model="filters.sort" @change="reload()"
                                class="mt-2 w-full rounded-lg border-2 border-ink/20 bg-paper px-3 py-2 text-sm text-ink focus:border-terracotta focus:outline-none">
                            <option value="recent">Más recientes</option>
                            <option value="rating">Mejor calificados</option>
                            <option value="name">Nombre A-Z</option>
                        </select>
                    </div>

                    <button @click="resetFilters()"
                            x-show="hasFilters"
                            class="mt-5 w-full rounded-lg border-2 border-ink/20 px-3 py-2 text-sm font-medium text-ink-soft hover:bg-paper-dark">
                        Limpiar filtros
                    </button>
                </div>
            </aside>

            <main>
                <div class="mb-4 flex items-center justify-between">
                    <p class="text-sm text-ink-soft">
                        <span class="font-semibold text-ink" x-text="pagination.total || 0"></span>
                        <span x-text="(pagination.total === 1) ? ' negocio encontrado' : ' negocios encontrados'"></span>
                    </p>
                </div>

                <div x-show="loading" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    <template x-for="i in 6" :key="i">
                        <div class="animate-pulse rounded-xl border-2 border-ink/10 bg-paper-dark p-5">
                            <div class="h-32 rounded-lg bg-ink/10"></div>
                            <div class="mt-4 h-4 w-3/4 rounded bg-ink/10"></div>
                            <div class="mt-2 h-3 w-1/2 rounded bg-ink/10"></div>
                        </div>
                    </template>
                </div>

                <div x-show="!loading && businesses.length === 0" class="rounded-xl border-2 border-dashed border-ink/25 bg-paper-dark p-12 text-center">
                    <h3 class="font-display text-lg text-ink">No encontramos negocios</h3>
                    <p class="mt-1 text-sm text-ink-soft">Intenta con otros filtros o limpia la búsqueda.</p>
                    <button @click="resetFilters()" class="mt-6 inline-flex items-center gap-2 rounded-full bg-ink px-4 py-2 text-sm font-medium text-paper hover:bg-terracotta-dark">
                        Limpiar filtros
                    </button>
                </div>

                <div x-show="!loading && businesses.length > 0" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    <template x-for="biz in businesses" :key="biz.id">
                        <a :href="biz.urls.detalle"
                           class="group block overflow-hidden rounded-xl border-2 border-ink/15 bg-paper transition hover:-translate-y-0.5 hover:border-ink hover:shadow-[4px_4px_0_0_rgba(27,32,48,1)]">
                            <div class="relative h-36 overflow-hidden border-b border-dashed border-ink/20 bg-paper-dark">
                                <img x-show="biz.logo_url" :src="biz.logo_url" :alt="biz.nombre"
                                     class="h-full w-full object-cover transition group-hover:scale-105"
                                     x-on:error="$el.style.display='none'">
                                <div x-show="!biz.logo_url" class="flex h-full items-center justify-center font-display text-5xl font-semibold text-ink/15"
                                     x-text="biz.nombre.substring(0, 2).toUpperCase()"></div>
                                <div class="absolute right-2 top-2 inline-flex items-center gap-1 rounded-full bg-ink px-2 py-1 text-xs font-medium text-paper">
                                    <span x-text="biz.categoria_label"></span>
                                </div>
                            </div>
                            <div class="p-4">
                                <h3 class="font-display text-base font-semibold text-ink group-hover:text-terracotta-dark" x-text="biz.nombre"></h3>
                                <p class="mt-1 text-xs text-ink-soft" x-text="biz.descripcion"></p>
                                <div class="mt-3 flex items-center justify-between border-t border-dashed border-ink/20 pt-3">
                                    <div class="flex items-center gap-3 text-xs text-ink-soft">
                                        <span x-show="biz.total_sucursales > 0">
                                            <span x-text="biz.total_sucursales + (biz.total_sucursales === 1 ? ' suc.' : ' sucs.')"></span>
                                        </span>
                                        <span x-show="biz.total_servicios > 0">
                                            <span x-text="biz.total_servicios + ' serv.'"></span>
                                        </span>
                                    </div>
                                    <div x-show="biz.calificacion_promedio" class="flex items-center gap-1 text-xs">
                                        <span class="font-semibold text-terracotta-dark" x-text="Number(biz.calificacion_promedio).toFixed(1)"></span>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </template>
                </div>

                <div x-show="!loading && pagination.last_page > 1" class="mt-8 flex items-center justify-between">
                    <button @click="goToPage(pagination.current_page - 1)" :disabled="pagination.current_page <= 1"
                            class="rounded-full border-2 border-ink px-4 py-2 text-sm font-medium text-ink disabled:opacity-30">
                        « Anterior
                    </button>
                    <span class="text-sm text-ink-soft">
                        Página <span x-text="pagination.current_page"></span> de <span x-text="pagination.last_page"></span>
                    </span>
                    <button @click="goToPage(pagination.current_page + 1)" :disabled="pagination.current_page >= pagination.last_page"
                            class="rounded-full border-2 border-ink px-4 py-2 text-sm font-medium text-ink disabled:opacity-30">
                        Siguiente »
                    </button>
                </div>
            </main>
        </div>
    </div>
</div>
@endsection

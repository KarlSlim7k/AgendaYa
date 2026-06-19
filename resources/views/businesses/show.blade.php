@extends('layouts.public', ['title' => $seo['title']])

@push('head')
<meta name="description" content="{{ $seo['description'] }}">
<link rel="canonical" href="{{ $seo['canonical'] }}">
<meta property="og:type" content="{{ $seo['og']['type'] ?? 'website' }}">
<meta property="og:title" content="{{ $seo['og']['title'] ?? $seo['title'] }}">
<meta property="og:description" content="{{ $seo['og']['description'] ?? $seo['description'] }}">
<meta property="og:url" content="{{ $seo['og']['url'] ?? $seo['canonical'] }}">
@if(!empty($seo['og']['site_name']))<meta property="og:site_name" content="{{ $seo['og']['site_name'] }}">@endif
@if(!empty($seo['og']['locale']))<meta property="og:locale" content="{{ $seo['og']['locale'] }}">@endif
@if(!empty($seo['og']['image']))<meta property="og:image" content="{{ $seo['og']['image'] }}">@endif
<meta name="twitter:card" content="{{ $seo['twitter']['card'] ?? 'summary_large_image' }}">
<meta name="twitter:title" content="{{ $seo['twitter']['title'] ?? $seo['title'] }}">
<meta name="twitter:description" content="{{ $seo['twitter']['description'] ?? $seo['description'] }}">
@if(!empty($seo['og']['image']))<meta name="twitter:image" content="{{ $seo['og']['image'] }}">@endif
@if($seo['json_ld'])
<script type="application/ld+json">{!! json_encode($seo['json_ld'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endif
@endpush

@section('content')
<div x-data="businessDetail('{{ $slug }}')" x-init="init()" class="min-h-screen">
    {{-- Hero --}}
    <section class="border-b border-slate-800/70 bg-gradient-to-br from-slate-950 via-slate-900 to-slate-950 px-4 py-12 md:px-6 md:py-16">
        <div class="mx-auto max-w-5xl">
            <div class="flex flex-col gap-6 sm:flex-row sm:items-start">
                <div class="flex h-24 w-24 shrink-0 items-center justify-center rounded-2xl bg-emerald-600/20 text-3xl font-bold text-emerald-300 ring-1 ring-emerald-500/30"
                     x-show="business && !business.logo_url">
                    <span x-text="business ? business.nombre.substring(0,2).toUpperCase() : ''"></span>
                </div>
                <img x-show="business && business.logo_url" :src="business ? business.logo_url : ''"
                     class="h-24 w-24 shrink-0 rounded-2xl object-cover ring-1 ring-slate-700"
                     :alt="business ? business.nombre : ''">

                <div class="flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span x-show="business" class="inline-flex items-center rounded-full bg-emerald-600/20 px-3 py-1 text-xs font-semibold text-emerald-300"
                              x-text="business ? business.categoria_label : ''"></span>
                        <span x-show="business && business.calificacion_promedio" class="inline-flex items-center gap-1 rounded-full bg-amber-500/20 px-3 py-1 text-xs font-semibold text-amber-300">
                            <svg class="h-3 w-3" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.176 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                            <span x-text="business ? Number(business.calificacion_promedio).toFixed(1) : ''"></span>
                            <span class="text-amber-300/70" x-text="business && business.total_resenas ? '(' + business.total_resenas + ')' : ''"></span>
                        </span>
                    </div>
                    <h1 x-show="business" class="mt-3 text-3xl font-bold text-white md:text-4xl" x-text="business ? business.nombre : 'Cargando...'"></h1>
                    <p x-show="business && business.descripcion" class="mt-2 text-base text-slate-400" x-text="business ? business.descripcion : ''"></p>

                    <div x-show="business && business.horario_general" class="mt-3 flex items-center gap-1.5 text-sm text-slate-300">
                        <svg class="h-4 w-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span x-text="business ? business.horario_general : ''"></span>
                    </div>

                    <div class="mt-6 flex flex-wrap gap-3">
                        <a x-show="business" :href="business ? business.urls.reservar : '#'"
                           class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-emerald-600/30 transition hover:bg-emerald-500">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            Reservar cita
                        </a>
                        <a x-show="business && business.telefono" :href="business && business.telefono ? 'tel:' + business.telefono : '#'"
                           class="inline-flex items-center gap-2 rounded-lg border border-slate-700 bg-slate-800/60 px-5 py-2.5 text-sm font-medium text-slate-200 hover:bg-slate-800">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                            Llamar
                        </a>
                        <a x-show="business && business.sitio_web" :href="business ? business.sitio_web : '#'" target="_blank" rel="noopener"
                           class="inline-flex items-center gap-2 rounded-lg border border-slate-700 bg-slate-800/60 px-5 py-2.5 text-sm font-medium text-slate-200 hover:bg-slate-800">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/></svg>
                            Sitio web
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Contenido --}}
    <div class="mx-auto max-w-5xl px-4 py-10 md:px-6 md:py-14">

        {{-- Loading --}}
        <div x-show="loading" class="space-y-4">
            <div class="animate-pulse h-40 rounded-xl bg-slate-800/60"></div>
            <div class="animate-pulse h-32 rounded-xl bg-slate-800/60"></div>
        </div>

        {{-- Not found --}}
        <div x-show="!loading && notFound" class="rounded-xl border border-amber-500/30 bg-amber-500/10 p-8 text-center">
            <h2 class="text-lg font-semibold text-amber-200">Negocio no encontrado</h2>
            <p class="mt-1 text-sm text-amber-300/80">El negocio que buscas no est&aacute; disponible o ya no existe.</p>
            <a href="{{ url('/negocios') }}" class="mt-6 inline-flex items-center gap-2 rounded-lg bg-amber-600 px-4 py-2 text-sm font-medium text-white hover:bg-amber-500">
                Ver todos los negocios
            </a>
        </div>

        <div x-show="!loading && !notFound" class="grid grid-cols-1 gap-8 lg:grid-cols-3">
            <main class="lg:col-span-2 space-y-8">

                {{-- Sobre --}}
                <section x-show="business && business.descripcion">
                    <h2 class="text-xl font-bold text-white">Acerca de</h2>
                    <p class="mt-2 text-slate-300" x-text="business ? business.descripcion : ''"></p>
                </section>

                {{-- Servicios --}}
                <section x-show="business && business.servicios && business.servicios.length > 0">
                    <h2 class="text-xl font-bold text-white">Servicios</h2>
                    <p class="mt-1 text-sm text-slate-400">Reserva cualquiera de estos servicios</p>
                    <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <template x-for="serv in (business ? business.servicios : [])" :key="serv.id">
                            <div class="rounded-xl border border-slate-800 bg-slate-900/40 p-4 transition hover:border-emerald-500/50">
                                <h3 class="font-semibold text-white" x-text="serv.nombre"></h3>
                                <p x-show="serv.descripcion" class="mt-1 line-clamp-2 text-xs text-slate-400" x-text="serv.descripcion"></p>
                                <div class="mt-3 flex items-center justify-between">
                                    <div>
                                        <span class="text-lg font-bold text-emerald-400" x-text="serv.precio_formato"></span>
                                        <span class="ml-2 text-xs text-slate-500" x-text="serv.duracion_minutos + ' min'"></span>
                                    </div>
                                    <span x-show="serv.requiere_confirmacion" class="text-xs text-amber-400">Requiere confirmaci&oacute;n</span>
                                </div>
                            </div>
                        </template>
                    </div>
                    <a x-show="business" :href="business ? business.urls.reservar : '#'"
                       class="mt-6 inline-flex w-full items-center justify-center gap-2 rounded-lg bg-emerald-600 px-5 py-3 text-base font-semibold text-white shadow-lg shadow-emerald-600/30 transition hover:bg-emerald-500">
                        Continuar y reservar
                    </a>
                </section>

                {{-- Sin servicios --}}
                <section x-show="business && (!business.servicios || business.servicios.length === 0)" class="rounded-xl border border-slate-800 bg-slate-900/40 p-6 text-center">
                    <p class="text-sm text-slate-400">Este negocio a&uacute;n no ha publicado sus servicios.</p>
                    <p class="mt-1 text-xs text-slate-500">Cont&aacute;ctalos directamente para reservar.</p>
                </section>
            </main>

            <aside class="lg:sticky lg:top-4 lg:self-start space-y-6">

                {{-- Sucursales --}}
                <div x-show="business && business.sucursales && business.sucursales.length > 0" class="rounded-xl border border-slate-800 bg-slate-900/40 p-5">
                    <h3 class="text-sm font-bold uppercase tracking-wide text-slate-300">
                        Sucursales (<span x-text="business ? business.sucursales.length : 0"></span>)
                    </h3>
                    <div class="mt-3 space-y-3">
                        <template x-for="loc in (business ? business.sucursales : [])" :key="loc.id">
                            <div class="rounded-lg border border-slate-800/60 bg-slate-950/50 p-3">
                                <h4 class="font-semibold text-white" x-text="loc.nombre"></h4>
                                <p class="mt-1 flex items-start gap-1.5 text-xs text-slate-400">
                                    <svg class="mt-0.5 h-3 w-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/></svg>
                                    <span x-text="loc.direccion + ', ' + loc.ciudad + ', ' + loc.estado"></span>
                                </p>
                                <p x-show="loc.telefono" class="mt-1 flex items-center gap-1.5 text-xs text-slate-400">
                                    <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                    <span x-text="loc.telefono"></span>
                                </p>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Info de contacto --}}
                <div class="rounded-xl border border-slate-800 bg-slate-900/40 p-5">
                    <h3 class="text-sm font-bold uppercase tracking-wide text-slate-300">Contacto</h3>
                    <div class="mt-3 space-y-2 text-sm">
                        <p x-show="business && business.telefono" class="flex items-center gap-2 text-slate-300">
                            <svg class="h-4 w-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                            <span x-text="business ? business.telefono : ''"></span>
                        </p>
                        <p x-show="business && business.email" class="flex items-center gap-2 text-slate-300">
                            <svg class="h-4 w-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                            <span class="text-xs" x-text="business ? business.email : ''"></span>
                        </p>
                    </div>
                </div>

                {{-- CTA --}}
                <div class="rounded-xl border border-emerald-500/30 bg-emerald-500/10 p-5">
                    <h3 class="text-sm font-bold text-emerald-200">&iquest;Listo para reservar?</h3>
                    <p class="mt-1 text-xs text-emerald-300/80">Elige servicio, sucursal, empleado y horario.</p>
                    <a x-show="business" :href="business ? business.urls.reservar : '#'"
                       class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-500">
                        Reservar ahora
                    </a>
                </div>
            </aside>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@vite(['resources/js/businesses.js'])
@endpush

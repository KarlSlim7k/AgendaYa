@extends('layouts.public', ['title' => 'Notificaciones - AgendaYa'])

@section('content')
<meta name="csrf-token" content="{{ csrf_token() }}">

<div x-data="notificationsCenter()" x-init="init()" class="min-h-screen">
    <div class="mx-auto max-w-4xl px-4 py-8 md:px-6 md:py-10">

        {{-- Header --}}
        <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-3xl font-bold text-white">Notificaciones</h1>
                <p class="mt-1 text-sm text-slate-400">
                    <span x-show="unreadCount > 0">
                        Tienes <span class="font-semibold text-emerald-300" x-text="unreadCount"></span>
                        <span x-text="unreadCount === 1 ? ' notificaci\u00f3n sin leer' : ' notificaciones sin leer'"></span>
                    </span>
                    <span x-show="unreadCount === 0">Todo al d\u00eda</span>
                </p>
            </div>
            <div class="flex gap-2">
                <button @click="markAllRead()" :disabled="unreadCount === 0 || loading"
                        class="inline-flex items-center gap-2 rounded-lg border border-slate-700 bg-slate-800/60 px-4 py-2 text-sm font-medium text-slate-200 hover:bg-slate-800 disabled:opacity-40">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    Marcar todas le\u00eddas
                </button>
                <button @click="showPreferences = !showPreferences"
                        class="inline-flex items-center gap-2 rounded-lg border border-slate-700 bg-slate-800/60 px-4 py-2 text-sm font-medium text-slate-200 hover:bg-slate-800">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    Preferencias
                </button>
            </div>
        </div>

        {{-- Filtros --}}
        <div class="mb-4 flex gap-2 border-b border-slate-800">
            <template x-for="f in filters" :key="f.value">
                <button @click="setFilter(f.value)"
                        :class="currentFilter === f.value ? 'border-emerald-500 text-emerald-300' : 'border-transparent text-slate-400 hover:text-slate-200'"
                        class="border-b-2 px-4 py-2 text-sm font-medium transition">
                    <span x-text="f.label"></span>
                    <span x-show="f.count !== undefined" class="ml-1 rounded-full bg-slate-800 px-2 py-0.5 text-xs" x-text="f.count"></span>
                </button>
            </template>
        </div>

        {{-- Preferences panel --}}
        <div x-show="showPreferences" x-cloak class="mb-6 rounded-xl border border-slate-800 bg-slate-900/40 p-5">
            <h3 class="text-base font-bold text-white">Preferencias de notificaci\u00f3n</h3>
            <p class="mt-1 text-xs text-slate-400">Elige cu\u00e1ndo quieres recibir emails.</p>
            <div class="mt-4 space-y-3">
                <template x-for="pref in preferencesList" :key="pref.key">
                    <label class="flex items-center justify-between rounded-lg border border-slate-800 bg-slate-900/40 px-4 py-3">
                        <div>
                            <p class="text-sm font-medium text-white" x-text="pref.label"></p>
                            <p class="text-xs text-slate-400" x-text="pref.description"></p>
                        </div>
                        <button type="button" @click="togglePreference(pref.key)"
                                :class="preferences[pref.key] ? 'bg-emerald-600' : 'bg-slate-700'"
                                class="relative h-6 w-11 rounded-full transition">
                            <span :class="preferences[pref.key] ? 'translate-x-6' : 'translate-x-1'"
                                  class="absolute top-0.5 left-0.5 h-5 w-5 rounded-full bg-white transition"></span>
                        </button>
                    </label>
                </template>
            </div>
            <div class="mt-4 flex justify-end">
                <button @click="savePreferences()" :disabled="savingPrefs"
                        class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-500 disabled:opacity-50">
                    <span x-show="!savingPrefs">Guardar preferencias</span>
                    <span x-show="savingPrefs">Guardando...</span>
                </button>
            </div>
        </div>

        {{-- Loading --}}
        <div x-show="loading" class="space-y-3">
            <template x-for="i in 4" :key="i">
                <div class="animate-pulse rounded-xl border border-slate-800 bg-slate-900/40 p-4">
                    <div class="h-4 w-3/4 rounded bg-slate-800"></div>
                    <div class="mt-2 h-3 w-1/2 rounded bg-slate-800"></div>
                </div>
            </template>
        </div>

        {{-- Empty --}}
        <div x-show="!loading && notifications.length === 0" class="rounded-xl border border-slate-800 bg-slate-900/40 p-12 text-center">
            <svg class="mx-auto mb-4 h-12 w-12 text-slate-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
            <h3 class="text-base font-semibold text-slate-300">No hay notificaciones</h3>
            <p class="mt-1 text-sm text-slate-500">Cuando recibas notificaciones aparecer\u00e1n aqu\u00ed.</p>
        </div>

        {{-- List --}}
        <div x-show="!loading && notifications.length > 0" class="space-y-2">
            <template x-for="notif in groupedNotifications" :key="notif.id">
                <div :class="notif.is_unread ? 'border-emerald-500/30 bg-slate-900/60' : 'border-slate-800 bg-slate-900/30'"
                     class="group flex items-start gap-4 rounded-xl border p-4 transition hover:border-slate-700">
                    <div :class="iconBgClass(notif.color)"
                         class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="iconPath(notif.icon)"/>
                        </svg>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 :class="notif.is_unread ? 'text-white' : 'text-slate-300'" class="text-sm font-semibold" x-text="notif.titulo"></h3>
                            <span x-show="notif.is_unread" class="inline-block h-2 w-2 rounded-full bg-emerald-400"></span>
                            <span class="text-xs text-slate-500" x-text="notif.created_at_human"></span>
                        </div>
                        <p class="mt-1 text-sm text-slate-400" x-text="notif.mensaje"></p>
                        <div class="mt-2 flex items-center gap-2">
                            <a x-show="notif.link" :href="notif.link"
                               class="text-xs font-medium text-emerald-400 hover:text-emerald-300">
                                Ver cita &rarr;
                            </a>
                            <button x-show="notif.is_unread" @click="markAsRead(notif.id)"
                                    class="text-xs font-medium text-slate-500 hover:text-slate-300">
                                Marcar le\u00edda
                            </button>
                        </div>
                    </div>
                </div>
            </template>
        </div>

        {{-- Pagination --}}
        <div x-show="!loading && pagination.last_page > 1" class="mt-6 flex items-center justify-between">
            <button @click="goToPage(pagination.current_page - 1)" :disabled="pagination.current_page <= 1"
                    class="rounded-lg border border-slate-700 bg-slate-800/60 px-3 py-1.5 text-sm text-slate-200 disabled:opacity-40">
                &laquo; Anterior
            </button>
            <span class="text-sm text-slate-400">
                P\u00e1gina <span x-text="pagination.current_page"></span> de <span x-text="pagination.last_page"></span>
            </span>
            <button @click="goToPage(pagination.current_page + 1)" :disabled="pagination.current_page >= pagination.last_page"
                    class="rounded-lg border border-slate-700 bg-slate-800/60 px-3 py-1.5 text-sm text-slate-200 disabled:opacity-40">
                Siguiente &raquo;
            </button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@vite(['resources/js/notifications.js'])
@endpush

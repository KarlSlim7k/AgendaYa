{{--
    Partial: notification-bell
    Campana con badge + dropdown para el header autenticado.
    Polling cada 30s al endpoint /api/v1/my/notifications/unread-count.
--}}
@auth
<div x-data="notificationBell()" x-init="init()" class="relative">
    <button @click="open = !open" @click.outside="open = false"
            class="relative rounded-lg p-2 text-slate-400 transition hover:bg-slate-800/60 hover:text-white">
        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
        <span x-show="unreadCount > 0"
              x-text="unreadCount > 99 ? '99+' : unreadCount"
              class="absolute right-1 top-1 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-rose-500 px-1 text-[10px] font-bold text-white"></span>
    </button>

    {{-- Dropdown --}}
    <div x-show="open" x-cloak
         x-transition.opacity
         class="absolute right-0 z-50 mt-2 w-80 rounded-xl border border-slate-800 bg-slate-900 shadow-2xl">
        <div class="flex items-center justify-between border-b border-slate-800 px-4 py-3">
            <h3 class="text-sm font-bold text-white">Notificaciones</h3>
            <button @click="markAllRead()" x-show="unreadCount > 0"
                    class="text-xs text-emerald-400 hover:text-emerald-300">
                Marcar le&iacute;das
            </button>
        </div>

        <div class="max-h-96 overflow-y-auto">
            <div x-show="loading" class="p-4 text-center text-xs text-slate-500">Cargando...</div>

            <div x-show="!loading && recent.length === 0" class="p-8 text-center text-sm text-slate-500">
                Sin notificaciones
            </div>

            <template x-for="n in recent" :key="n.id">
                <a :href="n.link || '#'" @click="markAsRead(n.id)"
                   :class="n.is_unread ? 'bg-slate-800/60' : ''"
                   class="flex items-start gap-3 border-b border-slate-800/60 px-4 py-3 transition hover:bg-slate-800">
                    <div :class="iconBgClass(n.color)" class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="iconPath(n.icon)"/>
                        </svg>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p :class="n.is_unread ? 'font-semibold text-white' : 'text-slate-300'" class="text-xs" x-text="n.titulo"></p>
                        <p class="mt-0.5 line-clamp-2 text-xs text-slate-500" x-text="n.mensaje"></p>
                        <p class="mt-1 text-[10px] text-slate-600" x-text="n.created_at_human"></p>
                    </div>
                    <span x-show="n.is_unread" class="mt-2 h-2 w-2 shrink-0 rounded-full bg-emerald-400"></span>
                </a>
            </template>
        </div>

        <a href="{{ route('notifications.index') }}"
           class="block border-t border-slate-800 px-4 py-3 text-center text-sm font-medium text-emerald-400 hover:bg-slate-800/60 hover:text-emerald-300">
            Ver todas las notificaciones
        </a>
    </div>
</div>
@endauth

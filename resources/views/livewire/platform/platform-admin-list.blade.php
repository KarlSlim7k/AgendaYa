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

    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-lg font-bold text-white">Administradores de Plataforma</h2>
            <p class="text-sm text-slate-400">Gestiona los usuarios con acceso al panel de administración global</p>
        </div>
        <a href="{{ route('admin.platform.admins.create') }}"
           class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-indigo-700">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
            </svg>
            Nuevo Admin
        </a>
    </div>

    <div class="rounded-xl border border-slate-700 bg-slate-800/50 p-4">
        <label for="padmin-search" class="block text-xs font-semibold uppercase tracking-wide text-slate-400 mb-1.5">Buscar</label>
        <input type="text" id="padmin-search" wire:model.live="search" placeholder="Nombre o email..."
               class="w-full rounded-lg border border-slate-600 bg-slate-900/60 px-3 py-2.5 text-sm text-white placeholder-slate-500 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-700 bg-slate-800/50">
        <div class="overflow-x-auto">
            <table class="min-w-full">
                <thead>
                    <tr class="border-b border-slate-700">
                        <th class="px-6 py-3 text-left text-[10px] font-bold uppercase tracking-widest text-slate-500">Admin</th>
                        <th class="px-6 py-3 text-left text-[10px] font-bold uppercase tracking-widest text-slate-500">Email</th>
                        <th class="px-6 py-3 text-left text-[10px] font-bold uppercase tracking-widest text-slate-500">Desde</th>
                        <th class="px-6 py-3 text-right text-[10px] font-bold uppercase tracking-widest text-slate-500">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-700/60">
                    @forelse($admins as $admin)
                        <tr wire:key="admin-{{ $admin->user_id }}" class="transition hover:bg-slate-700/30">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-indigo-500/20 text-sm font-bold text-indigo-300 ring-1 ring-indigo-500/20">
                                        {{ strtoupper(substr($admin->nombre ?? 'U', 0, 1) . substr($admin->apellidos ?? '', 0, 1)) }}
                                    </div>
                                    <p class="text-sm font-semibold text-white">{{ $admin->nombre ?? 'Sin nombre' }} {{ $admin->apellidos ?? '' }}</p>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <p class="text-sm text-slate-300">{{ $admin->email }}</p>
                            </td>
                            <td class="px-6 py-4">
                                <p class="text-sm text-slate-400">{{ $admin->created_at ? \Carbon\Carbon::parse($admin->created_at)->isoFormat('D MMM Y') : '-' }}</p>
                            </td>
                            <td class="px-6 py-4 text-right">
                                @if($admin->user_id !== auth()->id())
                                    <button wire:click="removeAdmin({{ $admin->user_id }})"
                                            wire:confirm="¿Seguro que deseas remover a este administrador?"
                                            class="rounded-lg border border-rose-500/30 bg-rose-500/10 px-3 py-1.5 text-xs font-medium text-rose-300 transition hover:bg-rose-500/20">
                                        Remover
                                    </button>
                                @else
                                    <span class="text-xs text-slate-500">Tú</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-14 text-center">
                                <div class="flex flex-col items-center">
                                    <div class="rounded-full bg-slate-700/60 p-5">
                                        <svg class="h-10 w-10 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        </svg>
                                    </div>
                                    <p class="mt-4 text-sm font-semibold text-slate-300">Sin administradores</p>
                                    <p class="mt-1 text-xs text-slate-500">Crea un nuevo administrador de plataforma.</p>
                                    <a href="{{ route('admin.platform.admins.create') }}"
                                       class="mt-4 rounded-lg bg-indigo-600/20 px-4 py-2 text-xs font-semibold text-indigo-300 transition hover:bg-indigo-600/30">
                                        Nuevo Admin
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="flex items-center gap-2">
        <a href="{{ route('admin.dashboard') }}"
           class="rounded-lg border border-slate-700 px-4 py-2 text-sm font-medium text-slate-300 transition hover:bg-slate-800 hover:text-white">
            Volver al Dashboard
        </a>
    </div>
</div>

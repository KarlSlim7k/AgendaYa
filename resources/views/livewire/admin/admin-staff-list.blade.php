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
            <h2 class="text-lg font-bold text-white">Staff Management</h2>
            <p class="text-sm text-slate-400">Gestiona usuarios y roles en todas las sucursales</p>
        </div>
        <a href="{{ route('business.admin.staff.create') }}"
           class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-700">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
            </svg>
            Agregar Usuario
        </a>
    </div>

    <div class="rounded-xl border border-slate-800 bg-slate-900/60 p-4">
        <label for="astaff-search" class="block text-xs font-semibold uppercase tracking-wide text-slate-400 mb-1.5">Buscar</label>
        <input type="text" id="astaff-search" wire:model.live="search" placeholder="Nombre o email..."
               class="w-full rounded-lg border border-slate-700 bg-slate-900/40 px-3 py-2.5 text-sm text-white placeholder-slate-500 focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-800 bg-slate-900/60">
        <div class="overflow-x-auto">
            <table class="min-w-full">
                <thead>
                    <tr class="border-b border-slate-800">
                        <th class="px-6 py-3 text-left text-[10px] font-bold uppercase tracking-widest text-slate-500">Usuario</th>
                        <th class="px-6 py-3 text-left text-[10px] font-bold uppercase tracking-widest text-slate-500">Email</th>
                        <th class="px-6 py-3 text-left text-[10px] font-bold uppercase tracking-widest text-slate-500">Sucursal</th>
                        <th class="px-6 py-3 text-left text-[10px] font-bold uppercase tracking-widest text-slate-500">Rol</th>
                        <th class="px-6 py-3 text-left text-[10px] font-bold uppercase tracking-widest text-slate-500">Asignado</th>
                        <th class="px-6 py-3 text-right text-[10px] font-bold uppercase tracking-widest text-slate-500">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    @forelse($staff as $member)
                        <tr wire:key="staff-{{ $member->id }}" class="transition hover:bg-slate-800/30">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-emerald-500/20 text-sm font-bold text-emerald-300 ring-1 ring-emerald-500/20">
                                        {{ strtoupper(substr($member->user?->nombre ?? 'U', 0, 1) . substr($member->user?->apellidos ?? '', 0, 1)) }}
                                    </div>
                                    <p class="text-sm font-semibold text-white">{{ $member->user?->nombre ?? 'Sin nombre' }} {{ $member->user?->apellidos ?? '' }}</p>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <p class="text-sm text-slate-300">{{ $member->user?->email ?? '' }}</p>
                            </td>
                            <td class="px-6 py-4">
                                <span class="rounded-full bg-slate-700/40 px-2.5 py-0.5 text-xs text-slate-300">
                                    {{ $member->location?->nombre ?? 'Todas' }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <select wire:change="changeRole({{ $member->id }}, $event.target.value)"
                                        aria-label="Cambiar rol de {{ $member->user?->nombre ?? 'usuario' }}"
                                        class="rounded-lg border border-slate-700 bg-slate-800/80 px-2 py-1 text-xs text-white focus:border-emerald-500 focus:outline-none">
                                    @foreach($availableRoles as $role)
                                        <option value="{{ $role['id'] }}" {{ $member->role_id === $role['id'] ? 'selected' : '' }}>
                                            {{ $role['display_name'] }}
                                        </option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="px-6 py-4">
                                <p class="text-sm text-slate-400">{{ $member->asignado_el ? \Carbon\Carbon::parse($member->asignado_el)->isoFormat('D MMM Y') : '-' }}</p>
                            </td>
                            <td class="px-6 py-4 text-right">
                                @if($member->role?->nivel_jerarquia < 3)
                                    <button wire:click="removeStaff({{ $member->id }})"
                                            wire:confirm="¿Seguro que deseas remover a este usuario?"
                                            class="rounded-lg border border-rose-500/30 bg-rose-500/10 px-3 py-1.5 text-xs font-medium text-rose-300 transition hover:bg-rose-500/20">
                                        Remover
                                    </button>
                                @else
                                    <span class="text-xs text-slate-600">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-14 text-center">
                                <div class="flex flex-col items-center">
                                    <div class="rounded-full bg-slate-800/60 p-5">
                                        <svg class="h-10 w-10 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        </svg>
                                    </div>
                                    <p class="mt-4 text-sm font-semibold text-slate-300">Sin usuarios asignados</p>
                                    <p class="mt-1 text-xs text-slate-500">Agrega personal a las sucursales.</p>
                                    <a href="{{ route('business.admin.staff.create') }}"
                                       class="mt-4 rounded-lg bg-emerald-600/20 px-4 py-2 text-xs font-semibold text-emerald-300 transition hover:bg-emerald-600/30">
                                        Agregar Usuario
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-lg font-bold text-white">Agregar Usuario</h2>
            <p class="text-sm text-slate-400">Agrega un nuevo miembro al negocio</p>
        </div>
        <a href="{{ route('business.admin.staff') }}"
           class="inline-flex items-center gap-2 rounded-lg border border-slate-700 px-4 py-2 text-sm font-medium text-slate-400 transition hover:bg-slate-800 hover:text-white">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            Volver
        </a>
    </div>

    @if(session('message'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 3000)"
             class="rounded-xl border border-emerald-500/20 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300">
            {{ session('message') }}
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-xl border border-rose-500/20 bg-rose-500/10 px-4 py-3 text-sm text-rose-300">
            {{ session('error') }}
        </div>
    @endif

    <form wire:submit="save" class="space-y-6">
        <div class="rounded-xl border border-slate-800 bg-slate-900/60 p-6">
            <h3 class="mb-5 text-sm font-semibold uppercase tracking-widest text-slate-400">Datos del Usuario</h3>

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                <div class="md:col-span-2">
                    <label for="nombre" class="block text-xs font-semibold uppercase tracking-wide text-slate-400 mb-1.5">
                        Nombre <span class="text-rose-400">*</span>
                    </label>
                    <input type="text" id="nombre" wire:model="nombre"
                           class="w-full rounded-lg border border-slate-700 bg-slate-900/40 px-3 py-2.5 text-sm text-white placeholder-slate-500 focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500"
                           placeholder="Nombre completo">
                    @error('nombre') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="email" class="block text-xs font-semibold uppercase tracking-wide text-slate-400 mb-1.5">
                        Email <span class="text-rose-400">*</span>
                    </label>
                    <input type="email" id="email" wire:model="email"
                           class="w-full rounded-lg border border-slate-700 bg-slate-900/40 px-3 py-2.5 text-sm text-white placeholder-slate-500 focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500"
                           placeholder="correo@ejemplo.com">
                    @error('email') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="telefono" class="block text-xs font-semibold uppercase tracking-wide text-slate-400 mb-1.5">
                        Teléfono
                    </label>
                    <input type="text" id="telefono" wire:model="telefono"
                           class="w-full rounded-lg border border-slate-700 bg-slate-900/40 px-3 py-2.5 text-sm text-white placeholder-slate-500 focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500"
                           placeholder="+52 55 1234 5678">
                    @error('telefono') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        <div class="rounded-xl border border-slate-800 bg-slate-900/60 p-6">
            <h3 class="mb-5 text-sm font-semibold uppercase tracking-widest text-slate-400">Ubicación y Rol</h3>

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                <div>
                    <label for="locationId" class="block text-xs font-semibold uppercase tracking-wide text-slate-400 mb-1.5">
                        Sucursal <span class="text-rose-400">*</span>
                    </label>
                    <select id="locationId" wire:model="locationId"
                            class="w-full rounded-lg border border-slate-700 bg-slate-900/40 px-3 py-2.5 text-sm text-white focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                        <option value="" class="bg-slate-900">Seleccionar sucursal</option>
                        @foreach($allLocations as $loc)
                            <option value="{{ $loc['id'] }}" class="bg-slate-900">{{ $loc['nombre'] }}</option>
                        @endforeach
                    </select>
                    @error('locationId') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="roleName" class="block text-xs font-semibold uppercase tracking-wide text-slate-400 mb-1.5">
                        Rol <span class="text-rose-400">*</span>
                    </label>
                    <select id="roleName" wire:model="roleName"
                            class="w-full rounded-lg border border-slate-700 bg-slate-900/40 px-3 py-2.5 text-sm text-white focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                        @foreach($availableRoles as $role)
                            <option value="{{ $role['nombre'] }}" class="bg-slate-900">{{ $role['display_name'] }}</option>
                        @endforeach
                    </select>
                    @error('roleName') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3">
            <a href="{{ route('business.admin.staff') }}"
               class="inline-flex items-center gap-2 rounded-lg border border-slate-700 px-4 py-2 text-sm font-medium text-slate-400 transition hover:bg-slate-800 hover:text-white">
                Cancelar
            </a>
            <button type="submit" wire:loading.attr="disabled"
                    class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-5 py-2 text-sm font-semibold text-white transition hover:bg-emerald-700 disabled:opacity-60">
                <span wire:loading.remove>Agregar Usuario</span>
                <span wire:loading>Guardando...</span>
            </button>
        </div>
    </form>
</div>

<div class="space-y-6">
    @if($saved)
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 3000)"
             class="rounded-xl border border-emerald-500/20 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300">
            Configuración guardada correctamente.
        </div>
    @endif

    <div class="rounded-xl border border-slate-700 bg-slate-800/50 p-6">
        <div class="flex items-center justify-between">
            <div>
                <h3 class="text-base font-bold text-white">Configuración rápida de plataforma</h3>
                <p class="mt-1 text-sm text-slate-400">Ajustes clave para notificaciones y reglas de validación.</p>
            </div>
            <button wire:click="save" wire:loading.attr="disabled"
                    class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-indigo-700 disabled:opacity-50">
                <span wire:loading.remove>Guardar cambios</span>
                <span wire:loading>Guardando...</span>
            </button>
        </div>

        <div class="mt-6 space-y-4">
            @foreach($settingCards as $card)
                <div class="flex items-center justify-between rounded-lg bg-slate-900/60 px-4 py-3">
                    <div>
                        <p class="text-sm font-medium text-white">{{ $card['label'] }}</p>
                        <p class="text-xs text-slate-400">{{ $card['description'] }}</p>
                    </div>
                    <label class="relative inline-flex cursor-pointer items-center">
                        <input type="checkbox" wire:click="toggle('{{ $card['key'] }}')"
                               aria-label="{{ $card['label'] }}"
                               {{ $card['enabled'] ? 'checked' : '' }} class="peer sr-only">
                        <div class="h-6 w-11 rounded-full bg-slate-700 after:absolute after:left-[2px] after:top-[2px] after:h-5 after:w-5 after:rounded-full after:bg-white after:transition-all peer-checked:bg-indigo-600 peer-checked:after:translate-x-full"></div>
                    </label>
                </div>
            @endforeach
        </div>
    </div>

    <div class="flex items-center gap-2">
        <a href="{{ route('admin.dashboard', ['seccion' => 'dashboard']) }}"
           class="rounded-lg border border-slate-700 px-4 py-2 text-sm font-medium text-slate-300 transition hover:bg-slate-800 hover:text-white">
            Volver al Dashboard
        </a>
        <a href="{{ route('admin.dashboard', ['seccion' => 'configuracion']) }}"
           class="rounded-lg border border-slate-700 px-4 py-2 text-sm font-medium text-slate-300 transition hover:bg-slate-800 hover:text-white">
            Configuración anterior
        </a>
    </div>
</div>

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

    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-lg font-bold text-white">Configuración del Negocio</h2>
            <p class="text-sm text-slate-400">Personaliza reglas de reserva, cancelaciones y marca</p>
        </div>
        <button wire:click="save" wire:loading.attr="disabled"
                class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-5 py-2 text-sm font-semibold text-white transition hover:bg-emerald-700 disabled:opacity-60">
            <span wire:loading.remove>Guardar Cambios</span>
            <span wire:loading>Guardando...</span>
        </button>
    </div>

    {{-- Tabs --}}
    <div class="flex gap-1.5 rounded-xl border border-slate-800 bg-slate-950/60 p-1.5">
        @foreach(['booking' => 'Reservas', 'cancellation' => 'Cancelaciones', 'branding' => 'Marca'] as $key => $label)
            <button wire:click="$set('activeTab', '{{ $key }}')"
                    class="flex-1 rounded-lg px-4 py-2 text-sm font-medium transition-all duration-200 {{ $activeTab === $key ? 'bg-emerald-600 text-white shadow-lg shadow-emerald-600/25' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                {{ $label }}
            </button>
        @endforeach
    </div>

    @if($activeTab === 'booking')
        <div class="rounded-xl border border-slate-800 bg-slate-900/60 p-6">
            <h3 class="mb-5 text-sm font-semibold uppercase tracking-widest text-slate-400">Reglas de Reserva</h3>
            <div class="space-y-5">
                <div>
                    <label for="settings-min-notice" class="block text-xs font-semibold uppercase tracking-wide text-slate-400 mb-1.5">Anticipación Mínima</label>
                    <select id="settings-min-notice" wire:model="form.booking.min_notice_minutes"
                            class="w-full rounded-lg border border-slate-700 bg-slate-900/40 px-3 py-2.5 text-sm text-white focus:border-emerald-500 focus:outline-none">
                        <option value="0" class="bg-slate-900">Sin restricción</option>
                        <option value="15" class="bg-slate-900">15 minutos</option>
                        <option value="30" class="bg-slate-900">30 minutos</option>
                        <option value="60" class="bg-slate-900">1 hora</option>
                        <option value="120" class="bg-slate-900">2 horas</option>
                        <option value="360" class="bg-slate-900">6 horas</option>
                        <option value="720" class="bg-slate-900">12 horas</option>
                        <option value="1440" class="bg-slate-900">24 horas</option>
                    </select>
                    <p class="mt-1 text-xs text-slate-500">Tiempo mínimo antes de la cita para permitir reservas.</p>
                    @error('form.booking.min_notice_minutes') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="settings-max-days-ahead" class="block text-xs font-semibold uppercase tracking-wide text-slate-400 mb-1.5">Días Máximos Anticipación</label>
                    <input type="range" id="settings-max-days-ahead" wire:model="form.booking.max_days_ahead" min="1" max="365"
                           class="w-full accent-emerald-500">
                    <div class="flex items-center justify-between text-xs text-slate-500">
                        <span>1 día</span>
                        <span class="text-white font-bold">{{ $form['booking']['max_days_ahead'] }} días</span>
                        <span>365 días</span>
                    </div>
                    @error('form.booking.max_days_ahead') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
                </div>

                <div class="flex items-center justify-between rounded-lg bg-slate-800/40 px-4 py-3">
                    <div>
                        <p class="text-sm font-medium text-white">Auto-Confirmar</p>
                        <p class="text-xs text-slate-500">Confirmar citas automáticamente sin revisión manual</p>
                    </div>
                    <label class="relative inline-flex cursor-pointer items-center">
                        <input type="checkbox" wire:model="form.booking.auto_confirm" aria-label="Auto-Confirmar" class="peer sr-only">
                        <div class="h-6 w-11 rounded-full bg-slate-700 after:absolute after:left-[2px] after:top-[2px] after:h-5 after:w-5 after:rounded-full after:bg-white after:transition-all peer-checked:bg-emerald-600 peer-checked:after:translate-x-full"></div>
                    </label>
                </div>

                <div>
                    <label for="settings-max-slots" class="block text-xs font-semibold uppercase tracking-wide text-slate-400 mb-1.5">Slots Máximos por Día</label>
                    <select id="settings-max-slots" wire:model="form.booking.max_slots_per_day"
                            class="w-full rounded-lg border border-slate-700 bg-slate-900/40 px-3 py-2.5 text-sm text-white focus:border-emerald-500 focus:outline-none">
                        @foreach([4, 6, 8, 10, 12, 16, 20, 24, 32, 40, 48] as $n)
                            <option value="{{ $n }}" class="bg-slate-900">{{ $n }} slots</option>
                        @endforeach
                    </select>
                    @error('form.booking.max_slots_per_day') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

    @elseif($activeTab === 'cancellation')
        <div class="rounded-xl border border-slate-800 bg-slate-900/60 p-6">
            <h3 class="mb-5 text-sm font-semibold uppercase tracking-widest text-slate-400">Políticas de Cancelación</h3>
            <div class="space-y-5">
                <div>
                    <label for="settings-free-cancel" class="block text-xs font-semibold uppercase tracking-wide text-slate-400 mb-1.5">Periodo de Cancelación Gratuita</label>
                    <select id="settings-free-cancel" wire:model="form.cancellation.free_cancellation_minutes"
                            class="w-full rounded-lg border border-slate-700 bg-slate-900/40 px-3 py-2.5 text-sm text-white focus:border-emerald-500 focus:outline-none">
                        <option value="0" class="bg-slate-900">Sin cancelación gratuita</option>
                        <option value="30" class="bg-slate-900">30 minutos antes</option>
                        <option value="60" class="bg-slate-900">1 hora antes</option>
                        <option value="120" class="bg-slate-900">2 horas antes</option>
                        <option value="360" class="bg-slate-900">6 horas antes</option>
                        <option value="720" class="bg-slate-900">12 horas antes</option>
                        <option value="1440" class="bg-slate-900">24 horas antes</option>
                        <option value="2880" class="bg-slate-900">48 horas antes</option>
                        <option value="10080" class="bg-slate-900">7 días antes</option>
                    </select>
                    <p class="mt-1 text-xs text-slate-500">Tiempo antes de la cita para cancelar sin cargo.</p>
                    @error('form.cancellation.free_cancellation_minutes') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="settings-late-cancel-fee" class="block text-xs font-semibold uppercase tracking-wide text-slate-400 mb-1.5">Penalización por Cancelación Tardía (%)</label>
                    <input type="range" id="settings-late-cancel-fee" wire:model="form.cancellation.late_cancel_fee_percent" min="0" max="100" step="10"
                           class="w-full accent-emerald-500">
                    <div class="flex items-center justify-between text-xs text-slate-500">
                        <span>0%</span>
                        <span class="text-white font-bold">{{ $form['cancellation']['late_cancel_fee_percent'] }}%</span>
                        <span>100%</span>
                    </div>
                    @error('form.cancellation.late_cancel_fee_percent') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="settings-no-show-fee" class="block text-xs font-semibold uppercase tracking-wide text-slate-400 mb-1.5">Penalización por No Show (%)</label>
                    <input type="range" id="settings-no-show-fee" wire:model="form.cancellation.no_show_fee_percent" min="0" max="100" step="10"
                           class="w-full accent-emerald-500">
                    <div class="flex items-center justify-between text-xs text-slate-500">
                        <span>0%</span>
                        <span class="text-white font-bold">{{ $form['cancellation']['no_show_fee_percent'] }}%</span>
                        <span>100%</span>
                    </div>
                    @error('form.cancellation.no_show_fee_percent') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
                </div>

                <div class="flex items-center justify-between rounded-lg bg-slate-800/40 px-4 py-3">
                    <div>
                        <p class="text-sm font-medium text-white">Requiere Motivo</p>
                        <p class="text-xs text-slate-500">Solicitar motivo al cancelar una cita</p>
                    </div>
                    <label class="relative inline-flex cursor-pointer items-center">
                        <input type="checkbox" wire:model="form.cancellation.require_reason" aria-label="Requiere Motivo" class="peer sr-only">
                        <div class="h-6 w-11 rounded-full bg-slate-700 after:absolute after:left-[2px] after:top-[2px] after:h-5 after:w-5 after:rounded-full after:bg-white after:transition-all peer-checked:bg-emerald-600 peer-checked:after:translate-x-full"></div>
                    </label>
                </div>
            </div>
        </div>

    @elseif($activeTab === 'branding')
        <div class="rounded-xl border border-slate-800 bg-slate-900/60 p-6">
            <h3 class="mb-5 text-sm font-semibold uppercase tracking-widest text-slate-400">Personalización de Marca</h3>
            <div class="space-y-5">
                <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                    <div>
                        <label for="settings-primary-color" class="block text-xs font-semibold uppercase tracking-wide text-slate-400 mb-1.5">Color Primario</label>
                        <div class="flex items-center gap-3">
                            <input type="color" id="settings-primary-color" wire:model="form.branding.primary_color"
                                   class="h-10 w-10 cursor-pointer rounded-lg border border-slate-700 bg-slate-900">
                            <input type="text" wire:model="form.branding.primary_color"
                                   aria-label="Color Primario en formato hexadecimal"
                                   class="flex-1 rounded-lg border border-slate-700 bg-slate-900/40 px-3 py-2.5 text-sm text-white focus:border-emerald-500 focus:outline-none"
                                   placeholder="#059669">
                        </div>
                        @error('form.branding.primary_color') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="settings-accent-color" class="block text-xs font-semibold uppercase tracking-wide text-slate-400 mb-1.5">Color de Acento</label>
                        <div class="flex items-center gap-3">
                            <input type="color" id="settings-accent-color" wire:model="form.branding.accent_color"
                                   class="h-10 w-10 cursor-pointer rounded-lg border border-slate-700 bg-slate-900">
                            <input type="text" wire:model="form.branding.accent_color"
                                   aria-label="Color de Acento en formato hexadecimal"
                                   class="flex-1 rounded-lg border border-slate-700 bg-slate-900/40 px-3 py-2.5 text-sm text-white focus:border-emerald-500 focus:outline-none"
                                   placeholder="#10b981">
                        </div>
                        @error('form.branding.accent_color') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label for="settings-logo-url" class="block text-xs font-semibold uppercase tracking-wide text-slate-400 mb-1.5">URL del Logo Personalizado</label>
                    <input type="url" id="settings-logo-url" wire:model="form.branding.custom_logo_url"
                           class="w-full rounded-lg border border-slate-700 bg-slate-900/40 px-3 py-2.5 text-sm text-white placeholder-slate-500 focus:border-emerald-500 focus:outline-none"
                           placeholder="https://ejemplo.com/logo.png">
                    @error('form.branding.custom_logo_url') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="settings-page-title" class="block text-xs font-semibold uppercase tracking-wide text-slate-400 mb-1.5">Título de Página de Reservas</label>
                    <input type="text" id="settings-page-title" wire:model="form.branding.booking_page_title"
                           class="w-full rounded-lg border border-slate-700 bg-slate-900/40 px-3 py-2.5 text-sm text-white placeholder-slate-500 focus:border-emerald-500 focus:outline-none"
                           placeholder="Reserva tu cita">
                    @error('form.branding.booking_page_title') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
                </div>

                {{-- Preview --}}
                <div class="mt-6 rounded-xl border border-slate-700 bg-slate-950/60 p-6">
                    <p class="mb-3 text-xs font-semibold uppercase tracking-widest text-slate-500">Vista Previa</p>
                    <div class="flex items-center gap-4">
                        <div class="flex h-12 w-12 items-center justify-center rounded-xl" style="background-color: {{ $form['branding']['primary_color'] ?? '#059669' }}">
                            <span class="text-lg font-bold text-white">A</span>
                        </div>
                        <div>
                            <p class="text-sm font-bold text-white">{{ $form['branding']['booking_page_title'] ?: 'Reserva tu cita' }}</p>
                            <div class="mt-1 flex gap-2">
                                <span class="rounded-full px-2 py-0.5 text-[10px] font-bold text-white" style="background-color: {{ $form['branding']['primary_color'] ?? '#059669' }}">Primario</span>
                                <span class="rounded-full px-2 py-0.5 text-[10px] font-bold text-white" style="background-color: {{ $form['branding']['accent_color'] ?? '#10b981' }}">Acento</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

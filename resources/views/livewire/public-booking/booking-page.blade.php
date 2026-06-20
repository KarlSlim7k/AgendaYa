<div class="mx-auto max-w-5xl px-4 py-10 md:px-6 md:py-14 space-y-8">

    {{-- Progress Bar --}}
    <div class="rounded-xl border-2 border-ink bg-paper p-6">
        <div class="flex items-center justify-between">
            @foreach([1 => 'Servicio', 2 => 'Sucursal', 3 => 'Empleado', 4 => 'Fecha y Hora', 5 => 'Datos', 6 => 'Confirmado'] as $num => $label)
                <div class="flex flex-col items-center">
                    <div class="flex h-10 w-10 items-center justify-center rounded-full text-sm font-bold
                                {{ $step >= $num ? 'bg-ink text-paper' : 'bg-paper-dark text-ink-soft' }}">
                        {{ $num }}
                    </div>
                    <span class="mt-2 hidden text-xs font-medium md:block {{ $step >= $num ? 'text-terracotta-dark' : 'text-ink-soft' }}">
                        {{ $label }}
                    </span>
                </div>
                @if(!$loop->last)
                    <div class="flex-1 border-t-2 border-dashed {{ $step > $num ? 'border-terracotta-dark' : 'border-ink/15' }}"></div>
                @endif
            @endforeach
        </div>
    </div>

    {{-- Step 1: Select Service --}}
    @if($step === 1)
        <div class="space-y-6">
            <div class="text-center">
                <h2 class="font-display text-2xl text-ink">Selecciona un Servicio</h2>
                <p class="mt-2 text-ink-soft">Elige el servicio que deseas reservar</p>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                @foreach($services as $service)
                    <button wire:click="selectService({{ $service->id }})"
                            class="group rounded-xl border-2 border-ink/15 bg-paper p-6 text-left transition hover:border-ink hover:shadow-[4px_4px_0_0_rgba(27,32,48,1)]">
                        <div class="mb-3 flex h-12 w-12 items-center justify-center rounded-lg border-2 border-ink bg-terracotta text-paper">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>
                            </svg>
                        </div>
                        <h3 class="font-display font-semibold text-ink group-hover:text-terracotta-dark">{{ $service->nombre }}</h3>
                        <p class="mt-1 text-sm text-ink-soft">{{ $service->duracion_minutos }} minutos</p>
                        <p class="mt-3 text-lg font-bold text-terracotta-dark">${{ number_format($service->precio, 2) }}</p>
                    </button>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Step 2: Select Location --}}
    @if($step === 2)
        <div class="space-y-6">
            <div class="text-center">
                <h2 class="font-display text-2xl text-ink">Selecciona una Sucursal</h2>
                <p class="mt-2 text-ink-soft">Elige la sucursal donde deseas tu cita</p>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                @foreach($locations as $location)
                    <button wire:click="selectLocation({{ $location->id }})"
                            class="group rounded-xl border-2 border-ink/15 bg-paper p-6 text-left transition hover:border-ink hover:shadow-[4px_4px_0_0_rgba(27,32,48,1)]">
                        <h3 class="font-display font-semibold text-ink group-hover:text-terracotta-dark">{{ $location->nombre }}</h3>
                        <p class="mt-2 text-sm text-ink-soft">{{ $location->direccion }}, {{ $location->ciudad }}</p>
                    </button>
                @endforeach
            </div>

            <div class="flex justify-center">
                <button wire:click="$set('step', 1)" class="text-sm font-medium text-ink-soft transition hover:text-terracotta-dark">
                    ← Volver a servicios
                </button>
            </div>
        </div>
    @endif

    {{-- Step 3: Select Employee --}}
    @if($step === 3)
        <div class="space-y-6">
            <div class="text-center">
                <h2 class="font-display text-2xl text-ink">Selecciona un Empleado</h2>
                <p class="mt-2 text-ink-soft">Elige quién te atenderá</p>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                @foreach($employees as $employee)
                    <button wire:click="selectEmployee({{ $employee->id }})"
                            class="group rounded-xl border-2 border-ink/15 bg-paper p-6 text-center transition hover:border-ink hover:shadow-[4px_4px_0_0_rgba(27,32,48,1)]">
                        <div class="mx-auto mb-3 flex h-16 w-16 items-center justify-center rounded-full border-2 border-ink bg-paper-dark font-display text-xl font-semibold text-ink">
                            {{ strtoupper(substr($employee->nombre, 0, 2)) }}
                        </div>
                        <h3 class="font-display font-semibold text-ink group-hover:text-terracotta-dark">{{ $employee->nombre }}</h3>
                    </button>
                @endforeach
            </div>

            <div class="flex justify-center">
                <button wire:click="$set('step', 2)" class="text-sm font-medium text-ink-soft transition hover:text-terracotta-dark">
                    ← Volver a sucursal
                </button>
            </div>
        </div>
    @endif

    {{-- Step 4: Select Date and Time --}}
    @if($step === 4)
        <div class="space-y-6">
            <div class="text-center">
                <h2 class="font-display text-2xl text-ink">Selecciona Fecha y Hora</h2>
                <p class="mt-2 text-ink-soft">Elige cuándo deseas tu cita</p>
            </div>

            <div class="rounded-xl border-2 border-ink bg-paper p-6">
                <label class="block text-xs font-semibold uppercase tracking-wide text-ink-soft mb-1.5">Fecha</label>
                <input type="date" wire:model.live="selectedDate"
                       min="{{ date('Y-m-d') }}"
                       class="w-full rounded-lg border-2 border-ink/20 bg-paper px-3 py-2.5 text-sm text-ink focus:border-terracotta focus:outline-none focus:ring-1 focus:ring-terracotta">
            </div>

            @if($selectedDate && count($availableTimes) > 0)
                <div class="rounded-xl border-2 border-ink bg-paper p-6">
                    <h3 class="mb-4 text-sm font-semibold uppercase tracking-widest text-ink-soft">Horarios disponibles</h3>
                    <div class="grid grid-cols-3 gap-3 sm:grid-cols-4 md:grid-cols-6">
                        @foreach($availableTimes as $time)
                            <button wire:click="selectTime('{{ $time }}')"
                                    class="rounded-lg border-2 border-ink/20 bg-paper px-3 py-2 text-sm font-medium text-ink transition hover:border-terracotta hover:bg-terracotta/10 hover:text-terracotta-dark">
                                {{ $time }}
                            </button>
                        @endforeach
                    </div>
                </div>
            @elseif($selectedDate && count($availableTimes) === 0)
                <div class="rounded-xl border-2 border-dashed border-terracotta/40 bg-paper-dark p-6 text-center">
                    <p class="text-sm font-semibold text-terracotta-dark">No hay horarios disponibles para esta fecha</p>
                    <p class="mt-1 text-xs text-ink-soft">Intenta seleccionar otra fecha</p>
                </div>
            @endif

            <div class="flex justify-center">
                <button wire:click="$set('step', 3)" class="text-sm font-medium text-ink-soft transition hover:text-terracotta-dark">
                    ← Volver a empleado
                </button>
            </div>
        </div>
    @endif

    {{-- Step 5: Customer Details --}}
    @if($step === 5)
        <div class="space-y-6">
            <div class="text-center">
                <h2 class="font-display text-2xl text-ink">Tus Datos</h2>
                <p class="mt-2 text-ink-soft">Ingresa tu información para confirmar la cita</p>
            </div>

            <div class="rounded-xl border-2 border-ink bg-paper p-6">
                <form wire:submit="bookAppointment" class="space-y-4">
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div class="md:col-span-2">
                            <label class="block text-xs font-semibold uppercase tracking-wide text-ink-soft mb-1.5">Nombre completo <span class="text-terracotta-dark">*</span></label>
                            <input type="text" wire:model="customerName" class="w-full rounded-lg border-2 border-ink/20 bg-paper px-3 py-2.5 text-sm text-ink focus:border-terracotta focus:outline-none focus:ring-1 focus:ring-terracotta">
                            @error('customerName') <p class="mt-1 text-xs text-terracotta-dark">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wide text-ink-soft mb-1.5">Email <span class="text-terracotta-dark">*</span></label>
                            <input type="email" wire:model="customerEmail" class="w-full rounded-lg border-2 border-ink/20 bg-paper px-3 py-2.5 text-sm text-ink focus:border-terracotta focus:outline-none focus:ring-1 focus:ring-terracotta">
                            @error('customerEmail') <p class="mt-1 text-xs text-terracotta-dark">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wide text-ink-soft mb-1.5">Teléfono <span class="text-terracotta-dark">*</span></label>
                            <input type="tel" wire:model="customerPhone" class="w-full rounded-lg border-2 border-ink/20 bg-paper px-3 py-2.5 text-sm text-ink focus:border-terracotta focus:outline-none focus:ring-1 focus:ring-terracotta">
                            @error('customerPhone') <p class="mt-1 text-xs text-terracotta-dark">{{ $message }}</p> @enderror
                        </div>

                        <div class="md:col-span-2">
                            <label class="block text-xs font-semibold uppercase tracking-wide text-ink-soft mb-1.5">Notas (opcional)</label>
                            <textarea wire:model="customerNotes" rows="3" class="w-full rounded-lg border-2 border-ink/20 bg-paper px-3 py-2.5 text-sm text-ink focus:border-terracotta focus:outline-none focus:ring-1 focus:ring-terracotta"></textarea>
                            @error('customerNotes') <p class="mt-1 text-xs text-terracotta-dark">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="flex items-center justify-between border-t border-dashed border-ink/20 pt-4">
                        <button type="button" wire:click="$set('step', 4)" class="text-sm font-medium text-ink-soft transition hover:text-terracotta-dark">
                            ← Volver
                        </button>
                        <button type="submit" class="rounded-full bg-ink px-6 py-2.5 text-sm font-semibold text-paper transition hover:bg-terracotta-dark">
                            Confirmar Cita
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Step 6: Confirmation --}}
    @if($step === 6)
        <div class="rounded-xl border-2 border-sage-dark bg-paper-dark p-8 text-center">
            <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full border-2 border-sage-dark bg-paper">
                <svg class="h-8 w-8 text-sage-dark" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                </svg>
            </div>
            <h2 class="font-display text-2xl text-sage-dark">¡Cita Reservada Exitosamente!</h2>
            <p class="mt-2 text-ink-soft">Tu cita ha sido agendada. Recibirás un correo de confirmación en breve.</p>
            <button wire:click="resetBooking"
                    class="mt-6 rounded-full bg-ink px-6 py-2.5 text-sm font-semibold text-paper transition hover:bg-terracotta-dark">
                Reservar otra cita
            </button>
        </div>
    @endif
</div>

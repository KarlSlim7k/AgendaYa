@extends('layouts.public', ['title' => 'Mi Cuenta - AgendaYa'])

@section('content')
<meta name="csrf-token" content="{{ csrf_token() }}">

<div x-data="clientProfile()" x-init="init()" class="min-h-screen">
    <div class="mx-auto max-w-5xl px-4 py-8 md:px-6 md:py-12">

        {{-- Header --}}
        <div class="mb-8 flex flex-col items-start gap-6 sm:flex-row sm:items-center">
            <div class="flex h-20 w-20 shrink-0 items-center justify-center rounded-2xl bg-emerald-600 text-2xl font-bold text-white shadow-lg shadow-emerald-600/30 ring-2 ring-emerald-500/30"
                 x-show="!user.foto_perfil_url">
                <span x-text="userInitials"></span>
            </div>
            <img x-show="user.foto_perfil_url" :src="user.foto_perfil_url" :alt="user.nombre"
                 class="h-20 w-20 shrink-0 rounded-2xl object-cover ring-2 ring-slate-700">
            <div class="flex-1">
                <h1 class="text-3xl font-bold text-white" x-text="user.nombre + (user.apellidos ? ' ' + user.apellidos : '')"></h1>
                <p class="mt-1 text-sm text-slate-400" x-text="user.email"></p>
                <div class="mt-3 flex flex-wrap items-center gap-2">
                    <span x-show="emailVerified" class="inline-flex items-center gap-1 rounded-full bg-emerald-500/20 px-2.5 py-0.5 text-xs font-semibold text-emerald-300">
                        <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        Email verificado
                    </span>
                    <span x-show="!emailVerified" class="inline-flex items-center gap-1 rounded-full bg-amber-500/20 px-2.5 py-0.5 text-xs font-semibold text-amber-300">
                        <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M5 19h14a2 2 0 001.84-2.75L13.74 4a2 2 0 00-3.48 0L3.16 16.25A2 2 0 005 19z"/></svg>
                        Email sin verificar
                    </span>
                    <span class="text-xs text-slate-500" x-text="'Miembro desde ' + memberSince"></span>
                </div>
            </div>
            <div class="flex flex-col gap-2 sm:items-end">
                <a href="{{ route('my.appointments') }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-700 bg-slate-800/60 px-4 py-2 text-sm font-medium text-slate-200 hover:bg-slate-800">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    Mis citas
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="inline-flex w-full items-center gap-2 rounded-lg border border-rose-500/40 bg-rose-500/10 px-4 py-2 text-sm font-medium text-rose-300 hover:bg-rose-500/20">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                        Cerrar sesión
                    </button>
                </form>
            </div>
        </div>

        {{-- Banner verificación email --}}
        @if(!$emailVerified && auth()->user() instanceof \Illuminate\Contracts\Auth\MustVerifyEmail)
            <div class="mb-6 rounded-xl border border-amber-500/30 bg-amber-500/10 p-4">
                <div class="flex items-start gap-3">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-amber-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                    <div class="flex-1">
                        <h3 class="text-sm font-semibold text-amber-200">Verifica tu correo electr&oacute;nico</h3>
                        <p class="mt-1 text-xs text-amber-300/80">Te enviamos un enlace de verificaci&oacute;n. Revisa tu bandeja de entrada.</p>
                    </div>
                    <form method="POST" action="{{ route('verification.send') }}">
                        @csrf
                        <button type="submit" class="rounded-lg bg-amber-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-amber-500">
                            Reenviar
                        </button>
                    </form>
                </div>
            </div>
        @endif

        {{-- Flash status --}}
        @if(session('status') === 'profile-updated')
            <div x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 4000)"
                 class="mb-6 rounded-xl border border-emerald-500/30 bg-emerald-500/10 p-4 text-sm text-emerald-200">
                &iexcl;Perfil actualizado correctamente!
            </div>
        @endif
        @if(session('status') === 'password-updated')
            <div x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 4000)"
                 class="mb-6 rounded-xl border border-emerald-500/30 bg-emerald-500/10 p-4 text-sm text-emerald-200">
                Contrase&ntilde;a actualizada correctamente.
            </div>
        @endif

        {{-- Stats --}}
        <div class="mb-8 grid grid-cols-2 gap-3 sm:grid-cols-4">
            <div class="rounded-xl border border-slate-800 bg-slate-900/40 p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Pr&oacute;ximas</p>
                <p class="mt-2 text-2xl font-bold text-emerald-300" x-text="stats.proximas"></p>
            </div>
            <div class="rounded-xl border border-slate-800 bg-slate-900/40 p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Completadas</p>
                <p class="mt-2 text-2xl font-bold text-slate-200" x-text="stats.completadas"></p>
            </div>
            <div class="rounded-xl border border-slate-800 bg-slate-900/40 p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Canceladas</p>
                <p class="mt-2 text-2xl font-bold text-rose-300" x-text="stats.canceladas"></p>
            </div>
            <div class="rounded-xl border border-slate-800 bg-slate-900/40 p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total</p>
                <p class="mt-2 text-2xl font-bold text-slate-200" x-text="stats.total"></p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">

            {{-- Form principal --}}
            <div class="lg:col-span-2 space-y-6">

                {{-- Informaci&oacute;n personal --}}
                <form method="POST" action="{{ route('client.profile.update') }}" class="rounded-xl border border-slate-800 bg-slate-900/40 p-6">
                    @csrf
                    @method('PATCH')

                    <h2 class="text-lg font-bold text-white">Informaci&oacute;n personal</h2>
                    <p class="mt-1 text-sm text-slate-400">Actualiza tus datos de contacto.</p>

                    <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-1">
                            <label class="block text-xs font-semibold uppercase tracking-wide text-slate-400">Nombre <span class="text-rose-400">*</span></label>
                            <input type="text" name="nombre" value="{{ old('nombre', $user->nombre) }}" required
                                   class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-900/60 px-3 py-2.5 text-sm text-white focus:border-emerald-500 focus:outline-none">
                            @error('nombre') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-1">
                            <label class="block text-xs font-semibold uppercase tracking-wide text-slate-400">Apellidos</label>
                            <input type="text" name="apellidos" value="{{ old('apellidos', $user->apellidos) }}"
                                   class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-900/60 px-3 py-2.5 text-sm text-white focus:border-emerald-500 focus:outline-none">
                            @error('apellidos') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold uppercase tracking-wide text-slate-400">Correo electr&oacute;nico <span class="text-rose-400">*</span></label>
                            <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                                   class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-900/60 px-3 py-2.5 text-sm text-white focus:border-emerald-500 focus:outline-none">
                            @error('email') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold uppercase tracking-wide text-slate-400">Tel&eacute;fono <span class="text-rose-400">*</span></label>
                            <input type="tel" name="telefono" value="{{ old('telefono', $user->telefono) }}" required
                                   pattern="^\+52[0-9]{10}$"
                                   placeholder="+525512345678"
                                   x-on:input="formatPhone($event)"
                                   class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-900/60 px-3 py-2.5 text-sm text-white focus:border-emerald-500 focus:outline-none">
                            <p class="mt-1 text-xs text-slate-500">Formato: +52 seguido de 10 d&iacute;gitos.</p>
                            @error('telefono') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end">
                        <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-emerald-600/30 transition hover:bg-emerald-500">
                            Guardar cambios
                        </button>
                    </div>
                </form>

                {{-- Cambiar contraseña --}}
                <form method="POST" action="{{ route('client.profile.update') }}" class="rounded-xl border border-slate-800 bg-slate-900/40 p-6"
                      x-data="{ showCurrent: false, showNew: false, showConfirm: false }">
                    @csrf
                    @method('PATCH')

                    <h2 class="text-lg font-bold text-white">Cambiar contraseña</h2>
                    <p class="mt-1 text-sm text-slate-400">Usa una contraseña segura de al menos 8 caracteres.</p>

                    <div class="mt-5 space-y-4">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wide text-slate-400">Contrase&ntilde;a actual</label>
                            <div class="relative mt-1">
                                <input :type="showCurrent ? 'text' : 'password'" name="current_password"
                                       class="w-full rounded-lg border border-slate-700 bg-slate-900/60 px-3 py-2.5 pr-10 text-sm text-white focus:border-emerald-500 focus:outline-none">
                                <button type="button" @click="showCurrent = !showCurrent" class="absolute right-2 top-1/2 -translate-y-1/2 rounded p-1 text-slate-500 hover:text-slate-300">
                                    <svg x-show="!showCurrent" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    <svg x-show="showCurrent" x-cloak class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                                </button>
                            </div>
                            @error('current_password') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wide text-slate-400">Nueva contraseña</label>
                            <div class="relative mt-1">
                                <input :type="showNew ? 'text' : 'password'" name="password"
                                       class="w-full rounded-lg border border-slate-700 bg-slate-900/60 px-3 py-2.5 pr-10 text-sm text-white focus:border-emerald-500 focus:outline-none">
                                <button type="button" @click="showNew = !showNew" class="absolute right-2 top-1/2 -translate-y-1/2 rounded p-1 text-slate-500 hover:text-slate-300">
                                    <svg x-show="!showNew" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    <svg x-show="showNew" x-cloak class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                                </button>
                            </div>
                            @error('password') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wide text-slate-400">Confirmar nueva contraseña</label>
                            <input type="password" name="password_confirmation"
                                   class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-900/60 px-3 py-2.5 text-sm text-white focus:border-emerald-500 focus:outline-none">
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end">
                        <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-violet-600 px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-violet-600/30 transition hover:bg-violet-500">
                            Cambiar contraseña
                        </button>
                    </div>
                </form>
            </div>

            {{-- Sidebar --}}
            <aside class="space-y-6 lg:sticky lg:top-4 lg:self-start">

                {{-- Actividad --}}
                <div class="rounded-xl border border-slate-800 bg-slate-900/40 p-5">
                    <h3 class="text-sm font-bold uppercase tracking-wide text-slate-300">Tu actividad</h3>
                    <div class="mt-4 space-y-3 text-sm">
                        <div class="flex items-center justify-between">
                            <span class="text-slate-400">Pr&oacute;ximas citas</span>
                            <span class="font-semibold text-emerald-300" x-text="stats.proximas"></span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-slate-400">Citas completadas</span>
                            <span class="font-semibold text-slate-200" x-text="stats.completadas"></span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-slate-400">Canceladas</span>
                            <span class="font-semibold text-rose-300" x-text="stats.canceladas"></span>
                        </div>
                        <div class="border-t border-slate-800 pt-3 flex items-center justify-between">
                            <span class="text-slate-400">Total reservas</span>
                            <span class="font-bold text-white" x-text="stats.total"></span>
                        </div>
                    </div>
                </div>

                {{-- Eliminar cuenta --}}
                <div class="rounded-xl border border-rose-500/30 bg-rose-500/5 p-5"
                     x-data="{ showConfirm: false, password: '' }">
                    <h3 class="text-sm font-bold uppercase tracking-wide text-rose-300">Zona peligrosa</h3>
                    <p class="mt-2 text-xs text-slate-400">Eliminar tu cuenta es permanente. Se cancelar&aacute;n tus citas futuras.</p>
                    <button x-show="!showConfirm" @click="showConfirm = true" type="button"
                            class="mt-4 w-full rounded-lg border border-rose-500/40 bg-rose-500/10 px-4 py-2 text-sm font-medium text-rose-300 hover:bg-rose-500/20">
                        Eliminar mi cuenta
                    </button>
                    <form x-show="showConfirm" x-cloak method="POST" action="{{ route('client.profile.destroy') }}" class="mt-4 space-y-3">
                        @csrf
                        @method('DELETE')
                        <input type="password" name="password" x-model="password" required
                               placeholder="Tu contraseña"
                               class="w-full rounded-lg border border-rose-500/40 bg-slate-900/60 px-3 py-2 text-sm text-white focus:border-rose-500 focus:outline-none">
                        <div class="flex gap-2">
                            <button type="button" @click="showConfirm = false" class="flex-1 rounded-lg border border-slate-700 px-3 py-2 text-sm text-slate-200 hover:bg-slate-800">
                                Cancelar
                            </button>
                            <button type="submit" :disabled="!password"
                                    class="flex-1 rounded-lg bg-rose-600 px-3 py-2 text-sm font-semibold text-white hover:bg-rose-500 disabled:opacity-50">
                                Confirmar
                            </button>
                        </div>
                    </form>
                </div>
            </aside>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
window.csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
</script>
@vite(['resources/js/profile.js'])
@endpush

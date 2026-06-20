<?php

namespace App\Livewire;

use Livewire\Component;

class PublicNav extends Component
{
    public function render()
    {
        return <<<'HTML'
        <nav x-data="{ open: false }" class="sticky top-0 z-50 border-b border-ink/10 bg-paper/95 backdrop-blur-sm">
            <div class="mx-auto flex max-w-6xl items-center justify-between px-6 py-4">
                <a href="{{ url('/') }}" class="flex items-center gap-2">
                    <span class="flex h-9 w-9 items-center justify-center rounded-full border-2 border-ink bg-terracotta text-sm font-bold text-paper" style="font-family: 'Fraunces', serif;">A</span>
                    <span class="font-display text-2xl font-semibold tracking-tight text-ink">Agenda<span class="text-terracotta">Ya</span></span>
                </a>

                <div class="hidden items-center gap-8 md:flex">
                    <a href="{{ route('businesses.index') }}" class="font-body text-sm font-medium text-ink-soft transition hover:text-terracotta-dark">
                        Buscar servicios
                    </a>
                    <a href="{{ route('availability.index') }}" class="font-body text-sm font-medium text-ink-soft transition hover:text-terracotta-dark">
                        Disponibilidad
                    </a>
                    @auth
                        <a href="{{ route('dashboard') }}" class="font-body text-sm font-medium text-ink-soft transition hover:text-terracotta-dark">
                            Dashboard
                        </a>
                        <form method="POST" action="{{ route('logout') }}" class="inline">
                            @csrf
                            <button class="font-body text-sm font-medium text-ink-soft transition hover:text-terracotta-dark">Salir</button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="font-body text-sm font-medium text-ink-soft transition hover:text-terracotta-dark">
                            Ingresar
                        </a>
                        <a href="{{ route('register') }}" class="rounded-full border-2 border-ink bg-ink px-5 py-2 font-body text-sm font-semibold text-paper transition hover:bg-terracotta-dark hover:border-terracotta-dark">
                            Registrarse
                        </a>
                    @endauth
                </div>

                <button @click="open = !open" type="button" aria-label="Abrir menú" :aria-expanded="open"
                        class="flex h-10 w-10 items-center justify-center rounded-full border-2 border-ink text-ink md:hidden">
                    <svg x-show="!open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="h-5 w-5">
                        <line x1="4" y1="7" x2="20" y2="7"/><line x1="4" y1="12" x2="20" y2="12"/><line x1="4" y1="17" x2="20" y2="17"/>
                    </svg>
                    <svg x-show="open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="h-5 w-5" style="display:none">
                        <line x1="6" y1="6" x2="18" y2="18"/><line x1="18" y1="6" x2="6" y2="18"/>
                    </svg>
                </button>
            </div>

            <div x-show="open" x-transition style="display:none" class="border-t border-dashed border-ink/20 bg-paper px-6 py-5 md:hidden">
                <div class="flex flex-col gap-4">
                    <a href="{{ route('businesses.index') }}" class="font-body text-sm font-medium text-ink-soft transition hover:text-terracotta-dark">
                        Buscar servicios
                    </a>
                    <a href="{{ route('availability.index') }}" class="font-body text-sm font-medium text-ink-soft transition hover:text-terracotta-dark">
                        Disponibilidad
                    </a>
                    @auth
                        <a href="{{ route('dashboard') }}" class="font-body text-sm font-medium text-ink-soft transition hover:text-terracotta-dark">
                            Dashboard
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="font-body text-sm font-medium text-ink-soft transition hover:text-terracotta-dark">Salir</button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="font-body text-sm font-medium text-ink-soft transition hover:text-terracotta-dark">
                            Ingresar
                        </a>
                        <a href="{{ route('register') }}" class="inline-flex w-fit items-center rounded-full border-2 border-ink bg-ink px-5 py-2 font-body text-sm font-semibold text-paper transition hover:bg-terracotta-dark hover:border-terracotta-dark">
                            Registrarse
                        </a>
                    @endauth
                </div>
            </div>
        </nav>
        HTML;
    }
}

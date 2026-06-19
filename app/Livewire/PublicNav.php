<?php

namespace App\Livewire;

use Livewire\Component;

class PublicNav extends Component
{
    public function render()
    {
        return <<<'HTML'
        <nav class="bg-white shadow-sm sticky top-0 z-50">
            <div class="max-w-6xl mx-auto px-6 py-4 flex justify-between items-center">
                <a href="{{ url('/') }}" class="text-2xl font-bold text-purple-600">AgendaYa</a>
                <div class="hidden md:flex space-x-8">
                    <a href="{{ route('businesses.index') }}" class="text-gray-700 hover:text-purple-600 transition">
                        Buscar servicios
                    </a>
                    @auth
                        <a href="{{ route('dashboard') }}" class="text-gray-700 hover:text-purple-600 transition">
                            Dashboard
                        </a>
                        <form method="POST" action="{{ route('logout') }}" class="inline">
                            @csrf
                            <button class="text-gray-700 hover:text-purple-600 transition">Salir</button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="text-gray-700 hover:text-purple-600 transition">
                            Ingresar
                        </a>
                        <a href="{{ route('register') }}" class="bg-purple-600 text-white px-4 py-2 rounded hover:bg-purple-700 transition">
                            Registrarse
                        </a>
                    @endauth
                </div>
            </div>
        </nav>
        HTML;
    }
}

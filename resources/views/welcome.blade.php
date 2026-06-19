<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>AgendaYa - Gestión de Citas Online | Reserva fácil y rápido</title>
        <meta name="description" content="Encuentra y reserva tus citas online con los mejores negocios. Plataforma gratuita para usuarios finales.">
        <meta name="keywords" content="citas online, reservas, agenda, peluquería, clínica, taller">
        <meta property="og:title" content="AgendaYa - Gestión de Citas Online">
        <meta property="og:description" content="Encuentra y reserva tus citas online con los mejores negocios.">
        <meta property="og:type" content="website">
        <meta property="og:url" content="{{ url('/') }}">
        <meta name="theme-color" content="#8B5CF6">
        @include('partials.vite-assets')
    </head>
    <body class="antialiased bg-white">
        <!-- Navbar -->
        @livewire('PublicNav')

        <!-- Hero Section -->
        <div class="relative min-h-screen flex items-center bg-gradient-to-r from-purple-600 to-purple-800 text-white">
            <div class="max-w-6xl mx-auto px-6 py-20 w-full">
                <div class="grid md:grid-cols-2 gap-12 items-center">
                    <div>
                        <h1 class="text-5xl md:text-6xl font-bold mb-6">Encuentra tu próxima cita</h1>
                        <p class="text-xl text-purple-100 mb-8">Reserva servicios con los mejores negocios en tu ciudad. Sin comisiones, sin complicaciones.</p>
                        <div class="flex flex-col sm:flex-row gap-4">
                            <a href="{{ route('businesses.index') }}" class="bg-white text-purple-600 hover:bg-purple-50 font-bold py-3 px-8 rounded-lg transition">
                                Buscar servicios
                            </a>
                            <a href="{{ route('login') }}" class="border-2 border-white text-white hover:bg-white hover:text-purple-600 font-bold py-3 px-8 rounded-lg transition">
                                Ingresar
                            </a>
                        </div>
                    </div>
                    <div class="hidden md:block">
                        <div class="bg-purple-700 rounded-lg p-8 h-64 flex items-center justify-center border border-purple-500">
                            <span class="text-purple-300">Espacio para ilustración</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Features Section -->
        <section class="py-20 bg-gray-50">
            <div class="max-w-6xl mx-auto px-6">
                <h2 class="text-4xl font-bold text-center mb-12 text-gray-900">¿Cómo funciona?</h2>
                <div class="grid md:grid-cols-3 gap-8">
                    <div class="bg-white p-8 rounded-lg shadow">
                        <div class="text-4xl mb-4">🔍</div>
                        <h3 class="text-xl font-bold mb-2 text-gray-900">Busca</h3>
                        <p class="text-gray-600">Encuentra negocios y servicios en tu zona con solo un clic.</p>
                    </div>
                    <div class="bg-white p-8 rounded-lg shadow">
                        <div class="text-4xl mb-4">📅</div>
                        <h3 class="text-xl font-bold mb-2 text-gray-900">Elige horario</h3>
                        <p class="text-gray-600">Selecciona la fecha y hora que mejor se adapte a ti.</p>
                    </div>
                    <div class="bg-white p-8 rounded-lg shadow">
                        <div class="text-4xl mb-4">✅</div>
                        <h3 class="text-xl font-bold mb-2 text-gray-900">Confirma</h3>
                        <p class="text-gray-600">Recibe confirmación instantánea en tu teléfono.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- For Business CTA -->
        <section class="py-20 bg-white">
            <div class="max-w-4xl mx-auto px-6 text-center">
                <h2 class="text-4xl font-bold mb-6 text-gray-900">¿Eres un negocio?</h2>
                <p class="text-xl text-gray-600 mb-8">Gestiona tu agenda, consulta tu disponibilidad y atiende más clientes con AgendaYa.</p>
                <a href="{{ route('register') }}" class="bg-purple-600 text-white hover:bg-purple-700 font-bold py-3 px-10 rounded-lg transition">
                    Crear cuenta de negocio
                </a>
            </div>
        </section>

        <!-- Footer -->
        <footer class="bg-gray-900 text-gray-400 py-8 border-t border-gray-800">
            <div class="max-w-6xl mx-auto px-6">
                <div class="grid md:grid-cols-4 gap-8 mb-8">
                    <div>
                        <h4 class="text-white font-bold mb-4">AgendaYa</h4>
                        <p class="text-sm">Plataforma de gestión de citas online.</p>
                    </div>
                    <div>
                        <h4 class="text-white font-bold mb-4">Para usuarios</h4>
                        <ul class="text-sm space-y-2">
                            <li><a href="{{ route('businesses.index') }}" class="hover:text-white">Buscar servicios</a></li>
                            <li><a href="{{ route('login') }}" class="hover:text-white">Mi cuenta</a></li>
                        </ul>
                    </div>
                    <div>
                        <h4 class="text-white font-bold mb-4">Para negocios</h4>
                        <ul class="text-sm space-y-2">
                            <li><a href="{{ route('register') }}" class="hover:text-white">Crear cuenta</a></li>
                        </ul>
                    </div>
                    <div>
                        <h4 class="text-white font-bold mb-4">Legal</h4>
                        <ul class="text-sm space-y-2">
                            <li><a href="#" class="hover:text-white">Privacidad</a></li>
                            <li><a href="#" class="hover:text-white">Términos</a></li>
                        </ul>
                    </div>
                </div>
                <div class="border-t border-gray-800 pt-8 text-center text-sm">
                    <p>&copy; 2026 AgendaYa. Todos los derechos reservados.</p>
                </div>
            </div>
        </footer>
    </body>
</html>

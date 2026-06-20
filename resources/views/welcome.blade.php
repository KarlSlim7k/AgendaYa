<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>AgendaYa - Gestión de Citas Online | Reserva fácil y rápido</title>
        <meta name="description" content="Encuentra y reserva tus citas online con los mejores negocios de México. Plataforma gratuita para usuarios finales.">
        <meta name="keywords" content="citas online, reservas, agenda, peluquería, clínica, taller">
        <meta property="og:title" content="AgendaYa - Gestión de Citas Online">
        <meta property="og:description" content="Encuentra y reserva tus citas online con los mejores negocios.">
        <meta property="og:type" content="website">
        <meta property="og:url" content="{{ url('/') }}">
        <meta name="theme-color" content="#1B2030">

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,wght@0,300..900;1,300..900&family=Schibsted+Grotesk:wght@400..700&display=swap" rel="stylesheet">

        @include('partials.vite-assets')

        <style>
            .dot-grid {
                background-image: radial-gradient(circle, rgba(27, 32, 48, 0.14) 1px, transparent 1px);
                background-size: 22px 22px;
            }
            .dot-grid-dark {
                background-image: radial-gradient(circle, rgba(244, 238, 225, 0.12) 1px, transparent 1px);
                background-size: 22px 22px;
            }
            @keyframes fadeUp {
                from { opacity: 0; transform: translateY(18px); }
                to { opacity: 1; transform: translateY(0); }
            }
            .reveal {
                opacity: 0;
                animation: fadeUp 0.7s ease-out forwards;
            }
            .stamp-btn {
                transform: rotate(-3deg);
                transition: transform 0.25s ease, background-color 0.25s ease;
            }
            .stamp-btn:hover {
                transform: rotate(0deg) scale(1.04);
            }
        </style>
    </head>
    <body class="bg-paper font-body text-ink antialiased">
        @livewire('PublicNav')

        {{-- HERO --}}
        <section class="dot-grid relative overflow-hidden border-b border-ink/10">
            <div class="mx-auto max-w-6xl px-6 py-20 md:py-28">
                <div class="grid items-center gap-16 md:grid-cols-[1.1fr_0.9fr]">

                    <div class="reveal" style="animation-delay:0ms">
                        <p class="mb-5 inline-flex items-center gap-2 rounded-full border border-ink/15 bg-paper px-4 py-1.5 text-xs font-semibold uppercase tracking-[0.18em] text-ink-soft">
                            <span class="h-1.5 w-1.5 rounded-full bg-terracotta"></span>
                            Reserva en segundos
                        </p>
                        <h1 class="font-display text-5xl font-medium leading-[1.05] text-ink md:text-6xl lg:text-7xl">
                            Tu próxima cita,<br><span class="italic text-terracotta">ya</span> agendada.
                        </h1>
                        <p class="mt-6 max-w-md text-lg text-ink-soft">
                            Encuentra peluquerías, clínicas, talleres y spas cerca de ti. Reserva en línea, sin llamadas ni esperas.
                        </p>
                        <div class="mt-9 flex flex-wrap items-center gap-5">
                            <a href="{{ route('businesses.index') }}" class="inline-flex items-center gap-2 rounded-full bg-ink px-7 py-3.5 text-sm font-semibold text-paper transition hover:bg-terracotta-dark">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" class="h-4 w-4">
                                    <circle cx="10" cy="10" r="6"/><line x1="20" y1="20" x2="14.5" y2="14.5"/>
                                </svg>
                                Buscar servicios
                            </a>
                            <a href="{{ route('login') }}" class="text-sm font-semibold text-ink underline decoration-terracotta/50 decoration-2 underline-offset-4 transition hover:decoration-terracotta">
                                Ya tengo cuenta →
                            </a>
                        </div>
                    </div>

                    {{-- Appointment card mockup --}}
                    <div class="reveal relative" style="animation-delay:150ms">
                        <div class="absolute -right-4 top-6 h-full w-full rotate-[5deg] rounded-2xl border-2 border-ink/15 bg-paper-dark"></div>
                        <div class="relative rotate-[-4deg] rounded-2xl border-2 border-ink bg-paper p-6 shadow-[8px_8px_0_0_rgba(27,32,48,1)] transition duration-300 hover:rotate-0">
                            <div class="mb-4 flex justify-between gap-1.5">
                                @for ($i = 0; $i < 12; $i++)
                                    <span class="h-1.5 w-1.5 rounded-full bg-ink/15"></span>
                                @endfor
                            </div>
                            <div class="flex items-center justify-between border-b border-dashed border-ink/25 pb-4">
                                <span class="text-xs font-semibold uppercase tracking-wide text-ink-soft">Próxima cita</span>
                                <span class="inline-flex items-center gap-1 rounded-full bg-sage-dark px-3 py-1 text-xs font-semibold text-paper">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3 w-3">
                                        <circle cx="12" cy="12" r="9"/><path d="M8 12.5l2.5 2.5L16 9.5"/>
                                    </svg>
                                    Confirmada
                                </span>
                            </div>
                            <div class="py-5">
                                <p class="font-display text-3xl text-ink">Corte + Barba</p>
                                <p class="mt-1 text-sm text-ink-soft">Estilos Modernos · CDMX</p>
                            </div>
                            <div class="flex items-center gap-2 border-t border-dashed border-ink/25 pt-4 font-display text-2xl text-terracotta">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5">
                                    <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/>
                                </svg>
                                Hoy · 4:30 PM
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- STATS STRIP --}}
        <section class="border-b border-ink/10 bg-paper-dark">
            <div class="mx-auto grid max-w-6xl grid-cols-1 divide-y divide-ink/10 px-6 sm:grid-cols-3 sm:divide-x sm:divide-y-0">
                <div class="flex items-center gap-4 py-8 sm:justify-center">
                    <span class="font-display text-3xl text-terracotta">&lt;2 min</span>
                    <span class="max-w-[10rem] text-sm text-ink-soft">para reservar tu cita</span>
                </div>
                <div class="flex items-center gap-4 py-8 sm:justify-center">
                    <span class="font-display text-3xl text-terracotta">0%</span>
                    <span class="max-w-[10rem] text-sm text-ink-soft">comisión por reserva</span>
                </div>
                <div class="flex items-center gap-4 py-8 sm:justify-center">
                    <span class="font-display text-3xl text-terracotta">24/7</span>
                    <span class="max-w-[10rem] text-sm text-ink-soft">disponibilidad en línea</span>
                </div>
            </div>
        </section>

        {{-- CATEGORIES --}}
        <section class="px-6 py-20">
            <div class="mx-auto max-w-6xl">
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-terracotta-dark">Explora</p>
                <h2 class="mt-2 font-display text-3xl text-ink md:text-4xl">¿Qué estás buscando?</h2>

                <div class="mt-10 grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-6">
                    @php
                        $categories = [
                            ['label' => 'Peluquerías', 'value' => 'peluqueria'],
                            ['label' => 'Clínicas', 'value' => 'clinica'],
                            ['label' => 'Spas', 'value' => 'spa'],
                            ['label' => 'Talleres', 'value' => 'taller_mecanico'],
                            ['label' => 'Gimnasios', 'value' => 'gimnasio'],
                            ['label' => 'Veterinarias', 'value' => 'veterinaria'],
                        ];
                        $tilts = ['-rotate-1', 'rotate-1', '-rotate-1', 'rotate-1', '-rotate-1', 'rotate-1'];
                    @endphp
                    @foreach ($categories as $i => $cat)
                        <a href="{{ route('businesses.index') }}?categoria={{ $cat['value'] }}"
                           class="group rounded-xl border-2 border-ink/15 bg-paper p-4 text-center transition hover:border-ink hover:{{ $tilts[$i] }} hover:shadow-[4px_4px_0_0_rgba(27,32,48,1)]">
                            <span class="text-sm font-semibold text-ink group-hover:text-terracotta-dark">{{ $cat['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- COMO FUNCIONA --}}
        <section class="border-y border-ink/10 bg-paper-dark px-6 py-20">
            <div class="mx-auto max-w-6xl">
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-terracotta-dark">El proceso</p>
                <h2 class="mt-2 font-display text-3xl text-ink md:text-4xl">¿Cómo funciona?</h2>

                <div class="mt-12 grid gap-6 md:grid-cols-3">
                    @php
                        $steps = [
                            ['n' => '01', 'tilt' => '-rotate-1', 'title' => 'Busca', 'desc' => 'Explora negocios cerca de ti por categoría, ciudad o nombre.'],
                            ['n' => '02', 'tilt' => 'rotate-1', 'title' => 'Elige horario', 'desc' => 'Consulta la disponibilidad real y elige el horario que te acomode.'],
                            ['n' => '03', 'tilt' => '-rotate-1', 'title' => 'Confirma', 'desc' => 'Recibe la confirmación al instante. Sin llamadas, sin esperas.'],
                        ];
                    @endphp
                    @foreach ($steps as $step)
                        <div class="{{ $step['tilt'] }} rounded-2xl border-2 border-ink bg-paper p-7 pb-5 transition duration-300 hover:rotate-0">
                            <span class="font-display text-4xl italic text-terracotta">{{ $step['n'] }}</span>
                            <h3 class="mt-3 font-display text-xl text-ink">{{ $step['title'] }}</h3>
                            <p class="mt-2 text-sm text-ink-soft">{{ $step['desc'] }}</p>
                            <div class="mt-5 border-t border-dashed border-ink/25"></div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- NEGOCIO CTA --}}
        <section class="dot-grid-dark relative overflow-hidden bg-ink px-6 py-24 text-paper">
            <div class="mx-auto max-w-3xl text-center">
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-terracotta-light">Para negocios</p>
                <h2 class="mt-3 font-display text-4xl italic md:text-5xl">Lleva tu negocio a la agenda de México.</h2>
                <p class="mx-auto mt-5 max-w-xl text-paper/70">
                    Gestiona tu disponibilidad, reduce inasistencias y atiende más clientes — todo desde un solo panel.
                </p>
                <a href="{{ route('register') }}" class="stamp-btn mt-10 inline-flex items-center gap-2 rounded-lg border-2 border-paper px-8 py-3.5 text-sm font-bold uppercase tracking-wide text-paper transition hover:bg-paper hover:text-ink">
                    Crear cuenta de negocio
                </a>
            </div>
        </section>

        {{-- FOOTER --}}
        <footer class="border-t-2 border-dashed border-ink/25 bg-paper-dark px-6 pt-14 pb-8">
            <div class="mx-auto max-w-6xl">
                <div class="grid gap-10 md:grid-cols-4">
                    <div>
                        <span class="font-display text-xl font-semibold text-ink">Agenda<span class="text-terracotta-dark">Ya</span></span>
                        <p class="mt-3 max-w-xs text-sm text-ink-soft">Tu agenda, organizada. Reserva citas con los mejores negocios de México.</p>
                    </div>
                    <div>
                        <h4 class="text-xs font-semibold uppercase tracking-wide text-ink">Para usuarios</h4>
                        <ul class="mt-4 space-y-2 text-sm text-ink-soft">
                            <li><a href="{{ route('businesses.index') }}" class="transition hover:text-terracotta-dark">Buscar servicios</a></li>
                            <li><a href="{{ route('login') }}" class="transition hover:text-terracotta-dark">Mi cuenta</a></li>
                        </ul>
                    </div>
                    <div>
                        <h4 class="text-xs font-semibold uppercase tracking-wide text-ink">Para negocios</h4>
                        <ul class="mt-4 space-y-2 text-sm text-ink-soft">
                            <li><a href="{{ route('register') }}" class="transition hover:text-terracotta-dark">Crear cuenta</a></li>
                            <li><a href="{{ route('login') }}" class="transition hover:text-terracotta-dark">Ingresar al panel</a></li>
                        </ul>
                    </div>
                    <div>
                        <h4 class="text-xs font-semibold uppercase tracking-wide text-ink">Legal</h4>
                        <ul class="mt-4 space-y-2 text-sm text-ink-soft">
                            <li><a href="{{ route('legal.privacy') }}" class="transition hover:text-terracotta-dark">Privacidad</a></li>
                            <li><a href="{{ route('legal.terms') }}" class="transition hover:text-terracotta-dark">Términos</a></li>
                        </ul>
                    </div>
                </div>
                <div class="mt-12 border-t border-dashed border-ink/20 pt-6 text-center text-sm text-ink-soft">
                    <p>&copy; {{ date('Y') }} AgendaYa — Hecho en México.</p>
                </div>
            </div>
        </footer>

        @livewireScripts
    </body>
</html>

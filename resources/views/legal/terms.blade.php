@extends('layouts.public', ['title' => 'Términos y Condiciones - AgendaYa'])

@section('content')
<div class="dot-grid border-b border-ink/10 px-4 py-12 md:px-6 md:py-16">
    <div class="mx-auto max-w-3xl text-center">
        <p class="mb-4 inline-flex items-center gap-2 rounded-full border border-ink/15 bg-paper px-4 py-1.5 text-xs font-semibold uppercase tracking-[0.18em] text-ink-soft">
            <span class="h-1.5 w-1.5 rounded-full bg-terracotta"></span>
            Condiciones de uso
        </p>
        <h1 class="font-display text-3xl text-ink md:text-5xl">Términos y Condiciones</h1>
        <p class="mx-auto mt-3 max-w-2xl text-base text-ink-soft">
            Última actualización: <strong class="text-ink">[PENDIENTE — fecha de publicación]</strong>
        </p>
    </div>
</div>

<div class="mx-auto max-w-3xl px-4 py-10 md:px-6 md:py-14">

    <div class="mb-10 rounded-xl border-2 border-dashed border-terracotta/50 bg-paper-dark p-5">
        <p class="font-display text-sm font-semibold text-terracotta-dark">⚠ PENDIENTE REVISIÓN LEGAL</p>
        <p class="mt-2 text-sm text-ink-soft">
            Este es un borrador genérico de Términos y Condiciones para una plataforma SaaS operando en México. Los campos marcados como <strong class="text-ink">[PENDIENTE]</strong> requieren información legal real y revisión por un abogado antes de publicarse como vigente.
        </p>
    </div>

    <article class="space-y-8 text-ink-soft [&_h2]:font-display [&_h2]:text-xl [&_h2]:text-ink [&_h2]:mb-3 [&_p]:leading-relaxed [&_li]:leading-relaxed [&_ul]:list-disc [&_ul]:pl-5 [&_ul]:space-y-1.5 [&_ol]:list-decimal [&_ol]:pl-5 [&_ol]:space-y-1.5 [&_strong]:text-ink">

        <section>
            <h2>1. Aceptación de los términos</h2>
            <p>
                Al crear una cuenta o usar la plataforma AgendaYa (en adelante, "la Plataforma"), operada por <strong>[PENDIENTE — Razón social completa]</strong>, aceptas estos Términos y Condiciones en su totalidad. Si no estás de acuerdo, no debes usar la Plataforma.
            </p>
        </section>

        <section>
            <h2>2. Descripción del servicio</h2>
            <p>
                AgendaYa es una plataforma que conecta usuarios finales que buscan servicios de citas (peluquerías, clínicas, talleres, spas y similares) con negocios que ofrecen dichos servicios en México. AgendaYa actúa únicamente como intermediario tecnológico para facilitar la reservación de citas; <strong>no presta directamente los servicios ofrecidos por los negocios registrados</strong> y no es parte de la relación comercial entre el usuario final y el negocio.
            </p>
        </section>

        <section>
            <h2>3. Cuentas de usuario</h2>
            <ul>
                <li>Debes proporcionar información veraz y mantenerla actualizada.</li>
                <li>Eres responsable de la confidencialidad de tu contraseña y de toda actividad realizada desde tu cuenta.</li>
                <li>Debes ser mayor de edad conforme a la legislación mexicana para crear una cuenta.</li>
                <li>Nos reservamos el derecho de suspender cuentas que proporcionen información falsa o hagan uso indebido de la Plataforma.</li>
            </ul>
        </section>

        <section>
            <h2>4. Obligaciones de los negocios registrados</h2>
            <ul>
                <li>Mantener actualizada la información de servicios, horarios y disponibilidad publicada en la Plataforma.</li>
                <li>Honrar las citas confirmadas a través de AgendaYa en los términos pactados con el cliente.</li>
                <li>Cumplir con la normatividad aplicable a su giro comercial (permisos, licencias sanitarias, etc.), siendo responsabilidad exclusiva del negocio, no de AgendaYa.</li>
            </ul>
        </section>

        <section>
            <h2>5. Citas, cancelaciones e inasistencias</h2>
            <p>
                Las políticas de cancelación, reprogramación e inasistencia ("no-show") las define cada negocio de forma independiente. AgendaYa facilita la herramienta de reservación pero no garantiza ni se hace responsable por la calidad del servicio prestado, ni por disputas derivadas de cancelaciones entre usuario final y negocio.
            </p>
        </section>

        <section>
            <h2>6. Costos del servicio</h2>
            <p>
                El uso de AgendaYa para buscar y reservar citas no tiene costo para el usuario final. <strong>[PENDIENTE — confirmar modelo de cobro a negocios: suscripción, comisión por cita, plan gratuito con límites, etc., una vez definido]</strong>. AgendaYa no procesa pagos de los servicios reservados; cualquier cobro por el servicio prestado se realiza directamente entre el usuario final y el negocio, fuera de la Plataforma.
            </p>
        </section>

        <section>
            <h2>7. Propiedad intelectual</h2>
            <p>
                El software, diseño, marca "AgendaYa" y demás elementos de la Plataforma son propiedad de <strong>[PENDIENTE — razón social]</strong> o de sus licenciantes. Queda prohibida su reproducción total o parcial sin autorización previa por escrito.
            </p>
        </section>

        <section>
            <h2>8. Limitación de responsabilidad</h2>
            <p>
                AgendaYa se proporciona "tal cual" y "según disponibilidad". No garantizamos que la Plataforma esté libre de interrupciones o errores. En la máxima medida permitida por la ley aplicable, AgendaYa no será responsable por daños indirectos derivados del uso o imposibilidad de uso de la Plataforma, ni por la calidad de los servicios prestados por negocios terceros.
            </p>
        </section>

        <section>
            <h2>9. Modificaciones a estos términos</h2>
            <p>
                Podemos actualizar estos Términos y Condiciones en cualquier momento. Los cambios serán publicados en esta página con su fecha de actualización. El uso continuado de la Plataforma después de una actualización implica la aceptación de los nuevos términos.
            </p>
        </section>

        <section>
            <h2>10. Ley aplicable y jurisdicción</h2>
            <p>
                Estos Términos se rigen por las leyes de los Estados Unidos Mexicanos. Para cualquier controversia, las partes se someten a los tribunales competentes de <strong>[PENDIENTE — ciudad/estado de jurisdicción]</strong>, renunciando a cualquier otro fuero que pudiera corresponderles.
            </p>
        </section>

        <section>
            <h2>11. Contacto</h2>
            <p>
                Para dudas sobre estos Términos y Condiciones, contáctanos en <strong>[PENDIENTE — correo de contacto]</strong>.
            </p>
        </section>

    </article>

    <div class="mt-12 border-t border-dashed border-ink/20 pt-6">
        <a href="{{ url('/') }}" class="text-sm font-medium text-ink-soft underline decoration-terracotta/40 underline-offset-4 hover:text-terracotta-dark">← Volver al inicio</a>
    </div>
</div>
@endsection

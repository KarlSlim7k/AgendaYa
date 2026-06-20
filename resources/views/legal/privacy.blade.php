@extends('layouts.public', ['title' => 'Aviso de Privacidad - AgendaYa'])

@section('content')
<div class="dot-grid border-b border-ink/10 px-4 py-12 md:px-6 md:py-16">
    <div class="mx-auto max-w-3xl text-center">
        <p class="mb-4 inline-flex items-center gap-2 rounded-full border border-ink/15 bg-paper px-4 py-1.5 text-xs font-semibold uppercase tracking-[0.18em] text-ink-soft">
            <span class="h-1.5 w-1.5 rounded-full bg-terracotta"></span>
            Protección de datos
        </p>
        <h1 class="font-display text-3xl text-ink md:text-5xl">Aviso de Privacidad</h1>
        <p class="mx-auto mt-3 max-w-2xl text-base text-ink-soft">
            Última actualización: <strong class="text-ink">[PENDIENTE — fecha de publicación]</strong>
        </p>
    </div>
</div>

<div class="mx-auto max-w-3xl px-4 py-10 md:px-6 md:py-14">

    <div class="mb-10 rounded-xl border-2 border-dashed border-terracotta/50 bg-paper-dark p-5">
        <p class="font-display text-sm font-semibold text-terracotta-dark">⚠ PENDIENTE REVISIÓN LEGAL</p>
        <p class="mt-2 text-sm text-ink-soft">
            Este es un borrador genérico basado en los requisitos de la Ley Federal de Protección de Datos Personales en Posesión de los Particulares (LFPDPPP) de México. Los campos marcados como <strong class="text-ink">[PENDIENTE]</strong> requieren información legal real (razón social, domicilio fiscal, RFC, responsable de datos) y revisión por un abogado antes de publicarse como vigente.
        </p>
    </div>

    <article class="space-y-8 text-ink-soft [&_h2]:font-display [&_h2]:text-xl [&_h2]:text-ink [&_h2]:mb-3 [&_p]:leading-relaxed [&_li]:leading-relaxed [&_ul]:list-disc [&_ul]:pl-5 [&_ul]:space-y-1.5 [&_ol]:list-decimal [&_ol]:pl-5 [&_ol]:space-y-1.5 [&_strong]:text-ink">

        <section>
            <h2>1. Responsable del tratamiento de datos personales</h2>
            <p>
                <strong>[PENDIENTE — Razón social completa]</strong>, con domicilio en <strong>[PENDIENTE — domicilio fiscal completo, ciudad, estado, México]</strong> y RFC <strong>[PENDIENTE]</strong>, en adelante "AgendaYa", es responsable del uso y protección de los datos personales que nos proporcionas a través de la plataforma, de conformidad con la Ley Federal de Protección de Datos Personales en Posesión de los Particulares (LFPDPPP) y su Reglamento.
            </p>
        </section>

        <section>
            <h2>2. Datos personales que recabamos</h2>
            <p>Dependiendo de si usas AgendaYa como usuario final o como negocio registrado, podemos recabar:</p>
            <ul>
                <li>Datos de identificación: nombre completo, apellidos.</li>
                <li>Datos de contacto: correo electrónico, número telefónico.</li>
                <li>Credenciales de acceso: contraseña (almacenada de forma cifrada).</li>
                <li>Datos de negocio (solo cuentas de negocio): razón social, RFC, dirección de sucursales, horarios de operación.</li>
                <li>Datos de la relación comercial: historial de citas, servicios reservados, notas asociadas a una cita.</li>
                <li>Datos técnicos: dirección IP, tipo de dispositivo, datos de uso de la plataforma, con fines de seguridad y mejora del servicio.</li>
            </ul>
            <p>No recabamos datos personales sensibles (origen étnico, salud, creencias religiosas, etc.) salvo que tú los incluyas voluntariamente en el campo de notas de una cita, lo cual no recomendamos.</p>
        </section>

        <section>
            <h2>3. Finalidades del tratamiento</h2>
            <p>Tus datos personales se utilizan para las siguientes finalidades necesarias para el servicio:</p>
            <ul>
                <li>Crear y administrar tu cuenta de usuario o negocio.</li>
                <li>Gestionar la reservación, confirmación, modificación y cancelación de citas entre usuarios finales y negocios.</li>
                <li>Enviar notificaciones operativas relacionadas con tus citas (confirmaciones, recordatorios, cambios de estado) por correo electrónico.</li>
                <li>Brindar soporte técnico y atender solicitudes relacionadas con tu cuenta.</li>
                <li>Cumplir con obligaciones legales y fiscales aplicables.</li>
            </ul>
            <p>De forma adicional, y solo si lo autorizas, podríamos usar tus datos para:</p>
            <ul>
                <li>Enviarte comunicaciones promocionales sobre nuevas funciones o negocios en tu zona.</li>
            </ul>
        </section>

        <section>
            <h2>4. Transferencia de datos</h2>
            <p>
                Tus datos de contacto (nombre, teléfono, correo) se comparten únicamente con el negocio específico donde reservas una cita, con el fin de que dicho negocio pueda gestionar tu reservación. No vendemos ni compartimos tus datos personales con terceros ajenos a la relación de servicio, salvo requerimiento de autoridad competente conforme a la ley.
            </p>
        </section>

        <section>
            <h2>5. Derechos ARCO</h2>
            <p>
                Tienes derecho a Acceder, Rectificar, Cancelar u Oponerte (derechos ARCO) al tratamiento de tus datos personales, así como a revocar el consentimiento otorgado. Para ejercer estos derechos, puedes enviar tu solicitud a:
            </p>
            <ul>
                <li>Correo electrónico: <strong>[PENDIENTE — correo del responsable de datos, ej. privacidad@agendaya.mx]</strong></li>
            </ul>
            <p>Tu solicitud deberá incluir: nombre completo, documento que acredite tu identidad, descripción clara del derecho que deseas ejercer y cualquier documento que facilite la localización de tus datos. Responderemos en un plazo máximo de 20 días hábiles conforme a la LFPDPPP.</p>
        </section>

        <section>
            <h2>6. Uso de cookies y tecnologías similares</h2>
            <p>
                AgendaYa utiliza cookies de sesión necesarias para mantener tu sesión iniciada y garantizar el funcionamiento del sitio. No utilizamos cookies de rastreo publicitario de terceros.
            </p>
        </section>

        <section>
            <h2>7. Cambios al Aviso de Privacidad</h2>
            <p>
                Este Aviso de Privacidad puede actualizarse para reflejar cambios en nuestras prácticas o en la legislación aplicable. Cualquier modificación será publicada en esta misma página con su fecha de actualización correspondiente.
            </p>
        </section>

        <section>
            <h2>8. Contacto</h2>
            <p>
                Si tienes dudas sobre este Aviso de Privacidad, contáctanos en <strong>[PENDIENTE — correo de contacto]</strong>.
            </p>
        </section>

    </article>

    <div class="mt-12 border-t border-dashed border-ink/20 pt-6">
        <a href="{{ url('/') }}" class="text-sm font-medium text-ink-soft underline decoration-terracotta/40 underline-offset-4 hover:text-terracotta-dark">← Volver al inicio</a>
    </div>
</div>
@endsection

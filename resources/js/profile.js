/**
 * Client Profile - Alpine.js helpers para /mi-cuenta.
 *
 * - Maneja formateo y validación visual de teléfono mexicano (+52XXXXXXXXXX)
 * - Provee acceso a datos del usuario para mostrar/ocultar elementos condicionales
 */

function clientProfile() {
    return {
        user: window.profileUser || {},
        stats: window.profileStats || { proximas: 0, completadas: 0, canceladas: 0, total: 0 },
        emailVerified: !!window.profileEmailVerified,
        memberSince: window.profileMemberSince || '',

        get userInitials() {
            const n = (this.user.nombre || '').trim();
            const a = (this.user.apellidos || '').trim();
            const first = n.charAt(0);
            const second = a.charAt(0);
            return (first + second).toUpperCase() || 'U';
        },

        init() {
            // Cualquier inicialización adicional si fuera necesaria
        },

        formatPhone(event) {
            // Permitir solo +, dígitos y máximo 13 caracteres (+52 + 10)
            const input = event.target;
            let value = input.value.replace(/[^\d+]/g, '');

            // Asegurar que inicia con +52 si el usuario empieza a escribir 52
            if (value && !value.startsWith('+')) {
                if (value.startsWith('52') && value.length >= 2) {
                    value = '+' + value;
                } else if (value.length > 0 && value !== '5' && value !== '52') {
                    value = '+52' + value;
                }
            }

            // Limitar a +52 + 10 dígitos
            if (value.startsWith('+52')) {
                const rest = value.slice(3).replace(/\D/g, '').slice(0, 10);
                value = '+52' + rest;
            }

            input.value = value;
        },
    };
}

window.clientProfile = clientProfile;

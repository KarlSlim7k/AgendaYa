/**
 * Notifications - Alpine.js components para /notificaciones y campana del header.
 *
 * - notificationsCenter(): bandeja con tabs, paginaci\u00f3n, preferencias.
 * - notificationBell(): campana en header con polling 30s + dropdown.
 */

const API = '/api/v1/my/notifications';
const HEADERS = {
    'Accept': 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
    'X-CSRF-TOKEN': window.csrfToken || document.querySelector('meta[name="csrf-token"]')?.content || '',
};

const ICON_PATHS = {
    'check-circle': 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
    'x-circle': 'M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z',
    'calendar': 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
    'bell': 'M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9',
    'information-circle': 'M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
};

function iconPath(name) {
    return ICON_PATHS[name] || ICON_PATHS['information-circle'];
}

function iconBgClass(color) {
    const map = {
        emerald: 'bg-emerald-500/20 text-emerald-300',
        rose: 'bg-rose-500/20 text-rose-300',
        violet: 'bg-violet-500/20 text-violet-300',
        amber: 'bg-amber-500/20 text-amber-300',
        slate: 'bg-slate-700 text-slate-300',
    };
    return map[color] || map.slate;
}

const PREFERENCES_LIST = [
    { key: 'email_confirmacion', label: 'Email de confirmaci\u00f3n', description: 'Cuando reservas o confirmas una cita' },
    { key: 'email_recordatorio_24h', label: 'Recordatorio 24h', description: 'Un d\u00eda antes de tu cita' },
    { key: 'email_recordatorio_1h', label: 'Recordatorio 1h', description: 'Una hora antes de tu cita' },
    { key: 'email_cancelacion', label: 'Email de cancelaci\u00f3n', description: 'Cuando se cancela una cita' },
    { key: 'email_reprogramacion', label: 'Email de reprogramaci\u00f3n', description: 'Cuando se reagenda una cita' },
];

// === Bandeja principal ===
function notificationsCenter() {
    return {
        notifications: [],
        pagination: { current_page: 1, last_page: 1, per_page: 15, total: 0 },
        unreadCount: 0,
        currentFilter: 'all',
        loading: false,
        showPreferences: false,
        savingPrefs: false,
        preferences: {},
        preferencesList: PREFERENCES_LIST,

        filters: [
            { value: 'all', label: 'Todas' },
            { value: 'unread', label: 'Sin leer' },
            { value: 'read', label: 'Le\u00eddas' },
        ],

        async init() {
            await this.loadPreferences();
            await this.reload();
            this.pollUnreadCount();
        },

        async reload() {
            this.loading = true;
            try {
                const params = new URLSearchParams({
                    page: this.pagination.current_page,
                    per_page: this.pagination.per_page,
                    filter: this.currentFilter,
                });
                const res = await fetch(`${API}?${params}`, { headers: HEADERS, credentials: 'same-origin' });
                if (!res.ok) throw new Error(`HTTP ${res.status}`);
                const json = await res.json();
                this.notifications = json.data || [];
                this.pagination = {
                    current_page: json.meta?.current_page || 1,
                    last_page: json.meta?.last_page || 1,
                    per_page: json.meta?.per_page || 15,
                    total: json.meta?.total || 0,
                };
            } catch (e) {
                console.error('Error cargando notificaciones:', e);
            } finally {
                this.loading = false;
            }
        },

        setFilter(value) {
            this.currentFilter = value;
            this.pagination.current_page = 1;
            this.reload();
        },

        goToPage(page) {
            if (page < 1 || page > this.pagination.last_page) return;
            this.pagination.current_page = page;
            this.reload();
        },

        async markAsRead(id) {
            try {
                const res = await fetch(`${API}/${id}/read`, {
                    method: 'PATCH',
                    headers: HEADERS,
                    credentials: 'same-origin',
                });
                if (res.ok) {
                    const n = this.notifications.find(x => x.id === id);
                    if (n) {
                        n.is_unread = false;
                        n.leida_en = new Date().toISOString();
                    }
                    this.recomputeUnread();
                }
            } catch (e) {
                console.error('Error marcando como le\u00edda:', e);
            }
        },

        async markAllRead() {
            try {
                const res = await fetch(`${API}/mark-all-read`, {
                    method: 'PATCH',
                    headers: HEADERS,
                    credentials: 'same-origin',
                });
                if (res.ok) {
                    this.notifications.forEach(n => {
                        n.is_unread = false;
                        n.leida_en = new Date().toISOString();
                    });
                    this.unreadCount = 0;
                }
            } catch (e) {
                console.error('Error marcando todas:', e);
            }
        },

        async loadPreferences() {
            try {
                const res = await fetch(`${API}/preferences`, { headers: HEADERS, credentials: 'same-origin' });
                if (res.ok) {
                    const json = await res.json();
                    this.preferences = json.data || {};
                }
            } catch (e) {
                console.error('Error cargando preferencias:', e);
            }
        },

        togglePreference(key) {
            this.preferences[key] = !this.preferences[key];
        },

        async savePreferences() {
            this.savingPrefs = true;
            try {
                const res = await fetch(`${API}/preferences`, {
                    method: 'PATCH',
                    headers: { ...HEADERS, 'Content-Type': 'application/json' },
                    credentials: 'same-origin',
                    body: JSON.stringify({ preferences: this.preferences }),
                });
                if (res.ok) {
                    const json = await res.json();
                    this.preferences = json.data;
                }
            } catch (e) {
                console.error('Error guardando preferencias:', e);
            } finally {
                this.savingPrefs = false;
            }
        },

        async pollUnreadCount() {
            try {
                const res = await fetch(`${API}/unread-count`, { headers: HEADERS, credentials: 'same-origin' });
                if (res.ok) {
                    const json = await res.json();
                    this.unreadCount = json.data?.unread || 0;
                }
            } catch (e) {
                // silent
            }
        },

        recomputeUnread() {
            this.unreadCount = this.notifications.filter(n => n.is_unread).length;
        },

        iconPath, iconBgClass,
    };
}

// === Campana en header ===
function notificationBell() {
    return {
        open: false,
        unreadCount: 0,
        recent: [],
        loading: false,

        async init() {
            await this.fetchUnreadCount();
            await this.fetchRecent();
            setInterval(() => this.fetchUnreadCount(), 30000);
        },

        async fetchUnreadCount() {
            try {
                const res = await fetch(`${API}/unread-count`, { headers: HEADERS, credentials: 'same-origin' });
                if (res.ok) {
                    const json = await res.json();
                    this.unreadCount = json.data?.unread || 0;
                }
            } catch (e) { /* silent */ }
        },

        async fetchRecent() {
            if (!this.open) return;
            this.loading = true;
            try {
                const res = await fetch(`${API}/recent?limit=5`, { headers: HEADERS, credentials: 'same-origin' });
                if (res.ok) {
                    const json = await res.json();
                    this.recent = json.data || [];
                    this.unreadCount = json.meta?.unread_count || this.unreadCount;
                }
            } catch (e) {
                console.error('Error cargando notificaciones recientes:', e);
            } finally {
                this.loading = false;
            }
        },

        async markAsRead(id) {
            try {
                await fetch(`${API}/${id}/read`, {
                    method: 'PATCH',
                    headers: HEADERS,
                    credentials: 'same-origin',
                });
                const n = this.recent.find(x => x.id === id);
                if (n) n.is_unread = false;
                this.unreadCount = Math.max(0, this.unreadCount - 1);
            } catch (e) { /* silent */ }
        },

        async markAllRead() {
            try {
                await fetch(`${API}/mark-all-read`, {
                    method: 'PATCH',
                    headers: HEADERS,
                    credentials: 'same-origin',
                });
                this.recent.forEach(n => n.is_unread = false);
                this.unreadCount = 0;
            } catch (e) { /* silent */ }
        },

        iconPath, iconBgClass,
    };
}

window.notificationsCenter = notificationsCenter;
window.notificationBell = notificationBell;

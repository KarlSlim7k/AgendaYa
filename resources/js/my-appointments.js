/**
 * Mis Citas - Componente Alpine.js para gesti\u00f3n de citas del usuario final.
 *
 * Consume los endpoints /api/v1/my/appointments/* para listar, filtrar,
 * ver detalle, cancelar y reagendar citas.
 */

const API_BASE = '/api/v1/my';

function myAppointments() {
    return {
        tabs: [
            { key: 'upcoming', label: 'Pr\u00f3ximas' },
            { key: 'past', label: 'Pasadas' },
            { key: 'cancelled', label: 'Canceladas' },
            { key: 'all', label: 'Todas' },
        ],
        activeTab: 'upcoming',
        search: '',
        appointments: [],
        counts: {},
        pagination: { current_page: 1, last_page: 1, per_page: 15, total: 0 },
        loading: false,

        showDetail: false,
        currentDetail: null,
        showCancelConfirm: false,
        cancelReason: '',
        cancelLoading: false,
        appointmentToCancel: null,

        showReschedule: false,
        rescheduleLoading: false,
        rescheduleError: '',
        rescheduleData: { employee_id: '', fecha_hora_inicio: '', notas_cliente: '' },
        appointmentToReschedule: null,

        toast: { show: false, message: '', type: 'success' },

        get csrfToken() {
            return window.csrfToken || document.querySelector('meta[name="csrf-token"]')?.content || '';
        },

        get emptyTitle() {
            const map = {
                upcoming: 'No tienes citas pr\u00f3ximas',
                past: 'A\u00fan no tienes citas pasadas',
                cancelled: 'No tienes citas canceladas',
                all: 'A\u00fan no has reservado ninguna cita',
            };
            return map[this.activeTab] || '';
        },

        get emptyMessage() {
            const map = {
                upcoming: 'Cuando reserves una cita aparecer\u00e1 aqu\u00ed.',
                past: 'Tus citas completadas e hist\u00f3rico se mostrar\u00e1n aqu\u00ed.',
                cancelled: 'Las citas que canceles aparecer\u00e1n en esta secci\u00f3n.',
                all: 'Agenda tu primera cita en cualquiera de nuestros negocios.',
            };
            return map[this.activeTab] || '';
        },

        get minDateTime() {
            const now = new Date();
            now.setHours(now.getHours() + 3);
            return now.toISOString().slice(0, 16);
        },

        init() {
            this.reload();
        },

        async reload() {
            this.loading = true;
            try {
                const params = new URLSearchParams({
                    tab: this.activeTab,
                    page: this.pagination.current_page,
                    per_page: this.pagination.per_page,
                });
                if (this.search) params.set('search', this.search);

                const res = await fetch(`${API_BASE}/appointments?${params}`, {
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                    },
                    credentials: 'same-origin',
                });

                if (!res.ok) {
                    throw new Error(`HTTP ${res.status}`);
                }

                const json = await res.json();
                this.appointments = json.data || [];
                this.pagination = {
                    current_page: json.meta?.current_page || 1,
                    last_page: json.meta?.last_page || 1,
                    per_page: json.meta?.per_page || 15,
                    total: json.meta?.total || 0,
                };
                this.counts[this.activeTab] = this.pagination.total;
            } catch (err) {
                console.error('Error cargando citas:', err);
                this.showToast('Error al cargar tus citas', 'error');
            } finally {
                this.loading = false;
            }
        },

        switchTab(key) {
            this.activeTab = key;
            this.pagination.current_page = 1;
            this.reload();
        },

        goToPage(page) {
            if (page < 1 || page > this.pagination.last_page) return;
            this.pagination.current_page = page;
            this.reload();
        },

        async openDetail(apt) {
            try {
                const res = await fetch(`${API_BASE}/appointments/${apt.id}`, {
                    headers: { 'Accept': 'application/json' },
                    credentials: 'same-origin',
                });
                if (!res.ok) throw new Error(`HTTP ${res.status}`);
                const json = await res.json();
                this.currentDetail = json.data;
                this.showDetail = true;
            } catch (err) {
                console.error('Error cargando detalle:', err);
                this.showToast('Error al cargar el detalle', 'error');
            }
        },

        closeDetail() {
            this.showDetail = false;
            this.currentDetail = null;
        },

        confirmCancel(apt) {
            this.appointmentToCancel = apt;
            this.cancelReason = '';
            this.showCancelConfirm = true;
        },

        async doCancel() {
            if (!this.appointmentToCancel) return;
            this.cancelLoading = true;
            try {
                const res = await fetch(`${API_BASE}/appointments/${this.appointmentToCancel.id}/cancel`, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({ motivo_cancelacion: this.cancelReason || null }),
                });
                const json = await res.json();
                if (!res.ok) {
                    throw new Error(json.message || `HTTP ${res.status}`);
                }
                this.showCancelConfirm = false;
                this.showDetail = false;
                this.showToast('Cita cancelada exitosamente', 'success');
                this.reload();
            } catch (err) {
                console.error('Error cancelando:', err);
                this.showToast(err.message || 'Error al cancelar la cita', 'error');
            } finally {
                this.cancelLoading = false;
            }
        },

        openReschedule(apt) {
            this.appointmentToReschedule = apt;
            this.rescheduleData = {
                employee_id: apt.employee.id,
                fecha_hora_inicio: '',
                notas_cliente: '',
            };
            this.rescheduleError = '';
            this.showReschedule = true;
        },

        closeReschedule() {
            this.showReschedule = false;
            this.appointmentToReschedule = null;
            this.rescheduleError = '';
        },

        async doReschedule() {
            if (!this.appointmentToReschedule) return;
            if (!this.rescheduleData.fecha_hora_inicio) {
                this.rescheduleError = 'Selecciona fecha y hora';
                return;
            }
            this.rescheduleLoading = true;
            this.rescheduleError = '';
            try {
                const fechaLocal = new Date(this.rescheduleData.fecha_hora_inicio);
                const fechaUtc = fechaLocal.toISOString();

                const res = await fetch(`${API_BASE}/appointments/${this.appointmentToReschedule.id}/reschedule`, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({
                        employee_id: this.rescheduleData.employee_id,
                        fecha_hora_inicio: fechaUtc,
                        notas_cliente: this.rescheduleData.notas_cliente || null,
                    }),
                });
                const json = await res.json();
                if (!res.ok) {
                    throw new Error(json.message || `HTTP ${res.status}`);
                }
                this.closeReschedule();
                this.showDetail = false;
                this.showToast('Cita reagendada exitosamente', 'success');
                this.reload();
            } catch (err) {
                console.error('Error reagendando:', err);
                this.rescheduleError = err.message || 'Error al reagendar';
            } finally {
                this.rescheduleLoading = false;
            }
        },

        exportIcal() {
            window.location.href = `${API_BASE}/appointments/export.ics`;
        },

        showToast(message, type = 'success') {
            this.toast = { show: true, message, type };
            setTimeout(() => { this.toast.show = false; }, 4000);
        },

        formatDate(iso) {
            if (!iso) return '';
            const d = new Date(iso);
            return d.toLocaleDateString('es-MX', {
                weekday: 'short',
                day: 'numeric',
                month: 'short',
                year: 'numeric',
            });
        },

        formatTime(iso) {
            if (!iso) return '';
            const d = new Date(iso);
            return d.toLocaleTimeString('es-MX', { hour: '2-digit', minute: '2-digit' });
        },

        statusBadgeClass(estado) {
            const map = {
                pending: 'bg-amber-500/20 text-amber-300',
                confirmed: 'bg-emerald-500/20 text-emerald-300',
                completed: 'bg-slate-500/20 text-slate-300',
                cancelled: 'bg-rose-500/20 text-rose-300',
                no_show: 'bg-orange-500/20 text-orange-300',
            };
            return map[estado] || 'bg-slate-700 text-slate-300';
        },
    };
}

window.myAppointments = myAppointments;

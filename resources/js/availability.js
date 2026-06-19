/**
 * Availability Explorer - Alpine.js component para /disponibilidad.
 *
 * Carga businesses + servicios + sucursales, calendar grid mensual,
 * y slots detallados por d\u00eda. Al hacer click en un slot, redirige
 * al wizard de booking con datos pre-llenados.
 */

const API = '/api/v1/public/availability';
const HEADERS = {
    'Accept': 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
};

function availabilityExplorer() {
    return {
        businesses: [],
        monthDays: [],
        daySlots: [],

        filters: {
            businessId: '',
            serviceId: '',
            locationId: '',
        },

        viewYear: 0,
        viewMonth: 0,
        selectedDay: null,

        loading: false,
        loadingDay: false,

        toast: { show: false, message: '', type: 'success' },

        get selectedBusiness() {
            return this.businesses.find(b => String(b.id) === String(this.filters.businessId)) || null;
        },

        get availableServices() {
            return this.selectedBusiness ? this.selectedBusiness.servicios : [];
        },

        get selectedService() {
            return this.availableServices.find(s => String(s.id) === String(this.filters.serviceId)) || null;
        },

        get availableLocations() {
            return this.selectedBusiness ? this.selectedBusiness.sucursales : [];
        },

        get monthLabel() {
            const date = new Date(this.viewYear, this.viewMonth, 1);
            return date.toLocaleDateString('es-MX', { month: 'long', year: 'numeric' });
        },

        get dayDetailLabel() {
            if (!this.selectedDay) return '';
            const d = new Date(this.selectedDay + 'T12:00:00');
            return d.toLocaleDateString('es-MX', {
                weekday: 'long',
                day: 'numeric',
                month: 'long',
                year: 'numeric',
            });
        },

        get canGoPrev() {
            const today = new Date();
            const currentMonthStart = new Date(today.getFullYear(), today.getMonth(), 1);
            const viewMonthStart = new Date(this.viewYear, this.viewMonth, 1);
            return viewMonthStart > currentMonthStart;
        },

        async init() {
            const today = new Date();
            this.viewYear = today.getFullYear();
            this.viewMonth = today.getMonth();
            await this.loadBusinesses();
        },

        async loadBusinesses() {
            try {
                const res = await fetch(`${API}/businesses`, { headers: HEADERS });
                const json = await res.json();
                this.businesses = json.data || [];
            } catch (e) {
                console.error('Error cargando negocios:', e);
                this.showToast('Error al cargar negocios', 'error');
            }
        },

        onBusinessChange() {
            this.filters.serviceId = '';
            this.filters.locationId = '';
            this.selectedDay = null;
            this.daySlots = [];
            if (this.filters.businessId) {
                this.reload();
            } else {
                this.monthDays = [];
            }
        },

        onServiceChange() {
            this.filters.locationId = '';
            this.selectedDay = null;
            this.daySlots = [];
            if (this.filters.serviceId) {
                this.reload();
            }
        },

        async reload() {
            if (!this.filters.businessId || !this.filters.serviceId) return;
            this.loading = true;
            this.selectedDay = null;
            this.daySlots = [];

            const firstDay = new Date(this.viewYear, this.viewMonth, 1);
            const lastDay = new Date(this.viewYear, this.viewMonth + 1, 0);

            const params = new URLSearchParams({
                business_id: this.filters.businessId,
                service_id: this.filters.serviceId,
                fecha_inicio: this.formatDateForApi(firstDay),
                fecha_fin: this.formatDateForApi(lastDay),
            });
            if (this.filters.locationId) {
                params.set('location_id', this.filters.locationId);
            }

            try {
                const res = await fetch(`${API}/summary?${params}`, { headers: HEADERS });
                const json = await res.json();
                if (json.data) {
                    this.monthDays = json.data.days || [];
                } else if (json.message) {
                    this.showToast(json.message, 'error');
                    this.monthDays = [];
                }
            } catch (e) {
                console.error('Error cargando resumen:', e);
                this.showToast('Error al cargar disponibilidad', 'error');
                this.monthDays = [];
            } finally {
                this.loading = false;
            }
        },

        prevMonth() {
            if (!this.canGoPrev) return;
            if (this.viewMonth === 0) {
                this.viewMonth = 11;
                this.viewYear -= 1;
            } else {
                this.viewMonth -= 1;
            }
            this.reload();
        },

        nextMonth() {
            if (this.viewMonth === 11) {
                this.viewMonth = 0;
                this.viewYear += 1;
            } else {
                this.viewMonth += 1;
            }
            this.reload();
        },

        async selectDay(day) {
            if (day.es_pasado || day.slots_count === 0) return;
            this.selectedDay = day.fecha;
            this.loadingDay = true;
            this.daySlots = [];

            const params = new URLSearchParams({
                business_id: this.filters.businessId,
                service_id: this.filters.serviceId,
                fecha: day.fecha,
            });
            if (this.filters.locationId) {
                params.set('location_id', this.filters.locationId);
            }

            try {
                const res = await fetch(`${API}/day?${params}`, { headers: HEADERS });
                const json = await res.json();
                if (json.data) {
                    this.daySlots = json.data.slots_por_empleado || [];
                }
            } catch (e) {
                console.error('Error cargando d\u00eda:', e);
                this.showToast('Error al cargar horarios', 'error');
            } finally {
                this.loadingDay = false;
            }
        },

        bookSlot(emp, slot) {
            if (!this.selectedBusiness) return;
            const params = new URLSearchParams({
                service: this.filters.serviceId,
                employee: emp.employee_id,
                datetime: slot.iso,
            });
            if (this.filters.locationId) {
                params.set('location', this.filters.locationId);
            }
            window.location.href = `/booking/${this.selectedBusiness.slug}?${params}`;
        },

        goToBooking() {
            if (!this.selectedBusiness || !this.selectedService) return;
            const params = new URLSearchParams({ service: this.filters.serviceId });
            if (this.filters.locationId) params.set('location', this.filters.locationId);
            window.location.href = `/booking/${this.selectedBusiness.slug}?${params}`;
        },

        formatDateForApi(date) {
            const y = date.getFullYear();
            const m = String(date.getMonth() + 1).padStart(2, '0');
            const d = String(date.getDate()).padStart(2, '0');
            return `${y}-${m}-${d}`;
        },

        formatShortDay(fecha) {
            const d = new Date(fecha + 'T12:00:00');
            return d.toLocaleDateString('es-MX', { weekday: 'short' });
        },

        formatDayNumber(fecha) {
            const d = new Date(fecha + 'T12:00:00');
            return d.getDate();
        },

        showToast(message, type = 'success') {
            this.toast = { show: true, message, type };
            setTimeout(() => { this.toast.show = false; }, 4000);
        },
    };
}

window.availabilityExplorer = availabilityExplorer;

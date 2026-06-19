/**
 * Businesses Discovery - Alpine.js components para landing p\u00fablica.
 *
 * Incluye:
 *  - businessesDiscovery(): landing /negocios con filtros y paginaci\u00f3n
 *  - businessDetail(slug): vista /n/{slug} de detalle de un negocio
 */

const API_BASE = '/api/v1';

// Asegurar disponibilidad inmediata en caso de que Alpine.js ya est\u00e9 inicializado
const ensureGlobalFunctions = () => {
    if (!window.businessesDiscovery) {
        window.businessesDiscovery = businessesDiscovery;
    }
    if (!window.businessDetail) {
        window.businessDetail = businessDetail;
    }
};

document.addEventListener('DOMContentLoaded', ensureGlobalFunctions);
ensureGlobalFunctions();

function businessesDiscovery() {
    return {
        businesses: [],
        categories: [],
        cities: [],
        pagination: { current_page: 1, last_page: 1, per_page: 12, total: 0 },
        loading: false,
        filters: {
            search: '',
            category: '',
            location: '',
            sort: 'recent',
        },

        get hasFilters() {
            return this.filters.search || this.filters.category || this.filters.location || this.filters.sort !== 'recent';
        },

        async init() {
            await Promise.all([this.loadFilters(), this.reload()]);
            this.loadFromUrl();
        },

        async loadFilters() {
            try {
                const [catRes, cityRes] = await Promise.all([
                    fetch(`${API_BASE}/businesses/filters/categories`).then(r => r.json()),
                    fetch(`${API_BASE}/businesses/filters/cities`).then(r => r.json()),
                ]);
                this.categories = catRes.data || [];
                this.cities = cityRes.data || [];
            } catch (e) {
                console.error('Error cargando filtros:', e);
            }
        },

        loadFromUrl() {
            const params = new URLSearchParams(window.location.search);
            if (params.has('categoria')) this.filters.category = params.get('categoria');
            if (params.has('ciudad')) this.filters.location = params.get('ciudad');
            if (params.has('sort')) this.filters.sort = params.get('sort');
        },

        syncUrl() {
            const params = new URLSearchParams();
            if (this.filters.category) params.set('categoria', this.filters.category);
            if (this.filters.location) params.set('ciudad', this.filters.location);
            if (this.filters.sort && this.filters.sort !== 'recent') params.set('sort', this.filters.sort);
            const queryString = params.toString();
            const url = window.location.pathname + (queryString ? '?' + queryString : '');
            window.history.replaceState({}, '', url);
        },

        async reload() {
            this.loading = true;
            this.syncUrl();
            try {
                const params = new URLSearchParams({
                    page: this.pagination.current_page,
                    per_page: this.pagination.per_page,
                    sort: this.filters.sort,
                });
                if (this.filters.search) params.set('search', this.filters.search);
                if (this.filters.category) params.set('category', this.filters.category);
                if (this.filters.location) params.set('location', this.filters.location);

                const res = await fetch(`${API_BASE}/businesses?${params}`, {
                    headers: { Accept: 'application/json' },
                });
                if (!res.ok) throw new Error(`HTTP ${res.status}`);
                const json = await res.json();
                this.businesses = json.data || [];
                this.pagination = {
                    current_page: json.meta?.current_page || 1,
                    last_page: json.meta?.last_page || 1,
                    per_page: json.meta?.per_page || 12,
                    total: json.meta?.total || 0,
                };
            } catch (e) {
                console.error('Error cargando negocios:', e);
                this.businesses = [];
            } finally {
                this.loading = false;
            }
        },

        setCategory(category) {
            this.filters.category = category;
            this.pagination.current_page = 1;
            this.reload();
        },

        resetFilters() {
            this.filters = { search: '', category: '', location: '', sort: 'recent' };
            this.pagination.current_page = 1;
            this.reload();
        },

        goToPage(page) {
            if (page < 1 || page > this.pagination.last_page) return;
            this.pagination.current_page = page;
            this.reload();
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },
    };
}

function businessDetail(slug) {
    return {
        slug: slug,
        business: null,
        loading: true,
        notFound: false,

        async init() {
            await this.load();
        },

        async load() {
            this.loading = true;
            this.notFound = false;
            try {
                const res = await fetch(`${API_BASE}/businesses/by-slug/${encodeURIComponent(this.slug)}`, {
                    headers: { Accept: 'application/json' },
                });
                if (res.status === 404) {
                    this.notFound = true;
                    return;
                }
                if (!res.ok) throw new Error(`HTTP ${res.status}`);
                const json = await res.json();
                this.business = json.data;
                document.title = (this.business?.nombre || 'Negocio') + ' - AgendaYa';
            } catch (e) {
                console.error('Error cargando negocio:', e);
                this.notFound = true;
            } finally {
                this.loading = false;
            }
        },
    };
}

window.businessesDiscovery = businessesDiscovery;
window.businessDetail = businessDetail;

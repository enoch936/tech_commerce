import Alpine from 'alpinejs';
import { registerAdminLive } from './admin-live';

window.Alpine = Alpine;

registerAdminLive(Alpine);

Alpine.data('commandPalette', () => ({
    open: false,
    query: '',
    results: [],
    loading: false,
    async search() {
        if (this.query.trim().length < 2) {
            this.results = [];
            return;
        }

        this.loading = true;
        try {
            const response = await fetch(`/admin/search?q=${encodeURIComponent(this.query)}`, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            const payload = await response.json();
            this.results = payload.results || [];
        } finally {
            this.loading = false;
        }
    },
}));

Alpine.start();

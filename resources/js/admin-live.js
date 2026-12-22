const DEFAULT_COUNTS = {
    products: 0,
    categories: 0,
    brands: 0,
    inventory: 0,
    reviews: 0,
    orders: 0,
    payments: 0,
    users: 0,
    coupons: 0,
    promotions: 0,
    delivery_zones: 0,
    banners: 0,
    homepage_sections: 0,
    pages: 0,
    messages: 0,
    roles: 0,
};

const DEFAULT_BADGES = {
    low_stock: 0,
    pending_reviews: 0,
    pending_orders: 0,
    new_messages: 0,
};

function readInitialConfig() {
    const node = document.getElementById('et-admin-live-config');
    if (!node) {
        return {};
    }

    try {
        return JSON.parse(node.textContent || '{}');
    } catch {
        return {};
    }
}

export function registerAdminLive(Alpine) {
    Alpine.data('adminLive', () => ({
        badges: { ...DEFAULT_BADGES },
        badgeVisible: {
            low_stock: false,
            pending_reviews: false,
            pending_orders: false,
            new_messages: false,
        },
        counts: { ...DEFAULT_COUNTS },
        revisions: {},
        notifications: [],
        unreadCount: 0,
        endpoint: '',
        readUrlTemplate: '',
        readAllUrl: '',
        resource: '',
        notificationsOpen: false,
        liveStatus: 'connecting',
        liveError: '',
        updateAvailable: false,
        formDirty: false,
        pollHandle: null,
        requestInFlight: false,
        hasLoaded: false,
        started: false,

        init() {
            const configuration = readInitialConfig();
            this.badges = { ...DEFAULT_BADGES, ...(configuration.badges || {}) };
            this.counts = { ...DEFAULT_COUNTS, ...(configuration.counts || {}) };
            this.revisions = configuration.revisions || {};
            this.unreadCount = Number(configuration.unread_count || 0);
            this.endpoint = configuration.endpoint || '';
            this.readUrlTemplate = configuration.read_url_template || '';
            this.readAllUrl = configuration.read_all_url || '';
            this.resource = configuration.resource || '';
            this.setNotifications(configuration.notifications || []);
            this.syncDerived();
            this.start();
        },

        setNotifications(items) {
            this.notifications = (Array.isArray(items) ? items : []).map((item) => ({
                ...item,
                title: item.title || '',
                message: item.message || '',
                url: item.url || '',
                time_label: this.notificationTime(item.created_at),
                dot_class: item.read ? 'bg-transparent' : 'bg-blue-600 dark:bg-blue-400',
                row_class: item.read ? '' : 'bg-zinc-50/70 dark:bg-zinc-900/50',
            }));
        },

        syncDerived() {
            for (const key of Object.keys(DEFAULT_BADGES)) {
                this.badgeVisible[key] = Number(this.badges[key] || 0) > 0;
            }
        },

        get notificationsExpanded() {
            return this.notificationsOpen ? 'true' : 'false';
        },

        get hasUnread() {
            return Number(this.unreadCount || 0) > 0;
        },

        get unreadBadgeText() {
            const total = Number(this.unreadCount || 0);
            return total > 99 ? '99+' : String(total);
        },

        get unreadSubtitle() {
            return `${Number(this.unreadCount || 0)} unread`;
        },

        get showSkeleton() {
            return !this.hasLoaded && this.requestInFlight && this.notifications.length === 0;
        },

        get hasNotifications() {
            return this.notifications.length > 0;
        },

        get isEmptyNotifications() {
            return !this.showSkeleton && this.notifications.length === 0;
        },

        get statusDotClass() {
            return this.liveStatus === 'live' ? 'bg-emerald-500' : 'bg-amber-500';
        },

        get statusText() {
            return this.liveStatus === 'live' ? 'Live' : 'Reconnecting';
        },

        toggleNotifications() {
            this.notificationsOpen = !this.notificationsOpen;
        },

        closeNotifications() {
            this.notificationsOpen = false;
        },

        reloadPage() {
            window.location.reload();
        },

        start() {
            if (this.started || !this.endpoint) {
                return;
            }
            this.started = true;

            document.addEventListener('input', (event) => {
                if (event.target instanceof HTMLElement && event.target.closest('main form')) {
                    this.formDirty = true;
                }
            });
            document.addEventListener('change', (event) => {
                if (event.target instanceof HTMLElement && event.target.closest('main form')) {
                    this.formDirty = true;
                }
            });

            this.refresh();
            this.pollHandle = window.setInterval(() => {
                if (document.visibilityState === 'visible') {
                    this.refresh();
                }
            }, 10000);
        },

        async refresh() {
            if (this.requestInFlight || !this.endpoint) return;

            this.requestInFlight = true;
            try {
                const response = await fetch(this.endpoint, {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                });
                if (!response.ok) {
                    throw new Error(`Admin live update returned HTTP ${response.status}`);
                }

                const snapshot = await response.json();
                const changed = this.hasLoaded && this.hasRelevantRevisionChanged(snapshot.revisions || {});
                this.badges = { ...DEFAULT_BADGES, ...(snapshot.badges || {}) };
                this.counts = { ...DEFAULT_COUNTS, ...(snapshot.counts || {}) };
                this.revisions = snapshot.revisions || {};
                this.unreadCount = Number(snapshot.unread_count || 0);
                this.setNotifications(snapshot.notifications || []);
                this.syncDerived();
                this.liveStatus = 'live';
                this.liveError = '';
                this.hasLoaded = true;

                if (changed) {
                    if (this.formDirty) {
                        this.updateAvailable = true;
                    } else {
                        window.location.reload();
                    }
                }
            } catch (error) {
                this.liveStatus = 'reconnecting';
                this.liveError = error instanceof Error ? error.message : 'Unable to refresh admin data.';
                console.error('Admin live update failed:', error);
            } finally {
                this.requestInFlight = false;
            }
        },

        hasRelevantRevisionChanged(nextRevisions) {
            const dependencies = {
                dashboard: ['orders', 'products', 'inventories', 'users', 'payments', 'reviews'],
                orders: ['orders', 'payments'],
                finance: ['orders', 'payments'],
                reports: ['orders', 'payments'],
                inventory: ['inventories', 'products'],
                messages: ['contact_messages'],
                reviews: ['reviews'],
                products: ['products'],
                categories: ['categories'],
                brands: ['brands'],
                users: ['users'],
                coupons: ['coupons'],
                promotions: ['promotions'],
                banners: ['banners'],
                homepage_sections: ['homepage_sections'],
                pages: ['cms_pages'],
                delivery_zones: ['delivery_zones'],
                roles: ['roles'],
                settings: ['store_settings'],
            };
            const resources = dependencies[this.resource] || [];

            return resources.some((resource) => this.revisions[resource] !== nextRevisions[resource]);
        },

        async markRead(notification) {
            try {
                const response = await fetch(this.readUrlTemplate.replace('__id__', notification.id), {
                    method: 'PATCH',
                    headers: this.mutationHeaders(),
                    credentials: 'same-origin',
                });
                if (!response.ok) {
                    throw new Error(`Marking notification read returned HTTP ${response.status}`);
                }

                notification.read = true;
                notification.dot_class = 'bg-transparent';
                notification.row_class = '';
                this.unreadCount = Math.max(0, Number(this.unreadCount || 0) - 1);
            } catch (error) {
                this.setLiveError(error);
                throw error;
            }
        },

        async openNotification() {
            const targetId = this.$el?.dataset?.id ?? this.notification?.id;
            const item = this.notifications.find((n) => String(n.id) === String(targetId)) || this.notification;
            if (!item) return;

            if (!item.read) {
                await this.markRead(item);
            }

            if (item.url) {
                window.location.assign(item.url);
            }
        },

        async markAllRead() {
            try {
                const response = await fetch(this.readAllUrl, {
                    method: 'PATCH',
                    headers: this.mutationHeaders(),
                    credentials: 'same-origin',
                });
                if (!response.ok) {
                    throw new Error(`Marking notifications read returned HTTP ${response.status}`);
                }

                this.setNotifications(this.notifications.map((notification) => ({ ...notification, read: true })));
                this.unreadCount = 0;
            } catch (error) {
                this.setLiveError(error);
                throw error;
            }
        },

        setLiveError(error) {
            this.liveStatus = 'reconnecting';
            this.liveError = error instanceof Error ? error.message : 'Unable to update notifications.';
            console.error('Admin notification update failed:', error);
        },

        mutationHeaders() {
            return {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
            };
        },

        notificationTime(value) {
            if (!value) return '';

            const date = new Date(value);
            return Number.isNaN(date.getTime()) ? '' : date.toLocaleString();
        },
    }));
}

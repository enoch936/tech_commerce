export function registerAdminLive(Alpine) {
    Alpine.data('adminLive', (configuration) => ({
        badges: configuration.badges,
        counts: configuration.counts,
        revisions: configuration.revisions,
        notifications: configuration.notifications,
        unreadCount: configuration.unread_count,
        endpoint: configuration.endpoint,
        readUrlTemplate: configuration.read_url_template,
        readAllUrl: configuration.read_all_url,
        resource: configuration.resource,
        notificationsOpen: false,
        liveStatus: 'connecting',
        liveError: '',
        updateAvailable: false,
        formDirty: false,
        pollHandle: null,
        requestInFlight: false,
        hasLoaded: false,

        start() {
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
            if (this.requestInFlight) return;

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
                const changed = this.hasLoaded && this.hasRelevantRevisionChanged(snapshot.revisions);
                this.badges = snapshot.badges;
                this.counts = snapshot.counts;
                this.revisions = snapshot.revisions;
                this.notifications = snapshot.notifications;
                this.unreadCount = snapshot.unread_count;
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
                this.unreadCount = Math.max(0, this.unreadCount - 1);
            } catch (error) {
                this.setLiveError(error);
                throw error;
            }
        },

        async openNotification(notification) {
            if (!notification.read) {
                await this.markRead(notification);
            }

            if (notification.url) {
                window.location.assign(notification.url);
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

                this.notifications = this.notifications.map((notification) => ({ ...notification, read: true }));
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

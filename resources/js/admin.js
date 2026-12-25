import Alpine from '@alpinejs/csp';
import { registerAdminLive } from './admin-live';

window.Alpine = Alpine;

function readJsonScript(id, fallback = []) {
    const node = document.getElementById(id);
    if (!node) {
        return fallback;
    }

    try {
        return JSON.parse(node.textContent || 'null') ?? fallback;
    } catch {
        return fallback;
    }
}

function readStoredJson(key, fallback = {}) {
    try {
        const raw = localStorage.getItem(key);
        return raw ? JSON.parse(raw) : fallback;
    } catch {
        return fallback;
    }
}

function writeStoredValue(key, value) {
    try {
        localStorage.setItem(key, value);
    } catch {
        // Ignore storage quota or private browsing errors.
    }
}

function toastAppearance(type) {
    switch (type) {
        case 'success':
            return {
                boxClass: 'border-emerald-200 bg-white text-zinc-950 dark:border-emerald-500/30 dark:bg-zinc-900 dark:text-zinc-50',
                iconWrapClass: 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300',
                isSuccess: true,
                isError: false,
                isWarning: false,
                isInfo: false,
            };
        case 'error':
            return {
                boxClass: 'border-rose-200 bg-white text-zinc-950 dark:border-rose-500/30 dark:bg-zinc-900 dark:text-zinc-50',
                iconWrapClass: 'bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-300',
                isSuccess: false,
                isError: true,
                isWarning: false,
                isInfo: false,
            };
        case 'warning':
            return {
                boxClass: 'border-amber-200 bg-white text-zinc-950 dark:border-amber-500/30 dark:bg-zinc-900 dark:text-zinc-50',
                iconWrapClass: 'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300',
                isSuccess: false,
                isError: false,
                isWarning: true,
                isInfo: false,
            };
        default:
            return {
                boxClass: 'border-blue-200 bg-white text-zinc-950 dark:border-blue-500/30 dark:bg-zinc-900 dark:text-zinc-50',
                iconWrapClass: 'bg-blue-50 text-blue-600 dark:bg-blue-500/15 dark:text-blue-300',
                isSuccess: false,
                isError: false,
                isWarning: false,
                isInfo: true,
            };
    }
}

registerAdminLive(Alpine);

Alpine.data('inlineEditor', () => ({
    editing: false,

    toggleEditing() {
        this.editing = !this.editing;
    },

    closeEditor() {
        this.editing = false;
    },
}));

Alpine.data('confirmDialog', () => ({
    confirmOpen: false,

    openConfirm() {
        this.confirmOpen = true;
    },

    closeConfirm() {
        this.confirmOpen = false;
    },
}));

Alpine.data('productForm', () => ({
    tab: 'general',

    showGeneral() {
        this.tab = 'general';
    },

    showMedia() {
        this.tab = 'media';
    },

    showPricing() {
        this.tab = 'pricing';
    },

    showInventory() {
        this.tab = 'inventory';
    },

    showVariants() {
        this.tab = 'variants';
    },

    showSeo() {
        this.tab = 'seo';
    },

    get generalTabClass() {
        return this.tab === 'general' ? 'bg-white text-zinc-950 shadow-sm dark:bg-zinc-800 dark:text-white' : 'text-zinc-500 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-white';
    },

    get mediaTabClass() {
        return this.tab === 'media' ? 'bg-white text-zinc-950 shadow-sm dark:bg-zinc-800 dark:text-white' : 'text-zinc-500 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-white';
    },

    get pricingTabClass() {
        return this.tab === 'pricing' ? 'bg-white text-zinc-950 shadow-sm dark:bg-zinc-800 dark:text-white' : 'text-zinc-500 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-white';
    },

    get inventoryTabClass() {
        return this.tab === 'inventory' ? 'bg-white text-zinc-950 shadow-sm dark:bg-zinc-800 dark:text-white' : 'text-zinc-500 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-white';
    },

    get variantsTabClass() {
        return this.tab === 'variants' ? 'bg-white text-zinc-950 shadow-sm dark:bg-zinc-800 dark:text-white' : 'text-zinc-500 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-white';
    },

    get seoTabClass() {
        return this.tab === 'seo' ? 'bg-white text-zinc-950 shadow-sm dark:bg-zinc-800 dark:text-white' : 'text-zinc-500 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-white';
    },

    get isGeneral() {
        return this.tab === 'general';
    },

    get isMedia() {
        return this.tab === 'media';
    },

    get isPricing() {
        return this.tab === 'pricing';
    },

    get isInventory() {
        return this.tab === 'inventory';
    },

    get isVariants() {
        return this.tab === 'variants';
    },

    get isSeo() {
        return this.tab === 'seo';
    },
}));

Alpine.data('productMediaUpload', () => ({
    errors: [],
    existingCount: 0,

    init() {
        this.existingCount = Number(this.$el.dataset.existingCount || 0);
    },

    onFiles(fileList) {
        this.errors = [];
        const files = Array.from(fileList || []);
        if (this.existingCount + files.length > 12) this.errors.push('Maximum 12 images are allowed.');

        const allowed = ['image/jpeg', 'image/png', 'image/webp'];
        files.forEach((file) => {
            if (!allowed.includes(file.type)) this.errors.push(`${file.name}: only JPEG, PNG or WebP is allowed.`);
            if (file.size > 5 * 1024 * 1024) this.errors.push(`${file.name}: file exceeds 5 MB.`);
        });
    },

    handleDrop(event) {
        this.onFiles(event.dataTransfer.files);
        this.$refs.fileInput.files = event.dataTransfer.files;
    },

    handleFileSelection(event) {
        this.onFiles(event.target.files);
    },

    get hasErrors() {
        return this.errors.length > 0;
    },

    get errorMessage() {
        return this.errors.join(' ');
    },
}));

Alpine.data('productRowActions', () => ({
    open: false,
    menu: false,

    toggleMenu() {
        this.menu = !this.menu;
    },

    closeMenu() {
        this.menu = false;
    },

    archive() {
        this.open = true;
        this.closeMenu();
    },

    closeArchive() {
        this.open = false;
    },
}));

Alpine.data('adminShell', () => ({
    sidebarCollapsed: false,
    mobileOpen: false,
    isDesktop: false,
    dark: false,
    tooltipVisible: false,
    tooltipText: '',
    tooltipTop: 0,
    tooltipLeft: 80,

    init() {
        this.sidebarCollapsed = document.documentElement.classList.contains('et-sidebar-collapsed');
        this.isDesktop = window.innerWidth >= 1024;
        this.dark = document.documentElement.classList.contains('dark');

        window.requestAnimationFrame(() => {
            document.documentElement.classList.add('et-admin-ready');
        });

        window.addEventListener('resize', () => {
            this.isDesktop = window.innerWidth >= 1024;
            if (this.isDesktop) {
                this.mobileOpen = false;
            }
            this.hideTooltip();
        });
    },

    get isDark() {
        return this.dark;
    },

    get isLight() {
        return !this.dark;
    },

    get darkPressed() {
        return this.dark ? 'true' : 'false';
    },

    get asideClass() {
        return this.mobileOpen ? 'translate-x-0' : '-translate-x-full';
    },

    get hamburgerExpanded() {
        if (this.isDesktop) {
            return this.sidebarCollapsed ? 'false' : 'true';
        }

        return this.mobileOpen ? 'true' : 'false';
    },

    get tooltipStyle() {
        return `top: ${this.tooltipTop}px; left: ${this.tooltipLeft}px;`;
    },

    toggleSidebar() {
        if (this.isDesktop) {
            this.sidebarCollapsed = !this.sidebarCollapsed;
            document.documentElement.classList.toggle('et-sidebar-collapsed', this.sidebarCollapsed);
            writeStoredValue('et-admin-sidebar', this.sidebarCollapsed ? 'collapsed' : 'expanded');
            this.hideTooltip();
            return;
        }

        this.mobileOpen = !this.mobileOpen;
    },

    closeMobile() {
        this.mobileOpen = false;
    },

    toggleDark() {
        this.dark = !this.dark;
        document.documentElement.classList.toggle('dark', this.dark);
        writeStoredValue('et-admin-theme', this.dark ? 'dark' : 'light');
    },

    openPalette() {
        window.dispatchEvent(new CustomEvent('et:open-palette'));
    },

    handleEscape() {
        this.mobileOpen = false;
        this.hideTooltip();
    },

    showTooltip(event) {
        const target = event?.currentTarget;
        if (window.innerWidth < 1024 || !this.sidebarCollapsed || !target) {
            return;
        }

        const text = target.dataset.railTooltip || '';
        if (!text) {
            return;
        }

        const rect = target.getBoundingClientRect();
        this.tooltipText = text;
        this.tooltipTop = Math.round(rect.top + rect.height / 2);
        this.tooltipLeft = Math.round(rect.right + 10);
        this.tooltipVisible = true;
    },

    hideTooltip() {
        this.tooltipVisible = false;
    },
}));

Alpine.data('navGroup', () => ({
    open: true,
    groupKey: '',

    init() {
        this.groupKey = this.$el?.dataset?.groupKey || '';
        const hasActive = this.$el?.dataset?.hasActive === '1';
        const stored = readStoredJson('et-admin-nav-groups', {});

        if (hasActive) {
            this.open = true;
            if (this.groupKey) {
                stored[this.groupKey] = true;
                writeStoredValue('et-admin-nav-groups', JSON.stringify(stored));
            }
            return;
        }

        if (this.groupKey && Object.prototype.hasOwnProperty.call(stored, this.groupKey)) {
            this.open = Boolean(stored[this.groupKey]);
        } else {
            this.open = true;
        }
    },

    get expandedString() {
        return this.open ? 'true' : 'false';
    },

    get bodyClass() {
        return this.open ? 'et-nav-group-body is-open' : 'et-nav-group-body';
    },

    get chevronClass() {
        return this.open
            ? 'h-3.5 w-3.5 text-zinc-400 transition-transform duration-200 rotate-180 dark:text-zinc-500'
            : 'h-3.5 w-3.5 text-zinc-400 transition-transform duration-200 dark:text-zinc-500';
    },

    toggle() {
        this.open = !this.open;
        if (!this.groupKey) {
            return;
        }

        const stored = readStoredJson('et-admin-nav-groups', {});
        stored[this.groupKey] = this.open;
        writeStoredValue('et-admin-nav-groups', JSON.stringify(stored));
    },
}));

Alpine.data('commandPalette', () => ({
    open: false,
    query: '',
    results: [],
    loading: false,
    activeIndex: -1,

    get showHint() {
        return !this.loading && this.query.trim().length < 2;
    },

    get showEmpty() {
        return !this.loading && this.query.trim().length >= 2 && this.results.length === 0;
    },

    get hasResults() {
        return !this.loading && this.results.length > 0;
    },

    openPalette() {
        this.open = true;
        this.activeIndex = -1;
        this.$nextTick(() => {
            this.$refs.searchInput?.focus();
        });
    },

    closePalette() {
        this.open = false;
        this.activeIndex = -1;
    },

    moveDown() {
        if (this.results.length === 0) return;
        this.activeIndex = (this.activeIndex + 1) % this.results.length;
    },

    moveUp() {
        if (this.results.length === 0) return;
        this.activeIndex = this.activeIndex <= 0 ? this.results.length - 1 : this.activeIndex - 1;
    },

    selectActive() {
        const target = this.results[this.activeIndex] || this.results[0];
        if (target?.url) {
            window.location.assign(target.url);
        }
    },

    highlightItem() {
        const raw = this.idx !== undefined ? this.idx : this.$el?.dataset?.index;
        const idx = Number(raw ?? -1);
        if (!Number.isNaN(idx) && idx >= 0) {
            this.activeIndex = idx;
        }
    },

    resultRowClass() {
        const raw = this.idx !== undefined ? this.idx : this.$el?.dataset?.index;
        const idx = Number(raw ?? -1);
        const isActive = idx >= 0 && idx === this.activeIndex;
        return isActive
            ? 'flex items-center justify-between gap-3 rounded-lg bg-zinc-100 px-3 py-2.5 transition dark:bg-zinc-900'
            : 'flex items-center justify-between gap-3 rounded-lg px-3 py-2.5 transition hover:bg-zinc-50 dark:hover:bg-zinc-900';
    },

    async search() {
        if (this.query.trim().length < 2) {
            this.results = [];
            this.activeIndex = -1;
            return;
        }

        this.loading = true;
        try {
            const response = await fetch(`/admin/search?q=${encodeURIComponent(this.query)}`, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            const payload = await response.json();
            this.results = (payload.results || []).map((item) => {
                const rawType = String(item.type || 'Item').toLowerCase();
                const isOrder = rawType.includes('order');
                const isProduct = rawType.includes('product');
                const isCustomer = rawType.includes('customer') || rawType.includes('user');
                return {
                    ...item,
                    isOrder,
                    isProduct,
                    isCustomer,
                    isOther: !isOrder && !isProduct && !isCustomer,
                };
            });
            this.activeIndex = this.results.length > 0 ? 0 : -1;
        } finally {
            this.loading = false;
        }
    },
}));

Alpine.data('toastCenter', () => ({
    toasts: [],
    counter: 0,

    init() {
        const initial = readJsonScript('et-admin-toasts', []);
        if (Array.isArray(initial)) {
            for (const item of initial) {
                this.pushToast(item);
            }
        }
    },

    handleToastEvent(event) {
        if (event?.detail) {
            this.pushToast(event.detail);
        }
    },

    pushToast(item) {
        const id = ++this.counter;
        const type = item.type || 'info';
        const appearance = toastAppearance(type);
        this.toasts.push({
            id,
            type,
            title: item.title || '',
            message: item.message || '',
            ...appearance,
        });

        window.setTimeout(() => {
            this.removeById(id);
        }, Number(item.duration || 6000));
    },

    dismissToast() {
        const id = Number(this.$el?.dataset?.id ?? this.toast?.id ?? 0);
        this.removeById(id);
    },

    removeById(id) {
        this.toasts = this.toasts.filter((toast) => toast.id !== id);
    },
}));

Alpine.data('modalDialog', () => ({
    open: false,

    init() {
        this.open = this.$el?.dataset?.initialOpen === '1';
    },

    openModal() {
        this.open = true;
    },

    closeModal() {
        this.open = false;
    },

    toggleModal() {
        this.open = !this.open;
    },
}));

Alpine.data('dropdownMenu', () => ({
    open: false,

    get expandedString() {
        return this.open ? 'true' : 'false';
    },

    toggle() {
        this.open = !this.open;
    },

    openMenu() {
        this.open = true;
    },

    closeMenu() {
        this.open = false;
    },
}));

Alpine.data('tabGroup', () => ({
    activeTab: '',

    init() {
        this.activeTab = this.$el?.dataset?.defaultTab || '';
    },

    selectTab() {
        const target = this.$el?.dataset?.tab || '';
        if (target) {
            this.activeTab = target;
        }
    },

    isTabPanelVisible() {
        return (this.$el?.dataset?.tabPanel || '') === this.activeTab;
    },

    isTabSelected() {
        return (this.$el?.dataset?.tab || '') === this.activeTab ? 'true' : 'false';
    },

    tabButtonClass() {
        const isActive = (this.$el?.dataset?.tab || '') === this.activeTab;
        return isActive
            ? 'inline-flex items-center gap-2 whitespace-nowrap rounded-md bg-white px-3 py-1.5 text-sm font-medium text-zinc-950 shadow-sm dark:bg-zinc-800 dark:text-zinc-50'
            : 'inline-flex items-center gap-2 whitespace-nowrap rounded-md px-3 py-1.5 text-sm font-medium text-zinc-600 transition hover:text-zinc-950 dark:text-zinc-400 dark:hover:text-zinc-50';
    },
}));

Alpine.data('dataTable', () => ({
    selectedIds: [],
    allChecked: false,

    get hasSelection() {
        return this.selectedIds.length > 0;
    },

    get selectedCount() {
        return this.selectedIds.length;
    },

    get selectionSummary() {
        return `${this.selectedIds.length} selected`;
    },

    toggleAll() {
        const boxes = Array.from(this.$root.querySelectorAll('input[data-row-checkbox]'));
        const checked = Boolean(this.$el?.checked);
        for (const box of boxes) {
            box.checked = checked;
        }
        this.syncSelected();
    },

    toggleRow() {
        this.syncSelected();
    },

    clearSelection() {
        const boxes = Array.from(this.$root.querySelectorAll('input[data-row-checkbox], input[data-select-all]'));
        for (const box of boxes) {
            box.checked = false;
        }
        this.syncSelected();
    },

    syncSelected() {
        const boxes = Array.from(this.$root.querySelectorAll('input[data-row-checkbox]'));
        this.selectedIds = boxes.filter((box) => box.checked).map((box) => box.value);
        this.allChecked = boxes.length > 0 && this.selectedIds.length === boxes.length;
        const selectAll = this.$root.querySelector('input[data-select-all]');
        if (selectAll) {
            selectAll.checked = this.allChecked;
            selectAll.indeterminate = this.selectedIds.length > 0 && !this.allChecked;
        }
    },
}));

Alpine.data('dashboardRange', () => ({
    range: '30d',
    showCustomRange: false,
    dateInputsDisabled: true,

    init() {
        this.range = this.$el.dataset.initialRange || '30d';
        this.syncRange();
    },

    syncRange() {
        this.range = this.$refs.rangeSelect.value;
        this.showCustomRange = this.range === 'custom';
        this.dateInputsDisabled = !this.showCustomRange;
    },
}));

Alpine.data('dashboardChart', () => ({
    activeLabel: '',
    activeValue: '',
    activeOrders: '',
    hasActivePoint: false,

    focusPoint() {
        if (!this.$el) return;
        this.activeLabel = this.$el.dataset.label || '';
        this.activeValue = this.$el.dataset.value || '';
        this.activeOrders = this.$el.dataset.orders || '';
        this.hasActivePoint = Boolean(this.activeLabel);
    },

    clearPoint() {
        this.hasActivePoint = false;
        this.activeLabel = '';
        this.activeValue = '';
        this.activeOrders = '';
    },

    get summaryText() {
        if (!this.hasActivePoint) {
            return 'Hover or focus a day bar for exact figures';
        }
        return `${this.activeLabel}: ${this.activeValue} (${this.activeOrders})`;
    },
}));

function setupProductImageManager() {
    const form = document.querySelector('form[data-reorder-url]');
    if (!form) return;

    const csrf = form.querySelector('input[name="_token"]')?.value || '';
    const reorderUrl = form.dataset.reorderUrl;
    const updateTemplate = form.dataset.updateImageTemplate;
    const deleteTemplate = form.dataset.deleteImageTemplate;
    if (!reorderUrl || !updateTemplate || !deleteTemplate) return;

    const headers = {
        'X-CSRF-TOKEN': csrf,
        'Accept': 'application/json',
    };

    const updateUrl = (template, imageId) => template.replace('__IMAGE__', String(imageId));

    const cards = () => Array.from(form.querySelectorAll('[data-image-id]'));
    let draggedId = null;

    cards().forEach((card) => {
        card.addEventListener('dragstart', () => {
            draggedId = card.dataset.imageId;
        });
        card.addEventListener('dragover', (event) => event.preventDefault());
        card.addEventListener('drop', (event) => {
            event.preventDefault();
            if (!draggedId || draggedId === card.dataset.imageId) return;
            const grid = card.parentElement;
            const dragged = grid.querySelector(`[data-image-id="${draggedId}"]`);
            if (dragged) grid.insertBefore(dragged, card);
            const order = cards().map((item) => Number(item.dataset.imageId));
            fetch(reorderUrl, {
                method: 'PATCH',
                headers: { ...headers, 'Content-Type': 'application/json' },
                body: JSON.stringify({ order }),
            }).then((response) => {
                if (!response.ok) throw new Error('Could not reorder images.');
            }).catch((error) => window.easyTechToast?.('error', error.message));
        });
    });

    form.querySelectorAll('[data-primary-id]').forEach((button) => {
        button.addEventListener('click', async () => {
            const imageId = button.dataset.primaryId;
            const response = await fetch(updateUrl(updateTemplate, imageId), {
                method: 'PATCH',
                headers: { ...headers, 'Content-Type': 'application/json' },
                body: JSON.stringify({ is_primary: true }),
            });
            if (!response.ok) {
                window.easyTechToast?.('error', 'Could not set the main image.');
                return;
            }
            window.location.reload();
        });
    });

    form.querySelectorAll('[data-alt-id]').forEach((input) => {
        let timer = null;
        input.addEventListener('input', () => {
            window.clearTimeout(timer);
            timer = window.setTimeout(async () => {
                const imageId = input.dataset.altId;
                await fetch(updateUrl(updateTemplate, imageId), {
                    method: 'PATCH',
                    headers: { ...headers, 'Content-Type': 'application/json' },
                    body: JSON.stringify({ alt_text: input.value }),
                });
            }, 400);
        });
    });

    form.querySelectorAll('[data-replace-id]').forEach((input) => {
        input.addEventListener('change', async () => {
            const file = input.files?.[0];
            if (!file) return;
            const imageId = input.dataset.replaceId;
            const body = new FormData();
            body.append('image', file);
            body.append('_method', 'PATCH');
            const response = await fetch(updateUrl(updateTemplate, imageId), {
                method: 'POST',
                headers,
                body,
            });
            if (!response.ok) {
                window.easyTechToast?.('error', 'Could not replace image.');
                return;
            }
            window.location.reload();
        });
    });

    form.querySelectorAll('[data-delete-id]').forEach((button) => {
        button.addEventListener('click', async () => {
            if (!window.confirm('Delete this product image?')) return;
            const imageId = button.dataset.deleteId;
            const response = await fetch(updateUrl(deleteTemplate, imageId), {
                method: 'DELETE',
                headers,
            });
            if (!response.ok) {
                window.easyTechToast?.('error', 'Could not delete image.');
                return;
            }
            button.closest('[data-image-id]')?.remove();
        });
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', setupProductImageManager);
} else {
    setupProductImageManager();
}

function setupCategoryReorder() {
    const rows = Array.from(document.querySelectorAll('tr[data-category-id]'));
    if (!rows.length) return;
    let draggedId = null;
    rows.forEach((row) => {
        row.addEventListener('dragstart', () => { draggedId = row.dataset.categoryId; });
        row.addEventListener('dragover', (event) => event.preventDefault());
        row.addEventListener('drop', (event) => {
            event.preventDefault();
            if (!draggedId || draggedId === row.dataset.categoryId) return;
            const tbody = row.parentElement;
            const dragged = tbody.querySelector(`tr[data-category-id="${draggedId}"]`);
            if (dragged) tbody.insertBefore(dragged, row);
            const order = Array.from(tbody.querySelectorAll('tr[data-category-id]')).map((item) => Number(item.dataset.categoryId));
            const csrf = document.querySelector('input[name="_token"]')?.value || '';
            fetch('/admin/categories/reorder', {
                method: 'PATCH',
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({ order }),
            }).then((response) => {
                if (!response.ok) throw new Error('Could not reorder categories.');
                window.easyTechToast?.('success', 'Categories reordered.');
            }).catch((error) => window.easyTechToast?.('error', error.message));
        });
    });
}

function setupProductListTools() {
    const savedSelect = document.getElementById('savedProductView');
    const saveButton = document.getElementById('saveProductView');
    if (!savedSelect || !saveButton) return;

    const storageKey = 'easytech.productViews';
    let views = {};
    try {
        views = JSON.parse(localStorage.getItem(storageKey) || '{}');
    } catch {
        views = {};
    }

    const refreshViews = () => {
        savedSelect.innerHTML = '<option value="">Saved views</option>' + Object.keys(views)
            .map((name) => `<option value="${name.replaceAll('"', '&quot;')}">${name}</option>`)
            .join('');
    };
    refreshViews();

    saveButton.addEventListener('click', () => {
        const name = window.prompt('Saved view name');
        if (!name) return;
        views[name.trim()] = window.location.search;
        localStorage.setItem(storageKey, JSON.stringify(views));
        refreshViews();
        savedSelect.value = name.trim();
    });

    savedSelect.addEventListener('change', () => {
        const query = views[savedSelect.value];
        if (query !== undefined) window.location.href = window.location.pathname + query;
    });

    document.querySelectorAll('#productColumnChooser input[data-column]').forEach((input) => {
        const column = Number(input.dataset.column);
        const key = `easytech.productColumn.${column}`;
        const stored = localStorage.getItem(key);
        if (stored === 'false') input.checked = false;
        const apply = () => {
            localStorage.setItem(key, input.checked ? 'true' : 'false');
            document.querySelectorAll(`table th:nth-child(${column + 1}), table td:nth-child(${column + 1})`).forEach((cell) => {
                cell.hidden = !input.checked;
            });
        };
        input.addEventListener('change', apply);
        apply();
    });

    const quickUrlTemplate = window.location.pathname.replace(/\/$/, '') + '/__ID__/quick';
    const quickInputs = document.querySelectorAll('[data-quick-price], [data-quick-stock], [data-quick-status]');
    const csrf = document.querySelector('input[name="_token"]')?.value || '';

    quickInputs.forEach((input) => {
        const original = input.value;
        let timer = null;
        input.addEventListener('change', async () => {
            const id = input.dataset.quickPrice || input.dataset.quickStock || input.dataset.quickStatus;
            const body = new URLSearchParams();
            if (input.dataset.quickPrice !== undefined) body.set('price', input.value);
            if (input.dataset.quickStock !== undefined) body.set('stock_quantity', input.value);
            if (input.dataset.quickStatus !== undefined) body.set('is_active', input.value);
            body.set('_token', csrf);
            body.set('_method', 'PATCH');

            const response = await fetch(quickUrlTemplate.replace('__ID__', id), {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'Content-Type': 'application/x-www-form-urlencoded' },
                body,
            });
            if (!response.ok) {
                input.value = original;
                window.easyTechToast?.('error', 'Quick edit failed.');
                return;
            }
            window.easyTechToast?.('success', 'Updated. Click to undo.');
            input.dataset.undoValue = original;
            input.title = 'Click to undo';
        });

        input.addEventListener('dblclick', () => {
            if (input.dataset.undoValue === undefined) return;
            const id = input.dataset.quickPrice || input.dataset.quickStock || input.dataset.quickStatus;
            const originalValue = input.dataset.undoValue;
            input.value = originalValue;
            input.dataset.undoValue = '';
            const body = new URLSearchParams();
            if (input.dataset.quickPrice !== undefined) body.set('price', originalValue);
            if (input.dataset.quickStock !== undefined) body.set('stock_quantity', originalValue);
            if (input.dataset.quickStatus !== undefined) body.set('is_active', originalValue);
            body.set('_token', csrf);
            body.set('_method', 'PATCH');
            fetch(quickUrlTemplate.replace('__ID__', id), {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'Content-Type': 'application/x-www-form-urlencoded' },
                body,
            }).then(() => window.easyTechToast?.('success', 'Change undone.'));
        });
    });
}

function setupProductAdvancedForms() {
    const setAll = document.getElementById('setAllVariantPrices');
    const bulkPrice = document.getElementById('bulkVariantPrice');
    if (setAll && bulkPrice) {
        setAll.addEventListener('click', () => {
            document.querySelectorAll('input[name$="[price]"]').forEach((input) => {
                if (input.name.startsWith('variants[')) input.value = bulkPrice.value || '0';
            });
        });
    }
    const increase = document.getElementById('increaseVariantPrices');
    const percent = document.getElementById('increaseVariantPercent');
    if (increase && percent) {
        increase.addEventListener('click', () => {
            const factor = 1 + (Number(percent.value || 0) / 100);
            document.querySelectorAll('input[name$="[price]"]').forEach((input) => {
                if (!input.name.startsWith('variants[')) return;
                const value = Number(input.value || 0);
                input.value = (value * factor).toFixed(2);
            });
        });
    }
    document.querySelectorAll('[data-rich-action]').forEach((button) => {
        button.addEventListener('click', () => {
            const textarea = button.closest('div')?.parentElement?.querySelector('[data-rich-target]');
            if (!textarea) return;
            const start = textarea.selectionStart;
            const end = textarea.selectionEnd;
            const selected = textarea.value.slice(start, end);
            const action = button.dataset.richAction;
            let wrapped = selected;
            if (action === 'bold') wrapped = `<strong>${selected || 'Bold text'}</strong>`;
            if (action === 'italic') wrapped = `<em>${selected || 'Italic text'}</em>`;
            if (action === 'insertUnorderedList') wrapped = `<ul><li>${selected || 'List item'}</li></ul>`;
            textarea.setRangeText(wrapped, start, end, 'end');
            textarea.dispatchEvent(new Event('input', { bubbles: true }));
        });
    });

    const generate = document.getElementById('generateVariantMatrix');
    const matrix = document.getElementById('variantMatrix');
    if (!generate || !matrix) return;

    generate.addEventListener('click', () => {
        const nameInputs = Array.from(document.querySelectorAll('input[name^="options["][name$="[name]"]'));
        const axes = nameInputs.map((nameInput) => {
            const indexMatch = nameInput.name.match(/^options\[(\d+)\]/);
            const index = indexMatch ? indexMatch[1] : '';
            const name = nameInput.value.trim();
            const values = Array.from(document.querySelectorAll(`input[name^="options[${index}][values]["][name$="[value]"]`))
                .map((input) => input.value.trim())
                .filter(Boolean);
            return name && values.length ? { name, values } : null;
        }).filter(Boolean);

        if (!axes.length) {
            window.easyTechToast?.('warning', 'Add at least one named option with values first.');
            return;
        }

        const combinations = axes.reduce((rows, axis) => (
            rows.flatMap((row) => axis.values.map((value) => ({ ...row, [axis.name]: value })))
        ), [{}]);
        const basePrice = document.querySelector('[name="price"]')?.value || '0';
        matrix.innerHTML = combinations.map((combination, rowIndex) => {
            const name = Object.values(combination).join(' / ');
            const hiddenAttributes = Object.entries(combination).map(([key, value]) => (
                `<input name="variants[${rowIndex}][attributes][${key}]" type="hidden" value="${String(value).replaceAll('"', '&quot;')}">`
            )).join('');
            return `<div class="grid gap-2 rounded-lg border border-zinc-200 p-3 dark:border-zinc-800 md:grid-cols-[minmax(140px,1fr)_150px_110px_110px_100px_100px]">
                <input name="variants[${rowIndex}][name]" value="${name.replaceAll('"', '&quot;')}" class="rounded-md border-zinc-200 text-[13px]" aria-label="Variant name">
                <input name="variants[${rowIndex}][sku]" class="rounded-md border-zinc-200 text-[13px]" aria-label="Variant SKU">
                <input name="variants[${rowIndex}][price]" type="number" min="0" step="0.01" value="${basePrice}" class="rounded-md border-zinc-200 text-[13px]" aria-label="Variant price">
                <input name="variants[${rowIndex}][compare_at_price]" type="number" min="0" step="0.01" class="rounded-md border-zinc-200 text-[13px]" aria-label="Compare-at price">
                <input name="variants[${rowIndex}][barcode]" class="rounded-md border-zinc-200 text-[13px]" aria-label="Barcode">
                <input name="variants[${rowIndex}][stock_quantity]" type="number" min="0" step="1" value="0" class="rounded-md border-zinc-200 text-[13px]" aria-label="Variant stock">
                ${hiddenAttributes}
            </div>`;
        }).join('');
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        setupProductAdvancedForms();
        setupProductListTools();
        setupCategoryReorder();
    });
} else {
    setupProductAdvancedForms();
    setupProductListTools();
    setupCategoryReorder();
}

window.easyTechToast = function easyTechToast(type, message, title = '') {
    window.dispatchEvent(new CustomEvent('et:toast', {
        detail: { type, message, title },
    }));
};

Alpine.start();

document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-copy-token]');
    if (!button) return;
    const token = document.getElementById(button.dataset.copyToken);
    if (!token) return;
    try {
        await navigator.clipboard.writeText(token.textContent.trim());
        button.textContent = 'Copied';
        window.setTimeout(() => { button.textContent = 'Copy token'; }, 1800);
    } catch {
        const range = document.createRange();
        range.selectNodeContents(token);
        window.getSelection()?.removeAllRanges();
        window.getSelection()?.addRange(range);
        button.textContent = 'Select and copy';
    }
});

document.addEventListener('submit', (event) => {
    const form = event.target.closest('form[data-confirm]');
    if (form && !window.confirm(form.dataset.confirm || 'Continue?')) event.preventDefault();
});

@php
    $liveResource = match (true) {
        request()->routeIs('admin.dashboard') => 'dashboard',
        request()->routeIs('admin.orders.*') => 'orders',
        request()->routeIs('admin.finance.*') => 'finance',
        request()->routeIs('admin.reports.*') => 'reports',
        request()->routeIs('admin.inventory.*') => 'inventory',
        request()->routeIs('admin.messages.*') => 'messages',
        request()->routeIs('admin.reviews.*') => 'reviews',
        request()->routeIs('admin.products.*') => 'products',
        request()->routeIs('admin.categories.*') => 'categories',
        request()->routeIs('admin.brands.*') => 'brands',
        request()->routeIs('admin.users.*') => 'users',
        request()->routeIs('admin.coupons.*') => 'coupons',
        request()->routeIs('admin.promotions.*') => 'promotions',
        request()->routeIs('admin.banners.*') => 'banners',
        request()->routeIs('admin.homepage-sections.*') => 'homepage_sections',
        request()->routeIs('admin.pages.*') => 'pages',
        request()->routeIs('admin.delivery-zones.*') => 'delivery_zones',
        request()->routeIs('admin.roles.*') => 'roles',
        request()->routeIs('admin.settings.*') => 'settings',
        default => null,
    };

    $adminLiveConfig = array_merge($adminLiveInitial, [
        'endpoint' => route('admin.live'),
        'read_url_template' => route('admin.notifications.read', ['notification' => '__id__']),
        'read_all_url' => route('admin.notifications.readAll'),
        'resource' => $liveResource,
    ]);

    $overviewActive = request()->routeIs('admin.dashboard');
    $catalogActive = request()->routeIs('admin.products.*', 'admin.categories.*', 'admin.brands.*', 'admin.inventory.*', 'admin.reviews.*');
    $salesActive = request()->routeIs('admin.orders.*', 'admin.finance.*', 'admin.reports.*', 'admin.coupons.*', 'admin.promotions.*', 'admin.delivery-zones.*');
    $contentActive = request()->routeIs('admin.banners.*', 'admin.homepage-sections.*', 'admin.pages.*', 'admin.messages.*');
    $systemActive = request()->routeIs('admin.users.*', 'admin.roles.*', 'admin.audit.*', 'admin.two-factor.*', 'admin.settings.*', 'admin.api-tokens.*');

    $adminPageTitle = trim($__env->yieldContent('heading', 'Administration'));
    $adminRouteName = (string) request()->route()?->getName();
    $adminRouteParts = explode('.', $adminRouteName);
    $adminRouteKey = implode('.', array_slice($adminRouteParts, 0, 2));
    $adminRouteGroups = [
        'admin.products' => ['Catalog', 'admin.products.index'],
        'admin.categories' => ['Catalog', 'admin.categories.index'],
        'admin.brands' => ['Catalog', 'admin.brands.index'],
        'admin.inventory' => ['Catalog', 'admin.inventory.index'],
        'admin.reviews' => ['Catalog', 'admin.reviews.index'],
        'admin.orders' => ['Sales', 'admin.orders.index'],
        'admin.finance' => ['Sales', 'admin.finance.index'],
        'admin.reports' => ['Sales', 'admin.reports.index'],
        'admin.coupons' => ['Sales', 'admin.coupons.index'],
        'admin.promotions' => ['Sales', 'admin.promotions.index'],
        'admin.delivery-zones' => ['Sales', 'admin.delivery-zones.index'],
        'admin.banners' => ['Content', 'admin.banners.index'],
        'admin.homepage-sections' => ['Content', 'admin.homepage-sections.index'],
        'admin.pages' => ['Content', 'admin.pages.index'],
        'admin.messages' => ['Content', 'admin.messages.index'],
        'admin.users' => ['System', 'admin.users.index'],
        'admin.roles' => ['System', 'admin.roles.index'],
        'admin.audit' => ['System', 'admin.audit.index'],
        'admin.two-factor' => ['System', 'admin.audit.index'],
        'admin.settings' => ['System', 'admin.settings.index'],
    ];
    $adminPageBreadcrumbs = [['label' => 'Dashboard', 'href' => route('admin.dashboard')]];

    if ($adminRouteName !== 'admin.dashboard') {
        [$adminGroupLabel, $adminGroupRoute] = $adminRouteGroups[$adminRouteKey] ?? ['Admin', 'admin.dashboard'];
        $adminPageBreadcrumbs[] = ['label' => $adminGroupLabel, 'href' => route($adminGroupRoute)];
        $adminPageBreadcrumbs[] = ['label' => $adminPageTitle];
    }
@endphp
<!doctype html>
<html lang="en" class="h-full" x-data="adminShell" @keydown.ctrl.b.prevent.window="toggleSidebar" @keydown.meta.b.prevent.window="toggleSidebar" @keydown.escape.window="handleEscape">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#09090b">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin') — Easy Tech</title>
    <script nonce="{{ $cspNonce ?? '' }}">
        (function () {
            try {
                if (localStorage.getItem('et-admin-theme') === 'dark') {
                    document.documentElement.classList.add('dark');
                }
                if (localStorage.getItem('et-admin-sidebar') === 'collapsed') {
                    document.documentElement.classList.add('et-sidebar-collapsed');
                }
            } catch (e) {}
        })();
    </script>
    <script type="application/json" id="et-admin-live-config" nonce="{{ $cspNonce ?? '' }}">@json($adminLiveConfig, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG)</script>
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
    @stack('styles')
</head>
<body class="h-full bg-zinc-50 font-sans text-sm text-zinc-950 antialiased dark:bg-zinc-950 dark:text-zinc-50">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[90] focus:rounded-lg focus:bg-zinc-950 focus:px-3 focus:py-2 focus:text-sm focus:font-medium focus:text-white dark:focus:bg-white dark:focus:text-zinc-950">
        Skip to main content
    </a>

    <div class="min-h-full" x-data="adminLive">
        <div x-show="mobileOpen" x-cloak @click="closeMobile" class="fixed inset-0 z-40 bg-zinc-950/50 backdrop-blur-[2px] lg:hidden" aria-hidden="true"></div>

        <aside id="admin-sidebar"
            class="et-admin-sidebar fixed inset-y-0 left-0 z-50 flex flex-col border-r border-zinc-200/80 bg-white dark:border-zinc-800 dark:bg-zinc-950 lg:translate-x-0"
            :class="asideClass"
            aria-label="Sidebar navigation">
            <div class="et-rail-center flex h-14 shrink-0 items-center justify-between border-b border-zinc-200/70 px-3.5 dark:border-zinc-800/80">
                <a href="{{ route('admin.dashboard') }}" class="et-rail-center flex min-w-0 items-center gap-2.5 text-sm font-semibold tracking-tight text-zinc-950 dark:text-zinc-50"
                    data-rail-tooltip="Easy Tech Admin"
                    @mouseenter="showTooltip"
                    @mouseleave="hideTooltip"
                    @focus="showTooltip"
                    @blur="hideTooltip">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg border border-zinc-200 bg-zinc-950 text-[11px] font-bold text-white shadow-sm dark:border-zinc-700 dark:bg-white dark:text-zinc-950">ET</span>
                    <span class="et-rail-hide truncate">Easy Tech</span>
                    <span class="et-rail-hide rounded-md border border-zinc-200 bg-zinc-50 px-1.5 py-0.5 text-[10px] font-medium text-zinc-600 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-300">Admin</span>
                </a>
                <button type="button" @click="closeMobile" class="rounded-lg p-1.5 text-zinc-600 hover:bg-zinc-100 hover:text-zinc-950 lg:hidden dark:text-zinc-400 dark:hover:bg-zinc-900 dark:hover:text-zinc-50" aria-label="Close navigation drawer" title="Close navigation">
                    <x-icon name="x-mark" class="h-4 w-4" />
                </button>
            </div>

            <nav class="flex-1 space-y-2 overflow-y-auto px-2.5 py-3" aria-label="Admin navigation">
                <div x-data="navGroup" data-group-key="overview" data-has-active="{{ $overviewActive ? '1' : '0' }}">
                    <button type="button" @click="toggle" :aria-expanded="expandedString" class="et-rail-hide flex w-full items-center justify-between rounded-md px-2 py-1 text-[11px] font-semibold uppercase tracking-wider text-zinc-500 transition hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-zinc-100">
                        <span>Overview</span>
                        <span :class="chevronClass"><x-icon name="chevron-down" class="h-3.5 w-3.5" /></span>
                    </button>
                    <div :class="bodyClass">
                        <div class="et-nav-group-inner space-y-0.5 pt-0.5">
                            <x-nav-link :href="route('admin.dashboard')" label="Dashboard" icon="home" :active="request()->routeIs('admin.dashboard')" />
                        </div>
                    </div>
                </div>

                <div class="et-nav-group-divider hidden" aria-hidden="true"></div>

                <div x-data="navGroup" data-group-key="catalog" data-has-active="{{ $catalogActive ? '1' : '0' }}">
                    <button type="button" @click="toggle" :aria-expanded="expandedString" class="et-rail-hide flex w-full items-center justify-between rounded-md px-2 py-1 text-[11px] font-semibold uppercase tracking-wider text-zinc-500 transition hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-zinc-100">
                        <span>Catalog</span>
                        <span :class="chevronClass"><x-icon name="chevron-down" class="h-3.5 w-3.5" /></span>
                    </button>
                    <div :class="bodyClass">
                        <div class="et-nav-group-inner space-y-0.5 pt-0.5">
                            <x-nav-link :href="route('admin.products.index')" label="Products" icon="cube" :count="$adminLiveInitial['counts']['products']" count-key="products" :active="request()->routeIs('admin.products.*')" />
                            <x-nav-link :href="route('admin.categories.index')" label="Categories" icon="tag" :count="$adminLiveInitial['counts']['categories']" count-key="categories" :active="request()->routeIs('admin.categories.*')" />
                            <x-nav-link :href="route('admin.brands.index')" label="Brands" icon="bookmark" :count="$adminLiveInitial['counts']['brands']" count-key="brands" :active="request()->routeIs('admin.brands.*')" />
                            <x-nav-link :href="route('admin.inventory.index')" label="Inventory" icon="archive-box" :count="$adminLiveInitial['counts']['inventory']" count-key="inventory" :badge="$adminLiveInitial['badges']['low_stock']" badge-key="low_stock" :active="request()->routeIs('admin.inventory.*')" />
                            <x-nav-link :href="route('admin.reviews.index')" label="Reviews" icon="star" :count="$adminLiveInitial['counts']['reviews']" count-key="reviews" :badge="$adminLiveInitial['badges']['pending_reviews']" badge-key="pending_reviews" :active="request()->routeIs('admin.reviews.*')" />
                        </div>
                    </div>
                </div>

                <div class="et-nav-group-divider hidden" aria-hidden="true"></div>

                <div x-data="navGroup" data-group-key="sales" data-has-active="{{ $salesActive ? '1' : '0' }}">
                    <button type="button" @click="toggle" :aria-expanded="expandedString" class="et-rail-hide flex w-full items-center justify-between rounded-md px-2 py-1 text-[11px] font-semibold uppercase tracking-wider text-zinc-500 transition hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-zinc-100">
                        <span>Sales</span>
                        <span :class="chevronClass"><x-icon name="chevron-down" class="h-3.5 w-3.5" /></span>
                    </button>
                    <div :class="bodyClass">
                        <div class="et-nav-group-inner space-y-0.5 pt-0.5">
                            <x-nav-link :href="route('admin.orders.index')" label="Orders" icon="shopping-bag" :count="$adminLiveInitial['counts']['orders']" count-key="orders" :badge="$adminLiveInitial['badges']['pending_orders']" badge-key="pending_orders" :active="request()->routeIs('admin.orders.*')" />
                            <x-nav-link :href="route('admin.finance.index')" label="Finance" icon="banknotes" :count="$adminLiveInitial['counts']['payments']" count-key="payments" :active="request()->routeIs('admin.finance.*')" />
                            <x-nav-link :href="route('admin.reports.index')" label="Reports" icon="chart-bar" :active="request()->routeIs('admin.reports.*')" />
                            <x-nav-link :href="route('admin.coupons.index')" label="Coupons" icon="ticket" :count="$adminLiveInitial['counts']['coupons']" count-key="coupons" :active="request()->routeIs('admin.coupons.*')" />
                            <x-nav-link :href="route('admin.promotions.index')" label="Promotions" icon="sparkles" :count="$adminLiveInitial['counts']['promotions']" count-key="promotions" :active="request()->routeIs('admin.promotions.*')" />
                            <x-nav-link :href="route('admin.delivery-zones.index')" label="Delivery zones" icon="map-pin" :count="$adminLiveInitial['counts']['delivery_zones']" count-key="delivery_zones" :active="request()->routeIs('admin.delivery-zones.*')" />
                        </div>
                    </div>
                </div>

                <div class="et-nav-group-divider hidden" aria-hidden="true"></div>

                <div x-data="navGroup" data-group-key="content" data-has-active="{{ $contentActive ? '1' : '0' }}">
                    <button type="button" @click="toggle" :aria-expanded="expandedString" class="et-rail-hide flex w-full items-center justify-between rounded-md px-2 py-1 text-[11px] font-semibold uppercase tracking-wider text-zinc-500 transition hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-zinc-100">
                        <span>Content</span>
                        <span :class="chevronClass"><x-icon name="chevron-down" class="h-3.5 w-3.5" /></span>
                    </button>
                    <div :class="bodyClass">
                        <div class="et-nav-group-inner space-y-0.5 pt-0.5">
                            <x-nav-link :href="route('admin.banners.index')" label="Banners" icon="photo" :count="$adminLiveInitial['counts']['banners']" count-key="banners" :active="request()->routeIs('admin.banners.*')" />
                            <x-nav-link :href="route('admin.homepage-sections.index')" label="Homepage sections" icon="rectangle-stack" :count="$adminLiveInitial['counts']['homepage_sections']" count-key="homepage_sections" :active="request()->routeIs('admin.homepage-sections.*')" />
                            <x-nav-link :href="route('admin.pages.index')" label="Pages" icon="document-text" :count="$adminLiveInitial['counts']['pages']" count-key="pages" :active="request()->routeIs('admin.pages.*')" />
                            <x-nav-link :href="route('admin.messages.index')" label="Messages" icon="inbox" :count="$adminLiveInitial['counts']['messages']" count-key="messages" :badge="$adminLiveInitial['badges']['new_messages']" badge-key="new_messages" :active="request()->routeIs('admin.messages.*')" />
                        </div>
                    </div>
                </div>

                <div class="et-nav-group-divider hidden" aria-hidden="true"></div>

                <div x-data="navGroup" data-group-key="system" data-has-active="{{ $systemActive ? '1' : '0' }}">
                    <button type="button" @click="toggle" :aria-expanded="expandedString" class="et-rail-hide flex w-full items-center justify-between rounded-md px-2 py-1 text-[11px] font-semibold uppercase tracking-wider text-zinc-500 transition hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-zinc-100">
                        <span>System</span>
                        <span :class="chevronClass"><x-icon name="chevron-down" class="h-3.5 w-3.5" /></span>
                    </button>
                    <div :class="bodyClass">
                        <div class="et-nav-group-inner space-y-0.5 pt-0.5">
                            <x-nav-link :href="route('admin.users.index')" label="Users" icon="users" :count="$adminLiveInitial['counts']['users']" count-key="users" :active="request()->routeIs('admin.users.*')" />
                            <x-nav-link :href="route('admin.roles.index')" label="Roles" icon="key" :count="$adminLiveInitial['counts']['roles']" count-key="roles" :active="request()->routeIs('admin.roles.*')" />
                            <x-nav-link :href="route('admin.audit.index')" label="Audit & security" icon="shield-check" :active="request()->routeIs('admin.audit.*', 'admin.two-factor.*')" />
                            <x-nav-link :href="route('admin.settings.index')" label="Settings" icon="cog-6-tooth" :active="request()->routeIs('admin.settings.*')" />
                            @if (auth()->user()?->hasRole('admin'))
                                <x-nav-link :href="route('admin.api-tokens.index')" label="API tokens" icon="key" :active="request()->routeIs('admin.api-tokens.*')" />
                            @endif
                        </div>
                    </div>
                </div>
            </nav>

            <div class="space-y-0.5 border-t border-zinc-200/80 p-2.5 dark:border-zinc-800">
                <a href="{{ route('admin.two-factor.index') }}"
                    data-rail-tooltip="Two-factor security"
                    @mouseenter="showTooltip"
                    @mouseleave="hideTooltip"
                    @focus="showTooltip"
                    @blur="hideTooltip"
                    @class([
                        'et-rail-center flex items-center gap-2.5 rounded-lg px-2.5 py-1.5 text-sm font-medium transition-colors',
                        'bg-zinc-900 text-zinc-50 dark:bg-zinc-100 dark:text-zinc-950' => request()->routeIs('admin.two-factor.*'),
                        'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-950 dark:text-zinc-300 dark:hover:bg-zinc-900 dark:hover:text-zinc-50' => ! request()->routeIs('admin.two-factor.*'),
                    ])>
                    <x-icon name="lock-closed" class="h-4 w-4 shrink-0" />
                    <span class="et-rail-hide truncate">2FA Security</span>
                </a>
                <a href="{{ route('home') }}"
                    data-rail-tooltip="View storefront"
                    @mouseenter="showTooltip"
                    @mouseleave="hideTooltip"
                    @focus="showTooltip"
                    @blur="hideTooltip"
                    class="et-rail-center flex items-center gap-2.5 rounded-lg px-2.5 py-1.5 text-sm font-medium text-zinc-600 transition-colors hover:bg-zinc-100 hover:text-zinc-950 dark:text-zinc-300 dark:hover:bg-zinc-900 dark:hover:text-zinc-50">
                    <x-icon name="arrow-top-right-on-square" class="h-4 w-4 shrink-0" />
                    <span class="et-rail-hide truncate">Storefront</span>
                </a>
            </div>
        </aside>

        <div x-show="tooltipVisible"
            x-cloak
            :style="tooltipStyle"
            role="tooltip"
            class="pointer-events-none fixed z-[75] hidden -translate-y-1/2 whitespace-nowrap rounded-lg border border-zinc-700/80 bg-zinc-900 px-2.5 py-1 text-xs font-medium text-zinc-50 shadow-lg lg:block dark:border-zinc-700 dark:bg-zinc-800">
            <span x-text="tooltipText"></span>
        </div>

        <div class="et-admin-main">
            <header class="sticky top-0 z-30 flex h-14 items-center justify-between gap-3 border-b border-zinc-200/80 bg-white/85 px-4 backdrop-blur-md sm:px-6 dark:border-zinc-800 dark:bg-zinc-950/85">
                <div class="flex min-w-0 items-center gap-2.5">
                    <button type="button"
                        @click="toggleSidebar"
                        :aria-expanded="hamburgerExpanded"
                        aria-controls="admin-sidebar"
                        aria-label="Toggle sidebar navigation"
                        title="Toggle sidebar (⌘B / Ctrl+B)"
                        class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-zinc-200 bg-white text-zinc-600 shadow-sm transition hover:bg-zinc-100 hover:text-zinc-950 dark:border-zinc-800 dark:bg-zinc-950 dark:text-zinc-300 dark:hover:bg-zinc-900 dark:hover:text-zinc-50">
                        <x-icon name="bars-3" class="h-4 w-4" />
                    </button>
                </div>

                <div class="flex shrink-0 items-center gap-2">
                    <button type="button"
                        @click="openPalette"
                        aria-label="Open global search"
                        title="Search (⌘K)"
                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-zinc-200 bg-white text-zinc-600 shadow-sm transition hover:bg-zinc-50 sm:hidden dark:border-zinc-800 dark:bg-zinc-950 dark:text-zinc-300 dark:hover:bg-zinc-900">
                        <x-icon name="magnifying-glass" class="h-4 w-4" />
                    </button>

                    <button type="button"
                        @click="openPalette"
                        title="Search (⌘K)"
                        class="hidden h-8 items-center gap-2 rounded-lg border border-zinc-200 bg-white px-3 text-xs font-medium text-zinc-600 shadow-sm transition hover:bg-zinc-50 sm:inline-flex dark:border-zinc-800 dark:bg-zinc-950 dark:text-zinc-300 dark:hover:bg-zinc-900">
                        <x-icon name="magnifying-glass" class="h-3.5 w-3.5" />
                        <span>Search</span>
                        <kbd class="rounded border border-zinc-200 bg-zinc-50 px-1.5 py-0.5 text-[10px] font-medium text-zinc-500 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-400">⌘K</kbd>
                    </button>

                    <div class="relative" @click.outside="closeNotifications">
                        <button type="button"
                            @click="toggleNotifications"
                            :aria-expanded="notificationsExpanded"
                            aria-label="Notifications"
                            title="Notifications"
                            class="relative inline-flex h-8 w-8 items-center justify-center rounded-lg border border-zinc-200 bg-white text-zinc-600 shadow-sm transition hover:bg-zinc-100 hover:text-zinc-950 dark:border-zinc-800 dark:bg-zinc-950 dark:text-zinc-300 dark:hover:bg-zinc-900 dark:hover:text-zinc-50">
                            <x-icon name="bell" class="h-4 w-4" />
                            <span x-show="hasUnread" x-text="unreadBadgeText" class="absolute -right-1 -top-1 min-w-4 rounded-full bg-red-600 px-1 text-center text-[9px] font-bold leading-4 text-white">0</span>
                        </button>

                        <div x-show="notificationsOpen" x-cloak class="absolute right-0 z-50 mt-2 w-[min(24rem,calc(100vw-2rem))] overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-xl dark:border-zinc-800 dark:bg-zinc-950" role="dialog" aria-label="Admin notifications">
                            <div class="flex items-center justify-between border-b border-zinc-100 px-4 py-3 dark:border-zinc-800">
                                <div>
                                    <p class="text-sm font-semibold text-zinc-950 dark:text-zinc-50">Notifications</p>
                                    <p class="text-xs text-zinc-600 dark:text-zinc-400" x-text="unreadSubtitle">0 unread</p>
                                </div>
                                <button type="button" @click="markAllRead" x-show="hasUnread" class="text-xs font-medium text-zinc-600 hover:text-zinc-950 dark:text-zinc-400 dark:hover:text-zinc-50">Mark all read</button>
                            </div>
                            <div class="max-h-96 overflow-y-auto">
                                <div x-show="showSkeleton" class="p-2">
                                    <x-skeleton :rows="3" />
                                </div>
                                <div x-show="isEmptyNotifications" class="px-4 py-8 text-center">
                                    <x-icon name="bell" class="mx-auto h-6 w-6 text-zinc-400 dark:text-zinc-500" />
                                    <p class="mt-2 text-xs text-zinc-600 dark:text-zinc-400">You're all caught up.</p>
                                </div>
                                <template x-for="notification in notifications" :key="notification.id">
                                    <button type="button"
                                        :data-id="notification.id"
                                        @click="openNotification"
                                        :class="notification.row_class"
                                        class="flex w-full gap-3 border-b border-zinc-100 px-4 py-3 text-left transition hover:bg-zinc-50 dark:border-zinc-800 dark:hover:bg-zinc-900">
                                        <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full" :class="notification.dot_class"></span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block text-xs font-semibold text-zinc-950 dark:text-zinc-100" x-text="notification.title"></span>
                                            <span class="mt-0.5 block text-xs leading-4 text-zinc-600 dark:text-zinc-400" x-text="notification.message"></span>
                                            <span class="mt-1 block text-[11px] text-zinc-500 dark:text-zinc-400" x-text="notification.time_label"></span>
                                        </span>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </div>

                    <div class="hidden items-center gap-1.5 rounded-lg border border-zinc-200/80 bg-zinc-50 px-2 py-1 text-xs text-zinc-600 sm:flex dark:border-zinc-800 dark:bg-zinc-900/60 dark:text-zinc-300" role="status" aria-live="polite" :title="liveError">
                        <span class="h-1.5 w-1.5 rounded-full" :class="statusDotClass"></span>
                        <span x-text="statusText">Connecting</span>
                    </div>

                    <button type="button"
                        @click="toggleDark"
                        :aria-pressed="darkPressed"
                        aria-label="Toggle color theme"
                        title="Toggle theme"
                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-zinc-200 bg-white text-zinc-600 shadow-sm transition hover:bg-zinc-100 hover:text-zinc-950 dark:border-zinc-800 dark:bg-zinc-950 dark:text-zinc-300 dark:hover:bg-zinc-900 dark:hover:text-zinc-50">
                        <span x-show="isLight"><x-icon name="moon" class="h-4 w-4" /></span>
                        <span x-show="isDark" x-cloak><x-icon name="sun" class="h-4 w-4" /></span>
                    </button>

                    @auth
                        <div class="hidden items-center gap-2 border-l border-zinc-200 pl-2.5 md:flex dark:border-zinc-800">
                            <span class="max-w-[160px] truncate text-xs font-medium text-zinc-600 dark:text-zinc-300">{{ auth()->user()->email }}</span>
                        </div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" aria-label="Log out" title="Log out" class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-zinc-200 bg-white px-2.5 text-xs font-medium text-zinc-700 shadow-sm transition hover:bg-zinc-50 hover:text-zinc-950 dark:border-zinc-800 dark:bg-zinc-950 dark:text-zinc-200 dark:hover:bg-zinc-900">
                                <x-icon name="arrow-right-on-rectangle" class="h-4 w-4" />
                                <span class="hidden sm:inline">Log out</span>
                            </button>
                        </form>
                    @endauth
                </div>
            </header>

            <main id="main-content" class="px-4 py-6 sm:px-6 lg:px-8" tabindex="-1">
                <div class="mx-auto max-w-7xl">
                    <div x-show="updateAvailable" x-cloak class="mb-4 flex items-center justify-between gap-3 rounded-xl border border-blue-200 bg-blue-50 px-4 py-2.5 text-xs text-blue-900 dark:border-blue-500/30 dark:bg-blue-950/50 dark:text-blue-200" role="status">
                        <span class="flex items-center gap-2">
                            <x-icon name="arrow-path" class="h-4 w-4 shrink-0" />
                            <span>New admin data is available. Refresh to view the latest changes.</span>
                        </span>
                        <button type="button" @click="reloadPage" class="shrink-0 font-semibold underline">Refresh</button>
                    </div>

                    <x-page-header :title="$adminPageTitle" :breadcrumbs="$adminPageBreadcrumbs">
                        @if ($__env->hasSection('page-actions'))
                            <x-slot:actions>
                                @yield('page-actions')
                            </x-slot:actions>
                        @endif
                    </x-page-header>

                    @if ($errors->any())
                        <x-alert type="error" title="Please review the form">
                            Check the highlighted fields below and resubmit.
                        </x-alert>
                    @endif

                    @yield('content')
                </div>
            </main>
        </div>
    </div>

    <x-toast />

    <div x-data="commandPalette"
        @et:open-palette.window="openPalette"
        @keydown.meta.k.prevent.window="openPalette"
        @keydown.ctrl.k.prevent.window="openPalette"
        @keydown.escape.window="closePalette"
        x-show="open"
        x-cloak
        class="fixed inset-0 z-[70] flex items-start justify-center px-4 pt-[12vh]"
        role="dialog"
        aria-modal="true"
        aria-label="Global admin search">
        <button type="button" class="fixed inset-0 bg-zinc-950/50 backdrop-blur-[2px]" @click="closePalette" aria-label="Close search"></button>

        <div class="relative z-10 w-full max-w-xl overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-2xl dark:border-zinc-800 dark:bg-zinc-950">
            <div class="flex items-center gap-3 border-b border-zinc-100 px-4 dark:border-zinc-800">
                <x-icon name="magnifying-glass" class="h-4 w-4 shrink-0 text-zinc-400 dark:text-zinc-500" />
                <input x-ref="searchInput"
                    x-model="query"
                    @input.debounce.200ms="search"
                    @keydown.arrow-down.prevent="moveDown"
                    @keydown.arrow-up.prevent="moveUp"
                    @keydown.enter.prevent="selectActive"
                    @keydown.escape="closePalette"
                    type="search"
                    aria-label="Search products, orders and customers"
                    placeholder="Search products, orders and customers..."
                    class="h-12 w-full border-0 bg-transparent text-sm text-zinc-950 placeholder:text-zinc-400 outline-none ring-0 focus:border-0 focus:ring-0 dark:text-zinc-50 dark:placeholder:text-zinc-500">
                <button type="button" @click="closePalette" class="rounded-md p-1 text-zinc-400 hover:bg-zinc-100 hover:text-zinc-700 dark:hover:bg-zinc-900 dark:hover:text-zinc-200" aria-label="Close command palette" title="Close (Esc)">
                    <x-icon name="x-mark" class="h-4 w-4" />
                </button>
            </div>

            <div class="max-h-80 overflow-y-auto p-2">
                <div x-show="loading" class="p-2">
                    <x-skeleton :rows="3" />
                </div>

                <div x-show="showHint" class="flex items-center justify-between px-3 py-5 text-xs text-zinc-600 dark:text-zinc-400">
                    <span>Type at least 2 characters to search across Easy Tech admin.</span>
                    <span class="hidden sm:inline">Shortcuts: <kbd class="rounded border border-zinc-200 px-1 py-0.5 dark:border-zinc-700">⌘K</kbd> search · <kbd class="rounded border border-zinc-200 px-1 py-0.5 dark:border-zinc-700">⌘B</kbd> sidebar</span>
                </div>

                <div x-show="showEmpty" class="px-3 py-6 text-center">
                    <x-icon name="magnifying-glass" class="mx-auto h-5 w-5 text-zinc-400 dark:text-zinc-500" />
                    <p class="mt-2 text-sm font-medium text-zinc-900 dark:text-zinc-100">No matching results</p>
                    <p class="mt-0.5 text-xs text-zinc-600 dark:text-zinc-400">Try a product SKU, order number, or customer email.</p>
                </div>

                <template x-for="(result, idx) in results" :key="result.url">
                    <a :href="result.url"
                        :data-index="idx"
                        @mouseenter="highlightItem"
                        :class="resultRowClass">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-zinc-200/80 bg-zinc-50 text-zinc-600 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-300">
                                <span x-show="result.isOrder"><x-icon name="shopping-bag" class="h-4 w-4" /></span>
                                <span x-show="result.isProduct"><x-icon name="cube" class="h-4 w-4" /></span>
                                <span x-show="result.isCustomer"><x-icon name="users" class="h-4 w-4" /></span>
                                <span x-show="result.isOther"><x-icon name="magnifying-glass" class="h-4 w-4" /></span>
                            </span>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-zinc-950 dark:text-zinc-50" x-text="result.label"></p>
                                <p class="truncate text-xs text-zinc-600 dark:text-zinc-400" x-text="result.meta"></p>
                            </div>
                        </div>
                        <span class="shrink-0 rounded-md border border-zinc-200/80 bg-zinc-50 px-2 py-0.5 text-[11px] font-medium text-zinc-600 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-300" x-text="result.type"></span>
                    </a>
                </template>
            </div>
        </div>
    </div>

    @stack('scripts')
</body>
</html>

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
@endphp
<!doctype html>
<html lang="en" class="h-full" x-cloak x-data="{ sidebarOpen: false, paletteOpen: false, dark: localStorage.getItem('et-admin-theme') === 'dark' }" @keydown.meta.k.prevent="paletteOpen = true" @keydown.ctrl.k.prevent="paletteOpen = true" @keydown.escape.window="paletteOpen = false" x-init="if (dark) document.documentElement.classList.add('dark'); $watch('dark', value => { localStorage.setItem('et-admin-theme', value ? 'dark' : 'light'); document.documentElement.classList.toggle('dark', value); })">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#09090b">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin') — Easy Tech</title>
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
    @stack('styles')
</head>
<body class="h-full bg-zinc-50 font-sans text-zinc-950 antialiased dark:bg-zinc-950 dark:text-zinc-50">
    <div class="min-h-full" x-data="adminLive(@js($adminLiveConfig))" x-init="start()">
        <div x-show="sidebarOpen" @click="sidebarOpen = false" class="fixed inset-0 z-40 bg-zinc-950/40 backdrop-blur-[2px] lg:hidden" aria-hidden="true" x-cloak></div>

        <aside class="fixed inset-y-0 left-0 z-50 flex w-[260px] flex-col border-r border-zinc-200/80 bg-white transition-transform duration-200 dark:border-zinc-800 dark:bg-zinc-950 lg:translate-x-0" :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">
            <div class="flex h-14 items-center justify-between px-5">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2 text-[13px] font-semibold tracking-tight text-zinc-950 dark:text-zinc-50">
                    <span class="flex h-6 w-6 items-center justify-center rounded-md border border-zinc-200 bg-zinc-950 text-[10px] font-bold text-white dark:border-zinc-700 dark:bg-white dark:text-zinc-950">ET</span>
                    <span>Easy Tech</span>
                    <span class="rounded-md border border-zinc-200 bg-zinc-50 px-1.5 py-0.5 text-[10px] font-medium text-zinc-500 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-400">Admin</span>
                </a>
                <button type="button" @click="sidebarOpen = false" class="rounded-md p-1.5 text-zinc-500 hover:bg-zinc-100 lg:hidden dark:text-zinc-400 dark:hover:bg-zinc-900" aria-label="Close navigation">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-width="1.5" d="M6 6l12 12M18 6 6 18"/></svg>
                </button>
            </div>

            <nav class="flex-1 space-y-5 overflow-y-auto px-3 py-4" aria-label="Admin navigation">
                <div class="space-y-0.5">
                    <p class="px-2 pb-1.5 text-[11px] font-medium tracking-wide text-zinc-400 dark:text-zinc-500">Overview</p>
                    <x-nav-link :href="route('admin.dashboard')" label="Dashboard" :active="request()->routeIs('admin.dashboard')" />
                </div>

                <div class="space-y-0.5">
                    <p class="px-2 pb-1.5 text-[11px] font-medium tracking-wide text-zinc-400 dark:text-zinc-500">Catalog</p>
                    <x-nav-link :href="route('admin.products.index')" label="Products" count-key="products" :active="request()->routeIs('admin.products.*')" />
                    <x-nav-link :href="route('admin.categories.index')" label="Categories" count-key="categories" :active="request()->routeIs('admin.categories.*')" />
                    <x-nav-link :href="route('admin.brands.index')" label="Brands" count-key="brands" :active="request()->routeIs('admin.brands.*')" />
                    <x-nav-link :href="route('admin.inventory.index')" label="Inventory" count-key="inventory" :badge="$adminLiveInitial['badges']['low_stock']" badge-key="low_stock" :active="request()->routeIs('admin.inventory.*')" />
                    <x-nav-link :href="route('admin.reviews.index')" label="Reviews" count-key="reviews" :badge="$adminLiveInitial['badges']['pending_reviews']" badge-key="pending_reviews" :active="request()->routeIs('admin.reviews.*')" />
                </div>

                <div class="space-y-0.5">
                    <p class="px-2 pb-1.5 text-[11px] font-medium tracking-wide text-zinc-400 dark:text-zinc-500">Sales</p>
                    <x-nav-link :href="route('admin.orders.index')" label="Orders" count-key="orders" :badge="$adminLiveInitial['badges']['pending_orders']" badge-key="pending_orders" :active="request()->routeIs('admin.orders.*')" />
                    <x-nav-link :href="route('admin.finance.index')" label="Finance" count-key="payments" :active="request()->routeIs('admin.finance.*')" />
                    <x-nav-link :href="route('admin.reports.index')" label="Reports" :active="request()->routeIs('admin.reports.*')" />
                    <x-nav-link :href="route('admin.coupons.index')" label="Coupons" count-key="coupons" :active="request()->routeIs('admin.coupons.*')" />
                    <x-nav-link :href="route('admin.promotions.index')" label="Promotions" count-key="promotions" :active="request()->routeIs('admin.promotions.*')" />
                </div>

                <div class="space-y-0.5">
                    <p class="px-2 pb-1.5 text-[11px] font-medium tracking-wide text-zinc-400 dark:text-zinc-500">Content</p>
                    <x-nav-link :href="route('admin.banners.index')" label="Banners" count-key="banners" :active="request()->routeIs('admin.banners.*')" />
                    <x-nav-link :href="route('admin.homepage-sections.index')" label="Homepage sections" count-key="homepage_sections" :active="request()->routeIs('admin.homepage-sections.*')" />
                    <x-nav-link :href="route('admin.pages.index')" label="Pages" count-key="pages" :active="request()->routeIs('admin.pages.*')" />
                    <x-nav-link :href="route('admin.messages.index')" label="Messages" count-key="messages" :badge="$adminLiveInitial['badges']['new_messages']" badge-key="new_messages" :active="request()->routeIs('admin.messages.*')" />
                </div>

                <div class="space-y-0.5">
                    <p class="px-2 pb-1.5 text-[11px] font-medium tracking-wide text-zinc-400 dark:text-zinc-500">System</p>
                    <x-nav-link :href="route('admin.users.index')" label="Users" count-key="users" :active="request()->routeIs('admin.users.*')" />
                    <x-nav-link :href="route('admin.roles.index')" label="Roles" count-key="roles" :active="request()->routeIs('admin.roles.*')" />
                    <x-nav-link :href="route('admin.audit.index')" label="Audit & security" :active="request()->routeIs('admin.audit.*')" />
                    <x-nav-link :href="route('admin.settings.index')" label="Settings" :active="request()->routeIs('admin.settings.*')" />
                </div>
            </nav>

            <div class="border-t border-zinc-200/80 p-3 dark:border-zinc-800">
                <a href="{{ route('home') }}" class="flex items-center gap-2 rounded-md px-2 py-1.5 text-[13px] text-zinc-500 transition hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-zinc-900 dark:hover:text-zinc-50">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 17 17 7M7 7h10v10"/></svg>
                    <span>Storefront</span>
                </a>
            </div>
        </aside>

        <div class="lg:pl-[260px]">
            <header class="sticky top-0 z-30 flex h-14 items-center justify-between border-b border-zinc-200/80 bg-white/80 px-4 backdrop-blur-md sm:px-6 dark:border-zinc-800 dark:bg-zinc-950/80">
                <div class="flex items-center gap-3">
                    <button type="button" @click="sidebarOpen = true" class="inline-flex h-8 w-8 items-center justify-center rounded-md border border-zinc-200 text-zinc-600 hover:bg-zinc-100 lg:hidden dark:border-zinc-800 dark:text-zinc-400 dark:hover:bg-zinc-900" aria-label="Open navigation">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-width="1.5" d="M4 7h16M4 12h16M4 17h16"/></svg>
                    </button>
                    <div class="min-w-0">
                        <p class="text-[13px] font-medium text-zinc-950 dark:text-zinc-50">@yield('heading', 'Administration')</p>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <button type="button" @click="paletteOpen = true" class="hidden h-8 items-center gap-2 rounded-md border border-zinc-200 bg-white px-3 text-[12px] text-zinc-500 shadow-sm hover:bg-zinc-50 sm:flex dark:border-zinc-800 dark:bg-zinc-950 dark:text-zinc-400 dark:hover:bg-zinc-900">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6" stroke-width="1.5"/><path stroke-linecap="round" stroke-width="1.5" d="m16 16 4 4"/></svg>
                        Search
                        <kbd class="rounded border border-zinc-200 px-1.5 py-0.5 text-[10px] dark:border-zinc-700">⌘K</kbd>
                    </button>
                    <div class="relative">
                        <button type="button" @click="notificationsOpen = !notificationsOpen" :aria-expanded="notificationsOpen.toString()" aria-label="Notifications" class="relative inline-flex h-8 w-8 items-center justify-center rounded-md border border-zinc-200 text-zinc-600 transition hover:bg-zinc-100 dark:border-zinc-800 dark:text-zinc-400 dark:hover:bg-zinc-900">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9m-8 12a2 2 0 0 0 4 0"/></svg>
                            <span x-show="unreadCount > 0" x-text="unreadCount > 99 ? '99+' : unreadCount" class="absolute -right-1 -top-1 min-w-4 rounded-full bg-red-600 px-1 text-center text-[9px] font-bold leading-4 text-white"></span>
                        </button>
                        <div x-show="notificationsOpen" x-cloak @click.outside="notificationsOpen = false" class="absolute right-0 z-50 mt-2 w-[min(24rem,calc(100vw-2rem))] overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-xl dark:border-zinc-800 dark:bg-zinc-950" role="dialog" aria-label="Admin notifications">
                            <div class="flex items-center justify-between border-b border-zinc-100 px-4 py-3 dark:border-zinc-800">
                                <div>
                                    <p class="text-[13px] font-semibold">Notifications</p>
                                    <p class="text-[11px] text-zinc-500" x-text="unreadCount + ' unread'"></p>
                                </div>
                                <button type="button" @click="markAllRead()" x-show="unreadCount > 0" class="text-[11px] font-medium text-zinc-500 hover:text-zinc-950 dark:hover:text-zinc-50">Mark all read</button>
                            </div>
                            <div class="max-h-96 overflow-y-auto">
                                <template x-if="notifications.length === 0">
                                    <p class="px-4 py-8 text-center text-[12px] text-zinc-500">You're all caught up.</p>
                                </template>
                                <template x-for="notification in notifications" :key="notification.id">
                                    <button type="button" @click="openNotification(notification)" class="flex w-full gap-3 border-b border-zinc-100 px-4 py-3 text-left transition hover:bg-zinc-50 dark:border-zinc-800 dark:hover:bg-zinc-900">
                                        <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full" :class="notification.read ? 'bg-transparent' : 'bg-blue-600'"></span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block text-[12px] font-medium" x-text="notification.title"></span>
                                            <span class="mt-0.5 block text-[11px] leading-4 text-zinc-500" x-text="notification.message"></span>
                                            <span class="mt-1 block text-[10px] text-zinc-400" x-text="notificationTime(notification.created_at)"></span>
                                        </span>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </div>
                    <div class="hidden items-center gap-1.5 text-[10px] text-zinc-500 sm:flex" role="status" aria-live="polite" :title="liveError">
                        <span class="h-1.5 w-1.5 rounded-full" :class="liveStatus === 'live' ? 'bg-emerald-500' : 'bg-amber-500'"></span>
                        <span x-text="liveStatus === 'live' ? 'Live' : 'Reconnecting'"></span>
                    </div>
                    <button type="button" @click="dark = !dark" :aria-pressed="dark ? 'true' : 'false'" class="inline-flex h-8 w-8 items-center justify-center rounded-md border border-zinc-200 text-zinc-600 transition hover:bg-zinc-100 dark:border-zinc-800 dark:text-zinc-400 dark:hover:bg-zinc-900" aria-label="Toggle theme">
                        <svg x-show="!dark" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 1 0 9.8 9.8Z"/></svg>
                        <svg x-show="dark" x-cloak class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 3v1.5m0 15V21m9-9h-1.5M4.5 12H3m15.36 6.36-1.06-1.06M6.7 6.7 5.64 5.64m12.72 0-1.06 1.06M6.7 17.3l-1.06 1.06M16 12a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z"/></svg>
                    </button>

                    @auth
                        <div class="hidden items-center gap-2 border-l border-zinc-200 pl-2 sm:flex dark:border-zinc-800">
                            <span class="max-w-[160px] truncate text-[13px] text-zinc-500 dark:text-zinc-400">{{ auth()->user()->email }}</span>
                        </div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="inline-flex h-8 items-center rounded-md border border-zinc-200 bg-white px-3 text-[13px] font-medium text-zinc-700 transition hover:bg-zinc-50 dark:border-zinc-800 dark:bg-zinc-950 dark:text-zinc-300 dark:hover:bg-zinc-900">Log out</button>
                        </form>
                    @endauth
                </div>
            </header>

            <main class="px-4 py-6 sm:px-6 lg:px-8">
                <div class="mx-auto max-w-7xl">
                    <div x-show="updateAvailable" x-cloak class="mb-4 flex items-center justify-between gap-3 rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-[12px] text-blue-900 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-200" role="status">
                        <span>New admin data is available. Refresh to see the latest changes.</span>
                        <button type="button" @click="window.location.reload()" class="shrink-0 font-semibold underline">Refresh</button>
                    </div>
                    @if (session('success'))
                        <x-alert type="success" :message="session('success')" />
                    @endif

                    @if (session('error'))
                        <x-alert type="error" :message="session('error')" />
                    @endif

                    @if (session('status'))
                        <x-alert type="info" :message="session('status')" />
                    @endif

                    @if ($errors->any())
                        <x-alert type="error">
                            Please check the highlighted fields below.
                        </x-alert>
                    @endif

                    @yield('content')
                </div>
            </main>
        </div>
    </div>

    <div x-show="paletteOpen" x-cloak class="fixed inset-0 z-[70] flex items-start justify-center px-4 pt-[12vh]" role="dialog" aria-modal="true" aria-label="Global search">
        <button type="button" class="absolute inset-0 bg-zinc-950/40 backdrop-blur-[2px]" @click="paletteOpen = false" aria-label="Close search"></button>
        <div x-data="commandPalette" class="relative w-full max-w-xl overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-2xl dark:border-zinc-800 dark:bg-zinc-950">
            <div class="flex items-center gap-3 border-b border-zinc-100 px-4 dark:border-zinc-800">
                <svg class="h-4 w-4 text-zinc-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6" stroke-width="1.5"/><path stroke-linecap="round" stroke-width="1.5" d="m16 16 4 4"/></svg>
                <input x-ref="searchInput" x-model="query" @input.debounce.200ms="search" @keydown.escape="paletteOpen = false" type="search" autofocus placeholder="Search products, orders and customers..." class="h-12 w-full border-0 bg-transparent text-[14px] outline-none ring-0 focus:border-0 focus:ring-0">
            </div>
            <div class="max-h-80 overflow-y-auto p-2">
                <p x-show="loading" class="px-3 py-4 text-[13px] text-zinc-500">Searching...</p>
                <p x-show="!loading && query.length >= 2 && results.length === 0" class="px-3 py-4 text-[13px] text-zinc-500">No results found.</p>
                <template x-for="result in results" :key="result.url">
                    <a :href="result.url" class="flex items-center justify-between rounded-lg px-3 py-2.5 hover:bg-zinc-50 dark:hover:bg-zinc-900">
                        <div>
                            <p class="text-[13px] font-medium text-zinc-950 dark:text-zinc-50" x-text="result.label"></p>
                            <p class="mt-0.5 text-[11px] text-zinc-500" x-text="result.meta"></p>
                        </div>
                        <span class="text-[11px] text-zinc-400" x-text="result.type"></span>
                    </a>
                </template>
            </div>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
<!doctype html>
<html lang="en" class="h-full" x-cloak x-data="{ sidebarOpen: false, dark: localStorage.getItem('et-admin-theme') === 'dark' }" x-init="if (dark) document.documentElement.classList.add('dark'); $watch('dark', value => { localStorage.setItem('et-admin-theme', value ? 'dark' : 'light'); document.documentElement.classList.toggle('dark', value); })">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#09090b">
    <title>@yield('title', 'Admin') — Easy Tech</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com" nonce="{{ $cspNonce ?? '' }}"></script>
    <script nonce="{{ $cspNonce ?? '' }}">
        tailwind.config = {
            darkMode: 'class',
            theme: { extend: { fontFamily: { sans: ['Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'] } } }
        };
        if (localStorage.getItem('et-admin-theme') === 'dark') {
            document.documentElement.classList.add('dark');
        }
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.9/dist/cdn.min.js" nonce="{{ $cspNonce ?? '' }}"></script>
    <style>
        [x-cloak] { display: none !important; }
        html { font-feature-settings: "cv02","cv03","cv04","cv11"; }
    </style>
    @stack('styles')
</head>
<body class="h-full bg-zinc-50 font-sans text-zinc-950 antialiased dark:bg-zinc-950 dark:text-zinc-50">
    <div class="min-h-full">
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
                    <x-nav-link :href="route('admin.products.index')" label="Products" :active="request()->routeIs('admin.products.*')" />
                    <x-nav-link :href="route('admin.categories.index')" label="Categories" :active="request()->routeIs('admin.categories.*')" />
                    <x-nav-link :href="route('admin.inventory.index')" label="Inventory" :active="request()->routeIs('admin.inventory.*')" />
                </div>

                <div class="space-y-0.5">
                    <p class="px-2 pb-1.5 text-[11px] font-medium tracking-wide text-zinc-400 dark:text-zinc-500">Sales</p>
                    <x-nav-link :href="route('admin.orders.index')" label="Orders" :active="request()->routeIs('admin.orders.*')" />
                </div>

                <div class="space-y-0.5">
                    <p class="px-2 pb-1.5 text-[11px] font-medium tracking-wide text-zinc-400 dark:text-zinc-500">Content</p>
                    <x-nav-link :href="route('admin.banners.index')" label="Banners" :active="request()->routeIs('admin.banners.*')" />
                    <x-nav-link :href="route('admin.homepage-sections.index')" label="Homepage sections" :active="request()->routeIs('admin.homepage-sections.*')" />
                </div>

                <div class="space-y-0.5">
                    <p class="px-2 pb-1.5 text-[11px] font-medium tracking-wide text-zinc-400 dark:text-zinc-500">System</p>
                    <x-nav-link :href="route('admin.users.index')" label="Users" :active="request()->routeIs('admin.users.*')" />
                    <x-nav-link :href="route('admin.roles.index')" label="Roles" :active="request()->routeIs('admin.roles.*')" />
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

    @stack('scripts')
</body>
</html>
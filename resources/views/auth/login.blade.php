<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0f172a">
    <title>Sign in — Easy Tech Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { darkMode: 'class' };
        if (localStorage.getItem('et-admin-theme') === 'dark') {
            document.documentElement.classList.add('dark');
        }
    </script>
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100">
    <div class="flex min-h-screen items-center justify-center px-4 py-10">
        <div class="w-full max-w-md">
            <div class="mb-8 text-center">
                <a href="{{ route('home') }}" class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Easy Tech</a>
                <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">Sign in to manage your store</p>
            </div>

            @if ($errors->any())
                <x-alert type="error">
                    The credentials you entered could not be verified.
                </x-alert>
            @endif

            <x-card title="Admin sign in">
                <form method="POST" action="{{ route('login') }}" class="space-y-5">
                    @csrf

                    <x-input name="email" label="Email address" type="email" :value="old('email')" required autocomplete="username" />

                    <x-input name="password" label="Password" type="password" required autocomplete="current-password" />

                    <div class="flex items-center justify-between">
                        <label for="remember" class="inline-flex items-center gap-2 text-sm text-slate-600 dark:text-slate-300">
                            <input id="remember" name="remember" type="checkbox" value="1" @checked(old('remember')) class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-900">
                            Remember me
                        </label>
                    </div>

                    <x-button type="submit" class="w-full">
                        Sign in
                    </x-button>
                </form>
            </x-card>

            <p class="mt-6 rounded-lg border border-dashed border-slate-300 px-4 py-3 text-center text-sm text-slate-500 dark:border-slate-700 dark:text-slate-400">
                Demo access: <span class="font-medium text-slate-700 dark:text-slate-200">admin@easytech.test</span> / <span class="font-medium text-slate-700 dark:text-slate-200">password</span>
            </p>
        </div>
    </div>
</body>
</html>

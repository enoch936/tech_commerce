<!doctype html>
<html lang="{{ app()->getLocale() === 'am' ? 'am' : 'en' }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'Easy Tech')</title>
<link rel="stylesheet" href="/assets/css/reference.css">
<style>
.page-main{padding:28px 0 56px}.panel{border:1px solid var(--line);border-radius:18px;padding:20px;background:#fff}.stack{display:grid;gap:12px}
.muted,.m{color:var(--mut);font-size:13px}.field{display:grid;gap:6px;margin-bottom:10px}.field label{font-size:13px;font-weight:600}
.btn-row{display:flex;gap:8px;flex-wrap:wrap;align-items:center}.btn-link{display:inline-flex;align-items:center;justify-content:center;min-height:44px;padding:0 16px;border:1px solid var(--line);border-radius:10px;background:#fff}
.alert{padding:12px 14px;border-radius:12px;border:1px solid var(--line);background:#fafafa;margin-bottom:12px}.alert.err{border-color:#f1caca;background:#fff7f7}.alert.ok{border-color:#cde7d8;background:#f5fbf7}
table.clean{width:100%;border-collapse:collapse}table.clean td,table.clean th{padding:10px 0;border-bottom:1px solid var(--line);text-align:left;font-size:14px;vertical-align:top}
.page-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:16px}.page-card{border:1px solid var(--line);border-radius:18px;padding:20px;background:#fff}
.auth-wrap{max-width:520px;margin:0 auto}.form-stack{display:grid;gap:12px}
</style>
@stack('head')
</head>
<body>
<div class="ann">{{ $layoutAnnouncement ?? \App\Models\StoreSetting::query()->where('key','store.announcement')->value('value') ?? 'Free delivery in Addis on orders over 5,000 ETB' }}</div>
<header><div class="w"><b><a href="{{ route('home') }}" style="color:inherit">Easy Tech</a></b><nav><a href="{{ route('home') }}"><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 11l9-8 9 8M5 10v10h14V10"/></svg>Home</a><a href="{{ route('home') }}#shop"><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 8h14l-1 13H6zM9 8a3 3 0 016 0"/></svg>Shop</a><a href="{{ route('orders.track') }}"><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>Track</a><a href="{{ route('home') }}#services"><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 6a4 4 0 005 5l-9 9-4-4 9-9z"/></svg>Services</a></nav><details class="dd" id="dd"><summary>Account ▾</summary><div>@auth<a class="btn-link" style="width:100%;margin-bottom:6px" href="{{ route('account.index') }}">My account</a><a class="btn-link" style="width:100%;margin-bottom:6px" href="{{ route('orders.index') }}">My orders</a><form method="POST" action="{{ route('logout') }}">@csrf<button style="width:100%">Sign out</button></form>@else<a class="btn-link" style="width:100%;margin-bottom:6px" href="{{ route('login') }}">Sign in</a><a class="btn-link" style="width:100%" href="{{ route('register') }}">Create account</a>@endauth</div></details><a class="btn-link" href="{{ route('home') }}#shop" style="background:#fff;color:#111">Shop</a></div></header>
<main class="page-main"><div class="w">
@if(session('success'))<div class="alert ok">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert err"><ul style="margin:0;padding-left:18px">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@yield('content')
</div></main>
<footer class="ft"><div class="rb"></div><div class="w cols"><div class="from-b"><h2>Easy Tech</h2><p>Your supermarket in Addis Ababa: food, drinks, Habesha wear, home, electronics and more.</p></div><div class="from-t"><h3>Shop</h3><a href="{{ route('home') }}#shop">All products</a><a href="{{ route('home') }}#services">Services</a></div><div class="from-b"><h3>Help</h3><a href="{{ route('orders.track') }}">Track my order</a><a href="{{ route('contact.show') }}">Contact</a></div><div class="from-t"><h3>Account</h3>@auth<a href="{{ route('orders.index') }}">My orders</a><a href="{{ route('account.index') }}">My account</a>@else<a href="{{ route('login') }}">Sign in</a><a href="{{ route('register') }}">Create account</a>@endauth</div></div><div class="big">EASY TECH</div></footer>
@stack('scripts')
</body>
</html>

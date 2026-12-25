<!doctype html>
<html lang="en"><head><meta charset="utf-8">
<title>@yield('title', 'Easy Tech store')</title>
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<link rel="preload" href="/assets/css/reference.css" as="style"><link rel="stylesheet" href="/assets/css/reference.css">
<style>
img{max-width:100%;height:auto}
.pic{background:#f4f5f7}
.pic img{display:block;width:100%;height:100%;object-fit:cover}
#grid .card{content-visibility:auto;contain-intrinsic-size:280px 420px}
.ban img,.slide img{background:#e9eaee}
</style>
<style>
/* minimal compat for non-home pages using reference design tokens */
.page-main{padding:28px 0 48px}.panel{border:1px solid var(--line);border-radius:18px;padding:20px;background:#fff}.stack{display:grid;gap:12px}
.muted{color:var(--mut);font-size:13px}.field{display:grid;gap:6px}.field label{font-size:13px;font-weight:600}
.btn-row{display:flex;gap:8px;flex-wrap:wrap;align-items:center}.btn-link{display:inline-flex;align-items:center;justify-content:center;min-height:44px;padding:0 16px;border:1px solid var(--line);border-radius:10px}
.alert{padding:12px 14px;border-radius:12px;border:1px solid var(--line);background:#fafafa}.alert.err{border-color:#f1caca;background:#fff7f7}.alert.ok{border-color:#cde7d8;background:#f5fbf7}
table.clean{width:100%;border-collapse:collapse}table.clean td,table.clean th{padding:10px 0;border-bottom:1px solid var(--line);text-align:left;font-size:14px}
</style>
@stack('head')
</head><body>
<div class="ann">{{ $announcement ?? 'Free delivery in Addis on orders over 5,000 ETB' }}</div>
<header><div class="w"><b><a href="{{ route('home') }}" style="color:inherit">Easy Tech</a></b><nav><a href="{{ route('home') }}"><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 11l9-8 9 8M5 10v10h14V10"/></svg>Home</a><a href="{{ route('home') }}#shop" data-action="set-category" data-category="Laptops"><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 5h14v10H5zM2 19h20"/></svg>Laptops</a><a href="{{ route('home') }}#shop"><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 8h14l-1 13H6zM9 8a3 3 0 016 0"/></svg>Shop</a><a href="{{ route('home') }}#services"><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 6a4 4 0 005 5l-9 9-4-4 9-9z"/></svg>Services</a></nav><details class="dd" id="dd"><summary>Categories ▾</summary><div id="ddMenu"></div></details><button data-action="open-saved">Saved <span id="ns">0</span></button><button class="pri" data-action="open-bag">Bag <span id="nb">0</span></button>@auth<form method="POST" action="{{ route('logout') }}" style="display:inline">@csrf<button type="submit">Sign out</button></form>@else<a class="btn-link" href="{{ route('login') }}" style="background:#fff;color:#111">Sign in</a>@endauth</div></header>
@yield('content')
<dialog id="d"></dialog><div id="toast" role="status"></div><div id="mini" role="status"></div><nav class="dock" aria-label="Quick links"><button data-action="go-home">Home</button><button data-action="go-search">Search</button><button data-action="open-saved">Saved</button><button data-action="open-bag">Bag</button></nav>
@stack('scripts')
</body></html>


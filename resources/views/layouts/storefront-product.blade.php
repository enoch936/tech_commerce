<!doctype html>
<html lang="{{ app()->getLocale() === 'am' ? 'am' : 'en' }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ $productMeta['title'] ?? 'Easy Tech' }}</title>
@if(!empty($productMeta['description']))<meta name="description" content="{{ $productMeta['description'] }}">@endif
<link rel="stylesheet" href="/assets/css/reference.css">
<style>
.page-main{padding:24px 0 56px}.pp-breadcrumb{display:flex;gap:8px;flex-wrap:wrap;color:var(--mut);font-size:13px;margin-bottom:16px}.pp-breadcrumb a{text-decoration:underline}
.pp-card{display:grid;grid-template-columns:1fr 1fr;gap:28px;align-items:start}@media(max-width:800px){.pp-card{grid-template-columns:1fr}}
.pp-main{position:relative;background:#fafafa;border:1px solid var(--line);border-radius:18px;overflow:hidden;aspect-ratio:4/3}.pp-main img{width:100%;height:100%;object-fit:cover;display:block}
.pd-nav{position:absolute;top:50%;transform:translateY(-50%);width:44px;padding:0;font-size:20px;background:#fff}.pd-nav-prev{left:10px}.pd-nav-next{right:10px}
.pp-thumbs{display:flex;gap:8px;margin-top:10px;flex-wrap:wrap}.pp-thumb{width:72px;height:72px;padding:0;border-radius:12px;overflow:hidden;border:1px solid var(--line);background:#fff}.pp-thumb.on{outline:2px solid var(--blue);outline-offset:2px}.pp-thumb img{width:100%;height:100%;object-fit:cover;display:block}
.pp-info{display:grid;gap:14px}.pp-cat{color:var(--mut);font-size:13px}.pp-price-row{display:flex;gap:10px;align-items:center;flex-wrap:wrap}.pp-price{font-size:28px;font-weight:700}.pp-old{color:var(--mut)}
.pp-stock{display:flex;gap:8px;align-items:center;font-size:14px}.pp-stock i{width:10px;height:10px;border-radius:50%;background:#999}.pp-stock.in i{background:#16a34a}.pp-stock.out i{background:#dc2626}
.pp-desc{color:#333;line-height:1.7}.pp-opt-label{font-size:13px;font-weight:600;margin-bottom:8px}.pp-row{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
.dot{width:34px;height:34px;border-radius:50%;padding:0;border:2px solid #fff;box-shadow:0 0 0 1px var(--line)}.dot.on{outline:3px solid var(--blue);outline-offset:2px}
.pp-qty{display:flex;align-items:center;border:1px solid var(--line);border-radius:10px;overflow:hidden}.pp-qty button{border:0;border-radius:0;min-width:44px}.pp-qty input{width:56px;border:0;text-align:center;padding:10px 0;border-radius:0}
.btn.primary,.btn.dark{background:var(--blue);color:#fff;border-color:var(--blue);font-weight:600}.btn.dark{background:#111;border-color:#111}.btn.wide{width:100%}.pp-add{flex:1}.pp-wish{width:48px;padding:0}
.pp-links{display:flex;gap:12px;flex-wrap:wrap;font-size:13px}.pp-links a{text-decoration:underline;color:var(--mut)}
.pp-sections{display:grid;gap:24px;margin-top:28px}.pp-section{border-top:1px solid var(--line);padding-top:20px}.pp-section h2{margin:0 0 14px;font-size:24px}
.pp-attrs{display:grid;gap:0}.pp-attr{display:grid;grid-template-columns:minmax(120px,220px) 1fr;gap:12px;padding:10px 0;border-bottom:1px solid var(--line)}.pp-attr dt{color:var(--mut)}
.pp-zones{width:100%;border-collapse:collapse}.pp-zones th,.pp-zones td{padding:10px 0;border-bottom:1px solid var(--line);text-align:left;font-size:14px;vertical-align:top}
.pp-review{padding:14px 0;border-bottom:1px solid var(--line)}.pd-review-top{display:flex;gap:10px;align-items:center;margin-bottom:4px}.pp-stars{color:#c48a00;font-weight:700}.pd-verified{font-size:12px;color:#0a7a3a;background:#eefaf2;padding:3px 8px;border-radius:99px}
.pp-review-form{margin-top:18px;display:grid;gap:12px;max-width:640px}.et-fld{display:grid;gap:6px}.et-fld label{font-size:13px;font-weight:600}.et-alert.err{padding:12px;border:1px solid #f1caca;background:#fff7f7;border-radius:12px}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(230px,46%),1fr));gap:14px}.card{border:1px solid var(--line);border-radius:14px;overflow:hidden;display:flex;flex-direction:column}.ph{background:#fafafa;aspect-ratio:1/1;position:relative}.ph img{width:100%;height:100%;object-fit:cover;display:block}.ph .badge{position:absolute;top:10px;left:10px;background:#c8102e;color:#fff;border-radius:6px;padding:2px 8px;font-size:12px;font-weight:700}.ph .fav{position:absolute;top:10px;right:10px;width:40px;padding:0;border-radius:50%}.card .info{padding:12px;display:flex;flex-direction:column;gap:6px;flex:1}.card .foot{margin-top:auto;display:flex;justify-content:space-between;align-items:center;gap:8px}.card .price s{color:var(--mut);font-size:13px;margin-left:6px}.card .add{width:40px;padding:0}.cat-l{color:var(--mut);font-size:12px}
</style>
@stack('head')
</head>
<body>
<div class="ann">{{ $layoutAnnouncement ?? \App\Models\StoreSetting::query()->where('key','store.announcement')->value('value') ?? 'Free delivery in Addis on orders over 5,000 ETB' }}</div>
<header><div class="w"><b><a href="{{ route('home') }}" style="color:inherit">Easy Tech</a></b><nav><a href="{{ route('home') }}"><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 11l9-8 9 8M5 10v10h14V10"/></svg>Home</a><a href="{{ route('home') }}#shop"><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 8h14l-1 13H6zM9 8a3 3 0 016 0"/></svg>Shop</a><a href="{{ route('orders.track') }}"><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>Track</a></nav><a class="btn-link" href="{{ route('home') }}#bag" style="display:inline-flex;align-items:center;min-height:44px;padding:0 16px;border:1px solid var(--line);border-radius:10px;background:#fff;color:#111">Bag</a></div></header>
<main class="page-main"><div class="w">@yield('content')</div></main>
<footer class="ft"><div class="rb"></div><div class="w cols"><div class="from-b"><h2>Easy Tech</h2><p>Your supermarket in Addis Ababa.</p></div><div class="from-t"><h3>Shop</h3><a href="{{ route('home') }}#shop">All products</a></div><div class="from-b"><h3>Help</h3><a href="{{ route('orders.track') }}">Track my order</a></div><div class="from-t"><h3>Contact</h3><p>{{ \App\Models\StoreSetting::query()->where('key','store.address')->value('value') ?? '' }}</p></div></div><div class="big">EASY TECH</div></footer>
<div id="toast" role="status" style="display:none"></div>
<script src="/assets/js/product-page.js" nonce="{{ $cspNonce ?? '' }}" defer></script>
@stack('scripts')
</body>
</html>

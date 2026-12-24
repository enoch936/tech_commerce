# Easy Tech

Laravel MVC commerce platform for Easy Tech. The current milestone converts the original static `easytech.html` storefront into a Laravel-rendered home page while preserving its layout, design, animations and interactions.

## Runtime requirements

- PHP 8.3 or later (the app guards against older runtimes at boot).
- MySQL 8 or MariaDB 10.6+ with InnoDB and `utf8mb4`.
- Composer 2.
- Web root in cPanel must point to `public/`, not the project root.

## Local setup

```powershell
composer install
copy .env.example .env
php artisan key:generate
php artisan serve
```

For a local database:

```powershell
docker compose up -d db mailpit
```

## Architecture

- `app/Models/Storefront/HomeModel.php` supplies home-page model data. It is the temporary seed source until catalog migrations and Eloquent models replace it.
- `app/Presenters/Storefront/HomePresenter.php` shapes model data for the views.
- `app/Http/Controllers/Storefront/HomeController.php` is the thin controller for `/`.
- `resources/views/home/` contains the Blade home page and partials.
- `public/assets/css/easytech.css` is extracted from the original stylesheet.
- `app/Http/Controllers/Storefront/ProductController.php` serves the server-rendered product page `/product/{slug}` with `resources/views/storefront/product.blade.php`.
- `public/assets/js/` contains the split storefront modules: `data`, `api`, `helpers`, `state`, `search`, `shop`, `bag`, `product-detail`, `layers`, `checkout`, `hero`, `fleet`, `bar`, `events`, `mobile-menu` and `app`.
- Fonts (`public/assets/fonts/`) and images (`public/assets/img/`) are self-hosted; no CSS, JS, font or image asset is loaded from an external CDN.
- `public/assets/js/hero-scene.js` contains the original Three.js hero module.
- `docs/baseline/easytech.html` is the immutable source snapshot with SHA-256 checksum in `docs/baseline/SHA256SUMS.txt`.

## Preserved behaviour

- White scroll-driven hero with no hero CTA buttons.
- CSS laptop and Three.js laptop renderer.
- Pinned fleet section with alternating card entrances and colour swatches.
- Bento story section, product grid, sorting, filtering, cart drawer, product detail layer and simulated checkout.
- Self-hosted Inter Tight and Instrument Sans fonts, local WebP/SVG imagery, reveal animations, toast notifications and responsive breakpoints.
- Mobile slide-in menu, accessible bag/checkout dialogs, announcement strip, icon header and category strip.
- Scroll-driven Three.js laptop scene (local Three.js bundle) with CSS laptop fallback.

## Cash and money

Prices are seeded with the original numeric values but displayed in ETB. All future persisted money fields must use `DECIMAL(12,2)` with an explicit currency code.

## Deployment outline

1. Clone this repository into the cPanel project directory.
2. Install PHP 8.3+ via cPanel Select PHP Version or SSH-provided PHP.
3. Run `composer install --no-dev --optimize-autoloader`.
4. Point the domain document root to `public/`.
5. Set the production `.env` values and run `php artisan migrate --force` after migrations are added.
6. Add one cPanel cron entry that runs `php artisan schedule:run` every minute. Redis is not required.

## Current status

The home page MVC conversion is in place. Dependencies are installed locally with `composer.lock` committed, and `artisan route:list` plus `artisan serve` were verified successfully. Deployment requires PHP 8.3 or later (the guard enforces it at boot).

## Verification checklist

- `composer install`
- `php artisan route:list`
- `php artisan serve`
- Compare rendered home page against `docs/baseline/easytech.html`
- Exercise filters, product detail, cart, checkout, hero scroll and fleet scroll

## Changelog

- Storefront upgrade: self-hosted fonts and images, plain-language hero with Shop CTA, shorter scroll stage (240vh), mobile slide-in menu, icon header with bag badge, announcement strip, category strip, live search, accessible bag/checkout dialogs, product page `/product/{slug}` with gallery, colour-specific images, specs, delivery zones and verified-only reviews, wishlist toggle for signed-in customers, real ratings or none, 44px tap targets and local-only assets.
- Added product option matrices, colour swatches, product image associations, drag-and-drop media controls and saved/column-configurable admin product views.
- Added nested catalog category filtering and catalog database indexes.
- Added the animated accessible EASY TECH hero wordmark with an editable homepage-section wordmark.

- Hardened admin/API authentication for TOTP-protected accounts and sensitive account/session actions; documented production configuration and dependency-audit checks.
- Reworked the admin shell with a persisted collapsible sidebar, grouped icon navigation, keyboard shortcuts, shared page headers and local Inter fonts.
- Kept admin interactivity compatible with the nonce-based CSP by using Alpine CSP data providers and allowing local Vite font assets only in local/testing environments.
- Moved existing admin page actions into shared headers, fixed narrow-screen form overflow, and corrected the SQLite-incompatible top-customer report query.

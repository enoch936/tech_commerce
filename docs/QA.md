# QA

Manual verification checklist. Run against a build with seeded categories/products/variants and at least one admin user. Use the automated suite (`php artisan test`) first; these steps cover what automation cannot (browser behaviour, real payment gateway callbacks, cPanel cron).

## 1. Home page

1. Open `https://<host>/` in Chrome and Firefox.
2. Confirm the hero renders, scroll drives the white hero/3D laptop scene, and no hero CTA buttons are present.
3. Confirm the fleet section pins and swatches change the laptop colour; check the bento story, service and CTA sections.
4. Confirm the product grid loads, search filters, category filters and sorting all work, and prices display as ETB.
5. Open the vertical filter sidebar; collapse/expand the whole sidebar and individual sections. Test category, brand, minimum/maximum price, rating, discount thresholds, in-stock and on-sale facets; remove a filter chip and use Clear all.
6. Copy a filtered URL, reload it and confirm the same controls/results are restored; confirm unrelated query parameters remain intact.
7. At 360px width, open Filters and confirm every control fits without horizontal overflow inside the panel.
8. Open a product detail layer, change colour/edition, add to bag and confirm the bag count updates.
9. Reload the page: the bag persists; no JavaScript errors appear in DevTools.
10. Resize to mobile and tablet widths; confirm no horizontal overflow and the bag drawer works.
11. Check `GET /api/catalog/home` returns 200 and `GET /api/docs/openapi` returns the OpenAPI document.

## 2. Admin

1. Visit `/admin` while logged out: expect redirect to login or `401`; no admin data is exposed.
2. Log in as a normal customer and visit `/admin`: expect `403`.
3. Log in as an admin: dashboard loads with product/category/order management.
4. Create a category and a product with an active variant and inventory quantity; confirm they appear in the storefront catalog.
5. Edit the product price and confirm the storefront and cart quote show the new ETB price.
6. Set a product/variant to unavailable while an item is in an active cart; attempt checkout and confirm a clear "unavailable" error, not an order.
7. Restore availability, cancel an order from admin and confirm inventory movements are recorded.
8. Log out and confirm the admin session is invalidated.

## 3. Checkout

1. Add one unit of a product with `quantity = 1` to two different customer carts.
2. Complete checkout for customer A; confirm the order is created and inventory quantity becomes 0.
3. Complete checkout for customer B; confirm a stock conflict (`409`/`422`) and **no second order**.
4. Tamper with the request in DevTools: send `price: "1.00"` or `total: "1.00"` to `/api/checkout/quote` and `/api/checkout/order`.
5. Confirm the quote/order uses server-side prices and ETB money strings; the tampered value is ignored.
6. Refresh the browser mid-checkout: the cart still contains the same items, totals are unchanged, and refreshing does not create duplicate orders.
7. Send the same `Idempotency-Key` twice on `POST /api/checkout/order`; confirm one order and the same response body.
8. Reuse the key with a different payload; expect `409`.
9. Confirm an inactive/unavailable variant cannot be added or checked out, and quantity above available stock is rejected.

## 4. Payments

1. Place an order and confirm payment with a valid gateway reference; confirm order status becomes paid and inventory is decremented once.
2. Replay the identical `POST /api/payments/{order}/confirm` (same idempotency key): no duplicate transaction or second decrement.
3. Simulate a failed payment: confirm stock reserved during checkout is released, the order is marked failed, and inventory movements show the release.
4. Send the gateway webhook twice with the same `reference` value: the payment/order state changes once.
5. Send a webhook with an invalid `X-Payment-Signature`, an old `X-Payment-Timestamp`, and a modified raw body: all are rejected and no state changes.
6. Confirm a successful webhook is acknowledged quickly (2xx) even when side work is queued.
7. Check `failed_jobs` is empty after successful runs; inspect and retry a deliberately failed job with `php artisan queue:retry`.
8. Verify logs contain no card numbers, tokens, webhook secrets or full request bodies.

## 5. Operations

1. Confirm the cPanel cron runs `artisan schedule:run` every minute (scheduled task output/DB timestamp advances).
2. Confirm the queue cron uses `flock`/`--stop-when-empty` and does not spawn overlapping workers.
3. Confirm HTTPS redirects work, `APP_DEBUG=false`, backups exist, and log rotation is active.
4. Run `composer audit` and `npm audit`; resolve or document any advisories before deployment.

## 6. Security

1. Confirm production refuses to start with `APP_DEBUG=true` or an empty `APP_KEY`.
2. Confirm production uses `HASH_VERIFY=true`, `SESSION_SECURE_COOKIE=true`, `SESSION_HTTP_ONLY=true`, and `SESSION_SAME_SITE=lax`.
3. Enroll an admin/staff account in TOTP, sign out, and confirm web sign-in requires a valid TOTP code; verify recovery codes are single-use.
4. Attempt API password login for a TOTP-protected account; confirm no bearer token is returned and the request is rejected.
5. Attempt account suspension/reactivation and admin-session revocation without recent password confirmation; confirm both redirect to password confirmation.
6. Inspect the admin CSP: script policy uses a nonce and does not allow `unsafe-inline`, `unsafe-eval`, or a Tailwind CDN. Local Vite origins, including font assets, should be allowed only outside production.
7. Export audit/CSV data containing values beginning with `=`, `+`, `-`, or `@`; confirm spreadsheet formulas are neutralized.
8. Export the audit trail and confirm tampering with an earlier audit record is detected by the hash-chain verification.

## 7. Admin shell and accessibility

1. At desktop width, toggle the sidebar to the 72px icon rail and back; refresh and confirm the selection persists without a first-paint layout jump.
2. In the collapsed rail, hover and keyboard-focus links; confirm the matching tooltip appears and is announced through its tooltip role.
3. Press `Ctrl/Cmd+B` to toggle the sidebar and `Ctrl/Cmd+K` to open the command palette; confirm existing navigation/search behavior remains available.
4. Collapse a navigation group, refresh, and confirm its state persists; open a page in that group and confirm the active group opens automatically.
5. Confirm the dashboard custom date range reveals enabled date inputs, while preset ranges hide and disable them.
6. Open the product form and switch tabs; test an unsupported media file and confirm the inline validation message appears without a JavaScript console error.
7. At 360px width, open and close the navigation drawer, check horizontal overflow, and confirm forms and tables remain usable.
8. Toggle dark mode and check focus rings, text contrast, page breadcrumbs, primary actions, status badges, dialogs and toast messages.
9. Confirm icon-only controls have accessible labels/tooltips, the skip link reaches main content, and browser console has no CSP/Alpine errors.
10. On product, role, category, banner, user and settings forms, submit using the header action; test product tabs at 360px and confirm no page-level horizontal overflow.

## 8. Product options and hero

1. Create a product with Colour and Storage options; generate the matrix and confirm duplicate combinations are rejected.
2. Add 13 image files and confirm the uploader rejects the 13th image while keeping existing images.
3. Upload a JPEG, PNG and WebP, reorder them, set one as primary and edit alt text.
4. Replace and delete a gallery image; confirm secure storage and no broken storefront image.
5. Link images to a colour, open the storefront and confirm switching swatches changes the gallery.
6. Save and apply a product filter view; change columns and refresh; confirm both preferences persist.
7. Double-click an inline price, stock or status edit and confirm the undo restores the previous value.
8. Set variant prices with “Set all” and a percentage increase; confirm no negative prices are accepted.
9. Edit the hero homepage section wordmark and palette; confirm Latin-only validation and an EASY TECH fallback.
10. Scroll the hero with reduced motion disabled/enabled; confirm 70–90 ms stagger, scroll-synced turns and static reduced-motion output.

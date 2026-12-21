# QA

Manual verification checklist. Run against a build with seeded categories/products/variants and at least one admin user. Use the automated suite (`php artisan test`) first; these steps cover what automation cannot (browser behaviour, real payment gateway callbacks, cPanel cron).

## 1. Home page

1. Open `https://<host>/` in Chrome and Firefox.
2. Confirm the hero renders, scroll drives the white hero/3D laptop scene, and no hero CTA buttons are present.
3. Confirm the fleet section pins and swatches change the laptop colour; check the bento story, service and CTA sections.
4. Confirm the product grid loads, search filters, category filters and sorting all work, and prices display as ETB.
5. Open a product detail layer, change colour/edition, add to bag and confirm the bag count updates.
6. Reload the page: the bag persists; no JavaScript errors appear in DevTools.
7. Resize to mobile and tablet widths; confirm no horizontal overflow and the bag drawer works.
8. Check `GET /api/catalog/home` returns 200 and `GET /api/docs/openapi` returns the OpenAPI document.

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

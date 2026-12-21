# API

Base URL: `https://<host>/api`. All responses are JSON. All money values are **strings** with exactly two decimals and an explicit currency (`ETB`), e.g. `"849.00"`.

## Authentication

- `POST /api/auth/register` — `{name, email, password, password_confirmation}`; returns `token` (Sanctum plain-text token) and the user.
- `POST /api/auth/login` — `{email, password}`; returns `token` and the user.
- `POST /api/auth/logout` — revokes the current bearer token; requires authentication.
- `GET /api/auth/me` — current authenticated user; requires authentication.

Send the token on protected routes as `Authorization: Bearer <token>`. First-party SPA clients may use Sanctum's stateful cookie session instead (`SANCTUM_STATEFUL_DOMAINS`, XSRF token header). Tokens are never accepted in query strings.

Admin routes (`admin.*`) require an authenticated user with an admin role/permission; unauthenticated and non-admin users receive `401`/`403`.

## Endpoints

| Method | Path | Auth | Purpose |
| --- | --- | --- | --- |
| GET | `/api/catalog/home` | no | Storefront home payload |
| GET | `/api/catalog/products` | no | Product list; `category`, `search`, `sort`, `page`, `per_page` |
| GET | `/api/catalog/categories` | no | Active categories |
| GET | `/api/catalog/products/{product:slug}` | no | Product detail by slug |
| GET | `/api/cart` | yes* | Current cart with items and totals |
| POST | `/api/cart/items` | yes* | Add item: `{product_id, product_variant_id?, quantity}` |
| PATCH | `/api/cart/items/{item}` | yes* | Change `{quantity}` |
| DELETE | `/api/cart/items/{item}` | yes* | Remove one item |
| POST | `/api/checkout/quote` | yes* | Price/shipping quote; no order is created |
| POST | `/api/checkout/order` | yes* | Create order from server-side cart prices |
| GET | `/api/orders` | yes | Current user's orders |
| GET | `/api/orders/{order}` | yes | Order detail (owner or admin) |
| POST | `/api/orders/{order}/cancel` | yes | Cancel a cancellable order |
| POST | `/api/payments/{order}/confirm` | yes* | Confirm payment: `{gateway, reference?, ...}` |
| POST | `/api/webhooks/{gateway}` | signature | Gateway-initiated payment events |
| GET | `/api/docs/openapi` | no | OpenAPI 3.1 document |

`yes*` also supports anonymous carts via the `X-Cart-Token` header or `cart_token` cookie. Responses may return `guest_token` and set the cookie; send that token on later requests to keep the same cart.

### Pricing rules

Clients never submit prices. `/api/checkout/quote` and `/api/checkout/order` re-read product/variant prices and availability from the database. Any `price`, `subtotal`, `total`, `discount` or `currency` field sent by the client is ignored. Checkout fails when a product/variant is inactive or stock is insufficient.

### Idempotency

Send `Idempotency-Key: <uuid>` on `POST /api/checkout/order` and `POST /api/payments/{order}/confirm` (recommended on all mutating POSTs). The server keys the stored response by route + authenticated principal + key:

- Replaying the same key and payload returns the original status/body and creates no second order/payment.
- Reusing the key with a different payload returns `409`.
- Keys are scoped per account and expire after 24 hours.

`X-Request-Id` may be supplied for tracing and is echoed in the response. Payment confirmation is also idempotent by the supplied `reference` (or gateway-generated reference) and webhook events are deduplicated by payment reference.

### Webhook signature verification

Gateway keys are `sandbox`, `telebirr`, `cbebirr` and `card`. Webhooks must include:

- `X-Payment-Timestamp` — Unix timestamp used in the signed payload; events older than five minutes are rejected.
- `X-Payment-Signature` — `sha256=<hex>` HMAC-SHA256 of `<timestamp>.<raw body>` using the gateway's `*_WEBHOOK_SECRET` (or shared `PAYMENT_WEBHOOK_SECRET`). `X-Signature` is accepted as an alias.
- `X-Gateway-Event-Id` — optional event identifier retained for correlation.

The server recomputes the HMAC over `timestamp.rawBody` and compares it with `hash_equals()`. Invalid, replayed or unparseable events receive `401`/`422` and are never applied. Valid events are acknowledged with `202` quickly; processing is queued.

### Rate limiting

| Scope | Limit |
| --- | --- |
| `POST /api/auth/login`, `/api/auth/register` | 5 requests/minute per IP |
| `POST /api/checkout/*`, `/api/payments/*` | 30 requests/minute per account/IP |
| Other API routes | 60 requests/minute per IP |
| Webhooks | Signature-gated; effectively unlimited, deduplicated |

Throttled responses are `429` with a `Retry-After` header. Catalog responses include `Cache-Control` and `ETag` headers; send `If-None-Match` for `304` responses.

## Errors

```json
{
  "message": "The selected variant is unavailable.",
  "errors": {"product_variant_id": ["The selected variant is unavailable."]},
  "error_code": "VARIANT_UNAVAILABLE"
}
```

Common statuses: `400` invalid request, `401` unauthenticated, `403` forbidden, `404` not found, `409` conflict/idempotency key reuse or stock conflict, `422` validation, `429` throttled, `500` server error. Money fields in errors are still decimal strings.

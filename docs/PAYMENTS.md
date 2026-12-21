# Payment Providers & Merchant Onboarding Guide

Easy Tech uses a strict server-verified payment architecture:

1. **No raw card data ever touches Easy Tech.** Card payments redirect to the provider's hosted checkout page.
2. **A redirect never proves payment.** Orders remain `pending` / `unpaid` until confirmed by a verified server-to-server `verify` response or a verified webhook callback.
3. **Amount and currency must match exactly.** Any mismatch rejects payment capture and logs a warning event.
4. **Missing credentials refuse to charge.** Adapters never simulate success when credentials are absent.
5. **Sandbox is disabled in production.** `SandboxGateway` throws HTTP `503` whenever `APP_ENV=production`.

---

## Gateway Status Summary

| Gateway key | Class | Live status | Notes |
| --- | --- | --- | --- |
| `chapa` | `App\Services\Payments\ChapaGateway` | Ready (requires keys) | Official REST v1 hosted checkout supporting Telebirr, CBE Birr, and cards. |
| `card` | `App\Services\Payments\CardGateway` | Ready (requires keys) | Stripe Checkout Sessions hosted card page (requires Stripe-supported merchant entity). |
| `telebirr` | `App\Services\Payments\TelebirrGateway` | Pending merchant onboarding | Refuses to charge until Ethio Telecom portal package & exact endpoints are supplied. |
| `cbebirr` | `App\Services\Payments\CbeBirrGateway` | Pending NDA onboarding | CBE does not publish a self-serve public API; refuses to charge. |
| `sandbox` | `App\Services\Payments\SandboxGateway` | Local/test only | Automatically refused in `production`. |

---

## 1. Chapa (Recommended for Ethiopia: Telebirr + CBE Birr + Cards)

Official documentation: [Chapa Developer Docs](https://developer.chapa.co/)

### Endpoints implemented
- Initialize: `POST https://api.chapa.co/v1/transaction/initialize`
- Verify: `GET https://api.chapa.co/v1/transaction/verify/{tx_ref}`
- Refund: `POST https://api.chapa.co/v1/refund/{tx_ref}`
- Webhook verification: HMAC-SHA256 hex digest over the **raw request body** checked against `x-chapa-signature` or `chapa-signature`. Every webhook is also re-verified server-to-server via `/v1/transaction/verify/{tx_ref}`.

### What the shop owner must obtain
1. Register a merchant account at Chapa and complete KYC/business license verification (TIN, trade license, Ethiopian bank settlement account, national ID).
2. Copy your **Secret Key** (`CHASECK_...`) and **Public Key** (`CHAPUBK_...`) from the Chapa Dashboard (use test keys first, live keys after approval).
3. Configure a **Webhook Secret Hash** in Chapa Dashboard → Webhooks and point the webhook URL to:
   `https://<your-domain>/api/webhooks/chapa`

### Required `.env` variables
- `CHAPA_BASE_URL=https://api.chapa.co` (public)
- `CHAPA_PUBLIC_KEY=...` (public)
- `CHAPA_SECRET_KEY=...` (**secret**)
- `CHAPA_WEBHOOK_SECRET=...` (**secret**)

---

## 2. Telebirr (Direct Ethio Telecom SuperApp / H5 C2B)

Official portal: [Ethio Telecom Developer Portal](https://developer.ethiotelecom.et/)

### What the shop owner must obtain
1. Apply as a merchant through Ethio Telecom business onboarding (business license, TIN, settlement account, authorized signatory letter).
2. Download your assigned API package and sandbox/production credentials from the portal:
   - Base API URL (varies between sandbox and production environments)
   - `App ID` (merchant app ID)
   - `Fabric App ID`
   - `App Secret`
   - `Short Code`
   - Merchant 2048-bit RSA Private Key (kept strictly on the server in `.env` or outside web root)
   - Telebirr RSA Public Key (to verify `notify_url` signatures)
3. Register your callback URL (`notify_url`):
   `https://<your-domain>/api/webhooks/telebirr`

### Why direct Telebirr currently refuses to charge
Ethio Telecom issues environment-specific endpoint paths, headers, and signing specs after onboarding. To avoid inventing endpoints or signature fields, `TelebirrGateway` stays in a safe `not_configured` state (HTTP `503`) until the owner's assigned portal specification is mapped and verified. In the meantime, enable **Chapa** to accept Telebirr immediately.

### Required `.env` variables (when onboarded)
- `TELEBIRR_ENABLED=false` (switch to `true` only after verifying exact endpoint mapping against portal docs)
- `TELEBIRR_BASE_URL=` (public)
- `TELEBIRR_FABRIC_APP_ID=` (**secret**)
- `TELEBIRR_APP_SECRET=` (**secret**)
- `TELEBIRR_MERCHANT_APP_ID=` (public/config)
- `TELEBIRR_SHORT_CODE=` (public/config)
- `TELEBIRR_PRIVATE_KEY=` (**secret**)
- `TELEBIRR_PUBLIC_KEY=` (public)
- `TELEBIRR_WEBHOOK_SECRET=` (**secret**)

---

## 3. CBE Birr (Direct Commercial Bank of Ethiopia)

### Status
Commercial Bank of Ethiopia does **not** offer a public self-serve merchant REST API or open documentation. Direct integration requires formal merchant application at a CBE branch / corporate digital banking unit and execution of an NDA to receive endpoint specs and encryption keys.

### Recommended path
- Use **Chapa** (`CHAPA_SECRET_KEY`) to accept CBE Birr immediately through a documented, certified integration.
- When CBE provides official NDA API docs and credentials, replace `CbeBirrGateway`'s stub refusal with the verified specification.

### Reserved `.env` variables
- `CBE_BIRR_ENABLED=false`
- `CBE_BIRR_SECRET=` (**secret**)
- `CBE_BIRR_WEBHOOK_SECRET=` (**secret**)

---

## 4. Card Payments (Hosted Checkout via Stripe)

Official documentation: [Stripe Checkout Sessions](https://docs.stripe.com/api/checkout/sessions)

### Endpoints implemented
- Create Checkout Session: `POST https://api.stripe.com/v1/checkout/sessions`
- Retrieve Session: `GET https://api.stripe.com/v1/checkout/sessions/{id}`
- Create Refund: `POST https://api.stripe.com/v1/refunds`
- Webhook verification: parses `Stripe-Signature` (`t=<unix>,v1=<hex>`), enforces a 5-minute timestamp window, and checks HMAC-SHA256 over `t + "." + rawBody` using `STRIPE_WEBHOOK_SECRET`.

### Important note for Ethiopian merchants
Stripe does not currently settle directly to local Ethiopian bank accounts. You can only activate `CardGateway` with Stripe if your business holds a supported international entity/account; otherwise, accept local/supported cards through **Chapa**.

### Required `.env` variables
- `STRIPE_SECRET_KEY=` (**secret**)
- `STRIPE_WEBHOOK_SECRET=` (**secret**)

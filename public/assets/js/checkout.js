/* ============ CHECKOUT (SERVER QUOTED & VERIFIED) ============ */
let availableGateways = [];
let checkoutQuoteStatus = "idle";
let checkoutQuoteRequest = 0;
let checkoutQuoteTimer = null;

function defaultPaymentOptions() {
  const opts = [];
  if (ET_CONFIG.sandboxUi) {
    opts.unshift({ key: "sandbox", label: "Sandbox test", desc: "Local test payment only", badge: "tb", glyph: "S", configured: true });
  }
  return opts;
}

function paymentOptions() {
  if (!availableGateways.length) return defaultPaymentOptions();
  const meta = {
    sandbox: { desc: "Local test payment only", badge: "tb", glyph: "S" },
    chapa: { desc: "Telebirr, CBE Birr & cards (hosted)", badge: "tb", glyph: "Ch" },
    telebirr: { desc: "Ethio Telecom merchant checkout", badge: "tb", glyph: "T" },
    cbebirr: { desc: "Commercial Bank merchant checkout", badge: "cb", glyph: "C" },
    card: { desc: "Secure hosted checkout page", badge: "mc", glyph: "" },
  };
  return availableGateways
    .filter(g => g.configured && !["telebirr", "cbebirr"].includes(g.key))
    .map(g => {
    const m = meta[g.key] || { desc: "Hosted payment provider", badge: "tb", glyph: "P" };
    return {
      key: g.key,
      label: g.label,
      desc: g.configured ? m.desc : "Not configured on this server yet",
      badge: m.badge,
      glyph: m.glyph,
      configured: Boolean(g.configured),
    };
  });
}

function renderGatewayList() {
  const payEl = $("pay");
  if (!payEl) return;
  const opts = paymentOptions();
  const firstConfigured = opts.find(o => o.configured);
  if (!opts.some(o => o.key === method && o.configured) && firstConfigured) {
    method = firstConfigured.key;
  }
  if (!firstConfigured) method = null;
  payEl.innerHTML = opts.length ? opts.map(m => `
    <button class="po ${method === m.key ? "on" : ""}" type="button" role="radio" aria-checked="${method === m.key}" data-m="${esc(m.key)}" ${m.configured ? "" : 'aria-disabled="true" style="opacity:.6"'}>
      <span class="mk ${esc(m.badge)}">${esc(m.glyph)}</span>
      <span><b>${esc(m.label)}${m.configured ? "" : " · Not configured"}</b><small>${esc(m.desc)}</small></span>
      <span class="rd"></span>
    </button>`).join("") : `<p class="demo" role="status">No payment method is available right now. Please try again later.</p>`;
  const notice = $("cardNotice");
  if (notice) notice.style.display = method === "card" || method === "chapa" ? "block" : "none";
  updateCheckoutSubmitState();
}

function updateCheckoutSubmitState() {
  const payBtn = $("payOk");
  const retryBtn = $("retryQuote");
  if (retryBtn) retryBtn.style.display = checkoutQuoteStatus === "error" ? "inline-flex" : "none";
  if (!payBtn) return;
  const paymentReady = paymentOptions().some(option => option.configured);
  const quoteReady = checkoutQuoteStatus === "ready" && serverQuote !== null;
  payBtn.disabled = busy || !paymentReady || !quoteReady;
  payBtn.setAttribute("aria-disabled", String(payBtn.disabled));
  if (!paymentReady) payBtn.textContent = "Payment unavailable";
  else if (checkoutQuoteStatus === "error") payBtn.textContent = "Delivery total unavailable";
  else if (!quoteReady) payBtn.textContent = "Calculating total…";
  else payBtn.textContent = `Place order · ${money(serverQuote.total, serverQuote.currency || ET_CONFIG.currency)}`;
}

function renderCheckoutSummary() {
  const sum = $("coSum");
  if (!sum) return;
  const quoteReady = checkoutQuoteStatus === "ready" && serverQuote !== null;
  const q = quoteReady ? serverQuote : cart;
  const curCode = q.currency || cart.currency || ET_CONFIG.currency;
  const lines = Array.isArray(q.lines) && q.lines.length ? q.lines : cart.items;
  const itemCount = Number(q.item_count ?? cart.item_count ?? 0);

  sum.innerHTML = `<h3>Your order · ${itemCount} ${itemCount === 1 ? "item" : "items"}</h3>
    ${lines.map(item => {
      const img = safeUrl(item.image) || FALLBACK_IMG;
      const variant = item.variant_name ? `${esc(item.variant_name)} · ` : "";
      return `<div class="si">
        <div class="t"><img src="${esc(img)}" alt="${esc(item.product_name)}"></div>
        <div><b>${esc(item.product_name)}</b><small>${variant}Qty ${Number(item.quantity)}</small></div>
        <b>${esc(money(item.line_total, curCode))}</b>
      </div>`;
    }).join("")}
    <hr>
    <div class="tl"><span>Subtotal</span><span>${esc(money(q.subtotal, curCode))}</span></div>
    ${Number(q.discount || 0) > 0 ? `<div class="tl"><span>Discount</span><span>−${esc(money(q.discount, curCode))}</span></div>` : ""}
    <div class="tl"><span>Delivery</span><span>${quoteReady ? (Number(q.shipping || 0) > 0 ? esc(money(q.shipping, curCode)) : "Free") : checkoutQuoteStatus === "error" ? "Unavailable" : "Calculating…"}</span></div>
    ${Number(q.tax || 0) > 0 ? `<div class="tl"><span>Tax</span><span>${esc(money(q.tax, curCode))}</span></div>` : ""}
    <div class="tl g"><span>Total</span><span id="coTotal">${quoteReady ? esc(money(q.total, curCode)) : "—"}</span></div>`;

  updateCheckoutSubmitState();
}

function invalidateCheckoutQuote() {
  checkoutQuoteRequest++;
  checkoutQuoteStatus = "loading";
  serverQuote = null;
  renderCheckoutSummary();
}

async function refreshCheckoutQuote(couponCode = undefined) {
  const requestId = ++checkoutQuoteRequest;
  checkoutQuoteStatus = "loading";
  serverQuote = null;
  renderCheckoutSummary();
  const city = $("cCity") ? $("cCity").value.trim() : "";
  const coupon = couponCode === undefined
    ? ($("cCoupon") ? $("cCoupon").value.trim() : "")
    : String(couponCode || "").trim();

  try {
    const quote = await API.quoteCheckout({
      city: city || undefined,
      coupon_code: coupon || undefined,
    });
    if (requestId !== checkoutQuoteRequest) return;
    serverQuote = quote;
    checkoutQuoteStatus = "ready";
    renderCheckoutSummary();
    const errBox = $("coCouponMsg");
    if (errBox) {
      errBox.textContent = coupon ? "Coupon applied." : "";
      errBox.style.color = "var(--ok)";
    }
  } catch (err) {
    if (requestId !== checkoutQuoteRequest) return;
    serverQuote = null;
    checkoutQuoteStatus = "error";
    renderCheckoutSummary();
    const errBox = $("coCouponMsg");
    if (errBox) {
      errBox.textContent = err.message || "Could not calculate delivery and total. Please retry.";
      errBox.style.color = "#b91c1c";
    }
  }
}

async function openCheckout() {
  if (!cart.items.length) return;
  close("lBag");

  checkoutKey = uuid();
  serverQuote = null;
  checkoutQuoteStatus = "loading";
  checkoutQuoteRequest++;
  const userName = ET_CONFIG.user ? ET_CONFIG.user.name || "" : "";
  const userEmail = ET_CONFIG.user ? ET_CONFIG.user.email || "" : "";

  const co = $("co");
  if (!co) return;

  co.innerHTML = `<section class="co-main">
    <h2 id="coHeading">Checkout</h2>
    <p class="co-sub">All totals and availability are verified on the server. Delivery is calculated from your city before you pay.</p>
    <p class="co-legal">Read our <a href="/pages/terms">Terms of Service</a>, <a href="/pages/privacy">Privacy Policy</a>, <a href="/pages/shipping-returns">Shipping &amp; returns</a> and <a href="/pages/warranty">Warranty</a> before ordering.</p>
    <div id="coError" role="alert" aria-live="assertive" style="color:#b91c1c;font-size:13px;margin-bottom:10px"></div>
    <form id="coForm" aria-labelledby="coHeading" novalidate>
      <div class="fld"><label for="cName2">Full name</label><input id="cName2" name="name" value="${esc(userName)}" autocomplete="name" required maxlength="255" placeholder="Your full name"></div>
      <div class="two">
        <div class="fld"><label for="cMail">Email</label><input id="cMail" name="email" type="email" value="${esc(userEmail)}" autocomplete="email" autocorrect="off" autocapitalize="none" spellcheck="false" required maxlength="255" placeholder="name@example.com"></div>
        <div class="fld"><label for="cTel">Phone</label><input id="cTel" name="phone" type="tel" autocomplete="tel" maxlength="30" placeholder="+251 9..."></div>
      </div>
      <div class="fld"><label for="cAddr">Delivery address</label><input id="cAddr" name="address" autocomplete="street-address" required maxlength="500" placeholder="Area, street, building"></div>
      <div class="two">
        <div class="fld"><label for="cCity">City</label><input id="cCity" name="city" value="Addis Ababa" autocomplete="address-level2" maxlength="100" placeholder="Addis Ababa"></div>
        <div class="fld"><label for="cCoupon">Coupon code (optional)</label><input id="cCoupon" name="coupon_code" autocomplete="off" autocapitalize="characters" spellcheck="false" maxlength="50" placeholder="SAVE10"></div>
      </div>
      <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px">
        <button class="btn line" type="button" id="applyCoupon">Apply coupon</button>
        <button class="btn line" type="button" id="retryQuote" style="display:none">Retry total</button>
        <span id="coCouponMsg" role="status" aria-live="polite" style="font-size:12px"></span>
      </div>
      <div class="lbl" style="margin:14px 0 4px">Pay with</div>
      <div class="pay" id="pay" role="radiogroup" aria-label="Payment method"></div>
      <p class="demo" id="cardNotice" style="display:none">You will be redirected to the payment provider's secure hosted page. Your order stays pending until the server verifies payment.</p>
      <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:10px">
        <button class="btn primary" type="submit" id="payOk" aria-disabled="true" disabled style="flex:1;justify-content:center">Calculating total…</button>
        ${ET_CONFIG.sandboxUi ? `<button class="btn line" type="button" id="payNo">Test a failed payment</button>` : ""}
      </div>
    </form>
  </section>
  <aside class="sum" id="coSum"></aside>`;

  renderGatewayList();
  renderCheckoutSummary();
  open("lCheck");

  await Promise.allSettled([
    refreshCheckoutQuote(),
    API.paymentGateways().then(res => {
      if (res && Array.isArray(res.data)) {
        availableGateways = res.data;
        renderGatewayList();
      }
    }).catch(() => {}),
  ]);
}

function showCoError(msg) {
  const box = $("coError");
  if (box) box.textContent = String(msg || "");
}

function firstValidationError(err) {
  if (err && err.errors && typeof err.errors === "object") {
    const firstKey = Object.keys(err.errors)[0];
    if (firstKey && Array.isArray(err.errors[firstKey]) && err.errors[firstKey][0]) {
      return err.errors[firstKey][0];
    }
  }
  return (err && err.message) ? err.message : "Could not complete checkout.";
}

async function runPayment(simulateFailure = false) {
  if (busy) return;
  showCoError("");

  if (checkoutQuoteStatus !== "ready" || !serverQuote) {
    showCoError("Please wait for the delivery cost and total to finish calculating.");
    return;
  }

  const selectedMethod = paymentOptions().find(option => option.key === method);
  if (!selectedMethod || !selectedMethod.configured) {
    showCoError("No payment method is currently available. Please try again later.");
    return;
  }

  const name = $("cName2") ? $("cName2").value.trim() : "";
  const email = $("cMail") ? $("cMail").value.trim() : "";
  const phone = $("cTel") ? $("cTel").value.trim() : "";
  const address = $("cAddr") ? $("cAddr").value.trim() : "";
  const city = $("cCity") ? $("cCity").value.trim() : "";
  const couponCode = $("cCoupon") ? $("cCoupon").value.trim() : "";

  if (!name || !email || !address) {
    showCoError("Please enter your full name, email address, and delivery address.");
    if (!name && $("cName2")) $("cName2").focus();
    else if (!email && $("cMail")) $("cMail").focus();
    else if ($("cAddr")) $("cAddr").focus();
    return;
  }

  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
    showCoError("Please enter a valid email address.");
    if ($("cMail")) $("cMail").focus();
    return;
  }

  busy = true;
  if ($("payOk")) $("payOk").disabled = true;
  if ($("payNo")) $("payNo").disabled = true;

  close("lCheck");
  const pr = $("proc"), inn = $("procIn");
  pr.classList.add("open");
  document.body.style.overflow = "hidden";

  const steps = ["Verifying cart and stock", "Creating your order", "Initialising payment gateway"];
  inn.innerHTML = `<div class="loader"><svg viewBox="0 0 120 120"><circle class="tr" cx="60" cy="60" r="54"/><circle class="pg" id="pg" cx="60" cy="60" r="54"/></svg><div class="mid" id="pct">15%</div></div>
    <h3 id="pt">${esc(steps[0])}</h3><p id="ps">Please keep this screen open</p><div class="steps">${steps.map((_, i) => `<i class="${i === 0 ? "on" : ""}"></i>`).join("")}</div>`;

  const setProgress = (pct, idx, sub) => {
    const pg = $("pg");
    if (pg) pg.style.strokeDashoffset = String(339.3 * (1 - pct / 100));
    if ($("pct")) $("pct").textContent = `${Math.round(pct)}%`;
    if ($("pt")) $("pt").textContent = steps[idx];
    if ($("ps")) $("ps").textContent = sub;
    $$(".steps i").forEach((d, i) => d.classList.toggle("on", i <= idx));
  };

  try {
    setProgress(35, 1, "Reserving inventory on the server");
    const orderResponse = await API.placeOrder({
      name,
      email,
      phone: phone || null,
      address,
      city: city || null,
      coupon_code: couponCode || null,
    }, checkoutKey || (checkoutKey = uuid()));

    const orderData = orderResponse && orderResponse.data ? orderResponse.data : orderResponse;
    lastOrder = orderData;
    lastOrderToken = orderResponse && orderResponse.order_token ? orderResponse.order_token : null;

    setProgress(70, 2, "Connecting to payment provider");
    const paymentPayload = {
      gateway: method,
      return_url: `${location.origin}/orders/track`,
    };
    if (ET_CONFIG.sandboxUi && simulateFailure && method === "sandbox") {
      paymentPayload.simulate_failure = true;
    }

    const payResponse = await API.confirmPayment(
      orderData.id,
      paymentPayload,
      uuid(),
      lastOrderToken,
    );
    const payData = payResponse && payResponse.data ? payResponse.data : payResponse;

    await refreshCart();
    setProgress(100, 2, "Done");

    const redirectUrl = safeUrl(payData.checkout_url || "");
    if (payData.status === "pending" && redirectUrl) {
      finishPay("redirect", {
        orderNumber: orderData.order_number,
        reference: payData.reference,
        gateway: payData.gateway,
        checkoutUrl: redirectUrl,
        total: orderData.total,
        currency: orderData.currency || ET_CONFIG.currency,
      });
      return;
    }

    if (payData.status === "failed") {
      finishPay(false, {
        orderNumber: orderData.order_number,
        message: "The payment did not go through. Reserved stock was released.",
      });
    } else if (payData.status === "captured") {
      finishPay(true, {
        name,
        orderNumber: orderData.order_number,
        reference: payData.reference,
        gateway: payData.gateway,
        total: orderData.total,
        currency: orderData.currency || ET_CONFIG.currency,
      });
    } else {
      finishPay(false, {
        orderNumber: orderData.order_number,
        message: payData.message || "Your order was created and is awaiting verified payment confirmation.",
      });
    }
  } catch (err) {
    finishPay(false, {
      orderNumber: lastOrder ? lastOrder.order_number : "",
      message: firstValidationError(err),
    });
  } finally {
    busy = false;
    updateCheckoutSubmitState();
  }
}

function finishPay(state, d) {
  const inn = $("procIn");
  if (!inn) return;
  if (state === "redirect") {
    inn.innerHTML = `<div class="mark ok" style="background:#2f6bff22;color:#6a8dff;box-shadow:0 0 0 12px #2f6bff14,0 0 80px #2f6bff44">→</div>
      <h3>Continue to payment</h3>
      <p>Order ${esc(d.orderNumber)} is reserved. Your order will be marked paid only after the server verifies payment with ${esc(d.gateway)}.</p>
      <div class="rcpt">
        <div><span>Order</span><b>${esc(d.orderNumber)}</b></div>
        <div><span>Reference</span><b>${esc(d.reference)}</b></div>
        <div><span>Total</span><b>${esc(money(d.total, d.currency))}</b></div>
      </div>
      <div style="display:flex;gap:10px;flex-wrap:wrap;justify-content:center">
        <a class="btn white" href="${esc(d.checkoutUrl)}" rel="noopener">Proceed to ${esc(d.gateway)}</a>
        <a class="btn outline-w" href="/orders/track">Track order</a>
      </div>`;
    checkoutKey = null;
    return;
  }
  if (state === true) {
    const trackLink = d.orderNumber
      ? `<a class="btn outline-w" href="/orders/track">Track order</a>`
      : "";
    inn.innerHTML = `<div class="mark ok">✓</div><h3>Order confirmed</h3>
      <p>Thank you, ${esc(String(d.name || "").split(" ")[0])}. Your payment has been verified.</p>
      <div class="rcpt">
        <div><span>Order</span><b>${esc(d.orderNumber)}</b></div>
        <div><span>Reference</span><b>${esc(d.reference)}</b></div>
        <div><span>Gateway</span><b>${esc(d.gateway)}</b></div>
        <div><span>Total</span><b>${esc(money(d.total, d.currency))}</b></div>
      </div>
      <div style="display:flex;gap:10px;flex-wrap:wrap;justify-content:center">
        ${trackLink}
        <button class="btn white" type="button" id="payDone">Back to the store</button>
      </div>`;
    checkoutKey = null;
  } else {
    inn.innerHTML = `<div class="mark bad">!</div><h3>Payment not completed</h3>
      <p>${esc(d.message || "Nothing was charged.")}</p>
      ${d.orderNumber ? `<div class="rcpt"><div><span>Order</span><b>${esc(d.orderNumber)}</b></div></div>` : ""}
      <div style="display:flex;gap:10px;flex-wrap:wrap;justify-content:center">
        <button class="btn white" type="button" id="payRetry">Return to checkout</button>
        <button class="btn outline-w" type="button" id="payDone">Back to the store</button>
      </div>`;
  }
}

function endPay(reopen) {
  const pr = $("proc");
  if (pr) pr.classList.remove("open");
  document.body.style.overflow = "";
  if (reopen && cart.items.length) openCheckout();
}

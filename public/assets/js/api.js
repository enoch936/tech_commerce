const API = (() => {
  function csrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute("content") || "" : "";
  }

  async function request(path, options = {}) {
    const method = (options.method || "GET").toUpperCase();
    const headers = {
      Accept: "application/json",
      "X-Requested-With": "XMLHttpRequest",
      ...(options.body !== undefined ? { "Content-Type": "application/json" } : {}),
      ...(method !== "GET" && method !== "HEAD" && csrfToken() ? { "X-CSRF-TOKEN": csrfToken() } : {}),
      ...(options.headers || {}),
    };

    const response = await fetch(path, {
      ...options,
      method,
      credentials: "same-origin",
      headers,
      body: options.body !== undefined ? JSON.stringify(options.body) : undefined,
    });

    const contentType = response.headers.get("content-type") || "";
    const payload = contentType.includes("application/json")
      ? await response.json().catch(() => ({}))
      : {};

    if (!response.ok) {
      const error = new Error(payload.message || `Request failed (${response.status}).`);
      error.status = response.status;
      error.errors = payload.errors || {};
      error.payload = payload;
      throw error;
    }

    return payload;
  }

  function query(params = {}) {
    const qs = new URLSearchParams();
    Object.entries(params).forEach(([key, value]) => {
      if (value !== undefined && value !== null && value !== "") {
        qs.set(key, String(value));
      }
    });
    const str = qs.toString();
    return str ? `?${str}` : "";
  }

  return {
    home() {
      return request("/api/catalog/home");
    },
    products(params = {}) {
      return request(`/api/catalog/products${query(params)}`);
    },
    product(slug) {
      return request(`/api/catalog/products/${encodeURIComponent(slug)}`);
    },
    categories() {
      return request("/api/catalog/categories");
    },
    getCart() {
      return request("/api/cart");
    },
    addCartItem(payload) {
      return request("/api/cart/items", { method: "POST", body: payload });
    },
    updateCartItem(itemId, quantity) {
      return request(`/api/cart/items/${encodeURIComponent(itemId)}`, {
        method: "PATCH",
        body: { quantity },
      });
    },
    removeCartItem(itemId) {
      return request(`/api/cart/items/${encodeURIComponent(itemId)}`, {
        method: "DELETE",
      });
    },
    quoteCheckout(payload = {}) {
      return request("/api/checkout/quote", { method: "POST", body: payload });
    },
    placeOrder(payload, idempotencyKey) {
      return request("/api/checkout/order", {
        method: "POST",
        headers: idempotencyKey ? { "Idempotency-Key": idempotencyKey } : {},
        body: payload,
      });
    },
    confirmPayment(orderId, payload, idempotencyKey, orderToken) {
      const headers = {};
      if (idempotencyKey) headers["Idempotency-Key"] = idempotencyKey;
      if (orderToken) headers["X-Order-Token"] = orderToken;
      return request(`/api/payments/${encodeURIComponent(orderId)}/confirm`, {
        method: "POST",
        headers,
        body: payload,
      });
    },
    verifyPayment(orderId, payload = {}, orderToken = null) {
      const headers = {};
      if (orderToken) headers["X-Order-Token"] = orderToken;
      return request(`/api/payments/${encodeURIComponent(orderId)}/verify`, {
        method: "POST",
        headers,
        body: payload,
      });
    },
    paymentGateways() {
      return request("/api/payments/gateways");
    },
    orders(perPage = 15) {
      return request(`/api/orders${query({ per_page: perPage })}`);
    },
    order(orderId) {
      return request(`/api/orders/${encodeURIComponent(orderId)}`);
    },
    cancelOrder(orderId) {
      return request(`/api/orders/${encodeURIComponent(orderId)}/cancel`, { method: "POST" });
    },
    trackOrder(orderNumber, email) {
      return request("/api/orders/track", {
        method: "POST",
        body: { order_number: orderNumber, email },
      });
    },
    register(payload) {
      return request("/api/auth/register", { method: "POST", body: payload });
    },
    login(payload) {
      return request("/api/auth/login", { method: "POST", body: payload });
    },
    logout() {
      return request("/api/auth/logout", { method: "POST" });
    },
    me() {
      return request("/api/auth/me");
    },
  };
})();

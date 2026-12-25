(() => {
  const API_BASE = window.location.port === '5500' ? 'http://127.0.0.1:8000' : '';

  const api = async (path, options = {}) => {
    const response = await fetch(`${API_BASE}${path}`, {
      credentials: 'include',
      headers: { Accept: 'application/json', ...(options.headers || {}) },
      ...options,
    });
    const data = await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(data.message || `Request failed (${response.status})`);
    return data;
  };

  const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (character) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
  }[character]));

  const money = (value) => `${Number(value || 0).toLocaleString('en')} ETB`;

  const iconFor = (category, name) => {
    const value = `${category} ${name}`.toLowerCase();
    if (value.includes('laptop')) return 'l';
    if (value.includes('gaming') || value.includes('pc')) return 't';
    if (value.includes('monitor')) return 'm';
    if (value.includes('headset') || value.includes('audio')) return 'h';
    if (value.includes('keyboard')) return 'k';
    if (value.includes('mouse')) return 'o';
    if (value.includes('ssd') || value.includes('storage')) return 's';
    if (value.includes('shirt') || value.includes('sweatshirt')) return 'c';
    if (value.includes('sneaker')) return 'e';
    if (value.includes('bag')) return 'g';
    if (value.includes('perfume') || value.includes('cologne')) return 'f';
    if (value.includes('cream')) return 'j';
    return 'x';
  };

  const loadCatalog = async () => {
    try {
      const response = await api('/api/catalog/products?per_page=100');
      const products = Array.isArray(response.data) ? response.data : (response.data?.data || []);
      P.splice(0, P.length);
      ST.splice(0, ST.length);
      products.forEach((product, index) => {
        const category = product.category?.name || 'All';
        const type = iconFor(category, product.name);
        if (type === 'x') EM[type + index] = '📦';
        P.push({
          id: index,
          backendId: Number(product.id),
          n: product.name,
          c: category,
          p: Number(product.price),
          t: type === 'x' ? `x${index}` : type,
          s: [product.sku || '', product.short_description || '', product.category?.name || '', 'Real database inventory'],
          backend: true,
        });
        ST.push(Number(product.stock || 0));
      });
      grid();
      refreshCart();
    } catch (error) {
      toast(error.message);
    }
  };

  const refreshCart = async () => {
    try {
      const cart = await api('/api/cart');
      document.getElementById('nb').textContent = cart.item_count || 0;
    } catch (_) {}
  };

  add = async (index, color, quantity) => {
    const product = P[index];
    if (!product) return;
    try {
      await api('/api/cart/items', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ product_id: product.backendId, quantity }),
      });
      await refreshCart();
      toast('Added to bag');
    } catch (error) {
      toast(error.message);
    }
  };

  openBag = async () => {
    try {
      const cart = await api('/api/cart');
      show(`<h2>Your bag</h2>${(cart.items || []).map((item) => `
        <div class="line"><span>${escapeHtml(item.product_name)}<br><b>${money(item.line_total)}</b></span><span>${Number(item.quantity)}</span></div>`).join('') || '<p>Your bag is empty.</p>'}
        ${cart.items?.length ? `<h3>Subtotal ${money(cart.subtotal)}</h3><button class="pri" onclick="checkout()">Checkout</button>` : ''}`);
    } catch (error) {
      toast(error.message);
    }
  };

  checkout = () => {
    show(`<h2>Secure checkout</h2><form class="form" onsubmit="backendCheckout(event)">
      <input name="name" required maxlength="255" placeholder="Full name">
      <input name="email" required type="email" maxlength="255" placeholder="Email">
      <input name="phone" maxlength="30" placeholder="Phone">
      <input name="address" maxlength="500" placeholder="Address">
      <input name="city" maxlength="100" placeholder="City">
      <select name="shipping_method"><option value="standard">Standard</option><option value="express">Express</option><option value="pickup">Pickup</option></select>
      <select name="payment_method"><option value="cod">Cash on delivery</option><option value="sandbox">Sandbox</option></select>
      <button class="pri">Place order</button>
    </form>`);
  };

  window.backendCheckout = async (event) => {
    event.preventDefault();
    try {
      const values = Object.fromEntries(new FormData(event.currentTarget).entries());
      const response = await fetch(`${API_BASE}/api/checkout/order`, {
        method: 'POST',
        credentials: 'include',
        headers: {
          Accept: 'application/json',
          'Content-Type': 'application/json',
          'Idempotency-Key': crypto.randomUUID(),
        },
        body: JSON.stringify(values),
      });
      const data = await response.json().catch(() => ({}));
      if (!response.ok) throw new Error(data.message || 'Checkout failed');
      show(`<h2>Order placed</h2><p>Order ${escapeHtml(data.number || data.id)}</p>`);
      await refreshCart();
    } catch (error) {
      toast(error.message);
    }
  };

  loadCatalog();
})();

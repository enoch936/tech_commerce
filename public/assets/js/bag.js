/* ============ SERVER-BACKED BAG ============ */
function applyCart(payload) {
  const data = payload && payload.data ? payload.data : (payload || {});
  cart = {
    id: data.id ?? null,
    item_count: Number(data.item_count || 0),
    subtotal: Number(data.subtotal || 0),
    discount: Number(data.discount || 0),
    tax: Number(data.tax || 0),
    shipping: Number(data.shipping || 0),
    total: Number(data.total || 0),
    currency: String(data.currency || ET_CONFIG.currency || "ETB"),
    items: Array.isArray(data.items) ? data.items : [],
  };
  drawBag();
}

async function refreshCart() {
  cartLoading = true;
  try {
    const res = await API.getCart();
    applyCart(res);
  } catch {
    // Keep existing UI state on transient failure without wiping cart badge silently
  } finally {
    cartLoading = false;
    drawBag();
  }
}

async function addToBag(p, variantId = null, quantity = 1) {
  if (!p) return false;
  if (!p.stock) {
    toast("That item is currently sold out");
    return false;
  }

  let chosenVariantId = variantId;
  if (chosenVariantId === null && Array.isArray(p.variants) && p.variants.length > 0) {
    chosenVariantId = Number(p.variants[0].id);
  }

  try {
    const res = await API.addCartItem({
      product_id: Number(p.id),
      product_variant_id: chosenVariantId ? Number(chosenVariantId) : null,
      quantity: Math.max(1, Math.min(99, Number(quantity || 1))),
    });
    applyCart(res);
    bump();
    toast(`${p.name} added`);
    return true;
  } catch (err) {
    toast(err.message || "Could not add item to bag");
    return false;
  }
}

async function updateBagItem(itemId, nextQty) {
  if (cartLoading) return;
  cartLoading = true;
  drawBag();
  try {
    const res = nextQty < 1
      ? await API.removeCartItem(itemId)
      : await API.updateCartItem(itemId, nextQty);
    applyCart(res);
  } catch (err) {
    toast(err.message || "Could not update bag");
  } finally {
    cartLoading = false;
    drawBag();
  }
}

async function removeBagItem(itemId) {
  if (cartLoading) return;
  cartLoading = true;
  drawBag();
  try {
    const res = await API.removeCartItem(itemId);
    applyCart(res);
  } catch (err) {
    toast(err.message || "Could not remove item");
  } finally {
    cartLoading = false;
    drawBag();
  }
}

function bump() {
  const n = $("bagN");
  if (!n) return;
  n.classList.add("bump");
  setTimeout(() => n.classList.remove("bump"), 260);
}

function drawBag() {
  const countEl = $("bagN");
  const rowsEl = $("bagRows");
  const footEl = $("bagFoot");
  const mobileCount = $("mobileBagN");
  const bottomCount = $("bottomBagN");
  if (mobileCount) mobileCount.textContent = String(cart.item_count);
  if (bottomCount) bottomCount.textContent = String(cart.item_count);
  if (!countEl || !rowsEl || !footEl) return;

  countEl.textContent = String(cart.item_count);

  if (!cart.items.length) {
    rowsEl.innerHTML = `<div class="empty">Your bag is empty.<br>Add something you like.</div>`;
    footEl.innerHTML = "";
    return;
  }

  rowsEl.innerHTML = cart.items.map(item => {
    const itemId = Number(item.id);
    const qty = Number(item.quantity || 1);
    const img = safeUrl(item.image) || FALLBACK_IMG;
    const variantLabel = item.variant_name ? `${esc(item.variant_name)} · ` : "";
    const disabled = cartLoading ? "disabled" : "";
    return `<div class="row">
      <div class="t"><img src="${esc(img)}" alt="${esc(item.product_name)}"></div>
      <div>
        <b>${esc(item.product_name)}</b>
        <small>${variantLabel}${esc(money(item.unit_price, cart.currency))}</small>
        <div class="qty">
          <button type="button" data-q="${itemId}:${qty - 1}" ${disabled} aria-label="Fewer ${esc(item.product_name)}">−</button>
          <span>${qty}</span>
          <button type="button" data-q="${itemId}:${qty + 1}" ${disabled} aria-label="More ${esc(item.product_name)}">+</button>
        </div>
      </div>
      <button class="rm" type="button" data-rm="${itemId}" ${disabled}>Remove</button>
    </div>`;
  }).join("");

  const taxRow = cart.tax > 0
    ? `<div class="tl"><span>Tax</span><span>${esc(money(cart.tax, cart.currency))}</span></div>`
    : "";

  footEl.innerHTML = `
    <div class="tl"><span>Subtotal</span><span>${esc(money(cart.subtotal, cart.currency))}</span></div>
    ${taxRow}
    <div class="tl"><span>Delivery</span><span>Calculated at checkout</span></div>
    <div class="tl g"><span>Estimated total</span><span>${esc(money(cart.total, cart.currency))}</span></div>
    <button class="btn primary wide" type="button" id="goCheck" ${cartLoading ? "disabled" : ""}>Checkout</button>`;
}

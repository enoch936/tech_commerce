/* ============ product page: gallery, colour images, quantity, add to bag ============ */
(function () {
  const root = document.getElementById("pd");
  if (!root) return;

  let data = {};
  try {
    data = JSON.parse(document.getElementById("pdData")?.textContent || "{}");
  } catch {
    data = {};
  }
  const images = Array.isArray(data.images) && data.images.length
    ? data.images
    : [{ url: "/assets/img/product-placeholder.svg", alt: data.name || "", colour: "" }];
  const colours = Array.isArray(data.colours) ? data.colours : [];
  const currency = data.currency || (typeof ET_CONFIG !== "undefined" && ET_CONFIG.currency) || "ETB";

  let activeImage = 0;
  let selectedColour = colours[0] ? colours[0].name : "";
  let adding = false;

  const byId = id => document.getElementById(id);
  const fmt = value => (typeof money === "function" ? money(value, currency) : `${currency} ${value}`);

  function coloursByName() {
    const map = new Map();
    colours.forEach(colour => map.set(String(colour.name || "").toLowerCase(), colour));
    return map;
  }

  /* ---------- gallery ---------- */
  function paintGallery() {
    const main = byId("pdImg");
    activeImage = Math.max(0, Math.min(activeImage, images.length - 1));
    const image = images[activeImage];
    if (main) {
      main.src = typeof safeUrl === "function" ? (safeUrl(image.url) || image.url) : image.url;
      main.alt = image.alt || data.name || "";
    }
    document.querySelectorAll("#pdThumbs .pp-thumb").forEach((thumb, index) => {
      const on = index === activeImage;
      thumb.classList.toggle("on", on);
      thumb.setAttribute("aria-current", on ? "true" : "false");
    });
  }

  function stepImage(direction) {
    if (images.length < 2) return;
    activeImage = (activeImage + direction + images.length) % images.length;
    paintGallery();
  }

  function bindGallery() {
    document.querySelectorAll("#pdThumbs .pp-thumb").forEach(thumb => {
      thumb.addEventListener("click", () => {
        activeImage = Number(thumb.dataset.index) || 0;
        paintGallery();
        const image = images[activeImage];
        if (image && image.colour) {
          const match = coloursByName().get(String(image.colour).toLowerCase());
          if (match) selectColour(match.name, false);
        }
      });
    });
    document.querySelectorAll(".pd-nav-prev").forEach(btn => btn.addEventListener("click", () => stepImage(-1)));
    document.querySelectorAll(".pd-nav-next").forEach(btn => btn.addEventListener("click", () => stepImage(1)));

    const gallery = byId("pdGallery");
    if (gallery) {
      gallery.addEventListener("keydown", event => {
        if (event.key === "ArrowLeft") { event.preventDefault(); stepImage(-1); }
        if (event.key === "ArrowRight") { event.preventDefault(); stepImage(1); }
      });
      let touchX = null;
      gallery.addEventListener("touchstart", event => {
        touchX = event.touches && event.touches[0] ? event.touches[0].clientX : null;
      }, { passive: true });
      gallery.addEventListener("touchend", event => {
        if (touchX === null) return;
        const endX = event.changedTouches && event.changedTouches[0] ? event.changedTouches[0].clientX : touchX;
        const delta = endX - touchX;
        touchX = null;
        if (Math.abs(delta) > 40) stepImage(delta < 0 ? 1 : -1);
      }, { passive: true });
    }
    paintGallery();
  }

  /* ---------- colour, price, stock ---------- */
  function currentColour() {
    return coloursByName().get(String(selectedColour || "").toLowerCase()) || null;
  }

  function paintPrice(colour) {
    const price = colour ? Number(colour.price) : Number(data.price);
    const compare = colour && colour.compare !== null && colour.compare !== undefined ? Number(colour.compare) : Number(data.compare);
    const hasCompare = Number.isFinite(compare) && compare > price;
    const priceEl = byId("pdPrice");
    const oldEl = byId("pdOld");
    const offEl = byId("pdOff");
    if (priceEl) priceEl.textContent = fmt(price);
    if (oldEl) {
      oldEl.textContent = hasCompare ? fmt(compare) : "";
      oldEl.hidden = !hasCompare;
    }
    if (offEl) {
      const pct = hasCompare ? Math.round(((compare - price) / compare) * 100) : 0;
      offEl.textContent = pct > 0 ? `-${pct}%` : "";
      offEl.hidden = !(pct > 0);
    }
  }

  function paintStock(colour) {
    const inStock = colour ? Boolean(colour.in_stock) : Boolean(data.inStock);
    const stockEl = byId("pdStock");
    const textEl = byId("pdStockText");
    if (stockEl) {
      stockEl.classList.toggle("in", inStock);
      stockEl.classList.toggle("out", !inStock);
    }
    if (textEl) textEl.textContent = inStock ? "In stock" : "Out of stock";
    ["pdAdd", "pdBuy"].forEach(id => {
      const button = byId(id);
      if (button) button.disabled = !inStock || adding;
    });
  }

  function selectColour(name, syncImage = true) {
    const match = coloursByName().get(String(name || "").toLowerCase());
    if (!match) return;
    selectedColour = match.name;
    document.querySelectorAll("#pdColors .dot").forEach(button => {
      const on = String(button.dataset.colour || "").toLowerCase() === selectedColour.toLowerCase();
      button.classList.toggle("on", on);
      button.setAttribute("aria-pressed", on ? "true" : "false");
    });
    const nameEl = byId("pdColourName");
    if (nameEl) nameEl.textContent = match.name;
    paintPrice(match);
    paintStock(match);
    if (syncImage) {
      const wanted = match.name.toLowerCase();
      const index = images.findIndex(image => String(image.colour || "").toLowerCase() === wanted);
      if (index >= 0) {
        activeImage = index;
        paintGallery();
      }
    }
  }

  function bindColours() {
    document.querySelectorAll("#pdColors .dot").forEach(button => {
      button.addEventListener("click", () => selectColour(button.dataset.colour || ""));
    });
    if (colours.length) selectColour(colours[0].name, false);
  }

  /* ---------- quantity ---------- */
  function maxQuantity() {
    const colour = currentColour();
    const available = colour ? (colour.in_stock ? (Number(data.stock) || 99) : 0) : (Number(data.stock) || 0);
    return Math.min(99, Math.max(1, available || 1));
  }

  function quantity() {
    const input = byId("pdQty");
    const value = Math.round(Number(input ? input.value : 1));
    return Math.min(maxQuantity(), Math.max(1, Number.isFinite(value) ? value : 1));
  }

  function setQuantity(value) {
    const input = byId("pdQty");
    if (!input) return;
    input.max = String(maxQuantity());
    input.value = String(Math.min(maxQuantity(), Math.max(1, value)));
  }

  function bindQuantity() {
    byId("pdMinus")?.addEventListener("click", () => setQuantity(quantity() - 1));
    byId("pdPlus")?.addEventListener("click", () => setQuantity(quantity() + 1));
    byId("pdQty")?.addEventListener("change", () => setQuantity(quantity()));
  }

  /* ---------- add to bag ---------- */
  function bagProduct() {
    const variants = colours
      .filter(colour => colour.variantId)
      .map(colour => ({
        id: Number(colour.variantId),
        name: colour.name,
        price: Number(colour.price),
        compare_at_price: colour.compare !== null && colour.compare !== undefined ? Number(colour.compare) : null,
        stock: colour.in_stock ? 1 : 0,
      }));
    return {
      id: Number(data.id),
      name: String(data.name || ""),
      slug: String(data.slug || ""),
      price: Number(data.price) || 0,
      stock: Boolean(currentColour() ? currentColour().in_stock : data.inStock),
      stockCount: Number(data.stock) || 0,
      variants,
    };
  }

  function setMessage(text, kind = "") {
    const box = byId("pdMsg");
    if (!box) return;
    box.textContent = text || "";
    box.classList.toggle("ok", kind === "ok");
    box.classList.toggle("err", kind === "err");
  }

  async function submitToBag(openBagAfter) {
    if (adding) return;
    const product = bagProduct();
    if (!product.stock) {
      setMessage("This option is currently out of stock.", "err");
      return;
    }
    if (typeof addToBag !== "function") return;
    const colour = currentColour();
    const variantId = colour && colour.variantId ? Number(colour.variantId) : null;

    adding = true;
    ["pdAdd", "pdBuy"].forEach(id => { const button = byId(id); if (button) button.disabled = true; });
    setMessage("Adding to bag…");

    const result = await addToBag(product, variantId, quantity());
    adding = false;
    paintStock(currentColour());

    if (result === false) {
      setMessage("Could not add this item to your bag. Please try again.", "err");
      return;
    }
    setMessage(`${product.name} added to your bag.`, "ok");
    if (openBagAfter) {
      if (typeof open === "function") open("lBag");
      if (typeof refreshCart === "function") refreshCart();
    }
  }

  document.addEventListener("DOMContentLoaded", () => {
    bindGallery();
    bindColours();
    bindQuantity();
    setQuantity(1);
    byId("pdAdd")?.addEventListener("click", () => submitToBag(true));
    byId("pdBuy")?.addEventListener("click", () => submitToBag(true));
    if (typeof syncFavButtons === "function") syncFavButtons();
    if (typeof refreshCart === "function") refreshCart();
  });
})();

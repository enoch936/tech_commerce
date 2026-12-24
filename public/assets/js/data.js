let P = [];
let ALL_P = [];
let FLEET = [];
let CATS = ["All"];
let CAT_COUNTS = {};

const FALLBACK_IMG = "/assets/img/product-placeholder.svg";

function mapProduct(raw) {
  const imageUrl = safeUrl(
    raw.primary_image_url
    || (Array.isArray(raw.images) && raw.images[0] ? raw.images[0].url : "")
    || raw.image_url
    || ""
  ) || FALLBACK_IMG;

  const categoryName = typeof raw.category === "string"
    ? raw.category
    : (raw.category && raw.category.name ? raw.category.name : "Uncategorized");

  return {
    id: Number(raw.id),
    slug: String(raw.slug || ""),
    name: String(raw.name || ""),
    cat: String(categoryName),
    brandId: Number(raw.brand?.id || raw.brand_id || 0),
    brandName: String(raw.brand?.name || ""),
    price: Number(raw.price || 0),
    old: raw.compare_at_price !== null && raw.compare_at_price !== undefined && raw.compare_at_price !== ""
      ? Number(raw.compare_at_price)
      : null,
    currency: String(raw.currency || ET_CONFIG.currency || "ETB"),
    rating: Number(raw.rating || 0),
    reviews: Number(raw.reviews_count || 0),
    badge: String(raw.badge || ""),
    stock: raw.is_in_stock !== undefined ? Boolean(raw.is_in_stock) : Number(raw.stock || 0) > 0,
    stockCount: Number(raw.stock || 0),
    img: imageUrl,
    desc: String(raw.short_description || raw.description || ""),
    images: Array.isArray(raw.images) ? raw.images : [],
    options: Array.isArray(raw.options) ? raw.options : [],
    variants: Array.isArray(raw.variants) ? raw.variants : [],
    attributes: Array.isArray(raw.attributes) ? raw.attributes : [],
    reviewsList: Array.isArray(raw.reviews) ? raw.reviews : [],
  };
}

function hydrateHomeData(payload) {
  const data = payload && payload.data ? payload.data : (payload || {});
  if (typeof data.currency === "string" && data.currency) {
    ET_CONFIG.currency = data.currency;
    cart.currency = data.currency;
  }
  if (typeof data.sandbox_ui === "boolean") {
    ET_CONFIG.sandboxUi = data.sandbox_ui;
  }
  if (Array.isArray(data.products)) {
    ALL_P = data.products.map(mapProduct);
    P = ALL_P.slice();
    CAT_COUNTS = {};
    ALL_P.forEach(p => {
      CAT_COUNTS[p.cat] = (CAT_COUNTS[p.cat] || 0) + 1;
    });
  }
  if (Array.isArray(data.categories)) {
    const names = data.categories.map(c => typeof c === "string" ? c : c.name).filter(Boolean);
    CATS = ["All", ...new Set(names.filter(n => n !== "All"))];
  }
  if (Array.isArray(data.fleet)) {
    FLEET = data.fleet;
  }
}

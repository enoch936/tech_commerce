let cat = "All";
let cur = null;
let selVariantId = null;
let selColor = null;
let selEd = "Standard";
let method = ET_CONFIG.sandboxUi ? "sandbox" : "telebirr";
let busy = false;
let cartLoading = false;
let shopLoading = false;
let shopError = "";
let checkoutKey = null;
let lastOrder = null;
let lastOrderToken = null;
let serverQuote = null;
let cart = {
  id: null,
  item_count: 0,
  subtotal: 0,
  discount: 0,
  tax: 0,
  shipping: 0,
  total: 0,
  currency: ET_CONFIG.currency || "ETB",
  items: [],
};
const COLORS = [["Graphite", "#2a2a2f"], ["Silver", "#c9cbd2"], ["White", "#f1f1f3"], ["Blue", "#3b6df0"]];

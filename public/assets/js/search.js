/* ============ header search: live suggestions, recents, empty state ============ */
(function () {
  const RECENT_KEY = "et_recent_searches";
  const MAX_RECENT = 5;
  let indexPromise = null;

  function ensureSearchIndex() {
    if (typeof ALL_P !== "undefined" && ALL_P.length > 0) return Promise.resolve();
    if (typeof API === "undefined" || typeof mapProduct !== "function") return Promise.resolve();
    if (!indexPromise) {
      indexPromise = API.products({ per_page: 100 }).then(res => {
        const rows = Array.isArray(res.data) ? res.data : [];
        const mapped = rows.map(mapProduct).filter(p => p && p.id);
        if (typeof ALL_P !== "undefined" && ALL_P.length === 0) ALL_P = mapped.slice();
        if (typeof P !== "undefined" && P.length === 0) P = mapped.slice();
        if (typeof CATS !== "undefined" && CATS.length <= 1) {
          CATS = ["All", ...new Set(mapped.map(p => p.cat).filter(Boolean))];
        }
        if (typeof CAT_COUNTS !== "undefined") {
          CAT_COUNTS = {};
          mapped.forEach(p => { CAT_COUNTS[p.cat] = (CAT_COUNTS[p.cat] || 0) + 1; });
        }
      }).catch(() => {});
    }
    return indexPromise;
  }

  function recentSearches() {
    try {
      const parsed = JSON.parse(localStorage.getItem(RECENT_KEY) || "[]");
      return Array.isArray(parsed) ? parsed.filter(v => typeof v === "string" && v.trim()).slice(0, MAX_RECENT) : [];
    } catch {
      return [];
    }
  }

  function rememberSearch(query) {
    const q = String(query || "").trim();
    if (!q) return;
    const next = [q, ...recentSearches().filter(item => item.toLowerCase() !== q.toLowerCase())].slice(0, MAX_RECENT);
    try { localStorage.setItem(RECENT_KEY, JSON.stringify(next)); } catch {}
  }

  function indexProducts() {
    return (Array.isArray(ALL_P) ? ALL_P : []).filter(p => p && p.name);
  }

  function buildSuggestions(query) {
    const q = String(query || "").trim().toLowerCase();
    const products = indexProducts();
    const categories = (Array.isArray(CATS) ? CATS : []).filter(c => c && c !== "All");
    const brands = [...new Set(products.map(p => p.brandName).filter(Boolean))];

    if (!q) {
      return {
        recent: recentSearches(),
        categories: categories.slice(0, 8),
        products: products.slice(0, 4).map(p => ({ label: p.name, sub: p.cat, slug: p.slug })),
        brands: [],
        empty: false,
      };
    }

    const matchProducts = products.filter(p =>
      p.name.toLowerCase().includes(q) || p.cat.toLowerCase().includes(q) || String(p.brandName || "").toLowerCase().includes(q)
    ).slice(0, 6).map(p => ({ label: p.name, sub: `${p.cat}${p.brandName ? " · " + p.brandName : ""}`, slug: p.slug }));

    const matchCategories = categories.filter(c => c.toLowerCase().includes(q)).slice(0, 4);
    const matchBrands = brands.filter(b => b.toLowerCase().includes(q)).slice(0, 4);
    const empty = matchProducts.length === 0 && matchCategories.length === 0 && matchBrands.length === 0;

    return { recent: [], categories: matchCategories, products: matchProducts, brands: matchBrands, empty };
  }

  function renderSuggestions(box, query, input) {
    if (!box) return;
    const data = buildSuggestions(query);
    const parts = [];

    if (data.recent.length) {
      parts.push(`<div class="ss-group">Recent searches</div>`);
      data.recent.forEach(term => {
        parts.push(`<button class="ss-item" type="button" role="option" data-ss-search="${esc(term)}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
          <span>${esc(term)}</span></button>`);
      });
    }

    if (data.categories.length) {
      parts.push(`<div class="ss-group">Categories</div>`);
      data.categories.forEach(category => {
        parts.push(`<button class="ss-item" type="button" role="option" data-ss-category="${esc(category)}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
          <span>${esc(category)}</span></button>`);
      });
    }

    if (data.brands.length) {
      parts.push(`<div class="ss-group">Brands</div>`);
      data.brands.forEach(brand => {
        parts.push(`<button class="ss-item" type="button" role="option" data-ss-brand="${esc(brand)}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 13 13 20l-9-9V4h7l9 9Z"/><circle cx="7.5" cy="7.5" r="1.5"/></svg>
          <span>${esc(brand)}</span></button>`);
      });
    }

    if (data.products.length) {
      parts.push(`<div class="ss-group">${query.trim() ? "Products" : "Popular products"}</div>`);
      data.products.forEach(product => {
        const href = product.slug ? `/products/${encodeURIComponent(product.slug)}` : "/#shop";
        parts.push(`<a class="ss-item" role="option" href="${href}" data-ss-product="${esc(product.label)}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8h12l1 12H5L6 8Z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/></svg>
          <span>${esc(product.label)}<small>${esc(product.sub || "")}</small></span></a>`);
      });
    }

    if (data.empty) {
      parts.push(`<div class="ss-empty">No matches${query.trim() ? ` for “${esc(query.trim())}”` : ""}.<br><button type="button" data-ss-clear>Clear search</button></div>`);
    }

    box.innerHTML = parts.join("");
    box.hidden = parts.length === 0;
    if (input) input.setAttribute("aria-expanded", String(parts.length > 0));
  }

  function closeBox(box, input) {
    if (box) box.hidden = true;
    if (input) input.setAttribute("aria-expanded", "false");
  }

  function applySearch(query) {
    const q = String(query || "").trim();
    rememberSearch(q);
    const shopInput = document.getElementById("q");
    if (shopInput && typeof fetchProducts === "function") {
      shopInput.value = q;
      if (typeof cat !== "undefined" && typeof renderCats === "function") {
        cat = "All";
        renderCats();
      }
      if (typeof syncFiltersToUrl === "function") syncFiltersToUrl();
      const shopEl = document.getElementById("shop");
      if (shopEl) shopEl.scrollIntoView({ behavior: REDUCE ? "auto" : "smooth" });
      fetchProducts();
      document.body.classList.remove("search-sheet-open");
      const sheet = document.getElementById("searchSheet");
      if (sheet) sheet.hidden = true;
      return true;
    }
    return false;
  }

  function applyCategory(category) {
    rememberSearch(category);
    const shopInput = document.getElementById("q");
    if (shopInput && typeof setCat === "function") {
      shopInput.value = "";
      if (typeof cat !== "undefined") cat = category;
      setCat(category);
      const sheet = document.getElementById("searchSheet");
      if (sheet) sheet.hidden = true;
      document.body.classList.remove("search-sheet-open");
      return;
    }
    window.location.href = `/?category=${encodeURIComponent(category)}#shop`;
  }

  function applyBrand(brandName) {
    rememberSearch(brandName);
    const select = document.getElementById("fBrand");
    const shopInput = document.getElementById("q");
    if (select && shopInput && typeof fetchProducts === "function") {
      const option = [...select.options].find(o => o.textContent.trim().toLowerCase() === brandName.toLowerCase());
      if (option) {
        select.value = option.value;
        shopInput.value = "";
        if (typeof cat !== "undefined") cat = "All";
        if (typeof renderCats === "function") renderCats();
        if (typeof renderActiveFilters === "function") renderActiveFilters();
        if (typeof syncFiltersToUrl === "function") syncFiltersToUrl();
        fetchProducts();
        const shopEl = document.getElementById("shop");
        if (shopEl) shopEl.scrollIntoView({ behavior: REDUCE ? "auto" : "smooth" });
        const sheet = document.getElementById("searchSheet");
        if (sheet) sheet.hidden = true;
        document.body.classList.remove("search-sheet-open");
        return;
      }
    }
    window.location.href = `/?search=${encodeURIComponent(brandName)}#shop`;
  }

  function bindSearchForm(form, input, box) {
    if (!form || !input || !box) return;

    const refresh = () => {
      renderSuggestions(box, input.value, input);
      ensureSearchIndex().then(() => {
        if (document.activeElement === input) renderSuggestions(box, input.value, input);
      });
    };
    input.addEventListener("input", refresh);
    input.addEventListener("focus", refresh);

    form.addEventListener("submit", event => {
      event.preventDefault();
      const query = input.value.trim();
      closeBox(box, input);
      if (!query) {
        input.focus();
        return;
      }
      if (!applySearch(query)) {
        window.location.href = `/?search=${encodeURIComponent(query)}`;
      }
    });

    document.addEventListener("click", event => {
      if (!form.contains(event.target) && !box.contains(event.target)) closeBox(box, input);
    });

    document.addEventListener("keydown", event => {
      if (event.key === "Escape") closeBox(box, input);
    });
  }

  function handleSuggestionClick(event) {
    const button = event.target.closest("[data-ss-search],[data-ss-category],[data-ss-brand],[data-ss-clear],[data-ss-product]");
    if (!button) return;
    if (button.dataset.ssProduct) {
      rememberSearch(button.dataset.ssProduct);
      return;
    }
    event.preventDefault();
    if (button.hasAttribute("data-ss-clear")) {
      const input = button.closest(".search-suggest")?.previousElementSibling?.querySelector?.("input")
        || button.closest(".search-sheet-in")?.querySelector("input")
        || button.closest("form")?.querySelector("input");
      if (input) {
        input.value = "";
        input.focus();
        const box = button.closest(".search-suggest");
        renderSuggestions(box, "", input);
      }
      return;
    }
    const search = button.dataset.ssSearch;
    const category = button.dataset.ssCategory;
    const brand = button.dataset.ssBrand;
    const sheet = document.getElementById("searchSheet");
    if (sheet) sheet.hidden = true;
    document.body.classList.remove("search-sheet-open");
    if (search) { if (!applySearch(search)) window.location.href = `/?search=${encodeURIComponent(search)}`; }
    else if (category) applyCategory(category);
    else if (brand) applyBrand(brand);
  }

  function openSearchSheet() {
    const sheet = document.getElementById("searchSheet");
    const input = document.getElementById("sheetQ");
    const box = document.getElementById("sheetSuggest");
    if (!sheet || !input) return;
    sheet.hidden = false;
    document.body.classList.add("search-sheet-open");
    renderSuggestions(box, input.value, input);
    ensureSearchIndex().then(() => renderSuggestions(box, input.value, input));
    input.focus();
  }

  function closeSearchSheet() {
    const sheet = document.getElementById("searchSheet");
    if (sheet) sheet.hidden = true;
    document.body.classList.remove("search-sheet-open");
  }

  document.addEventListener("DOMContentLoaded", () => {
    bindSearchForm(document.getElementById("headerSearchForm"), document.getElementById("headerQ"), document.getElementById("headerSuggest"));
    bindSearchForm(document.getElementById("sheetSearchForm"), document.getElementById("sheetQ"), document.getElementById("sheetSuggest"));
    document.addEventListener("click", handleSuggestionClick);
    document.getElementById("mobileSearchBtn")?.addEventListener("click", openSearchSheet);
    document.getElementById("closeSearchSheet")?.addEventListener("click", closeSearchSheet);
    document.addEventListener("keydown", event => {
      if (event.key === "Escape") closeSearchSheet();
    });
  });
})();

(() => {
  const $ = (id) => document.getElementById(id);
  const qs = (s, el=document) => el.querySelector(s);
  const qsa = (s, el=document) => [...el.querySelectorAll(s)];
  const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';
  const money = (n) => Number(n||0).toLocaleString('en') + ' ETB';
  const esc = (s='') => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const imgUrl = (url, w) => {
    if (!url) return '';
    const s = String(url);
    if (!s.includes('res.cloudinary.com/') || !s.includes('/upload/')) return s;
    // Avoid inserting transforms twice into an already optimized URL.
    if (/\/upload\/[^/]*(?:f_auto|q_auto|dpr_auto|c_limit|w_)/.test(s)) return s;
    const t = ['f_auto','q_auto','dpr_auto'];
    if (w) t.push('c_limit','w_'+w);
    return s.replace('/upload/', '/upload/' + t.join(',') + '/');
  };
  const toast = (msg) => { const t=$('toast'); if(!t) return; const host=$('d')?.open?$('d'):document.body; host.append(t); t.textContent=msg; t.style.display='block'; clearTimeout(window.__tm); window.__tm=setTimeout(()=>t.style.display='none',1800); };
  const api = async (url, opts={}) => {
    const res = await fetch(url, {credentials:'same-origin', headers:{'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':csrf(), ...(opts.headers||{})}, ...opts});
    const json = await res.json().catch(()=> ({}));
    if (!res.ok) throw Object.assign(new Error(json.message || 'Request failed'), {status:res.status,data:json});
    return json;
  };

  let boot = {};
  try { boot = JSON.parse($('storefront-bootstrap')?.textContent || '{}'); } catch {}
  const config = boot.config || {};
  const products = [];
  const byId = new Map();
  let wishlist = new Set();
  let recent = [];
  let bag = {items:[], item_count:0, subtotal:0, total:0, shipping:0, tax:0, discount:0, currency:'ETB'};
  let cat = 'All';
  let compareIds = [];
  let activeDetail = null;

  function normalizeProduct(p){
    // bootstrap API shape
    if (p.n) {
      return {
        id:Number(p.id), name:p.n, slug:p.slug, category:p.c||'', price:Number(p.p||0), old:p.old!=null?Number(p.old):null,
        specs:Array.isArray(p.s)?p.s:[], stock:Number(p.stock||0), best:!!p.best, pair:p.pair?Number(p.pair):null,
        image:p.img||'/assets/img/product-placeholder.svg', images:(p.images||[]).map(i=>({url:i.url,alt:i.alt||p.n,colourId:i.colour,colourName:null})),
        colours:(p.colours||[]).map(c=>({id:Number(c.id),name:c.name,hex:c.hex||'#4b4f58'})),
        variants:(p.variants||[]).map(v=>({id:Number(v.id),name:v.name,price:Number(v.price),compare:v.compare!=null?Number(v.compare):null,stock:Number(v.stock||0),colourId:v.colour_option_value_id?Number(v.colour_option_value_id):null})),
        taxonomy:Array.isArray(p.taxonomy)?p.taxonomy:[], type:p.type||''
      };
    }
    return p;
  }

  function hydrateFromBootstrap(data){
    const src = data.products || [];
    products.splice(0, products.length, ...src.map(normalizeProduct));
    byId.clear();
    products.forEach(p => {
      // map image colour ids to names
      p.images.forEach(img => { const c=p.colours.find(x=>x.id===img.colourId); img.colourName=c?c.name:''; });
      byId.set(p.id, p);
    });
    wishlist = new Set((data.wishlist||[]).map(Number));
    recent = (data.recent||[]).map(Number);
  }

  function icon(name){
    const icons = (config.icons || {});
    const d = icons[name] || icons.All || 'M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z';
    return `<svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="${esc(d)}"/></svg>`;
  }

  function pathFor(p){
    return [p.category, ...(p.taxonomy||[]), p.type].filter(Boolean);
  }

  function buildTree(){
    const cats = $('cats'); if(!cats) return;
    const groups = config.groups || {};
    const types = config.types || {};
    let html = `<button data-action="set-category" data-category="All" class="${cat==='All'?'on':''}">${icon('All')}All products</button>`;
    for (const [group, meta] of Object.entries(groups)) {
      const items = meta.items || meta || [];
      html += `<details open><summary>${icon(group)}${esc(group)}</summary><button data-action="set-category" data-category="${esc(group)}" style="padding-left:22px">All in this group</button>`;
      for (const c of items) {
        const childTypes = [...new Set(products.filter(p=>p.category===c).map(p=>p.type).filter(Boolean))];
        html += `<details><summary>${icon(c)}${esc(c)}</summary><button data-action="set-category" data-category="${esc(c)}" style="padding-left:22px">All ${esc(String(c).toLowerCase())}</button>`;
        childTypes.forEach(t => { html += `<button data-action="set-category" data-category="${esc(t)}" style="padding-left:22px">${esc(t)}</button>`; });
        html += `</details>`;
      }
      html += `</details>`;
    }
    cats.innerHTML = html;
    syncCatButtons();
  }

  function syncCatButtons(){
    qsa('[data-action="set-category"]').forEach(btn => {
      const on = btn.dataset.category === cat;
      btn.classList.toggle('on', on);
      if (btn.closest('#cr')) btn.setAttribute('aria-pressed', on ? 'true':'false');
    });
  }

  function matches(p){
    const q = ($('q')?.value || '').toLowerCase().trim();
    const max = Number($('max')?.value || 999999999);
    const brandId = $('fBrand')?.value || '';
    const saleOnly = !!$('fSale')?.checked;
    const minDisc = Number($('minDiscount')?.value || 0);
    const inPath = cat === 'All' || p.category === cat || (p.taxonomy||[]).includes(cat) || p.type === cat || (config.groups?.[cat]?.items||[]).includes(p.category);
    if (!inPath) return false;
    if (p.price > max) return false;
    if (q && !(p.name+' '+p.category+' '+p.type+' '+(p.specs||[]).join(' ')).toLowerCase().includes(q)) return false;
    const disc = p.old && p.old > p.price ? ((p.old-p.price)/p.old)*100 : 0;
    if (saleOnly && !(p.old && p.old > p.price)) return false;
    if (minDisc > 0 && disc < minDisc) return false;
    // brand filter only applies if data has brand; bootstrap doesn't include brand id, so ignore gracefully
    return true;
  }

  function currentList(){
    let a = products.filter(matches);
    const o = $('sort')?.value || '';
    if (o==='n') a.sort((x,y)=>x.name.localeCompare(y.name));
    else if (o==='d') a.sort((x,y)=>((y.old&&y.old>y.price?(y.old-y.price)/y.old:0) - (x.old&&x.old>x.price?(x.old-x.price)/x.old:0)));
    else if (o) a.sort((x,y)=>(x.price-y.price)*Number(o));
    return a;
  }

  function card(p){
    const low = p.stock <= 3 && p.stock > 0;
    const fav = wishlist.has(p.id);
    const tag = p.old && p.old > p.price ? `<span class="tag">Save ${money(p.old-p.price)}</span><s class="m">${money(p.old)}</s>` : (p.best ? `<span class="tag">Best seller</span>` : '');
    return `<article class="card ${(low||fav)?'hot':''}" data-product-id="${p.id}"><div class="pic" data-action="detail" data-id="${p.id}"><img src="${esc(imgUrl(p.image, 480))}" alt="${esc(p.name)}" loading="lazy" decoding="async" fetchpriority="low" width="700" height="525"></div><div class="info"><span class="m">${esc(p.category)}</span>${low?`<b>Only ${p.stock} left</b>`:''}${fav?'<b>♥ Your favourite</b>':''}${tag}<b>${esc(p.name)}</b><span class="m">${esc((p.specs||[]).slice(0,3).join(', '))}</span><b>${money(p.price)}</b><span class="m">${p.stock} in stock</span><progress max="20" value="${p.stock}" aria-label="Stock level"></progress><div class="row"><button class="heart ${fav?'on':''}" aria-label="Save" data-action="like" data-id="${p.id}">♥</button><button data-action="detail" data-id="${p.id}">Details</button><button aria-label="Compare" data-action="compare" data-id="${p.id}">⇄</button><button class="pri" aria-label="Add to bag" data-action="add" data-id="${p.id}">+</button></div></div></article>`;
  }

  function renderGrid(){
    const list = currentList();
    const grid = $('grid'); if(grid) grid.innerHTML = list.map(card).join('') || '<p>No products match. Press Clear all.</p>';
    const mv = $('mv'); if(mv) mv.textContent = money(Number($('max')?.value||0));
    const af = $('activeFilters');
    if (af) {
      const chips = [];
      if (cat !== 'All') chips.push(`Category: ${esc(cat)}`);
      if ($('q')?.value) chips.push(`Search: ${esc($('q').value)}`);
      if ($('fSale')?.checked) chips.push('On sale');
      const md = Number($('minDiscount')?.value||0); if(md>0) chips.push(`Discount ${md}%+`);
      af.innerHTML = chips.length ? chips.map(c=>`<span>${c}</span>`).join('') + ' <button data-action="clear-filters">Clear all</button>' : '';
    }
    renderFx(list.length);
    syncCatButtons();
  }

  function renderFx(n){
    const fx = $('fx'); if(!fx) return;
    const groups = config.groups || {};
    const g = Object.keys(groups).find(g=>g===cat) || (products.find(p=>pathFor(p).includes(cat)) ? (products.map(pathFor).find(a=>a.includes(cat))||[])[0] : '') || '';
    const c = (groups[g]?.items||[]).includes(cat) ? cat : ((products.map(pathFor).find(a=>a[1]===cat||a[2]===cat)||[])[1] || '');
    const groupOpts = ['<option value="">Department</option>', ...Object.keys(groups).map(x=>`<option ${x===g?'selected':''}>${esc(x)}</option>`)].join('');
    const catOpts = g ? ['<option value="">Category</option>', ...(groups[g].items||[]).map(x=>`<option ${x===c?'selected':''}>${esc(x)}</option>`)].join('') : '';
    const types = c ? [...new Set(products.filter(p=>p.category===c).map(p=>p.type).filter(Boolean))] : [];
    const typeOpts = c ? ['<option value="">Type</option>', ...types.map(x=>`<option ${x===cat?'selected':''}>${esc(x)}</option>`)].join('') : '';
    fx.innerHTML = `<select aria-label="Department" data-filter="dept">${groupOpts}</select>${g?`<select aria-label="Category" data-filter="cat" data-up="${esc(g)}">${catOpts}</select>`:''}${c&&types.length?`<select aria-label="Type" data-filter="type" data-up="${esc(c)}">${typeOpts}</select>`:''}<span class="m">${n} products</span>`;
  }

  function setCat(next){ cat = next || 'All'; renderGrid(); }
  function clearFilters(){ cat='All'; if($('q')) $('q').value=''; if($('sort')) $('sort').value=''; if($('max')) $('max').value=String(boot.maxPrice||150000); if($('fSale')) $('fSale').checked=false; if($('minDiscount')) $('minDiscount').value='0'; if($('fBrand')) $('fBrand').value=''; renderGrid(); }
  window.setCat = setCat; // compatibility

  async function refreshCart(){ try { bag = await api('/api/cart'); paintBagCount(); } catch { /* ignore */ } }
  function paintBagCount(){ const nb=$('nb'); const count = bag.item_count || (bag.items||[]).reduce((a,x)=>a+Number(x.quantity||0),0); if(nb) nb.textContent=String(count); }

  async function addToCart(productId, variantId=null, quantity=1){
    const p = byId.get(Number(productId));
    try {
      const payload = {product_id:Number(productId), quantity:Number(quantity)};
      if (variantId) payload.product_variant_id = Number(variantId);
      bag = await api('/api/cart/items', {method:'POST', body: JSON.stringify(payload)});
      paintBagCount();
      mini(productId);
    } catch(e) {
      toast(e.message || 'Could not add to bag');
    }
  }

  function mini(productId){
    const p = byId.get(Number(productId)); if(!p) return;
    const m = $('mini'); if(!m) return;
    const pair = p.pair ? byId.get(Number(p.pair)) : null;
    m.innerHTML = `<button class="x" aria-label="Close" data-action="close-mini">✕</button><b>✓ ${esc(p.name)} added</b><p>Bag total: ${money(bag.total||bag.subtotal||0)}</p>${pair?`<p class="m">Goes well with ${esc(pair.name)}, ${money(pair.price)}</p><div class="row"><button data-action="add-pair" data-id="${p.id}">Add it too</button><button class="pri" data-action="open-bag">View bag</button></div>`:`<div class="row"><button class="pri" data-action="open-bag">View bag</button></div>`}`;
    m.style.display='block';
  }

  function showDialog(html, side=false){ const d=$('d'); if(!d) return; $('mini').style.display='none'; d.className=side?'side':''; d.innerHTML=`<button class="x" data-action="close-dialog" aria-label="Close">✕</button>${html}`; if(!d.open) d.showModal(); }
  function closeDialog(){ $('d')?.close(); }

  async function openBag(){
    await refreshCart();
    const items = bag.items || [];
    const html = `<h2>Your bag</h2>${items.map((x)=>`<div class="line"><span>${esc(x.product_name||'')}<br><span class="m">${esc(x.variant_name||'')}${x.variant_name?', ':''}${money(x.unit_price)}</span></span><span class="row"><button data-action="cart-dec" data-item="${x.id}" data-qty="${x.quantity}">−</button>${x.quantity}<button data-action="cart-inc" data-item="${x.id}" data-qty="${x.quantity}">+</button></span></div>`).join('') || '<p>Your bag is empty.</p>'}${items.length?`<h3>Subtotal ${money(bag.subtotal||0)}</h3><button class="pri" data-action="checkout">Checkout</button>`:''}`;
    showDialog(html, true);
  }

  async function updateCartItem(itemId, quantity){
    try {
      if (quantity < 1) bag = await api(`/api/cart/items/${itemId}`, {method:'DELETE'});
      else bag = await api(`/api/cart/items/${itemId}`, {method:'PATCH', body: JSON.stringify({quantity})});
      paintBagCount();
      await openBag();
    } catch(e){ toast(e.message||'Could not update bag'); }
  }

  async function openCheckout(){
    await refreshCart();
    if (!(bag.items||[]).length) { toast('Your bag is empty.'); return; }
    const zones = (config.delivery_zones || [{name:'Bole',fee:200,city:'Bole'},{name:'Other Addis area',fee:250,city:'Other Addis area'},{name:'Pick up',fee:0,city:'Pick up'}]);
    const payMethods = ['telebirr','cbebirr','card','cod'];
    showDialog(`<h2>Delivery address</h2><form class="form" id="checkoutForm"><input required name="name" placeholder="Full name"><input required name="phone" type="tel" placeholder="Phone"><input required name="email" type="email" placeholder="Email address"><input required name="address" placeholder="Area, street, house number"><select name="city" id="zone">${zones.map(z=>`<option value="${esc(z.city||z.name)}" data-fee="${Number(z.fee||0)}">${esc(z.name||z.city)} (${money(z.fee||0)})</option>`).join('')}</select><textarea name="notes" placeholder="Notes (optional)"></textarea><b id="total">Total ${money(bag.total||bag.subtotal||0)}</b><b>Payment method</b><div class="pays">${payMethods.map((m,k)=>`<label><input type="radio" name="payment_method" value="${m}" ${k===0?'checked':''}>${m==='telebirr'?'Telebirr':m==='cbebirr'?'CBE Birr':m==='card'?'Bank card':'Cash on delivery'}</label>`).join('')}</div><p class="m">Your order is saved securely. Payment confirmation is processed by the selected gateway.</p><button class="pri" type="submit">Place order</button></form>`);
    const form = $('checkoutForm');
    const quote = async () => {
      const fd = new FormData(form);
      try {
        const q = await api('/api/checkout/quote', {method:'POST', body: JSON.stringify({city:fd.get('city')||'', email:fd.get('email')||'', phone:fd.get('phone')||'', name:fd.get('name')||'', coupon_code: fd.get('coupon_code')||undefined})});
        $('total').textContent = `Total ${money(q.total||q.grand_total||0)}`;
      } catch { $('total').textContent = `Total ${money(bag.total||bag.subtotal||0)}`; }
    };
    form.zone?.addEventListener('change', quote);
    form.addEventListener('submit', async (e)=>{
      e.preventDefault();
      const fd = new FormData(form);
      const payload = {name:fd.get('name'), phone:fd.get('phone'), email:fd.get('email'), address:fd.get('address'), city:fd.get('city'), notes:fd.get('notes')||undefined, payment_method:fd.get('payment_method')||'cod'};
      try {
        const res = await api('/api/checkout/order', {method:'POST', body: JSON.stringify(payload)});
        const order = res.data || res;
        const orderToken = res.order_token;
        if (orderToken && order?.id) sessionStorage.setItem('et_order_token_'+order.id, orderToken);
        bag = {items:[],item_count:0,subtotal:0,total:0}; paintBagCount();
        showDialog(`<h2>Order placed</h2><p>Thank you, ${esc(payload.name)}. Your order number is <b>${esc(order.order_number||'')}</b>.</p><p class="m">Total: ${money(order.grand_total||order.total||0)}. Payment status: ${esc(order.payment_status||'pending')}.</p><div class="row"><button class="pri" data-action="track-order-prefill" data-number="${esc(order.order_number||'')}" data-email="${esc(payload.email||'')}">Track order</button><button data-action="close-dialog">Continue shopping</button></div>`);
      } catch(err) {
        toast(err.message || 'Could not place order');
      }
    });
  }
  async function openSaved(){
    const items = products.filter(p => wishlist.has(p.id));
    showDialog(`<h2>Saved</h2>${items.map(p=>`<div class="line"><span>${esc(p.name)}<br><b>${money(p.price)}</b></span><span class="row"><button data-action="detail" data-id="${p.id}">Details</button><button data-action="like-remove" data-id="${p.id}">Remove</button></span></div>`).join('') || '<p>Nothing saved yet. Tap ♥ on a product.</p>'}`, true);
  }

  async function toggleWishlist(productId){
    productId = Number(productId);
    try {
      const res = await api('/api/storefront/wishlist/toggle', {method:'POST', body: JSON.stringify({product_id:productId})});
      wishlist = new Set((res.ids||[]).map(Number));
      renderGrid();
      const on = wishlist.has(productId);
      toast(on ? 'Saved' : 'Removed from saved');
      if ($('d')?.open && $('d').querySelector('h2')?.textContent === 'Saved') openSaved();
      if (activeDetail && activeDetail.id === productId) openDetail(productId, activeDetail._colourIdx||0, activeDetail._view||0, activeDetail._qty||1);
    } catch(e) { toast(e.message || 'Could not update saved items'); }
  }

  async function recordView(productId){
    try { await api('/api/storefront/recent', {method:'POST', body: JSON.stringify({product_id:Number(productId)})}); } catch {}
  }
  function renderRecent(){
    const el = $('recent'); if(!el) return;
    const items = recent.map(id=>byId.get(Number(id))).filter(Boolean).slice(0,4);
    el.innerHTML = items.length ? `<h2>Recently viewed</h2><div class="grid">${items.map(card).join('')}</div>` : '';
  }

  function detailImages(p, colourName, selectedIdx){
    const imgs = (p.images||[]).filter(Boolean);
    if (!imgs.length) return [{url:p.image,alt:p.name}];
    if (colourName) {
      const matched = imgs.filter(i => (i.colourName||'').toLowerCase() === colourName.toLowerCase());
      if (matched.length) return matched;
    }
    return imgs;
  }

  async function ensureProductDetail(productId){
    const p = byId.get(Number(productId));
    if (!p) return null;
    if (p._detailLoaded) return p;
    try {
      const res = await api(`/api/storefront/products/${productId}`);
      if (res && res.product) {
        const full = normalizeProduct(res.product);
        full._detailLoaded = true;
        // preserve any known fields
        Object.assign(p, full, {images: full.images.length ? full.images : p.images, colours: full.colours, variants: full.variants});
        byId.set(p.id, p);
      } else {
        p._detailLoaded = true;
      }
    } catch {
      // keep slim data; detail can still render basics
      p._detailLoaded = true;
    }
    return p;
  }

  async function openDetail(productId, colourIdx=0, view=0, qty=1){
    const p = await ensureProductDetail(productId); if(!p) return;
    activeDetail = {id:p.id,_colourIdx:colourIdx,_view:view,_qty:qty};
    recent = [p.id, ...recent.filter(x=>x!==p.id)].slice(0,8);
    renderRecent();
    recordView(p.id);
    const colour = p.colours[colourIdx] || null;
    const variant = colour ? p.variants.find(v=>v.colourId===colour.id) : (p.variants[0] || null);
    const price = variant ? variant.price : p.price;
    const compare = variant ? variant.compare : p.old;
    const inStock = variant ? variant.stock > 0 : p.stock > 0;
    const imgs = detailImages(p, colour?.name, view);
    const img = imgs[Math.min(view, imgs.length-1)] || imgs[0] || {url:p.image,alt:p.name};
    const reviews = await api(`/api/storefront/products/${p.id}/reviews`).then(r=>r.reviews||[]).catch(()=>[]);
    const rel = products.filter(x=>x.id!==p.id && x.category===p.category).slice(0,3);
    const pair = p.pair ? byId.get(Number(p.pair)) : null;
    showDialog(`<h2 style="margin-top:0">${esc(p.name)}</h2><div class="two"><div><div class="pic">${img ? `<img src="${esc(imgUrl(img.url, 960))}" alt="${esc(img.alt||p.name)}" decoding="async" fetchpriority="high" width="700" height="525" style="width:100%;height:auto;aspect-ratio:4/3;object-fit:cover">` : ''}</div><div class="row" style="margin:8px 0">${['Front','Angle','Close up'].map((v,k)=>`<button class="${k===Math.min(view,2)?'on':''}" data-action="detail-view" data-id="${p.id}" data-colour="${colourIdx}" data-view="${k}" data-qty="${qty}">${v}</button>`).join('')}</div><label class="m">Use your own photo<input type="file" accept="image/*" data-action="upload-photo" data-id="${p.id}"></label></div>
    <div class="form"><h3>${money(price)}</h3>${compare&&compare>price?`<p class="m"><s>${money(compare)}</s> <span class="tag">Save ${money(compare-price)}</span></p>`:''}<div class="m">${inStock ? 'In stock' : 'Out of stock'}</div>${p.colours.length?`<div class="cl">Colour: ${esc(colour?.name||'')}</div><div class="row cl">${p.colours.map((c,k)=>`<button class="sw ${k===colourIdx?'on':''}" style="background:${esc(c.hex||'#777')}" aria-label="${esc(c.name)}" data-action="detail-colour" data-id="${p.id}" data-colour="${k}" data-qty="${qty}"></button>`).join('')}</div>`:''}
    <div class="row"><button data-action="detail-qty" data-id="${p.id}" data-colour="${colourIdx}" data-view="${view}" data-qty="${Math.max(1,qty-1)}">−</button><b>${qty}</b><button data-action="detail-qty" data-id="${p.id}" data-colour="${colourIdx}" data-view="${view}" data-qty="${qty+1}">+</button><button class="pri" data-action="detail-add" data-id="${p.id}" data-variant="${variant?.id||''}" data-qty="${qty}" ${!inStock?'disabled':''}>Add to bag</button><button class="heart ${wishlist.has(p.id)?'on':''}" data-action="like" data-id="${p.id}" aria-label="Save">♥</button></div>
    <table>${(p.specs||[]).map((s,k)=>`<tr><td class="m">Spec ${k+1}</td><td>${esc(s)}</td></tr>`).join('') || `<tr><td class="m">Category</td><td>${esc(p.category)}</td></tr>`}</table><p><b>Delivery:</b> 1–3 days in Addis Ababa.<br><b>Returns:</b> 7 days.</p></div></div>
    ${pair?`<div class="line"><span>Buy together: <b>${esc(p.name)}</b> and <b>${esc(pair.name)}</b><br>${money(price + (pair.variants[0]?.price||pair.price))}</span><button class="pri" data-action="add-both" data-id="${p.id}" data-variant="${variant?.id||''}" data-pair="${pair.id}" data-pair-variant="${pair.variants[0]?.id||''}">Add both</button></div>`:''}
    <h3>Customer reviews</h3>${reviews.map(x=>`<p class="line"><span>${'★'.repeat(Number(x.rating||0))} ${esc(x.body||x.title||'')}</span></p>`).join('') || '<p class="m">No reviews yet. Write the first one.</p>'}
    <div class="row" style="flex-wrap:nowrap;margin:8px 0"><select id="rs" style="width:auto"><option>5</option><option>4</option><option>3</option><option>2</option><option>1</option></select><input id="rt" placeholder="Your review"><button data-action="post-review" data-id="${p.id}">Post</button></div>
    <h3>Related products</h3><div class="grid">${rel.map(card).join('') || '<p class="m">No related products.</p>'}</div>`);
  }

  async function postReview(productId){
    const body = $('rt')?.value?.trim();
    const rating = Number($('rs')?.value || 5);
    if (!body) { toast('Write your review first'); return; }
    try {
      const res = await api('/api/storefront/reviews', {method:'POST', body: JSON.stringify({product_id:Number(productId), rating, body})});
      toast(res.message || 'Review posted.');
      await openDetail(productId, activeDetail?._colourIdx||0, activeDetail?._view||0, activeDetail?._qty||1);
    } catch(e){ toast(e.message || 'Could not post review'); }
  }

  async function uploadPhoto(productId, file){
    if (!file) return;
    const fd = new FormData();
    fd.append('photo', file);
    try {
      const res = await fetch(`/api/storefront/products/${productId}/customer-photo`, {method:'POST', credentials:'same-origin', headers:{'Accept':'application/json','X-CSRF-TOKEN':csrf()}, body:fd});
      const json = await res.json().catch(()=>({}));
      if (!res.ok) throw new Error(json.message || 'Upload failed');
      const p = byId.get(Number(productId));
      if (p) { p.images.unshift({url:json.url, alt:p.name, colourName:''}); p.image = json.url; }
      toast('Photo uploaded.');
      await openDetail(productId, activeDetail?._colourIdx||0, 0, activeDetail?._qty||1);
    } catch(e){ toast(e.message || 'Could not upload photo'); }
  }

  function openServiceForm(id, name){
    showDialog(`<h2>${esc(name||'Service')}</h2><form class="form" id="svcForm"><input required name="name" placeholder="Name"><input required name="phone" type="tel" placeholder="Phone"><textarea required name="message" placeholder="What do you need?"></textarea><button class="pri" type="submit">Send request</button></form>`);
    $('svcForm')?.addEventListener('submit', async (e)=>{
      e.preventDefault();
      const fd = new FormData(e.target);
      try {
        await api('/api/storefront/service-requests', {method:'POST', body: JSON.stringify({service_id:Number(id), name:fd.get('name'), phone:fd.get('phone'), message:fd.get('message')})});
        closeDialog(); toast('Request sent. We will contact you soon.');
      } catch(err){ toast(err.message || 'Could not send request'); }
    });
  }

  function openTrack(prefill={}){
    showDialog(`<h2>Track your order</h2><form class="form" id="trackForm"><input required name="order_number" placeholder="Order number" value="${esc(prefill.number||'')}"><input required name="email" type="email" placeholder="Email used at checkout" value="${esc(prefill.email||'')}"><button class="pri" type="submit">Track order</button></form><div id="trackResult"></div>`);
    $('trackForm')?.addEventListener('submit', async (e)=>{
      e.preventDefault();
      const fd = new FormData(e.target);
      try {
        const res = await api('/api/orders/track', {method:'POST', body: JSON.stringify({order_number:fd.get('order_number'), email:fd.get('email')})});
        const o = res.data || res;
        const steps = ['pending','paid','processing','shipped','delivered'];
        const current = steps.indexOf(o.status);
        $('trackResult').innerHTML = `<div style="margin-top:14px"><p><b>${esc(o.order_number||'')}</b> — ${esc(o.status||'')}</p><p class="m">Payment: ${esc(o.payment_status||'')} · Total: ${money(o.grand_total||o.total||0)}</p>${steps.map((s,k)=>`<p class="line"><span>${k<=current?'✓':'○'} ${esc(s)}</span></p>`).join('')}</div>`;
      } catch(err){ $('trackResult').innerHTML = `<p class="m" style="margin-top:12px">${esc(err.message||'Order not found.')}</p>`; }
    });
  }

  async function compare(productId){
    const id = Number(productId);
    if (!compareIds.includes(id)) compareIds = [...compareIds, id].slice(-3);
    if (compareIds.length < 2) { toast('Pick one more product to compare'); return; }
    const items = compareIds.map(x=>byId.get(x)).filter(Boolean);
    showDialog(`<h2>Compare</h2><div style="overflow-x:auto"><table><tr><td></td>${items.map(p=>`<td><b>${esc(p.name)}</b></td>`).join('')}</tr><tr><td>Price</td>${items.map(p=>`<td>${money(p.price)}</td>`).join('')}</tr>${[0,1,2,3].map(r=>`<tr><td>Spec ${r+1}</td>${items.map(p=>`<td>${esc((p.specs||[])[r]||'')}</td>`).join('')}</tr>`).join('')}</table></div><button data-action="clear-compare">Clear comparison</button>`);
  }

  function bindEvents(){
    document.addEventListener('click', async (e) => {
      const btn = e.target.closest('[data-action]');
      if (!btn) return;
      const action = btn.dataset.action;
      if (action === 'set-category') { e.preventDefault(); setCat(btn.dataset.category || 'All'); $('shop')?.scrollIntoView({behavior:'smooth'}); }
      if (action === 'shop-category') { e.preventDefault(); setCat(btn.dataset.category || 'All'); $('shop')?.scrollIntoView({behavior:'smooth'}); }
      if (action === 'go-home') { window.scrollTo({top:0,behavior:'smooth'}); }
      if (action === 'go-search') { $('shop')?.scrollIntoView({behavior:'smooth'}); $('q')?.focus(); }
      if (action === 'open-saved') { e.preventDefault(); openSaved(); }
      if (action === 'open-bag') { e.preventDefault(); openBag(); }
      if (action === 'close-mini') { $('mini').style.display='none'; }
      if (action === 'close-dialog') { closeDialog(); }
      if (action === 'detail') { e.preventDefault(); openDetail(btn.dataset.id); }
      if (action === 'like') { e.preventDefault(); toggleWishlist(btn.dataset.id); }
      if (action === 'like-remove') { e.preventDefault(); toggleWishlist(btn.dataset.id); }
      if (action === 'add') { e.preventDefault(); addToCart(btn.dataset.id, null, 1); }
      if (action === 'add-pair') { const p = byId.get(Number(btn.dataset.id)); if(p?.pair){ const pair=byId.get(Number(p.pair)); addToCart(pair.id, pair?.variants?.[0]?.id || null, 1); } }
      if (action === 'cart-inc') { updateCartItem(btn.dataset.item, Number(btn.dataset.qty||1)+1); }
      if (action === 'cart-dec') { updateCartItem(btn.dataset.item, Number(btn.dataset.qty||1)-1); }
      if (action === 'checkout') { e.preventDefault(); openCheckout(); }
      if (action === 'track-order') { e.preventDefault(); openTrack(); }
      if (action === 'track-order-prefill') { e.preventDefault(); openTrack({number:btn.dataset.number||'', email:btn.dataset.email||''}); }
      if (action === 'clear-filters') { e.preventDefault(); clearFilters(); }
      if (action === 'clear-compare') { compareIds=[]; closeDialog(); }
      if (action === 'detail-view') { openDetail(btn.dataset.id, Number(btn.dataset.colour||0), Number(btn.dataset.view||0), Number(btn.dataset.qty||1)); }
      if (action === 'detail-colour') { openDetail(btn.dataset.id, Number(btn.dataset.colour||0), 0, Number(btn.dataset.qty||1)); }
      if (action === 'detail-qty') { openDetail(btn.dataset.id, Number(btn.dataset.colour||0), Number(btn.dataset.view||0), Number(btn.dataset.qty||1)); }
      if (action === 'detail-add') { addToCart(btn.dataset.id, btn.dataset.variant || null, Number(btn.dataset.qty||1)); }
      if (action === 'add-both') { await addToCart(btn.dataset.id, btn.dataset.variant || null, 1); await addToCart(btn.dataset.pair, btn.dataset.pairVariant || null, 1); }
      if (action === 'post-review') { postReview(btn.dataset.id); }
      if (action === 'compare') { e.preventDefault(); compare(btn.dataset.id); }
      if (action === 'book-service') { openServiceForm(btn.dataset.id, btn.dataset.name); }
      if (action === 'toggle-filters') { const h=$('sl').classList.toggle('hide'); btn.setAttribute('aria-expanded', String(!h)); btn.textContent = h ? '☰ Show filters' : '✕ Hide filters'; }
      if (action === 'strip-left') { $('cr')?.scrollBy({left:-300,behavior:'smooth'}); }
      if (action === 'strip-right') { $('cr')?.scrollBy({left:300,behavior:'smooth'}); }
      if (action === 'hero-prev') { heroGo(-1); }
      if (action === 'hero-next') { heroGo(1); }
    });

    document.addEventListener('input', (e) => {
      if (e.target.id === 'q' || e.target.id === 'max') renderGrid();
      if (e.target.matches('[data-action="upload-photo"]') && e.target.files?.[0]) uploadPhoto(e.target.dataset.id, e.target.files[0]);
    });
    document.addEventListener('change', (e) => {
      if (['sort','fBrand','fSale','minDiscount'].includes(e.target.id)) renderGrid();
      if (e.target.dataset.filter === 'dept') setCat(e.target.value || 'All');
      if (e.target.dataset.filter === 'cat') setCat(e.target.value || e.target.dataset.up || 'All');
      if (e.target.dataset.filter === 'type') setCat(e.target.value || e.target.dataset.up || 'All');
    });
  }
  let heroIndex = 0;
  function heroShow(){
    const slides = $('slides'); if(!slides) return;
    slides.style.transform = `translateX(${-100*heroIndex}%)`;
    [...slides.children].forEach((el,i)=>{ el.inert = i !== heroIndex; });
  }
  function heroGo(dir){
    const count = $('slides')?.children?.length || 1;
    heroIndex = (heroIndex + dir + count) % count;
    heroShow();
  }
  function initHero(){
    heroShow();
    if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    let dir = 1;
    setInterval(()=>{
      const hero = $('hero');
      if (!hero || hero.matches(':hover,:focus-within')) return;
      const count = $('slides')?.children?.length || 1;
      if (heroIndex + dir > count - 1 || heroIndex + dir < 0) dir = -dir;
      heroGo(dir);
    }, 4000);
  }

  function initReveal(){
    if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const io = new IntersectionObserver(entries => entries.forEach(entry => { if(entry.isIntersecting){ entry.target.classList.remove('off'); io.unobserve(entry.target);} }));
    qsa('.from-l,.from-r,.from-t,.from-b').forEach(el => { el.classList.add('off'); io.observe(el); });
  }

  function buildDropdown(){
    const menu = $('ddMenu'); if(!menu) return;
    const groups = Object.keys(config.groups || {});
    menu.innerHTML = ['All', ...groups].map(c=>`<button data-action="shop-category" data-category="${esc(c)}">${esc(c)}</button>`).join('');
  }

  function hydrateFromInline(){
    if (Array.isArray(boot.products) && boot.products.length) {
      hydrateFromBootstrap(boot);
      return true;
    }
    return false;
  }

  async function init(){
    bindEvents();
    hydrateFromInline();
    buildDropdown();
    buildTree();

    if (!products.length) {
      // Build from SSR cards as minimal fallback
      qsa('#grid [data-product-id]').forEach(cardEl => {
        const id = Number(cardEl.dataset.productId);
        const name = cardEl.querySelector('.info b')?.textContent?.trim() || '';
        const priceText = (cardEl.querySelector('.info b:nth-of-type(2)')?.textContent || '').replace(/[^0-9.]/g,'');
        if (id && !byId.has(id)) {
          const p = {id,name,slug:'',category:cardEl.dataset.category||'',price:Number(priceText||0),old:null,specs:[],stock:0,best:false,pair:null,image:cardEl.querySelector('img')?.getAttribute('src')||'',images:[],colours:[],variants:[],taxonomy:[],type:''};
          products.push(p); byId.set(id,p);
        }
      });
    }

    const max = boot.maxPrice || 150000;
    const maxEl = $('max'); if (maxEl) { maxEl.max = String(max); if (!maxEl.value || Number(maxEl.value) < max) maxEl.value = String(max); }
    const mv = $('mv'); if(mv) mv.textContent = money(Number(maxEl?.value||max));
    // Keep SSR grid for first paint; only re-render when filters are used.
    renderRecent();
    initHero();
    initReveal();
    if (window.matchMedia('(max-width:700px)').matches) { const fb=$('toggleFilters'); if(fb && fb.getAttribute('aria-expanded')==='true') fb.click(); }

    // Defer non-critical network work.
    setTimeout(() => { refreshCart().catch(()=>{}); }, 50);
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();


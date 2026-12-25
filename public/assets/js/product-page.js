(() => {
  const $ = (id) => document.getElementById(id);
  const root = $('pd');
  if (!root) return;
  let data = {};
  try { data = JSON.parse($('pdData')?.textContent || '{}'); } catch {}
  const images = Array.isArray(data.images) && data.images.length ? data.images : [{url:data.primary_image_url||'/assets/img/product-placeholder.svg',alt:data.name||'',colour:''}];
  const colours = Array.isArray(data.colours) ? data.colours : [];
  const currency = data.currency || 'ETB';
  const fmt = (n) => Number(n).toLocaleString('en') + ' ' + currency;
  const imgUrl = (url,w) => { if(!url) return ''; const s=String(url); if(!s.includes('res.cloudinary.com/')||!s.includes('/upload/')) return s; const t=['f_auto','q_auto','dpr_auto']; if(w) t.push('c_limit','w_'+w); return s.replace('/upload/','/upload/'+t.join(',')+'/'); };
  let active = 0;
  let selected = colours[0] || null;
  let qty = 1;

  const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';
  async function api(url, opts={}) {
    const res = await fetch(url, {credentials:'same-origin', headers:{'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':csrf(), ...(opts.headers||{})}, ...opts});
    const json = await res.json().catch(()=> ({}));
    if (!res.ok) throw Object.assign(new Error(json.message || 'Request failed'), {status:res.status,data:json});
    return json;
  }
  function toast(msg){ let t=$('toast'); if(!t){t=document.createElement('div');t.id='toast';t.style.cssText='position:fixed;bottom:16px;left:50%;transform:translateX(-50%);background:#101114;color:#fff;padding:10px 18px;border-radius:99px;z-index:99';document.body.appendChild(t);} t.textContent=msg; t.style.display='block'; clearTimeout(window.__tm); window.__tm=setTimeout(()=>t.style.display='none',1800); }

  function paintImage(){
    const img = $('pdImg'); if(!img) return;
    const it = images[active] || images[0];
    img.src = imgUrl(it.url, 960); img.srcset = [480,720,960,1200].map(w=>imgUrl(it.url,w)+' '+w+'w').join(', '); img.sizes='(max-width: 900px) 100vw, 50vw'; img.alt = it.alt || data.name || '';
    document.querySelectorAll('#pdThumbs .pp-thumb').forEach((b,i)=>{ b.classList.toggle('on', i===active); b.setAttribute('aria-current', i===active?'true':'false'); });
  }
  function paintPrice(){
    const price = selected ? Number(selected.price) : Number(data.price);
    const compare = selected ? (selected.compare!=null?Number(selected.compare):null) : (data.compare!=null?Number(data.compare):null);
    const onSale = compare && compare > price;
    const p=$('pdPrice'), o=$('pdOld'), off=$('pdOff');
    if(p) p.textContent = fmt(price);
    if(o){ o.hidden=!onSale; o.textContent = onSale?fmt(compare):''; }
    if(off){ off.hidden=!onSale; off.textContent = onSale?('-'+Math.round((compare-price)/compare*100)+'%'):''; }
  }
  function paintStock(){
    const inStock = selected ? !!selected.in_stock : !!data.inStock;
    const s=$('pdStock'), t=$('pdStockText'), add=$('pdAdd'), buy=$('pdBuy');
    if(s){ s.classList.toggle('in', inStock); s.classList.toggle('out', !inStock); }
    if(t) t.textContent = inStock ? 'In stock' : 'Out of stock';
    if(add) add.disabled = !inStock;
    if(buy) buy.disabled = !inStock;
  }
  function selectColour(name, switchImage=true){
    const c = colours.find(x => x.name === name) || colours[0] || null;
    selected = c;
    const nameEl = $('pdColourName'); if(nameEl) nameEl.textContent = c ? c.name : '';
    document.querySelectorAll('#pdColors .dot').forEach(btn=>{
      const on = c && btn.dataset.colour === c.name;
      btn.classList.toggle('on', on);
      btn.setAttribute('aria-pressed', on ? 'true':'false');
    });
    paintPrice(); paintStock();
    if (switchImage && c) {
      const idx = images.findIndex(im => (im.colour||'').toLowerCase() === c.name.toLowerCase());
      if (idx >= 0) { active = idx; paintImage(); }
    }
  }

  document.querySelectorAll('#pdThumbs .pp-thumb').forEach(btn=>{
    btn.addEventListener('click', ()=>{
      active = Number(btn.dataset.index||0); paintImage();
      const im = images[active];
      if (im && im.colour) selectColour(im.colour, false);
    });
  });
  document.querySelectorAll('.pd-nav-prev').forEach(b=>b.addEventListener('click',()=>{ if(images.length<2)return; active=(active-1+images.length)%images.length; paintImage(); }));
  document.querySelectorAll('.pd-nav-next').forEach(b=>b.addEventListener('click',()=>{ if(images.length<2)return; active=(active+1)%images.length; paintImage(); }));
  document.querySelectorAll('#pdColors .dot').forEach(btn=>btn.addEventListener('click', ()=>selectColour(btn.dataset.colour, true)));

  const qtyInput = $('pdQty');
  const clampQty = () => { const max = Number(qtyInput?.max || 99); qty = Math.max(1, Math.min(max, Number(qtyInput?.value || 1))); if(qtyInput) qtyInput.value = String(qty); };
  $('pdMinus')?.addEventListener('click', ()=>{ clampQty(); qty=Math.max(1,qty-1); if(qtyInput) qtyInput.value=String(qty); });
  $('pdPlus')?.addEventListener('click', ()=>{ clampQty(); const max=Number(qtyInput?.max||99); qty=Math.min(max,qty+1); if(qtyInput) qtyInput.value=String(qty); });
  qtyInput?.addEventListener('input', clampQty);

  async function addToBag(goCheckout){
    clampQty();
    const payload = { product_id: Number(data.id), quantity: qty };
    if (selected && selected.variantId) payload.product_variant_id = Number(selected.variantId);
    try {
      await api('/api/cart/items', {method:'POST', body: JSON.stringify(payload)});
      toast('Added to bag');
      if (goCheckout) window.location.href = '/#checkout';
      else window.location.href = '/#bag';
    } catch (e) { toast(e.message || 'Could not add to bag'); }
  }
  $('pdAdd')?.addEventListener('click', ()=>addToBag(false));
  $('pdBuy')?.addEventListener('click', ()=>addToBag(true));

  $('pdWish')?.addEventListener('click', async (e)=>{
    const btn = e.currentTarget;
    try {
      const res = await api('/api/storefront/wishlist/toggle', {method:'POST', body: JSON.stringify({product_id:Number(data.id)})});
      const on = !!res.wishlisted;
      btn.setAttribute('aria-pressed', on ? 'true':'false');
      btn.textContent = on ? '♥' : '♡';
      toast(on ? 'Saved' : 'Removed from saved');
    } catch(err) {
      // fallback to account wishlist toggle for guests/auth
      try {
        const r = await fetch(`/account/wishlist/${data.id}`, {method:'POST', credentials:'same-origin', headers:{'Accept':'application/json','X-CSRF-TOKEN':csrf()}});
        if (r.ok) { toast('Saved'); return; }
      } catch {}
      toast(err.message || 'Could not save item');
    }
  });

  paintImage(); paintPrice(); paintStock();
})();


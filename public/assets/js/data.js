const P = window.ET_DATA.products.map(p => ({
  ...p,
  price: Number(p.price),
  old: Number(p.old),
  rating: Number(p.rating),
  img: `https://images.unsplash.com/${p.img}?auto=format&fit=crop&w=900&q=80`
}));
const FLEET = window.ET_DATA.fleet;
const CATS = window.ET_DATA.categories;

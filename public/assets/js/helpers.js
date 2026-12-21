const $ = id => document.getElementById(id);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];

const ET_CONFIG = (() => {
  const el = document.getElementById("et-config");
  if (!el) return { currency: "ETB", sandboxUi: false, authenticated: false, user: null };
  try {
    const parsed = JSON.parse(el.textContent || "{}");
    return {
      currency: typeof parsed.currency === "string" && parsed.currency ? parsed.currency : "ETB",
      sandboxUi: Boolean(parsed.sandboxUi),
      authenticated: Boolean(parsed.authenticated),
      user: parsed.user && typeof parsed.user === "object" ? parsed.user : null,
    };
  } catch {
    return { currency: "ETB", sandboxUi: false, authenticated: false, user: null };
  }
})();

const money = (n, currency = ET_CONFIG.currency) => {
  const num = Number(n);
  const safe = Number.isFinite(num) ? num : 0;
  const code = typeof currency === "string" && currency ? currency : "ETB";
  return `${code} ${safe.toFixed(2).replace(/\.00$/, "")}`;
};
const usd = (n, currency) => money(n, currency);

const clamp = (v, a = 0, b = 1) => Math.min(b, Math.max(a, v));
const lerp = (a, b, t) => a + (b - a) * t;
const ease = t => t < .5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2;
const seg = (t, a, b) => clamp((t - a) / (b - a));
const REDUCE = matchMedia("(prefers-reduced-motion: reduce)").matches;

let tt;
function toast(m) {
  const t = $("toast");
  if (!t) return;
  t.textContent = String(m ?? "");
  t.classList.add("show");
  clearTimeout(tt);
  tt = setTimeout(() => t.classList.remove("show"), 2600);
}

const esc = s => String(s ?? "").replace(/[&<>"']/g, c => ({
  "&": "&amp;",
  "<": "&lt;",
  ">": "&gt;",
  '"': "&quot;",
  "'": "&#39;",
}[c]));

const safeUrl = u => {
  const raw = String(u ?? "").trim();
  if (!raw) return "";
  if (raw.startsWith("/") && !raw.startsWith("//")) return raw;
  try {
    const parsed = new URL(raw, location.origin);
    if (parsed.protocol === "https:" || parsed.protocol === "http:") {
      return parsed.href;
    }
  } catch {
    return "";
  }
  return "";
};

const safeHex = h => /^#[0-9a-fA-F]{3,8}$/.test(String(h ?? "").trim()) ? String(h).trim() : "#2a2a2f";

const uuid = () => {
  if (typeof crypto !== "undefined" && typeof crypto.randomUUID === "function") {
    return crypto.randomUUID();
  }
  const bytes = new Uint8Array(16);
  crypto.getRandomValues(bytes);
  bytes[6] = (bytes[6] & 0x0f) | 0x40;
  bytes[8] = (bytes[8] & 0x3f) | 0x80;
  const hex = [...bytes].map(b => b.toString(16).padStart(2, "0")).join("");
  return `${hex.slice(0, 8)}-${hex.slice(8, 12)}-${hex.slice(12, 16)}-${hex.slice(16, 20)}-${hex.slice(20)}`;
};

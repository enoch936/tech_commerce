document.addEventListener("click", e => {
  const btn = e.target.closest("[data-toggle-pw]");
  if (!btn) return;
  const input = document.getElementById(btn.getAttribute("data-toggle-pw"));
  if (!input) return;
  const showing = input.type === "text";
  input.type = showing ? "password" : "text";
  btn.setAttribute("aria-pressed", String(!showing));
  btn.textContent = showing ? "Show" : "Hide";
});

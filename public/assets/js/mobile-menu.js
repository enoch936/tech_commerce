document.addEventListener("DOMContentLoaded", () => {
  const button = document.getElementById("menuBtn");
  const menu = document.getElementById("mobileMenu");
  const closeButton = document.getElementById("closeMobileMenu");
  const backdrop = document.getElementById("mobileMenuBackdrop");
  const searchButton = document.getElementById("mobileSearchBtn");
  if (!button || !menu || !closeButton || !backdrop) return;

  let previousFocus = null;

  const focusable = () => [...menu.querySelectorAll('a[href], button:not([disabled]), input:not([disabled])')]
    .filter(element => element.offsetParent !== null);

  const close = () => {
    menu.classList.remove("open");
    menu.setAttribute("aria-hidden", "true");
    button.setAttribute("aria-expanded", "false");
    backdrop.hidden = true;
    document.body.classList.remove("mobile-menu-open");
    if (previousFocus) previousFocus.focus();
  };

  const open = () => {
    previousFocus = document.activeElement;
    backdrop.hidden = false;
    menu.classList.add("open");
    menu.setAttribute("aria-hidden", "false");
    button.setAttribute("aria-expanded", "true");
    document.body.classList.add("mobile-menu-open");
    closeButton.focus();
  };

  button.addEventListener("click", open);
  searchButton?.addEventListener("click", () => {
    open();
    document.getElementById("mobileSearch")?.focus();
  });
  closeButton.addEventListener("click", close);
  backdrop.addEventListener("click", close);

  document.addEventListener("keydown", event => {
    if (event.key === "Escape" && menu.classList.contains("open")) {
      close();
      return;
    }

    if (event.key === "Tab" && menu.classList.contains("open")) {
      const items = focusable();
      if (!items.length) return;
      const first = items[0];
      const last = items[items.length - 1];
      if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
      } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
      }
    }
  });
});

(() => {
  const toggle = document.querySelector('[data-bm-menu-toggle]');
  const panel = document.querySelector('[data-bm-menu-panel]');
  const overlay = document.querySelector('[data-bm-menu-overlay]');

  const setOpen = (open) => {
    if (!toggle || !panel || !overlay) return;
    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');

    panel.hidden = !open;
    overlay.hidden = !open;

    document.documentElement.classList.toggle('bm-menu-open', open);
    document.body.style.overflow = open ? 'hidden' : '';
  };

  const isOpen = () => toggle && toggle.getAttribute('aria-expanded') === 'true';

  // Fix icon middle line if using CSS span approach
  // If the toggle icon doesn't have a child span, add one.
  if (toggle) {
    const icon = toggle.querySelector('.bm-menu-toggle__icon');
    if (icon && icon.children.length === 0) {
      const mid = document.createElement('span');
      icon.appendChild(mid);
    }
  }

  if (toggle && panel && overlay) {
    toggle.addEventListener('click', () => setOpen(!isOpen()));
    overlay.addEventListener('click', () => setOpen(false));

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') setOpen(false);
    });

    // Close when clicking a link inside the mobile panel
    panel.addEventListener('click', (e) => {
      const a = e.target.closest('a');
      if (a) setOpen(false);
    });
  }

  // Smooth scroll for anchors (if you use #ids)
  document.addEventListener('click', (e) => {
    const a = e.target.closest('a[href^="#"]');
    if (!a) return;

    const href = a.getAttribute('href');
    if (!href || href === '#') return;

    const id = href.slice(1);
    const target = document.getElementById(id);
    if (!target) return;

    e.preventDefault();

    const headerOffset = 72; // matches --bm-header-h
    const rect = target.getBoundingClientRect();
    const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
    const top = rect.top + scrollTop - headerOffset - 8;

    window.scrollTo({ top, behavior: 'smooth' });
  });

  // On resize to desktop, close mobile menu if open
  window.addEventListener('resize', () => {
    if (window.innerWidth >= 1100 && isOpen()) setOpen(false);
  });
})();

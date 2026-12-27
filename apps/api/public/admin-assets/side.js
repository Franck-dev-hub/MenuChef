// Runs right after the menu, before it is painted: folded parts must not flash open.
(() => {
  const FOLDED = 'admin.menu.folded';
  const CLOSED = 'admin.menu.closed';
  const side = document.querySelector('[data-side]');
  const brand = side.querySelector('[data-side-brand]');
  const toggle = side.querySelector('[data-side-toggle]');
  const groups = [...side.querySelectorAll('[data-menu-group]')];
  const narrow = matchMedia('(width <= 60rem)');
  const read = (key) => {
    try {
      return JSON.parse(localStorage.getItem(key));
    } catch {
      return null;
    }
  };
  const write = (key, value) => {
    try {
      localStorage.setItem(key, JSON.stringify(value));
    } catch {
      // Private mode: the menu still folds, only for this page.
    }
  };

  let folded = read(FOLDED) === true;
  let closed = read(CLOSED) ?? [];

  const show = () => {
    const rail = folded && !narrow.matches;
    side.classList.toggle('side--folded', folded);
    brand.setAttribute('aria-expanded', String(narrow.matches ? side.classList.contains('side--open') : !folded));
    for (const group of groups) {
      // The folded menu hides the titles: a closed section could not be opened again.
      group.open = rail || !closed.includes(group.dataset.menuGroup);
      group.classList.toggle('menu__group--closed', !group.open);
    }
    for (const link of side.querySelectorAll('[data-side-link]')) {
      link.title = rail ? link.querySelector('.menu__label').textContent : '';
    }
  };
  const open = (on) => {
    side.classList.toggle('side--open', on);
    toggle.setAttribute('aria-expanded', String(on));
    show();
  };

  toggle.addEventListener('click', () => open(!side.classList.contains('side--open')));
  brand.addEventListener('click', () => {
    if (narrow.matches) {
      open(!side.classList.contains('side--open'));
      return;
    }
    folded = !folded;
    write(FOLDED, folded);
    show();
  });
  for (const group of groups) {
    group.querySelector('summary').addEventListener('click', (event) => {
      event.preventDefault();
      const name = group.dataset.menuGroup;
      closed = closed.includes(name) ? closed.filter((other) => other !== name) : [...closed, name];
      write(CLOSED, closed);
      show();
    });
  }
  side.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && side.classList.contains('side--open')) {
      open(false);
      toggle.focus();
    }
  });
  narrow.addEventListener('change', show);
  show();
})();

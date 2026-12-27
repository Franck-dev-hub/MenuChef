// Ctrl+K: goes to a page of the menu, or to an account.
(() => {
  const dialog = document.querySelector('[data-jump]');
  const input = dialog.querySelector('[data-jump-input]');
  const list = dialog.querySelector('[data-jump-list]');
  const status = dialog.querySelector('[data-jump-status]');
  const opener = document.querySelector('[data-jump-open]');
  const pages = [...document.querySelectorAll('[data-side-link]')].map((link) => ({
    label: link.querySelector('.menu__label').textContent,
    detail: 'Page',
    url: link.href,
  }));
  let chosen = 0;
  let timer = 0;
  let running = new AbortController();

  const choose = (index) => {
    const options = [...list.children];
    chosen = options.length ? (index + options.length) % options.length : 0;
    for (const [at, option] of options.entries()) {
      option.classList.toggle('jump__option--on', at === chosen);
      option.setAttribute('aria-selected', String(at === chosen));
    }
    input.setAttribute('aria-activedescendant', options[chosen]?.id ?? '');
    options[chosen]?.scrollIntoView({ block: 'nearest' });
  };
  const option = (result, index) => {
    const item = document.createElement('li');
    item.className = 'jump__option';
    item.id = `jump-${index}`;
    item.role = 'option';
    item.dataset.url = result.url;
    const detail = document.createElement('span');
    detail.className = 'layout__muted';
    detail.textContent = result.detail;
    item.append(result.label, detail);

    return item;
  };
  const show = (results, done) => {
    list.replaceChildren(...results.map(option));
    status.textContent = done && !results.length ? 'Nothing matches.' : '';
    // The pages stay first when the accounts arrive: so does a line already chosen.
    choose(done ? chosen : 0);
  };
  const search = async (words, matches) => {
    running = new AbortController();
    try {
      const url = `${dialog.dataset.jump}?${new URLSearchParams({ q: words })}`;
      const answer = await fetch(url, { signal: running.signal });
      if (!answer.ok) {
        throw new Error(String(answer.status));
      }
      show([...matches, ...(await answer.json())], true);
    } catch (error) {
      if (error.name !== 'AbortError') {
        status.textContent = 'The accounts could not be searched. Reload the page.';
      }
    }
  };
  const refresh = () => {
    clearTimeout(timer);
    running.abort();
    const words = input.value.trim();
    const matches = pages.filter(({ label }) => label.toLowerCase().includes(words.toLowerCase()));
    show(matches, false);
    if (words) {
      timer = setTimeout(() => search(words, matches), 200);
    }
  };
  const open = () => {
    input.value = '';
    refresh();
    dialog.showModal();
  };

  opener.addEventListener('click', open);
  document.addEventListener('keydown', (event) => {
    if (event.key.toLowerCase() !== 'k' || !(event.ctrlKey || event.metaKey) || event.altKey || event.shiftKey) {
      return;
    }
    event.preventDefault();
    if (dialog.open) {
      dialog.close();
    } else if (!document.querySelector('dialog[open]')) {
      open();
    }
  });
  input.addEventListener('input', refresh);
  input.addEventListener('keydown', (event) => {
    const step = { ArrowDown: 1, ArrowUp: -1 }[event.key];
    if (step) {
      event.preventDefault();
      choose(chosen + step);
    } else if (event.key === 'Enter' && list.children.length) {
      event.preventDefault();
      location.assign(list.children[chosen].dataset.url);
    }
  });
  list.addEventListener('click', (event) => {
    const target = event.target.closest('[data-url]');
    if (target) {
      location.assign(target.dataset.url);
    }
  });
  // A click on the backdrop lands on the dialog itself.
  dialog.addEventListener('click', (event) => {
    if (event.target === dialog) {
      dialog.close();
    }
  });
})();

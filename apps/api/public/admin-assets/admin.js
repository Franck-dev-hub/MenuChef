const all = (selector, root = document) => [...root.querySelectorAll(selector)];
const one = (selector, root = document) => root.querySelector(selector);

function dialogs() {
  for (const button of all('[data-dialog-open]')) {
    button.addEventListener('click', () => document.getElementById(button.dataset.dialogOpen).showModal());
  }
  for (const button of all('[data-dialog-close]')) {
    button.addEventListener('click', () => button.closest('dialog').close());
  }
  for (const input of all('[data-expect]')) {
    const submit = one('[data-expect-submit]', input.form);
    const check = () => {
      submit.disabled = input.value !== input.dataset.expect;
    };
    input.addEventListener('input', check);
    check();
  }
  // ?open=roles, from a row of the list: dropped from the URL, a reload must not open it again.
  const url = new URL(location.href);
  const asked = document.getElementById(url.searchParams.get('open') ?? '');
  if (asked instanceof HTMLDialogElement) {
    asked.showModal();
    url.searchParams.delete('open');
    history.replaceState(null, '', url);
  }
}

function notices() {
  for (const button of all('[data-notice-close]')) {
    button.addEventListener('click', () => button.closest('[data-notice]').remove());
  }
}

// A list follows its filters as they change, and the field keeps the focus.
function liveList() {
  const form = one('[data-live]');
  if (!form) {
    return;
  }
  let timer = 0;
  let running = new AbortController();
  const refresh = async () => {
    running.abort();
    running = new AbortController();
    const query = new URLSearchParams([...new FormData(form)].filter(([, value]) => value !== ''));
    const url = `${location.pathname}?${query}`;
    try {
      const answer = await fetch(url, { signal: running.signal });
      if (!answer.ok) {
        throw new Error(String(answer.status));
      }
      const page = new DOMParser().parseFromString(await answer.text(), 'text/html');
      one('[data-live-region]').replaceWith(one('[data-live-region]', page));
      // Outside the region: the export button never moves, its filters do.
      for (const [index, link] of all('[data-live-link]').entries()) {
        link.href = all('[data-live-link]', page)[index].getAttribute('href');
      }
      one('[data-live-status]').textContent = one('[data-live-count]').textContent;
      history.replaceState(null, '', url);
    } catch (error) {
      if (error.name !== 'AbortError') {
        location.assign(url);
      }
    }
  };
  form.addEventListener('input', (event) => {
    clearTimeout(timer);
    timer = setTimeout(refresh, event.target.type === 'search' ? 250 : 0);
  });
  form.addEventListener('submit', (event) => {
    event.preventDefault();
    clearTimeout(timer);
    refresh();
  });
}

function charts() {
  for (const form of all('[data-submit-on-change]')) {
    form.addEventListener('change', () => form.requestSubmit());
  }
}

function themes() {
  const buttons = all('[data-theme-choice]');
  const show = () => {
    for (const button of buttons) {
      const chosen = button.dataset.themeChoice === window.adminTheme.read();
      button.classList.toggle('button--ink', chosen);
      button.setAttribute('aria-pressed', String(chosen));
    }
  };
  for (const button of buttons) {
    button.addEventListener('click', () => {
      window.adminTheme.choose(button.dataset.themeChoice);
      show();
    });
  }
  show();
}

async function legalTexts() {
  const notice = one('[data-legal]');
  const language = notice.dataset.legal;
  // The same markers as .github/scripts/legal-placeholders.sh.
  const marker = /\[(To complete|À compléter)/;
  const legal = await fetch(`/i18n/legal/${language}.json`).then((answer) => (answer.ok ? answer.json() : {})).catch(() => ({}));
  for (const [page, text] of Object.entries(legal).filter(([, text]) => marker.test(JSON.stringify(text)))) {
    const link = document.createElement('a');
    link.className = 'link link--inherit';
    link.href = `/${language}/legal/${page}`;
    link.textContent = text.title ?? page;
    one('[data-legal-links]').append(link);
    notice.classList.remove('notice--hidden');
  }
}

dialogs();
notices();
liveList();
charts();
themes();
legalTexts();

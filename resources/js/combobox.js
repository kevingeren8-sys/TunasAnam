// <x-combobox>: type-to-search select backed by a JSON endpoint. Event delegation, so rows
// added later (e.g. barang masuk lines) work without extra setup.
const state = new WeakMap();

const parts = input => {
  const root = input.closest('[data-combobox]');
  return {
    root,
    input,
    hidden: root.querySelector('[data-combobox-value]'),
    list: root.querySelector('[data-combobox-list]'),
    status: root.querySelector('[data-combobox-status]'),
  };
};

const escapeHtml = text =>
  String(text ?? '').replace(/[&<>"']/g, ch => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[ch]);

// Fixed positioning lets the list escape scrollable containers such as .table-responsive.
const place = ({ input, list }) => {
  const rect = input.getBoundingClientRect();
  list.style.position = 'fixed';
  list.style.top = `${rect.bottom + 2}px`;
  list.style.left = `${rect.left}px`;
  list.style.width = `${Math.max(rect.width, 360)}px`;
  list.style.zIndex = 1090;
};

const close = ({ input, list }) => {
  list.classList.remove('show');
  input.setAttribute('aria-expanded', 'false');
  input.removeAttribute('aria-activedescendant');
};

// Screen readers follow the highlighted option through aria-activedescendant while focus stays in the input.
const highlight = (ctx, index) => {
  const s = state.get(ctx.input);
  const items = ctx.list.querySelectorAll('[data-index]');
  if (!items.length) return;
  s.active = (index + items.length) % items.length;
  items.forEach((item, i) => {
    item.classList.toggle('active', i === s.active);
    item.setAttribute('aria-selected', i === s.active ? 'true' : 'false');
  });
  items[s.active].scrollIntoView({ block: 'nearest' });
  ctx.input.setAttribute('aria-activedescendant', items[s.active].id);
};

const render = (ctx, results) => {
  const s = state.get(ctx.input);
  s.results = results;
  s.active = -1;
  ctx.input.removeAttribute('aria-activedescendant');
  ctx.list.innerHTML = results.length
    ? results
        .map(
          (r, i) => `<li role="none"><button type="button" tabindex="-1" role="option" aria-selected="false"
            id="${ctx.list.id}-${i}" class="dropdown-item d-flex flex-column align-items-start" data-index="${i}">
            <span>${escapeHtml(r.label)}</span>${r.detail ? `<small class="text-body-secondary">${escapeHtml(r.detail)}</small>` : ''}
          </button></li>`
        )
        .join('')
    : '<li role="none"><span class="dropdown-item-text text-body-secondary">Tidak ditemukan</span></li>';
  if (ctx.status) ctx.status.textContent = results.length ? `${results.length} hasil` : 'Tidak ditemukan';
  place(ctx);
  ctx.list.classList.add('show');
  ctx.input.setAttribute('aria-expanded', 'true');
};

// The list is fixed-positioned, so close it when the page scrolls or resizes under it.
['scroll', 'resize'].forEach(type =>
  window.addEventListener(
    type,
    event => {
      if (event.target?.closest?.('[data-combobox-list]')) return;
      document.querySelectorAll('[data-combobox-list].show').forEach(list => {
        close({ input: list.closest('[data-combobox]').querySelector('[data-combobox-input]'), list });
      });
    },
    true
  )
);

const search = ctx => {
  const s = state.get(ctx.input);
  clearTimeout(s.timer);
  s.timer = setTimeout(async () => {
    const url = new URL(ctx.root.dataset.url, window.location.origin);
    url.searchParams.set('q', ctx.input.value.trim());
    const token = ++s.token;
    try {
      const response = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
      if (!response.ok || token !== s.token) return;
      render(ctx, (await response.json()).results);
    } catch (e) {
      /* network hiccup: keep the field usable */
    }
  }, 200);
};

const choose = (ctx, result) => {
  ctx.hidden.value = result.id;
  ctx.input.value = result.label;
  state.get(ctx.input).chosen = result.label;
  close(ctx);
  ctx.root.dispatchEvent(new CustomEvent('combobox:select', { bubbles: true, detail: result }));
  if (ctx.root.hasAttribute('data-autosubmit')) ctx.hidden.form?.requestSubmit();
};

const init = input => {
  if (!state.has(input)) state.set(input, { results: [], active: -1, timer: null, token: 0, chosen: input.value });
  return parts(input);
};

document.addEventListener('focusin', event => {
  if (!event.target.matches('[data-combobox-input]')) return;
  const ctx = init(event.target);
  event.target.select();
  search(ctx);
});

document.addEventListener('input', event => {
  if (!event.target.matches('[data-combobox-input]')) return;
  const ctx = init(event.target);
  ctx.hidden.value = '';
  search(ctx);
});

document.addEventListener('keydown', event => {
  if (!event.target.matches('[data-combobox-input]')) return;
  const ctx = init(event.target);
  const s = state.get(event.target);

  if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
    event.preventDefault();
    if (!ctx.list.classList.contains('show')) return search(ctx);
    highlight(ctx, s.active + (event.key === 'ArrowDown' ? 1 : -1));
  } else if (event.key === 'Enter') {
    if (ctx.list.classList.contains('show')) {
      event.preventDefault();
      const result = s.results[s.active >= 0 ? s.active : 0];
      if (result) choose(ctx, result);
    }
  } else if (event.key === 'Escape') {
    close(ctx);
  }
});

document.addEventListener('mousedown', event => {
  const button = event.target.closest('[data-combobox-list] [data-index]');
  if (!button) return;
  event.preventDefault(); // keep focus in the input until the choice is made
  const input = button.closest('[data-combobox]').querySelector('[data-combobox-input]');
  const ctx = init(input);
  choose(ctx, state.get(input).results[Number(button.dataset.index)]);
});

document.addEventListener('focusout', event => {
  if (!event.target.matches('[data-combobox-input]')) return;
  const ctx = init(event.target);
  const s = state.get(event.target);
  setTimeout(() => close(ctx), 150);
  // Typed text that was never turned into a choice: put back the last chosen label.
  if (ctx.hidden.value && s.chosen) ctx.input.value = s.chosen;
});

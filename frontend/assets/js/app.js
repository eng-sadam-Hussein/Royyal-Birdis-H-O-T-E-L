/* Small helpers for all pages. Every form also works without this file. */
document.documentElement.classList.add('js');

// Menu button on phones
document.querySelectorAll('.nav-toggle').forEach((button) => {
  button.addEventListener('click', () => {
    const menu = document.getElementById(button.getAttribute('aria-controls'));
    const open = menu.classList.toggle('open');
    button.setAttribute('aria-expanded', String(open));
  });
});

// Tables on every device: when a table is too wide for its place, the rows become cards.
// Each cell then needs the name of its column.
document.querySelectorAll('.table-wrap').forEach((wrap) => {
  const names = [...wrap.querySelectorAll('thead th')].map((cell) => cell.textContent.trim());
  wrap.querySelectorAll('tbody tr').forEach((row) => {
    [...row.cells].forEach((cell, i) => { cell.dataset.label = names[i] || ''; });
  });
  const tooWide = () => wrap.scrollWidth > wrap.clientWidth + 1;
  let width = 0;
  const fit = () => {
    if (wrap.clientWidth === width) return;
    width = wrap.clientWidth;
    wrap.classList.remove('short', 'cards');
    if (tooWide()) wrap.classList.add('short');
    if (tooWide() || width < 480) wrap.classList.replace('short', 'cards') || wrap.classList.add('cards');
  };
  new ResizeObserver(fit).observe(wrap);
  document.fonts.ready.then(() => { width = 0; fit(); });
});

// Messages: close by hand; good news closes by itself
document.querySelectorAll('.toast').forEach((toast) => {
  toast.querySelector('.toast-close').addEventListener('click', () => toast.remove());
  if (toast.classList.contains('toast-success')) setTimeout(() => toast.remove(), 7000);
});

// Windows (dialogs)
document.querySelectorAll('[data-open]').forEach((button) => {
  button.addEventListener('click', () => document.getElementById(button.dataset.open).showModal());
});
document.querySelectorAll('[data-close]').forEach((button) => {
  button.addEventListener('click', () => button.closest('dialog').close());
});
document.querySelectorAll('dialog[data-open-now]').forEach((dialog) => dialog.showModal());

// Show or hide a password
document.querySelectorAll('input[type="password"]').forEach((input) => {
  const box = document.createElement('span');
  box.className = 'password-box';
  input.replaceWith(box);
  const button = document.createElement('button');
  button.type = 'button';
  button.textContent = 'Show';
  button.setAttribute('aria-label', 'Show password');
  button.addEventListener('click', () => {
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    button.textContent = show ? 'Hide' : 'Show';
    button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
  });
  box.append(input, button);
  if (input.autofocus) input.focus();
});

// Room type buttons on the home page
document.querySelectorAll('[data-filter-group]').forEach((group) => {
  group.addEventListener('click', (event) => {
    const chip = event.target.closest('[data-filter]');
    if (!chip) return;
    group.querySelectorAll('.chip').forEach((item) => item.classList.toggle('active', item === chip));
    document.querySelectorAll('.room-card').forEach((card) => {
      card.hidden = chip.dataset.filter !== '' && card.dataset.type !== chip.dataset.filter;
    });
  });
});

// Check-out is always after check-in
document.querySelectorAll('form').forEach((form) => {
  const from = form.elements.check_in;
  const to = form.elements.check_out;
  if (!from || !to) return;
  from.addEventListener('change', () => {
    if (!from.value) return;
    const next = new Date(from.value + 'T00:00:00Z');
    next.setUTCDate(next.getUTCDate() + 1);
    to.min = next.toISOString().slice(0, 10);
    if (!to.value || to.value < to.min) to.value = to.min;
  });
});

// Checks before sending: same passwords and picture size (PHP checks everything again)
document.querySelectorAll('form').forEach((form) => {
  form.addEventListener('input', (event) => {
    const field = event.target;
    if (field.type === 'file' && field.files[0]) {
      field.setCustomValidity(field.files[0].size > 2 * 1024 * 1024 ? 'The picture is too large. Use at most 2 MB.' : '');
    }
    form.querySelectorAll('[data-same-as]').forEach((repeat) => {
      const first = document.getElementById(repeat.dataset.sameAs);
      repeat.setCustomValidity(repeat.value && repeat.value !== first.value ? 'The two passwords are not the same.' : '');
    });
  });
});

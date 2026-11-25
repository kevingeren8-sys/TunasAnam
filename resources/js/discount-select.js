// <x-discount-select>: show the typed-percentage box for "Isi sendiri…", optionally submit on change.
document.addEventListener('change', event => {
  const wrapper = event.target.closest('[data-discount-select]');
  if (!wrapper) return;

  const select = wrapper.querySelector('select');
  const custom = wrapper.querySelector('[data-discount-custom]');
  const isCustom = select.value === 'custom';

  if (event.target === select) {
    custom.classList.toggle('d-none', !isCustom);
    if (isCustom) {
      custom.querySelector('input').focus();
      return;
    }
  }

  if (wrapper.hasAttribute('data-autosubmit')) {
    select.form.requestSubmit();
  }
});

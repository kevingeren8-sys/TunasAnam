import './discount-select';
import './combobox';

// Confirm before submitting forms marked with data-confirm (void, delete, etc.)
document.addEventListener('submit', event => {
  const message = event.target.dataset.confirm;
  if (message && !window.confirm(message)) {
    event.preventDefault();
  }
});

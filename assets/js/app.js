document.addEventListener('DOMContentLoaded', () => {
  const toggle = document.querySelector('[data-menu-toggle]');
  const menu = document.querySelector('[data-menu]');
  if (toggle && menu) {
    toggle.addEventListener('click', () => {
      const open = menu.classList.toggle('open');
      toggle.setAttribute('aria-expanded', String(open));
      toggle.setAttribute('aria-label', open ? 'Cerrar menú' : 'Abrir menú');
    });
  }

  document.querySelectorAll('input[type="file"][data-max-mb]').forEach(input => {
    input.addEventListener('change', () => {
      const maxBytes = Number(input.dataset.maxMb) * 1024 * 1024;
      const oversized = [...(input.files || [])].some(file => file.size > maxBytes);
      let message = input.parentElement.querySelector('[data-file-error]');
      if (!message) {
        message = document.createElement('p');
        message.dataset.fileError = 'true';
        message.className = 'file-note';
        input.insertAdjacentElement('afterend', message);
      }
      message.textContent = oversized ? `Cada archivo debe pesar ${input.dataset.maxMb} MB o menos.` : '';
      if (oversized) input.value = '';
    });
  });
});

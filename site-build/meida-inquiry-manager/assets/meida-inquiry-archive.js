(() => {
  function boot() {
    const fallback = document.querySelector('[data-meida-category-inquiry-fallback]');
    if (!fallback) return;

    if (document.querySelector('#inquiry-modal-content, #meida-inquiry-modal-form')) {
      fallback.remove();
      return;
    }

    const trigger = fallback.querySelector('#meida-category-inquiry-trigger');
    const dialog = fallback.querySelector('#meida-category-inquiry-dialog');
    const close = fallback.querySelector('#meida-category-inquiry-close');
    let opener = null;
    if (!trigger || !dialog || !close) return;

    function openDialog() {
      if (typeof dialog.showModal !== 'function') {
        window.location.href = '/contact-us/#contact-inquiry-map';
        return;
      }
      opener = document.activeElement;
      dialog.showModal();
      document.body.classList.add('meida-category-inquiry-open');
      dialog.querySelector('input:not([type="hidden"])')?.focus();
    }

    function closeDialog() {
      if (dialog.open) dialog.close();
    }

    trigger.addEventListener('click', openDialog);
    close.addEventListener('click', closeDialog);
    dialog.addEventListener('click', (event) => {
      if (event.target !== dialog) return;
      const rect = dialog.getBoundingClientRect();
      if (
        event.clientX < rect.left || event.clientX > rect.right ||
        event.clientY < rect.top || event.clientY > rect.bottom
      ) closeDialog();
    });
    dialog.addEventListener('close', () => {
      document.body.classList.remove('meida-category-inquiry-open');
      if (opener && typeof opener.focus === 'function') opener.focus();
    });
    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && dialog.open) closeDialog();
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot, { once: true });
  } else {
    boot();
  }
})();

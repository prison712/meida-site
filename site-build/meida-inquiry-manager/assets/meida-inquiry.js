(() => {
  const ENDPOINT = '/wp-json/meida/v1/inquiries';

  function setStatus(form, text, ok) {
    const status = form.querySelector('[data-meida-inquiry-status]');
    if (!status) return;
    status.hidden = false;
    status.textContent = text;
    status.dataset.state = ok ? 'ok' : 'error';
  }

  async function onSubmit(event) {
    const form = event.currentTarget;
    event.preventDefault();
    if (!form.reportValidity()) return;

    const submit = form.querySelector('[type="submit"]');
    if (submit) submit.disabled = true;

    const body = new FormData(form);
    const quantity = (body.get('quantity') || '').toString().trim();
    const project = (body.get('project') || body.get('type') || '').toString().trim();
    if (quantity || project) {
      const message = (body.get('message') || '').toString();
      const extras = [];
      if (project) extras.push('Project type: ' + project);
      if (quantity) extras.push('Estimated quantity: ' + quantity);
      body.set('message', extras.concat(['', message]).join('\n'));
    }

    try {
      const res = await fetch(ENDPOINT, {
        method: 'POST',
        body,
        credentials: 'same-origin',
      });
      const data = await res.json().catch(() => ({}));
      if (!res.ok) {
        setStatus(form, (data && data.message) || 'Submission failed. Please try again or use WhatsApp.', false);
        return;
      }
      setStatus(
        form,
        (data && data.message) || 'Inquiry received. Our team will contact you after review.',
        true
      );
      form.reset();
    } catch (_err) {
      setStatus(form, 'Network error. Please try again or use WhatsApp.', false);
    } finally {
      if (submit) submit.disabled = false;
    }
  }

  function bind(form) {
    if (!form || form.dataset.meidaInquiryBound === '1') return;
    form.dataset.meidaInquiryBound = '1';
    form.setAttribute('data-meida-inquiry-form', '');
    form.addEventListener('submit', onSubmit);
  }

  function boot() {
    document.querySelectorAll('[data-meida-inquiry-form], #meida-contact-html-form, #meida-inquiry-modal-form').forEach(bind);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();
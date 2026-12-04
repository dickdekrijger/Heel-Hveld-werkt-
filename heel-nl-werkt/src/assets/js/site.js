// Algemeen: mobiel menu en formulieren die naar /api/form gaan.
(() => {
  const header = document.getElementById('site-header');
  const toggle = header && header.querySelector('.menu-toggle');
  if (toggle) {
    toggle.addEventListener('click', () => {
      const open = header.classList.toggle('open');
      toggle.setAttribute('aria-expanded', String(open));
      toggle.setAttribute('aria-label', open ? 'Menu sluiten' : 'Menu openen');
    });
  }

  window.HNW = window.HNW || {};
  window.HNW.send = async (type, data) => {
    const res = await fetch('/api/form', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ type, ...data }),
    });
    const body = await res.json().catch(() => ({}));
    if (!res.ok) throw new Error(body.error || 'Er ging iets mis. Probeer het later nog eens.');
    return body;
  };

  const MESSAGES = {
    nieuwsbrief: 'Gelukt! Je staat op de lijst voor de nieuwsbrief.',
    werkgever: 'Dank je wel! We zetten je pagina klaar en nemen zo snel mogelijk contact met je op.',
    kennismaking: 'Dank je wel! We nemen contact op om de kennismaking te bevestigen.',
  };

  document.querySelectorAll('form.js-form').forEach((form) => {
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const msg = form.querySelector('[role=status]');
      const button = form.querySelector('button[type=submit]');
      const data = {};
      new FormData(form).forEach((value, key) => {
        if (data[key] !== undefined) data[key] = [].concat(data[key], value);
        else data[key] = value;
      });
      Object.assign(data, form.hnwExtra ? form.hnwExtra() : {});
      button.disabled = true;
      try {
        await window.HNW.send(form.dataset.type, data);
        msg.className = 'form-msg';
        msg.textContent = MESSAGES[form.dataset.type] || 'Verstuurd, dank je wel!';
        form.querySelectorAll('.js-hide-after').forEach((el) => { el.hidden = true; });
        form.reset();
      } catch (err) {
        msg.className = 'form-err';
        msg.textContent = err.message;
      } finally {
        msg.hidden = false;
        button.disabled = false;
      }
    });
  });
})();

// Voor gemeenten: live preview van de eigen vacaturebank en de kennismakings-wizard.
(() => {
  const $ = (id) => document.getElementById(id);
  let kind = 'stad';
  let color = '#22416F';
  const slugOf = (s) => s.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').split(/[-\s]/)[0].replace(/[^a-z0-9]/g, '');

  const preview = () => {
    const name = $('p-gem').value.trim() || 'jullie gemeente';
    const slug = slugOf(name) || 'jouwgemeente';
    const de = ['stad', 'gemeente'].includes(kind);
    $('p-domain').textContent = 'heel' + slug + 'werkt.nl';
    $('p-site').textContent = 'Heel ' + name.split('-')[0] + ' Werkt';
    $('p-for').textContent = 'Voor en door ' + name;
    $('p-for').style.color = color;
    $('p-swatch').style.background = color;
    $('p-btn').style.background = color;
    $('p-text').textContent = 'Alle banen, bijbanen, stages en vrijwilligerswerk uit ' + (de ? 'onze ' : 'ons ') + kind + ' op één plek.';
    $('p-res').textContent = ({ stad: 'Stadsgenoten', eiland: 'Eilandgenoten', dorp: 'Dorpsgenoten' }[kind] || 'Inwoners') + ' aan de slag bij het bedrijf om de hoek.';
  };
  $('p-gem').addEventListener('input', preview);
  document.querySelectorAll('#p-kinds button').forEach((b) => b.addEventListener('click', () => {
    kind = b.dataset.kind;
    document.querySelectorAll('#p-kinds button').forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
    preview();
  }));
  document.querySelectorAll('#p-colors button').forEach((b) => b.addEventListener('click', () => {
    color = b.dataset.c;
    document.querySelectorAll('#p-colors button').forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
    preview();
  }));
  preview();

  // Wizard
  const form = $('k-form');
  const steps = form.querySelectorAll('.js-step');
  const marks = document.querySelectorAll('#k-progress span');
  let step = 1;
  $('k-gem').value = $('p-gem').value;
  $('p-gem').addEventListener('change', () => { if (!$('k-gem').value) $('k-gem').value = $('p-gem').value; });
  const show = () => {
    steps.forEach((s) => { s.hidden = +s.dataset.step !== step; });
    marks.forEach((m, i) => m.classList.toggle('done', i < step));
    $('k-back').disabled = step === 1;
    $('k-next').hidden = step === 3;
    $('k-submit').hidden = step !== 3;
  };
  $('k-next').addEventListener('click', () => {
    const fields = [...steps[step - 1].querySelectorAll('input')];
    const bad = fields.find((f) => !f.checkValidity());
    if (bad) { bad.reportValidity(); return; }
    step += 1;
    show();
  });
  $('k-back').addEventListener('click', () => { step = Math.max(1, step - 1); show(); });
  show();
})();

// Blog: filteren op onderwerp en zoeken.
(() => {
  const posts = [...document.querySelectorAll('.js-post')];
  const pills = document.querySelectorAll('#blog-cats button');
  const q = document.getElementById('blog-q');
  let cat = 'Alle';
  const apply = () => {
    const term = q.value.trim().toLowerCase();
    let n = 0;
    posts.forEach((p) => {
      const ok = (cat === 'Alle' || p.dataset.cat === cat) && (!term || p.textContent.toLowerCase().includes(term));
      p.hidden = !ok;
      if (ok) n += 1;
    });
    document.getElementById('blog-leeg').hidden = n > 0;
  };
  pills.forEach((b) => b.addEventListener('click', () => {
    cat = b.dataset.cat;
    pills.forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
    apply();
  }));
  q.addEventListener('input', apply);
  document.getElementById('blog-reset').addEventListener('click', () => {
    q.value = '';
    pills[0].click();
  });
})();

// Reistijd-rekenhulp op de homepage.
(() => {
  const $ = (id) => document.getElementById(id);
  const cur = $('r-cur-in'), near = $('r-near-in'), days = $('r-days-in');
  if (!cur) return;
  const update = () => {
    const saved = Math.max(0, +cur.value - +near.value);
    const hours = Math.round((saved * 2 * +days.value * 46) / 60);
    $('r-cur').textContent = cur.value + ' min';
    $('r-near').textContent = near.value + ' min';
    $('r-days').textContent = days.value;
    $('r-hours').textContent = hours;
    $('r-workdays').textContent = Math.round(hours / 8);
  };
  [cur, near, days].forEach((el) => el.addEventListener('input', update));
  update();
})();

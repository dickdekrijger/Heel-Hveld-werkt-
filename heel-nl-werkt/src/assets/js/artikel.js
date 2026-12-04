// Artikel: tekstgrootte, delen en feedback.
(() => {
  const prose = document.getElementById('prose');
  let size = 19;
  const set = (d) => { size = Math.min(24, Math.max(16, size + d)); prose.style.fontSize = size + 'px'; };
  document.getElementById('a-min').addEventListener('click', () => set(-1));
  document.getElementById('a-plus').addEventListener('click', () => set(1));
  const url = encodeURIComponent(location.href);
  document.getElementById('deel-li').href = 'https://www.linkedin.com/sharing/share-offsite/?url=' + url;
  document.getElementById('deel-wa').href = 'https://wa.me/?text=' + encodeURIComponent(document.title + ' ') + url;
  document.querySelectorAll('#feedback button').forEach((b) => b.addEventListener('click', () => {
    window.HNW.send('feedback', { pagina: location.pathname, antwoord: b.dataset.v }).catch(() => {});
    document.getElementById('feedback').hidden = true;
    document.getElementById('feedback-dank').hidden = false;
  }));
})();

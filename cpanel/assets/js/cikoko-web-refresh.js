(() => {
  const more = document.querySelector('.ck-web-more');
  if (more) {
    document.addEventListener('click', (event) => {
      if (!more.contains(event.target)) more.open = false;
    });
    more.querySelectorAll('a').forEach((link) => {
      link.addEventListener('click', () => { more.open = false; });
    });
    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && more.open) {
        more.open = false;
        more.querySelector('summary')?.focus();
      }
    });
  }

  const revealAnchor = () => {
    let id;
    try { id = decodeURIComponent(window.location.hash.slice(1)); }
    catch { return; }
    const destination = document.getElementById(id);
    const group = destination?.closest('details.ck-web-secondary');
    if (group && !group.open) {
      group.open = true;
      requestAnimationFrame(() => destination.scrollIntoView());
    }
  };
  revealAnchor();
  window.addEventListener('hashchange', revealAnchor);
  document.querySelectorAll('a[href*="#"]').forEach((link) => {
    link.addEventListener('click', () => {
      if (link.pathname === location.pathname && link.hash === location.hash) revealAnchor();
    });
  });
})();

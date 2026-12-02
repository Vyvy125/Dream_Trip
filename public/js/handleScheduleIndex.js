(() => {
  const SCROLL_KEY = 'dt_schedule_quick_filter_scroll_y';

  const navEntry = performance.getEntriesByType && performance.getEntriesByType('navigation')[0];
  const isBrowserReload = navEntry
    ? navEntry.type === 'reload'
    : (performance.navigation && performance.navigation.type === 1);

  if (isBrowserReload) {
    sessionStorage.removeItem(SCROLL_KEY);
    if ('scrollRestoration' in history) {
      history.scrollRestoration = 'manual';
    }
    window.scrollTo(0, 0);
    return;
  }

  const savedY = sessionStorage.getItem(SCROLL_KEY);
  if (savedY !== null) {
    sessionStorage.removeItem(SCROLL_KEY);
    const targetY = parseInt(savedY, 10);
    if (!Number.isNaN(targetY) && targetY > 0) {
      if ('scrollRestoration' in history) {
        history.scrollRestoration = 'manual';
      }
      const restore = () => window.scrollTo({ top: targetY, left: 0, behavior: 'instant' });
      restore();
      requestAnimationFrame(restore);
      window.addEventListener('load', restore, { once: true });
    }
  }

  document.addEventListener('click', (e) => {
    const filterLink = e.target.closest('.quick-filter-card a, .filter-chip, .filter-type-card');
    if (!filterLink) return;
    const currentY = Math.round(window.scrollY || window.pageYOffset || document.documentElement.scrollTop || 0);
    sessionStorage.setItem(SCROLL_KEY, String(currentY));
  }, true);
})();
document.addEventListener('DOMContentLoaded', () => {
  const pills = document.querySelectorAll('#newsCatsNav .news-cat-pill');
  const showcase = document.getElementById('newsShowcase');

  pills.forEach((pill) => {
    pill.addEventListener('click', () => {
      pills.forEach((item) => item.classList.remove('is-active'));
      pill.classList.add('is-active');
    });
  });

  const params = new URLSearchParams(window.location.search);
  const currentCat = params.get('category');
  if (currentCat && currentCat !== 'all' && showcase) {
    showcase.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }
});
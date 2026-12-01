document.addEventListener('DOMContentLoaded', () => {
  document.addEventListener('click', (e) => {
    const btn = e.target.closest('.js-fav-btn, .tour-heart-btn, .fav-heart-btn');
    if (!btn) return;

    // Chỉ đổi màu đỏ trái tim ngay khi bấm, vẫn cho form POST về PHP lưu database
    const willBeActive = !btn.classList.contains('is-active');
    btn.classList.toggle('is-active', willBeActive);

    const icon = btn.querySelector('i');
    if (icon) {
      icon.classList.toggle('fa-solid', willBeActive);
      icon.classList.toggle('fa-regular', !willBeActive);
    }
  });
});
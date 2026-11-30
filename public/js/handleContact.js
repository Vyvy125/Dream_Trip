document.addEventListener('DOMContentLoaded', () => {
  const successAlert = document.getElementById('contactSuccessAlert');
  if (successAlert) {
    successAlert.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }

  // Accordion câu hỏi thường gặp
  document.querySelectorAll('.contact-faq-item__btn').forEach((btn) => {
    btn.addEventListener('click', () => {
      const item = btn.closest('.contact-faq-item');
      if (!item) return;
      const isOpen = item.classList.toggle('is-open');
      btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });
  });

  // Phóng to / thu nhỏ bản đồ vị trí
  const mapCanvas = document.getElementById('contactMapCanvas');
  const pin = mapCanvas ? mapCanvas.querySelector('.contact-map-pin') : null;
  const zoomIn = document.getElementById('mapZoomIn');
  const zoomOut = document.getElementById('mapZoomOut');
  let scale = 1;

  const applyScale = () => {
    if (!pin) return;
    pin.style.transform = `translate(-50%, -50%) scale(${scale.toFixed(2)})`;
  };

  if (zoomIn) {
    zoomIn.addEventListener('click', () => {
      scale = Math.min(1.35, scale + 0.15);
      applyScale();
    });
  }

  if (zoomOut) {
    zoomOut.addEventListener('click', () => {
      scale = Math.max(0.85, scale - 0.15);
      applyScale();
    });
  }
});
document.addEventListener('DOMContentLoaded', () => {
  // 2. Mở form viết đánh giá khi bấm "Gửi đánh giá ngay"
  const openBtn  = document.getElementById('rvOpenFormBtn');
  const writeBox = document.getElementById('rvWriteBox');
  if (openBtn && writeBox) {
    openBtn.addEventListener('click', () => {
      writeBox.classList.add('is-open');
      writeBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
      const nameInput = writeBox.querySelector('input[name="author_name"]');
      if (nameInput) nameInput.focus();
    });
  }

  // 3. Chọn sao 1..5 trên form viết đánh giá
  const starBtns    = document.querySelectorAll('#rvStarPicker .rv-pick-star');
  const ratingInput = document.getElementById('rvRatingValue');
  const pickText    = document.getElementById('rvPickText');

  const paintStars = (val, cls) => {
    starBtns.forEach((btn) => {
      const n = Number(btn.dataset.value || 0);
      btn.classList.toggle(cls, n <= val);
    });
  };

  starBtns.forEach((btn) => {
    const val = Number(btn.dataset.value || 5);
    btn.addEventListener('mouseenter', () => paintStars(val, 'is-hover'));
    btn.addEventListener('mouseleave', () => starBtns.forEach((b) => b.classList.remove('is-hover')));
    btn.addEventListener('click', () => {
      if (ratingInput) ratingInput.value = String(val);
      if (pickText) pickText.textContent = `${val} sao`;
      paintStars(val, 'is-selected');
    });
  });

  // 4. Nút "Hữu ích" lưu tăng trên DB
  // Nút "Hữu ích": hiện số tăng ngay lập tức + chỉ cho bấm tối đa 1 lần/bài
  document.querySelectorAll('.rv-helpful-btn').forEach((btn) => {
    const id = btn.dataset.reviewId || '';
    const storageKey = `dreamtrip_helpful_${id}`;
    const numEl = btn.querySelector('.js-helpful-num');

    const lockButton = (countValue) => {
      if (numEl && typeof countValue === 'number' && !Number.isNaN(countValue)) {
        numEl.textContent = String(countValue);
      }
      btn.dataset.voted = '1';
      btn.disabled = true;
      btn.setAttribute('aria-pressed', 'true');
      btn.classList.add('is-liked', 'is-voted');
      if (id) {
        try {
          localStorage.setItem(storageKey, '1');
        } catch (_) {}
      }
    };

    let alreadyVoted = btn.dataset.voted === '1';
    if (!alreadyVoted && id) {
      try {
        alreadyVoted = localStorage.getItem(storageKey) === '1';
      } catch (_) {}
    }

    if (alreadyVoted) {
      const currentNum = numEl ? Number(numEl.textContent || 0) : 0;
      lockButton(currentNum);
      return;
    }

    btn.addEventListener('click', async () => {
      if (!id || btn.dataset.voted === '1' || btn.dataset.locked === '1') return;
      btn.dataset.locked = '1';

      const prevNum = numEl ? Math.max(0, Number(numEl.textContent || 0)) : 0;
      const optimisticNum = prevNum + 1;

      // Hiện số tăng ngay lập tức khi vừa click
      lockButton(optimisticNum);

      try {
        const body = new URLSearchParams({ id });
        const res = await fetch('index.php?controller=Review&action=helpful', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body: body.toString(),
        });

        const rawText = await res.text();
        const data = JSON.parse(rawText);

        if (res.ok && data && data.ok && typeof data.helpful_count === 'number') {
          if (numEl) numEl.textContent = String(data.helpful_count);
        } else {
          throw new Error('Invalid helpful response');
        }
      } catch (_) {
        btn.dataset.voted = '0';
        btn.dataset.locked = '0';
        btn.disabled = false;
        btn.setAttribute('aria-pressed', 'false');
        btn.classList.remove('is-liked', 'is-voted');
        if (numEl) numEl.textContent = String(prevNum);
        try {
          localStorage.removeItem(storageKey);
        } catch (_) {}
      }
    });
  });
});
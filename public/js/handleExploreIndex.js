(() => {
  const form = document.getElementById('dtExploreFilterForm');
  if (!form) return;

  const SCROLL_KEY = 'dt_explore_filter_scroll_y';

  // Khôi phục vị trí cuộn chỉ khi vừa lọc/chọn xong (không áp dụng khi bấm nút Reload trình duyệt)
  const savedScrollY = sessionStorage.getItem(SCROLL_KEY);
  if (savedScrollY !== null) {
    sessionStorage.removeItem(SCROLL_KEY);
    const targetY = parseInt(savedScrollY, 10);
    if (!Number.isNaN(targetY) && targetY > 0) {
      if ('scrollRestoration' in history) {
        history.scrollRestoration = 'manual';
      }
      requestAnimationFrame(() => {
        window.scrollTo({ top: targetY, left: 0, behavior: 'instant' });
      });
    }
  }

  let destinationsByRegion = {};
  const dataEl = document.getElementById('dtExploreDestinationsData');
  if (dataEl) {
    try {
      destinationsByRegion = JSON.parse(dataEl.textContent || '{}');
    } catch (_) {
      destinationsByRegion = {};
    }
  }

  const regionInput   = document.getElementById('dtExploreRegionInput');
  const destInput     = document.getElementById('dtExploreDestInput');
  const priceInput    = document.getElementById('dtExplorePriceInput');
  const durationInput = document.getElementById('dtExploreDurationInput');
  const sortInput     = document.getElementById('dtExploreSortInput');

  const regionLabel   = document.getElementById('dtRegionLabel');
  const destLabel     = document.getElementById('dtDestLabel');
  const priceLabel    = document.getElementById('dtPriceLabel');
  const durationLabel = document.getElementById('dtDurationLabel');
  const sortLabel     = document.getElementById('dtSortLabel');

  const regionMenu   = document.getElementById('dtRegionMenu');
  const destMenu     = document.getElementById('dtDestMenu');
  const priceMenu    = document.getElementById('dtPriceMenu');
  const durationMenu = document.getElementById('dtDurationMenu');
  const sortMenu     = document.getElementById('dtSortMenu');

  const tabs = document.querySelectorAll('.dt-exp-tab');

  const escapeAttr = (str) =>
    String(str).replace(/&/g, '&').replace(/"/g, '"').replace(/</g, '<');

  const submitWithResetPage = () => {
    sessionStorage.setItem(SCROLL_KEY, String(Math.round(window.scrollY || window.pageYOffset || 0)));

    let pageInput = form.querySelector('input[name="page"]');
    if (!pageInput) {
      pageInput = document.createElement('input');
      pageInput.type = 'hidden';
      pageInput.name = 'page';
      form.appendChild(pageInput);
    }
    pageInput.value = '1';
    form.submit();
  };

  const renderDestinationMenu = (regionKey, selectedDest = '') => {
    if (!destMenu) return;
    const list = destinationsByRegion[regionKey] || destinationsByRegion.all || [];
    const items = [
      { value: '', label: 'Tất cả địa điểm' },
      ...list.map((d) => ({ value: d, label: d })),
    ];

    destMenu.innerHTML = items
      .map((item) => {
        const isSel = item.value === selectedDest;
        return `
          <button
            type="button"
            class="dt-exp-dd__item ${isSel ? 'is-selected' : ''}"
            data-value="${escapeAttr(item.value)}"
            data-label="${escapeAttr(item.label)}"
          >
            <span class="dt-exp-dd__radio"></span>
            <span>${escapeAttr(item.label)}</span>
          </button>
        `;
      })
      .join('');

    const matched = items.find((i) => i.value === selectedDest);
    if (destLabel) {
      destLabel.textContent = matched ? matched.label : 'Tất cả địa điểm';
    }
    if (destInput) {
      destInput.value = matched ? matched.value : '';
    }
  };

  const bindMenuSelection = (menuEl, inputEl, labelEl, fallbackLabel) => {
    if (!menuEl) return;
    menuEl.addEventListener('click', (e) => {
      const btn = e.target.closest('.dt-exp-dd__item');
      if (!btn) return;
      const val = btn.dataset.value ?? '';
      const lbl = btn.dataset.label || fallbackLabel;
      if (inputEl) inputEl.value = val;
      if (labelEl) labelEl.textContent = lbl;
      submitWithResetPage();
    });
  };

  document.querySelectorAll('.dt-exp-dd').forEach((dd) => {
    const trigger = dd.querySelector('.dt-exp-dd__trigger');
    const menu = dd.querySelector('.dt-exp-dd__menu');
    if (!trigger || !menu) return;

    trigger.addEventListener('click', (e) => {
      e.preventDefault();
      e.stopPropagation();
      const willOpen = !menu.classList.contains('is-open');
      document.querySelectorAll('.dt-exp-dd__menu.is-open').forEach((m) => m.classList.remove('is-open'));
      document
        .querySelectorAll('.dt-exp-dd__trigger[aria-expanded="true"]')
        .forEach((t) => t.setAttribute('aria-expanded', 'false'));

      if (willOpen) {
        menu.classList.add('is-open');
        trigger.setAttribute('aria-expanded', 'true');
      }
    });
  });

  document.addEventListener('click', () => {
    document.querySelectorAll('.dt-exp-dd__menu.is-open').forEach((m) => m.classList.remove('is-open'));
    document
      .querySelectorAll('.dt-exp-dd__trigger[aria-expanded="true"]')
      .forEach((t) => t.setAttribute('aria-expanded', 'false'));
  });

  if (regionMenu) {
    regionMenu.addEventListener('click', (e) => {
      const btn = e.target.closest('.dt-exp-dd__item');
      if (!btn) return;
      const val = btn.dataset.value || 'all';
      const lbl = btn.dataset.label || 'Tất cả miền';
      if (regionInput) regionInput.value = val;
      if (regionLabel) regionLabel.textContent = lbl;
      renderDestinationMenu(val, '');
      submitWithResetPage();
    });
  }

  bindMenuSelection(destMenu, destInput, destLabel, 'Tất cả địa điểm');
  bindMenuSelection(priceMenu, priceInput, priceLabel, 'Tất cả mức giá');
  bindMenuSelection(durationMenu, durationInput, durationLabel, 'Tất cả thời gian');
  bindMenuSelection(sortMenu, sortInput, sortLabel, 'Phổ biến nhất');

  tabs.forEach((tab) => {
    tab.addEventListener('click', () => {
      const reg = tab.dataset.region || 'all';
      if (regionInput) regionInput.value = reg;
      renderDestinationMenu(reg, '');
      submitWithResetPage();
    });
  });

  document.querySelectorAll('.dt-exp-card__fav').forEach((btn) => {
    btn.addEventListener('click', () => {
      const next = !btn.classList.contains('is-active');
      btn.classList.toggle('is-active', next);
      const icon = btn.querySelector('i');
      if (icon) {
        icon.classList.toggle('fa-solid', next);
        icon.classList.toggle('fa-regular', !next);
      }
    });
  });
})();
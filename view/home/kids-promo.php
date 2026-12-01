<?php
$tours = is_array($tours ?? null) ? $tours : [];
$promoBannerImg = is_file(__DIR__ . '/../../public/images/slide/kids-promo-top.jpg')
  ? 'public/images/slide/kids-promo-top.jpg'
  : 'public/images/slide/slide.jpg';
?>
<section class="dt-kids-page">
  <div class="dt-kids-wrap">
    <div class="dt-kids-breadcrumb">
      <a href="index.php?controller=Home&action=index">Trang chủ</a>
      <span>></span>
      <span>Ưu đãi cho trẻ em</span>
    </div>

    <div class="dt-kids-hero-banner" style="background-image: url('<?= htmlspecialchars($promoBannerImg) ?>');">
      <div class="dt-kids-hero-content">
        <h2>Cùng bé khám phá <span>Ưu đãi ngập tràn</span></h2>
        <p>Áp dụng khi đặt từ nút ưu đãi • Trẻ em giảm thêm khi tăng số lượng</p>
      </div>
    </div>

    <!-- Tab miền + 4 bộ lọc xổ xuống -->
    <div class="dt-kids-toolbar">
      <div class="dt-kids-regions">
        <button type="button" class="dt-reg-btn is-active" data-region="all">Tất cả</button>
        <button type="button" class="dt-reg-btn" data-region="bac">Miền Bắc</button>
        <button type="button" class="dt-reg-btn" data-region="trung">Miền Trung</button>
        <button type="button" class="dt-reg-btn" data-region="nam">Miền Nam</button>
      </div>

      <div class="dt-kids-filters">
        <select id="filterTime" class="dt-filter-select" aria-label="Thời gian">
          <option value="all">Thời gian</option>
          <option value="all">Tất cả thời gian</option>
          <option value="m1_3">Tháng 1 – Tháng 3</option>
          <option value="m4_6">Tháng 4 – Tháng 6</option>
          <option value="m7_9">Tháng 7 – Tháng 9</option>
          <option value="m10_12">Tháng 10 – Tháng 12</option>
          <option value="d1_2">Tour 1–2 ngày</option>
          <option value="d3_4">Tour 3–4 ngày</option>
          <option value="d5_up">Tour từ 5 ngày trở lên</option>
        </select>

        <select id="filterPrice" class="dt-filter-select" aria-label="Mức giá">
          <option value="all">Mức giá</option>
          <option value="all">Tất cả mức giá</option>
          <option value="under_1m">Dưới 1.000.000đ</option>
          <option value="1m_2m">1.000.000đ – 2.000.000đ</option>
          <option value="2m_3m">2.000.000đ – 3.000.000đ</option>
          <option value="3m_5m">3.000.000đ – 5.000.000đ</option>
          <option value="over_5m">Trên 5.000.000đ</option>
        </select>

        <select id="filterAge" class="dt-filter-select" aria-label="Độ tuổi trẻ">
          <option value="all">Độ tuổi trẻ</option>
          <option value="all">Tất cả độ tuổi</option>
          <option value="under_2">Trẻ dưới 2 tuổi</option>
          <option value="2_5">Trẻ từ 2–5 tuổi</option>
          <option value="6_11">Trẻ từ 6–11 tuổi</option>
          <option value="12_up">Trẻ từ 12 tuổi trở lên</option>
        </select>

        <select id="sortTours" class="dt-filter-select" aria-label="Sắp xếp">
          <option value="popular">Sắp xếp</option>
          <option value="popular">Phổ biến nhất</option>
          <option value="newest">Mới nhất</option>
          <option value="price_asc">Giá thấp đến cao</option>
          <option value="price_desc">Giá cao đến thấp</option>
          <option value="rating_desc">Đánh giá cao nhất</option>
          <option value="discount_desc">Ưu đãi nhiều nhất</option>
        </select>
      </div>
    </div>

    <!-- Danh sách tour -->
    <div id="kidsTourGrid" class="dt-kids-grid">
      <?php foreach ($tours as $idx => $t):
        $id = (int) ($t['id'] ?? ($idx + 1));
        $title = (string) ($t['title'] ?? $t['name'] ?? 'Tour du lịch');
        $price = (float) ($t['price'] ?? 2500000);
        $oldPrice = (float) ($t['old_price'] ?? round($price * 1.4));
        $discount = $oldPrice > $price ? (int) round((($oldPrice - $price) / $oldPrice) * 100) : 30;
        $duration = (string) ($t['duration'] ?? '3 ngày 2 đêm');
        $depart = (string) ($t['departure_location'] ?? 'TP.HCM');
        $rating = (float) ($t['rating'] ?? 4.8);
        $regionRaw = strtolower((string) ($t['region'] ?? $t['area'] ?? ''));
        $region = str_contains($regionRaw, 'bắc') || str_contains($regionRaw, 'bac') ? 'bac'
          : (str_contains($regionRaw, 'trung') ? 'trung' : (str_contains($regionRaw, 'nam') ? 'nam' : ['bac', 'trung', 'nam'][$idx % 3]));

        preg_match('/(\d+)\s*ngày/i', $duration, $mDays);
        $daysNum = isset($mDays[1]) ? (int) $mDays[1] : 3;
        $dayBucket = $daysNum <= 2 ? 'd1_2' : ($daysNum <= 4 ? 'd3_4' : 'd5_up');

        $rawImg = trim((string) ($t['image'] ?? ''));
        $imgUrl = $rawImg !== '' && preg_match('#^(https?://|public/)#i', $rawImg)
          ? $rawImg
          : ($rawImg !== '' && is_file(__DIR__ . '/../../public/images/tours/' . $rawImg)
            ? 'public/images/tours/' . rawurlencode($rawImg)
            : 'public/images/tours/halong.jpg');

        // Truyền promo=kids vì người dùng vào từ trang ưu đãi của nút Ảnh 1
        $checkoutHref = 'index.php?controller=Booking&action=checkout&tour_id=' . $id . '&promo=kids';
      ?>
        <article class="dt-kids-card"
          data-region="<?= $region ?>"
          data-price="<?= (int) $price ?>"
          data-days="<?= $dayBucket ?>"
          data-discount="<?= $discount ?>"
          data-rating="<?= $rating ?>"
          data-order="<?= $idx ?>">
          <div class="dt-kids-card__thumb">
            <img src="<?= htmlspecialchars($imgUrl) ?>" alt="<?= htmlspecialchars($title) ?>">
            <span class="dt-kids-badge">-<?= $discount ?>%</span>
          </div>
          <div class="dt-kids-card__body">
            <h3><?= htmlspecialchars($title) ?></h3>
            <p class="dt-kids-meta"><?= htmlspecialchars($duration) ?> | Khởi hành: <?= htmlspecialchars($depart) ?></p>
            <div class="dt-kids-footer">
              <div>
                <span class="dt-kids-old"><?= number_format($oldPrice, 0, ',', '.') . 'đ' ?></span>
                <strong class="dt-kids-price"><?= number_format($price, 0, ',', '.') . 'đ' ?></strong>
              </div>
              <a href="<?= htmlspecialchars($checkoutHref) ?>" class="dt-kids-book-btn">Đặt tour →</a>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<script>
(() => {
  const grid = document.getElementById('kidsTourGrid');
  if (!grid) return;
  const cards = Array.from(grid.querySelectorAll('.dt-kids-card'));
  let activeRegion = 'all';

  document.querySelectorAll('.dt-reg-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.dt-reg-btn').forEach(b => b.classList.remove('is-active'));
      btn.classList.add('is-active');
      activeRegion = btn.dataset.region || 'all';
      applyFilters();
    });
  });

  ['filterTime', 'filterPrice', 'filterAge', 'sortTours'].forEach(id => {
    const el = document.getElementById(id);
    if (el) el.addEventListener('change', applyFilters);
  });

  function matchPrice(price, range) {
    if (range === 'all') return true;
    if (range === 'under_1m') return price < 1000000;
    if (range === '1m_2m') return price >= 1000000 && price <= 2000000;
    if (range === '2m_3m') return price > 2000000 && price <= 3000000;
    if (range === '3m_5m') return price > 3000000 && price <= 5000000;
    if (range === 'over_5m') return price > 5000000;
    return true;
  }

  function applyFilters() {
    const timeVal = document.getElementById('filterTime')?.value || 'all';
    const priceVal = document.getElementById('filterPrice')?.value || 'all';
    const sortVal = document.getElementById('sortTours')?.value || 'popular';

    const visible = [];
    cards.forEach(card => {
      const reg = card.dataset.region;
      const price = Number(card.dataset.price || 0);
      const days = card.dataset.days;

      const okRegion = activeRegion === 'all' || reg === activeRegion;
      const okPrice = matchPrice(price, priceVal);
      const okTime = timeVal === 'all' || timeVal.startsWith('m') || days === timeVal;

      const show = okRegion && okPrice && okTime;
      card.style.display = show ? '' : 'none';
      if (show) visible.push(card);
    });

    visible.sort((a, b) => {
      if (sortVal === 'price_asc') return Number(a.dataset.price) - Number(b.dataset.price);
      if (sortVal === 'price_desc') return Number(b.dataset.price) - Number(a.dataset.price);
      if (sortVal === 'rating_desc') return Number(b.dataset.rating) - Number(a.dataset.rating);
      if (sortVal === 'discount_desc') return Number(b.dataset.discount) - Number(a.dataset.discount);
      if (sortVal === 'newest') return Number(b.dataset.order) - Number(a.dataset.order);
      return Number(a.dataset.order) - Number(b.dataset.order);
    });

    visible.forEach(c => grid.appendChild(c));
  }
})();
</script>
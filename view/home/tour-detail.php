<?php
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

$tourId = (int) ($tour['id'] ?? ($_GET['id'] ?? 0));
$title = (string) ($tour['title'] ?? $tour['name'] ?? 'Tour du lịch');
$destination = (string) ($tour['destination'] ?? 'Việt Nam');
$departure = (string) ($tour['departure_location'] ?? $tour['departure'] ?? 'TP. Hồ Chí Minh');
$duration = (string) ($tour['duration'] ?? '3 ngày 2 đêm');
$groupSize = (string) ($tour['group_size'] ?? '1 - 30 khách');
$rating = number_format((float) ($tour['rating'] ?? 4.8), 1);
$reviewsCount = number_format((int) ($tour['reviews_count'] ?? 1250), 0, ',', '.');
$bookedText = (string) ($tour['booked_count'] ?? '12.5k+');

$priceNum = is_numeric($tour['price'] ?? null) ? (float) $tour['price'] : 3500000.0;
$priceFormatted = number_format($priceNum, 0, ',', '.') . 'đ';

$oldPriceNum = is_numeric($tour['old_price'] ?? null) && (float) $tour['old_price'] > $priceNum
  ? (float) $tour['old_price']
  : round($priceNum * 1.2);
$oldPriceFormatted = number_format($oldPriceNum, 0, ',', '.') . 'đ';
$discountPercent = $oldPriceNum > 0 ? (int) round((($oldPriceNum - $priceNum) / $oldPriceNum) * 100) : 17;

$desc = trim((string) ($tour['description'] ?? ''));
if ($desc === '') {
  $desc = 'Khám phá điểm đến tuyệt đẹp cùng hành trình được thiết kế tối ưu, dịch vụ chu đáo và trải nghiệm trọn vẹn cùng DREAMTRIP.';
}

$resolveTourImg = function (string $raw): string {
  $trimmed = trim($raw);
  if ($trimmed === '') return 'public/images/tours/halong.jpg';
  if (preg_match('#^(https?://|public/)#i', $trimmed)) return $trimmed;
  $rel = 'public/images/tours/' . rawurlencode($trimmed);
  return is_file(__DIR__ . '/../../public/images/tours/' . $trimmed) ? $rel : 'public/images/tours/halong.jpg';
};

$mainImg = $resolveTourImg((string) ($tour['image'] ?? $tour['image_url'] ?? ''));
$gallery = array_values(array_unique(array_filter([
  $mainImg,
  'public/images/tours/danang.jpg',
  'public/images/tours/halong.jpg',
  'public/images/tours/phuquoc.jpg',
], function ($p) {
  return is_string($p) && $p !== '' && is_file(__DIR__ . '/../../' . $p);
})));
if (empty($gallery)) {
  $gallery = [$mainImg];
}

$isFav = !empty($isFavorite);
$currentDetailUrl = $_SERVER['REQUEST_URI'] ?? ('index.php?controller=Tour&action=detail&id=' . $tourId);
if (!is_string($currentDetailUrl) || $currentDetailUrl === '' || preg_match('#^(https?:)?//#i', $currentDetailUrl)) {
  $currentDetailUrl = 'index.php?controller=Tour&action=detail&id=' . $tourId;
}

$checkoutUrl = $checkoutUrl ?? ('index.php?controller=Booking&action=checkout&tour_id=' . $tourId);

$sampleReviews = $reviews ?? [
  [
    'name'    => 'Nguyễn Thảo Anh',
    'stars'   => 5,
    'comment' => 'Tour rất tuyệt vời! Dịch vụ chuyên nghiệp, hướng dẫn viên thân thiện. Chắc chắn sẽ quay lại!',
    'avatar'  => 'public/images/avatars/avatar-1.jpg',
  ],
  [
    'name'    => 'Trần Minh Quân',
    'stars'   => 5,
    'comment' => 'Lịch trình hợp lý, cảnh đẹp mê ly. Giá cả cũng rất hợp lý nữa!',
    'avatar'  => 'public/images/avatars/avatar-2.jpg',
  ],
  [
    'name'    => 'Phạm Hoài An',
    'stars'   => 5,
    'comment' => 'Một chuyến đi đáng nhớ cùng DREAMTRIP ❤️',
    'avatar'  => 'public/images/avatars/avatar-3.jpg',
  ],
];
?>

<section class="dt-detail-page">
  <div class="dt-detail-container">
    <!-- Breadcrumb -->
    <nav class="dt-breadcrumb" aria-label="Breadcrumb">
      <a href="index.php?controller=Home&action=index"><i class="fa-solid fa-house"></i> Trang chủ</a>
      <span>></span>
      <a href="index.php?controller=Explore&action=index">Tour du lịch</a>
      <span>></span>
      <span class="dt-breadcrumb__current"><?= htmlspecialchars($title) ?></span>
    </nav>

    <!-- Khối trên: Gallery trái + Thông tin & nút thanh toán phải -->
    <div class="dt-detail-top">
      <div class="dt-gallery">
        <div class="dt-gallery__stage">
          <img
            id="dtMainGalleryImg"
            src="<?= htmlspecialchars($gallery[0]) ?>"
            alt="<?= htmlspecialchars($title) ?>"
          >

          <form
            method="POST"
            action="index.php?controller=Tour&action=toggleFavorite"
            class="dt-gallery__fav-form"
          >
            <input type="hidden" name="tour_id" value="<?= $tourId ?>">
            <input type="hidden" name="return_url" value="<?= htmlspecialchars($currentDetailUrl, ENT_QUOTES, 'UTF-8') ?>">
            <button
              type="submit"
              class="dt-gallery__fav-btn js-fav-btn <?= $isFav ? 'is-active' : '' ?>"
              aria-label="Yêu thích tour"
              title="<?= $isFav ? 'Bỏ yêu thích' : 'Thêm vào yêu thích' ?>"
            >
              <i class="<?= $isFav ? 'fa-solid' : 'fa-regular' ?> fa-heart"></i>
            </button>
          </form>

          <?php if (count($gallery) > 1): ?>
            <button type="button" class="dt-gallery__nav dt-gallery__nav--prev" id="dtPrevImg" aria-label="Ảnh trước">
              <i class="fa-solid fa-chevron-left"></i>
            </button>
            <button type="button" class="dt-gallery__nav dt-gallery__nav--next" id="dtNextImg" aria-label="Ảnh tiếp">
              <i class="fa-solid fa-chevron-right"></i>
            </button>
          <?php endif; ?>
        </div>

        <div class="dt-gallery__thumbs-row">
          <div class="dt-gallery__thumbs" id="dtGalleryThumbs">
            <?php foreach ($gallery as $idx => $gSrc): ?>
              <button
                type="button"
                class="dt-gallery__thumb <?= $idx === 0 ? 'is-active' : '' ?>"
                data-src="<?= htmlspecialchars($gSrc) ?>"
                aria-label="Xem ảnh <?= $idx + 1 ?>"
              >
                <img src="<?= htmlspecialchars($gSrc) ?>" alt="<?= htmlspecialchars($title) ?> <?= $idx + 1 ?>">
              </button>
            <?php endforeach; ?>
          </div>

          <?php if (count($gallery) > 1): ?>
            <div class="dt-gallery__dots" id="dtGalleryDots">
              <?php foreach ($gallery as $idx => $_): ?>
                <button
                  type="button"
                  class="dt-gallery__dot <?= $idx === 0 ? 'is-active' : '' ?>"
                  data-index="<?= $idx ?>"
                  aria-label="Slide <?= $idx + 1 ?>"
                ></button>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Cột phải: Thông tin tour & Nút chuyển sang trang thanh toán -->
      <div class="dt-info-card">
        <span class="dt-info-badge">
          <i class="fa-solid fa-star"></i>
          <span>Tour nổi bật</span>
        </span>

        <h1 class="dt-info-title"><?= htmlspecialchars($title) ?></h1>

        <div class="dt-info-stats">
          <span class="dt-info-rating">
            <i class="fa-solid fa-star"></i>
            <strong><?= $rating ?>/5</strong>
            <span>(<?= $reviewsCount ?> đánh giá)</span>
          </span>
          <span class="dt-info-divider">|</span>
          <span class="dt-info-booked">
            <i class="fa-solid fa-user-check"></i>
            <span>Đã đặt: <?= htmlspecialchars($bookedText) ?></span>
          </span>
        </div>

        <div class="dt-info-price-box">
          <span class="dt-info-price"><?= htmlspecialchars($priceFormatted) ?></span>
          <span class="dt-info-old-price"><?= htmlspecialchars($oldPriceFormatted) ?></span>
          <span class="dt-info-discount">-<?= $discountPercent ?>%</span>
        </div>

        <div class="dt-info-specs">
          <div class="dt-spec-pill">
            <i class="fa-regular fa-calendar-check"></i>
            <strong><?= htmlspecialchars($duration) ?></strong>
          </div>
          <div class="dt-spec-pill">
            <i class="fa-solid fa-plane-departure"></i>
            <span>Khởi hành</span>
            <strong><?= htmlspecialchars($departure) ?></strong>
          </div>
          <div class="dt-spec-pill">
            <i class="fa-solid fa-users"></i>
            <strong><?= htmlspecialchars($groupSize) ?></strong>
          </div>
        </div>

        <!-- Nút chuyển sang trang thanh toán theo id tour -->
        <a href="<?= htmlspecialchars($checkoutUrl) ?>" class="dt-pay-btn">
          <i class="fa-solid fa-credit-card"></i>
          <span>Thanh toán ngay</span>
          <i class="fa-solid fa-arrow-right"></i>
        </a>

        <div class="dt-info-secondary-actions">
          <a href="<?= htmlspecialchars($checkoutUrl) ?>" class="dt-sub-btn">
            <i class="fa-solid fa-sliders"></i>
            <span>Đặt tour theo yêu cầu</span>
          </a>
          <a href="index.php?controller=Explore&action=index" class="dt-sub-btn">
            <i class="fa-solid fa-compass"></i>
            <span>Xem thêm gợi ý khác</span>
          </a>
        </div>
      </div>
    </div>

    <!-- Khối giữa: Giới thiệu tour + Ảnh nghiêng -->
    <div class="dt-about-section">
      <div class="dt-about-content">
        <h2 class="dt-section-heading">
          <span class="dt-heading-bar"></span>
          <span>Giới thiệu tour</span>
        </h2>

        <p class="dt-about-desc"><?= nl2br(htmlspecialchars($desc)) ?></p>

        <div class="dt-perks-row">
          <span><i class="fa-solid fa-check"></i> Khám phá thiên nhiên tuyệt đẹp</span>
          <span><i class="fa-solid fa-check"></i> Trải nghiệm văn hóa đặc sắc</span>
          <span><i class="fa-solid fa-check"></i> Thư giãn trọn vẹn</span>
        </div>
      </div>

      <div class="dt-polaroid-collage">
        <?php foreach (array_slice($gallery, 0, 3) as $pIdx => $pImg): ?>
          <div class="dt-polaroid dt-polaroid--<?= $pIdx + 1 ?>">
            <img src="<?= htmlspecialchars($pImg) ?>" alt="<?= htmlspecialchars($title) ?>">
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Khối dưới: Đánh giá từ khách hàng -->
    <div class="dt-reviews-section">
      <div class="dt-reviews-head">
        <h2 class="dt-section-heading">
          <span class="dt-heading-bar"></span>
          <span>Đánh giá từ khách hàng</span>
        </h2>
        <a href="index.php?controller=Review&action=index&tour_id=<?= $tourId ?>" class="dt-reviews-more">
          <span>Xem thêm đánh giá</span>
          <i class="fa-solid fa-arrow-right"></i>
        </a>
      </div>

      <div class="dt-reviews-grid">
        <?php foreach ($sampleReviews as $rev): ?>
          <?php
            $rName = (string) ($rev['name'] ?? 'Khách hàng');
            $rComment = (string) ($rev['comment'] ?? '');
            $rStars = max(1, min(5, (int) ($rev['stars'] ?? 5)));
            $rAvatar = (string) ($rev['avatar'] ?? '');
            $hasAvatar = ($rAvatar !== '' && is_file(__DIR__ . '/../../' . $rAvatar));
            $initial = mb_strtoupper(mb_substr(trim($rName), 0, 1, 'UTF-8'), 'UTF-8');
          ?>
          <article class="dt-review-card">
            <div class="dt-review-avatar">
              <?php if ($hasAvatar): ?>
                <img src="<?= htmlspecialchars($rAvatar) ?>" alt="<?= htmlspecialchars($rName) ?>">
              <?php else: ?>
                <span><?= htmlspecialchars($initial !== '' ? $initial : 'U') ?></span>
              <?php endif; ?>
            </div>
            <div class="dt-review-body">
              <div class="dt-review-top">
                <strong><?= htmlspecialchars($rName) ?></strong>
                <span class="dt-review-stars" aria-label="<?= $rStars ?> sao">
                  <?= str_repeat('★', $rStars) ?>
                </span>
              </div>
              <p><?= htmlspecialchars($rComment) ?></p>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<script>
(() => {
  const mainImg = document.getElementById('dtMainGalleryImg');
  const thumbs = Array.from(document.querySelectorAll('#dtGalleryThumbs .dt-gallery__thumb'));
  const dots = Array.from(document.querySelectorAll('#dtGalleryDots .dt-gallery__dot'));
  const prevBtn = document.getElementById('dtPrevImg');
  const nextBtn = document.getElementById('dtNextImg');

  let currentIdx = 0;
  function setSlide(idx) {
    if (!mainImg || !thumbs.length) return;
    currentIdx = (idx + thumbs.length) % thumbs.length;
    const src = thumbs[currentIdx].dataset.src;
    if (src) mainImg.src = src;

    thumbs.forEach((t, i) => t.classList.toggle('is-active', i === currentIdx));
    dots.forEach((d, i) => d.classList.toggle('is-active', i === currentIdx));
  }

  thumbs.forEach((t, i) => t.addEventListener('click', () => setSlide(i)));
  dots.forEach((d, i) => d.addEventListener('click', () => setSlide(i)));
  if (prevBtn) prevBtn.addEventListener('click', () => setSlide(currentIdx - 1));
  if (nextBtn) nextBtn.addEventListener('click', () => setSlide(currentIdx + 1));

  document.querySelectorAll('.dt-gallery__fav-btn').forEach((btn) => {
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
</script>
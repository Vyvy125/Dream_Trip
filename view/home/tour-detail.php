<?php
$tour = $tour ?? [];

$title     = trim((string) ($tour['title'] ?? $tour['name'] ?? 'Chi tiết hành trình'));
$imgName   = trim((string) ($tour['image'] ?? $tour['thumbnail'] ?? ''));
$imgSrc    = $imgName !== ''
  ? 'public/images/tours/' . rawurlencode($imgName)
  : 'public/images/tours/halong.jpg';

$duration  = trim((string) ($tour['duration'] ?? '3 ngày 2 đêm'));
$location  = trim((string) ($tour['departure_location'] ?? $tour['location'] ?? 'Việt Nam'));
$vehicle   = trim((string) ($tour['vehicle'] ?? $tour['transport'] ?? 'Xe du lịch / Máy bay'));
$departAt  = trim((string) ($tour['departure_date'] ?? $tour['start_date'] ?? 'Khởi hành hằng tuần'));
$tourCode  = trim((string) ($tour['tour_code'] ?? $tour['code'] ?? ('DT-' . str_pad((string) ($tour['id'] ?? 1), 3, '0', STR_PAD_LEFT))));
$price     = (float) ($tour['price'] ?? 0);
$desc      = trim((string) ($tour['description'] ?? $tour['content'] ?? $tour['schedule'] ?? ''));

if ($desc === '') {
  $desc = "Hành trình {$title} khởi hành từ {$location} trong {$duration}, mang lại trải nghiệm tham quan, ẩm thực và nghỉ dưỡng trọn vẹn cùng DREAMTRIP.";
}
?>

<div class="tour-detail-page">
  <div class="tour-detail-page__inner">
    <!-- Thanh điều hướng quay lại -->
    <div class="tour-detail-topbar">
      <a href="javascript:history.back()" class="tour-back-btn">
        <i class="fa-solid fa-arrow-left"></i>
        <span>Quay lại</span>
      </a>
      <span class="tour-code-badge">Mã tour: <?= htmlspecialchars($tourCode) ?></span>
    </div>

    <!-- Khối chính 2 cột: Ảnh & Thông tin chi tiết | Khung giá & Đặt tour -->
    <div class="tour-detail-grid">
      <div class="tour-detail-main">
        <div class="tour-gallery-card">
          <img
            src="<?= htmlspecialchars($imgSrc) ?>"
            alt="<?= htmlspecialchars($title) ?>"
            class="tour-gallery-card__img"
          >
        </div>

        <div class="tour-info-card">
          <h1 class="tour-info-card__title"><?= htmlspecialchars($title) ?></h1>

          <div class="tour-specs-grid">
            <div class="tour-spec-item">
              <i class="fa-regular fa-calendar"></i>
              <div>
                <span class="tour-spec-item__label">Thời gian</span>
                <strong class="tour-spec-item__value"><?= htmlspecialchars($duration) ?></strong>
              </div>
            </div>

            <div class="tour-spec-item">
              <i class="fa-solid fa-location-dot"></i>
              <div>
                <span class="tour-spec-item__label">Khởi hành / Điểm đến</span>
                <strong class="tour-spec-item__value"><?= htmlspecialchars($location) ?></strong>
              </div>
            </div>

            <div class="tour-spec-item">
              <i class="fa-solid fa-bus"></i>
              <div>
                <span class="tour-spec-item__label">Phương tiện</span>
                <strong class="tour-spec-item__value"><?= htmlspecialchars($vehicle) ?></strong>
              </div>
            </div>

            <div class="tour-spec-item">
              <i class="fa-regular fa-clock"></i>
              <div>
                <span class="tour-spec-item__label">Lịch khởi hành</span>
                <strong class="tour-spec-item__value"><?= htmlspecialchars($departAt) ?></strong>
              </div>
            </div>
          </div>

          <div class="tour-desc-block">
            <h2 class="tour-desc-block__heading">Giới thiệu & Lịch trình chi tiết</h2>
            <div class="tour-desc-block__text">
              <?= nl2br(htmlspecialchars($desc)) ?>
            </div>
          </div>
        </div>
      </div>

      <!-- Cột phải: Giá tour & Nút hành động -->
      <aside class="tour-detail-sidebar">
        <div class="tour-booking-card">
          <span class="tour-booking-card__label">Giá tour trọn gói từ</span>
          <div class="tour-booking-card__price">
            <?= number_format($price, 0, ',', '.') . 'đ' ?>
          </div>
          <p class="tour-booking-card__note">
            Áp dụng cho 1 khách · Đã bao gồm thông tin cơ bản theo lịch trình
          </p>

          <div class="tour-booking-meta">
            <div>
              <i class="fa-solid fa-check"></i>
              <span>Hỗ trợ tư vấn lịch trình & điểm tham quan</span>
            </div>
            <div>
              <i class="fa-solid fa-check"></i>
              <span>Thông tin cập nhật trực tiếp từ hệ thống DREAMTRIP</span>
            </div>
          </div>

          <a
            href="index.php?controller=Schedule&action=recomment&destination=<?= urlencode($location) ?>"
            class="tour-booking-btn tour-booking-btn--primary"
          >
            <i class="fa-solid fa-wand-magic-sparkles"></i>
            <span>Tùy chỉnh theo sở thích</span>
          </a>

          <a
            href="index.php?controller=Schedule&action=recomment"
            class="tour-booking-btn tour-booking-btn--secondary"
          >
            <i class="fa-solid fa-compass"></i>
            <span>Xem thêm gợi ý khác</span>
          </a>
        </div>
      </aside>
    </div>
  </div>
</div>
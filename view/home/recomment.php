<link rel="stylesheet" href="public/css/schedule-recommend.css">

<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../model/TourModel.php';

$selDestination = trim($_GET['destination'] ?? $_POST['destination'] ?? '');
$selDuration    = trim($_GET['duration'] ?? $_POST['duration'] ?? '');
$selAdults      = max(1, (int) ($_GET['adults'] ?? $_POST['adults'] ?? 1));
$selChildren    = max(0, (int) ($_GET['children'] ?? $_POST['children'] ?? 0));
$selBudget      = trim($_GET['budget'] ?? $_POST['budget'] ?? '');
$selInterests   = $_GET['interests'] ?? $_POST['interests'] ?? [];
if (!is_array($selInterests)) {
  $selInterests = [$selInterests];
}

$hasSubmitted = (
  $_SERVER['REQUEST_METHOD'] === 'POST'
  || $selDestination !== ''
  || $selDuration !== ''
  || $selBudget !== ''
  || !empty($selInterests)
);

$tourModel = new TourModel();
$suggestedTours = method_exists($tourModel, 'getRecommendedSchedules')
  ? $tourModel->getRecommendedSchedules([
      'destination' => $selDestination,
      'duration'    => $selDuration,
      'budget'      => $selBudget,
      'interests'   => $selInterests,
    ], 6)
  : $tourModel->getFeaturedTours(6);

$interestList = [
  ['name' => 'Biển đảo',              'icon' => 'fa-umbrella-beach'],
  ['name' => 'Văn hóa',               'icon' => 'fa-landmark'],
  ['name' => 'Ẩm thực',               'icon' => 'fa-utensils'],
  ['name' => 'Nghỉ dưỡng',            'icon' => 'fa-leaf'],
  ['name' => 'Khám phá thiên nhiên',  'icon' => 'fa-mountain-sun'],
  ['name' => 'Mạo hiểm',              'icon' => 'fa-bolt'],
];

$destinationOptions = [
  'Hạ Long', 'Đà Nẵng', 'Phú Quốc', 'Đà Lạt', 'Nha Trang',
  'Sapa', 'Huế - Hội An', 'Nhật Bản', 'Hàn Quốc', 'Singapore', 'Châu Âu'
];
?>

<div class="rec-page">
    <section class="rec-hero">
      <div class="rec-hero__inner">
        <div class="rec-hero__content">
          <h1 class="rec-hero__title">
            <span>Thiết kế hành trình</span>
            <span>của bạn</span>
          </h1>
          <p class="rec-hero__subtitle">
            Tự do khám phá – Trọn vẹn hành trình!
          </p>
        </div>
      </div>
    </section>
  <div class="rec-page__inner">
    <!-- 1. HERO BANNER (DÙNG LẠI ẢNH NỀN TRANG CHỦ) -->
<!-- 1. BANNER FULL-WIDTH RỘNG NHƯ TRANG CHỦ -->

  <!-- 2. PHẦN NỘI DUNG CĂN GIỮA 1192PX -->
  <div class="rec-page__inner">
    <!-- THANH 3 BƯỚC ĐÈ NHẸ LÊN MÉP DƯỚI BANNER -->
    <nav class="rec-steps" aria-label="Các bước gợi ý lịch trình">
      <div class="rec-step <?= empty($hasSubmitted) ? 'is-active' : 'is-done' ?>">
        <span class="rec-step__num">1</span>
        <span class="rec-step__label">Chọn thông tin</span>
      </div>
      <i class="fa-solid fa-chevron-right rec-step__arrow"></i>
      <div class="rec-step <?= !empty($hasSubmitted) ? 'is-active' : '' ?>">
        <span class="rec-step__num">2</span>
        <span class="rec-step__label">Gợi ý lịch trình</span>
      </div>
      <i class="fa-solid fa-chevron-right rec-step__arrow"></i>
      <div class="rec-step">
        <span class="rec-step__num">3</span>
        <span class="rec-step__label">Lưu và đặt tour</span>
      </div>
    </nav>

    <!-- 3. KHỐI CHÍNH 2 CỘT -->
    <div class="rec-layout">
      <form
        action="index.php?controller=Schedule&action=recomment#rec-results"
        method="POST"
        class="rec-form-card"
      >
        <div class="rec-form-card__header">
          <h2 class="rec-form-card__title">
            <i class="fa-regular fa-compass"></i>
            <span>Thông tin chuyến đi</span>
          </h2>
          <p class="rec-form-card__hint">
            Hãy cho chúng tôi biết bạn muốn đi đâu và như thế nào nhé!
          </p>
        </div>

        <div class="rec-field">
          <label for="recDestination" class="rec-field__label">
            <i class="fa-solid fa-location-dot"></i>
            <span>Điểm đến</span>
          </label>
          <select id="recDestination" name="destination" class="rec-field__select">
            <option value="">Chọn điểm đến...</option>
            <?php foreach ($destinationOptions as $dest): ?>
              <option value="<?= htmlspecialchars($dest) ?>" <?= $selDestination === $dest ? 'selected' : '' ?>>
                <?= htmlspecialchars($dest) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="rec-field">
          <label for="recDuration" class="rec-field__label">
            <i class="fa-regular fa-calendar"></i>
            <span>Thời gian</span>
          </label>
          <select id="recDuration" name="duration" class="rec-field__select">
            <option value="">Chọn thời gian...</option>
            <option value="1-3" <?= $selDuration === '1-3' ? 'selected' : '' ?>>1 - 3 ngày</option>
            <option value="4-7" <?= $selDuration === '4-7' ? 'selected' : '' ?>>4 - 7 ngày</option>
            <option value=">7" <?= $selDuration === '>7' ? 'selected' : '' ?>>Trên 7 ngày</option>
          </select>
        </div>

        <div class="rec-field">
          <span class="rec-field__label">
            <i class="fa-solid fa-user-group"></i>
            <span>Số lượng khách</span>
          </span>
          <div class="rec-guests-row">
            <div class="rec-guest-box">
              <i class="fa-solid fa-user"></i>
              <span>Người lớn</span>
              <select name="adults" aria-label="Người lớn">
                <?php for ($a = 1; $a <= 10; $a++): ?>
                  <option value="<?= $a ?>" <?= $selAdults === $a ? 'selected' : '' ?>><?= $a ?></option>
                <?php endfor; ?>
              </select>
            </div>

            <div class="rec-guest-box">
              <i class="fa-solid fa-children"></i>
              <span>Trẻ em</span>
              <select name="children" aria-label="Trẻ em">
                <?php for ($c = 0; $c <= 8; $c++): ?>
                  <option value="<?= $c ?>" <?= $selChildren === $c ? 'selected' : '' ?>><?= $c ?></option>
                <?php endfor; ?>
              </select>
            </div>
          </div>
        </div>

        <div class="rec-field">
          <label for="recBudget" class="rec-field__label">
            <i class="fa-solid fa-sack-dollar"></i>
            <span>Ngân sách dự kiến</span>
          </label>
          <select id="recBudget" name="budget" class="rec-field__select">
            <option value="">Chọn ngân sách...</option>
            <option value="under-5m" <?= $selBudget === 'under-5m' ? 'selected' : '' ?>>Dưới 5.000.000đ</option>
            <option value="5m-10m" <?= $selBudget === '5m-10m' ? 'selected' : '' ?>>5.000.000đ - 10.000.000đ</option>
            <option value="over-10m" <?= $selBudget === 'over-10m' ? 'selected' : '' ?>>Trên 10.000.000đ</option>
          </select>
        </div>

        <div class="rec-field">
          <span class="rec-field__label">
            <i class="fa-solid fa-star"></i>
            <span>Sở thích của bạn</span>
          </span>
          <div class="rec-interests-grid">
            <?php foreach ($interestList as $item): ?>
              <?php $checked = in_array($item['name'], $selInterests, true); ?>
              <label class="rec-interest-chip <?= $checked ? 'is-active' : '' ?>">
                <input
                  type="checkbox"
                  name="interests[]"
                  value="<?= htmlspecialchars($item['name']) ?>"
                  <?= $checked ? 'checked' : '' ?>
                  onchange="this.closest('.rec-interest-chip').classList.toggle('is-active', this.checked)"
                >
                <i class="fa-solid <?= htmlspecialchars($item['icon']) ?>"></i>
                <span><?= htmlspecialchars($item['name']) ?></span>
              </label>
            <?php endforeach; ?>
          </div>
        </div>

        <button type="submit" class="rec-submit-btn">
          <i class="fa-solid fa-wand-magic-sparkles"></i>
          <span>Gợi ý hành trình ngay</span>
          <i class="fa-solid fa-arrow-right"></i>
        </button>
      </form>

      <aside class="rec-promo-col">
        <div class="rec-promo-banner">
          <h2 class="rec-promo-banner__title">
            <span>Cùng DREAMTRIP</span>
            <span>kiến tạo hành trình</span>
            <span>trong mơ của bạn!</span>
          </h2>

          <div class="rec-promo-perks">
            <div class="rec-promo-perk">
              <i class="fa-regular fa-lightbulb"></i>
              <span>Gợi ý lịch trình thông minh</span>
            </div>
            <div class="rec-promo-perk">
              <i class="fa-solid fa-sliders"></i>
              <span>Tùy chỉnh linh hoạt</span>
            </div>
            <div class="rec-promo-perk">
              <i class="fa-solid fa-location-dot"></i>
              <span>Khám phá dễ dàng</span>
            </div>
          </div>
        </div>
      </aside>
    </div>

    <!-- 4. DANH SÁCH LỊCH TRÌNH GỢI Ý TỪ DATABASE -->
    <section id="rec-results" class="rec-results">
      <div class="rec-results__header">
        <h2 class="rec-results__title">
          <i class="fa-solid fa-sparkles"></i>
          <span><?= $hasSubmitted ? 'Lịch trình gợi ý cho bạn' : 'Gợi ý lịch trình nổi bật' ?></span>
        </h2>
        <span class="rec-results__meta">
          <?= $selAdults ?> người lớn<?= $selChildren > 0 ? ', ' . $selChildren . ' trẻ em' : '' ?>
          <?= $selDestination !== '' ? ' · ' . htmlspecialchars($selDestination) : '' ?>
        </span>
      </div>

      <div class="rec-grid">
        <?php foreach ($suggestedTours as $idx => $tour): ?>
          <?php
            $imgName = trim((string) ($tour['image'] ?? ''));
            $imgSrc = $imgName !== ''
              ? 'public/images/tours/' . rawurlencode($imgName)
              : 'public/images/tours/halong.jpg';
          ?>
          <article class="rec-card">
            <div class="rec-card__media">
              <span class="rec-card__badge">Gợi ý #<?= $idx + 1 ?></span>
              <button
                type="button"
                class="rec-card__fav"
                aria-label="Lưu lịch trình"
                onclick="this.classList.toggle('is-liked')"
              >
                <i class="fa-regular fa-heart"></i>
              </button>
              <img
                src="<?= htmlspecialchars($imgSrc) ?>"
                alt="<?= htmlspecialchars((string) ($tour['title'] ?? '')) ?>"
                loading="lazy"
              >
            </div>

            <div class="rec-card__body">
              <h3 class="rec-card__title">
                <?= htmlspecialchars((string) ($tour['title'] ?? '')) ?>
              </h3>

              <div class="rec-card__meta">
                <span><i class="fa-regular fa-calendar"></i> <?= htmlspecialchars((string) ($tour['duration'] ?? '3 ngày 2 đêm')) ?></span>
                <span><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars((string) ($tour['departure_location'] ?? 'Việt Nam')) ?></span>
              </div>

              <p class="rec-card__desc">
                <?= htmlspecialchars((string) ($tour['description'] ?? 'Hành trình khám phá hấp dẫn cùng DREAMTRIP.')) ?>
              </p>

              <div class="rec-card__footer">
                <div class="rec-card__price-wrap">
                  <span class="rec-card__price-label">Từ</span>
                  <span class="rec-card__price">
                    <?= number_format((float) ($tour['price'] ?? 0), 0, ',', '.') . 'đ' ?>
                  </span>
                </div>

                <a
                  href="index.php?controller=Tour&action=detail&id=<?= (int) ($tour['id'] ?? 0) ?>"
                  class="rec-card__btn"
                >
                  <span>Xem lịch trình</span>
                  <i class="fa-solid fa-arrow-right"></i>
                </a>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </section>
  </div>
</div>
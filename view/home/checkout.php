<?php
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

require_once 'model/TourModel.php';
$checkoutTourModel = new TourModel();

$checkoutCssFile = __DIR__ . '/../../public/css/checkout-index.css';
if (is_file($checkoutCssFile)) {
  $checkoutCssHref = 'public/css/checkout-index.css?v=' . filemtime($checkoutCssFile);
  echo '<link rel="stylesheet" href="' . htmlspecialchars($checkoutCssHref, ENT_QUOTES, 'UTF-8') . '">';
}

$tourId = (int) ($tour['id'] ?? ($_GET['tour_id'] ?? $_GET['id'] ?? 0));
$title = (string) ($tour['title'] ?? $tour['name'] ?? 'Tour du lịch');
$duration = (string) ($tour['duration'] ?? '3 ngày 2 đêm');
$departureLoc = (string) ($tour['departure_location'] ?? $tour['departure'] ?? 'Đà Nẵng');
$groupSize = (string) ($tour['group_size'] ?? '1 - 30 khách');
$rating = number_format((float) ($tour['rating'] ?? 4.8), 1);
$reviewsCount = number_format((int) ($tour['reviews_count'] ?? 1250), 0, ',', '.');
$bookedCount = (string) ($tour['booked_count'] ?? '12.5k+');

$unitPrice = is_numeric($tour['price'] ?? null) ? (float) $tour['price'] : 3500000.0;
$unitPriceFormatted = number_format($unitPrice, 0, ',', '.') . 'đ';

$oldPriceNum = is_numeric($tour['old_price'] ?? null) && (float) $tour['old_price'] > $unitPrice
  ? (float) $tour['old_price']
  : round($unitPrice * 1.2);
$oldPriceFormatted = number_format($oldPriceNum, 0, ',', '.') . 'đ';
$discountPercent = $oldPriceNum > 0 ? (int) round((($oldPriceNum - $unitPrice) / $oldPriceNum) * 100) : 17;

$rawImg = trim((string) ($tour['image'] ?? $tour['image_url'] ?? ''));
if ($rawImg === '') {
  $tourImg = 'public/images/tours/danang.jpg';
} elseif (preg_match('#^(https?://|public/)#i', $rawImg)) {
  $tourImg = $rawImg;
} else {
  $rel = 'public/images/tours/' . rawurlencode($rawImg);
  $tourImg = is_file(__DIR__ . '/../../public/images/tours/' . $rawImg) ? $rel : 'public/images/tours/halong.jpg';
}

$heroBg = is_file(__DIR__ . '/../../public/images/slide/slide.jpg')
  ? 'public/images/slide/slide.jpg'
  : 'public/images/tours/halong.jpg';

$step = (int) ($step ?? 1);
$departureDate = (string) ($departureDate ?? date('Y-m-d', strtotime('+7 days')));
$adults = max(1, (int) ($adults ?? 1));
$children = max(0, (int) ($children ?? 0));
$infants = max(0, (int) ($infants ?? 0));
$paymentMethod = (string) ($paymentMethod ?? 'online');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['custom_duration']) && trim((string) $_POST['custom_duration']) !== '') {
  $_SESSION['checkout_custom_duration'][$tourId] = trim((string) $_POST['custom_duration']);
}
$selectedDuration = (string) (
  $customDuration
  ?? $_POST['custom_duration']
  ?? ($_SESSION['checkout_custom_duration'][$tourId] ?? $duration)
);
if (trim($selectedDuration) === '') {
  $selectedDuration = $duration;
}

$initTs = strtotime($departureDate) ?: time();
$initAvail = $checkoutTourModel->getMonthAvailability(
  max(1, $tourId),
  (int) date('Y', $initTs),
  (int) date('m', $initTs)
);

// Chỉ áp dụng ưu đãi trẻ em khi người dùng bấm vào nút ở Ảnh 1 ($_SESSION['kids_promo'])
$hasKidsPromo = (bool) ($hasKidsPromo ?? (!empty($_SESSION['kids_promo'])));
$promoCode = (string) ($promoCode ?? ($hasKidsPromo ? ($_SESSION['kids_promo_code'] ?? 'KID20') : ''));

$childRate = ($hasKidsPromo && $children > 0) ? (0.7 * 0.8) : 0.7;
$kidsDiscountAmount = (float) ($kidsDiscountAmount ?? (($hasKidsPromo && $children > 0) ? round($unitPrice * 0.7 * 0.2 * $children) : 0.0));
$computedTotal = ($unitPrice * $adults) + ($unitPrice * $childRate * $children);
$totalPrice = (float) ($totalPrice ?? $computedTotal);
$surchargePrice = max(0.0, $totalPrice - ($unitPrice * $adults));

$bookingCode = (string) ($completedBooking['booking_code'] ?? ('DT' . date('Ymd') . '-0012'));
$backToDetailUrl = 'index.php?controller=Tour&action=detail&id=' . $tourId;
$backToStep1Url = 'index.php?controller=Booking&action=checkout&tour_id=' . $tourId . '&step=1';

$formatViDate = function (string $ymd): string {
  $ts = strtotime($ymd);
  if (!$ts) return $ymd;
  $daysVi = ['Chủ nhật', 'Thứ 2', 'Thứ 3', 'Thứ 4', 'Thứ 5', 'Thứ 6', 'Thứ 7'];
  $dayLabel = $daysVi[(int) date('w', $ts)] ?? '';
  return $dayLabel . ', ' . date('d/m/Y', $ts);
};
?>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<style>
  /* Hiện ngày hết lịch nhưng làm mờ, gạch ngang nhẹ và không bấm chọn được */
  .flatpickr-day.flatpickr-disabled,
  .flatpickr-day.flatpickr-disabled:hover {
    visibility: visible !important;
    opacity: 0.32 !important;
    color: #94a3b8 !important;
    text-decoration: line-through !important;
    background: #f1f5f9 !important;
    cursor: not-allowed !important;
    pointer-events: none !important;
  }
  .dt-checkout-avail-note {
    display: block;
    margin-top: 6px;
    font-size: 12.5px;
    color: #64748b;
  }
</style>

<section class="dt-checkout-page">
  <div class="dt-checkout-hero" style="background-image: url('<?= htmlspecialchars($heroBg) ?>');">
    <div class="dt-checkout-container dt-checkout-hero__inner">
      <h1>Đặt tour du lịch</h1>
      <p>Hoàn tất thông tin để đặt tour nhanh chóng và dễ dàng!</p>
    </div>
  </div>

  <div class="dt-checkout-container dt-checkout-body">
    <!-- Thanh 3 bước -->
    <div class="dt-steps">
      <div class="dt-step <?= $step === 1 ? 'is-active' : ($step > 1 ? 'is-done' : '') ?>">
        <span class="dt-step__num"><?= $step > 1 ? '✓' : '1' ?></span>
        <span class="dt-step__label">Thông tin đặt tour</span>
      </div>
      <div class="dt-step__line <?= $step > 1 ? 'is-done' : '' ?>"></div>
      <div class="dt-step <?= $step === 2 ? 'is-active' : ($step > 2 ? 'is-done' : '') ?>">
        <span class="dt-step__num"><?= $step > 2 ? '✓' : '2' ?></span>
        <span class="dt-step__label">Thanh toán</span>
      </div>
      <div class="dt-step__line <?= $step > 2 ? 'is-done' : '' ?>"></div>
      <div class="dt-step <?= $step === 3 ? 'is-active' : '' ?>">
        <span class="dt-step__num">3</span>
        <span class="dt-step__label">Hoàn tất</span>
      </div>
    </div>

    <?php if ($step === 1): ?>
      <!-- BƯỚC 1: THÔNG TIN ĐẶT TOUR -->
      <form method="POST" action="index.php?controller=Booking&action=checkout&tour_id=<?= $tourId ?>" id="dtStep1Form">
        <input type="hidden" name="tour_id" value="<?= $tourId ?>">
        <input type="hidden" name="checkout_action" value="to_payment">

        <div class="dt-checkout-grid">
          <div class="dt-checkout-card">
            <h2 class="dt-card-title">
              <i class="fa-regular fa-image"></i>
              <span>Thông tin tour</span>
            </h2>

            <div class="dt-tour-preview">
              <img src="<?= htmlspecialchars($tourImg) ?>" alt="<?= htmlspecialchars($title) ?>">
              <h3><?= htmlspecialchars($title) ?></h3>
              <div class="dt-tour-meta-line">
                <span><i class="fa-solid fa-star"></i> <strong><?= $rating ?>/5</strong> (<?= $reviewsCount ?> đánh giá)</span>
                <span>|</span>
                <span><i class="fa-solid fa-user-check"></i> Đã đặt: <?= htmlspecialchars($bookedCount) ?></span>
              </div>

              <div class="dt-tour-mini-specs">
                <div>
                  <i class="fa-regular fa-calendar"></i>
                  <span>Thời gian (Tham Khảo)</span>
                  <strong><?= htmlspecialchars($duration) ?></strong>
                </div>
                <div>
                  <i class="fa-solid fa-plane-departure"></i>
                  <span>Khởi hành</span>
                  <strong><?= htmlspecialchars($departureLoc) ?></strong>
                </div>
                <div>
                  <i class="fa-solid fa-users"></i>
                  <strong><?= htmlspecialchars($groupSize) ?></strong>
                </div>
              </div>

              <div class="dt-tour-price-row">
                <strong class="dt-price-main"><?= htmlspecialchars($unitPriceFormatted) ?></strong>
                <span class="dt-price-old"><?= htmlspecialchars($oldPriceFormatted) ?></span>
                <span class="dt-price-badge">-<?= $discountPercent ?>%</span>
              </div>
            </div>
          </div>

          <div class="dt-checkout-card">
            <h2 class="dt-card-title">
              <i class="fa-solid fa-users"></i>
              <span>Thông tin đặt tour</span>
            </h2>

            <div class="dt-field-group">
              <label for="dtDepartureDate" class="dt-field-label">
                <i class="fa-regular fa-calendar-check"></i>
                <span>Chọn ngày khởi hành</span>
              </label>
              <input
                type="text"
                id="dtDepartureDate"
                name="departure_date"
                class="dt-date-input"
                data-tour-id="<?= max(1, $tourId) ?>"
                data-init-disabled="<?= htmlspecialchars(json_encode($initAvail['unavailable_dates'])) ?>"
                value="<?= htmlspecialchars($departureDate) ?>"
                readonly
                required
              >
            </div>

            <div class="dt-field-group">
              <label for="dtCustomDuration" class="dt-field-label">
                <i class="fa-regular fa-clock"></i>
                <span>Tự chọn thời gian</span>
              </label>
              <input
                type="text"
                id="dtCustomDuration"
                name="custom_duration"
                class="dt-date-input"
                value="<?= htmlspecialchars($selectedDuration) ?>"
                placeholder="VD: <?= htmlspecialchars($duration) ?> hoặc tự nhập..."
                required
              >
              <div id="dtDurationChips" style="display:flex;flex-wrap:wrap;gap:6px;margin-top:8px;">
                <?php
                  $presetDurations = array_values(array_unique([
                    $duration,
                    '1 ngày',
                    '2 ngày 1 đêm',
                    '3 ngày 2 đêm',
                    '4 ngày 3 đêm',
                    '5 ngày 4 đêm',
                    '6 ngày 5 đêm',
                    '7 ngày 6 đêm',
                  ]));
                  foreach ($presetDurations as $preset):
                ?>
                  <button
                    type="button"
                    class="js-duration-chip"
                    data-val="<?= htmlspecialchars($preset) ?>"
                    style="padding:4px 10px;border-radius:999px;border:1px solid #cbd5e1;background:#f8fafc;color:#334155;font-size:12px;cursor:pointer;"
                  >
                    <?= htmlspecialchars($preset) ?>
                  </button>
                <?php endforeach; ?>
              </div>
            </div>

            <div class="dt-field-group">
              <div class="dt-field-label">
                <i class="fa-solid fa-user-group"></i>
                <span>Số lượng khách</span>
              </div>

              <div class="dt-guests-grid">
                <div class="dt-guest-box">
                  <strong>Người lớn</strong>
                  <small>(≥ 12 tuổi)</small>
                  <div class="dt-counter">
                    <button type="button" class="js-cnt-btn" data-target="adults" data-delta="-1">−</button>
                    <input type="number" id="dtAdultsInput" name="adults" value="<?= $adults ?>" min="1" max="30" readonly>
                    <button type="button" class="js-cnt-btn" data-target="adults" data-delta="1">+</button>
                  </div>
                </div>

                <div class="dt-guest-box">
                  <strong>Trẻ em</strong>
                  <small>(5 - 11 tuổi)</small>
                  <div class="dt-counter">
                    <button type="button" class="js-cnt-btn" data-target="children" data-delta="-1">−</button>
                    <input type="number" id="dtChildrenInput" name="children" value="<?= $children ?>" min="0" max="20" readonly>
                    <button type="button" class="js-cnt-btn" data-target="children" data-delta="1">+</button>
                  </div>
                </div>

                <div class="dt-guest-box">
                  <strong>Em bé</strong>
                  <small>(Dưới 5 tuổi)</small>
                  <div class="dt-counter">
                    <button type="button" class="js-cnt-btn" data-target="infants" data-delta="-1">−</button>
                    <input type="number" id="dtInfantsInput" name="infants" value="<?= $infants ?>" min="0" max="15" readonly>
                    <button type="button" class="js-cnt-btn" data-target="infants" data-delta="1">+</button>
                  </div>
                </div>
              </div>
            </div>

            <div class="dt-summary-box">
              <div class="dt-summary-head">
                <i class="fa-solid fa-receipt"></i>
                <strong>Tổng chi phí</strong>
              </div>
              <div class="dt-summary-row">
                <span id="dtBaseLabel">Tour cơ bản (<?= $adults ?> người lớn)</span>
                <strong id="dtBaseAmount"><?= number_format($unitPrice * $adults, 0, ',', '.') . 'đ' ?></strong>
              </div>
              <div class="dt-summary-row">
                <span>Phụ thu (nếu có)</span>
                <strong id="dtSurchargeAmount"><?= number_format($surchargePrice, 0, ',', '.') . 'đ' ?></strong>
              </div>
              <?php if ($hasKidsPromo): ?>
                <div class="dt-summary-row" id="dtKidsPromoRow" style="display: <?= $children > 0 ? 'flex' : 'none' ?>;">
                  <span>Mã ưu đãi trẻ em (<strong><?= htmlspecialchars($promoCode) ?></strong> -20%/bé)</span>
                  <strong id="dtKidsDiscount" style="color: #16a34a;">-<?= number_format($kidsDiscountAmount, 0, ',', '.') . 'đ' ?></strong>
                </div>
              <?php endif; ?>
              <div class="dt-summary-total">
                <span>Tổng cộng</span>
                <strong id="dtTotalAmount"><?= number_format($totalPrice, 0, ',', '.') . 'đ' ?></strong>
              </div>
            </div>

            <button type="submit" class="dt-primary-btn">
              <i class="fa-regular fa-credit-card"></i>
              <span>Tiếp tục thanh toán</span>
              <i class="fa-solid fa-arrow-right"></i>
            </button>
          </div>
        </div>

        <div class="dt-bottom-nav">
          <a href="<?= htmlspecialchars($backToDetailUrl) ?>" class="dt-back-link">
            <i class="fa-solid fa-chevron-left"></i>
            <span>Quay lại</span>
          </a>
        </div>
      </form>

    <?php elseif ($step === 2): ?>
      <!-- BƯỚC 2: THANH TOÁN ĐƠN ĐẶT TOUR -->
      <form method="POST" action="index.php?controller=Booking&action=checkout&tour_id=<?= $tourId ?>" id="dtStep2Form">
        <input type="hidden" name="tour_id" value="<?= $tourId ?>">
        <input type="hidden" name="checkout_action" value="complete_payment">
        <input type="hidden" name="departure_date" value="<?= htmlspecialchars($departureDate) ?>">
        <input type="hidden" name="custom_duration" value="<?= htmlspecialchars($selectedDuration) ?>">
        <input type="hidden" name="adults" value="<?= $adults ?>">
        <input type="hidden" name="children" value="<?= $children ?>">
        <input type="hidden" name="infants" value="<?= $infants ?>">

        <div class="dt-pay-head-row">
          <div>
            <h2><i class="fa-solid fa-plane-departure"></i> Thanh toán đơn đặt tour</h2>
            <p>Vui lòng kiểm tra thông tin và chọn phương thức thanh toán phù hợp</p>
          </div>
          <a href="<?= htmlspecialchars($backToStep1Url) ?>" class="dt-back-link">
            <i class="fa-solid fa-chevron-left"></i>
            <span>Sửa thông tin</span>
          </a>
        </div>

        <div class="dt-checkout-grid">
          <div class="dt-checkout-card">
            <h3 class="dt-card-title">
              <i class="fa-regular fa-image"></i>
              <span>Thông tin tour</span>
            </h3>
            <div class="dt-pay-tour-summary">
              <img src="<?= htmlspecialchars($tourImg) ?>" alt="<?= htmlspecialchars($title) ?>">
              <div>
                <h4><?= htmlspecialchars($title) ?></h4>
                <div class="dt-tour-meta-line">
                  <span><i class="fa-solid fa-star"></i> <strong><?= $rating ?>/5</strong> (<?= $reviewsCount ?> đánh giá)</span>
                </div>
                <p><i class="fa-regular fa-calendar"></i> <?= htmlspecialchars($selectedDuration) ?></p>
                <p><i class="fa-solid fa-plane-departure"></i> Khởi hành: <?= htmlspecialchars($departureLoc) ?></p>
              </div>
            </div>
            <div class="dt-tour-price-row">
              <strong class="dt-price-main"><?= htmlspecialchars($unitPriceFormatted) ?></strong>
              <span class="dt-price-old"><?= htmlspecialchars($oldPriceFormatted) ?></span>
              <span class="dt-price-badge">-<?= $discountPercent ?>%</span>
            </div>
          </div>

          <div class="dt-checkout-card">
            <h3 class="dt-card-title">
              <i class="fa-regular fa-credit-card"></i>
              <span>Thông tin thanh toán</span>
            </h3>

            <div class="dt-info-kv">
              <span><i class="fa-regular fa-calendar-check"></i> Ngày khởi hành</span>
              <strong><?= htmlspecialchars($formatViDate($departureDate)) ?></strong>
            </div>

            <div class="dt-info-kv">
              <span><i class="fa-regular fa-clock"></i> Thời gian đã chọn</span>
              <strong><?= htmlspecialchars($selectedDuration) ?></strong>
            </div>

            <div class="dt-info-kv">
              <span><i class="fa-solid fa-users"></i> Số lượng khách</span>
              <strong>Người lớn: <?= $adults ?>   Trẻ em: <?= $children ?>   Em bé: <?= $infants ?></strong>
            </div>

            <?php if ($hasKidsPromo && $children > 0 && $kidsDiscountAmount > 0): ?>
              <div class="dt-info-kv">
                <span><i class="fa-solid fa-ticket"></i> Mã ưu đãi trẻ em (<?= htmlspecialchars($promoCode) ?>)</span>
                <strong style="color: #16a34a;">-<?= number_format($kidsDiscountAmount, 0, ',', '.') . 'đ' ?></strong>
              </div>
            <?php endif; ?>

            <div class="dt-total-banner">
              <span><i class="fa-solid fa-tag"></i> Tổng tiền</span>
              <strong><?= number_format($totalPrice, 0, ',', '.') . 'đ' ?></strong>
            </div>

            <div class="dt-methods-label">Phương thức thanh toán</div>
            <div class="dt-methods-grid">
              <label class="dt-method-item <?= $paymentMethod === 'online' ? 'is-selected' : '' ?>">
                <input type="radio" name="payment_method" value="online" <?= $paymentMethod === 'online' ? 'checked' : '' ?>>
                <i class="fa-regular fa-credit-card"></i>
                <span>Thanh toán online</span>
                <small>(QR, Thẻ, Ví điện tử)</small>
              </label>

              <label class="dt-method-item <?= $paymentMethod === 'bank' ? 'is-selected' : '' ?>">
                <input type="radio" name="payment_method" value="bank" <?= $paymentMethod === 'bank' ? 'checked' : '' ?>>
                <i class="fa-solid fa-building-columns"></i>
                <span>Chuyển khoản ngân hàng</span>
                <small> </small>
              </label>

              <label class="dt-method-item <?= $paymentMethod === 'cash' ? 'is-selected' : '' ?>">
                <input type="radio" name="payment_method" value="cash" <?= $paymentMethod === 'cash' ? 'checked' : '' ?>>
                <i class="fa-solid fa-hand-holding-dollar"></i>
                <span>Thanh toán khi nhận tour</span>
                <small> </small>
              </label>
            </div>

            <?php if (!empty($walletError)): ?>
              <div class="checkout-wallet-error" style="margin-bottom:14px;padding:12px 14px;border-radius:12px;background:#fef2f2;border:1px solid #fecaca;color:#b91c1c;font-size:13px;font-weight:700;display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
                <span>
                  <i class="fa-solid fa-circle-exclamation"></i>
                  <?= htmlspecialchars($walletError) ?>
                </span>
                <a
                  href="index.php?controller=User&action=index&tab=wallet"
                  style="color:#1677ff;text-decoration:underline;font-weight:700;white-space:nowrap;"
                >
                  Nạp tiền ngay
                </a>
              </div>
            <?php endif; ?>

            <button type="submit" class="dt-primary-btn">
              <i class="fa-solid fa-lock"></i>
              <span>Hoàn tất đặt tour</span>
              <i class="fa-solid fa-arrow-right"></i>
            </button>
          </div>
        </div>
      </form>

    <?php else: ?>
      <!-- BƯỚC 3: ĐẶT TOUR THÀNH CÔNG -->
      <div class="dt-success-card">
        <div class="dt-success-icon">
          <i class="fa-solid fa-check"></i>
        </div>
        <h2>Đặt tour thành công!</h2>
        <p>Cảm ơn bạn đã tin tưởng <strong>DREAMTRIP</strong>. Đơn đặt tour của bạn đã được ghi nhận.</p>

        <div class="dt-success-summary">
          <div class="dt-success-col">
            <small><i class="fa-solid fa-ticket"></i> Mã đơn hàng</small>
            <strong><?= htmlspecialchars($bookingCode) ?></strong>
          </div>
          <div class="dt-success-col">
            <small><i class="fa-solid fa-plane-departure"></i> Tour đã đặt</small>
            <strong><?= htmlspecialchars($title) ?></strong>
          </div>
          <div class="dt-success-col">
            <small><i class="fa-regular fa-calendar-check"></i> Ngày khởi hành</small>
            <strong><?= htmlspecialchars($formatViDate($departureDate)) ?></strong>
          </div>
          <div class="dt-success-col">
            <small><i class="fa-regular fa-clock"></i> Thời gian</small>
            <strong><?= htmlspecialchars($selectedDuration) ?></strong>
          </div>
          <div class="dt-success-col">
            <small><i class="fa-solid fa-wallet"></i> Tổng tiền</small>
            <strong class="is-highlight"><?= number_format($totalPrice, 0, ',', '.') . 'đ' ?></strong>
          </div>
        </div>

        <div class="dt-success-actions">
          <a href="index.php?controller=Home&action=index" class="dt-primary-btn dt-btn-inline">
            <i class="fa-solid fa-house"></i>
            <span>Về trang chủ</span>
          </a>
          <a href="index.php?controller=User&action=index&tab=orders" class="dt-secondary-btn">
            <i class="fa-solid fa-list-check"></i>
            <span>Xem đơn đặt tour của tôi</span>
          </a>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>

<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
(() => {
  const unitPrice = <?= json_encode($unitPrice) ?>;
  const hasKidsPromo = <?= json_encode((bool) $hasKidsPromo) ?>;

  function formatVnd(amount) {
    return Math.round(amount).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.') + 'đ';
  }

  function recalc() {
    const adultsEl = document.getElementById('dtAdultsInput');
    const childrenEl = document.getElementById('dtChildrenInput');
    const infantsEl = document.getElementById('dtInfantsInput');
    if (!adultsEl || !childrenEl || !infantsEl) return;

    const adults = Math.max(1, parseInt(adultsEl.value || '1', 10));
    const children = Math.max(0, parseInt(childrenEl.value || '0', 10));
    const infants = Math.max(0, parseInt(infantsEl.value || '0', 10)); // giữ để gửi POST, không cộng tiền

    const childRate = (hasKidsPromo && children > 0) ? (0.7 * 0.8) : 0.7;
    const kidsDiscount = (hasKidsPromo && children > 0) ? Math.round(unitPrice * 0.7 * 0.2 * children) : 0;

    const base = unitPrice * adults;
    const surcharge = unitPrice * childRate * children; // em bé = 0đ
    const total = base + surcharge;

    const baseLabel = document.getElementById('dtBaseLabel');
    const baseAmt = document.getElementById('dtBaseAmount');
    const surAmt = document.getElementById('dtSurchargeAmount');
    const totAmt = document.getElementById('dtTotalAmount');
    const promoRow = document.getElementById('dtKidsPromoRow');
    const promoAmt = document.getElementById('dtKidsDiscount');

    if (baseLabel) baseLabel.textContent = `Tour cơ bản (${adults} người lớn)`;
    if (baseAmt) baseAmt.textContent = formatVnd(base);
    if (surAmt) surAmt.textContent = formatVnd(surcharge);
    if (totAmt) totAmt.textContent = formatVnd(total);
    if (promoRow) promoRow.style.display = (hasKidsPromo && children > 0) ? 'flex' : 'none';
    if (promoAmt) promoAmt.textContent = '-' + formatVnd(kidsDiscount);
  }

  document.querySelectorAll('.js-cnt-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
      const target = btn.dataset.target;
      const delta = parseInt(btn.dataset.delta || '0', 10);
      const input =
        target === 'adults' ? document.getElementById('dtAdultsInput') :
        target === 'children' ? document.getElementById('dtChildrenInput') :
        document.getElementById('dtInfantsInput');
      if (!input) return;

      const minVal = parseInt(input.min || '0', 10);
      const maxVal = parseInt(input.max || '30', 10);
      const next = Math.min(maxVal, Math.max(minVal, (parseInt(input.value || '0', 10) || 0) + delta));
      input.value = String(next);
      recalc();
    });
  });

  // Chọn nhanh thời gian gợi ý hoặc tự nhập vào #dtCustomDuration
  const durInput = document.getElementById('dtCustomDuration');
  const durChips = document.querySelectorAll('.js-duration-chip');

  function syncDurationChips() {
    if (!durInput || !durChips.length) return;
    const cur = durInput.value.trim();
    durChips.forEach((chip) => {
      const active = (chip.dataset.val || '') === cur;
      chip.style.background = active ? '#2563eb' : '#f8fafc';
      chip.style.color = active ? '#ffffff' : '#334155';
      chip.style.borderColor = active ? '#2563eb' : '#cbd5e1';
    });
  }

  durChips.forEach((chip) => {
    chip.addEventListener('click', () => {
      if (!durInput) return;
      durInput.value = chip.dataset.val || '';
      syncDurationChips();
    });
  });

  if (durInput) {
    durInput.addEventListener('input', syncDurationChips);
    syncDurationChips();
  }

  document.querySelectorAll('.dt-method-item input[type="radio"]').forEach((radio) => {
    radio.addEventListener('change', () => {
      document.querySelectorAll('.dt-method-item').forEach((item) => item.classList.remove('is-selected'));
      const parent = radio.closest('.dt-method-item');
      if (parent) parent.classList.add('is-selected');
    });
  });

  const dateInput = document.getElementById('dtDepartureDate');
  const noteEl = document.getElementById('dtCheckoutAvailNote');
  if (dateInput && typeof flatpickr !== 'undefined') {
    const tourId = parseInt(dateInput.dataset.tourId || '0', 10);
    const todayStr = new Date().toISOString().slice(0, 10);
    const cache = {};
    let initDisabled = [];
    try {
      initDisabled = JSON.parse(dateInput.dataset.initDisabled || '[]');
    } catch (e) {
      initDisabled = [];
    }

    async function fetchMonth(y, m) {
      const key = `${tourId}_${y}_${m}`;
      if (cache[key]) return cache[key];
      const res = await fetch(`index.php?controller=Booking&action=monthAvailability&tour_id=${tourId}&year=${y}&month=${m}`);
      const data = await res.json();
      cache[key] = data;
      return data;
    }

    async function syncMonth(instance) {
      const y = instance.currentYear;
      const m = instance.currentMonth + 1;
      const info = await fetchMonth(y, m);
      if (info && info.ok) {
        instance.set('disable', info.unavailable_dates || []);
        if (noteEl) {
          noteEl.innerHTML = `Tháng ${info.month}/${info.year} (${info.days_in_month} ngày): làm mờ (không chọn được) <strong>${info.unavailable_count}</strong> ngày hết lịch (ngày ${(info.unavailable_days || []).join(', ')}).`;
        }
      }
    }

    flatpickr(dateInput, {
      dateFormat: 'Y-m-d',
      minDate: todayStr,
      disable: initDisabled,
      onMonthChange: function (d, s, inst) { syncMonth(inst); },
      onYearChange: function (d, s, inst) { syncMonth(inst); }
    });
  }
})();
</script>
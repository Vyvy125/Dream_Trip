<?php
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
if (date_default_timezone_get() !== 'Asia/Ho_Chi_Minh') {
  date_default_timezone_set('Asia/Ho_Chi_Minh');
}
$fullname = (string) ($user['fullname'] ?? 'Người dùng');
$email    = (string) ($user['email'] ?? '');
$phone    = (string) ($user['phone'] ?? 'Chưa cập nhật');
$district = trim((string) ($user['district'] ?? ''));
$province = trim((string) ($user['province'] ?? ''));

$addressParts = array_filter([$district, $province], fn($v) => $v !== '');
$address = !empty($addressParts) ? implode(', ', $addressParts) : 'Chưa cập nhật';

$rawBirthday = trim((string) ($user['birthday'] ?? ''));
if ($rawBirthday !== '' && $rawBirthday !== '0000-00-00') {
  $ts = strtotime($rawBirthday);
  $birthdayFormatted = $ts ? date('d/m/Y', $ts) : $rawBirthday;
  $birthdayInput = $ts ? date('Y-m-d', $ts) : '';
} else {
  $birthdayFormatted = 'Chưa cập nhật';
  $birthdayInput = '';
}

$bannerBg = is_file(__DIR__ . '/../../public/images/slide/slide_2.jpg')
  ? 'public/images/slide/slide_2.jpg'
  : (is_file(__DIR__ . '/../../public/images/slide/slide.jpg')
    ? 'public/images/slide/slide.jpg'
    : 'public/images/tours/halong.jpg');

$activeTab = $_GET['tab'] ?? 'profile';
if (!in_array($activeTab, ['profile', 'orders', 'wallet', 'notifications'], true)) {
  $activeTab = 'profile';
}

$userBookingsList   = $userBookingsList ?? [];
$allUserBookings    = $allUserBookings ?? [];
$bookingCounts      = $bookingCounts ?? ['all' => 0, 'paid' => 0, 'pending' => 0, 'cancelled' => 0];
$bookingStatus      = $bookingStatus ?? 'all';
$bookingPage        = $bookingPage ?? 1;
$bookingTotalPages  = $bookingTotalPages ?? 1;
$favoriteToursList  = $favoriteToursList ?? [];
$walletBalance      = (float) ($walletBalance ?? 0);
$walletTransactions = $walletTransactions ?? [];
$txPeriod           = $txPeriod ?? '3m';
$userNotifications  = $userNotifications ?? [];
$notifCounts        = $notifCounts ?? ['all' => 0, 'booking' => 0, 'promo' => 0, 'system' => 0, 'unread' => 0];
$notifCategory      = $notifCategory ?? 'all';
$stats              = $stats ?? ['bookings' => count($allUserBookings), 'favorites' => count($favoriteToursList), 'reviews' => 0];

$formatDateVi = static function (?string $dt, string $fmt = 'd/m/Y'): string {
  if (!$dt) return '--';
  $ts = strtotime($dt);
  return $ts ? date($fmt, $ts) : htmlspecialchars($dt);
};

$formatRelativeVi = static function (?string $dt): string {
  if (!$dt) return 'Vừa xong';
  $ts = strtotime($dt);
  if (!$ts) return 'Vừa xong';
  $diff = max(0, time() - $ts);
  if ($diff < 60) return 'Vừa xong';
  if ($diff < 3600) return floor($diff / 60) . ' phút trước';
  if ($diff < 86400) return floor($diff / 3600) . ' giờ trước';
  if ($diff < 604800) return floor($diff / 86400) . ' ngày trước';
  return floor($diff / 604800) . ' tuần trước';
};

$resolveTourImg = static function (?string $imgName): string {
  $clean = trim((string) $imgName);
  if ($clean === '') {
    return 'public/images/tours/halong.jpg';
  }
  if (preg_match('#^(https?://|public/)#i', $clean)) {
    return $clean;
  }
  return 'public/images/tours/' . rawurlencode($clean);
};

$buildUserOrderUrl = static function (array $extra = []) use ($bookingStatus, $bookingPage): string {
  $q = array_merge([
    'controller'     => 'User',
    'action'         => 'index',
    'tab'            => 'orders',
    'booking_status' => $bookingStatus,
    'booking_page'   => $bookingPage,
  ], $extra);
  return 'index.php?' . http_build_query($q);
};

$buildNotifUrl = static function (array $extra = []) use ($notifCategory): string {
  $q = array_merge([
    'controller' => 'User',
    'action'     => 'index',
    'tab'        => 'notifications',
    'notif_cat'  => $notifCategory,
  ], $extra);
  return 'index.php?' . http_build_query($q);
};
?>

<link rel="stylesheet" href="public/css/user-index.css">
<link rel="stylesheet" href="public/css/user-dashboard-ext.css">

<section class="user-dashboard">
  <div class="user-dashboard__container">
    <!-- SIDEBAR TRÁI -->
    <aside class="user-sidebar">
      <div class="user-sidebar__profile">
        <div class="user-sidebar__avatar-wrap">
          <div class="user-sidebar__avatar">
            <i class="fa-solid fa-user"></i>
          </div>
          <span class="user-sidebar__cam" title="Ảnh đại diện">
            <i class="fa-solid fa-camera"></i>
          </span>
        </div>
        <h2 class="user-sidebar__name"><?= htmlspecialchars($fullname) ?></h2>
        <p class="user-sidebar__email"><?= htmlspecialchars($email) ?></p>
      </div>

      <nav class="user-sidebar__menu">
        <a href="index.php?controller=User&action=index&tab=profile" class="user-sidebar__link <?= $activeTab === 'profile' ? 'is-active' : '' ?>">
          <i class="fa-solid fa-address-card"></i>
          <span>Trang cá nhân</span>
        </a>
        <a href="index.php?controller=User&action=index&tab=orders" class="user-sidebar__link <?= $activeTab === 'orders' ? 'is-active' : '' ?>">
          <i class="fa-regular fa-calendar-check"></i>
          <span>Đơn đặt tour</span>
        </a>
        <a href="index.php?controller=Schedule&action=index&fav_first=1#favoriteSchedules" class="user-sidebar__link">
          <i class="fa-regular fa-heart"></i>
          <span>Tour yêu thích</span>
        </a>
        <a href="index.php?controller=Review&action=index&category=mine#rvMainContent" class="user-sidebar__link">
          <i class="fa-solid fa-star"></i>
          <span>Đánh giá của tôi</span>
        </a>
        <a href="index.php?controller=User&action=index&tab=wallet" class="user-sidebar__link <?= $activeTab === 'wallet' ? 'is-active' : '' ?>">
          <i class="fa-solid fa-wallet"></i>
          <span>Ví của tôi</span>
        </a>
        <a href="index.php?controller=User&action=index&tab=notifications" class="user-sidebar__link <?= $activeTab === 'notifications' ? 'is-active' : '' ?>">
          <i class="fa-regular fa-bell"></i>
          <span>Thông báo</span>
          <?php if ((int) ($notifCounts['unread'] ?? 0) > 0): ?>
            <span class="user-sidebar__badge"><?= (int) $notifCounts['unread'] ?></span>
          <?php endif; ?>
        </a>
        <a href="index.php?controller=Auth&action=logout" class="user-sidebar__link user-sidebar__link--logout">
          <i class="fa-solid fa-right-from-bracket"></i>
          <span>Đăng xuất</span>
        </a>
      </nav>
    </aside>

    <!-- NỘI DUNG PHẢI -->
    <div class="user-main">
      <!-- Banner đầu trang -->
      <div class="user-banner" style="background-image: url('<?= htmlspecialchars($bannerBg) ?>');">
        <div class="user-banner__text">
          <span>Khám phá thế giới<br>cùng DREAMTRIP!</span>
        </div>
      </div>

      <?php if ($successMsg !== ''): ?>
        <div class="user-alert user-alert--success">
          <i class="fa-solid fa-circle-check"></i>
          <span><?= htmlspecialchars($successMsg) ?></span>
        </div>
      <?php elseif ($errorMsg !== ''): ?>
        <div class="user-alert user-alert--error">
          <i class="fa-solid fa-circle-exclamation"></i>
          <span><?= htmlspecialchars($errorMsg) ?></span>
        </div>
      <?php endif; ?>

      <?php if ($activeTab === 'notifications'): ?>
        <!-- THÔNG BÁO -->
        <div class="user-card user-panel-card">
          <div class="user-panel-header">
            <h2 class="user-panel-title">
              <i class="fa-solid fa-bell"></i>
              <span>Thông báo</span>
            </h2>
            <p class="user-panel-subtitle">Cập nhật những thông tin mới nhất từ DREAMTRIP</p>
          </div>

          <div class="notif-toolbar">
            <div class="user-filter-tabs">
              <?php
                $nTabs = [
                  'all'     => 'Tất cả (' . (int) $notifCounts['all'] . ')',
                  'booking' => 'Đặt tour (' . (int) $notifCounts['booking'] . ')',
                  'promo'   => 'Ưu đãi (' . (int) $notifCounts['promo'] . ')',
                  'system'  => 'Hệ thống (' . (int) $notifCounts['system'] . ')',
                ];
                foreach ($nTabs as $key => $label):
                  $isActiveNTab = ($notifCategory === $key);
              ?>
                <a
                  href="<?= htmlspecialchars($buildNotifUrl(['notif_cat' => $key])) ?>"
                  class="user-filter-tab <?= $isActiveNTab ? 'is-active' : '' ?>"
                >
                  <?= htmlspecialchars($label) ?>
                </a>
              <?php endforeach; ?>
            </div>

            <form method="POST" action="<?= htmlspecialchars($buildNotifUrl()) ?>">
              <input type="hidden" name="form_action" value="mark_all_read">
              <button type="submit" class="notif-mark-all-btn">
                <i class="fa-solid fa-check"></i>
                <span>Đánh dấu tất cả đã đọc</span>
              </button>
            </form>
          </div>

          <?php if (empty($userNotifications)): ?>
            <div class="user-empty-box">
              <i class="fa-regular fa-bell-slash user-empty-box__icon"></i>
              <p class="user-empty-box__text">Chưa có thông báo nào.</p>
            </div>
          <?php else: ?>
            <div class="notif-list">
              <?php foreach ($userNotifications as $n): ?>
                <?php
                  $nId       = (int) ($n['id'] ?? 0);
                  $nCat      = (string) ($n['category'] ?? 'system');
                  $nIconType = (string) ($n['icon_type'] ?? 'info');
                  $isUnread  = ((int) ($n['is_read'] ?? 0) === 0);

                  $iconClass = match ($nIconType) {
                    'check' => 'fa-solid fa-circle-check',
                    'gift'  => 'fa-solid fa-gift',
                    'bell'  => 'fa-solid fa-bell',
                    default => 'fa-solid fa-circle-info',
                  };

                  $iconTone = match ($nCat) {
                    'booking' => 'notif-item__icon--booking',
                    'promo'   => 'notif-item__icon--promo',
                    default   => 'notif-item__icon--system',
                  };

                  $rawUrl = trim((string) ($n['target_url'] ?? ''));
                  if ($rawUrl !== '') {
                    $sep  = (strpos($rawUrl, '?') !== false) ? '&' : '?';
                    $href = $rawUrl . $sep . 'read_notif=' . $nId;
                  } else {
                    $href = $buildNotifUrl(['read_notif' => $nId]);
                  }

                  $nTs = !empty($n['created_at']) ? strtotime((string) $n['created_at']) : time();
                  if ($nTs === false) {
                    $nTs = time();
                  }
                ?>
                <a
                  href="<?= htmlspecialchars($href) ?>"
                  class="notif-item <?= $isUnread ? 'is-unread' : '' ?>"
                >
                  <div class="notif-item__left">
                    <span class="notif-item__icon <?= $iconTone ?>">
                      <i class="<?= $iconClass ?>"></i>
                    </span>
                    <div>
                      <h3 class="notif-item__title"><?= htmlspecialchars((string) ($n['title'] ?? '')) ?></h3>
                      <p class="notif-item__msg"><?= htmlspecialchars((string) ($n['message'] ?? '')) ?></p>
                    </div>
                  </div>
                  <div class="notif-item__right">
                    <span class="js-live-time" data-ts="<?= (int) $nTs ?>">
                      <?= htmlspecialchars($formatRelativeVi($n['created_at'] ?? null)) ?>
                    </span>
                    <?php if ($isUnread): ?>
                      <span class="notif-item__dot" title="Chưa đọc"></span>
                    <?php endif; ?>
                    <i class="fa-solid fa-chevron-right"></i>
                  </div>
                </a>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>

      <?php elseif ($activeTab === 'wallet'): ?>
        <!-- VÍ CỦA TÔI -->
        <div class="user-card user-panel-card">
          <div class="user-panel-header">
            <h2 class="user-panel-title">
              <i class="fa-solid fa-wallet"></i>
              <span>Ví của tôi</span>
            </h2>
            <p class="user-panel-subtitle">Quản lý số dư và theo dõi các giao dịch của bạn</p>
          </div>

          <div class="wallet-top-grid">
            <div class="wallet-balance-card">
              <div class="wallet-balance-card__label">Số dư hiện tại</div>
              <div class="wallet-balance-card__amount">
                <?= number_format($walletBalance, 0, ',', '.') . 'đ' ?>
              </div>

              <button type="button" class="wallet-topup-trigger" id="toggleDepositBoxBtn">
                <i class="fa-solid fa-circle-plus"></i>
                <span>Nạp tiền</span>
              </button>

              <form
                action="index.php?controller=User&action=index&tab=wallet"
                method="POST"
                class="wallet-deposit-form"
                id="walletDepositForm"
              >
                <input type="hidden" name="form_action" value="deposit_wallet">
                <input
                  type="number"
                  name="deposit_amount"
                  id="depositAmountInput"
                  class="wallet-deposit-form__input"
                  min="1"
                  step="1"
                  placeholder="Nhập số tiền muốn nạp (VNĐ)"
                  required
                >
                <button type="submit" class="wallet-deposit-form__submit">
                  Xác nhận nạp
                </button>
              </form>
            </div>

            <div class="wallet-promo-card">
              <div class="wallet-promo-card__head">
                <i class="fa-solid fa-gift"></i>
                <span>Ưu đãi của bạn</span>
              </div>
              <div class="wallet-promo-card__name">Voucher giảm giá</div>
              <div class="wallet-promo-card__desc">Giảm 100.000đ cho đơn từ 3.000.000đ</div>
            </div>
          </div>

          <div class="wallet-history-head">
            <h3 class="wallet-history-title">
              <i class="fa-solid fa-clock-rotate-left"></i>
              <span>Lịch sử giao dịch</span>
            </h3>

            <form method="GET" action="index.php">
              <input type="hidden" name="controller" value="User">
              <input type="hidden" name="action" value="index">
              <input type="hidden" name="tab" value="wallet">
              <select name="tx_period" class="wallet-period-select" onchange="this.form.submit()">
                <option value="1m" <?= $txPeriod === '1m' ? 'selected' : '' ?>>1 tháng gần nhất</option>
                <option value="3m" <?= $txPeriod === '3m' ? 'selected' : '' ?>>3 tháng gần nhất</option>
                <option value="6m" <?= $txPeriod === '6m' ? 'selected' : '' ?>>6 tháng gần nhất</option>
                <option value="all" <?= $txPeriod === 'all' ? 'selected' : '' ?>>Tất cả</option>
              </select>
            </form>
          </div>

          <?php if (empty($walletTransactions)): ?>
            <div class="user-empty-box">
              <p class="user-empty-box__text">Chưa có giao dịch nào.</p>
            </div>
          <?php else: ?>
            <div class="wallet-table-wrap">
              <table class="wallet-table">
                <thead>
                  <tr>
                    <th>Thời gian</th>
                    <th>Loại giao dịch</th>
                    <th>Nội dung</th>
                    <th class="is-right">Số tiền</th>
                    <th class="is-center">Trạng thái</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($walletTransactions as $tx): ?>
                    <?php
                      $amt = (float) ($tx['amount'] ?? 0);
                      $isPlus = $amt >= 0;
                      $amtFmt = ($isPlus ? '+' : '-') . number_format(abs($amt), 0, ',', '.') . 'đ';
                      $txStatus = (string) ($tx['status'] ?? 'success');
                    ?>
                    <tr>
                      <td class="wallet-table__time">
                        <?= htmlspecialchars($formatDateVi($tx['created_at'] ?? null, 'd/m/Y H:i')) ?>
                      </td>
                      <td class="wallet-table__type">
                        <?= htmlspecialchars((string) ($tx['title'] ?? 'Giao dịch')) ?>
                      </td>
                      <td class="wallet-table__desc">
                        <?= htmlspecialchars((string) ($tx['description'] ?? '')) ?>
                      </td>
                      <td class="wallet-table__amount is-right <?= $isPlus ? 'is-plus' : 'is-minus' ?>">
                        <?= htmlspecialchars($amtFmt) ?>
                      </td>
                      <td class="is-center">
                        <span class="wallet-status-pill">
                          <i class="fa-solid fa-circle-check"></i>
                          <span><?= $txStatus === 'failed' ? 'Thất bại' : 'Thành công' ?></span>
                        </span>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>

      <?php elseif ($activeTab === 'orders'): ?>
        <!-- ĐƠN ĐẶT TOUR -->
        <div class="user-card user-panel-card">
          <div class="user-panel-header">
            <h2 class="user-panel-title">
              <i class="fa-regular fa-calendar-check"></i>
              <span>Đơn đặt tour</span>
            </h2>
            <p class="user-panel-subtitle">Theo dõi và quản lý các đơn đặt tour của bạn</p>
          </div>

          <div class="user-filter-tabs">
            <?php
              $tabs = [
                'all'       => 'Tất cả (' . (int) $bookingCounts['all'] . ')',
                'paid'      => 'Đã thanh toán (' . (int) $bookingCounts['paid'] . ')',
                'pending'   => 'Chờ thanh toán (' . (int) $bookingCounts['pending'] . ')',
                'cancelled' => 'Đã hủy (' . (int) $bookingCounts['cancelled'] . ')',
              ];
              foreach ($tabs as $key => $label):
                $isActiveTab = ($bookingStatus === $key);
            ?>
              <a
                href="<?= htmlspecialchars($buildUserOrderUrl(['booking_status' => $key, 'booking_page' => 1])) ?>"
                class="user-filter-tab <?= $isActiveTab ? 'is-active' : '' ?>"
              >
                <?= htmlspecialchars($label) ?>
              </a>
            <?php endforeach; ?>
          </div>

          <?php if (empty($userBookingsList)): ?>
            <div class="user-empty-box">
              <i class="fa-regular fa-calendar-xmark user-empty-box__icon"></i>
              <p class="user-empty-box__text">Chưa đặt tour</p>
              <a href="index.php?controller=Explore&action=index" class="user-empty-box__cta">
                <span>Khám phá tour</span>
                <i class="fa-solid fa-arrow-right"></i>
              </a>
            </div>
          <?php else: ?>
            <div class="user-orders-list">
              <?php foreach ($userBookingsList as $idx => $ord): ?>
                <?php
                  $ordStatus = (string) ($ord['status'] ?? 'pending');
                  $imgSrc    = $resolveTourImg($ord['tour_image'] ?? '');
                  $statusClass = match ($ordStatus) {
                    'paid'      => 'user-order-badge--paid',
                    'cancelled' => 'user-order-badge--cancelled',
                    default     => 'user-order-badge--pending',
                  };
                  $statusText = match ($ordStatus) {
                    'paid'      => 'Đã thanh toán',
                    'cancelled' => 'Đã hủy',
                    default     => 'Chờ thanh toán',
                  };

                  $departStr  = $formatDateVi($ord['departure_date'] ?? null, 'd/m/Y');
                  $bookedStr  = $formatDateVi($ord['booked_at'] ?? null, 'd/m/Y - H:i');
                  $guests     = (int) ($ord['guests'] ?? 1);
                  $duration   = (string) ($ord['duration_label'] ?: ($ord['tour_duration'] ?? '3 ngày 2 đêm'));
                  $destLabel  = (string) ($ord['destination_label'] ?: ($ord['tour_region'] ?? 'Việt Nam'));
                  $totalFmt   = number_format((float) ($ord['total_price'] ?? 0), 0, ',', '.') . 'đ';
                  $payMethod  = (string) ($ord['payment_method'] ?? 'Ví DREAMTRIP');
                  $payText    = ($ordStatus === 'paid' ? 'Đã thanh toán (' : 'Chờ thanh toán (') . $payMethod . ')';
                  $codeText   = (string) ($ord['booking_code'] ?? ('#DT' . str_pad((string) ($ord['id'] ?? 0), 5, '0', STR_PAD_LEFT)));
                  $isExpanded = ($idx === 0);
                ?>
                <article class="user-order-card">
                  <div class="user-order-card__top">
                    <img
                      src="<?= htmlspecialchars($imgSrc) ?>"
                      alt="<?= htmlspecialchars($ord['tour_title'] ?? 'Tour du lịch') ?>"
                      class="user-order-card__img"
                      onerror="this.src='public/images/tours/halong.jpg';"
                    >

                    <div>
                      <span class="user-order-badge <?= $statusClass ?>">
                        <?= htmlspecialchars($statusText) ?>
                      </span>
                      <h3 class="user-order-card__title">
                        <?= htmlspecialchars($ord['tour_title'] ?? 'Tour du lịch') ?>
                      </h3>
                      <div class="user-order-card__meta">
                        <div><i class="fa-regular fa-calendar"></i> Khởi hành: <strong><?= htmlspecialchars($departStr) ?></strong></div>
                        <div><i class="fa-solid fa-user-group"></i> Số lượng: <strong><?= $guests ?> khách</strong></div>
                        <div><i class="fa-regular fa-clock"></i> Thời gian: <strong><?= htmlspecialchars($duration) ?></strong></div>
                      </div>
                      <div class="user-order-card__price">
                        <?= htmlspecialchars($totalFmt) ?>
                      </div>
                    </div>

                    <div class="user-order-card__side">
                      <div class="user-order-card__code">
                        Mã đơn: <strong><?= htmlspecialchars($codeText) ?></strong>
                      </div>

                      <a
                        href="index.php?controller=Tour&action=detail&id=<?= (int) ($ord['tour_id'] ?? 0) ?>"
                        class="user-order-card__btn"
                      >
                        <span>Xem chi tiết</span>
                        <i class="fa-solid fa-chevron-right"></i>
                      </a>
                    </div>
                  </div>

                  <?php if ($isExpanded): ?>
                    <div class="user-order-card__details">
                      <div>
                        <div class="user-order-card__details-heading">
                          <i class="fa-solid fa-circle-info"></i> Thông tin đơn hàng
                        </div>
                        <div>Ngày đặt: <strong><?= htmlspecialchars($bookedStr) ?></strong></div>
                        <div>Thanh toán: <strong><?= htmlspecialchars($payText) ?></strong></div>
                        <div>Tổng tiền: <strong class="user-order-card__total-strong"><?= htmlspecialchars($totalFmt) ?></strong></div>
                      </div>
                      <div>
                        <div class="user-order-card__details-heading">
                          <i class="fa-solid fa-plane-departure"></i> Thông tin tour
                        </div>
                        <div>Điểm đến: <strong><?= htmlspecialchars($destLabel) ?></strong></div>
                        <div>Lịch trình: <strong><?= htmlspecialchars($duration) ?></strong></div>
                        <div>Khởi hành: <strong><?= htmlspecialchars($departStr) ?></strong></div>
                      </div>
                    </div>
                  <?php endif; ?>
                </article>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <?php if ($bookingTotalPages > 1): ?>
            <div class="user-pagination">
              <?php for ($p = 1; $p <= $bookingTotalPages; $p++): ?>
                <a
                  href="<?= htmlspecialchars($buildUserOrderUrl(['booking_page' => $p])) ?>"
                  class="user-pagination__item <?= $p === $bookingPage ? 'is-active' : '' ?>"
                >
                  <?= $p ?>
                </a>
              <?php endfor; ?>
            </div>
          <?php endif; ?>
        </div>

      <?php else: ?>
        <!-- Hàng 1: Thông tin cá nhân (Trái) & Thống kê của bạn (Phải) -->
        <div class="user-grid-top" id="profileSection">
          <div class="user-card">
            <div class="user-card__head">
              <h3>
                <i class="fa-solid fa-user"></i>
                <span>Thông tin cá nhân</span>
              </h3>
              <button type="button" class="user-edit-btn" id="toggleEditProfileBtn">
                <i class="fa-solid fa-pen"></i>
                <span>Chỉnh sửa</span>
              </button>
            </div>

            <div class="user-info-grid" id="userInfoView">
              <div class="user-info-item">
                <span class="user-info-item__icon"><i class="fa-regular fa-user"></i></span>
                <div>
                  <small>Họ và tên</small>
                  <strong><?= htmlspecialchars($fullname) ?></strong>
                </div>
              </div>

              <div class="user-info-item">
                <span class="user-info-item__icon"><i class="fa-regular fa-calendar"></i></span>
                <div>
                  <small>Ngày sinh</small>
                  <strong><?= htmlspecialchars($birthdayFormatted) ?></strong>
                </div>
              </div>

              <div class="user-info-item">
                <span class="user-info-item__icon"><i class="fa-regular fa-envelope"></i></span>
                <div>
                  <small>Email</small>
                  <strong><?= htmlspecialchars($email) ?></strong>
                </div>
              </div>

              <div class="user-info-item">
                <span class="user-info-item__icon"><i class="fa-solid fa-location-dot"></i></span>
                <div>
                  <small>Địa chỉ (Quận/Huyện, Tỉnh/TP)</small>
                  <strong><?= htmlspecialchars($address) ?></strong>
                </div>
              </div>

              <div class="user-info-item">
                <span class="user-info-item__icon"><i class="fa-solid fa-phone"></i></span>
                <div>
                  <small>Số điện thoại</small>
                  <strong><?= htmlspecialchars($phone !== '' ? $phone : 'Chưa cập nhật') ?></strong>
                </div>
              </div>

              <div class="user-info-item">
                <span class="user-info-item__icon"><i class="fa-regular fa-clock"></i></span>
                <div>
                  <small>Ngày tham gia</small>
                  <strong><?= htmlspecialchars((string) ($user['created_at'] ?? '')) ?></strong>
                </div>
              </div>
            </div>

            <form action="index.php?controller=User&action=index" method="POST" class="user-edit-form is-hidden" id="userEditForm">
              <input type="hidden" name="form_action" value="update_profile">
              <div class="user-edit-form__grid">
                <label>
                  <span>Họ và tên</span>
                  <input type="text" name="fullname" value="<?= htmlspecialchars($fullname) ?>" required>
                </label>
                <label>
                  <span>Ngày sinh</span>
                  <input type="date" name="birthday" value="<?= htmlspecialchars($birthdayInput) ?>">
                </label>
                <label>
                  <span>Số điện thoại</span>
                  <input type="text" name="phone" value="<?= htmlspecialchars((string) ($user['phone'] ?? '')) ?>">
                </label>
                <label>
                  <span>Quận / Huyện</span>
                  <input type="text" name="district" value="<?= htmlspecialchars($district) ?>">
                </label>
                <label>
                  <span>Tỉnh / Thành phố</span>
                  <input type="text" name="province" value="<?= htmlspecialchars($province) ?>">
                </label>
                <label>
                  <span>Email (không đổi)</span>
                  <input type="email" value="<?= htmlspecialchars($email) ?>" disabled>
                </label>
              </div>
              <div class="user-edit-form__actions">
                <button type="button" class="user-btn-cancel" id="cancelEditProfileBtn">Hủy</button>
                <button type="submit" class="user-btn-save">Lưu thay đổi</button>
              </div>
            </form>
          </div>

          <div class="user-card">
            <div class="user-card__head">
              <h3>
                <i class="fa-solid fa-chart-simple"></i>
                <span>Thống kê của bạn</span>
              </h3>
            </div>

            <div class="user-stats-list">
              <div class="user-stat-item">
                <span class="user-stat-item__icon user-stat-item__icon--blue">
                  <i class="fa-solid fa-plane-departure"></i>
                </span>
                <div>
                  <strong><?= (int) $stats['bookings'] ?></strong>
                  <small>Đơn đặt tour</small>
                </div>
              </div>

              <div class="user-stat-item">
                <span class="user-stat-item__icon user-stat-item__icon--pink">
                  <i class="fa-solid fa-heart"></i>
                </span>
                <div>
                  <strong><?= (int) $stats['favorites'] ?></strong>
                  <small>Tour yêu thích</small>
                </div>
              </div>

              <div class="user-stat-item">
                <span class="user-stat-item__icon user-stat-item__icon--amber">
                  <i class="fa-solid fa-star"></i>
                </span>
                <div>
                  <strong><?= (int) $stats['reviews'] ?></strong>
                  <small>Đánh giá</small>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Hàng 2: Đơn đặt tour gần đây & Tour yêu thích -->
        <div class="user-grid-bottom">
          <div class="user-card">
            <div class="user-card__head">
              <h3>
                <i class="fa-regular fa-calendar-check"></i>
                <span>Đơn đặt tour gần đây</span>
              </h3>
              <a href="index.php?controller=User&action=index&tab=orders" class="user-card__more">Xem tất cả →</a>
            </div>

            <?php if (empty($allUserBookings)): ?>
              <p class="user-empty-inline">Chưa đặt tour</p>
            <?php else: ?>
              <?php $recentOrd = $allUserBookings[0]; ?>
              <div class="user-mini-tour">
                <img
                  src="<?= htmlspecialchars($resolveTourImg($recentOrd['tour_image'] ?? '')) ?>"
                  alt="<?= htmlspecialchars($recentOrd['tour_title'] ?? 'Tour du lịch') ?>"
                  onerror="this.src='public/images/tours/halong.jpg'"
                >
                <div class="user-mini-tour__info">
                  <h4><?= htmlspecialchars($recentOrd['tour_title'] ?? 'Tour du lịch') ?></h4>
                  <p><i class="fa-regular fa-calendar"></i> <?= htmlspecialchars($formatDateVi($recentOrd['departure_date'] ?? null)) ?></p>
                  <span class="user-status-badge">
                    <?= htmlspecialchars(($recentOrd['status'] ?? '') === 'paid' ? 'Đã thanh toán' : (($recentOrd['status'] ?? '') === 'cancelled' ? 'Đã hủy' : 'Chờ thanh toán')) ?>
                  </span>
                </div>
                <a href="index.php?controller=User&action=index&tab=orders" class="user-mini-tour__btn">Xem chi tiết</a>
              </div>
            <?php endif; ?>
          </div>

          <div class="user-card">
            <div class="user-card__head">
              <h3>
                <i class="fa-solid fa-heart"></i>
                <span>Tour yêu thích</span>
              </h3>
              <a href="index.php?controller=Schedule&action=index&fav_first=1#favoriteSchedules" class="user-card__more">Xem tất cả →</a>
            </div>

            <?php if (empty($favoriteToursList)): ?>
              <p class="user-empty-inline">Bạn chưa có tour yêu thích nào</p>
            <?php else: ?>
              <?php $recentFav = $favoriteToursList[0]; ?>
              <div class="user-mini-tour">
                <img
                  src="<?= htmlspecialchars($resolveTourImg($recentFav['image'] ?? '')) ?>"
                  alt="<?= htmlspecialchars($recentFav['title'] ?? 'Tour yêu thích') ?>"
                  onerror="this.src='public/images/tours/halong.jpg'"
                >
                <div class="user-mini-tour__info">
                  <h4><?= htmlspecialchars($recentFav['title'] ?? 'Tour yêu thích') ?></h4>
                  <p class="user-mini-tour__rating"><i class="fa-solid fa-star"></i> <?= htmlspecialchars((string) ($recentFav['duration'] ?? '3 ngày 2 đêm')) ?></p>
                </div>
              </div>
            <?php endif; ?>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const toggleBtn = document.getElementById('toggleEditProfileBtn');
  const cancelBtn = document.getElementById('cancelEditProfileBtn');
  const viewBox = document.getElementById('userInfoView');
  const editForm = document.getElementById('userEditForm');

  if (toggleBtn && viewBox && editForm) {
    toggleBtn.addEventListener('click', () => {
      viewBox.classList.add('is-hidden');
      editForm.classList.remove('is-hidden');
    });
  }
  if (cancelBtn && viewBox && editForm) {
    cancelBtn.addEventListener('click', () => {
      editForm.classList.add('is-hidden');
      viewBox.classList.remove('is-hidden');
    });
  }

  const toggleDepositBtn = document.getElementById('toggleDepositBoxBtn');
  const depositInput = document.getElementById('depositAmountInput');
  if (toggleDepositBtn && depositInput) {
    toggleDepositBtn.addEventListener('click', () => {
      depositInput.focus();
      depositInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });
  }
});

function formatRelativeViJs(tsSec) {
  const nowSec = Math.floor(Date.now() / 1000);
  const diff = Math.max(0, nowSec - tsSec);
  if (diff < 60) return 'Vừa xong';
  if (diff < 3600) return Math.floor(diff / 60) + ' phút trước';
  if (diff < 86400) return Math.floor(diff / 3600) + ' giờ trước';
  if (diff < 604800) return Math.floor(diff / 86400) + ' ngày trước';
  return Math.floor(diff / 604800) + ' tuần trước';
}

function updateAllLiveTimes() {
  document.querySelectorAll('.js-live-time[data-ts]').forEach((el) => {
    const ts = parseInt(el.getAttribute('data-ts') || '0', 10);
    if (ts > 0) {
      el.textContent = formatRelativeViJs(ts);
    }
  });
}

updateAllLiveTimes();
setInterval(updateAllLiveTimes, 1000);
</script>
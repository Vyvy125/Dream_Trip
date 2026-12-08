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

          <?php if (!empty($reschedulePreview)): ?>
            <?php
              $pOld     = (float) ($reschedulePreview['old_price'] ?? 0);
              $pNew     = (float) ($reschedulePreview['new_price'] ?? 0);
              $pDiff    = (float) ($reschedulePreview['diff'] ?? 0);
              $pDurText = trim((string) ($reschedulePreview['new_duration_label'] ?? $reschedulePreview['duration_label'] ?? ''));
            ?>
            <div class="user-card" style="margin-bottom:16px;border:1px solid #2563eb;background:#eff6ff;">
              <h3 style="margin:0 0 8px;">Xác nhận thay đổi lịch trình — Đơn <?= htmlspecialchars((string) $reschedulePreview['booking_code']) ?></h3>
              <p style="margin:4px 0;">Tour: <strong><?= htmlspecialchars((string) $reschedulePreview['tour_title']) ?></strong> (<?= (int) $reschedulePreview['guests'] ?> khách)</p>
              <p style="margin:4px 0;">Ngày khởi hành: <strong><?= htmlspecialchars((string) $reschedulePreview['old_date']) ?></strong> → <strong><?= htmlspecialchars((string) $reschedulePreview['new_date']) ?></strong></p>
              <?php if ($pDurText !== ''): ?>
                <p style="margin:4px 0;">Thời gian đi: <strong><?= htmlspecialchars($pDurText) ?></strong></p>
              <?php endif; ?>
              <p style="margin:8px 0;">
                Giá cũ: <strong><?= number_format($pOld, 0, ',', '.') . 'đ' ?></strong> |
                Giá mới: <strong style="color:#2563eb;"><?= number_format($pNew, 0, ',', '.') . 'đ' ?></strong>
              </p>
              <p style="margin:4px 0 12px;">
                <?php if ($pDiff > 0): ?>
                  Chênh lệch: <strong style="color:#dc2626;">Giá tăng +<?= number_format($pDiff, 0, ',', '.') . 'đ' ?></strong> (Thanh toán thêm)
                <?php elseif ($pDiff < 0): ?>
                  Chênh lệch: <strong style="color:#047857;">Giá giảm -<?= number_format(abs($pDiff), 0, ',', '.') . 'đ' ?></strong> (Hoàn tiền vào ví)
                <?php else: ?>
                  Chênh lệch: <strong>Không đổi</strong> (Xác nhận cập nhật)
                <?php endif; ?>
              </p>
              <div style="display:flex;gap:10px;flex-wrap:wrap;">
                <form method="POST" action="<?= htmlspecialchars($buildUserOrderUrl()) ?>" style="margin:0;">
                  <input type="hidden" name="form_action" value="confirm_reschedule">
                  <input type="hidden" name="booking_id" value="<?= (int) $reschedulePreview['booking_id'] ?>">
                  <input type="hidden" name="new_departure_date" value="<?= htmlspecialchars((string) $reschedulePreview['new_date']) ?>">
                  <input type="hidden" name="new_adults" value="<?= (int) ($reschedulePreview['adults'] ?? 1) ?>">
                  <input type="hidden" name="new_children" value="<?= (int) ($reschedulePreview['children'] ?? 0) ?>">
                  <input type="hidden" name="new_infants" value="<?= (int) ($reschedulePreview['infants'] ?? 0) ?>">
                  <input type="hidden" name="new_duration_label" value="<?= htmlspecialchars((string) ($reschedulePreview['new_duration_label'] ?? $reschedulePreview['duration_label'] ?? '')) ?>">
                  <button type="submit" class="user-empty-box__cta" style="border:none;cursor:pointer;">Xác nhận thay đổi</button>
                </form>
                <a href="<?= htmlspecialchars($buildUserOrderUrl()) ?>" class="user-order-card__btn">Hủy thay đổi</a>
              </div>
            </div>
          <?php endif; ?>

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
                  $ordId      = (int) ($ord['id'] ?? 0);
                  $tourId     = (int) ($ord['tour_id'] ?? 0);
                  $ordStatus  = (string) ($ord['status'] ?? 'pending');
                  $imgSrc     = $resolveTourImg($ord['tour_image'] ?? '');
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
                  $guests     = max(1, (int) ($ord['guests'] ?? 1));
                  $duration   = (string) ($ord['duration_label'] ?: ($ord['tour_duration'] ?? '3 ngày 2 đêm'));
                  $destLabel  = (string) ($ord['destination_label'] ?: ($ord['tour_region'] ?? 'Việt Nam'));
                  $totalFmt   = number_format((float) ($ord['total_price'] ?? 0), 0, ',', '.') . 'đ';
                  $payMethod  = (string) ($ord['payment_method'] ?? 'Ví DREAMTRIP');
                  $payText    = ($ordStatus === 'paid' ? 'Đã thanh toán (' : 'Chờ thanh toán (') . $payMethod . ')';
                  $codeText   = (string) ($ord['booking_code'] ?? ('#DT' . str_pad((string) $ordId, 5, '0', STR_PAD_LEFT)));
                  $isExpanded = ($idx === 0);

                  $previewMatchId = (int) ($reschedulePreview['booking_id'] ?? 0);
                  $openPanelByDefault = ($previewMatchId === $ordId);
                  $panelDateVal   = $openPanelByDefault
                    ? (string) ($reschedulePreview['new_date'] ?? ($ord['departure_date'] ?? ''))
                    : (string) ($ord['departure_date'] ?? '');
                  $panelGuestsVal = $openPanelByDefault
                    ? max(1, (int) ($reschedulePreview['guests'] ?? $guests))
                    : $guests;
                  $panelDurVal    = $openPanelByDefault
                    ? (string) ($reschedulePreview['new_duration_label'] ?? $reschedulePreview['duration_label'] ?? $duration)
                    : $duration;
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
                        href="index.php?controller=Tour&action=detail&id=<?= $tourId ?>"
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
                  <?php if ($ordStatus !== 'cancelled'): ?>
                    <?php
                      $schedModel = $tourModel ?? new TourModel();
                      $curDepTs   = !empty($ord['departure_date']) ? strtotime((string) $ord['departure_date']) : time();
                      $initYear   = (int) date('Y', $curDepTs ?: time());
                      $initMonth  = (int) date('m', $curDepTs ?: time());
                      $mAvail     = $schedModel->getMonthAvailability($tourId, $initYear, $initMonth);

                      // Tách người lớn / trẻ nhỏ / em bé từ note nếu có, mặc định người lớn = guests
                      $initAdults   = max(1, (int) ($ord['guests'] ?? 1));
                      $initChildren = 0;
                      $initInfants  = 0;
                      $rawNote      = (string) ($ord['note'] ?? '');
                      if (preg_match('/Người lớn:\s*(\d+)/iu', $rawNote, $mA)) {
                        $initAdults = max(1, (int) $mA[1]);
                      }
                      if (preg_match('/Trẻ em:\s*(\d+)/iu', $rawNote, $mC)) {
                        $initChildren = max(0, (int) $mC[1]);
                      }
                      if (preg_match('/Em bé:\s*(\d+)/iu', $rawNote, $mI)) {
                        $initInfants = max(0, (int) $mI[1]);
                      }

                      $panelAdults   = $openPanelByDefault ? max(1, (int) ($reschedulePreview['adults'] ?? $initAdults)) : $initAdults;
                      $panelChildren = $openPanelByDefault ? max(0, (int) ($reschedulePreview['children'] ?? $initChildren)) : $initChildren;
                      $panelInfants  = $openPanelByDefault ? max(0, (int) ($reschedulePreview['infants'] ?? $initInfants)) : $initInfants;

                      $unitPriceRaw  = (float) ($ord['unit_price'] ?? 0);
                      if ($unitPriceRaw <= 0) {
                        $unitPriceRaw = (float) ($ord['tour_price'] ?? 0);
                      }
                      if ($unitPriceRaw <= 0) {
                        $unitPriceRaw = (float) ($ord['total_price'] ?? 0) / max(1, (int) ($ord['guests'] ?? 1));
                      }

                      $baseDurLabelRaw = (string) (($ord['tour_duration'] ?? '') ?: ($ord['duration_label'] ?? '3 ngày 2 đêm'));
                      $baseDaysRaw     = preg_match('/(\d+)\s*ngày/iu', $baseDurLabelRaw, $mBaseD) ? max(1, (int) $mBaseD[1]) : 1;
                      $oldDateRaw      = substr((string) ($ord['departure_date'] ?? ''), 0, 10);
                      $oldTotalRaw     = (float) ($ord['total_price'] ?? 0);

                      $durationOptions = [
                        '2 ngày 1 đêm',
                        '3 ngày 2 đêm',
                        '4 ngày 3 đêm',
                        '5 ngày 4 đêm',
                        '6 ngày 5 đêm',
                        '7 ngày 6 đêm',
                      ];
                      if (!in_array($duration, $durationOptions, true) && trim($duration) !== '') {
                        array_unshift($durationOptions, $duration);
                      }
                    ?>
                    <div style="margin-top:12px;">
                      <button
                        type="button"
                        class="user-order-card__btn"
                        onclick="toggleOrderScheduleModal(<?= $ordId ?>)"
                        style="cursor:pointer;"
                      >
                        <i class="fa-regular fa-pen-to-square"></i>
                        <span>Thay đổi thông tin lịch trình</span>
                      </button>

                      <div
                        id="orderSchedulePanel_<?= $ordId ?>"
                        style="display:<?= $openPanelByDefault ? 'block' : 'none' ?>;margin-top:12px;padding:16px;border:1px solid #bfdbfe;background:#f8fafc;border-radius:10px;"
                      >
                        <div style="margin-bottom:12px;padding-bottom:10px;border-bottom:1px solid #e2e8f0;font-size:13.5px;color:#1e293b;">
                          <div style="font-weight:700;margin-bottom:4px;">
                            Thông tin tour: <?= htmlspecialchars((string) ($ord['tour_title'] ?? 'Tour du lịch')) ?>
                          </div>
                          <div style="color:#475569;display:flex;flex-wrap:wrap;gap:14px;">
                            <span>Điểm đến: <strong><?= htmlspecialchars($destLabel) ?></strong></span>
                            <span>Khởi hành hiện tại: <strong><?= htmlspecialchars($departStr) ?></strong></span>
                            <span>Số khách hiện tại: <strong><?= $guests ?> khách</strong></span>
                            <span>Thời gian hiện tại: <strong><?= htmlspecialchars($duration) ?></strong></span>
                            <span>Giá hiện tại: <strong><?= htmlspecialchars($totalFmt) ?></strong></span>
                          </div>
                        </div>

                        <form method="POST" action="<?= htmlspecialchars($buildUserOrderUrl()) ?>" oninput="updateScheduleGuestSummary(<?= $ordId ?>)">
                          <input type="hidden" name="form_action" value="preview_reschedule">
                          <input type="hidden" name="booking_id" value="<?= $ordId ?>">

                          <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px;align-items:end;">
                            <div>
                              <label style="display:block;font-size:12.5px;font-weight:600;color:#334155;margin-bottom:4px;">
                                Ngày khởi hành mới
                              </label>
                              <input
                                type="text"
                                id="dateInput_<?= $ordId ?>"
                                name="new_departure_date"
                                class="js-tour-reschedule-date"
                                data-tour-id="<?= $tourId ?>"
                                data-init-disabled="<?= htmlspecialchars(json_encode($mAvail['unavailable_dates'])) ?>"
                                value="<?= htmlspecialchars($panelDateVal) ?>"
                                placeholder="Chọn ngày khởi hành"
                                readonly
                                required
                                style="width:100%;padding:8px 10px;border:1px solid #cbd5e1;border-radius:8px;background:#fff;cursor:pointer;"
                              >
                            </div>

                            <div>
                              <label style="display:block;font-size:12.5px;font-weight:600;color:#334155;margin-bottom:4px;">
                                Thời gian chuyến đi
                              </label>
                              <input
                                type="text"
                                id="durationInput_<?= $ordId ?>"
                                name="new_duration_label"
                                list="durationPresets_<?= $ordId ?>"
                                value="<?= htmlspecialchars($panelDurVal) ?>"
                                placeholder="VD: 5 ngày 4 đêm"
                                required
                                style="width:100%;padding:8px 10px;border:1px solid #cbd5e1;border-radius:8px;background:#fff;"
                              >
                              <datalist id="durationPresets_<?= $ordId ?>">
                                <?php foreach ($durationOptions as $opt): ?>
                                  <option value="<?= htmlspecialchars($opt) ?>"></option>
                                <?php endforeach; ?>
                              </datalist>
                            </div>

                            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                              <button type="submit" class="user-order-card__btn" style="cursor:pointer;">
                                Kiểm tra & đổi lịch
                              </button>
                              <button
                                type="button"
                                onclick="toggleOrderScheduleModal(<?= $ordId ?>)"
                                style="padding:8px 12px;border:1px solid #cbd5e1;background:#fff;color:#475569;border-radius:8px;cursor:pointer;"
                              >
                                Đóng
                              </button>
                            </div>
                          </div>

                          <!-- Gợi ý nhanh các mốc thời gian -->
                          <div style="margin-top:8px;display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                            <span style="font-size:12px;color:#64748b;">Chọn nhanh thời gian:</span>
                            <?php foreach ($durationOptions as $opt): ?>
                              <button
                                type="button"
                                onclick="setDurationPreset(<?= $ordId ?>, <?= htmlspecialchars(json_encode($opt, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>)"
                                style="padding:3px 9px;font-size:12px;border-radius:999px;border:1px solid #cbd5e1;background:#fff;color:#334155;cursor:pointer;"
                              >
                                <?= htmlspecialchars($opt) ?>
                              </button>
                            <?php endforeach; ?>
                          </div>

                          <!-- Người lớn / Trẻ nhỏ / Em bé -->
                          <div style="display:grid;grid-template-columns:repeat(3,minmax(120px,1fr));gap:12px;margin-top:12px;">
                            <div>
                              <label style="display:block;font-size:12.5px;font-weight:600;color:#334155;margin-bottom:4px;">
                                Người lớn
                              </label>
                              <input
                                type="number"
                                id="adultsInput_<?= $ordId ?>"
                                name="new_adults"
                                min="1"
                                max="100"
                                value="<?= $panelAdults ?>"
                                required
                                style="width:100%;padding:8px 10px;border:1px solid #cbd5e1;border-radius:8px;background:#fff;"
                              >
                            </div>

                            <div>
                              <label style="display:block;font-size:12.5px;font-weight:600;color:#334155;margin-bottom:4px;">
                                Trẻ nhỏ
                              </label>
                              <input
                                type="number"
                                id="childrenInput_<?= $ordId ?>"
                                name="new_children"
                                min="0"
                                max="100"
                                value="<?= $panelChildren ?>"
                                style="width:100%;padding:8px 10px;border:1px solid #cbd5e1;border-radius:8px;background:#fff;"
                              >
                            </div>

                            <div>
                              <label style="display:block;font-size:12.5px;font-weight:600;color:#334155;margin-bottom:4px;">
                                Em bé (không tăng giá)
                              </label>
                              <input
                                type="number"
                                id="infantsInput_<?= $ordId ?>"
                                name="new_infants"
                                min="0"
                                max="100"
                                value="<?= $panelInfants ?>"
                                style="width:100%;padding:8px 10px;border:1px solid #cbd5e1;border-radius:8px;background:#fff;"
                              >
                            </div>
                          </div>

                          <div
                            id="guestSummary_<?= $ordId ?>"
                            data-unit-price="<?= htmlspecialchars((string) $unitPriceRaw) ?>"
                            data-old-price="<?= htmlspecialchars((string) $oldTotalRaw) ?>"
                            data-old-date="<?= htmlspecialchars($oldDateRaw) ?>"
                            data-base-days="<?= (int) $baseDaysRaw ?>"
                            style="margin-top:10px;padding:8px 12px;border-radius:8px;background:#eff6ff;border:1px solid #dbeafe;font-size:12.5px;color:#1e3a8a;display:flex;flex-wrap:wrap;justify-content:space-between;gap:8px;"
                          >
                            <span>
                              Tổng khách dự kiến: <strong><?= max(1, (int) $panelAdults + (int) $panelChildren + (int) $panelInfants) ?> khách</strong>
                              (Người lớn: <?= (int) $panelAdults ?>, Trẻ nhỏ: <?= (int) $panelChildren ?>, Em bé: <?= (int) $panelInfants ?>)
                            </span>
                            <span id="livePricePreview_<?= $ordId ?>">
                              Giá dự kiến: <strong><?= htmlspecialchars($totalFmt) ?></strong>
                            </span>
                          </div>
                        </form>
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
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  if (typeof flatpickr === 'undefined') return;

  const cache = {};
  const todayStr = new Date().toISOString().slice(0, 10);

  async function fetchMonthDisabled(tourId, year, month) {
    const key = `${tourId}_${year}_${month}`;
    if (cache[key]) return cache[key];
    const url = `index.php?controller=User&action=monthAvailability&tour_id=${encodeURIComponent(tourId)}&year=${year}&month=${month}`;
    const res = await fetch(url);
    const data = await res.json();
    cache[key] = data;
    return data;
  }

  document.querySelectorAll('.js-tour-reschedule-date').forEach(function (input) {
    const tourId = parseInt(input.dataset.tourId || '0', 10);
    let initDisabled = [];
    try {
      initDisabled = JSON.parse(input.dataset.initDisabled || '[]');
    } catch (e) {
      initDisabled = [];
    }

    const noteEl = input.closest('form') ? input.closest('form').querySelector('.js-month-avail-note') : null;

    flatpickr(input, {
      dateFormat: 'Y-m-d',
      minDate: todayStr,
      disable: initDisabled,
      onMonthChange: async function (selectedDates, dateStr, instance) {
        const y = instance.currentYear;
        const m = instance.currentMonth + 1;
        const info = await fetchMonthDisabled(tourId, y, m);
        if (info && info.ok) {
          instance.set('disable', info.unavailable_dates || []);
          if (noteEl) {
            noteEl.innerHTML = `Tháng ${info.month}/${info.year} (${info.days_in_month} ngày): đã ẩn <strong>${info.unavailable_count}</strong> ngày hết lịch (ngày ${(info.unavailable_days || []).join(', ')}).`;
          }
        }
      },
      onYearChange: async function (selectedDates, dateStr, instance) {
        const y = instance.currentYear;
        const m = instance.currentMonth + 1;
        const info = await fetchMonthDisabled(tourId, y, m);
        if (info && info.ok) {
          instance.set('disable', info.unavailable_dates || []);
          if (noteEl) {
            noteEl.innerHTML = `Tháng ${info.month}/${info.year} (${info.days_in_month} ngày): đã ẩn <strong>${info.unavailable_count}</strong> ngày hết lịch (ngày ${(info.unavailable_days || []).join(', ')}).`;
          }
        }
      }
    });
  });
});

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

if (typeof window.toggleOrderScheduleModal !== 'function') {
  window.toggleOrderScheduleModal = function(orderId) {
    var panel = document.getElementById('orderSchedulePanel_' + orderId);
    if (!panel) return;
    var nextOpen = (panel.style.display === 'none' || panel.style.display === '') ? 'block' : 'none';
    panel.style.display = nextOpen;
    if (nextOpen === 'block' && typeof window.updateScheduleGuestSummary === 'function') {
      window.updateScheduleGuestSummary(orderId);
    }
  };
}
if (typeof window.parseDaysLabel !== 'function') {
  window.parseDaysLabel = function(str) {
    if (!str) return 1;
    var mDay = String(str).match(/(\d+)\s*ngày/i);
    if (mDay) return Math.max(1, parseInt(mDay[1], 10) || 1);
    var mNum = String(str).match(/(\d+)/);
    return mNum ? Math.max(1, parseInt(mNum[1], 10) || 1) : 1;
  };
}
if (typeof window.updateScheduleGuestSummary !== 'function') {
  window.updateScheduleGuestSummary = function(orderId) {
    var aEl = document.getElementById('adultsInput_' + orderId);
    var cEl = document.getElementById('childrenInput_' + orderId);
    var iEl = document.getElementById('infantsInput_' + orderId);
    var dEl = document.getElementById('dateInput_' + orderId);
    var durEl = document.getElementById('durationInput_' + orderId);
    var out = document.getElementById('guestSummary_' + orderId);
    var priceOut = document.getElementById('livePricePreview_' + orderId);
    if (!aEl || !cEl || !iEl || !out) return;

    var a = Math.max(1, parseInt(aEl.value || '1', 10) || 1);
    var c = Math.max(0, parseInt(cEl.value || '0', 10) || 0);
    var i = Math.max(0, parseInt(iEl.value || '0', 10) || 0);
    var totalGuests = a + c + i;

    var unitPrice = parseFloat(out.getAttribute('data-unit-price') || '0') || 0;
    var oldPrice = parseFloat(out.getAttribute('data-old-price') || '0') || 0;
    var oldDateStr = out.getAttribute('data-old-date') || '';
    var baseDays = parseInt(out.getAttribute('data-base-days') || '1', 10) || 1;

    var guestBase = (a * unitPrice) + (c * (unitPrice * 0.7));

    var dateSurcharge = 0;
    var newDateStr = dEl ? String(dEl.value || '').slice(0, 10) : '';
    if (oldDateStr && newDateStr) {
      var tOld = Date.parse(oldDateStr + 'T00:00:00');
      var tNew = Date.parse(newDateStr + 'T00:00:00');
      if (!isNaN(tOld) && !isNaN(tNew)) {
        var dayDiff = Math.round((tNew - tOld) / 86400000);
        if (dayDiff > 0) {
          dateSurcharge = Math.round(guestBase * Math.min(0.30, dayDiff * 0.05));
        }
      }
    }

    var newDays = window.parseDaysLabel(durEl ? durEl.value : '');
    var durDiff = newDays - baseDays;
    var durAdjust = Math.round(durDiff * 0.20 * guestBase);

    var estPrice = Math.max(0, Math.round(guestBase + dateSurcharge + durAdjust));
    var diffPrice = Math.round(estPrice - oldPrice);
    var fmtPrice = estPrice.toLocaleString('vi-VN') + 'đ';
    var diffText = diffPrice > 0
      ? ' (+' + diffPrice.toLocaleString('vi-VN') + 'đ)'
      : (diffPrice < 0 ? ' (-' + Math.abs(diffPrice).toLocaleString('vi-VN') + 'đ)' : ' (Không đổi)');

    out.innerHTML =
      '<span>Tổng khách dự kiến: <strong>' + totalGuests + ' khách</strong> (Người lớn: ' + a + ', Trẻ nhỏ: ' + c + ', Em bé: ' + i + ')</span>' +
      '<span id="livePricePreview_' + orderId + '">Giá dự kiến: <strong>' + fmtPrice + '</strong>' + diffText + '</span>';
  };
}
if (typeof window.setDurationPreset !== 'function') {
  window.setDurationPreset = function(orderId, val) {
    var input = document.getElementById('durationInput_' + orderId);
    if (!input) return;
    input.value = val;
    input.dispatchEvent(new Event('change', { bubbles: true }));
    if (typeof window.updateScheduleGuestSummary === 'function') {
      window.updateScheduleGuestSummary(orderId);
    }
  };
}

</script>
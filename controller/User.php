<?php
require_once 'model/UserModel.php';
require_once 'model/FavoriteModel.php';
require_once 'model/WalletModel.php';
require_once 'model/NotificationModel.php';

class User {
  public function index() {
    global $conn, $pdo;

    if (session_status() === PHP_SESSION_NONE) {
      session_start();
    }

    $userId = (int) (
      $_SESSION['user']['id']
      ?? $_SESSION['user_id']
      ?? 0
    );

    if ($userId <= 0) {
      if (!headers_sent()) {
        header('Location: index.php?controller=Auth&action=login');
        exit;
      }
      echo '<script>window.location.href = "index.php?controller=Auth&action=login";</script>';
      return;
    }

    $userModel = new UserModel();
    $favoriteModel = new FavoriteModel();
    $walletModel = new WalletModel();
    $notificationModel = new NotificationModel();
    $successMsg = '';
    $errorMsg = '';

    $notificationModel->ensureDefaultNotifications($userId);

    // 1. Lưu chỉnh sửa thông tin cá nhân
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'update_profile') {
      $fullname = trim((string) ($_POST['fullname'] ?? ''));
      $phone    = trim((string) ($_POST['phone'] ?? ''));
      $province = trim((string) ($_POST['province'] ?? ''));
      $district = trim((string) ($_POST['district'] ?? ''));
      $birthday = trim((string) ($_POST['birthday'] ?? '0000-00-00'));

      if ($fullname === '') {
        $errorMsg = 'Họ và tên không được để trống.';
      } else {
        if ($birthday === '') {
          $birthday = '0000-00-00';
        }
        $ok = $userModel->updateUserProfile($userId, $fullname, $phone, $province, $district, $birthday);
        if ($ok) {
          $_SESSION['user']['fullname'] = $fullname;
          $_SESSION['user']['phone']    = $phone;
          $_SESSION['user']['province'] = $province;
          $_SESSION['user']['district'] = $district;
          $_SESSION['user']['birthday'] = $birthday;
          $successMsg = 'Cập nhật thông tin cá nhân thành công!';
        } else {
          $errorMsg = 'Không thể cập nhật thông tin, vui lòng thử lại.';
        }
      }
    }

    // 2. Nạp tiền giả lập vào ví
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'deposit_wallet') {
      $rawAmount = preg_replace('/[^\d.]/', '', (string) ($_POST['deposit_amount'] ?? '0'));
      $depositAmount = is_numeric($rawAmount) ? (float) $rawAmount : 0.0;

      if ($depositAmount <= 0) {
        $errorMsg = 'Vui lòng nhập số tiền nạp lớn hơn 0.';
      } else {
        $res = $walletModel->deposit($userId, $depositAmount, 'Nạp tiền giả lập vào ví');
        if (!empty($res['ok'])) {
          $formattedAmt = number_format($depositAmount, 0, ',', '.') . 'đ';
          $successMsg = 'Nạp thành công ' . $formattedAmt . ' vào ví!';
          $notificationModel->addNotification(
            $userId,
            'booking',
            'Nạp tiền vào ví thành công',
            'Bạn vừa nạp +' . $formattedAmt . ' vào ví DREAMTRIP.',
            'check',
            'index.php?controller=User&action=index&tab=wallet'
          );
        } else {
          $errorMsg = (string) ($res['message'] ?? 'Nạp tiền thất bại.');
        }
      }
    }

    // 3. Đánh dấu tất cả thông báo đã đọc
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'mark_all_read') {
      $notificationModel->markAllRead($userId);
      $successMsg = 'Đã đánh dấu tất cả thông báo là đã đọc.';
    }

    // Đánh dấu 1 thông báo đã đọc khi bấm vào
    if (!empty($_GET['read_notif'])) {
      $notificationModel->markRead($userId, (int) $_GET['read_notif']);
    }

    // Lấy dữ liệu người dùng mới nhất
    $user = $userModel->getUserById($userId);
    if (!is_array($user) || empty($user)) {
      $user = is_array($_SESSION['user'] ?? null) ? $_SESSION['user'] : [];
      $user['id'] = $user['id'] ?? $userId;
      $user['fullname'] = $user['fullname'] ?? ($_SESSION['user_name'] ?? 'Người dùng');
      $user['email'] = $user['email'] ?? '';
    }

    if (is_file('config/db.php')) {
      require_once 'config/db.php';
    }

    $db = null;
    foreach ([$conn ?? null, $pdo ?? null, $userModel->conn ?? null, $userModel->db ?? null] as $c) {
      if ($c instanceof mysqli || $c instanceof PDO) {
        $db = $c;
        break;
      }
    }

    // Tour yêu thích
    $favoriteTourIds = $favoriteModel->getFavoriteTourIdsByUser($userId);
    $favCount = count($favoriteTourIds);
    $favoriteToursList = [];

    if ($favCount > 0 && $db !== null) {
      $placeholders = implode(',', array_fill(0, $favCount, '?'));

      if ($db instanceof mysqli) {
        $types = str_repeat('i', $favCount);
        $sql = "SELECT * FROM tours WHERE id IN ($placeholders)";
        $st = $db->prepare($sql);
        if ($st) {
          $st->bind_param($types, ...$favoriteTourIds);
          $st->execute();
          $res = $st->get_result();
          while ($row = $res->fetch_assoc()) {
            $favoriteToursList[] = $row;
          }
          $st->close();
        }
      } elseif ($db instanceof PDO) {
        $sql = "SELECT * FROM tours WHERE id IN ($placeholders)";
        $st = $db->prepare($sql);
        $st->execute($favoriteTourIds);
        $favoriteToursList = $st->fetchAll(PDO::FETCH_ASSOC);
      }
    }

    // Đơn đặt tour của user
    $bookingStatus = $_GET['booking_status'] ?? 'all';
    if (!in_array($bookingStatus, ['all', 'paid', 'pending', 'cancelled'], true)) {
      $bookingStatus = 'all';
    }

    $allUserBookings = [];
    $bookingCounts = [
      'all'       => 0,
      'paid'      => 0,
      'pending'   => 0,
      'cancelled' => 0,
    ];

    if ($db !== null) {
      $bookingSql = "
        SELECT
          b.*,
          t.title AS tour_title,
          t.image AS tour_image,
          t.region AS tour_region,
          t.departure_location AS tour_departure_location,
          t.duration AS tour_duration,
          t.price AS tour_price
        FROM tour_bookings b
        INNER JOIN tours t ON t.id = b.tour_id
        WHERE b.user_id = ?
        ORDER BY b.booked_at DESC, b.id DESC
      ";

      if ($db instanceof mysqli) {
        $st = $db->prepare($bookingSql);
        if ($st) {
          $st->bind_param('i', $userId);
          $st->execute();
          $res = $st->get_result();
          while ($row = $res->fetch_assoc()) {
            $allUserBookings[] = $row;
          }
          $st->close();
        }
      } elseif ($db instanceof PDO) {
        $st = $db->prepare($bookingSql);
        $st->execute([$userId]);
        $allUserBookings = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
      }
    }

    $filteredBookings = [];
    foreach ($allUserBookings as $ord) {
      $stKey = (string) ($ord['status'] ?? 'pending');
      if (isset($bookingCounts[$stKey])) {
        $bookingCounts[$stKey]++;
        $bookingCounts['all']++;
      }
      if ($bookingStatus === 'all' || $stKey === $bookingStatus) {
        $filteredBookings[] = $ord;
      }
    }

    $bookingPage = max(1, (int) ($_GET['booking_page'] ?? 1));
    $bookingPerPage = 3;
    $bookingTotalPages = max(1, (int) ceil(count($filteredBookings) / $bookingPerPage));
    $bookingPage = min($bookingPage, $bookingTotalPages);
    $userBookingsList = array_slice($filteredBookings, ($bookingPage - 1) * $bookingPerPage, $bookingPerPage);

    // Ví & lịch sử giao dịch
    $walletBalance = $walletModel->getBalance($userId);
    $txPeriod = $_GET['tx_period'] ?? '3m';
    if (!in_array($txPeriod, ['1m', '3m', '6m', 'all'], true)) {
      $txPeriod = '3m';
    }
    $walletTransactions = $walletModel->getTransactions($userId, $txPeriod);

    // Thông báo của user
    $notifCategory = $_GET['notif_cat'] ?? 'all';
    if (!in_array($notifCategory, ['all', 'booking', 'promo', 'system'], true)) {
      $notifCategory = 'all';
    }
    $notifCounts = $notificationModel->countByCategory($userId);
    $userNotifications = $notificationModel->getNotifications($userId, $notifCategory);

    $stats = [
      'bookings'  => $bookingCounts['all'],
      'favorites' => $favCount,
      'reviews'   => 5,
    ];

    require_once 'view/home/user.php';
  }
}
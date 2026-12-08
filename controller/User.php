<?php
require_once 'model/UserModel.php';
require_once 'model/FavoriteModel.php';
require_once 'model/WalletModel.php';
require_once 'model/NotificationModel.php';
require_once 'model/TourModel.php';

class User {
  private function extractDurationDays(?string $label): int {
    $text = trim((string) $label);
    if ($text !== '' && preg_match('/(\d+)\s*ngày/iu', $text, $m)) {
      return max(1, (int) $m[1]);
    }
    if ($text !== '' && preg_match('/(\d+)/', $text, $m)) {
      return max(1, (int) $m[1]);
    }
    return 1;
  }

  private function parseGuestsBreakdown(array $booking): array {
    $totalGuests = max(1, (int) ($booking['guests'] ?? 1));
    $adults = $totalGuests;
    $children = 0;
    $infants = 0;
    $note = (string) ($booking['note'] ?? '');

    if (preg_match('/Người lớn:\s*(\d+)/iu', $note, $mA)) {
      $adults = max(1, (int) $mA[1]);
    }
    if (preg_match('/Trẻ em:\s*(\d+)/iu', $note, $mC)) {
      $children = max(0, (int) $mC[1]);
    }
    if (preg_match('/Em bé:\s*(\d+)/iu', $note, $mI)) {
      $infants = max(0, (int) $mI[1]);
    }

    if (!preg_match('/Người lớn:\s*(\d+)/iu', $note)) {
      $adults = max(1, $totalGuests - $children - $infants);
    }

    return [
      'adults'   => $adults,
      'children' => $children,
      'infants'  => $infants,
      'guests'   => max(1, $adults + $children + $infants),
    ];
  }

  private function computeCustomReschedule(
    array $booking,
    TourModel $tourModel,
    string $newDateStr,
    int $newAdults,
    int $newChildren,
    int $newInfants,
    string $newDurationLabel
  ): array {
    $newAdults   = max(1, $newAdults);
    $newChildren = max(0, $newChildren);
    $newInfants  = max(0, $newInfants); // Em bé không tăng giá
    $newGuests   = max(1, $newAdults + $newChildren + $newInfants);

    $currentOrderPrice = (float) ($booking['total_price'] ?? 0);
    $unitBase = (float) ($booking['tour_price'] ?? 0);
    if ($unitBase <= 0) {
      $unitBase = $currentOrderPrice / max(1, (int) ($booking['guests'] ?? 1));
    }

    $oldDateOnly = substr((string) ($booking['departure_date'] ?? ''), 0, 10);
    $newDateOnly = substr($newDateStr, 0, 10);

    // Giá cơ bản theo người lớn + trẻ nhỏ (em bé = 0đ)
    $guestBasePrice = ($newAdults * $unitBase) + ($newChildren * ($unitBase * 0.7));

    // 1. Dời ngày khởi hành về sau ngày cũ -> tăng giá; dời lên -> không tăng
    $oldTs = strtotime($oldDateOnly);
    $newTs = strtotime($newDateOnly);
    $dayDelta = ($oldTs && $newTs) ? (int) round(($newTs - $oldTs) / 86400) : 0;
    $dateSurcharge = ($dayDelta > 0)
      ? round($guestBasePrice * min(0.30, $dayDelta * 0.05))
      : 0.0;

    // 2. Thời gian chuyến đi: ít ngày hơn -> giảm giá; nhiều ngày hơn -> tăng giá
    $oldDurLabel = trim((string) (($booking['duration_label'] ?? '') ?: ($booking['tour_duration'] ?? '3 ngày 2 đêm')));
    $baseDays = $this->extractDurationDays((string) ($booking['tour_duration'] ?? $oldDurLabel));
    $newDays  = $this->extractDurationDays($newDurationLabel);
    $durDiffFromTour = $newDays - $baseDays;
    $durationAdjust = round($durDiffFromTour * 0.20 * $guestBasePrice);

    $newPrice = max(0.0, round($guestBasePrice + $dateSurcharge + $durationAdjust, 0));
    $diff     = round($newPrice - $currentOrderPrice, 0);

    return [
      'old_price'          => $currentOrderPrice,
      'new_price'          => $newPrice,
      'diff'               => $diff,
      'adults'             => $newAdults,
      'children'           => $newChildren,
      'infants'            => $newInfants,
      'guests'             => $newGuests,
      'new_duration_label' => $newDurationLabel,
      'note'               => "Người lớn: {$newAdults}, Trẻ em: {$newChildren}, Em bé: {$newInfants}",
    ];
  }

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
    $tourModel = new TourModel();
    $successMsg = '';
    $errorMsg = '';
    $reschedulePreview = null;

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

    // 4a. Kiểm tra lịch còn chỗ & tính giá cũ / giá mới để khách xác nhận
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'preview_reschedule') {
      $bookingId        = (int) ($_POST['booking_id'] ?? 0);
      $newDate          = trim((string) ($_POST['new_departure_date'] ?? ''));
      $newAdults        = max(1, (int) ($_POST['new_adults'] ?? $_POST['adults'] ?? 1));
      $newChildren      = max(0, (int) ($_POST['new_children'] ?? $_POST['children'] ?? 0));
      $newInfants       = max(0, (int) ($_POST['new_infants'] ?? $_POST['infants'] ?? 0));
      $newDurationLabel = trim((string) ($_POST['new_duration_label'] ?? $_POST['duration_label'] ?? ''));

      $targetBooking = null;
      if ($db !== null && $bookingId > 0) {
        if ($db instanceof mysqli) {
          $st = $db->prepare("
            SELECT b.*, t.title AS tour_title, t.price AS tour_price, t.duration AS tour_duration
            FROM tour_bookings b
            INNER JOIN tours t ON t.id = b.tour_id
            WHERE b.id = ? AND b.user_id = ?
            LIMIT 1
          ");
          if ($st) {
            $st->bind_param("ii", $bookingId, $userId);
            $st->execute();
            $targetBooking = $st->get_result()->fetch_assoc() ?: null;
            $st->close();
          }
        } elseif ($db instanceof PDO) {
          $st = $db->prepare("
            SELECT b.*, t.title AS tour_title, t.price AS tour_price, t.duration AS tour_duration
            FROM tour_bookings b
            INNER JOIN tours t ON t.id = b.tour_id
            WHERE b.id = :bid AND b.user_id = :uid
            LIMIT 1
          ");
          $st->execute([':bid' => $bookingId, ':uid' => $userId]);
          $targetBooking = $st->fetch(PDO::FETCH_ASSOC) ?: null;
        }
      }

      if (!$targetBooking) {
        $errorMsg = 'Không tìm thấy đơn đặt tour cần đổi lịch.';
      } elseif (($targetBooking['status'] ?? '') === 'cancelled') {
        $errorMsg = 'Đơn đặt tour đã bị hủy, không thể đổi lịch khởi hành.';
      } else {
        if ($newDate === '') {
          $newDate = substr((string) ($targetBooking['departure_date'] ?? date('Y-m-d')), 0, 10);
        }
        if ($newDurationLabel === '') {
          $newDurationLabel = (string) (($targetBooking['duration_label'] ?? '') ?: ($targetBooking['tour_duration'] ?? '3 ngày 2 đêm'));
        }

        $tourId = (int) ($targetBooking['tour_id'] ?? 0);
        $checkSlot = $tourModel->checkDateAvailability($tourId, $newDate);

        if (empty($checkSlot['ok'])) {
          $errorMsg = (string) ($checkSlot['message'] ?? 'Thông báo hết chỗ: Ngày này hiện không còn lịch.');
        } else {
          $calc = $this->computeCustomReschedule(
            $targetBooking,
            $tourModel,
            (string) $checkSlot['date'],
            $newAdults,
            $newChildren,
            $newInfants,
            $newDurationLabel
          );

          $reschedulePreview = [
            'booking_id'         => $bookingId,
            'booking_code'       => (string) ($targetBooking['booking_code'] ?? ('#' . $bookingId)),
            'tour_title'         => (string) ($targetBooking['tour_title'] ?? 'Tour du lịch'),
            'old_date'           => (string) ($targetBooking['departure_date'] ?? ''),
            'new_date'           => (string) $checkSlot['date'],
            'adults'             => $calc['adults'],
            'children'           => $calc['children'],
            'infants'            => $calc['infants'],
            'guests'             => $calc['guests'],
            'duration_label'     => $newDurationLabel,
            'new_duration_label' => $newDurationLabel,
            'note'               => $calc['note'],
            'old_price'          => $calc['old_price'],
            'new_price'          => $calc['new_price'],
            'diff'               => $calc['diff'],
            'is_paid'            => (($targetBooking['status'] ?? '') === 'paid'),
          ];
        }
      }
    }

    // 4b. Khách xác nhận đổi lịch -> xử lý chênh lệch giá, cập nhật đơn & gửi thông báo
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'confirm_reschedule') {
      $bookingId        = (int) ($_POST['booking_id'] ?? 0);
      $newDate          = trim((string) ($_POST['new_departure_date'] ?? ''));
      $newAdults        = max(1, (int) ($_POST['new_adults'] ?? $_POST['adults'] ?? 1));
      $newChildren      = max(0, (int) ($_POST['new_children'] ?? $_POST['children'] ?? 0));
      $newInfants       = max(0, (int) ($_POST['new_infants'] ?? $_POST['infants'] ?? 0));
      $newDurationLabel = trim((string) ($_POST['new_duration_label'] ?? $_POST['duration_label'] ?? ''));

      $targetBooking = null;
      if ($db !== null && $bookingId > 0) {
        if ($db instanceof mysqli) {
          $st = $db->prepare("
            SELECT b.*, t.price AS tour_price, t.duration AS tour_duration
            FROM tour_bookings b
            LEFT JOIN tours t ON t.id = b.tour_id
            WHERE b.id = ? AND b.user_id = ?
            LIMIT 1
          ");
          if ($st) {
            $st->bind_param("ii", $bookingId, $userId);
            $st->execute();
            $targetBooking = $st->get_result()->fetch_assoc() ?: null;
            $st->close();
          }
        } elseif ($db instanceof PDO) {
          $st = $db->prepare("
            SELECT b.*, t.price AS tour_price, t.duration AS tour_duration
            FROM tour_bookings b
            LEFT JOIN tours t ON t.id = b.tour_id
            WHERE b.id = :bid AND b.user_id = :uid
            LIMIT 1
          ");
          $st->execute([':bid' => $bookingId, ':uid' => $userId]);
          $targetBooking = $st->fetch(PDO::FETCH_ASSOC) ?: null;
        }
      }

      if (!$targetBooking || ($targetBooking['status'] ?? '') === 'cancelled') {
        $errorMsg = 'Không thể xác nhận đổi lịch cho đơn này.';
      } else {
        if ($newDate === '') {
          $newDate = substr((string) ($targetBooking['departure_date'] ?? date('Y-m-d')), 0, 10);
        }
        if ($newDurationLabel === '') {
          $newDurationLabel = (string) (($targetBooking['duration_label'] ?? '') ?: ($targetBooking['tour_duration'] ?? '3 ngày 2 đêm'));
        }

        $tourId    = (int) ($targetBooking['tour_id'] ?? 0);
        $checkSlot = $tourModel->checkDateAvailability($tourId, $newDate);

        if (empty($checkSlot['ok'])) {
          $errorMsg = (string) ($checkSlot['message'] ?? 'Thông báo hết chỗ.');
        } else {
          $oldPrice = (float) ($targetBooking['total_price'] ?? 0);
          $codeText = (string) ($targetBooking['booking_code'] ?? ('#' . $bookingId));
          $isPaid   = (($targetBooking['status'] ?? '') === 'paid');

          $calc = $this->computeCustomReschedule(
            $targetBooking,
            $tourModel,
            (string) $checkSlot['date'],
            $newAdults,
            $newChildren,
            $newInfants,
            $newDurationLabel
          );

          $newPrice     = $calc['new_price'];
          $diff         = $calc['diff'];
          $finalGuests  = $calc['guests'];
          $finalNote    = $calc['note'];
          $walletOk     = true;

          if ($diff > 0 && $isPaid) {
            $payRes = $walletModel->payForBooking(
              $userId,
              (float) $diff,
              "Thanh toán thêm đổi lịch đơn #{$codeText} sang ngày {$checkSlot['date']}"
            );
            if (empty($payRes['ok'])) {
              $walletOk = false;
              $errorMsg = (string) ($payRes['message'] ?? 'Số dư ví không đủ để thanh toán thêm phần chênh lệch giá.');
            }
          } elseif ($diff < 0 && $isPaid) {
            $refundAmt = abs((float) $diff);
            if (method_exists($walletModel, 'refundDifference')) {
              $walletModel->refundDifference(
                $userId,
                $refundAmt,
                "Hoàn tiền chênh lệch đổi lịch đơn #{$codeText} sang ngày {$checkSlot['date']}"
              );
            } else {
              $walletModel->refundBooking(
                $userId,
                $refundAmt,
                "Hoàn tiền chênh lệch đổi lịch đơn #{$codeText} sang ngày {$checkSlot['date']}"
              );
            }
          }

          if ($walletOk) {
            $updated = false;
            if ($db instanceof mysqli) {
              $up = $db->prepare("
                UPDATE tour_bookings
                SET departure_date = ?, guests = ?, duration_label = ?, total_price = ?, note = ?
                WHERE id = ? AND user_id = ?
              ");
              if ($up) {
                $up->bind_param("sisdsii", $checkSlot['date'], $finalGuests, $newDurationLabel, $newPrice, $finalNote, $bookingId, $userId);
                $updated = $up->execute();
                $up->close();
              }
            } elseif ($db instanceof PDO) {
              $up = $db->prepare("
                UPDATE tour_bookings
                SET departure_date = :d, guests = :g, duration_label = :dur, total_price = :p, note = :n
                WHERE id = :bid AND user_id = :uid
              ");
              $updated = $up->execute([
                ':d'   => $checkSlot['date'],
                ':g'   => $finalGuests,
                ':dur' => $newDurationLabel,
                ':p'   => $newPrice,
                ':n'   => $finalNote,
                ':bid' => $bookingId,
                ':uid' => $userId,
              ]);
            }

            if ($updated) {
              $msgDetail = "Đơn #{$codeText} đã cập nhật khởi hành {$checkSlot['date']}, {$finalGuests} khách, thời gian {$newDurationLabel} (Giá mới: " . number_format($newPrice, 0, ',', '.') . "đ).";
              if ($diff > 0 && $isPaid) {
                $msgDetail .= " Đã thanh toán thêm " . number_format($diff, 0, ',', '.') . "đ.";
              } elseif ($diff < 0 && $isPaid) {
                $msgDetail .= " Đã hoàn lại " . number_format(abs($diff), 0, ',', '.') . "đ vào ví.";
              }

              $successMsg = $msgDetail;
              $notificationModel->addNotification(
                $userId,
                'booking',
                "Đổi lịch khởi hành thành công (#{$codeText})",
                $msgDetail,
                'check',
                'index.php?controller=User&action=index&tab=orders'
              );
            } else {
              $errorMsg = 'Không thể cập nhật đơn đặt tour sau khi đổi lịch.';
            }
          }
        }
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

  public function monthAvailability() {
    header('Content-Type: application/json; charset=utf-8');

    $tourId = (int) ($_GET['tour_id'] ?? 0);
    $year   = (int) ($_GET['year'] ?? date('Y'));
    $month  = (int) ($_GET['month'] ?? date('m'));

    if ($tourId <= 0) {
      echo json_encode(['ok' => false, 'unavailable_dates' => []]);
      return;
    }

    $tourModel = new TourModel();
    $avail = $tourModel->getMonthAvailability($tourId, $year, $month);

    echo json_encode([
      'ok'                => true,
      'tour_id'           => $tourId,
      'year'              => $avail['year'],
      'month'             => $avail['month'],
      'days_in_month'     => $avail['days_in_month'],
      'unavailable_count' => $avail['unavailable_count'],
      'unavailable_days'  => $avail['unavailable_days'],
      'unavailable_dates' => $avail['unavailable_dates'],
    ]);
  }
}
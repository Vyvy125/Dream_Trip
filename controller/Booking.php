<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../model/TourModel.php';
require_once __DIR__ . '/../model/WalletModel.php';
require_once __DIR__ . '/../model/BookingModel.php';
if (is_file(__DIR__ . '/../model/NotificationModel.php')) {
  require_once __DIR__ . '/../model/NotificationModel.php';
}

class Booking {
  private function ensureSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
      session_start();
    }
  }

  private function getDbConnection() {
    global $conn, $pdo;
    foreach ([$conn ?? null, $pdo ?? null] as $db) {
      if ($db instanceof mysqli || $db instanceof PDO) {
        return $db;
      }
    }
    return null;
  }

  private function findTourById(int $tourId): array {
    if ($tourId <= 0) {
      return [];
    }

    $tourModel = new TourModel();
    foreach (['getTourById', 'getById', 'findById'] as $method) {
      if (method_exists($tourModel, $method)) {
        $found = $tourModel->$method($tourId);
        if (is_array($found) && !empty($found)) {
          return $found;
        }
      }
    }

    $db = $this->getDbConnection();
    if ($db instanceof mysqli) {
      $st = $db->prepare("SELECT * FROM tours WHERE id = ? LIMIT 1");
      if ($st) {
        $st->bind_param("i", $tourId);
        $st->execute();
        $row = $st->get_result()->fetch_assoc();
        $st->close();
        if (is_array($row) && !empty($row)) {
          return $row;
        }
      }
    } elseif ($db instanceof PDO) {
      $st = $db->prepare("SELECT * FROM tours WHERE id = :id LIMIT 1");
      $st->execute([':id' => $tourId]);
      $row = $st->fetch(PDO::FETCH_ASSOC);
      if (is_array($row) && !empty($row)) {
        return $row;
      }
    }

    return [
      'id'                 => $tourId,
      'title'              => 'Tour Đà Nẵng - Hội An - Bà Nà Hills',
      'destination'        => 'Đà Nẵng - Hội An',
      'departure_location' => 'Đà Nẵng',
      'duration'           => '3 ngày 2 đêm',
      'group_size'         => '1 - 30 khách',
      'price'              => 3500000,
      'old_price'          => 4200000,
      'rating'             => 4.8,
      'reviews_count'      => 1250,
      'booked_count'       => '12.5k+',
      'image'              => 'danang.jpg',
    ];
  }

  private function calculateTotalPrice(float $unitPrice, int $adults, int $children, int $infants, bool $hasKidsPromo = false): float {
    $adults = max(1, $adults);
    $children = max(0, $children);
    $childMultiplier = ($hasKidsPromo && $children > 0) ? (0.7 * 0.8) : 0.7;
    return ($unitPrice * $adults) + ($unitPrice * $childMultiplier * $children);
  }

  private function formatPaymentLabel(string $method): string {
    return match ($method) {
      'bank' => 'Chuyển khoản ngân hàng',
      'cash' => 'Thanh toán tiền mặt',
      default => 'Ví DREAMTRIP',
    };
  }

  private function saveBookingToDatabase(array $bookingData): int {
    $userId = (int) ($bookingData['user_id'] ?? 0);
    $tourId = (int) ($bookingData['tour_id'] ?? 0);
    if ($userId <= 0 || $tourId <= 0) {
      return 0;
    }

    $db = $this->getDbConnection();
    if ($db === null) {
      return 0;
    }

    $bookingCode    = (string) $bookingData['booking_code'];
    $departureDate  = (string) $bookingData['departure_date'];
    $guests         = max(1, (int) ($bookingData['adults'] ?? 1) + (int) ($bookingData['children'] ?? 0) + (int) ($bookingData['infants'] ?? 0));
    $unitPrice      = (float) ($bookingData['unit_price'] ?? 0);
    $totalPrice     = (float) ($bookingData['total_price'] ?? 0);
    $paymentMethod  = $this->formatPaymentLabel((string) ($bookingData['payment_method'] ?? 'online'));
    $status         = (string) ($bookingData['status'] ?? 'paid');
    $destLabel      = (string) ($bookingData['destination_label'] ?? 'Việt Nam');
    $durationLabel  = (string) ($bookingData['duration_label'] ?? '3 ngày 2 đêm');
    $note           = (string) ($bookingData['note'] ?? '');

    try {
      if ($db instanceof mysqli) {
        $sql = "
          INSERT INTO tour_bookings (
            booking_code, user_id, tour_id, departure_date, guests,
            unit_price, total_price, payment_method, status,
            destination_label, duration_label, note, booked_at
          ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ";
        $stmt = $db->prepare($sql);
        if (!$stmt) {
          return 0;
        }
        $stmt->bind_param(
          "siisiddsssss",
          $bookingCode,
          $userId,
          $tourId,
          $departureDate,
          $guests,
          $unitPrice,
          $totalPrice,
          $paymentMethod,
          $status,
          $destLabel,
          $durationLabel,
          $note
        );
        $ok = $stmt->execute();
        $insertId = $ok ? (int) $db->insert_id : 0;
        $stmt->close();
        return $insertId;
      }

      if ($db instanceof PDO) {
        $sql = "
          INSERT INTO tour_bookings (
            booking_code, user_id, tour_id, departure_date, guests,
            unit_price, total_price, payment_method, status,
            destination_label, duration_label, note, booked_at
          ) VALUES (
            :booking_code, :user_id, :tour_id, :departure_date, :guests,
            :unit_price, :total_price, :payment_method, :status,
            :destination_label, :duration_label, :note, NOW()
          )
        ";
        $stmt = $db->prepare($sql);
        $ok = $stmt->execute([
          ':booking_code'    => $bookingCode,
          ':user_id'         => $userId,
          ':tour_id'         => $tourId,
          ':departure_date'  => $departureDate,
          ':guests'          => $guests,
          ':unit_price'      => $unitPrice,
          ':total_price'     => $totalPrice,
          ':payment_method'  => $paymentMethod,
          ':status'          => $status,
          ':destination_label' => $destLabel,
          ':duration_label'  => $durationLabel,
          ':note'            => $note,
        ]);
        return $ok ? (int) $db->lastInsertId() : 0;
      }
    } catch (\Throwable $e) {
      return 0;
    }

    return 0;
  }

  public function checkout() {
    $this->ensureSession();

    $tourId = (int) ($_REQUEST['tour_id'] ?? $_REQUEST['id'] ?? 0);
    if ($tourId <= 0) {
      if (!headers_sent()) {
        header('Location: index.php?controller=Explore&action=index');
        exit;
      }
      echo '<script>window.location.replace("index.php?controller=Explore&action=index");</script>';
      exit;
    }

    $tour = $this->findTourById($tourId);
    $unitPrice = is_numeric($tour['price'] ?? null) ? (float) $tour['price'] : 3500000.0;
    $tourTitle = (string) ($tour['title'] ?? $tour['name'] ?? 'Tour du lịch');
    $destLabel = (string) ($tour['destination'] ?? $tour['region'] ?? 'Việt Nam');
    $defaultTourDuration = (string) ($tour['duration'] ?? '3 ngày 2 đêm');

    $sessionDurationKey = 'dt_custom_duration_' . $tourId;
    if (isset($_REQUEST['custom_duration']) && trim((string) $_REQUEST['custom_duration']) !== '') {
      $_SESSION[$sessionDurationKey] = trim((string) $_REQUEST['custom_duration']);
    }

    $step = (int) ($_REQUEST['step'] ?? 1);
    if (!in_array($step, [1, 2, 3], true)) {
      $step = 1;
    }

    $hasKidsPromo = !empty($_SESSION['kids_promo']) || (($_GET['promo'] ?? '') === 'kids' && !empty($_SESSION['kids_promo']));
    $promoCode = $hasKidsPromo ? (string) ($_SESSION['kids_promo_code'] ?? 'KID20') : '';

    $defaultDate = date('Y-m-d', strtotime('+7 days'));
    $departureDate = trim((string) ($_REQUEST['departure_date'] ?? $_SESSION['last_booking']['departure_date'] ?? $defaultDate));
    if ($departureDate === '') {
      $departureDate = $defaultDate;
    }

    $durationLabel = trim((string) (
      $_REQUEST['custom_duration']
      ?? ($_SESSION[$sessionDurationKey] ?? '')
    ));
    if ($durationLabel === '') {
      $durationLabel = $defaultTourDuration;
    }
    $customDuration = $durationLabel;

    $adults = max(1, (int) ($_REQUEST['adults'] ?? $_SESSION['last_booking']['adults'] ?? 1));
    $children = max(0, (int) ($_REQUEST['children'] ?? $_SESSION['last_booking']['children'] ?? 0));
    $infants = max(0, (int) ($_REQUEST['infants'] ?? $_SESSION['last_booking']['infants'] ?? 0));
    $paymentMethod = trim((string) ($_REQUEST['payment_method'] ?? $_SESSION['last_booking']['payment_method'] ?? 'online'));
    if (!in_array($paymentMethod, ['online', 'bank', 'cash'], true)) {
      $paymentMethod = 'online';
    }

    $childMultiplier = ($hasKidsPromo && $children > 0) ? (0.7 * 0.8) : 0.7;
    $totalPrice = $this->calculateTotalPrice($unitPrice, $adults, $children, $infants, $hasKidsPromo);
    $kidsDiscountAmount = ($hasKidsPromo && $children > 0)
      ? round($unitPrice * 0.7 * 0.2 * $children)
      : 0;

    $userId = (int) ($_SESSION['user']['id'] ?? $_SESSION['user_id'] ?? 0);
    $walletModel = new WalletModel();
    $walletBalance = $userId > 0 ? $walletModel->getBalance($userId) : 0.0;
    $walletError = '';
    $completedBooking = $_SESSION['last_booking'] ?? null;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      $submittedAction = (string) ($_POST['checkout_action'] ?? '');

      if ($submittedAction === 'to_payment') {
        $step = 2;
      } elseif ($submittedAction === 'complete_payment') {
        if ($userId <= 0) {
          $walletError = 'Vui lòng đăng nhập tài khoản trước khi đặt tour.';
          $step = 2;
        } else {
          $bookingCode = '#DT' . date('ymdHis') . random_int(10, 99);
          $txDesc = $tourTitle . ' (' . $bookingCode . ')';
          $payResult = $walletModel->payForBooking($userId, $totalPrice, $txDesc);
          $walletBalance = isset($payResult['balance']) ? (float) $payResult['balance'] : $walletBalance;

          if (empty($payResult['ok'])) {
            $walletError = (string) ($payResult['message'] ?? 'Số dư không đủ để đặt tour.');
            $step = 2;
          } else {
            $note = trim((string) ($_POST['note'] ?? "Người lớn: {$adults}, Trẻ em: {$children}, Em bé: {$infants}"));
            $record = [
              'booking_code'      => $bookingCode,
              'user_id'           => $userId,
              'tour_id'           => $tourId,
              'tour_title'        => $tourTitle,
              'departure_date'    => $departureDate,
              'adults'            => $adults,
              'children'          => $children,
              'infants'           => $infants,
              'unit_price'        => $unitPrice,
              'total_price'       => $totalPrice,
              'payment_method'    => $paymentMethod,
              'status'            => 'paid',
              'destination_label' => $destLabel,
              'duration_label'    => $durationLabel,
              'note'              => $note,
              'created_at'        => date('Y-m-d H:i:s'),
            ];

            $newBookingId = $this->saveBookingToDatabase($record);
            if ($newBookingId > 0) {
              $record['id'] = $newBookingId;

              $bookingModel = new BookingModel();
              if (method_exists($bookingModel, 'sendBookingConfirmationEmailByBookingId')) {
                $mailRes = $bookingModel->sendBookingConfirmationEmailByBookingId($newBookingId, $userId);
                if (empty($mailRes['ok'])) {
                  error_log('Booking confirmation email failed for #' . $newBookingId . ': ' . ($mailRes['error'] ?? 'unknown'));
                }
              }

              if (class_exists('NotificationModel')) {
                $notifModel = new NotificationModel();
                $departVi = strtotime($departureDate) ? date('d/m/Y', strtotime($departureDate)) : $departureDate;
                $notifModel->addNotification(
                  $userId,
                  'booking',
                  'Đơn đặt tour ' . $bookingCode . ' đã được xác nhận',
                  'Tour "' . $tourTitle . '" (' . $durationLabel . ') khởi hành ngày ' . $departVi . ' đã thanh toán ' . number_format($totalPrice, 0, ',', '.') . 'đ.',
                  'check',
                  'index.php?controller=User&action=index&tab=orders'
                );
              }
            }

            $_SESSION['last_booking'] = $record;
            $completedBooking = $record;
            $step = 3;
          }
        }
      }
    } elseif ($step === 3 && is_array($completedBooking) && (int) ($completedBooking['tour_id'] ?? 0) === $tourId) {
      $departureDate = (string) ($completedBooking['departure_date'] ?? $departureDate);
      $durationLabel = (string) ($completedBooking['duration_label'] ?? $durationLabel);
      $customDuration = $durationLabel;
      $adults = (int) ($completedBooking['adults'] ?? $adults);
      $children = (int) ($completedBooking['children'] ?? $children);
      $infants = (int) ($completedBooking['infants'] ?? $infants);
      $totalPrice = (float) ($completedBooking['total_price'] ?? $totalPrice);
      $paymentMethod = (string) ($completedBooking['payment_method'] ?? $paymentMethod);
    }

    require_once __DIR__ . '/../view/home/checkout.php';
  }

  public function index() {
    $this->checkout();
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

    require_once 'model/TourModel.php';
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

  public function updateSchedule() {
    $this->ensureSession();

    $userId = (int) ($_SESSION['user']['id'] ?? $_SESSION['user_id'] ?? 0);
    if ($userId <= 0) {
      header('Location: index.php?controller=Auth&action=login');
      exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      $bookingId     = (int) ($_POST['booking_id'] ?? 0);
      $departureDate = trim((string) ($_POST['departure_date'] ?? ''));
      $guests        = max(1, (int) ($_POST['guests'] ?? 1));
      $durationLabel = trim((string) ($_POST['duration_label'] ?? ''));

      if ($departureDate === '' || !strtotime($departureDate)) {
        $departureDate = date('Y-m-d', strtotime('+7 days'));
      } else {
        $departureDate = date('Y-m-d', strtotime($departureDate));
      }

      if (class_exists('BookingModel')) {
        $bookingModel = new BookingModel();
        if (method_exists($bookingModel, 'updateBookingSchedule')) {
          $res = $bookingModel->updateBookingSchedule(
            $bookingId,
            $userId,
            $departureDate,
            $guests,
            $durationLabel
          );
          $_SESSION['order_flash_success'] = $res['ok'] ? $res['message'] : '';
          $_SESSION['order_flash_error']   = !$res['ok'] ? $res['message'] : '';
        }
      }
    }

    header('Location: index.php?controller=User&action=index&tab=orders');
    exit;
  }
}
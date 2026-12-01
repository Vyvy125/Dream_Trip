<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../model/TourModel.php';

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
    // Em bé ($infants) luôn miễn phí (0đ), không cộng thêm vào giá tiền
    return ($unitPrice * $adults) + ($unitPrice * $childMultiplier * $children);
  }

  private function saveBookingToDatabase(array $bookingData): bool {
    $db = $this->getDbConnection();
    if ($db === null) {
      return false;
    }

    try {
      if ($db instanceof mysqli) {
        $chk = $db->query("SHOW TABLES LIKE 'bookings'");
        if (!$chk || $chk->num_rows === 0) {
          return false;
        }
        $colsRes = $db->query("SHOW COLUMNS FROM bookings");
        if (!$colsRes) {
          return false;
        }
        $availableCols = [];
        while ($c = $colsRes->fetch_assoc()) {
          if (!empty($c['Field'])) {
            $availableCols[] = (string) $c['Field'];
          }
        }

        $candidateMap = [
          'booking_code'   => $bookingData['booking_code'],
          'order_code'     => $bookingData['booking_code'],
          'code'           => $bookingData['booking_code'],
          'user_id'        => $bookingData['user_id'] > 0 ? $bookingData['user_id'] : null,
          'tour_id'        => $bookingData['tour_id'],
          'tour_title'     => $bookingData['tour_title'],
          'departure_date' => $bookingData['departure_date'],
          'adults'         => $bookingData['adults'],
          'children'       => $bookingData['children'],
          'infants'        => $bookingData['infants'],
          'guests'         => $bookingData['adults'] + $bookingData['children'] + $bookingData['infants'],
          'total_price'    => $bookingData['total_price'],
          'total_amount'   => $bookingData['total_price'],
          'payment_method' => $bookingData['payment_method'],
          'status'         => 'paid',
        ];

        $insertCols = [];
        $placeholders = [];
        $types = '';
        $values = [];

        foreach ($candidateMap as $col => $val) {
          if (in_array($col, $availableCols, true) && $val !== null) {
            $insertCols[] = "`$col`";
            $placeholders[] = '?';
            if (is_int($val)) {
              $types .= 'i';
            } elseif (is_float($val)) {
              $types .= 'd';
            } else {
              $types .= 's';
            }
            $values[] = $val;
          }
        }

        if (empty($insertCols)) {
          return false;
        }

        $sql = "INSERT INTO bookings (" . implode(', ', $insertCols) . ") VALUES (" . implode(', ', $placeholders) . ")";
        $stmt = $db->prepare($sql);
        if (!$stmt) {
          return false;
        }
        $stmt->bind_param($types, ...$values);
        $ok = $stmt->execute();
        $stmt->close();
        return (bool) $ok;
      }

      if ($db instanceof PDO) {
        $chk = $db->query("SHOW TABLES LIKE 'bookings'");
        if (!$chk || $chk->rowCount() === 0) {
          return false;
        }
        $colsStmt = $db->query("SHOW COLUMNS FROM bookings");
        $availableCols = $colsStmt ? $colsStmt->fetchAll(PDO::FETCH_COLUMN) : [];
        if (empty($availableCols)) {
          return false;
        }

        $candidateMap = [
          'booking_code'   => $bookingData['booking_code'],
          'order_code'     => $bookingData['booking_code'],
          'code'           => $bookingData['booking_code'],
          'user_id'        => $bookingData['user_id'] > 0 ? $bookingData['user_id'] : null,
          'tour_id'        => $bookingData['tour_id'],
          'tour_title'     => $bookingData['tour_title'],
          'departure_date' => $bookingData['departure_date'],
          'adults'         => $bookingData['adults'],
          'children'       => $bookingData['children'],
          'infants'        => $bookingData['infants'],
          'guests'         => $bookingData['adults'] + $bookingData['children'] + $bookingData['infants'],
          'total_price'    => $bookingData['total_price'],
          'total_amount'   => $bookingData['total_price'],
          'payment_method' => $bookingData['payment_method'],
          'status'         => 'paid',
        ];

        $insertCols = [];
        $params = [];
        foreach ($candidateMap as $col => $val) {
          if (in_array($col, $availableCols, true) && $val !== null) {
            $insertCols[] = "`$col`";
            $params[':' . $col] = $val;
          }
        }
        if (empty($insertCols)) {
          return false;
        }

        $sql = "INSERT INTO bookings (" . implode(', ', $insertCols) . ") VALUES (" . implode(', ', array_keys($params)) . ")";
        $stmt = $db->prepare($sql);
        return $stmt->execute($params);
      }
    } catch (\Throwable $e) {
      return false;
    }

    return false;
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

    $step = (int) ($_REQUEST['step'] ?? 1);
    if (!in_array($step, [1, 2, 3], true)) {
      $step = 1;
    }

    // Chỉ bật ưu đãi trẻ em nếu người dùng đã bấm nút ở Ảnh 1 ($_SESSION['kids_promo'])
    $hasKidsPromo = !empty($_SESSION['kids_promo']) || (($_GET['promo'] ?? '') === 'kids' && !empty($_SESSION['kids_promo']));
    $promoCode = $hasKidsPromo ? (string) ($_SESSION['kids_promo_code'] ?? 'KID20') : '';

    $defaultDate = date('Y-m-d', strtotime('+7 days'));
    $departureDate = trim((string) ($_REQUEST['departure_date'] ?? $_SESSION['last_booking']['departure_date'] ?? $defaultDate));
    if ($departureDate === '') {
      $departureDate = $defaultDate;
    }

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
    $completedBooking = $_SESSION['last_booking'] ?? null;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      $submittedAction = (string) ($_POST['checkout_action'] ?? '');

      if ($submittedAction === 'to_payment') {
        $step = 2;
      } elseif ($submittedAction === 'complete_payment') {
        $bookingCode = 'DT' . date('Ymd') . '-' . str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);
        $record = [
          'booking_code'   => $bookingCode,
          'user_id'        => $userId,
          'tour_id'        => $tourId,
          'tour_title'     => $tourTitle,
          'departure_date' => $departureDate,
          'adults'         => $adults,
          'children'       => $children,
          'infants'        => $infants,
          'total_price'    => $totalPrice,
          'payment_method' => $paymentMethod,
          'created_at'     => date('Y-m-d H:i:s'),
        ];

        $this->saveBookingToDatabase($record);
        $_SESSION['last_booking'] = $record;
        $completedBooking = $record;
        $step = 3;
      }
    } elseif ($step === 3 && is_array($completedBooking) && (int) ($completedBooking['tour_id'] ?? 0) === $tourId) {
      $departureDate = (string) ($completedBooking['departure_date'] ?? $departureDate);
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
}
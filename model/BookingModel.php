<?php
require_once __DIR__ . '/master.php';

class BookingModel extends MasterModel {
  public function __construct($dbConnection = null) {
    if (is_callable(['parent', '__construct'])) {
      parent::__construct();
    }
    if ($dbConnection instanceof PDO) {
      $this->pdo = $dbConnection;
    } elseif (!isset($this->pdo) || !($this->pdo instanceof PDO)) {
      global $pdo;
      if ($pdo instanceof PDO) {
        $this->pdo = $pdo;
      }
    }
  }

  private function getPdo(): PDO {
    if ($this->conn instanceof PDO) {
      return $this->conn;
    }
    if (isset($this->pdo) && $this->pdo instanceof PDO) {
      $this->conn = $this->pdo;
      return $this->conn;
    }
    global $conn, $pdo;
    foreach ([$conn ?? null, $pdo ?? null] as $db) {
      if ($db instanceof PDO) {
        $this->conn = $db;
        return $this->conn;
      }
    }
    throw new RuntimeException('Không tìm thấy kết nối PDO trên BookingModel.');
  }

  public function getBookingsByUser(int $userId, string $status = 'all'): array {
    if ($userId <= 0) {
      return [];
    }

    $pdo = $this->getPdo();
    $sql = "
      SELECT
        b.id,
        b.booking_code,
        b.user_id,
        b.tour_id,
        b.departure_date,
        b.guests,
        b.unit_price,
        b.total_price,
        b.payment_method,
        b.status,
        b.destination_label,
        b.duration_label,
        b.note,
        b.booked_at,
        t.title AS tour_title,
        t.image AS tour_image,
        t.region AS tour_region,
        t.departure_location AS tour_departure_location,
        t.duration AS tour_duration,
        t.price AS tour_price
      FROM tour_bookings b
      INNER JOIN tours t ON t.id = b.tour_id
      WHERE b.user_id = :user_id
    ";

    $params = [':user_id' => $userId];
    if (in_array($status, ['paid', 'pending', 'cancelled'], true)) {
      $sql .= " AND b.status = :status";
      $params[':status'] = $status;
    }

    $sql .= " ORDER BY b.booked_at DESC, b.id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
  }

  public function countByStatus(int $userId): array {
    $counts = [
      'all'       => 0,
      'paid'      => 0,
      'pending'   => 0,
      'cancelled' => 0,
    ];
    if ($userId <= 0) {
      return $counts;
    }

    $pdo = $this->getPdo();
    $stmt = $pdo->prepare("
      SELECT status, COUNT(*) AS cnt
      FROM tour_bookings
      WHERE user_id = :user_id
      GROUP BY status
    ");
    $stmt->execute([':user_id' => $userId]);

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
      $st = $row['status'] ?? '';
      $c  = (int) ($row['cnt'] ?? 0);
      if (isset($counts[$st])) {
        $counts[$st] = $c;
        $counts['all'] += $c;
      }
    }
    return $counts;
  }

  public function createBooking(array $data): int {
    $userId = (int) ($data['user_id'] ?? 0);
    $tourId = (int) ($data['tour_id'] ?? 0);
    if ($userId <= 0 || $tourId <= 0) {
      return 0;
    }

    $pdo = $this->getPdo();
    $bookingCode = $data['booking_code'] ?? ('#DT' . date('ymdHis') . rand(10, 99));
    $guests      = max(1, (int) ($data['guests'] ?? 1));
    $unitPrice   = (float) ($data['unit_price'] ?? 0);
    $totalPrice  = (float) ($data['total_price'] ?? ($unitPrice * $guests));
    $status      = in_array($data['status'] ?? 'pending', ['paid', 'pending', 'cancelled'], true)
      ? $data['status']
      : 'pending';

    $durationLabel = trim((string) ($data['duration_label'] ?? ''));
    if ($durationLabel === '') {
      $stTour = $pdo->prepare("SELECT duration FROM tours WHERE id = :tid LIMIT 1");
      $stTour->execute([':tid' => $tourId]);
      $durationLabel = trim((string) ($stTour->fetchColumn() ?: '3 ngày 2 đêm'));
    }

    $stmt = $pdo->prepare("
      INSERT INTO tour_bookings (
        booking_code, user_id, tour_id, departure_date, guests,
        unit_price, total_price, payment_method, status,
        destination_label, duration_label, note
      ) VALUES (
        :booking_code, :user_id, :tour_id, :departure_date, :guests,
        :unit_price, :total_price, :payment_method, :status,
        :destination_label, :duration_label, :note
      )
    ");

    $stmt->execute([
      ':booking_code'    => $bookingCode,
      ':user_id'         => $userId,
      ':tour_id'         => $tourId,
      ':departure_date'  => $data['departure_date'] ?? date('Y-m-d', strtotime('+7 days')),
      ':guests'          => $guests,
      ':unit_price'      => $unitPrice,
      ':total_price'     => $totalPrice,
      ':payment_method'  => $data['payment_method'] ?? 'Ví DREAMTRIP',
      ':status'          => $status,
      ':destination_label' => $data['destination_label'] ?? null,
      ':duration_label'  => $durationLabel,
      ':note'            => $data['note'] ?? null,
    ]);

    return (int) $pdo->lastInsertId();
  }

  /**
   * Tra cứu chính xác đơn đặt tour + thông tin tour + email/tên thật của user theo user_id trong DB,
   * rồi gửi email xác nhận đầy đủ thông tin tour, thời gian đi, ngày khởi hành, số khách và số tiền.
   */
  public function sendBookingConfirmationEmailByBookingId(int $bookingId, int $expectedUserId = 0): array {
    if ($bookingId <= 0) {
      return ['ok' => false, 'error' => 'Mã đơn đặt tour không hợp lệ.'];
    }

    try {
      $pdo = $this->getPdo();
      $sql = "
        SELECT
          b.*,
          u.email AS user_email,
          t.title AS tour_title
        FROM tour_bookings b
        INNER JOIN users u ON u.id = b.user_id
        INNER JOIN tours t ON t.id = b.tour_id
        WHERE b.id = :booking_id
        LIMIT 1
      ";

      $stmt = $pdo->prepare($sql);
      $stmt->execute([':booking_id' => $bookingId]);
      $row = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (\Throwable $e) {
      error_log('sendBookingConfirmationEmailByBookingId query error: ' . $e->getMessage());
      return ['ok' => false, 'error' => $e->getMessage()];
    }

    if (!$row) {
      return ['ok' => false, 'error' => 'Không tìm thấy đơn đặt tour hoặc người dùng tương ứng.'];
    }

    $dbUserId = (int) ($row['user_id'] ?? 0);
    if ($dbUserId <= 0 || ($expectedUserId > 0 && $dbUserId !== $expectedUserId)) {
      return ['ok' => false, 'error' => 'Không khớp ID người dùng của đơn đặt tour.'];
    }

    $toEmail = trim((string) ($row['user_email'] ?? ''));
    if ($toEmail === '' || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
      return ['ok' => false, 'error' => "Tài khoản ID #{$dbUserId} chưa có email hợp lệ."];
    }

    $toName = trim((string) (
      $row['fullname']
      ?? $row['full_name']
      ?? $row['name']
      ?? $row['username']
      ?? 'Quý khách'
    ));
    $bookingCode  = trim((string) ($row['booking_code'] ?? ('#DT' . str_pad((string) $bookingId, 5, '0', STR_PAD_LEFT))));
    $tourId       = (int) ($row['tour_id'] ?? 0);
    $tourTitle    = trim((string) ($row['tour_title'] ?? 'Tour du lịch'));
    $duration     = trim((string) (($row['duration_label'] ?? '') ?: ($row['duration'] ?? 'Đang cập nhật')));
    $departLoc    = trim((string) ($row['departure_location'] ?? ($row['destination'] ?? 'Đang cập nhật')));

    $rawDepart    = (string) ($row['departure_date'] ?? '');
    $departTs     = strtotime($rawDepart);
    $departFormat = $departTs ? date('d/m/Y', $departTs) : ($rawDepart !== '' ? $rawDepart : 'Đang cập nhật');

    $rawBooked    = (string) ($row['booked_at'] ?? '');
    $bookedTs     = strtotime($rawBooked);
    $bookedFormat = $bookedTs ? date('d/m/Y H:i', $bookedTs) : date('d/m/Y H:i');

    $guests       = max(1, (int) ($row['guests'] ?? 1));
    $totalPrice   = (float) ($row['total_price'] ?? 0);
    $totalFormat  = number_format($totalPrice, 0, ',', '.') . 'đ';

    $statusKey    = (string) ($row['status'] ?? 'pending');
    $statusLabel  = match ($statusKey) {
      'paid'      => 'Đã thanh toán',
      'cancelled' => 'Đã hủy',
      default     => 'Chờ thanh toán',
    };

    $payMethod    = trim((string) ($row['payment_method'] ?? 'Ví DREAMTRIP'));
    $subject      = "Xác nhận đặt tour {$tourTitle} ({$bookingCode}) - DREAMTRIP";

    $safeName      = htmlspecialchars($toName, ENT_QUOTES, 'UTF-8');
    $safeEmail     = htmlspecialchars($toEmail, ENT_QUOTES, 'UTF-8');
    $safeCode      = htmlspecialchars($bookingCode, ENT_QUOTES, 'UTF-8');
    $safeTourTitle = htmlspecialchars($tourTitle, ENT_QUOTES, 'UTF-8');
    $safeDuration  = htmlspecialchars($duration, ENT_QUOTES, 'UTF-8');
    $safeDepartLoc = htmlspecialchars($departLoc, ENT_QUOTES, 'UTF-8');
    $safeDepart    = htmlspecialchars($departFormat, ENT_QUOTES, 'UTF-8');
    $safeBooked    = htmlspecialchars($bookedFormat, ENT_QUOTES, 'UTF-8');
    $safeStatus    = htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8');
    $safePay       = htmlspecialchars($payMethod, ENT_QUOTES, 'UTF-8');
    $safeTotal     = htmlspecialchars($totalFormat, ENT_QUOTES, 'UTF-8');

    $htmlBody = "
      <div style='font-family:Arial,sans-serif;max-width:620px;margin:0 auto;border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;'>
        <div style='background:#1d4ed8;color:#ffffff;padding:20px 24px;'>
          <h2 style='margin:0;font-size:20px;'>DREAMTRIP — Xác nhận đặt tour thành công</h2>
          <p style='margin:6px 0 0;font-size:13px;opacity:0.92;'>Mã đơn: <strong>{$safeCode}</strong> | Tài khoản ID: <strong>#{$dbUserId}</strong></p>
        </div>
        <div style='padding:24px;color:#0f172a;line-height:1.65;font-size:14px;'>
          <p>Xin chào <strong>{$safeName}</strong> (<strong>{$safeEmail}</strong>),</p>
          <p>Đơn đặt tour của bạn đã được ghi nhận với đầy đủ thông tin sau:</p>

          <table style='width:100%;border-collapse:collapse;margin:16px 0;background:#f8fafc;border-radius:8px;overflow:hidden;'>
            <tr>
              <td style='padding:10px 12px;border-bottom:1px solid #e2e8f0;color:#475569;width:38%;'>Mã đơn đặt tour</td>
              <td style='padding:10px 12px;border-bottom:1px solid #e2e8f0;'><strong>{$safeCode}</strong></td>
            </tr>
            <tr>
              <td style='padding:10px 12px;border-bottom:1px solid #e2e8f0;color:#475569;'>Tên tour</td>
              <td style='padding:10px 12px;border-bottom:1px solid #e2e8f0;'><strong>{$safeTourTitle}</strong> (Mã tour #{$tourId})</td>
            </tr>
            <tr>
              <td style='padding:10px 12px;border-bottom:1px solid #e2e8f0;color:#475569;'>Điểm khởi hành</td>
              <td style='padding:10px 12px;border-bottom:1px solid #e2e8f0;'>{$safeDepartLoc}</td>
            </tr>
            <tr>
              <td style='padding:10px 12px;border-bottom:1px solid #e2e8f0;color:#475569;'>Thời gian đi</td>
              <td style='padding:10px 12px;border-bottom:1px solid #e2e8f0;'><strong>{$safeDuration}</strong></td>
            </tr>
            <tr>
              <td style='padding:10px 12px;border-bottom:1px solid #e2e8f0;color:#475569;'>Thời gian khởi hành</td>
              <td style='padding:10px 12px;border-bottom:1px solid #e2e8f0;'><strong>{$safeDepart}</strong></td>
            </tr>
            <tr>
              <td style='padding:10px 12px;border-bottom:1px solid #e2e8f0;color:#475569;'>Số lượng khách</td>
              <td style='padding:10px 12px;border-bottom:1px solid #e2e8f0;'>{$guests} khách</td>
            </tr>
            <tr>
              <td style='padding:10px 12px;border-bottom:1px solid #e2e8f0;color:#475569;'>Thời điểm đặt</td>
              <td style='padding:10px 12px;border-bottom:1px solid #e2e8f0;'>{$safeBooked}</td>
            </tr>
            <tr>
              <td style='padding:10px 12px;border-bottom:1px solid #e2e8f0;color:#475569;'>Trạng thái & Thanh toán</td>
              <td style='padding:10px 12px;border-bottom:1px solid #e2e8f0;'>{$safeStatus} ({$safePay})</td>
            </tr>
            <tr>
              <td style='padding:12px;color:#475569;'>Số tiền thanh toán</td>
              <td style='padding:12px;color:#1d4ed8;font-size:17px;'><strong>{$safeTotal}</strong></td>
            </tr>
          </table>

          <p style='margin:16px 0 0;color:#64748b;font-size:12.5px;'>
            Email gửi tới địa chỉ <strong>{$safeEmail}</strong> của tài khoản ID #{$dbUserId}.
          </p>
        </div>
      </div>
    ";

    $textBody = "DREAMTRIP - Xac nhan dat tour thanh cong\n"
      . "Tai khoan ID: #{$dbUserId} - {$toName} ({$toEmail})\n"
      . "Ma don: {$bookingCode}\n"
      . "Tour: {$tourTitle} (#{$tourId})\n"
      . "Diem khoi hanh: {$departLoc}\n"
      . "Thoi gian di: {$duration}\n"
      . "Thoi gian khoi hanh: {$departFormat}\n"
      . "So khach: {$guests}\n"
      . "Trang thai: {$statusLabel} ({$payMethod})\n"
      . "So tien: {$totalFormat}\n";

    foreach ([dirname(__DIR__) . '/config/mail.php', dirname(__DIR__) . '/config/smtp.php'] as $cfg) {
      if (is_file($cfg)) {
        require_once $cfg;
      }
    }

    $smtpHost  = defined('SMTP_HOST') ? (string) SMTP_HOST : 'smtp.gmail.com';
    $smtpPort  = defined('SMTP_PORT') ? (int) SMTP_PORT : 587;
    $smtpUser  = defined('SMTP_USER') ? (string) SMTP_USER : '';
    $smtpPass  = defined('SMTP_PASS') ? (string) SMTP_PASS : '';
    $fromEmail = $smtpUser !== '' ? $smtpUser : 'no-reply@dreamtrip.local';
    $fromName  = defined('MAIL_FROM_NAME') ? (string) MAIL_FROM_NAME : 'DREAMTRIP';

    $autoloadPath = dirname(__DIR__) . '/vendor/autoload.php';
    if ($smtpUser !== '' && $smtpPass !== '' && is_file($autoloadPath)) {
      require_once $autoloadPath;
      if (class_exists('\PHPMailer\PHPMailer\PHPMailer')) {
        try {
          $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
          $mail->isSMTP();
          $mail->Host       = $smtpHost;
          $mail->SMTPAuth   = true;
          $mail->Username   = $smtpUser;
          $mail->Password   = $smtpPass;
          $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
          $mail->Port       = $smtpPort;
          $mail->CharSet    = 'UTF-8';

          $mail->setFrom($fromEmail, $fromName);
          $mail->addAddress($toEmail, $toName);
          $mail->isHTML(true);
          $mail->Subject = $subject;
          $mail->Body    = $htmlBody;
          $mail->AltBody = $textBody;

          $mail->send();
          return ['ok' => true, 'to' => $toEmail, 'user_id' => $dbUserId, 'error' => ''];
        } catch (\Throwable $e) {
          return ['ok' => false, 'to' => $toEmail, 'user_id' => $dbUserId, 'error' => $e->getMessage()];
        }
      }
    }

    $headers = [
      'MIME-Version: 1.0',
      'Content-type: text/html; charset=UTF-8',
      'From: ' . '=?UTF-8?B?' . base64_encode($fromName) . '?=' . " <{$fromEmail}>",
    ];
    $sent = @mail(
      $toEmail,
      '=?UTF-8?B?' . base64_encode($subject) . '?=',
      $htmlBody,
      implode("\r\n", $headers)
    );

    if ($sent) {
      return ['ok' => true, 'to' => $toEmail, 'user_id' => $dbUserId, 'error' => ''];
    }

    return [
      'ok'      => false,
      'to'      => $toEmail,
      'user_id' => $dbUserId,
      'error'   => 'Chưa cấu hình PHPMailer/SMTP hoặc mail server trên local.',
    ];
  }

  public function updateBookingScheduleFull(
    int $bookingId,
    int $userId,
    string $departureDate,
    int $guests,
    string $durationLabel,
    float $totalPrice,
    string $note
  ): bool {
    if ($bookingId <= 0 || $userId <= 0) {
      return false;
    }
    $pdo = $this->getPdo();
    $stmt = $pdo->prepare("
      UPDATE tour_bookings
      SET departure_date = :departure_date,
          guests = :guests,
          duration_label = :duration_label,
          total_price = :total_price,
          note = :note
      WHERE id = :id AND user_id = :uid
    ");
    return $stmt->execute([
      ':departure_date' => $departureDate,
      ':guests'         => max(1, $guests),
      ':duration_label' => trim($durationLabel),
      ':total_price'    => max(0.0, $totalPrice),
      ':note'           => $note,
      ':id'             => $bookingId,
      ':uid'            => $userId,
    ]);
  }
}
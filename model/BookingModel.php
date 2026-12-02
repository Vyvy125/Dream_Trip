<?php
require_once __DIR__ . '/master.php';

class BookingModel extends master {
  public function getBookingsByUser(int $userId, string $status = 'all'): array {
    if ($userId <= 0) {
      return [];
    }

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

    $stmt = $this->pdo->prepare($sql);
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

    $stmt = $this->pdo->prepare("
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

    $bookingCode = $data['booking_code'] ?? ('#DT' . date('ymdHis') . rand(10, 99));
    $guests      = max(1, (int) ($data['guests'] ?? 1));
    $unitPrice   = (float) ($data['unit_price'] ?? 0);
    $totalPrice  = (float) ($data['total_price'] ?? ($unitPrice * $guests));
    $status      = in_array($data['status'] ?? 'pending', ['paid', 'pending', 'cancelled'], true)
      ? $data['status']
      : 'pending';

    $stmt = $this->pdo->prepare("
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
      ':payment_method'  => $data['payment_method'] ?? 'Ví Momo',
      ':status'          => $status,
      ':destination_label' => $data['destination_label'] ?? null,
      ':duration_label'  => $data['duration_label'] ?? null,
      ':note'            => $data['note'] ?? null,
    ]);

    return (int) $this->pdo->lastInsertId();
  }
}
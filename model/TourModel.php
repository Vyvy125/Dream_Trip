<?php
require_once __DIR__ . '/master.php';

class TourModel extends MasterModel {
  public function getFeaturedTours(int $limit = 4): array {
    $stmt = $this->conn->prepare("SELECT * FROM tours ORDER BY id ASC LIMIT :limit");
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  public function getRandomTours(int $limit = 4): array {
    $sql = "SELECT id, image, title, departure_location, vehicle, departure_date, tour_code, duration, price
            FROM tours
            ORDER BY RAND()
            LIMIT :limit";
    $stmt = $this->conn->prepare($sql);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
  }

  public function getFilteredSchedules(array $filters = [], int $limit = 0): array {
    $sql = "SELECT * FROM tours WHERE 1=1";
    $params = [];

    // Lọc theo thời gian
    $duration = $filters['duration'] ?? 'all';
    if ($duration === '1-3') {
      $sql .= " AND (duration LIKE '%1 ngày%' OR duration LIKE '%2 ngày%' OR duration LIKE '%3 ngày%' OR duration LIKE '1N%' OR duration LIKE '2N%' OR duration LIKE '3N%')";
    } elseif ($duration === '4-7') {
      $sql .= " AND (duration LIKE '%4 ngày%' OR duration LIKE '%5 ngày%' OR duration LIKE '%6 ngày%' OR duration LIKE '%7 ngày%' OR duration LIKE '4N%' OR duration LIKE '5N%' OR duration LIKE '6N%' OR duration LIKE '7N%')";
    } elseif ($duration === '>7') {
      $sql .= " AND duration NOT LIKE '%1 ngày%' AND duration NOT LIKE '%2 ngày%' AND duration NOT LIKE '%3 ngày%'
                AND duration NOT LIKE '%4 ngày%' AND duration NOT LIKE '%5 ngày%' AND duration NOT LIKE '%6 ngày%' AND duration NOT LIKE '%7 ngày%'
                AND duration NOT LIKE '1N%' AND duration NOT LIKE '2N%' AND duration NOT LIKE '3N%'
                AND duration NOT LIKE '4N%' AND duration NOT LIKE '5N%' AND duration NOT LIKE '6N%' AND duration NOT LIKE '7N%'";
    }

    // Lọc theo mức giá
    $price = $filters['price'] ?? 'all';
    if ($price === 'under-5m') {
      $sql .= " AND price < 5000000";
    } elseif ($price === '5m-10m') {
      $sql .= " AND price >= 5000000 AND price <= 10000000";
    } elseif ($price === 'over-10m') {
      $sql .= " AND price > 10000000";
    }

    // Lọc theo loại tour (chỉ tìm trên title và departure_location để không phụ thuộc cột description)
    $type = $filters['type'] ?? '';
    if ($type !== '') {
      $keywordsMap = [
        'domestic'      => ['Hà Nội', 'Hạ Long', 'Đà Nẵng', 'Huế', 'Hội An', 'Nha Trang', 'Phú Quốc', 'Đà Lạt', 'Sapa', 'Quảng Bình', 'Việt Nam'],
        'international' => ['Nhật Bản', 'Tokyo', 'Châu Âu', 'Pháp', 'Ý', 'Singapore', 'Malaysia', 'Hàn Quốc', 'Seoul', 'Nami', 'Thái Lan'],
        'family'        => ['Gia đình', 'Phú Quốc', 'Nha Trang', 'Đà Nẵng'],
        'resort'        => ['Nghỉ dưỡng', 'Phú Quốc', 'Nha Trang', 'Hạ Long', 'Đà Lạt'],
      ];
      if (!empty($keywordsMap[$type])) {
        $likeParts = [];
        foreach ($keywordsMap[$type] as $idx => $kw) {
          $key = ':kw_' . $idx;
          $likeParts[] = "(title LIKE $key OR departure_location LIKE $key)";
          $params[$key] = '%' . $kw . '%';
        }
        $sql .= " AND (" . implode(' OR ', $likeParts) . ")";
      }
    }

    $sql .= " ORDER BY id ASC";

    if ($limit > 0) {
      $sql .= " LIMIT :limit";
    }

    $stmt = $this->conn->prepare($sql);
    foreach ($params as $k => $v) {
      $stmt->bindValue($k, $v, PDO::PARAM_STR);
    }
    if ($limit > 0) {
      $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    }
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
  }

  public function getRecommendedSchedules(array $criteria = [], int $limit = 6): array {
    $destination = trim((string) ($criteria['destination'] ?? ''));
    $duration    = trim((string) ($criteria['duration'] ?? ''));
    $budget      = trim((string) ($criteria['budget'] ?? ''));
    $interests   = $criteria['interests'] ?? [];
    if (!is_array($interests)) {
      $interests = [$interests];
    }

    $tours = $this->getFilteredSchedules([], 0);
    if (empty($tours)) {
      $tours = $this->getFeaturedTours($limit);
    }

    $interestKeywords = [
      'Biển đảo'             => ['biển', 'đảo', 'phú quốc', 'nha trang', 'hạ long', 'đà nẵng', 'côn đảo'],
      'Văn hóa'              => ['văn hóa', 'cố đô', 'huế', 'hội an', 'di sản', 'chùa', 'lịch sử', 'hà nội'],
      'Ẩm thực'              => ['ẩm thực', 'đặc sản', 'hải sản', 'chợ đêm', 'ăn uống'],
      'Nghỉ dưỡng'           => ['nghỉ dưỡng', 'resort', 'villa', 'spa', 'đà lạt', 'phú quốc'],
      'Khám phá thiên nhiên' => ['thiên nhiên', 'núi', 'rừng', 'sapa', 'hà giang', 'vịnh', 'hang'],
      'Mạo hiểm'             => ['mạo hiểm', 'trekking', 'leo núi', 'chèo', 'lặn', 'khám phá'],
    ];

    $scored = [];
    foreach ($tours as $tour) {
      $score = 0;
      $haystack = mb_strtolower(
        ($tour['title'] ?? '') . ' ' .
        ($tour['departure_location'] ?? '') . ' ' .
        ($tour['duration'] ?? ''),
        'UTF-8'
      );

      if ($destination !== '' && mb_strpos($haystack, mb_strtolower($destination, 'UTF-8')) !== false) {
        $score += 10;
      }

      if ($duration !== '') {
        $durLower = mb_strtolower((string) ($tour['duration'] ?? ''), 'UTF-8');
        if ($duration === '1-3' && preg_match('/\b[1-3]\s*(ngày|n)/u', $durLower)) {
          $score += 5;
        } elseif ($duration === '4-7' && preg_match('/\b[4-7]\s*(ngày|n)/u', $durLower)) {
          $score += 5;
        } elseif ($duration === '>7' && !preg_match('/\b[1-7]\s*(ngày|n)/u', $durLower)) {
          $score += 5;
        }
      }

      $priceVal = (float) ($tour['price'] ?? 0);
      if ($budget === 'under-5m' && $priceVal > 0 && $priceVal < 5000000) {
        $score += 5;
      } elseif ($budget === '5m-10m' && $priceVal >= 5000000 && $priceVal <= 10000000) {
        $score += 5;
      } elseif ($budget === 'over-10m' && $priceVal > 10000000) {
        $score += 5;
      }

      foreach ($interests as $interest) {
        foreach ($interestKeywords[$interest] ?? [mb_strtolower((string) $interest, 'UTF-8')] as $kw) {
          if (mb_strpos($haystack, mb_strtolower($kw, 'UTF-8')) !== false) {
            $score += 3;
          }
        }
      }

      $scored[] = [
        'score' => $score,
        'tour'  => $tour,
      ];
    }

    usort($scored, static function ($a, $b) {
      if ($b['score'] !== $a['score']) {
        return $b['score'] <=> $a['score'];
      }
      return ((int) ($a['tour']['id'] ?? 0)) <=> ((int) ($b['tour']['id'] ?? 0));
    });

    $result = array_column($scored, 'tour');
    return $limit > 0 ? array_slice($result, 0, $limit) : $result;
  }
}
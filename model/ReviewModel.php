<?php
require_once __DIR__ . '/master.php';

class ReviewModel extends MasterModel {
  protected string $table = 'reviews';

  protected function pdo(): PDO {
    if (isset($this->conn) && $this->conn instanceof PDO) {
      return $this->conn;
    }
    if (isset($this->db) && $this->db instanceof PDO) {
      return $this->db;
    }
    throw new RuntimeException('Không tìm thấy kết nối PDO trong MasterModel.');
  }

  public function getRatingStats(): array {
    $sql = "SELECT
              COUNT(*) AS total_count,
              COALESCE(AVG(rating), 0) AS avg_rating,
              SUM(CASE WHEN ROUND(rating) >= 5 THEN 1 ELSE 0 END) AS star_5,
              SUM(CASE WHEN ROUND(rating) = 4 THEN 1 ELSE 0 END) AS star_4,
              SUM(CASE WHEN ROUND(rating) = 3 THEN 1 ELSE 0 END) AS star_3,
              SUM(CASE WHEN ROUND(rating) = 2 THEN 1 ELSE 0 END) AS star_2,
              SUM(CASE WHEN ROUND(rating) <= 1 THEN 1 ELSE 0 END) AS star_1
            FROM {$this->table}
            WHERE status = 1";

    $stmt = $this->pdo()->query($sql);
    $row  = $stmt ? ($stmt->fetch(PDO::FETCH_ASSOC) ?: []) : [];

    $total = (int) ($row['total_count'] ?? 0);
    $avg   = $total > 0 ? round((float) ($row['avg_rating'] ?? 0), 1) : 0.0;

    $counts = [
      5 => (int) ($row['star_5'] ?? 0),
      4 => (int) ($row['star_4'] ?? 0),
      3 => (int) ($row['star_3'] ?? 0),
      2 => (int) ($row['star_2'] ?? 0),
      1 => (int) ($row['star_1'] ?? 0),
    ];

    $breakdown = [];
    foreach ($counts as $star => $cnt) {
      $percent = $total > 0 ? round(($cnt / $total) * 100) : 0;
      $breakdown[$star] = [
        'count'   => $cnt,
        'percent' => $percent,
      ];
    }

    return [
      'total'     => $total,
      'avg'       => $avg,
      'breakdown' => $breakdown,
    ];
  }

  public function countFilteredReviews(string $category = 'all', ?int $star = null): int {
    $sql    = "SELECT COUNT(*) FROM {$this->table} WHERE status = 1";
    $params = [];

    if ($category !== '' && $category !== 'all') {
      $sql .= " AND category = :category";
      $params[':category'] = $category;
    }

    if ($star !== null && $star >= 1 && $star <= 5) {
      $sql .= " AND ROUND(rating) = :star";
      $params[':star'] = $star;
    }

    $stmt = $this->pdo()->prepare($sql);
    foreach ($params as $k => $v) {
      $stmt->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    $stmt->execute();

    return (int) $stmt->fetchColumn();
  }

  public function getFilteredReviews(
    string $category = 'all',
    ?int $star = null,
    string $sort = 'newest',
    int $limit = 4,
    int $offset = 0
  ): array {
    $sql    = "SELECT * FROM {$this->table} WHERE status = 1";
    $params = [];

    if ($category !== '' && $category !== 'all') {
      $sql .= " AND category = :category";
      $params[':category'] = $category;
    }

    if ($star !== null && $star >= 1 && $star <= 5) {
      $sql .= " AND ROUND(rating) = :star";
      $params[':star'] = $star;
    }

    $orderBy = match ($sort) {
      'helpful'     => 'helpful_count DESC, created_at DESC, id DESC',
      'highest_star'=> 'rating DESC, created_at DESC, id DESC',
      'lowest_star' => 'rating ASC, created_at DESC, id DESC',
      default       => 'created_at DESC, id DESC',
    };
    $sql .= " ORDER BY {$orderBy} LIMIT :limit OFFSET :offset";

    $stmt = $this->pdo()->prepare($sql);
    foreach ($params as $k => $v) {
      $stmt->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
    $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
  }

  public function getTopRatedTours(int $limit = 3): array {
    $safeLimit = max(1, min(20, (int) $limit));
    try {
      $sql = "SELECT
                tour_name,
                COUNT(*) AS review_count,
                COALESCE(AVG(rating), 5) AS avg_rating,
                '' AS sample_images
              FROM {$this->table}
              WHERE status = 1
                AND tour_name IS NOT NULL
                AND TRIM(tour_name) <> ''
              GROUP BY tour_name
              ORDER BY avg_rating DESC, review_count DESC
              LIMIT {$safeLimit}";

      $stmt = $this->pdo()->query($sql);
      return $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
    } catch (Throwable $e) {
      return [];
    }
  }

  public function createReview(array $data): bool {
    $pdo = $this->pdo();

    try {
      $sql = "INSERT INTO {$this->table}
                (author_name, tour_name, category, rating, title, comment, images, helpful_count, status, created_at)
              VALUES
                (:author_name, :tour_name, :category, :rating, :title, :comment, :images, 0, 1, NOW())";

      $stmt = $pdo->prepare($sql);
      $stmt->bindValue(':author_name', $data['author_name'], PDO::PARAM_STR);
      $stmt->bindValue(':tour_name', $data['tour_name'], PDO::PARAM_STR);
      $stmt->bindValue(':category', $data['category'], PDO::PARAM_STR);
      $stmt->bindValue(':rating', (string) $data['rating'], PDO::PARAM_STR);
      $stmt->bindValue(':title', $data['title'], PDO::PARAM_STR);
      $stmt->bindValue(':comment', $data['comment'], PDO::PARAM_STR);
      $stmt->bindValue(':images', $data['images'], PDO::PARAM_STR);

      return $stmt->execute();
    } catch (Throwable $e) {
      // Fallback cho bảng reviews bản cũ chưa có cột category / images / helpful_count
      $sqlFallback = "INSERT INTO {$this->table}
                        (author_name, tour_name, rating, title, comment, status, created_at)
                      VALUES
                        (:author_name, :tour_name, :rating, :title, :comment, 1, NOW())";

      $stmt = $pdo->prepare($sqlFallback);
      $stmt->bindValue(':author_name', $data['author_name'], PDO::PARAM_STR);
      $stmt->bindValue(':tour_name', $data['tour_name'], PDO::PARAM_STR);
      $stmt->bindValue(':rating', (string) $data['rating'], PDO::PARAM_STR);
      $stmt->bindValue(':title', $data['title'], PDO::PARAM_STR);
      $stmt->bindValue(':comment', $data['comment'], PDO::PARAM_STR);

      return $stmt->execute();
    }
  }

  public function incrementHelpful(int $id): ?int {
    if ($id <= 0) {
      return null;
    }

    $upd = $this->pdo()->prepare(
      "UPDATE {$this->table} SET helpful_count = helpful_count + 1 WHERE id = :id AND status = 1"
    );
    $upd->bindValue(':id', $id, PDO::PARAM_INT);
    if (!$upd->execute()) {
      return null;
    }

    $sel = $this->pdo()->prepare("SELECT helpful_count FROM {$this->table} WHERE id = :id");
    $sel->bindValue(':id', $id, PDO::PARAM_INT);
    $sel->execute();

    return (int) $sel->fetchColumn();
  }

  public function hasVotedHelpful(int $reviewId, string $voterKey): bool {
    if ($reviewId <= 0 || $voterKey === '') {
      return false;
    }

    try {
      $stmt = $this->pdo()->prepare(
        "SELECT 1 FROM review_helpful_logs WHERE review_id = :review_id AND voter_key = :voter_key LIMIT 1"
      );
      $stmt->bindValue(':review_id', $reviewId, PDO::PARAM_INT);
      $stmt->bindValue(':voter_key', $voterKey, PDO::PARAM_STR);
      $stmt->execute();
      return (bool) $stmt->fetchColumn();
    } catch (Throwable $e) {
      return false;
    }
  }

  public function markHelpfulOnce(int $reviewId, string $voterKey): array {
    if ($reviewId <= 0 || $voterKey === '') {
      return ['ok' => false, 'already_voted' => false, 'helpful_count' => 0];
    }

    $pdo = $this->pdo();

    try {
      $pdo->exec(
        "CREATE TABLE IF NOT EXISTS `review_helpful_logs` (
          `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
          `review_id` INT UNSIGNED NOT NULL,
          `voter_key` VARCHAR(128) NOT NULL,
          `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          UNIQUE KEY `uniq_review_voter` (`review_id`, `voter_key`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
      );

      $check = $pdo->prepare(
        "SELECT 1 FROM review_helpful_logs WHERE review_id = :review_id AND voter_key = :voter_key LIMIT 1"
      );
      $check->bindValue(':review_id', $reviewId, PDO::PARAM_INT);
      $check->bindValue(':voter_key', $voterKey, PDO::PARAM_STR);
      $check->execute();

      if ($check->fetchColumn()) {
        $sel = $pdo->prepare("SELECT COALESCE(helpful_count, 0) FROM {$this->table} WHERE id = :id");
        $sel->bindValue(':id', $reviewId, PDO::PARAM_INT);
        $sel->execute();
        return [
          'ok'            => true,
          'already_voted' => true,
          'helpful_count' => (int) $sel->fetchColumn(),
        ];
      }

      $ins = $pdo->prepare(
        "INSERT IGNORE INTO review_helpful_logs (review_id, voter_key, created_at)
         VALUES (:review_id, :voter_key, NOW())"
      );
      $ins->bindValue(':review_id', $reviewId, PDO::PARAM_INT);
      $ins->bindValue(':voter_key', $voterKey, PDO::PARAM_STR);
      $ins->execute();

      if ($ins->rowCount() > 0) {
        $upd = $pdo->prepare(
          "UPDATE {$this->table}
           SET helpful_count = COALESCE(helpful_count, 0) + 1
           WHERE id = :id"
        );
        $upd->bindValue(':id', $reviewId, PDO::PARAM_INT);
        $upd->execute();
      }

      $sel = $pdo->prepare("SELECT COALESCE(helpful_count, 0) FROM {$this->table} WHERE id = :id");
      $sel->bindValue(':id', $reviewId, PDO::PARAM_INT);
      $sel->execute();

      return [
        'ok'            => true,
        'already_voted' => false,
        'helpful_count' => (int) $sel->fetchColumn(),
      ];
    } catch (Throwable $e) {
      return ['ok' => false, 'already_voted' => false, 'helpful_count' => 0];
    }
  }
}
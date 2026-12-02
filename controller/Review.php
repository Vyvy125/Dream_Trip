<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../model/ReviewModel.php';

class Review {
  private static function formatDate(?string $dt): string {
    $ts = $dt ? strtotime($dt) : false;
    return $ts ? date('d/m/Y', $ts) : date('d/m/Y');
  }

  private static function formatCompactCount(int $num): string {
    if ($num >= 1000) {
      $k = round($num / 1000, 1);
      return rtrim(rtrim(number_format($k, 1, '.', ''), '0'), '.') . 'k';
    }
    return (string) $num;
  }

  private static function resolveImagePath(string $img): string {
    $clean = trim($img);
    if ($clean === '') {
      return 'public/images/tours/halong.jpg';
    }
    if (preg_match('#^(https?://|public/)#i', $clean)) {
      return $clean;
    }

    $base = __DIR__ . '/../public/images/';
    if (is_file($base . 'news/' . $clean)) {
      return 'public/images/news/' . rawurlencode($clean);
    }
    if (is_file($base . 'tours/' . $clean)) {
      return 'public/images/tours/' . rawurlencode($clean);
    }
    if (is_file($base . 'slide/' . $clean)) {
      return 'public/images/slide/' . rawurlencode($clean);
    }

    return 'public/images/tours/halong.jpg';
  }

  private static function prepareReview(array $row, ?ReviewModel $model = null, string $voterKey = ''): array {
    $row['rating']         = round(max(1.0, min(5.0, (float) ($row['rating'] ?? 5.0))), 1);
    $row['date_formatted'] = self::formatDate($row['created_at'] ?? '');
    $row['helpful_count']  = (int) ($row['helpful_count'] ?? 0);
    $row['has_voted']      = ($model !== null && isset($row['id']) && method_exists($model, 'hasVotedHelpful'))
      ? (bool) $model->hasVotedHelpful((int) $row['id'], $voterKey)
      : false;

    $imgs = [];
    if (!empty($row['images'])) {
      foreach (explode(',', (string) $row['images']) as $item) {
        $item = trim($item);
        if ($item !== '') {
          $imgs[] = self::resolveImagePath($item);
        }
      }
    }
    $row['image_list'] = $imgs;

    return $row;
  }

  private static function getCurrentUserId(): int {
    if (session_status() === PHP_SESSION_NONE) {
      @session_start();
    }
    return (int) ($_SESSION['user']['id'] ?? $_SESSION['user_id'] ?? 0);
  }

  private static function getCurrentUserName(): string {
    if (session_status() === PHP_SESSION_NONE) {
      @session_start();
    }
    return trim((string) ($_SESSION['user']['fullname'] ?? $_SESSION['user']['name'] ?? $_SESSION['user_name'] ?? ''));
  }

  public function helpful() {
    while (ob_get_level() > 0) {
      ob_end_clean();
    }
    header('Content-Type: application/json; charset=utf-8');

    $id       = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
    $voterKey = self::getVoterKey();
    $model    = new ReviewModel();

    $result = ['ok' => false];
    try {
      if (method_exists($model, 'markHelpfulOnce')) {
        $res = $model->markHelpfulOnce($id, $voterKey);
        if (is_array($res)) {
          $result = $res;
        }
      }
    } catch (\Throwable $e) {
      $result = ['ok' => false];
    }

    if (empty($result['ok'])) {
      http_response_code(400);
      echo json_encode(['ok' => false]);
      exit;
    }

    echo json_encode($result);
    exit;
  }

  private static function getVoterKey(): string {
    $uid = self::getCurrentUserId();
    if ($uid > 0) {
      return 'user_' . $uid;
    }
    if (empty($_SESSION['rv_voter_token'])) {
      $_SESSION['rv_voter_token'] = bin2hex(random_bytes(16));
    }
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    return 'guest_' . hash('sha256', $_SESSION['rv_voter_token'] . '|' . $ip);
  }

  public function index() {
    $currentUserId   = self::getCurrentUserId();
    $isLoggedIn      = $currentUserId > 0;
    $currentUserName = self::getCurrentUserName();

    $reviewModel = new ReviewModel();
    $errorMsg    = '';
    $successMsg  = isset($_GET['submitted']) && $_GET['submitted'] === '1'
      ? 'Đánh giá của bạn đã được lưu và cập nhật điểm sao lên hệ thống!'
      : '';

    $allowedCategories = ['all'];
    if ($isLoggedIn) {
      $allowedCategories[] = 'mine';
    }

    $formOld = [
      'author_name' => $currentUserName,
      'tour_name'   => '',
      'category'    => $isLoggedIn ? 'mine' : 'all',
      'rating'      => 5,
      'comment'     => '',
    ];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      $authorName = trim((string) ($_POST['author_name'] ?? ''));
      $tourName   = trim((string) ($_POST['tour_name'] ?? ''));
      $category   = 'all';
      $rating     = (int) ($_POST['rating'] ?? 5);
      $comment    = trim((string) ($_POST['comment'] ?? ''));

      $rating = max(1, min(5, $rating));

      $formOld = [
        'author_name' => $authorName,
        'tour_name'   => $tourName,
        'category'    => $isLoggedIn ? 'mine' : 'all',
        'rating'      => $rating,
        'comment'     => $comment,
      ];

      if ($authorName === '' || $comment === '') {
        $errorMsg = 'Vui lòng nhập đầy đủ họ tên và nội dung đánh giá.';
      } else {
        $saved = false;
        try {
          if (method_exists($reviewModel, 'createReview')) {
            $payload = [
              'user_id'     => $isLoggedIn ? $currentUserId : null,
              'author_name' => $authorName,
              'tour_name'   => $tourName !== '' ? $tourName : 'Tour du lịch',
              'category'    => 'Tất cả',
              'rating'      => $rating,
              'title'       => $tourName !== '' ? $tourName : 'Đánh giá tour',
              'comment'     => $comment,
              'images'      => 'halong.jpg',
            ];
            $saved = (bool) $reviewModel->createReview($payload);
          }
        } catch (\Throwable $e) {
          $saved = false;
        }

        if ($saved) {
          $redirectCat = $isLoggedIn ? 'mine' : 'all';
          $redirectUrl = 'index.php?controller=Review&action=index&category=' . $redirectCat . '&submitted=1#rvMainContent';
          if (!headers_sent()) {
            header('Location: ' . $redirectUrl);
            exit;
          }
          echo '<script>window.location.replace(' . json_encode($redirectUrl) . ');</script>';
          exit;
        }
        $errorMsg = 'Không thể lưu đánh giá vào cơ sở dữ liệu, vui lòng thử lại.';
      }
    }

    $curCategory = trim((string) ($_GET['category'] ?? 'all'));
    if (!in_array($curCategory, $allowedCategories, true)) {
      $curCategory = 'all';
    }

    $rawStar    = $_GET['star'] ?? 'all';
    $starFilter = ($rawStar !== 'all' && is_numeric($rawStar))
      ? max(1, min(5, (int) $rawStar))
      : null;

    $curSort = trim((string) ($_GET['sort'] ?? 'newest'));
    if (!in_array($curSort, ['newest', 'helpful', 'highest_star', 'lowest_star'], true)) {
      $curSort = 'newest';
    }

    $perPage      = 3;
    $curPage      = max(1, (int) ($_GET['page'] ?? 1));
    $stats        = ['avg_rating' => 5.0, 'total_reviews' => 0, 'breakdown' => [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0]];
    $rawReviews   = [];
    $rawTopTours  = [];

    try {
      if (method_exists($reviewModel, 'getRatingStats')) {
        $st = $reviewModel->getRatingStats();
        if (is_array($st) && !empty($st)) {
          $stats = array_merge($stats, $st);
        }
      }
      if (method_exists($reviewModel, 'getFilteredReviews')) {
        $list = $reviewModel->getFilteredReviews('all', $starFilter, $curSort, 500, 0);
        if (is_array($list)) {
          $rawReviews = $list;
        }
      }
      if (method_exists($reviewModel, 'getTopRatedTours')) {
        $top = $reviewModel->getTopRatedTours(3);
        if (is_array($top)) {
          $rawTopTours = $top;
        }
      }
    } catch (\Throwable $e) {
      $rawReviews = [];
      $rawTopTours = [];
    }

    if ($curCategory === 'mine' && $isLoggedIn) {
      $rawReviews = array_values(array_filter($rawReviews, static function (array $r) use ($currentUserId, $currentUserName): bool {
        if (isset($r['user_id']) && (int) $r['user_id'] > 0) {
          return (int) $r['user_id'] === $currentUserId;
        }
        $author = trim((string) ($r['author_name'] ?? ''));
        return $currentUserName !== '' && strcasecmp($author, $currentUserName) === 0;
      }));
    }

    $totalMatched = count($rawReviews);
    $totalPages   = max(1, (int) ceil($totalMatched / $perPage));
    $curPage      = min($curPage, $totalPages);
    $offset       = ($curPage - 1) * $perPage;
    $pagedRaw     = array_slice($rawReviews, $offset, $perPage);

    $voterKey = self::getVoterKey();
    $reviews  = array_map(
      static fn(array $r) => self::prepareReview($r, $reviewModel, $voterKey),
      $pagedRaw
    );

    $topTours = [];
    foreach ($rawTopTours as $t) {
      if (!is_array($t)) continue;
      $firstImg = '';
      if (!empty($t['sample_images'])) {
        $parts = explode(',', (string) $t['sample_images']);
        $firstImg = self::resolveImagePath($parts[0] ?? '');
      }
      if ($firstImg === '') {
        $firstImg = 'public/images/tours/halong.jpg';
      }
      $topTours[] = [
        'tour_name'       => (string) ($t['tour_name'] ?? ''),
        'avg_rating'      => round((float) ($t['avg_rating'] ?? 5.0), 1),
        'review_count'    => (int) ($t['review_count'] ?? 0),
        'count_formatted' => self::formatCompactCount((int) ($t['review_count'] ?? 0)),
        'image_url'       => $firstImg,
      ];
    }

    require_once __DIR__ . '/../view/home/reviews.php';
  }
}
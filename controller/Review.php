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
    $row['has_voted']      = ($model !== null && isset($row['id']))
      ? $model->hasVotedHelpful((int) $row['id'], $voterKey)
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

  public function helpful() {
    while (ob_get_level() > 0) {
      ob_end_clean();
    }
    header('Content-Type: application/json; charset=utf-8');

    $id       = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
    $voterKey = self::getVoterKey();
    $model    = new ReviewModel();
    $result   = $model->markHelpfulOnce($id, $voterKey);

    if (!$result['ok']) {
      http_response_code(400);
      echo json_encode(['ok' => false]);
      exit;
    }

    echo json_encode($result);
    exit;
  }

  private static function getVoterKey(): string {
    if (session_status() === PHP_SESSION_NONE) {
      @session_start();
    }
    if (!empty($_SESSION['user_id'])) {
      return 'user_' . (int) $_SESSION['user_id'];
    }
    if (empty($_SESSION['rv_voter_token'])) {
      $_SESSION['rv_voter_token'] = bin2hex(random_bytes(16));
    }
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    return 'guest_' . hash('sha256', $_SESSION['rv_voter_token'] . '|' . $ip);
  }

  public function index() {
    $reviewModel = new ReviewModel();
    $errorMsg    = '';
    $successMsg  = isset($_GET['submitted']) && $_GET['submitted'] === '1'
      ? 'Đánh giá của bạn đã được lưu và cập nhật điểm sao lên hệ thống!'
      : '';

    $allowedCategories = [
      'Tour trong nước',
      'Tour nước ngoài',
      'Kinh nghiệm du lịch',
      'Ưu đãi',
    ];

    $formOld = [
      'author_name' => '',
      'tour_name'   => '',
      'category'    => 'Tour trong nước',
      'rating'      => 5,
      'comment'     => '',
    ];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      $authorName = trim($_POST['author_name'] ?? '');
      $tourName   = trim($_POST['tour_name'] ?? '');
      $category   = trim($_POST['category'] ?? 'Tour trong nước');
      $rating     = (int) ($_POST['rating'] ?? 5);
      $comment    = trim($_POST['comment'] ?? '');

      if (!in_array($category, $allowedCategories, true)) {
        $category = 'Tour trong nước';
      }
      $rating = max(1, min(5, $rating));

      $formOld = [
        'author_name' => $authorName,
        'tour_name'   => $tourName,
        'category'    => $category,
        'rating'      => $rating,
        'comment'     => $comment,
      ];

      if ($authorName === '' || $comment === '') {
        $errorMsg = 'Vui lòng nhập đầy đủ họ tên và nội dung đánh giá.';
      } else {
        $saved = $reviewModel->createReview([
          'author_name' => $authorName,
          'tour_name'   => $tourName !== '' ? $tourName : $category,
          'category'    => $category,
          'rating'      => $rating,
          'title'       => $tourName !== '' ? $tourName : $category,
          'comment'     => $comment,
          'images'      => 'halong.jpg',
        ]);

        if ($saved) {
          header('Location: index.php?controller=Review&action=index&submitted=1#rvMainContent');
          exit;
        }
        $errorMsg = 'Không thể lưu đánh giá vào cơ sở dữ liệu, vui lòng thử lại.';
      }
    }

    $curCategory = trim($_GET['category'] ?? 'all');
    if ($curCategory !== 'all' && !in_array($curCategory, $allowedCategories, true)) {
      $curCategory = 'all';
    }

    $rawStar    = $_GET['star'] ?? 'all';
    $starFilter = ($rawStar !== 'all' && is_numeric($rawStar))
      ? max(1, min(5, (int) $rawStar))
      : null;

    $curSort = trim($_GET['sort'] ?? 'newest');
    if (!in_array($curSort, ['newest', 'helpful', 'highest_star', 'lowest_star'], true)) {
      $curSort = 'newest';
    }

    $perPage      = 3;
    $curPage      = max(1, (int) ($_GET['page'] ?? 1));
    $stats        = $reviewModel->getRatingStats();
    $totalMatched = $reviewModel->countFilteredReviews($curCategory, $starFilter);
    $totalPages   = max(1, (int) ceil($totalMatched / $perPage));
    $curPage      = min($curPage, $totalPages);
    $offset       = ($curPage - 1) * $perPage;

    $rawReviews = $reviewModel->getFilteredReviews($curCategory, $starFilter, $curSort, $perPage, $offset);
    $voterKey = self::getVoterKey();
    $reviews  = array_map(
      static fn(array $r) => self::prepareReview($r, $reviewModel, $voterKey),
      $rawReviews
    );

    $rawTopTours = $reviewModel->getTopRatedTours(3);
    $topTours    = [];
    foreach ($rawTopTours as $t) {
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
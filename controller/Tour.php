<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../model/TourModel.php';
require_once __DIR__ . '/../model/FavoriteModel.php';

class Tour {
  public function detail() {
    global $conn, $pdo;

    if (session_status() === PHP_SESSION_NONE) {
      session_start();
    }

    $tourId = (int) ($_GET['id'] ?? $_GET['tour_id'] ?? 0);
    if ($tourId <= 0) {
      if (!headers_sent()) {
        header('Location: index.php?controller=Explore&action=index');
        exit;
      }
      echo '<script>window.location.replace("index.php?controller=Explore&action=index");</script>';
      exit;
    }

    $tourModel = new TourModel();
    $tour = null;

    if (method_exists($tourModel, 'getTourById')) {
      $tour = $tourModel->getTourById($tourId);
    } elseif (method_exists($tourModel, 'getById')) {
      $tour = $tourModel->getById($tourId);
    }

    if (!is_array($tour) || empty($tour)) {
      if (is_file(__DIR__ . '/../config/db.php')) {
        require_once __DIR__ . '/../config/db.php';
      }
      $db = null;
      foreach ([$conn ?? null, $pdo ?? null, $tourModel->conn ?? null, $tourModel->db ?? null] as $c) {
        if ($c instanceof mysqli || $c instanceof PDO) {
          $db = $c;
          break;
        }
      }
      if ($db instanceof mysqli) {
        $st = $db->prepare("SELECT * FROM tours WHERE id = ? LIMIT 1");
        if ($st) {
          $st->bind_param("i", $tourId);
          $st->execute();
          $tour = $st->get_result()->fetch_assoc() ?: null;
          $st->close();
        }
      } elseif ($db instanceof PDO) {
        $st = $db->prepare("SELECT * FROM tours WHERE id = :id LIMIT 1");
        $st->execute([':id' => $tourId]);
        $tour = $st->fetch(PDO::FETCH_ASSOC) ?: null;
      }
    }

    if (!is_array($tour) || empty($tour)) {
      $tour = [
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
        'description'        => 'Khám phá Đà Nẵng – thành phố đáng sống với bãi biển tuyệt đẹp, cùng hành trình tham quan Hội An cổ kính và trải nghiệm Bà Nà Hills – thiên đường giải trí giữa mây trời.',
      ];
    }

    $userId = (int) ($_SESSION['user']['id'] ?? $_SESSION['user_id'] ?? 0);
    $favoriteModel = new FavoriteModel();
    $userFavoriteIds = [];

    if ($userId > 0) {
      try {
        if (method_exists($favoriteModel, 'getFavoriteTourIdsByUser')) {
          $ids = $favoriteModel->getFavoriteTourIdsByUser($userId);
          if (is_array($ids)) {
            $userFavoriteIds = array_map('intval', $ids);
          }
        } elseif (method_exists($favoriteModel, 'getUserFavoriteIds')) {
          $ids = $favoriteModel->getUserFavoriteIds($userId);
          if (is_array($ids)) {
            $userFavoriteIds = array_map('intval', $ids);
          }
        } elseif (method_exists($favoriteModel, 'getByUser')) {
          $rows = $favoriteModel->getByUser($userId);
          if (is_array($rows)) {
            foreach ($rows as $r) {
              $tid = (int) (is_array($r) ? ($r['tour_id'] ?? $r['id'] ?? 0) : $r);
              if ($tid > 0) $userFavoriteIds[] = $tid;
            }
          }
        }
      } catch (\Throwable $e) {
        $userFavoriteIds = [];
      }
    }

    $isFavorite = $tourId > 0 && in_array($tourId, $userFavoriteIds, true);

    // Đường dẫn chuyển sang trang thanh toán theo id tour
    $checkoutUrl = 'index.php?controller=Booking&action=checkout&tour_id=' . $tourId;

    require_once __DIR__ . '/../view/home/tour-detail.php';
  }

  public function toggleFavorite() {
    if (ob_get_level() === 0) {
      ob_start();
    }
    if (session_status() === PHP_SESSION_NONE) {
      session_start();
    }

    $userId = (int) ($_SESSION['user']['id'] ?? $_SESSION['user_id'] ?? 0);
    $defaultHome = 'index.php?controller=Home&action=index';
    $returnUrl = $_POST['return_url'] ?? $_GET['return_url'] ?? $defaultHome;

    if (!is_string($returnUrl) || $returnUrl === '' || preg_match('#^(https?:)?//#i', $returnUrl)) {
      $returnUrl = $defaultHome;
    }

    if ($userId <= 0) {
      $loginUrl = 'index.php?controller=Auth&action=login';
      if (!headers_sent()) {
        if (ob_get_level() > 0) {
          ob_end_clean();
        }
        header('Location: ' . $loginUrl);
        exit;
      }
      if (ob_get_level() > 0) {
        ob_end_clean();
      }
      echo '<script>window.location.replace(' . json_encode($loginUrl, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . ');</script>';
      exit;
    }

    $tourId = (int) ($_POST['tour_id'] ?? $_GET['tour_id'] ?? 0);
    if ($tourId > 0) {
      require_once __DIR__ . '/../model/FavoriteModel.php';
      $favoriteModel = new FavoriteModel();
      $favoriteModel->toggleFavorite($userId, $tourId);
    }

    if (!headers_sent()) {
      if (ob_get_level() > 0) {
        ob_end_clean();
      }
      header('Location: ' . $returnUrl);
      exit;
    }

    if (ob_get_level() > 0) {
      ob_end_clean();
    }
    echo '<script>window.location.replace(' . json_encode($returnUrl, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . ');</script>';
    exit;
  }
}
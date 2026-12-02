<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../model/TourModel.php';
require_once __DIR__ . '/../model/FavoriteModel.php';

class Schedule {
  public function index() {
    if (session_status() === PHP_SESSION_NONE) {
      session_start();
    }

    $filters = [
      'duration' => $_GET['duration'] ?? 'all',
      'price'    => $_GET['price'] ?? 'all',
      'type'     => $_GET['type'] ?? '',
    ];
    $viewAll = (($_GET['view'] ?? '') === 'all');

    $tourModel = new TourModel();
    $allMatching = $tourModel->getFilteredSchedules($filters, 0);

    if (empty($allMatching)) {
      $allMatching = $tourModel->getFeaturedTours(6);
    }

    $userId = (int) ($_SESSION['user']['id'] ?? $_SESSION['user_id'] ?? 0);
    $isLoggedIn = $userId > 0;
    $userFavoriteIds = [];
    $favoriteSchedules = [];

    if ($viewAll) {
      $featuredSchedules = $allMatching;
    } elseif (!$isLoggedIn) {
      // Chưa đăng nhập: hiện 6 lịch trình, bù thêm nếu thiếu, không lấy mục yêu thích
      $featuredSchedules = array_slice($allMatching, 0, 6);
      if (count($featuredSchedules) < 6) {
        $usedIds = array_column($featuredSchedules, 'id');
        foreach ($tourModel->getRandomTours(12) as $extraTour) {
          if (!in_array($extraTour['id'], $usedIds, true)) {
            $featuredSchedules[] = $extraTour;
            $usedIds[] = $extraTour['id'];
          }
          if (count($featuredSchedules) === 6) break;
        }
      }
    } else {
      // Đã đăng nhập: hiện 3 lịch trình + mục lịch trình được yêu thích của user
      $featuredSchedules = array_slice($allMatching, 0, 3);

      $favoriteModel = new FavoriteModel();
      $rawFavIds = (array) $favoriteModel->getFavoriteTourIdsByUser($userId);
      $userFavoriteIds = array_values(array_unique(array_filter(
        array_map('intval', $rawFavIds),
        fn($id) => $id > 0
      )));

      if (!empty($userFavoriteIds)) {
        $tourMap = [];
        foreach (array_merge($allMatching, $tourModel->getFeaturedTours(50), $tourModel->getRandomTours(50)) as $t) {
          if (is_array($t) && !empty($t['id'])) {
            $tourMap[(int) $t['id']] = $t;
          }
        }

        if (method_exists($tourModel, 'getAllTours')) {
          foreach ((array) $tourModel->getAllTours() as $t) {
            if (is_array($t) && !empty($t['id']) && !isset($tourMap[(int) $t['id']])) {
              $tourMap[(int) $t['id']] = $t;
            }
          }
        } elseif (method_exists($tourModel, 'getTourById')) {
          foreach ($userFavoriteIds as $fid) {
            if (!isset($tourMap[$fid])) {
              $one = $tourModel->getTourById($fid);
              if (is_array($one) && !empty($one)) {
                $tourMap[$fid] = $one;
              }
            }
          }
        }

        foreach ($userFavoriteIds as $fid) {
          if (isset($tourMap[$fid])) {
            $favoriteSchedules[] = $tourMap[$fid];
          }
        }
      }
    }

    $viewFile = __DIR__ . '/../view/schedule/index.php';
    if (!file_exists($viewFile)) {
      $viewFile = __DIR__ . '/../view/home/schedule.php';
    }
    require_once $viewFile;
  }

  public function recomment() {
    require_once __DIR__ . '/../view/home/recomment.php';
  }
}
?>
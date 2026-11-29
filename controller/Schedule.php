<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../model/TourModel.php';

class Schedule {
  public function index() {
    $filters = [
      'duration' => $_GET['duration'] ?? 'all',
      'price'    => $_GET['price'] ?? 'all',
      'type'     => $_GET['type'] ?? '',
    ];
    $viewAll = (($_GET['view'] ?? '') === 'all');

    $tourModel = new TourModel();
    $allMatching = $tourModel->getFilteredSchedules($filters, 0);

    // Nếu không có kết quả khớp bộ lọc thì lấy mẫu từ danh sách nổi bật/ngẫu nhiên để trang không bị trống
    if (empty($allMatching)) {
      $allMatching = $tourModel->getFeaturedTours(6);
    }

    if ($viewAll) {
      $featuredSchedules = $allMatching;
      $favoriteSchedules = [];
    } else {
      $featuredSchedules = array_slice($allMatching, 0, 3);
      $favoriteSchedules = array_slice($allMatching, 3, 3);

      // Nếu bảng tours ít hơn 6 dòng thì bù thêm từ getRandomTours cho đủ 3 thẻ mỗi mục
      if (count($favoriteSchedules) < 3) {
        $usedIds = array_column(array_merge($featuredSchedules, $favoriteSchedules), 'id');
        foreach ($tourModel->getRandomTours(6) as $extraTour) {
          if (!in_array($extraTour['id'], $usedIds, true)) {
            $favoriteSchedules[] = $extraTour;
            $usedIds[] = $extraTour['id'];
          }
          if (count($favoriteSchedules) === 3) break;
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
    require_once "view/home/recomment.php";
  }
}
?>
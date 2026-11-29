<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../model/TourModel.php';

class Tour {
  public function detail() {
    $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
    if ($id <= 0) {
      header("Location: index.php?controller=Schedule&action=recomment");
      exit;
    }

    $tourModel = new TourModel();
    if (method_exists($tourModel, 'getTourById')) {
      $tour = $tourModel->getTourById($id);
    } elseif (method_exists($tourModel, 'getById')) {
      $tour = $tourModel->getById($id);
    } else {
      $allTours = $tourModel->getFilteredSchedules([], 0);
      $tour = null;
      foreach ($allTours as $item) {
        if ((int) ($item['id'] ?? 0) === $id) {
          $tour = $item;
          break;
        }
      }
    }

    if (!$tour) {
      echo "Không tìm thấy tour có ID: " . $id;
      return;
    }

    $viewFile = __DIR__ . '/../view/home/tour-detail.php';
    if (file_exists($viewFile)) {
      require_once $viewFile;
    } else {
      echo "<h1>" . htmlspecialchars((string) ($tour['title'] ?? 'Chi tiết tour')) . "</h1>";
      echo "<p>Thời gian: " . htmlspecialchars((string) ($tour['duration'] ?? '')) . "</p>";
      echo "<p>Khởi hành: " . htmlspecialchars((string) ($tour['departure_location'] ?? '')) . "</p>";
      echo "<p>Giá: " . number_format((float) ($tour['price'] ?? 0), 0, ',', '.') . "đ</p>";
    }
  }
}
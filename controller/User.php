<?php
require_once 'model/UserModel.php';
require_once 'model/FavoriteModel.php';

class User {
  public function index() {
    global $conn, $pdo;

    if (session_status() === PHP_SESSION_NONE) {
      session_start();
    }

    $userId = (int) (
      $_SESSION['user']['id']
      ?? $_SESSION['user_id']
      ?? 3
    );

    if ($userId <= 0) {
      if (!headers_sent()) {
        header('Location: index.php?controller=Auth&action=login');
        exit;
      }
      echo '<script>window.location.href = "index.php?controller=Auth&action=login";</script>';
      return;
    }

    $userModel = new UserModel();
    $favoriteModel = new FavoriteModel();
    $successMsg = '';
    $errorMsg = '';

    // Xử lý lưu chỉnh sửa thông tin cá nhân
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'update_profile') {
      $fullname = trim((string) ($_POST['fullname'] ?? ''));
      $phone    = trim((string) ($_POST['phone'] ?? ''));
      $province = trim((string) ($_POST['province'] ?? ''));
      $district = trim((string) ($_POST['district'] ?? ''));
      $birthday = trim((string) ($_POST['birthday'] ?? '0000-00-00'));

      if ($fullname === '') {
        $errorMsg = 'Họ và tên không được để trống.';
      } else {
        if ($birthday === '') {
          $birthday = '0000-00-00';
        }
        $ok = $userModel->updateUserProfile($userId, $fullname, $phone, $province, $district, $birthday);
        if ($ok) {
          $_SESSION['user']['fullname'] = $fullname;
          $_SESSION['user']['phone']    = $phone;
          $_SESSION['user']['province'] = $province;
          $_SESSION['user']['district'] = $district;
          $_SESSION['user']['birthday'] = $birthday;
          $successMsg = 'Cập nhật thông tin cá nhân thành công!';
        } else {
          $errorMsg = 'Không thể cập nhật thông tin, vui lòng thử lại.';
        }
      }
    }

    // Lấy dữ liệu mới nhất từ database
    $user = $userModel->getUserById($userId);
    if (!is_array($user) || empty($user)) {
      $user = is_array($_SESSION['user'] ?? null) ? $_SESSION['user'] : [];
      $user['id'] = $user['id'] ?? $userId;
      $user['fullname'] = $user['fullname'] ?? ($_SESSION['user_name'] ?? 'Người dùng');
      $user['email'] = $user['email'] ?? '';
    }

    $favoriteTourIds = $favoriteModel->getFavoriteTourIdsByUser($userId);
    $favCount = count($favoriteTourIds);
    $favoriteToursList = [];

    if ($favCount > 0) {
      if (is_file('config/db.php')) {
        require_once 'config/db.php';
      }

      $db = null;
      foreach ([$conn ?? null, $pdo ?? null, $userModel->conn ?? null, $userModel->db ?? null] as $c) {
        if ($c instanceof mysqli || $c instanceof PDO) {
          $db = $c;
          break;
        }
      }

      $placeholders = implode(',', array_fill(0, $favCount, '?'));

      if ($db instanceof mysqli) {
        $types = str_repeat('i', $favCount);
        $sql = "SELECT * FROM tours WHERE id IN ($placeholders)";
        $st = $db->prepare($sql);
        if ($st) {
          $st->bind_param($types, ...$favoriteTourIds);
          $st->execute();
          $res = $st->get_result();
          while ($row = $res->fetch_assoc()) {
            $favoriteToursList[] = $row;
          }
          $st->close();
        }
      } elseif ($db instanceof PDO) {
        $sql = "SELECT * FROM tours WHERE id IN ($placeholders)";
        $st = $db->prepare($sql);
        $st->execute($favoriteTourIds);
        $favoriteToursList = $st->fetchAll(PDO::FETCH_ASSOC);
      }
    }

    $stats = [
      'bookings'  => 12,
      'favorites' => $favCount,
      'reviews'   => 5,
    ];

    require_once 'view/home/user.php';
  }
}
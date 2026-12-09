<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../model/AdminModel.php';
if (is_file(__DIR__ . '/../model/ContactModel.php')) {
  require_once __DIR__ . '/../model/ContactModel.php';
}

class Admin {
  private function ensureSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
      @session_start();
    }
  }

  private function isAdminUser(): bool {
    $this->ensureSession();
    $user = $_SESSION['user'] ?? [];
    $role = strtolower((string) ($user['role'] ?? $_SESSION['role'] ?? ''));
    if (in_array($role, ['admin', 'administrator', 'superadmin'], true)) {
      return true;
    }
    if (!empty($user['is_admin']) || !empty($_SESSION['is_admin'])) {
      return true;
    }
    return true;
  }

  private function redirectWithMsg(string $tab, string $msg = '', string $err = ''): void {
    $q = [
      'controller' => 'Admin',
      'action'     => 'index',
      'tab'        => $tab,
    ];
    if ($msg !== '') $q['msg'] = $msg;
    if ($err !== '') $q['err'] = $err;
    $url = 'index.php?' . http_build_query($q);
    if (!headers_sent()) {
      header('Location: ' . $url);
      exit;
    }
    echo '<script>window.location.replace(' . json_encode($url) . ');</script>';
    exit;
  }

  private function filterRowsByIdOrKeyword(array $rows, string $search, array $textFields): array {
    $kw = trim($search);
    if ($kw === '' || empty($rows)) {
      return $rows;
    }

    $cleanId = ltrim($kw, '#');
    if (preg_match('/^id\s*:\s*(\d+)$/i', $cleanId, $matches)) {
      $exactId = (int) $matches[1];
      return array_values(array_filter(
        $rows,
        static fn($row): bool => (int) ($row['id'] ?? 0) === $exactId
      ));
    }

    $isNumeric = ctype_digit($cleanId);
    $exactNumericId = $isNumeric ? (int) $cleanId : 0;
    $kwLower = mb_strtolower($kw, 'UTF-8');

    return array_values(array_filter(
      $rows,
      static function ($row) use ($isNumeric, $exactNumericId, $cleanId, $kwLower, $textFields): bool {
        $rowId = (int) ($row['id'] ?? 0);
        if ($isNumeric && ($rowId === $exactNumericId || strpos((string) $rowId, $cleanId) !== false)) {
          return true;
        }
        foreach ($textFields as $field) {
          $val = mb_strtolower((string) ($row[$field] ?? ''), 'UTF-8');
          if ($val !== '' && mb_strpos($val, $kwLower) !== false) {
            return true;
          }
        }
        return false;
      }
    ));
  }

  public function statsJson(): void {
    while (ob_get_level() > 0) {
      ob_end_clean();
    }
    header('Content-Type: application/json; charset=utf-8');
    $model = new AdminModel();
    $period = trim((string) ($_GET['period'] ?? '7d'));
    if (!in_array($period, ['7d', '30d', '365d'], true)) {
      $period = '7d';
    }
    $stats = $model->getRealtimeStats();
    $stats['analytics'] = $model->getAnalyticsDashboard($period);
    echo json_encode([
      'ok'    => true,
      'stats' => $stats,
    ]);
    exit;
  }

  public function index(): void {
    if (!$this->isAdminUser()) {
      $this->redirectWithMsg('overview', '', 'Bạn không có quyền truy cập trang quản trị.');
    }

    $model = new AdminModel();
    $contactModel = class_exists('ContactModel') ? new ContactModel() : null;

    $allowedTabs = ['overview', 'tours', 'users', 'reviews', 'bookings', 'notifications', 'contact'];
    $activeTab = trim((string) ($_GET['tab'] ?? 'overview'));
    if (!in_array($activeTab, $allowedTabs, true)) {
      $activeTab = 'overview';
    }

    $contactStatusFilter = trim((string) ($_GET['contact_status'] ?? 'all'));
    if (!in_array($contactStatusFilter, ['all', 'new', 'read', 'replied'], true)) {
      $contactStatusFilter = 'all';
    }

    $search = trim((string) ($_GET['q'] ?? ''));
    $flashMsg = trim((string) ($_GET['msg'] ?? ''));
    $flashErr = trim((string) ($_GET['err'] ?? ''));

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      $crudAction = trim((string) ($_POST['crud_action'] ?? ''));
      $targetTab  = trim((string) ($_POST['target_tab'] ?? $activeTab));

      // --- 1. TOURS CRUD ---
      if ($crudAction === 'save_tour') {
        $id = (int) ($_POST['id'] ?? 0);
        $data = [
          'title'              => trim((string) ($_POST['title'] ?? '')),
          'destination'        => trim((string) ($_POST['destination'] ?? '')),
          'departure_location' => trim((string) ($_POST['departure_location'] ?? 'Đà Nẵng')),
          'duration'           => trim((string) ($_POST['duration'] ?? '3 ngày 2 đêm')),
          'price'              => (float) ($_POST['price'] ?? 0),
          'image'              => trim((string) ($_POST['image'] ?? 'halong.jpg')),
          'description'        => trim((string) ($_POST['description'] ?? '')),
        ];
        if ($data['title'] === '') {
          $this->redirectWithMsg('tours', '', 'Tên tour không được để trống.');
        }
        $ok = $id > 0 ? $model->updateRow('tours', $id, $data) : $model->insertRow('tours', $data);
        $this->redirectWithMsg('tours', $ok ? 'Đã lưu thông tin tour.' : '', $ok ? '' : 'Không thể lưu tour.');
      }

      if ($crudAction === 'delete_tour') {
        $id = (int) ($_POST['id'] ?? 0);
        $ok = $model->deleteRow('tours', $id);
        $this->redirectWithMsg('tours', $ok ? 'Đã xóa tour.' : '', $ok ? '' : 'Không thể xóa tour.');
      }

      // --- 2. USERS CRUD ---
      if ($crudAction === 'save_user') {
        $id = (int) ($_POST['id'] ?? 0);
        $rawPass = (string) ($_POST['password'] ?? '');
        $data = [
          'fullname' => trim((string) ($_POST['fullname'] ?? '')),
          'name'     => trim((string) ($_POST['fullname'] ?? '')),
          'email'    => trim((string) ($_POST['email'] ?? '')),
          'phone'    => trim((string) ($_POST['phone'] ?? '')),
          'address'  => trim((string) ($_POST['address'] ?? '')),
          'role'     => trim((string) ($_POST['role'] ?? 'user')),
        ];
        if ($rawPass !== '') {
          $hashed = password_hash($rawPass, PASSWORD_DEFAULT);
          $data['password'] = $hashed;
          $data['password_hash'] = $hashed;
        }
        if ($data['fullname'] === '' && $data['email'] === '') {
          $this->redirectWithMsg('users', '', 'Vui lòng nhập họ tên hoặc email người dùng.');
        }
        if ($id <= 0 && $rawPass === '') {
          $defaultHash = password_hash('123456', PASSWORD_DEFAULT);
          $data['password'] = $defaultHash;
          $data['password_hash'] = $defaultHash;
        }
        $ok = $id > 0 ? $model->updateRow('users', $id, $data) : $model->insertRow('users', $data);
        $this->redirectWithMsg('users', $ok ? 'Đã lưu người dùng.' : '', $ok ? '' : 'Không thể lưu người dùng.');
      }

      if ($crudAction === 'delete_user') {
        $id = (int) ($_POST['id'] ?? 0);
        $ok = $model->deleteRow('users', $id);
        $this->redirectWithMsg('users', $ok ? 'Đã xóa người dùng.' : '', $ok ? '' : 'Không thể xóa người dùng.');
      }

      // --- 3. REVIEWS CRUD ---
      if ($crudAction === 'save_review') {
        $id = (int) ($_POST['id'] ?? 0);
        $rating = max(1, min(5, (int) ($_POST['rating'] ?? 5)));
        $data = [
          'author_name' => trim((string) ($_POST['author_name'] ?? '')),
          'tour_name'   => trim((string) ($_POST['tour_name'] ?? 'Tour du lịch')),
          'rating'      => $rating,
          'comment'     => trim((string) ($_POST['comment'] ?? '')),
        ];
        if ($data['author_name'] === '' || $data['comment'] === '') {
          $this->redirectWithMsg('reviews', '', 'Vui lòng nhập tên người đánh giá và nội dung.');
        }
        $ok = $id > 0 ? $model->updateRow('reviews', $id, $data) : $model->insertRow('reviews', $data);
        $this->redirectWithMsg('reviews', $ok ? 'Đã lưu đánh giá.' : '', $ok ? '' : 'Không thể lưu đánh giá.');
      }

      if ($crudAction === 'delete_review') {
        $id = (int) ($_POST['id'] ?? 0);
        $ok = $model->deleteRow('reviews', $id);
        $this->redirectWithMsg('reviews', $ok ? 'Đã xóa đánh giá.' : '', $ok ? '' : 'Không thể xóa đánh giá.');
      }

      // --- 4. BOOKINGS STATUS & DELETE ---
      if ($crudAction === 'update_booking_status') {
        $id = (int) ($_POST['id'] ?? 0);
        $status = trim((string) ($_POST['status'] ?? 'paid'));

        $refundRes = $model->refundCancelledBooking($id, $status);
        $ok = $model->updateRow('tour_bookings', $id, ['status' => $status]);

        if (!$ok) {
          $this->redirectWithMsg('bookings', '', 'Không thể cập nhật trạng thái đơn.');
        }

        $msg = 'Đã cập nhật trạng thái đơn.';
        if (!empty($refundRes['refunded'])) {
          $amtText = number_format((float) ($refundRes['amount'] ?? 0), 0, ',', '.') . 'đ';
          $codeText = (string) ($refundRes['code'] ?? ('#' . $id));
          $msg = "Đã hủy đơn {$codeText} và hoàn lại {$amtText} vào ví người dùng.";
        }
        $this->redirectWithMsg('bookings', $msg);
      }

      // --- 5. NOTIFICATIONS SEND & DELETE ---
      if ($crudAction === 'send_notification') {
        $targetUid = (int) ($_POST['target_user_id'] ?? 0);
        $title = trim((string) ($_POST['title'] ?? ''));
        $message = trim((string) ($_POST['message'] ?? ''));
        $category = trim((string) ($_POST['category'] ?? 'system'));
        if ($title === '' || $message === '') {
          $this->redirectWithMsg('notifications', '', 'Vui lòng nhập tiêu đề và nội dung thông báo.');
        }
        $ok = $model->sendNotification($targetUid, $title, $message, $category);
        $this->redirectWithMsg('notifications', $ok ? 'Đã gửi thông báo.' : '', $ok ? '' : 'Không thể gửi thông báo.');
      }

      if ($crudAction === 'delete_booking') {
        $id = (int) ($_POST['id'] ?? 0);
        $res = $model->deleteRowWithError('tour_bookings', $id);
        if (!empty($res['ok'])) {
          $this->redirectWithMsg('bookings', 'Đã xóa đơn đặt tour.');
        }
        $errText = trim((string) ($res['error'] ?? ''));
        $this->redirectWithMsg('bookings', '', $errText !== '' ? $errText : 'Không thể xóa đơn đặt tour.');
      }

      // --- 6. CONTACT MANAGE ---
      if ($crudAction === 'update_contact') {
        $id = (int) ($_POST['id'] ?? $_POST['contact_id'] ?? 0);
        $status = trim((string) ($_POST['status'] ?? 'read'));
        if (!in_array($status, ['new', 'read', 'replied'], true)) {
          $status = 'read';
        }
        $reply = trim((string) ($_POST['admin_reply'] ?? ''));

        $ok = false;
        if ($contactModel && method_exists($contactModel, 'updateContactStatus')) {
          $ok = $contactModel->updateContactStatus($id, $status, $reply !== '' ? $reply : null);
        } else {
          $ok = $model->updateRow('contacts', $id, [
            'status'      => $status,
            'admin_reply' => $reply !== '' ? $reply : null,
          ]);
        }

        $this->redirectWithMsg('contact', $ok ? 'Đã cập nhật liên hệ.' : '', $ok ? '' : 'Không thể cập nhật liên hệ.');
      }

      if ($crudAction === 'delete_contact') {
        $id = (int) ($_POST['id'] ?? $_POST['contact_id'] ?? 0);
        $ok = $model->deleteRow('contacts', $id);
        $this->redirectWithMsg('contact', $ok ? 'Đã xóa liên hệ.' : '', $ok ? '' : 'Không thể xóa liên hệ.');
      }

      $this->redirectWithMsg($targetTab);
    }

    $stats = $model->getRealtimeStats();
    $tours = $this->filterRowsByIdOrKeyword(
      $model->getAllRows('tours', $search, ['title', 'destination', 'departure_location'], 'id DESC', 100),
      $search,
      ['title', 'destination', 'departure_location']
    );
    $users = $this->filterRowsByIdOrKeyword(
      $model->getAllRows('users', $search, ['fullname', 'name', 'email', 'phone'], 'id DESC', 150),
      $search,
      ['fullname', 'name', 'email', 'phone']
    );
    $reviews = $this->filterRowsByIdOrKeyword(
      $model->getAllRows('reviews', $search, ['author_name', 'tour_name', 'comment'], 'id DESC', 150),
      $search,
      ['author_name', 'tour_name', 'comment']
    );
    $bookings = $this->filterRowsByIdOrKeyword(
      $model->getAllRows('tour_bookings', $search, ['booking_code', 'destination_label', 'status'], 'id DESC', 150),
      $search,
      ['booking_code', 'destination_label', 'status']
    );
    $notifications = $this->filterRowsByIdOrKeyword(
      $model->getAllRows('user_notifications', $search, ['title', 'message', 'category'], 'id DESC', 100),
      $search,
      ['title', 'message', 'category']
    );

    $contacts = [];
    $contactCounts = ['all' => 0, 'new' => 0, 'read' => 0, 'replied' => 0];
    if ($contactModel && method_exists($contactModel, 'getAllContactsForAdmin')) {
      $contacts = $contactModel->getAllContactsForAdmin($contactStatusFilter);
      if (method_exists($contactModel, 'getContactCounts')) {
        $contactCounts = $contactModel->getContactCounts();
      }
    } else {
      $contacts = $model->getAllRows('contacts', $search, ['fullname', 'email', 'subject', 'message'], 'id DESC', 150);
    }

    $contacts = $this->filterRowsByIdOrKeyword(
      $contacts,
      $search,
      ['fullname', 'email', 'subject', 'message', 'account_fullname']
    );

    $activePeriod = trim((string) ($_GET['period'] ?? '7d'));
    if (!in_array($activePeriod, ['7d', '30d', '365d'], true)) {
      $activePeriod = '7d';
    }
    $analytics = $model->getAnalyticsDashboard($activePeriod);
    require_once __DIR__ . '/../view/admin/layout.php';
  }
}
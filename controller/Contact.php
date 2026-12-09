<?php
require_once __DIR__ . '/../model/ContactModel.php';

class Contact {
  public function index() {
    if (session_status() === PHP_SESSION_NONE) {
      @session_start();
    }

    $contactModel = new ContactModel();
    $loggedUser   = is_array($_SESSION['user'] ?? null) ? $_SESSION['user'] : [];
    $sessionUid   = (int) ($loggedUser['id'] ?? $_SESSION['user_id'] ?? 0);

    // Xác thực user_id có thật trong bảng users để không gắn nhầm tài khoản
    $verifiedUserId = null;
    $accountInfo    = [];
    if ($sessionUid > 0 && method_exists($contactModel, 'findUserById')) {
      $accountInfo = $contactModel->findUserById($sessionUid);
      if (!empty($accountInfo['id'])) {
        $verifiedUserId = (int) $accountInfo['id'];
      }
    }

    $submitted = !empty($_SESSION['contact_flash_success']);
    $errorMsg  = (string) ($_SESSION['contact_flash_error'] ?? '');
    $formData  = is_array($_SESSION['contact_flash_form'] ?? null)
      ? $_SESSION['contact_flash_form']
      : [
          'fullname' => (string) ($accountInfo['fullname'] ?? $loggedUser['fullname'] ?? ''),
          'email'    => (string) ($accountInfo['email'] ?? $loggedUser['email'] ?? ''),
          'subject'  => '',
          'message'  => '',
        ];

    unset(
      $_SESSION['contact_flash_success'],
      $_SESSION['contact_flash_error'],
      $_SESSION['contact_flash_form']
    );

    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
      $fullname = trim((string) ($_POST['fullname'] ?? ''));
      $email    = trim((string) ($_POST['email'] ?? ''));
      $subject  = trim((string) ($_POST['subject'] ?? ''));
      $message  = trim((string) ($_POST['message'] ?? ''));

      $formData = [
        'fullname' => $fullname,
        'email'    => $email,
        'subject'  => $subject,
        'message'  => $message,
      ];

      if ($fullname === '' || $email === '' || $message === '') {
        $_SESSION['contact_flash_error'] = 'Vui lòng điền đầy đủ Họ và tên, Email và Nội dung tin nhắn.';
        $_SESSION['contact_flash_form']  = $formData;
      } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['contact_flash_error'] = 'Địa chỉ email không hợp lệ.';
        $_SESSION['contact_flash_form']  = $formData;
      } else {
        $saved = $contactModel->createContact(
          $verifiedUserId,
          $fullname,
          $email,
          $subject !== '' ? $subject : 'Hỗ trợ chung',
          $message
        );

        if ($saved) {
          $_SESSION['contact_flash_success'] = 1;
        } else {
          $_SESSION['contact_flash_error'] = 'Không thể gửi tin nhắn lúc này, vui lòng thử lại.';
          $_SESSION['contact_flash_form']  = $formData;
        }
      }

      $redirectUrl = 'index.php?controller=Contact&action=index';
      if (!headers_sent()) {
        header('Location: ' . $redirectUrl);
        exit;
      }
      echo '<script>window.location.replace(' . json_encode($redirectUrl) . ');</script>';
      exit;
    }

    $viewCandidates = [
      __DIR__ . '/../view/home/contact.php',
      __DIR__ . '/../view/contact/index.php',
      __DIR__ . '/../view/Contact/index.php',
      'view/home/contact.php',
      'view/contact/index.php',
    ];

    foreach ($viewCandidates as $vPath) {
      if (is_file($vPath)) {
        require_once $vPath;
        return;
      }
    }

    http_response_code(500);
    echo 'Không tìm thấy file view liên hệ.';
  }
}
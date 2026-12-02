<?php
if (is_file(__DIR__ . '/master.php')) {
  require_once __DIR__ . '/master.php';
} elseif (is_file(__DIR__ . '/../config/db.php')) {
  require_once __DIR__ . '/../config/db.php';
}

if (!class_exists('NotificationBaseModel')) {
  if (class_exists('master')) {
    class NotificationBaseModel extends master {}
  } else {
    class NotificationBaseModel {
      public $conn = null;
      public $db = null;
      public $pdo = null;
    }
  }
}

class NotificationModel extends NotificationBaseModel {
  private function db() {
    global $conn, $pdo;
    if (is_file(__DIR__ . '/../config/db.php')) {
      require_once __DIR__ . '/../config/db.php';
    }
    foreach ([$this->conn ?? null, $this->db ?? null, $this->pdo ?? null, $conn ?? null, $pdo ?? null] as $c) {
      if ($c instanceof mysqli || $c instanceof PDO) {
        return $c;
      }
    }
    return null;
  }

  public function addNotification(
    int $userId,
    string $category,
    string $title,
    string $message,
    string $iconType = 'info',
    ?string $targetUrl = null
  ): bool {
    if ($userId <= 0 || trim($title) === '') {
      return false;
    }
    if (!in_array($category, ['booking', 'promo', 'system'], true)) {
      $category = 'system';
    }

    $db = $this->db();
    if ($db === null) {
      return false;
    }

    try {
      if ($db instanceof mysqli) {
        $st = $db->prepare("
          INSERT INTO user_notifications (user_id, category, icon_type, title, message, target_url, is_read, created_at)
          VALUES (?, ?, ?, ?, ?, ?, 0, NOW())
        ");
        if (!$st) return false;
        $st->bind_param("isssss", $userId, $category, $iconType, $title, $message, $targetUrl);
        $ok = $st->execute();
        $st->close();
        return (bool) $ok;
      }

      if ($db instanceof PDO) {
        $st = $db->prepare("
          INSERT INTO user_notifications (user_id, category, icon_type, title, message, target_url, is_read, created_at)
          VALUES (:uid, :cat, :icon, :title, :msg, :url, 0, NOW())
        ");
        return $st->execute([
          ':uid'   => $userId,
          ':cat'   => $category,
          ':icon'  => $iconType,
          ':title' => $title,
          ':msg'   => $message,
          ':url'   => $targetUrl,
        ]);
      }
    } catch (\Throwable $e) {
      return false;
    }

    return false;
  }

  public function ensureDefaultNotifications(int $userId): void {
    if ($userId <= 0) return;
    $db = $this->db();
    if ($db === null) return;

    try {
      $total = 0;
      if ($db instanceof mysqli) {
        $st = $db->prepare("SELECT COUNT(*) AS cnt FROM user_notifications WHERE user_id = ?");
        if (!$st) return;
        $st->bind_param("i", $userId);
        $st->execute();
        $row = $st->get_result()->fetch_assoc();
        $st->close();
        $total = (int) ($row['cnt'] ?? 0);
      } elseif ($db instanceof PDO) {
        $st = $db->prepare("SELECT COUNT(*) FROM user_notifications WHERE user_id = :uid");
        $st->execute([':uid' => $userId]);
        $total = (int) $st->fetchColumn();
      }

      if ($total > 0) return;

      $seeds = [
        [
          'booking',
          'check',
          'Chào mừng bạn đến với DREAMTRIP!',
          'Khám phá các tour du lịch hấp dẫn và theo dõi đơn đặt tour ngay tại trang cá nhân.',
          'index.php?controller=User&action=index&tab=orders',
          0,
          '1 day',
        ],
        [
          'promo',
          'gift',
          'Voucher giảm giá 100.000đ cho đơn từ 3.000.000đ',
          'Nạp tiền vào ví DREAMTRIP và đặt tour ngay hôm nay để nhận ưu đãi.',
          'index.php?controller=User&action=index&tab=wallet',
          0,
          '2 days',
        ],
        [
          'system',
          'info',
          'Cập nhật chính sách đặt tour & ví thanh toán',
          'Hệ thống tự động kiểm tra số dư ví trước khi xác nhận đặt tour.',
          'index.php?controller=User&action=index&tab=wallet',
          1,
          '5 days',
        ],
      ];

      foreach ($seeds as [$cat, $icon, $title, $msg, $url, $isRead, $ago]) {
        $dt = date('Y-m-d H:i:s', strtotime('-' . $ago));
        if ($db instanceof mysqli) {
          $ins = $db->prepare("
            INSERT INTO user_notifications (user_id, category, icon_type, title, message, target_url, is_read, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
          ");
          if ($ins) {
            $ins->bind_param("isssssis", $userId, $cat, $icon, $title, $msg, $url, $isRead, $dt);
            $ins->execute();
            $ins->close();
          }
        } elseif ($db instanceof PDO) {
          $ins = $db->prepare("
            INSERT INTO user_notifications (user_id, category, icon_type, title, message, target_url, is_read, created_at)
            VALUES (:uid, :cat, :icon, :title, :msg, :url, :read, :dt)
          ");
          $ins->execute([
            ':uid'   => $userId,
            ':cat'   => $cat,
            ':icon'  => $icon,
            ':title' => $title,
            ':msg'   => $msg,
            ':url'   => $url,
            ':read'  => $isRead,
            ':dt'    => $dt,
          ]);
        }
      }
    } catch (\Throwable $e) {
      // Bỏ qua nếu gặp lỗi seed
    }
  }

  public function countByCategory(int $userId): array {
    $counts = [
      'all'    => 0,
      'booking'=> 0,
      'promo'  => 0,
      'system' => 0,
      'unread' => 0,
    ];
    if ($userId <= 0) return $counts;

    $db = $this->db();
    try {
      if ($db instanceof mysqli) {
        $st = $db->prepare("
          SELECT category, is_read, COUNT(*) AS cnt
          FROM user_notifications
          WHERE user_id = ?
          GROUP BY category, is_read
        ");
        if ($st) {
          $st->bind_param("i", $userId);
          $st->execute();
          $res = $st->get_result();
          while ($r = $res->fetch_assoc()) {
            $cat = (string) ($r['category'] ?? 'system');
            $isRead = (int) ($r['is_read'] ?? 0);
            $cnt = (int) ($r['cnt'] ?? 0);
            if (isset($counts[$cat])) {
              $counts[$cat] += $cnt;
            }
            $counts['all'] += $cnt;
            if ($isRead === 0) {
              $counts['unread'] += $cnt;
            }
          }
          $st->close();
        }
      } elseif ($db instanceof PDO) {
        $st = $db->prepare("
          SELECT category, is_read, COUNT(*) AS cnt
          FROM user_notifications
          WHERE user_id = :uid
          GROUP BY category, is_read
        ");
        $st->execute([':uid' => $userId]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
          $cat = (string) ($r['category'] ?? 'system');
          $isRead = (int) ($r['is_read'] ?? 0);
          $cnt = (int) ($r['cnt'] ?? 0);
          if (isset($counts[$cat])) {
            $counts[$cat] += $cnt;
          }
          $counts['all'] += $cnt;
          if ($isRead === 0) {
            $counts['unread'] += $cnt;
          }
        }
      }
    } catch (\Throwable $e) {
      return $counts;
    }

    return $counts;
  }

  public function getNotifications(int $userId, string $category = 'all'): array {
    if ($userId <= 0) return [];
    $db = $this->db();
    if ($db === null) return [];

    $sql = "
      SELECT id, user_id, category, icon_type, title, message, target_url, is_read, created_at
      FROM user_notifications
      WHERE user_id = ?
    ";
    $hasCat = in_array($category, ['booking', 'promo', 'system'], true);
    if ($hasCat) {
      $sql .= " AND category = ?";
    }
    $sql .= " ORDER BY created_at DESC, id DESC";

    try {
      if ($db instanceof mysqli) {
        $st = $db->prepare($sql);
        if (!$st) return [];
        if ($hasCat) {
          $st->bind_param("is", $userId, $category);
        } else {
          $st->bind_param("i", $userId);
        }
        $st->execute();
        $res = $st->get_result();
        $rows = [];
        while ($r = $res->fetch_assoc()) {
          $rows[] = $r;
        }
        $st->close();
        return $rows;
      }

      if ($db instanceof PDO) {
        $pdoSql = $hasCat
          ? str_replace(['WHERE user_id = ?', 'AND category = ?'], ['WHERE user_id = :uid', 'AND category = :cat'], $sql)
          : str_replace('WHERE user_id = ?', 'WHERE user_id = :uid', $sql);
        $st = $db->prepare($pdoSql);
        $params = [':uid' => $userId];
        if ($hasCat) {
          $params[':cat'] = $category;
        }
        $st->execute($params);
        return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
      }
    } catch (\Throwable $e) {
      return [];
    }

    return [];
  }

  public function markRead(int $userId, int $notifId): bool {
    if ($userId <= 0 || $notifId <= 0) return false;
    $db = $this->db();
    if ($db === null) return false;

    try {
      if ($db instanceof mysqli) {
        $st = $db->prepare("UPDATE user_notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
        if (!$st) return false;
        $st->bind_param("ii", $notifId, $userId);
        $ok = $st->execute();
        $st->close();
        return (bool) $ok;
      }
      if ($db instanceof PDO) {
        $st = $db->prepare("UPDATE user_notifications SET is_read = 1 WHERE id = :id AND user_id = :uid");
        return $st->execute([':id' => $notifId, ':uid' => $userId]);
      }
    } catch (\Throwable $e) {
      return false;
    }

    return false;
  }

  public function markAllRead(int $userId): bool {
    if ($userId <= 0) return false;
    $db = $this->db();
    if ($db === null) return false;

    try {
      if ($db instanceof mysqli) {
        $st = $db->prepare("UPDATE user_notifications SET is_read = 1 WHERE user_id = ?");
        if (!$st) return false;
        $st->bind_param("i", $userId);
        $ok = $st->execute();
        $st->close();
        return (bool) $ok;
      }
      if ($db instanceof PDO) {
        $st = $db->prepare("UPDATE user_notifications SET is_read = 1 WHERE user_id = :uid");
        return $st->execute([':uid' => $userId]);
      }
    } catch (\Throwable $e) {
      return false;
    }

    return false;
  }
}
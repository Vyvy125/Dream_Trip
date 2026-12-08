<?php
if (is_file(__DIR__ . '/master.php')) {
  require_once __DIR__ . '/master.php';
} elseif (is_file(__DIR__ . '/../config/db.php')) {
  require_once __DIR__ . '/../config/db.php';
}

if (!class_exists('WalletBaseModel')) {
  if (class_exists('master')) {
    class WalletBaseModel extends master {}
  } else {
    class WalletBaseModel {
      public $conn = null;
      public $db = null;
      public $pdo = null;
    }
  }
}

class WalletModel extends WalletBaseModel {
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

  public function refundBooking(int $userId, float $amount, string $description): array {
    if ($userId <= 0 || $amount <= 0) {
      return ['ok' => false, 'message' => 'Số tiền hoàn lại không hợp lệ.'];
    }
    $this->ensureWallet($userId);
    $db = $this->db();
    if ($db === null) {
      return ['ok' => false, 'message' => 'Không thể kết nối cơ sở dữ liệu.'];
    }

    try {
      if ($db instanceof mysqli) {
        $db->begin_transaction();

        $u = $db->prepare("UPDATE user_wallets SET balance = balance + ? WHERE user_id = ?");
        $u->bind_param("di", $amount, $userId);
        $u->execute();
        $u->close();

        $q = $db->prepare("SELECT balance FROM user_wallets WHERE user_id = ? LIMIT 1");
        $q->bind_param("i", $userId);
        $q->execute();
        $newBalance = (float) ($q->get_result()->fetch_assoc()['balance'] ?? 0);
        $q->close();

        $type = 'refund';
        $title = 'Hoàn tiền';
        $status = 'success';
        $ins = $db->prepare("
          INSERT INTO wallet_transactions (user_id, type, title, description, amount, balance_after, status, created_at)
          VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        $ins->bind_param("isssdds", $userId, $type, $title, $description, $amount, $newBalance, $status);
        $ins->execute();
        $ins->close();

        $db->commit();
        return ['ok' => true, 'balance' => $newBalance, 'message' => 'Hoàn tiền vào ví thành công.'];
      }

      if ($db instanceof PDO) {
        $db->beginTransaction();

        $u = $db->prepare("UPDATE user_wallets SET balance = balance + :amt WHERE user_id = :uid");
        $u->execute([':amt' => $amount, ':uid' => $userId]);

        $q = $db->prepare("SELECT balance FROM user_wallets WHERE user_id = :uid LIMIT 1");
        $q->execute([':uid' => $userId]);
        $newBalance = (float) $q->fetchColumn();

        $ins = $db->prepare("
          INSERT INTO wallet_transactions (user_id, type, title, description, amount, balance_after, status, created_at)
          VALUES (:uid, 'refund', 'Hoàn tiền', :desc, :amt, :bal, 'success', NOW())
        ");
        $ins->execute([
          ':uid'  => $userId,
          ':desc' => $description,
          ':amt'  => $amount,
          ':bal'  => $newBalance,
        ]);

        $db->commit();
        return ['ok' => true, 'balance' => $newBalance, 'message' => 'Hoàn tiền vào ví thành công.'];
      }
    } catch (\Throwable $e) {
      if ($db instanceof mysqli) { @$db->rollback(); }
      if ($db instanceof PDO && $db->inTransaction()) { @$db->rollBack(); }
    }

    return ['ok' => false, 'message' => 'Lỗi khi hoàn tiền vào ví.'];
  }

  public function ensureWallet(int $userId): float {
    if ($userId <= 0) {
      return 0.0;
    }
    $db = $this->db();
    if ($db instanceof mysqli) {
      $st = $db->prepare("INSERT IGNORE INTO user_wallets (user_id, balance) VALUES (?, 0.00)");
      if ($st) {
        $st->bind_param("i", $userId);
        $st->execute();
        $st->close();
      }
      $q = $db->prepare("SELECT balance FROM user_wallets WHERE user_id = ? LIMIT 1");
      if ($q) {
        $q->bind_param("i", $userId);
        $q->execute();
        $row = $q->get_result()->fetch_assoc();
        $q->close();
        return isset($row['balance']) ? (float) $row['balance'] : 0.0;
      }
    } elseif ($db instanceof PDO) {
      $st = $db->prepare("INSERT IGNORE INTO user_wallets (user_id, balance) VALUES (:uid, 0.00)");
      $st->execute([':uid' => $userId]);

      $q = $db->prepare("SELECT balance FROM user_wallets WHERE user_id = :uid LIMIT 1");
      $q->execute([':uid' => $userId]);
      $val = $q->fetchColumn();
      return $val !== false ? (float) $val : 0.0;
    }
    return 0.0;
  }

  public function getBalance(int $userId): float {
    return $this->ensureWallet($userId);
  }

  public function getTransactions(int $userId, string $period = '3m'): array {
    if ($userId <= 0) {
      return [];
    }
    $db = $this->db();
    $whereDate = match ($period) {
      '1m'    => " AND created_at >= DATE_SUB(NOW(), INTERVAL 1 MONTH)",
      '6m'    => " AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)",
      'all'   => "",
      default => " AND created_at >= DATE_SUB(NOW(), INTERVAL 3 MONTH)",
    };

    $sql = "
      SELECT id, user_id, type, title, description, amount, balance_after, status, created_at
      FROM wallet_transactions
      WHERE user_id = ? {$whereDate}
      ORDER BY created_at DESC, id DESC
    ";

    $rows = [];
    if ($db instanceof mysqli) {
      $st = $db->prepare($sql);
      if ($st) {
        $st->bind_param("i", $userId);
        $st->execute();
        $res = $st->get_result();
        while ($r = $res->fetch_assoc()) {
          $rows[] = $r;
        }
        $st->close();
      }
    } elseif ($db instanceof PDO) {
      $st = $db->prepare(str_replace('?', ':uid', $sql));
      $st->execute([':uid' => $userId]);
      $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
    return $rows;
  }

  public function deposit(int $userId, float $amount, string $description = 'Nạp tiền giả lập vào ví'): array {
    if ($userId <= 0 || $amount <= 0) {
      return ['ok' => false, 'message' => 'Số tiền nạp phải lớn hơn 0.'];
    }
    $this->ensureWallet($userId);
    $db = $this->db();
    if ($db === null) {
      return ['ok' => false, 'message' => 'Không thể kết nối cơ sở dữ liệu.'];
    }

    try {
      if ($db instanceof mysqli) {
        $db->begin_transaction();
        $u = $db->prepare("UPDATE user_wallets SET balance = balance + ? WHERE user_id = ?");
        $u->bind_param("di", $amount, $userId);
        $u->execute();
        $u->close();

        $q = $db->prepare("SELECT balance FROM user_wallets WHERE user_id = ? LIMIT 1");
        $q->bind_param("i", $userId);
        $q->execute();
        $newBalance = (float) ($q->get_result()->fetch_assoc()['balance'] ?? 0);
        $q->close();

        $title = 'Nạp tiền';
        $type = 'deposit';
        $status = 'success';
        $ins = $db->prepare("
          INSERT INTO wallet_transactions (user_id, type, title, description, amount, balance_after, status, created_at)
          VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        $ins->bind_param("isssdds", $userId, $type, $title, $description, $amount, $newBalance, $status);
        $ins->execute();
        $ins->close();

        $db->commit();
        return ['ok' => true, 'balance' => $newBalance, 'message' => 'Nạp tiền thành công!'];
      }

      if ($db instanceof PDO) {
        $db->beginTransaction();
        $u = $db->prepare("UPDATE user_wallets SET balance = balance + :amt WHERE user_id = :uid");
        $u->execute([':amt' => $amount, ':uid' => $userId]);

        $q = $db->prepare("SELECT balance FROM user_wallets WHERE user_id = :uid LIMIT 1");
        $q->execute([':uid' => $userId]);
        $newBalance = (float) $q->fetchColumn();

        $ins = $db->prepare("
          INSERT INTO wallet_transactions (user_id, type, title, description, amount, balance_after, status, created_at)
          VALUES (:uid, 'deposit', 'Nạp tiền', :desc, :amt, :bal, 'success', NOW())
        ");
        $ins->execute([
          ':uid'  => $userId,
          ':desc' => $description,
          ':amt'  => $amount,
          ':bal'  => $newBalance,
        ]);

        $db->commit();
        return ['ok' => true, 'balance' => $newBalance, 'message' => 'Nạp tiền thành công!'];
      }
    } catch (\Throwable $e) {
      if ($db instanceof mysqli) { @$db->rollback(); }
      if ($db instanceof PDO && $db->inTransaction()) { @$db->rollBack(); }
    }

    return ['ok' => false, 'message' => 'Lỗi khi lưu giao dịch nạp tiền.'];
  }

  public function payForBooking(int $userId, float $amount, string $description): array {
    if ($userId <= 0 || $amount < 0) {
      return ['ok' => false, 'message' => 'Thông tin thanh toán không hợp lệ.'];
    }
    $this->ensureWallet($userId);
    $db = $this->db();
    if ($db === null) {
      return ['ok' => false, 'message' => 'Không thể kết nối cơ sở dữ liệu.'];
    }

    try {
      if ($db instanceof mysqli) {
        $db->begin_transaction();

        $q = $db->prepare("SELECT balance FROM user_wallets WHERE user_id = ? FOR UPDATE");
        $q->bind_param("i", $userId);
        $q->execute();
        $row = $q->get_result()->fetch_assoc();
        $q->close();

        $currentBalance = isset($row['balance']) ? (float) $row['balance'] : 0.0;
        if ($currentBalance < $amount) {
          $db->rollback();
          return [
            'ok'      => false,
            'balance' => $currentBalance,
            'message' => 'Số dư ví không đủ để đặt tour này (Cần ' . number_format($amount, 0, ',', '.') . 'đ, hiện có ' . number_format($currentBalance, 0, ',', '.') . 'đ).',
          ];
        }

        $newBalance = $currentBalance - $amount;
        $u = $db->prepare("UPDATE user_wallets SET balance = ? WHERE user_id = ?");
        $u->bind_param("di", $newBalance, $userId);
        $u->execute();
        $u->close();

        $negAmount = -$amount;
        $type = 'payment';
        $title = 'Thanh toán tour';
        $status = 'success';
        $ins = $db->prepare("
          INSERT INTO wallet_transactions (user_id, type, title, description, amount, balance_after, status, created_at)
          VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        $ins->bind_param("isssdds", $userId, $type, $title, $description, $negAmount, $newBalance, $status);
        $ins->execute();
        $ins->close();

        $db->commit();
        return ['ok' => true, 'balance' => $newBalance, 'message' => 'Thanh toán tour thành công.'];
      }

      if ($db instanceof PDO) {
        $db->beginTransaction();

        $q = $db->prepare("SELECT balance FROM user_wallets WHERE user_id = :uid FOR UPDATE");
        $q->execute([':uid' => $userId]);
        $val = $q->fetchColumn();
        $currentBalance = $val !== false ? (float) $val : 0.0;

        if ($currentBalance < $amount) {
          $db->rollBack();
          return [
            'ok'      => false,
            'balance' => $currentBalance,
            'message' => 'Số dư ví không đủ để đặt tour này (Cần ' . number_format($amount, 0, ',', '.') . 'đ, hiện có ' . number_format($currentBalance, 0, ',', '.') . 'đ).',
          ];
        }

        $newBalance = $currentBalance - $amount;
        $u = $db->prepare("UPDATE user_wallets SET balance = :bal WHERE user_id = :uid");
        $u->execute([':bal' => $newBalance, ':uid' => $userId]);

        $ins = $db->prepare("
          INSERT INTO wallet_transactions (user_id, type, title, description, amount, balance_after, status, created_at)
          VALUES (:uid, 'payment', 'Thanh toán tour', :desc, :amt, :bal, 'success', NOW())
        ");
        $ins->execute([
          ':uid'  => $userId,
          ':desc' => $description,
          ':amt'  => -$amount,
          ':bal'  => $newBalance,
        ]);

        $db->commit();
        return ['ok' => true, 'balance' => $newBalance, 'message' => 'Thanh toán tour thành công.'];
      }
    } catch (\Throwable $e) {
      if ($db instanceof mysqli) { @$db->rollback(); }
      if ($db instanceof PDO && $db->inTransaction()) { @$db->rollBack(); }
    }

    return ['ok' => false, 'message' => 'Lỗi xử lý thanh toán ví.'];
  }

  public function refundDifference(int $userId, float $amount, string $description): array {
    if ($userId <= 0 || $amount <= 0) {
      return ['ok' => false, 'message' => 'Số tiền hoàn chênh lệch không hợp lệ.'];
    }
    return $this->refundBooking($userId, $amount, $description);
  }
}
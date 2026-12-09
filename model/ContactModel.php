<?php
class ContactModel {
  private $db;

  public function __construct() {
    global $conn, $pdo;
    if (is_file('config/db.php')) {
      require_once 'config/db.php';
    }
    foreach ([$conn ?? null, $pdo ?? null] as $c) {
      if ($c instanceof mysqli || $c instanceof PDO) {
        $this->db = $c;
        break;
      }
    }
  }

  public function createContact(?int $userId, string $fullname, string $email, string $subject, string $message): bool {
    if (!$this->db) {
      return false;
    }

    $uid = ($userId !== null && $userId > 0) ? $userId : null;
    $fullname = trim($fullname);
    $email    = trim($email);
    $subject  = trim($subject) !== '' ? trim($subject) : 'Hỗ trợ chung';
    $message  = trim($message);

    if ($fullname === '' || $email === '' || $message === '') {
      return false;
    }

    if ($this->db instanceof mysqli) {
      $stmt = $this->db->prepare("
        INSERT INTO contacts (user_id, fullname, email, subject, message, status, created_at)
        VALUES (?, ?, ?, ?, ?, 'new', NOW())
      ");
      if (!$stmt) return false;
      $stmt->bind_param("issss", $uid, $fullname, $email, $subject, $message);
      $ok = $stmt->execute();
      $stmt->close();
      return $ok;
    }

    if ($this->db instanceof PDO) {
      $stmt = $this->db->prepare("
        INSERT INTO contacts (user_id, fullname, email, subject, message, status, created_at)
        VALUES (:uid, :fullname, :email, :subject, :message, 'new', NOW())
      ");
      return $stmt->execute([
        ':uid'      => $uid,
        ':fullname' => $fullname,
        ':email'    => $email,
        ':subject'  => $subject,
        ':message'  => $message,
      ]);
    }

    return false;
  }

  public function getAllContactsForAdmin(string $status = 'all'): array {
    if (!$this->db) {
      return [];
    }

    $where = '';
    if (in_array($status, ['new', 'read', 'replied'], true)) {
      $where = "WHERE c.status = '" . $status . "'";
    }

    $sql = "
      SELECT
        c.*,
        u.fullname AS account_fullname,
        u.email AS account_email,
        u.phone AS account_phone
      FROM contacts c
      LEFT JOIN users u ON u.id = c.user_id
      {$where}
      ORDER BY c.created_at DESC, c.id DESC
    ";

    if ($this->db instanceof mysqli) {
      $res = $this->db->query($sql);
      return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }

    if ($this->db instanceof PDO) {
      $stmt = $this->db->query($sql);
      return $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
    }

    return [];
  }

  public function updateContactStatus(int $id, string $status, ?string $reply = null): bool {
    if (!$this->db || $id <= 0 || !in_array($status, ['new', 'read', 'replied'], true)) {
      return false;
    }

    if ($this->db instanceof mysqli) {
      $stmt = $this->db->prepare("UPDATE contacts SET status = ?, admin_reply = ? WHERE id = ?");
      if (!$stmt) return false;
      $stmt->bind_param("ssi", $status, $reply, $id);
      $ok = $stmt->execute();
      $stmt->close();
      return $ok;
    }

    if ($this->db instanceof PDO) {
      $stmt = $this->db->prepare("UPDATE contacts SET status = :st, admin_reply = :rp WHERE id = :id");
      return $stmt->execute([':st' => $status, ':rp' => $reply, ':id' => $id]);
    }

    return false;
  }

  public function findUserById(int $userId): array {
    if (!$this->db || $userId <= 0) {
      return [];
    }

    if ($this->db instanceof mysqli) {
      $stmt = $this->db->prepare("SELECT id, fullname, email FROM users WHERE id = ? LIMIT 1");
      if (!$stmt) return [];
      $stmt->bind_param("i", $userId);
      $stmt->execute();
      $row = $stmt->get_result()->fetch_assoc();
      $stmt->close();
      return is_array($row) ? $row : [];
    }

    if ($this->db instanceof PDO) {
      $stmt = $this->db->prepare("SELECT id, fullname, email FROM users WHERE id = :id LIMIT 1");
      $stmt->execute([':id' => $userId]);
      $row = $stmt->fetch(PDO::FETCH_ASSOC);
      return is_array($row) ? $row : [];
    }

    return [];
  }

  public function getContactCounts(): array {
    $counts = ['all' => 0, 'new' => 0, 'read' => 0, 'replied' => 0];
    if (!$this->db) {
      return $counts;
    }

    $sql = "SELECT status, COUNT(*) AS total FROM contacts GROUP BY status";
    if ($this->db instanceof mysqli) {
      $res = $this->db->query($sql);
      if ($res) {
        while ($row = $res->fetch_assoc()) {
          $st = (string) ($row['status'] ?? '');
          $cnt = (int) ($row['total'] ?? 0);
          if (isset($counts[$st])) {
            $counts[$st] = $cnt;
          }
          $counts['all'] += $cnt;
        }
      }
      return $counts;
    }

    if ($this->db instanceof PDO) {
      $stmt = $this->db->query($sql);
      if ($stmt) {
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
          $st = (string) ($row['status'] ?? '');
          $cnt = (int) ($row['total'] ?? 0);
          if (isset($counts[$st])) {
            $counts[$st] = $cnt;
          }
          $counts['all'] += $cnt;
        }
      }
    }

    return $counts;
  }
}
<?php

class FavoriteModel {
  private $db;

  public function __construct() {
    global $conn, $pdo;

    if (is_file(__DIR__ . '/../config/db.php')) {
      require_once __DIR__ . '/../config/db.php';
    }

    foreach ([$conn ?? null, $pdo ?? null] as $c) {
      if ($c instanceof mysqli || $c instanceof PDO) {
        $this->db = $c;
        break;
      }
    }

    if (!$this->db && is_file(__DIR__ . '/../model/UserModel.php')) {
      require_once __DIR__ . '/../model/UserModel.php';
      $um = new UserModel();
      foreach (['conn', 'db'] as $prop) {
        if (isset($um->$prop) && ($um->$prop instanceof mysqli || $um->$prop instanceof PDO)) {
          $this->db = $um->$prop;
          break;
        }
      }
    }
  }

  public function getFavoriteTourIdsByUser(int $userId): array {
    if ($userId <= 0 || !$this->db) {
      return [];
    }

    $ids = [];

    if ($this->db instanceof mysqli) {
      $st = $this->db->prepare("SELECT tour_id FROM favorite_tours WHERE user_id = ?");
      if ($st) {
        $st->bind_param("i", $userId);
        $st->execute();
        $res = $st->get_result();
        while ($row = $res->fetch_assoc()) {
          $ids[] = (int) $row['tour_id'];
        }
        $st->close();
      }
    } elseif ($this->db instanceof PDO) {
      $st = $this->db->prepare("SELECT tour_id FROM favorite_tours WHERE user_id = :uid");
      $st->execute([':uid' => $userId]);
      foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $val) {
        $ids[] = (int) $val;
      }
    }

    return $ids;
  }

  public function toggleFavorite(int $userId, int $tourId): bool {
    if ($userId <= 0 || $tourId <= 0 || !$this->db) {
      return false;
    }

    if ($this->db instanceof mysqli) {
      $chk = $this->db->prepare("SELECT id FROM favorite_tours WHERE user_id = ? AND tour_id = ? LIMIT 1");
      if (!$chk) {
        return false;
      }
      $chk->bind_param("ii", $userId, $tourId);
      $chk->execute();
      $exists = $chk->get_result()->num_rows > 0;
      $chk->close();

      if ($exists) {
        $del = $this->db->prepare("DELETE FROM favorite_tours WHERE user_id = ? AND tour_id = ?");
        if ($del) {
          $del->bind_param("ii", $userId, $tourId);
          $ok = $del->execute();
          $del->close();
          return (bool) $ok;
        }
        return false;
      }

      $ins = $this->db->prepare("INSERT INTO favorite_tours (user_id, tour_id) VALUES (?, ?)");
      if ($ins) {
        $ins->bind_param("ii", $userId, $tourId);
        $ok = $ins->execute();
        $ins->close();
        return (bool) $ok;
      }
      return false;
    }

    if ($this->db instanceof PDO) {
      $chk = $this->db->prepare("SELECT id FROM favorite_tours WHERE user_id = :uid AND tour_id = :tid LIMIT 1");
      $chk->execute([':uid' => $userId, ':tid' => $tourId]);
      if ($chk->fetchColumn()) {
        $del = $this->db->prepare("DELETE FROM favorite_tours WHERE user_id = :uid AND tour_id = :tid");
        return $del->execute([':uid' => $userId, ':tid' => $tourId]);
      }

      $ins = $this->db->prepare("INSERT INTO favorite_tours (user_id, tour_id) VALUES (:uid, :tid)");
      return $ins->execute([':uid' => $userId, ':tid' => $tourId]);
    }

    return false;
  }
}
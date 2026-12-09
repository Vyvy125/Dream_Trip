<?php
class AdminModel {
  private $db;

  public function __construct() {
    global $conn, $pdo;
    if ($conn instanceof mysqli || $conn instanceof PDO) {
      $this->db = $conn;
    } elseif ($pdo instanceof PDO || $pdo instanceof mysqli) {
      $this->db = $pdo;
    }
  }

  public function isConnected(): bool {
    return ($this->db instanceof mysqli) || ($this->db instanceof PDO);
  }

  private function tableExists(string $table): bool {
    if (!$this->isConnected() || !preg_match('/^[a-zA-Z0-9_]+$/', $table)) {
      return false;
    }
    try {
      if ($this->db instanceof mysqli) {
        $esc = $this->db->real_escape_string($table);
        $res = $this->db->query("SHOW TABLES LIKE '{$esc}'");
        return $res && $res->num_rows > 0;
      }
      $stmt = $this->db->prepare("SHOW TABLES LIKE :t");
      $stmt->execute([':t' => $table]);
      return (bool) $stmt->fetchColumn();
    } catch (\Throwable $e) {
      return false;
    }
  }

  private function getColumns(string $table): array {
    if (!$this->tableExists($table)) {
      return [];
    }
    $cols = [];
    try {
      if ($this->db instanceof mysqli) {
        $res = $this->db->query("SHOW COLUMNS FROM `{$table}`");
        while ($res && ($row = $res->fetch_assoc())) {
          $cols[] = $row['Field'];
        }
      } else {
        $stmt = $this->db->query("SHOW COLUMNS FROM `{$table}`");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
          $cols[] = $row['Field'];
        }
      }
    } catch (\Throwable $e) {
      return [];
    }
    return $cols;
  }

  private function getPrimaryKeyColumn(string $table): string {
    $cols = $this->getColumns($table);
    if (in_array('id', $cols, true)) {
      return 'id';
    }
    foreach (['user_id', 'id_user', 'tour_id', 'review_id', 'booking_id', 'contact_id', 'notification_id'] as $candidate) {
      if (in_array($candidate, $cols, true)) {
        return $candidate;
      }
    }
    return $cols[0] ?? 'id';
  }

  private function countRows(string $table, string $whereSql = '', array $params = []): int {
    if (!$this->tableExists($table)) {
      return 0;
    }
    $sql = "SELECT COUNT(*) AS cnt FROM `{$table}`" . ($whereSql !== '' ? " WHERE {$whereSql}" : '');
    try {
      if ($this->db instanceof mysqli) {
        if (empty($params)) {
          $res = $this->db->query($sql);
          $row = $res ? $res->fetch_assoc() : null;
          return (int) ($row['cnt'] ?? 0);
        }
        $stmt = $this->db->prepare($sql);
        if (!$stmt) return 0;
        $types = str_repeat('s', count($params));
        $stmt->bind_param($types, ...array_values($params));
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return (int) ($row['cnt'] ?? 0);
      }
      $stmt = $this->db->prepare($sql);
      $stmt->execute($params);
      return (int) $stmt->fetchColumn();
    } catch (\Throwable $e) {
      return 0;
    }
  }

  private function getDateColumn(string $table): ?string {
    $cols = $this->getColumns($table);
    foreach (['created_at', 'booked_at', 'order_date', 'created', 'date'] as $c) {
      if (in_array($c, $cols, true)) {
        return $c;
      }
    }
    return null;
  }

  private function queryRows(string $sql, array $params = []): array {
    if (!$this->isConnected()) {
      return [];
    }
    try {
      if ($this->db instanceof mysqli) {
        if (empty($params)) {
          $res = $this->db->query($sql);
          $rows = [];
          while ($res && ($r = $res->fetch_assoc())) {
            $rows[] = $r;
          }
          return $rows;
        }
        $stmt = $this->db->prepare($sql);
        if (!$stmt) return [];
        $vals = array_values($params);
        $stmt->bind_param(str_repeat('s', count($vals)), ...$vals);
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = [];
        while ($res && ($r = $res->fetch_assoc())) {
          $rows[] = $r;
        }
        $stmt->close();
        return $rows;
      }
      $stmt = $this->db->prepare($sql);
      $stmt->execute($params);
      return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (\Throwable $e) {
      return [];
    }
  }

  public function getRealtimeStats(): array {
    $totalUsers    = $this->countRows('users');
    $totalTours    = $this->countRows('tours');
    $totalReviews  = $this->countRows('reviews');
    $totalBookings = $this->countRows('tour_bookings');
    $paidBookings  = $this->countRows('tour_bookings', "`status` IN ('paid', 'confirmed', 'completed')");

    $totalRevenue = 0.0;
    if ($this->tableExists('tour_bookings')) {
      $cols = $this->getColumns('tour_bookings');
      $priceCol = in_array('total_price', $cols, true) ? 'total_price' : (in_array('price', $cols, true) ? 'price' : null);
      if ($priceCol !== null) {
        $statusCond = in_array('status', $cols, true)
          ? " WHERE `status` IN ('paid', 'confirmed', 'completed')"
          : "";
        $sql = "SELECT COALESCE(SUM(`{$priceCol}`), 0) AS rev FROM `tour_bookings`{$statusCond}";
        try {
          if ($this->db instanceof mysqli) {
            $res = $this->db->query($sql);
            $row = $res ? $res->fetch_assoc() : null;
            $totalRevenue = (float) ($row['rev'] ?? 0);
          } else {
            $stmt = $this->db->query($sql);
            $totalRevenue = (float) $stmt->fetchColumn();
          }
        } catch (\Throwable $e) {
          $totalRevenue = 0.0;
        }
      }
    }

    $avgRating = 0.0;
    if ($this->tableExists('reviews')) {
      $cols = $this->getColumns('reviews');
      if (in_array('rating', $cols, true)) {
        $sql = "SELECT COALESCE(ROUND(AVG(`rating`), 1), 0) AS avg_r FROM `reviews`";
        try {
          if ($this->db instanceof mysqli) {
            $res = $this->db->query($sql);
            $row = $res ? $res->fetch_assoc() : null;
            $avgRating = (float) ($row['avg_r'] ?? 0);
          } else {
            $avgRating = (float) $this->db->query($sql)->fetchColumn();
          }
        } catch (\Throwable $e) {
          $avgRating = 0.0;
        }
      }
    }

    date_default_timezone_set('Asia/Ho_Chi_Minh');

    return [
      'total_users'    => $totalUsers,
      'total_tours'    => $totalTours,
      'total_reviews'  => $totalReviews,
      'total_bookings' => $totalBookings,
      'paid_bookings'  => $paidBookings,
      'total_revenue'  => $totalRevenue,
      'avg_rating'     => $avgRating,
      'analytics'      => $this->getAnalyticsDashboard('7d'),
      'synced_at'      => date('H:i:s d/m/Y'),
      'timestamp'      => time(),
    ];
  }

  public function getAnalyticsDashboard(string $period = '7d'): array {
    date_default_timezone_set('Asia/Ho_Chi_Minh');

    $periodMap = [
      '7d'   => ['days' => 7,   'label' => '1 tuần'],
      '30d'  => ['days' => 30,  'label' => '1 tháng'],
      '365d' => ['days' => 365, 'label' => '1 năm'],
    ];
    $key = array_key_exists($period, $periodMap) ? $period : '7d';
    $cfg = $periodMap[$key];
    $days = $cfg['days'];
    $cutoffSql = date('Y-m-d H:i:s', time() - ($days * 86400));

    $totalUsersAll = $this->countRows('users');
    $userDateCol = $this->getDateColumn('users');
    if ($userDateCol !== null) {
      $uRows = $this->queryRows(
        "SELECT COUNT(*) AS cnt FROM `users` WHERE `{$userDateCol}` >= :cutoff",
        [':cutoff' => $cutoffSql]
      );
      $newUsersInPeriod = (int) ($uRows[0]['cnt'] ?? 0);
      $userGrowthTracked = true;
    } else {
      $newUsersInPeriod = $totalUsersAll;
      $userGrowthTracked = false;
    }

    $periodRevenue = 0.0;
    $totalPeriodBookings = 0;
    $paidPeriodBookings = 0;
    $errorPeriodBookings = 0;
    $revenueBars = [];
    $topTours = [];

    if ($this->tableExists('tour_bookings')) {
      $bCols = $this->getColumns('tour_bookings');
      $bDateCol = $this->getDateColumn('tour_bookings');
      $priceCol = in_array('total_price', $bCols, true) ? 'total_price' : (in_array('price', $bCols, true) ? 'price' : null);
      $hasStatus = in_array('status', $bCols, true);

      $allBookingsSql = "SELECT * FROM `tour_bookings`";
      if ($bDateCol !== null) {
        $allBookingsSql .= " WHERE `{$bDateCol}` >= :cutoff";
        $bookingsInPeriod = $this->queryRows($allBookingsSql, [':cutoff' => $cutoffSql]);
      } else {
        $bookingsInPeriod = $this->queryRows($allBookingsSql);
      }

      $totalPeriodBookings = count($bookingsInPeriod);

      $now = new DateTime('now', new DateTimeZone('Asia/Ho_Chi_Minh'));
      if ($key === '7d') {
        for ($i = 6; $i >= 0; $i--) {
          $d = (clone $now)->modify("-{$i} days");
          $revenueBars[] = [
            'key'     => $d->format('Y-m-d'),
            'label'   => $d->format('d/m'),
            'revenue' => 0.0,
          ];
        }
      } elseif ($key === '30d') {
        for ($i = 5; $i >= 0; $i--) {
          $endD = (clone $now)->modify('-' . ($i * 5) . ' days');
          $startD = (clone $endD)->modify('-4 days');
          $revenueBars[] = [
            'key'     => $startD->format('Y-m-d') . '_' . $endD->format('Y-m-d'),
            'start'   => $startD->format('Y-m-d'),
            'end'     => $endD->format('Y-m-d'),
            'label'   => $startD->format('d/m') . '-' . $endD->format('d/m'),
            'revenue' => 0.0,
          ];
        }
      } else {
        for ($i = 11; $i >= 0; $i--) {
          $m = (clone $now)->modify("first day of -{$i} months");
          $revenueBars[] = [
            'key'     => $m->format('Y-m'),
            'label'   => 'T' . $m->format('n'),
            'revenue' => 0.0,
          ];
        }
      }

      $tourTitleMap = [];
      if ($this->tableExists('tours')) {
        foreach ($this->queryRows("SELECT * FROM `tours`") as $tRow) {
          $tid = (int) ($tRow['id'] ?? 0);
          if ($tid > 0) {
            $tourTitleMap[$tid] = (string) ($tRow['title'] ?? $tRow['name'] ?? ('Tour #' . $tid));
          }
        }
      }

      $tourCounts = [];
      $paidStatuses = ['paid', 'confirmed', 'completed', 'success'];
      $errorStatuses = ['cancelled', 'canceled', 'failed', 'error', 'refunded'];

      foreach ($bookingsInPeriod as $b) {
        $st = strtolower(trim((string) ($b['status'] ?? 'pending')));
        $amt = ($priceCol !== null) ? (float) ($b[$priceCol] ?? 0) : 0.0;
        $bDateRaw = ($bDateCol !== null && !empty($b[$bDateCol])) ? (string) $b[$bDateCol] : date('Y-m-d H:i:s');
        $bTs = strtotime($bDateRaw) ?: time();
        $bDay = date('Y-m-d', $bTs);
        $bMonth = date('Y-m', $bTs);

        $isPaid = !$hasStatus || in_array($st, $paidStatuses, true);
        $isError = $hasStatus && in_array($st, $errorStatuses, true);

        if ($isError) {
          $errorPeriodBookings++;
        }
        if ($isPaid) {
          $paidPeriodBookings++;
          $periodRevenue += $amt;

          if ($key === '7d') {
            foreach ($revenueBars as &$bar) {
              if ($bar['key'] === $bDay) {
                $bar['revenue'] += $amt;
                break;
              }
            }
            unset($bar);
          } elseif ($key === '30d') {
            foreach ($revenueBars as &$bar) {
              if ($bDay >= $bar['start'] && $bDay <= $bar['end']) {
                $bar['revenue'] += $amt;
                break;
              }
            }
            unset($bar);
          } else {
            foreach ($revenueBars as &$bar) {
              if ($bar['key'] === $bMonth) {
                $bar['revenue'] += $amt;
                break;
              }
            }
            unset($bar);
          }
        }

        if (!$isError) {
          $tid = (int) ($b['tour_id'] ?? 0);
          $tLabel = $tourTitleMap[$tid]
            ?? (string) ($b['tour_title'] ?? $b['destination_label'] ?? ($tid > 0 ? 'Tour #' . $tid : 'Tour khác'));
          $guests = max(1, (int) ($b['guests'] ?? 1));
          if (!isset($tourCounts[$tLabel])) {
            $tourCounts[$tLabel] = [
              'name'     => $tLabel,
              'bookings' => 0,
              'guests'   => 0,
            ];
          }
          $tourCounts[$tLabel]['bookings'] += 1;
          $tourCounts[$tLabel]['guests'] += $guests;
        }
      }

      usort($tourCounts, static fn($a, $b) => ($b['bookings'] <=> $a['bookings']) ?: ($b['guests'] <=> $a['guests']));
      $topTours = array_slice($tourCounts, 0, 6);
    }

    $completionRatio = $totalPeriodBookings > 0 ? ($paidPeriodBookings / $totalPeriodBookings) : 0.0;
    $interestRatePct = round($completionRatio * 22.0, 2);
    $periodProfit = round($periodRevenue * ($interestRatePct / 100.0), 0);

    $errorRatePct = $totalPeriodBookings > 0
      ? round(($errorPeriodBookings / $totalPeriodBookings) * 100.0, 2)
      : 0.0;

    return [
      'period'                => $key,
      'period_label'          => $cfg['label'],
      'new_users'             => $newUsersInPeriod,
      'user_growth_tracked'   => $userGrowthTracked,
      'total_users_db'        => $totalUsersAll,
      'interest_rate_pct'     => $interestRatePct,
      'period_revenue'        => $periodRevenue,
      'period_profit'         => $periodProfit,
      'error_rate_pct'        => $errorRatePct,
      'error_bookings'        => $errorPeriodBookings,
      'total_period_bookings' => $totalPeriodBookings,
      'paid_period_bookings'  => $paidPeriodBookings,
      'revenue_bars'          => $revenueBars,
      'top_tours'             => $topTours,
      'synced_at'             => date('H:i:s d/m/Y'),
    ];
  }

  public function getAllRows(string $table, string $search = '', array $searchCols = [], string $orderBy = 'id DESC', int $limit = 100): array {
    if (!$this->tableExists($table)) {
      return [];
    }
    $cols = $this->getColumns($table);
    $pkCol = $this->getPrimaryKeyColumn($table);
    $validSearchCols = array_values(array_intersect($searchCols, $cols));

    $where = '';
    $params = [];
    $searchTrim = trim($search);

    if ($searchTrim !== '') {
      $cleanId = trim(ltrim($searchTrim, '#'));
      $exactId = null;
      if (preg_match('/^id\s*:\s*(\d+)$/i', $cleanId, $m)) {
        $exactId = (int) $m[1];
      } elseif (ctype_digit($cleanId)) {
        $exactId = (int) $cleanId;
      }

      $condParts = [];
      if ($exactId !== null && in_array($pkCol, $cols, true)) {
        $condParts[] = "`{$pkCol}` = :exact_id";
        $params[':exact_id'] = $exactId;
      }

      if ($exactId === null || preg_match('/^id\s*:/i', $cleanId) === 0) {
        foreach ($validSearchCols as $idx => $c) {
          $key = ":s{$idx}";
          $condParts[] = "`{$c}` LIKE {$key}";
          $params[$key] = '%' . $searchTrim . '%';
        }
      }

      if (!empty($condParts)) {
        $where = ' WHERE (' . implode(' OR ', $condParts) . ')';
      }
    }

    $orderCol = explode(' ', trim($orderBy))[0] ?? $pkCol;
    if (!in_array($orderCol, $cols, true)) {
      $orderCol = $pkCol;
    }
    $orderDir = strtoupper(explode(' ', trim($orderBy))[1] ?? 'DESC');
    $orderDir = in_array($orderDir, ['ASC', 'DESC'], true) ? $orderDir : 'DESC';
    $orderSql = in_array($orderCol, $cols, true) ? " ORDER BY `{$orderCol}` {$orderDir}" : "";

    $limit = max(1, min(500, $limit));
    $sql = "SELECT * FROM `{$table}`{$where}{$orderSql} LIMIT {$limit}";

    try {
      if ($this->db instanceof mysqli) {
        if (empty($params)) {
          $res = $this->db->query($sql);
          $rows = [];
          while ($res && ($r = $res->fetch_assoc())) {
            $rows[] = $r;
          }
          return $rows;
        }

        // Chuyển named params (:exact_id, :s0...) sang positional (?) cho mysqli
        $bindVals = [];
        $sqlPos = preg_replace_callback('/:[a-zA-Z0-9_]+/', static function ($m) use ($params, &$bindVals) {
          $k = $m[0];
          if (array_key_exists($k, $params)) {
            $bindVals[] = $params[$k];
            return '?';
          }
          return $k;
        }, $sql);

        $stmt = $this->db->prepare($sqlPos);
        if (!$stmt) return [];
        $types = '';
        foreach ($bindVals as $v) {
          $types .= is_int($v) ? 'i' : 's';
        }
        $stmt->bind_param($types, ...$bindVals);
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = [];
        while ($res && ($r = $res->fetch_assoc())) {
          $rows[] = $r;
        }
        $stmt->close();
        return $rows;
      }

      $stmt = $this->db->prepare($sql);
      $stmt->execute($params);
      return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (\Throwable $e) {
      return [];
    }
  }

  public function insertRow(string $table, array $data): bool {
    $cols = $this->getColumns($table);
    if (empty($cols)) return false;

    $filtered = [];
    foreach ($data as $k => $v) {
      if ($k === 'id' || !in_array($k, $cols, true)) continue;
      $filtered[$k] = $v;
    }
    if (empty($filtered)) return false;

    $fields = array_keys($filtered);
    $colList = '`' . implode('`, `', $fields) . '`';

    try {
      if ($this->db instanceof mysqli) {
        $placeholders = implode(', ', array_fill(0, count($fields), '?'));
        $sql = "INSERT INTO `{$table}` ({$colList}) VALUES ({$placeholders})";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) return false;
        $vals = array_values($filtered);
        $types = '';
        foreach ($vals as $v) {
          if (is_int($v)) $types .= 'i';
          elseif (is_float($v)) $types .= 'd';
          else $types .= 's';
        }
        $stmt->bind_param($types, ...$vals);
        $ok = $stmt->execute();
        $stmt->close();
        return (bool) $ok;
      }

      $named = array_map(static fn($f) => ':' . $f, $fields);
      $sql = "INSERT INTO `{$table}` ({$colList}) VALUES (" . implode(', ', $named) . ")";
      $stmt = $this->db->prepare($sql);
      $execParams = [];
      foreach ($filtered as $k => $v) {
        $execParams[':' . $k] = $v;
      }
      return $stmt->execute($execParams);
    } catch (\Throwable $e) {
      return false;
    }
  }

  public function updateRow(string $table, int $id, array $data): bool {
    if ($id <= 0) return false;
    $cols = $this->getColumns($table);
    if (empty($cols)) return false;

    $filtered = [];
    foreach ($data as $k => $v) {
      if ($k === 'id' || !in_array($k, $cols, true)) continue;
      if ($v === null && in_array($k, ['password', 'password_hash'], true)) continue;
      $filtered[$k] = $v;
    }
    if (empty($filtered)) return false;

    $fields = array_keys($filtered);

    try {
      if ($this->db instanceof mysqli) {
        $setParts = array_map(static fn($f) => "`{$f}` = ?", $fields);
        $sql = "UPDATE `{$table}` SET " . implode(', ', $setParts) . " WHERE `id` = ?";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) return false;
        $vals = array_values($filtered);
        $vals[] = $id;
        $types = '';
        foreach ($vals as $v) {
          if (is_int($v)) $types .= 'i';
          elseif (is_float($v)) $types .= 'd';
          else $types .= 's';
        }
        $stmt->bind_param($types, ...$vals);
        $ok = $stmt->execute();
        $stmt->close();
        return (bool) $ok;
      }

      $setParts = array_map(static fn($f) => "`{$f}` = :{$f}", $fields);
      $sql = "UPDATE `{$table}` SET " . implode(', ', $setParts) . " WHERE `id` = :id";
      $stmt = $this->db->prepare($sql);
      $params = [':id' => $id];
      foreach ($filtered as $k => $v) {
        $params[':' . $k] = $v;
      }
      return $stmt->execute($params);
    } catch (\Throwable $e) {
      return false;
    }
  }

  public function deleteRow(string $table, int $id): bool {
    $res = $this->deleteRowWithError($table, $id);
    return !empty($res['ok']);
  }

  public function deleteRowWithError(string $table, int $id): array {
    if ($id <= 0 || !$this->tableExists($table)) {
      return ['ok' => false, 'error' => 'Bản ghi hoặc bảng dữ liệu không hợp lệ.'];
    }
    $pk = $this->getPrimaryKeyColumn($table);

    try {
      if ($this->db instanceof mysqli) {
        $stmt = $this->db->prepare("DELETE FROM `{$table}` WHERE `{$pk}` = ?");
        if (!$stmt) {
          return ['ok' => false, 'error' => $this->db->error ?: 'Không thể chuẩn bị câu lệnh xóa.'];
        }
        $stmt->bind_param('i', $id);
        $ok = $stmt->execute();
        $err = $ok ? '' : ($stmt->error ?: $this->db->error);
        $stmt->close();
        if (!$ok && (stripos($err, 'foreign key') !== false || stripos($err, 'constraint') !== false)) {
          return [
            'ok'    => false,
            'error' => 'Bản ghi đang được liên kết với dữ liệu khác trong database nên không thể xóa trực tiếp.',
          ];
        }
        return ['ok' => (bool) $ok, 'error' => $err];
      }

      if ($this->db instanceof PDO) {
        $stmt = $this->db->prepare("DELETE FROM `{$table}` WHERE `{$pk}` = :id");
        $ok = $stmt->execute([':id' => $id]);
        return ['ok' => (bool) $ok, 'error' => ''];
      }
    } catch (\Throwable $e) {
      $msg = $e->getMessage();
      if (stripos($msg, 'foreign key') !== false || stripos($msg, 'constraint') !== false) {
        return [
          'ok'    => false,
          'error' => 'Bản ghi đang được liên kết với dữ liệu khác trong database nên không thể xóa trực tiếp.',
        ];
      }
      return ['ok' => false, 'error' => $msg];
    }

    return ['ok' => false, 'error' => 'Không thể kết nối cơ sở dữ liệu.'];
  }

  public function sendNotification(int $targetUserId, string $title, string $message, string $category = 'system'): bool {
    if (!$this->tableExists('user_notifications') || !$this->tableExists('users')) {
      return false;
    }
    $userIds = [];
    if ($targetUserId > 0) {
      $userIds = [$targetUserId];
    } else {
      $users = $this->getAllRows('users', '', [], 'id ASC', 500);
      foreach ($users as $u) {
        if (!empty($u['id'])) $userIds[] = (int) $u['id'];
      }
    }
    $userIds = array_values(array_unique(array_filter($userIds, static fn($id) => $id > 0)));
    if (empty($userIds)) return false;

    $okAll = true;
    foreach ($userIds as $uid) {
      $sent = $this->insertRow('user_notifications', [
        'user_id'   => $uid,
        'category'  => $category,
        'title'     => $title,
        'message'   => $message,
        'icon_type' => $category === 'promo' ? 'gift' : 'bell',
        'is_read'   => 0,
      ]);
      if (!$sent) $okAll = false;
    }
    return $okAll;
  }

  private function alreadyRefunded(int $bookingId, string $bookingCode): bool {
    $cleanCode = ltrim(trim($bookingCode), '#');
    $marker = $cleanCode !== '' ? ('#' . $cleanCode) : ('#' . $bookingId);

    if ($this->tableExists('wallet_transactions')) {
      $rows = $this->queryRows(
        "SELECT 1 FROM `wallet_transactions` WHERE `description` LIKE :mk AND (`type` = 'refund' OR `description` LIKE '%Hoàn tiền%') LIMIT 1",
        [':mk' => '%' . $marker . '%']
      );
      if (!empty($rows)) {
        return true;
      }
    }

    if ($this->tableExists('user_notifications')) {
      $rows = $this->queryRows(
        "SELECT 1 FROM `user_notifications` WHERE `message` LIKE :mk AND (`message` LIKE '%hoàn%' OR `title` LIKE '%Hoàn tiền%') LIMIT 1",
        [':mk' => '%' . $marker . '%']
      );
      if (!empty($rows)) {
        return true;
      }
    }

    return false;
  }

  public function refundCancelledBooking(int $bookingId, string $newStatus): array {
    $newSt = strtolower(trim($newStatus));
    if (!in_array($newSt, ['cancelled', 'canceled', 'refunded'], true)) {
      return ['refunded' => false, 'amount' => 0.0, 'reason' => 'not_cancelled'];
    }
    if ($bookingId <= 0 || !$this->tableExists('tour_bookings')) {
      return ['refunded' => false, 'amount' => 0.0, 'reason' => 'missing_table'];
    }

    $rows = $this->queryRows("SELECT * FROM `tour_bookings` WHERE `id` = :id LIMIT 1", [':id' => $bookingId]);
    $booking = $rows[0] ?? null;
    if (!$booking) {
      return ['refunded' => false, 'amount' => 0.0, 'reason' => 'not_found'];
    }

    $oldStatus = strtolower(trim((string) ($booking['status'] ?? 'pending')));
    $paidStatuses = ['paid', 'confirmed', 'completed', 'success'];
    if (!in_array($oldStatus, $paidStatuses, true)) {
      return ['refunded' => false, 'amount' => 0.0, 'reason' => 'not_paid'];
    }

    $userId = (int) ($booking['user_id'] ?? 0);
    if ($userId <= 0) {
      return ['refunded' => false, 'amount' => 0.0, 'reason' => 'invalid_user'];
    }

    $bCols = $this->getColumns('tour_bookings');
    $priceCol = in_array('total_price', $bCols, true)
      ? 'total_price'
      : (in_array('price', $bCols, true) ? 'price' : (in_array('amount', $bCols, true) ? 'amount' : null));
    $refundAmount = $priceCol !== null ? round((float) ($booking[$priceCol] ?? 0), 2) : 0.0;
    if ($refundAmount <= 0) {
      return ['refunded' => false, 'amount' => 0.0, 'reason' => 'zero_amount'];
    }

    $cleanCode = ltrim(trim((string) ($booking['booking_code'] ?? '')), '#');
    $labelCode = $cleanCode !== '' ? ('#' . $cleanCode) : ('#' . $bookingId);

    if ($this->alreadyRefunded($bookingId, $cleanCode)) {
      return ['refunded' => false, 'amount' => 0.0, 'reason' => 'already_refunded'];
    }

    if (!class_exists('WalletModel') && is_file(__DIR__ . '/WalletModel.php')) {
      require_once __DIR__ . '/WalletModel.php';
    }
    if (!class_exists('WalletModel')) {
      return ['refunded' => false, 'amount' => 0.0, 'reason' => 'no_wallet_model'];
    }

    $tourTitle = trim((string) ($booking['tour_title'] ?? $booking['destination_label'] ?? ''));
    $txDesc = $tourTitle !== ''
      ? "Hoàn tiền {$tourTitle} ({$labelCode})"
      : "Hoàn tiền đơn đặt tour ({$labelCode})";

    $walletModel = new WalletModel();
    $res = $walletModel->refundBooking($userId, $refundAmount, $txDesc);
    if (empty($res['ok'])) {
      return ['refunded' => false, 'amount' => 0.0, 'reason' => 'wallet_update_failed'];
    }

    $formattedAmt = number_format($refundAmount, 0, ',', '.') . 'đ';
    $this->sendNotification(
      $userId,
      "Hoàn tiền {$formattedAmt} cho đơn {$labelCode}",
      "Đơn đặt tour {$labelCode} đã bị hủy, hệ thống đã hoàn lại {$formattedAmt} vào ví của bạn.",
      'booking'
    );

    return [
      'refunded' => true,
      'amount'   => $refundAmount,
      'code'     => $labelCode,
      'balance'  => (float) ($res['balance'] ?? 0),
    ];
  }
}
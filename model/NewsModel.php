<?php
require_once __DIR__ . '/master.php';

class NewsModel extends MasterModel {
  protected string $table = 'news';

  protected function pdo(): PDO {
    if (isset($this->conn) && $this->conn instanceof PDO) {
      return $this->conn;
    }
    if (isset($this->db) && $this->db instanceof PDO) {
      return $this->db;
    }
    throw new RuntimeException('Không tìm thấy kết nối PDO trong MasterModel.');
  }

  public function getNews(string $category = 'all', string $keyword = ''): array {
    $sql = "SELECT * FROM {$this->table} WHERE status = 1";
    $params = [];

    if ($category !== '' && $category !== 'all') {
      $sql .= " AND category = :category";
      $params[':category'] = $category;
    }

    if ($keyword !== '') {
      $sql .= " AND (title LIKE :kw OR summary LIKE :kw OR location LIKE :kw)";
      $params[':kw'] = '%' . $keyword . '%';
    }

    $sql .= " ORDER BY published_at DESC, id DESC";

    $stmt = $this->pdo()->prepare($sql);
    foreach ($params as $k => $v) {
      $stmt->bindValue($k, $v, PDO::PARAM_STR);
    }
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
  }

  public function getTrendingNews(int $limit = 4, ?int $excludeId = null): array {
    $sql = "SELECT * FROM {$this->table} WHERE status = 1";
    if ($excludeId !== null && $excludeId > 0) {
      $sql .= " AND id != :exclude_id";
    }
    $sql .= " ORDER BY is_featured DESC, views DESC, published_at DESC LIMIT :limit";

    $stmt = $this->pdo()->prepare($sql);
    if ($excludeId !== null && $excludeId > 0) {
      $stmt->bindValue(':exclude_id', $excludeId, PDO::PARAM_INT);
    }
    $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
  }

  public function getNewsById(int $id): ?array {
    $stmt = $this->pdo()->prepare("SELECT * FROM {$this->table} WHERE id = :id AND status = 1 LIMIT 1");
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    return $row ?: null;
  }

  public function getLatestNews(string $category = 'all', int $limit = 6, array $excludeIds = []): array {
  $sql = "SELECT * FROM {$this->table} WHERE status = 1";
  $params = [];

  if ($category !== '' && $category !== 'all') {
    $sql .= " AND category = :category";
    $params[':category'] = $category;
  }

  $excludeIds = array_values(array_filter(array_map('intval', $excludeIds), static fn($id) => $id > 0));
  if (!empty($excludeIds)) {
    $placeholders = [];
    foreach ($excludeIds as $i => $eid) {
      $ph = ":ex_{$i}";
      $placeholders[] = $ph;
      $params[$ph] = $eid;
    }
    $sql .= " AND id NOT IN (" . implode(', ', $placeholders) . ")";
  }

  $sql .= " ORDER BY published_at DESC, id DESC";
  if ($limit > 0) {
    $sql .= " LIMIT :limit";
  }

  $stmt = $this->pdo()->prepare($sql);
  foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
  }
  if ($limit > 0) {
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
  }
  $stmt->execute();

  return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
}
}
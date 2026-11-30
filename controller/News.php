<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../model/NewsModel.php';

class News {
  private static function resolveNewsImg(?string $img): string {
    $clean = trim((string) $img);
    if ($clean === '') {
      return 'public/images/tours/halong.jpg';
    }
    if (preg_match('#^(https?://|public/)#i', $clean)) {
      return $clean;
    }

    $baseDir = __DIR__ . '/../public/images/';
    if (is_file($baseDir . 'news/' . $clean)) {
      return 'public/images/news/' . rawurlencode($clean);
    }
    if (is_file($baseDir . 'tours/' . $clean)) {
      return 'public/images/tours/' . rawurlencode($clean);
    }

    return 'public/images/tours/halong.jpg';
  }

  private static function formatViews($views): string {
    $v = (int) $views;
    if ($v >= 1000) {
      $k = round($v / 1000, 1);
      return rtrim(rtrim(number_format($k, 1, '.', ''), '0'), '.') . 'K lượt xem';
    }
    return number_format($v) . ' lượt xem';
  }

  private static function formatDate(?string $dt): string {
    $ts = $dt ? strtotime($dt) : false;
    return $ts ? date('d/m/Y', $ts) : date('d/m/Y');
  }

  private static function prepareArticle(array $row): array {
    $row['image_url']      = self::resolveNewsImg($row['image'] ?? '');
    $row['views_formatted'] = self::formatViews($row['views'] ?? 0);
    $row['date_formatted']  = self::formatDate($row['published_at'] ?? '');
    return $row;
  }

  public function index() {
    $category = trim($_GET['category'] ?? 'all');
    $keyword  = trim($_GET['q'] ?? '');
    $showAll  = isset($_GET['all']) && $_GET['all'] === '1';

    $newsModel = new NewsModel();
    $articles  = $newsModel->getNews($category, $keyword);

    $mainArticle = !empty($articles[0]) ? self::prepareArticle($articles[0]) : null;
    $excludeId   = isset($mainArticle['id']) ? (int) $mainArticle['id'] : null;

    $rawTrending  = $newsModel->getTrendingNews(4, $excludeId);
    $trendingNews = array_map([self::class, 'prepareArticle'], $rawTrending);

    $limitLatest   = $showAll ? 0 : 6;
    $rawLatest     = $newsModel->getLatestNews($category, $limitLatest, []);
    $latestArticles = array_map([self::class, 'prepareArticle'], $rawLatest);

    require_once __DIR__ . '/../view/home/news.php';
  }

  public function detail() {
    $rawId = trim((string) ($_GET['id'] ?? ''));
    $newsModel = new NewsModel();
    $rawItem = null;

    if ($rawId !== '') {
        if (method_exists($newsModel, 'getNewsById')) {
        $rawItem = $newsModel->getNewsById($rawId);
        } elseif (method_exists($newsModel, 'getById')) {
        $rawItem = $newsModel->getById($rawId);
        }
    }

    if (empty($rawItem) && $rawId !== '' && method_exists($newsModel, 'getNews')) {
        foreach ((array) $newsModel->getNews('all', '') as $row) {
        if ((string) ($row['id'] ?? '') === $rawId || (int) ($row['id'] ?? 0) === (int) $rawId) {
            $rawItem = $row;
            break;
        }
        }
    }

    $article = !empty($rawItem) ? self::prepareArticle($rawItem) : null;

    $relatedArticles = [];
    if (method_exists($newsModel, 'getNews')) {
        foreach ((array) $newsModel->getNews('all', '') as $item) {
        $itemId = (string) ($item['id'] ?? '');
        if ($itemId !== '' && $itemId !== $rawId && !empty($item)) {
            $relatedArticles[] = self::prepareArticle($item);
        }
        }
    }
    $relatedArticles = array_slice($relatedArticles, 0, 3);

    require_once 'view/home/news-detail.php';
    }
}
?>
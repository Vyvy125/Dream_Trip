<link rel="stylesheet" href="public/css/news-index.css">

<?php
$curCategory    = trim($_GET['category'] ?? 'all');
$mainArticle    =$mainArticle ?? null;
$trendingNews   =$trendingNews ?? [];
$latestArticles =$latestArticles ?? [];
$showAll        = !empty($showAll);

$slideDir = __DIR__ . '/../../public/images/slide';$heroBg   = 'public/images/banners/home-banner.jpg';
if (is_dir($slideDir)) {
  foreach (scandir($slideDir) as$f) {
    if ($f !== '.' &&$f !== '..' && preg_match('/\.(jpg|jpeg|png|webp)$/i', $f)) {
      $heroBg = 'public/images/slide/' . rawurlencode($f);
      break;
    }
  }
}

$navCategories = [
  ['key' => 'all',                  'label' => 'Tất cả',               'icon' => 'fa-table-cells-large'],
  ['key' => 'Điểm đến',             'label' => 'Điểm đến',             'icon' => 'fa-location-dot'],
  ['key' => 'Kinh nghiệm du lịch',  'label' => 'Kinh nghiệm du lịch',  'icon' => 'fa-suitcase-rolling'],
  ['key' => 'Ẩm thực',              'label' => 'Ẩm thực',              'icon' => 'fa-utensils'],
  ['key' => 'Sự kiện',              'label' => 'Sự kiện',              'icon' => 'fa-calendar-days'],
  ['key' => 'Ưu đãi',               'label' => 'Ưu đãi',               'icon' => 'fa-tag'],
];

$viewAllUrl = 'index.php?' . http_build_query([
  'controller' => 'News',
  'action'     => 'index',
  'category'   => $curCategory,
  'all'        => $showAll ? '0' : '1',
]);
?>

<div class="news-page">
  <!-- HERO BANNER -->
  <section
    class="news-hero"
    style="background-image: linear-gradient(90deg, rgba(235, 248, 255, 0.88) 0%, rgba(235, 248, 255, 0.25) 55%, rgba(15, 53, 135, 0.08) 100%), url('<?= htmlspecialchars($heroBg) ?>');"
  >
    <div class="news-hero__inner">
      <div class="news-hero__content">
        <h1 class="news-hero__title">Tin tức du lịch</h1>
        <p class="news-hero__subtitle">
          Cập nhật xu hướng, chia sẻ kinh nghiệm,<br>
          khám phá Việt Nam cùng DREAMTRIP!
        </p>
        <span class="news-hero__wave" aria-hidden="true"></span>
      </div>
    </div>
  </section>

  <!-- KHUNG NỘI DUNG CHÍNH ĐỒNG BỘ LỀ TRÁI/PHẢI -->
  <div class="news-page__inner">
    <!-- THANH DANH MỤC 6 NÚT ĐỀU NHAU -->
    <nav class="news-cats" id="newsCatsNav" aria-label="Danh mục tin tức">
      <?php foreach ($navCategories as$cat): ?>
        <?php
          $isActive = ($curCategory === $cat['key']);$url = 'index.php?' . http_build_query([
            'controller' => 'News',
            'action'     => 'index',
            'category'   => $cat['key'],
          ]);
        ?>
        <a
          href="<?= htmlspecialchars($url) ?>"
          class="news-cat-pill <?= $isActive ? 'is-active' : '' ?>"
          data-category="<?= htmlspecialchars($cat['key']) ?>"
        >
          <i class="fa-solid <?= htmlspecialchars($cat['icon']) ?>"></i>
          <span><?= htmlspecialchars($cat['label']) ?></span>
        </a>
      <?php endforeach; ?>
    </nav>

    <!-- BÀI VIẾT LỚN + TIN TỨC NỔI BẬT -->
    <section class="news-showcase" id="newsShowcase" aria-label="Tin tức nổi bật">
      <?php if ($mainArticle): ?>
        <article class="news-lead-card">
          <div class="news-lead-card__media">
            <span class="news-lead-card__badge">
              <?= htmlspecialchars((string) ($mainArticle['category'] ?? 'Điểm đến')) ?>
            </span>
            <img
              src="<?= htmlspecialchars((string) ($mainArticle['image_url'] ?? 'public/images/tours/halong.jpg')) ?>"
              alt="<?= htmlspecialchars((string) ($mainArticle['title'] ?? '')) ?>"
            >
          </div>

          <div class="news-lead-card__body">
            <h2 class="news-lead-card__title">
              <?= htmlspecialchars((string) ($mainArticle['title'] ?? '')) ?>
            </h2>

            <p class="news-lead-card__summary">
              <?= htmlspecialchars((string) ($mainArticle['summary'] ?? '')) ?>
            </p>

            <div class="news-lead-card__footer">
              <div class="news-lead-card__stats">
                <span>
                  <i class="fa-regular fa-calendar"></i>
                  <?= htmlspecialchars((string) ($mainArticle['date_formatted'] ?? '')) ?>
                </span>
                <span>
                  <i class="fa-regular fa-eye"></i>
                  <?= htmlspecialchars((string) ($mainArticle['views_formatted'] ?? '0 lượt xem')) ?>
                </span>
              </div>

              <a
                href="index.php?controller=News&action=detail&id=<?= (int) ($mainArticle['id'] ?? 0) ?>"
                class="news-read-more"
              >
                <span>Đọc thêm</span>
                <i class="fa-solid fa-arrow-right"></i>
              </a>
            </div>
          </div>
        </article>
      <?php else: ?>
        <div class="news-lead-empty">
          Chưa có bài viết nào trong danh mục này.
        </div>
      <?php endif; ?>

      <aside class="news-trending-box">
        <h2 class="news-trending-box__title">
          <i class="fa-solid fa-fire"></i>
          <span>Tin tức nổi bật</span>
        </h2>

        <div class="news-trending-list">
          <?php foreach ($trendingNews as$item): ?>
            <a
              href="index.php?controller=News&action=detail&id=<?= (int) ($item['id'] ?? 0) ?>"
              class="news-trending-item"
            >
              <img
                src="<?= htmlspecialchars((string) ($item['image_url'] ?? 'public/images/tours/halong.jpg')) ?>"
                alt="<?= htmlspecialchars((string) ($item['title'] ?? '')) ?>"
                class="news-trending-item__thumb"
              >
              <div class="news-trending-item__info">
                <h3 class="news-trending-item__title">
                  <?= htmlspecialchars((string) ($item['title'] ?? '')) ?>
                </h3>
                <span class="news-trending-item__date">
                  <i class="fa-regular fa-calendar"></i>
                  <?= htmlspecialchars((string) ($item['date_formatted'] ?? '')) ?>
                </span>
              </div>
            </a>
          <?php endforeach; ?>
        </div>
      </aside>
    </section>

    <!-- BÀI VIẾT MỚI NHẤT -->
    <section class="news-latest" aria-label="Bài viết mới nhất">
      <div class="news-latest__header">
        <h2 class="news-latest__title">
          <i class="fa-regular fa-compass"></i>
          <span>Bài viết mới nhất</span>
        </h2>

        <a href="<?= htmlspecialchars($viewAllUrl) ?>" class="news-view-all">
          <span><?= $showAll ? 'Thu gọn' : 'Xem tất cả' ?></span>
          <i class="fa-solid fa-arrow-right"></i>
        </a>
      </div>

      <?php if (empty($latestArticles)): ?>
        <div class="news-latest__empty">
          Không có bài viết mới nhất trong danh mục này.
        </div>
      <?php else: ?>
        <div class="news-latest__grid <?= $curCategory !== 'all' ? 'is-filtered' : '' ?>">
          <?php foreach ($latestArticles as$post): ?>
            <?php
              $catName = (string) ($post['category'] ?? 'Điểm đến');
              $badgeClass = match ($catName) {
                'Ẩm thực'            => 'is-food',
                'Sự kiện'            => 'is-event',
                'Ưu đãi'             => 'is-promo',
                'Kinh nghiệm du lịch' => 'is-tip',
                default              => 'is-dest',
              };
              $postId = (int) ($post['id'] ?? 0);
            ?>
            <article class="news-post-card">
              <a
                href="index.php?controller=News&action=detail&id=<?= $postId ?>"
                class="news-post-card__media"
              >
                <span class="news-post-card__badge <?= $badgeClass ?>">
                  <?= htmlspecialchars($catName) ?>
                </span>
                <img
                  src="<?= htmlspecialchars((string) ($post['image_url'] ?? 'public/images/tours/halong.jpg')) ?>"
                  alt="<?= htmlspecialchars((string) ($post['title'] ?? '')) ?>"
                  loading="lazy"
                >
              </a>

              <div class="news-post-card__body">
                <h3 class="news-post-card__title">
                  <a href="index.php?controller=News&action=detail&id=<?= $postId ?>">
                    <?= htmlspecialchars((string) ($post['title'] ?? '')) ?>
                  </a>
                </h3>

                <div class="news-post-card__footer">
                  <div class="news-post-card__meta">
                    <span>
                      <i class="fa-regular fa-calendar"></i>
                      <?= htmlspecialchars((string) ($post['date_formatted'] ?? '')) ?>
                    </span>
                    <span>
                      <i class="fa-regular fa-eye"></i>
                      <?= htmlspecialchars((string) ($post['views_formatted'] ?? '0 lượt xem')) ?>
                    </span>
                  </div>

                  <a
                    href="index.php?controller=News&action=detail&id=<?= $postId ?>"
                    class="news-post-link"
                  >
                    <span>Đọc thêm</span>
                    <i class="fa-solid fa-arrow-right"></i>
                  </a>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  </div>
</div>
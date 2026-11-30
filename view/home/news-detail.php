<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$rawId     = trim((string) ($_GET['id'] ?? ''));
$nId       = (int) ($article['id'] ?? $rawId);
$nTitle    = (string) ($article['title'] ?? $article['name'] ?? 'Chi tiết bản tin');
$nCategory = (string) ($article['category'] ?? $article['category_name'] ?? 'Tin tức du lịch');
$nDate     = (string) ($article['created_at'] ?? $article['date'] ?? date('d/m/Y'));
$nAuthor   = (string) ($article['author'] ?? 'Ban biên tập DREAMTRIP');
$nViews    = (string) ($article['views'] ?? $article['view_count'] ?? '');
$nSummary  = (string) ($article['summary'] ?? $article['short_desc'] ?? '');
$nContent  = (string) ($article['content'] ?? $article['description'] ?? '');

$rawImg = trim((string) ($article['image_url'] ?? $article['image'] ?? ''));
if ($rawImg === '') {
  $nImg = 'public/images/tours/halong.jpg';
} elseif (preg_match('#^(https?://|public/)#i', $rawImg)) {
  $nImg = $rawImg;
} elseif (is_file(__DIR__ . '/../../public/images/news/' . $rawImg)) {
  $nImg = 'public/images/news/' . rawurlencode($rawImg);
} else {
  $nImg = 'public/images/tours/' . rawurlencode($rawImg);
}
?>

<section class="news-detail-section" data-news-id="<?= $nId > 0 ? $nId : htmlspecialchars($rawId) ?>">
  <div class="news-detail__inner">
    <div class="news-detail__topbar">
      <a href="index.php?controller=News&action=index" class="news-detail__back">
        <i class="fa-solid fa-arrow-left"></i>
        <span>Quay lại bảng tin</span>
      </a>

      <?php if ($nId > 0 || $rawId !== ''): ?>
        <span class="news-detail__badge-id">
          Bản tin #<?= htmlspecialchars($nId > 0 ? (string) $nId : $rawId) ?>
        </span>
      <?php endif; ?>
    </div>

    <?php if (empty($article)): ?>
      <div class="news-detail__card news-detail__card--empty">
        <div class="news-detail__empty-icon">
          <i class="fa-regular fa-newspaper"></i>
        </div>
        <h2>Không tìm thấy bản tin</h2>
        <p>Bản tin bạn đang tìm không tồn tại hoặc đã được gỡ bỏ.</p>
        <a href="index.php?controller=News&action=index" class="news-detail__cta-btn">
          <span>Xem tất cả tin tức</span>
          <i class="fa-solid fa-arrow-right"></i>
        </a>
      </div>
    <?php else: ?>
      <div class="news-detail__layout">
        <!-- CỘT CHÍNH: BẢNG TIN CHI TIẾT (GIỐNG CÁCH TRÌNH BÀY THÔNG TIN TOUR) -->
        <article class="news-detail__card">
          <div class="news-detail__thumb">
            <img
              src="<?= htmlspecialchars($nImg) ?>"
              alt="<?= htmlspecialchars($nTitle) ?>"
              loading="eager"
            >
            <span class="news-detail__category-chip">
              <i class="fa-solid fa-tag"></i>
              <?= htmlspecialchars($nCategory) ?>
            </span>
          </div>

          <div class="news-detail__body">
            <div class="news-detail__meta">
              <span><i class="fa-regular fa-calendar"></i> <?= htmlspecialchars($nDate) ?></span>
              <span><i class="fa-regular fa-user"></i> <?= htmlspecialchars($nAuthor) ?></span>
              <?php if ($nViews !== ''): ?>
                <span><i class="fa-regular fa-eye"></i> <?= htmlspecialchars($nViews) ?> lượt xem</span>
              <?php endif; ?>
            </div>

            <h1 class="news-detail__title"><?= htmlspecialchars($nTitle) ?></h1>

            <?php if ($nSummary !== ''): ?>
              <p class="news-detail__summary"><?= htmlspecialchars($nSummary) ?></p>
            <?php endif; ?>

            <div class="news-detail__content">
              <?php if (trim($nContent) !== ''): ?>
                <?= nl2br(htmlspecialchars($nContent)) ?>
              <?php else: ?>
                <p>
                  <?= htmlspecialchars($nSummary !== '' ? $nSummary : 'Thông tin chi tiết bản tin đang được cập nhật từ DREAMTRIP.') ?>
                </p>
              <?php endif; ?>
            </div>

            <div class="news-detail__actions">
              <a href="index.php?controller=Explore&action=index" class="news-detail__cta-btn">
                <i class="fa-solid fa-compass"></i>
                <span>Khám phá tour liên quan</span>
              </a>

              <button type="button" class="news-detail__share-btn" id="copyNewsLinkBtn">
                <i class="fa-solid fa-link"></i>
                <span>Sao chép liên kết</span>
              </button>
            </div>
          </div>
        </article>

        <!-- CỘT PHẢI: THÔNG TIN BẢN TIN & TIN KHÁC -->
        <aside class="news-detail__sidebar">
          <div class="news-info-box">
            <h2 class="news-info-box__title">
              <i class="fa-solid fa-circle-info"></i>
              <span>Thông tin bản tin</span>
            </h2>
            <ul class="news-info-box__list">
              <li>
                <span>Mã bản tin</span>
                <strong>#<?= htmlspecialchars($nId > 0 ? (string) $nId : $rawId) ?></strong>
              </li>
              <li>
                <span>Chuyên mục</span>
                <strong><?= htmlspecialchars($nCategory) ?></strong>
              </li>
              <li>
                <span>Ngày cập nhật</span>
                <strong><?= htmlspecialchars($nDate) ?></strong>
              </li>
              <li>
                <span>Nguồn</span>
                <strong><?= htmlspecialchars($nAuthor) ?></strong>
              </li>
            </ul>
          </div>

          <?php if (!empty($relatedArticles)): ?>
            <div class="news-related-box">
              <h2 class="news-related-box__title">
                <i class="fa-solid fa-fire"></i>
                <span>Tin tức khác</span>
              </h2>

              <div class="news-related-list">
                <?php foreach ($relatedArticles as $rel): ?>
                  <?php
                    $rId    = (int) ($rel['id'] ?? 0);
                    $rTitle = (string) ($rel['title'] ?? $rel['name'] ?? 'Bản tin');
                    $rDate  = (string) ($rel['created_at'] ?? $rel['date'] ?? '');
                    $rRaw   = trim((string) ($rel['image_url'] ?? $rel['image'] ?? ''));
                    $rImg   = $rRaw !== ''
                      ? (preg_match('#^(https?://|public/)#i', $rRaw)
                        ? $rRaw
                        : (is_file(__DIR__ . '/../../public/images/news/' . $rRaw)
                          ? 'public/images/news/' . rawurlencode($rRaw)
                          : 'public/images/tours/' . rawurlencode($rRaw)))
                      : 'public/images/tours/halong.jpg';
                  ?>
                  <a
                    href="index.php?controller=News&action=detail&id=<?= $rId ?>"
                    class="news-related-item"
                  >
                    <img
                      src="<?= htmlspecialchars($rImg) ?>"
                      alt="<?= htmlspecialchars($rTitle) ?>"
                      loading="lazy"
                    >
                    <div class="news-related-item__body">
                      <h3><?= htmlspecialchars($rTitle) ?></h3>
                      <?php if ($rDate !== ''): ?>
                        <span><i class="fa-regular fa-calendar"></i> <?= htmlspecialchars($rDate) ?></span>
                      <?php endif; ?>
                    </div>
                  </a>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endif; ?>
        </aside>
      </div>
    <?php endif; ?>
  </div>
</section>
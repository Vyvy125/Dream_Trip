<?php
if (session_status() === PHP_SESSION_NONE) {
  @session_start();
}

$curUserSession = is_array($_SESSION['user'] ?? null) ? $_SESSION['user'] : [];
$curUid         = (int) ($curUserSession['id'] ?? $_SESSION['user_id'] ?? 0);
$curEmail       = strtolower(trim((string) ($curUserSession['email'] ?? $_SESSION['email'] ?? '')));
$curUserKey     = $curUid > 0
  ? 'uid_' . $curUid
  : ($curEmail !== '' ? 'email_' . md5($curEmail) : 'guest');

$stats        = $stats ?? ['total' => 0, 'avg' => 0.0, 'breakdown' => []];
$reviews      = $reviews ?? [];
$topTours     = $topTours ?? [];
$curCategory  = $curCategory ?? 'all';
$starFilter   = $starFilter ?? null;
$curSort      = $curSort ?? 'newest';
$curPage      = $curPage ?? 1;
$totalPages   = $totalPages ?? 1;
$errorMsg     = $errorMsg ?? '';
$successMsg   = $successMsg ?? '';
$isLoggedIn   = !empty($isLoggedIn);

$allowedCategories = $allowedCategories ?? ($isLoggedIn ? ['all', 'mine'] : ['all']);
$formOld = $formOld ?? [
  'author_name' => '',
  'tour_name'   => '',
  'category'    => $isLoggedIn ? 'mine' : 'all',
  'rating'      => 5,
  'comment'     => '',
];

// Lấy danh sách ảnh slide của trang chủ
$slideDir   = __DIR__ . '/../../public/images/slide';
$slideFiles = [];
if (is_dir($slideDir)) {
  foreach (scandir($slideDir) as $f) {
    if ($f !== '.' && $f !== '..' && preg_match('/\.(jpg|jpeg|png|webp)$/i', $f)) {
      $slideFiles[] = 'public/images/slide/' . rawurlencode($f);
    }
  }
}
$heroSlides = !empty($slideFiles) ? $slideFiles : ['public/images/banners/home-banner.jpg'];
$firstSlide = $heroSlides[0];

$totalReviews = (int) ($stats['total'] ?? ($stats['total_reviews'] ?? 0));
$avgRating    = (float) ($stats['avg'] ?? ($stats['avg_rating'] ?? 0.0));
$breakdown    = $stats['breakdown'] ?? [];

$filterTabs = [
  ['key' => 'all', 'label' => 'Tất cả', 'icon' => 'fa-table-cells-large'],
];
if ($isLoggedIn) {
  $filterTabs[] = ['key' => 'mine', 'label' => 'Của tôi', 'icon' => 'fa-user'];
}

$buildUrl = static function (array $overrides = []) use ($curCategory, $starFilter, $curSort, $curPage): string {
  $q = [
    'controller' => 'Review',
    'action'     => 'index',
    'category'   => $overrides['category'] ?? $curCategory,
    'sort'       => $overrides['sort'] ?? $curSort,
    'page'       => $overrides['page'] ?? $curPage,
  ];
  $starVal = array_key_exists('star', $overrides) ? $overrides['star'] : $starFilter;
  if ($starVal !== null && $starVal !== 'all') {
    $q['star'] = (int) $starVal;
  }
  return 'index.php?' . http_build_query($q);
};
?>

<div class="rv-page" data-current-user-key="<?= htmlspecialchars($curUserKey, ENT_QUOTES, 'UTF-8') ?>">
  <!-- HERO SỬ DỤNG LẠI SLIDE TRANG CHỦ -->
  <section
    class="rv-hero"
    id="rvHeroSlide"
    data-slides="<?= htmlspecialchars(json_encode($heroSlides, JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8') ?>"
    style="background-image: linear-gradient(90deg, rgba(235, 248, 255, 0.88) 0%, rgba(235, 248, 255, 0.25) 55%, rgba(15, 53, 135, 0.08) 100%), url('<?= htmlspecialchars($firstSlide) ?>');"
  >
    <div class="rv-hero__inner">
      <div class="rv-hero__content">
        <h1 class="rv-hero__title">Đánh giá từ khách hàng</h1>
        <p class="rv-hero__subtitle">
          Cùng chia sẻ trải nghiệm,<br>
          lan tỏa hành trình tuyệt vời cùng DREAMTRIP!
        </p>
        <span class="rv-hero__wave" aria-hidden="true"></span>
      </div>
    </div>
  </section>

  <div class="rv-page__inner" id="rvMainContent">
    <?php if ($errorMsg !== ''): ?>
      <div class="rv-alert rv-alert--error"><?= htmlspecialchars($errorMsg) ?></div>
    <?php endif; ?>

    <?php if ($successMsg !== ''): ?>
      <div class="rv-alert rv-alert--success"><?= htmlspecialchars($successMsg) ?></div>
    <?php endif; ?>

    <!-- KHỐI TỔNG QUAN SAO + THANH VÀNG + QUOTE -->
    <section class="rv-summary-strip" aria-label="Tổng quan điểm đánh giá">
      <div class="rv-summary-box">
        <!-- Cột trái: Điểm lớn + Sao + Tổng số -->
        <div class="rv-score-col">
          <div class="rv-score-number">
            <i class="fa-solid fa-star"></i>
            <span id="rvAvgValue"><?= number_format($avgRating, 1) ?></span>
            <small>/5</small>
          </div>
          <div class="rv-score-stars" aria-label="<?= number_format($avgRating, 1) ?> trên 5 sao">
            <?php for ($i = 1; $i <= 5; $i++): ?>
              <?php
                if ($avgRating >= $i) {
                  $cls = 'fa-solid fa-star is-on';
                } elseif ($avgRating >= ($i - 0.5)) {
                  $cls = 'fa-solid fa-star-half-stroke is-on';
                } else {
                  $cls = 'fa-regular fa-star';
                }
              ?>
              <i class="<?= $cls ?>"></i>
            <?php endfor; ?>
          </div>
          <p class="rv-score-caption">
            (<span id="rvTotalCount"><?= $totalReviews ?></span> đánh giá)
          </p>
        </div>

        <!-- Cột giữa: 5 thanh vàng theo số sao -->
        <div class="rv-bars-col">
          <?php for ($s = 5; $s >= 1; $s--): ?>
            <?php
              $info = $breakdown[$s] ?? ['count' => 0, 'percent' => 0];
              $cnt  = (int) ($info['count'] ?? 0);
              $pct  = (int) ($info['percent'] ?? 0);
              $barUrl = ($starFilter === $s)
                ? $buildUrl(['star' => null, 'page' => 1]) . '#rvMainContent'
                : $buildUrl(['star' => $s, 'page' => 1]) . '#rvMainContent';
            ?>
            <a
              href="<?= htmlspecialchars($barUrl) ?>"
              class="rv-bar-item <?= $starFilter === $s ? 'is-active' : '' ?>"
              title="Lọc <?= $s ?> sao (<?= $cnt ?> đánh giá)"
            >
              <span class="rv-bar-name"><?= $s ?> sao</span>
              <span class="rv-bar-track">
                <span
                  class="rv-bar-gold"
                  data-star-bar="<?= $s ?>"
                  style="width: <?= $pct ?>%;"
                ></span>
              </span>
              <span class="rv-bar-pct" data-star-pct="<?= $s ?>"><?= $pct ?>%</span>
            </a>
          <?php endfor; ?>
        </div>

        <!-- Cột phải: Thẻ lời cảm ơn -->
        <div class="rv-quote-card">
          <span class="rv-quote-mark" aria-hidden="true">“</span>
          <p class="rv-quote-text">
            DREAMTRIP luôn mang đến những chuyến đi tuyệt vời! Cảm ơn các bạn rất nhiều!
          </p>
          <span class="rv-quote-author">— Khách hàng thân thiết</span>
          <img
            src="<?= htmlspecialchars($firstSlide) ?>"
            alt="Khoảnh khắc du lịch cùng DreamTrip"
            class="rv-quote-thumb"
          >
        </div>
      </div>
    </section>

    <!-- THANH LỌC CHUYÊN MỤC + SẮP XẾP -->
    <div class="rv-toolbar">
      <div class="rv-pills" role="tablist" aria-label="Lọc đánh giá">
        <?php foreach ($filterTabs as $tab): ?>
          <?php $isActive = ($curCategory === $tab['key'] && $starFilter === null); ?>
          <a
            href="<?= htmlspecialchars($buildUrl(['category' => $tab['key'], 'star' => null, 'page' => 1])) ?>#rvMainContent"
            class="rv-pill <?= $isActive ? 'is-active' : '' ?>"
          >
            <i class="fa-solid <?= htmlspecialchars($tab['icon']) ?>"></i>
            <span><?= htmlspecialchars($tab['label']) ?></span>
          </a>
        <?php endforeach; ?>
      </div>

      <form method="GET" action="index.php" class="rv-sort-wrap">
        <input type="hidden" name="controller" value="Review">
        <input type="hidden" name="action" value="index">
        <input type="hidden" name="category" value="<?= htmlspecialchars($curCategory) ?>">
        <?php if ($starFilter !== null): ?>
          <input type="hidden" name="star" value="<?= (int) $starFilter ?>">
        <?php endif; ?>
        <label for="rvSortSelect" class="sr-only">Sắp xếp</label>
        <select name="sort" id="rvSortSelect" class="rv-sort-select" onchange="this.form.submit()">
          <option value="newest" <?= $curSort === 'newest' ? 'selected' : '' ?>>Sắp xếp: Mới nhất</option>
          <option value="helpful" <?= $curSort === 'helpful' ? 'selected' : '' ?>>Sắp xếp: Hữu ích nhất</option>
          <option value="highest_star" <?= $curSort === 'highest_star' ? 'selected' : '' ?>>Sắp xếp: Sao cao nhất</option>
          <option value="lowest_star" <?= $curSort === 'lowest_star' ? 'selected' : '' ?>>Sắp xếp: Sao thấp nhất</option>
        </select>
      </form>
    </div>

    <!-- KHỐI NỘI DUNG CHÍNH: DANH SÁCH ĐÁNH GIÁ BÊN TRÁI + SIDEBAR BÊN PHẢI -->
    <div class="rv-main-grid">
      <section class="rv-feed" aria-label="Danh sách đánh giá của khách hàng">
        <?php if (empty($reviews)): ?>
          <div class="rv-empty-card">
            <?= $curCategory === 'mine'
              ? 'Bạn chưa có đánh giá nào. Hãy gửi đánh giá đầu tiên của bạn!'
              : 'Chưa có đánh giá nào cho bộ lọc này. Hãy là người đầu tiên gửi đánh giá!' ?>
          </div>
        <?php else: ?>
          <?php foreach ($reviews as $rv): ?>
            <?php
              $rvId     = (int) ($rv['id'] ?? 0);
              $rvRating = (float) ($rv['rating'] ?? 5.0);
              $fullStar = (int) round($rvRating);
            ?>
            <article class="rv-post-card">
              <div class="rv-post-card__avatar">
                <i class="fa-solid fa-user"></i>
              </div>

              <div class="rv-post-card__body">
                <div class="rv-post-card__head">
                  <div>
                    <div class="rv-post-card__author-line">
                      <strong class="rv-post-card__name">
                        <?= htmlspecialchars((string) ($rv['author_name'] ?? '')) ?>
                      </strong>
                      <span class="rv-verified-badge" title="Đã xác thực trải nghiệm">
                        <i class="fa-solid fa-check"></i>
                      </span>
                    </div>

                    <div class="rv-post-card__rating-row">
                      <span class="rv-mini-stars">
                        <?php for ($s = 1; $s <= 5; $s++): ?>
                          <i class="<?= $s <= $fullStar ? 'fa-solid fa-star is-on' : 'fa-regular fa-star' ?>"></i>
                        <?php endfor; ?>
                      </span>
                      <span class="rv-rating-num"><?= number_format($rvRating, 1) ?></span>
                    </div>
                  </div>

                  <span class="rv-post-card__date">
                    <?= htmlspecialchars((string) ($rv['date_formatted'] ?? '')) ?>
                  </span>
                </div>

                <p class="rv-post-card__text">
                  <?= nl2br(htmlspecialchars((string) ($rv['comment'] ?? ''))) ?>
                </p>

                <?php if (!empty($rv['image_list'])): ?>
                  <div class="rv-post-card__gallery">
                    <?php foreach (array_slice($rv['image_list'], 0, 3) as $imgSrc): ?>
                      <img
                        src="<?= htmlspecialchars((string) $imgSrc) ?>"
                        alt="<?= htmlspecialchars((string) ($rv['tour_name'] ?? 'Ảnh đánh giá')) ?>"
                        loading="lazy"
                      >
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>

                <?php $voted = !empty($rv['has_voted']); ?>
                <div class="rv-post-card__footer">
                  <button
                    type="button"
                    class="rv-helpful-btn <?= $voted ? 'is-liked is-voted' : '' ?>"
                    data-review-id="<?= $rvId ?>"
                    data-voted="<?= $voted ? '1' : '0' ?>"
                    <?= $voted ? 'disabled aria-pressed="true"' : 'aria-pressed="false"' ?>
                  >
                    <i class="fa-solid fa-thumbs-up"></i>
                    <span>Hữu ích</span>
                    <span class="rv-helpful-count">(<span class="js-helpful-num"><?= (int) ($rv['helpful_count'] ?? 0) ?></span>)</span>
                  </button>

                  <button
                    type="button"
                    class="rv-not-helpful-btn"
                    data-not-helpful-review-id="<?= $rvId ?>"
                    data-user-key="<?= htmlspecialchars($curUserKey, ENT_QUOTES, 'UTF-8') ?>"
                    aria-pressed="false"
                  >
                    <i class="fa-solid fa-thumbs-down"></i>
                    <span>Không hữu ích</span>
                  </button>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        <?php endif; ?>

        <!-- PHÂN TRANG -->
        <?php if ($totalPages > 1): ?>
          <nav class="rv-pagination" aria-label="Phân trang đánh giá">
            <a
              href="<?= htmlspecialchars($buildUrl(['page' => max(1, $curPage - 1)])) ?>#rvMainContent"
              class="rv-page-btn <?= $curPage <= 1 ? 'is-disabled' : '' ?>"
            >«</a>

            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
              <a
                href="<?= htmlspecialchars($buildUrl(['page' => $p])) ?>#rvMainContent"
                class="rv-page-btn <?= $p === $curPage ? 'is-active' : '' ?>"
              ><?= $p ?></a>
            <?php endfor; ?>

            <a
              href="<?= htmlspecialchars($buildUrl(['page' => min($totalPages, $curPage + 1)])) ?>#rvMainContent"
              class="rv-page-btn <?= $curPage >= $totalPages ? 'is-disabled' : '' ?>"
            >»</a>
          </nav>
        <?php endif; ?>
      </section>

      <!-- SIDEBAR BÊN PHẢI: TOUR ĐƯỢC ĐÁNH GIÁ CAO + CTA GỬI ĐÁNH GIÁ -->
      <aside class="rv-sidebar" aria-label="Tour được đánh giá cao và gửi đánh giá">
        <div class="rv-top-tours-card">
          <h2 class="rv-top-tours-title">
            <i class="fa-solid fa-trophy"></i>
            <span>Tour được đánh giá cao</span>
          </h2>

          <div class="rv-top-tours-list">
            <?php foreach ($topTours as $tour): ?>
              <?php $tStar = (int) round((float) $tour['avg_rating']); ?>
              <div class="rv-top-tour-item">
                <img
                  src="<?= htmlspecialchars($tour['image_url']) ?>"
                  alt="<?= htmlspecialchars($tour['tour_name']) ?>"
                  class="rv-top-tour-item__thumb"
                >
                <div class="rv-top-tour-item__info">
                  <h3 class="rv-top-tour-item__name"><?= htmlspecialchars($tour['tour_name']) ?></h3>
                  <div class="rv-top-tour-item__meta">
                    <span class="rv-mini-stars">
                      <?php for ($i = 1; $i <= 5; $i++): ?>
                        <i class="<?= $i <= $tStar ? 'fa-solid fa-star is-on' : 'fa-regular fa-star' ?>"></i>
                      <?php endfor; ?>
                    </span>
                    <strong><?= number_format((float) $tour['avg_rating'], 1) ?></strong>
                    <span>(<?= htmlspecialchars($tour['count_formatted']) ?>)</span>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="rv-cta-card">
          <div class="rv-cta-icon" aria-hidden="true">
            <i class="fa-solid fa-paper-plane"></i>
          </div>
          <h3 class="rv-cta-title">
            Bạn cũng có trải nghiệm<br>
            tuyệt vời cùng DREAMTRIP?
          </h3>
          <button type="button" class="rv-cta-btn" id="rvOpenFormBtn">
            <span>Gửi đánh giá ngay</span>
            <i class="fa-solid fa-arrow-right"></i>
          </button>
          <span class="rv-cta-heart" aria-hidden="true">
            <i class="fa-regular fa-heart"></i>
          </span>
        </div>

        <!-- FORM VIẾT ĐÁNH GIÁ LƯU VÀO DATABASE -->
        <div class="rv-write-box <?= $errorMsg !== '' ? 'is-open' : '' ?>" id="rvWriteBox">
          <h3 class="rv-write-title">Viết đánh giá của bạn</h3>

          <form method="POST" action="index.php?controller=Review&action=index" class="rv-write-form">
            <label class="rv-input-group">
              <span>Họ và tên *</span>
              <input
                type="text"
                name="author_name"
                required
                placeholder="Nhập tên của bạn"
                value="<?= htmlspecialchars((string) $formOld['author_name']) ?>"
              >
            </label>

            <label class="rv-input-group">
              <span>Tour / Điểm đến</span>
              <input
                type="text"
                name="tour_name"
                placeholder="Ví dụ: Hà Nội – Hạ Long 2N1Đ"
                value="<?= htmlspecialchars((string) $formOld['tour_name']) ?>"
              >
            </label>

            <label class="rv-input-group">
              <span>Chuyên mục</span>
              <select name="category">
                <?php foreach ($allowedCategories as $catOpt): ?>
                  <?php if ($catOpt === 'all') continue; ?>
                  <option value="<?= htmlspecialchars($catOpt) ?>" <?= $formOld['category'] === $catOpt ? 'selected' : '' ?>>
                    <?= $catOpt === 'mine' ? 'Của tôi' : htmlspecialchars($catOpt) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </label>

            <div class="rv-input-group">
              <span>Chọn số sao *</span>
              <div class="rv-star-picker" id="rvStarPicker">
                <?php $picked = (int) ($formOld['rating'] ?? 5); ?>
                <?php for ($r = 1; $r <= 5; $r++): ?>
                  <button
                    type="button"
                    class="rv-pick-star <?= $r <= $picked ? 'is-selected' : '' ?>"
                    data-value="<?= $r ?>"
                    aria-label="<?= $r ?> sao"
                  >
                    <i class="fa-solid fa-star"></i>
                  </button>
                <?php endfor; ?>
                <input type="hidden" name="rating" id="rvRatingValue" value="<?= $picked ?>">
                <span class="rv-pick-text" id="rvPickText"><?= $picked ?> sao</span>
              </div>
            </div>

            <label class="rv-input-group">
              <span>Nội dung đánh giá *</span>
              <textarea
                name="comment"
                rows="3"
                required
                placeholder="Chia sẻ trải nghiệm thực tế của bạn..."
              ><?= htmlspecialchars((string) $formOld['comment']) ?></textarea>
            </label>

            <button type="submit" class="rv-submit-btn">
              <span>Đăng đánh giá</span>
              <i class="fa-solid fa-check"></i>
            </button>
          </form>
        </div>
      </aside>
    </div>
  </div>
</div>

<script>
(() => {
  const PREFIX = 'dreamtrip_not_helpful_only_v1:';

  function getUserSet(userKey) {
    const key = PREFIX + (userKey || 'guest');
    try {
      const raw = window.localStorage.getItem(key);
      const arr = raw ? JSON.parse(raw) : [];
      return {
        key,
        ids: new Set(Array.isArray(arr) ? arr.map(String) : []),
      };
    } catch (_) {
      return { key, ids: new Set() };
    }
  }

  function saveUserSet(key, idSet) {
    try {
      window.localStorage.setItem(key, JSON.stringify(Array.from(idSet)));
    } catch (_) {}
  }

  function syncBtn(btn) {
    const rvId = String(btn.dataset.notHelpfulReviewId || '').trim();
    const pageEl = btn.closest('.rv-page');
    const userKey = String(btn.dataset.userKey || pageEl?.dataset.currentUserKey || 'guest').trim();
    if (!rvId) return;

    const { ids } = getUserSet(userKey);
    const active = ids.has(rvId);

    btn.classList.toggle('is-not-helpful', active);
    btn.classList.toggle('is-active', active);
    btn.setAttribute('aria-pressed', active ? 'true' : 'false');
  }

  function initAll() {
    document.querySelectorAll('.rv-not-helpful-btn').forEach(syncBtn);
  }

  document.addEventListener('click', (e) => {
    const btn = e.target.closest('.rv-not-helpful-btn');
    if (!btn) return;

    e.preventDefault();
    e.stopImmediatePropagation();

    const rvId = String(btn.dataset.notHelpfulReviewId || '').trim();
    const pageEl = btn.closest('.rv-page');
    const userKey = String(btn.dataset.userKey || pageEl?.dataset.currentUserKey || 'guest').trim();
    if (!rvId) return;

    const { key, ids } = getUserSet(userKey);
    if (ids.has(rvId)) {
      ids.delete(rvId);
    } else {
      ids.add(rvId);
    }

    saveUserSet(key, ids);
    syncBtn(btn);
  }, true);

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAll);
  } else {
    initAll();
  }
})();
</script>

<script src="public/js/handleReviewPage.js"></script>
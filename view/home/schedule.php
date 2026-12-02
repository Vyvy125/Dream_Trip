<?php
if (!function_exists('scheduleShortDuration')) {
  function scheduleShortDuration(string $duration): string {
    $lower = mb_strtolower(trim($duration), 'UTF-8');
    if (preg_match('/(\d+)\s*ngày?\s*(\d+)\s*đêm?/u', $lower, $m)) {
      return $m[1] . 'N' . $m[2] . 'Đ';
    }
    return $duration !== '' ? $duration : '3N2Đ';
  }
}

if (!function_exists('scheduleBuildUrl')) {
  function scheduleBuildUrl(array $overrides = []): string {
    $query = [
      'controller' => $_GET['controller'] ?? 'Schedule',
      'action'     => $_GET['action'] ?? 'index',
      'duration'   => $_GET['duration'] ?? 'all',
      'price'      => $_GET['price'] ?? 'all',
      'type'       => $_GET['type'] ?? '',
    ];
    if (isset($_GET['view']) && $_GET['view'] === 'all') {
      $query['view'] = 'all';
    }
    if (isset($_GET['fav_first']) && $_GET['fav_first'] === '1') {
      $query['fav_first'] = '1';
    }
    foreach ($overrides as $k => $v) {
      if ($v === '' || $v === null) {
        unset($query[$k]);
      } else {
        $query[$k] = $v;
      }
    }
    return 'index.php?' . http_build_query($query);
  }
}

if (session_status() === PHP_SESSION_NONE) {
  @session_start();
}

$favUserId = (int) ($_SESSION['user']['id'] ?? $_SESSION['user_id'] ?? 0);
$isLoggedIn = $isLoggedIn ?? ($favUserId > 0);

if (!isset($userFavoriteIds) || !is_array($userFavoriteIds)) {
  $userFavoriteIds = [];
  if ($favUserId > 0) {
    if (!class_exists('FavoriteModel') && is_file(__DIR__ . '/../../model/FavoriteModel.php')) {
      require_once __DIR__ . '/../../model/FavoriteModel.php';
    }
    if (class_exists('FavoriteModel')) {
      $favModel = new FavoriteModel();
      $userFavoriteIds = (array) $favModel->getFavoriteTourIdsByUser($favUserId);
    }
  }
}

$favoriteIdMap = [];
foreach ($userFavoriteIds as $fid) {
  $favoriteIdMap[(int) $fid] = true;
}

$currentRequestUri = $_SERVER['REQUEST_URI'] ?? 'index.php?controller=Schedule&action=index';
if (!is_string($currentRequestUri) || $currentRequestUri === '' || preg_match('#^(https?:)?//#i', $currentRequestUri)) {
  $currentRequestUri = 'index.php?controller=Schedule&action=index';
}

$featuredSchedules = $featuredSchedules ?? [];
$favoriteSchedules = $favoriteSchedules ?? [];
$curDuration       = $_GET['duration'] ?? 'all';
$curPrice          = $_GET['price'] ?? 'all';
$curType           = $_GET['type'] ?? '';
$viewAll           = (($_GET['view'] ?? '') === 'all');
$swapFavFirst      = (($_GET['fav_first'] ?? '') === '1');

$featuredBadges = ['Gợi ý', 'Hot', 'Mới'];
$favoriteBadges = ['Bán chạy', 'Ưu đãi', 'Gia đình'];
$ratings        = ['4.9 (1.2k)', '4.9 (850)', '4.8 (720)', '4.8 (640)', '4.9 (520)', '4.8 (480)'];

$renderFeaturedBlock = static function () use (
  $viewAll,
  $featuredSchedules,
  $favoriteIdMap,
  $featuredBadges,
  $ratings,
  $currentRequestUri
): void {
  ?>
  <section class="schedule-block">
    <div class="schedule-block__header">
      <h2 class="schedule-block__title">
        <i class="fa-solid fa-compass"></i>
        <span><?= $viewAll ? 'Tất cả lịch trình' : 'Các lịch trình nổi bật' ?></span>
      </h2>
      <a
        href="<?= htmlspecialchars(scheduleBuildUrl(['view' => $viewAll ? '' : 'all'])) ?>"
        class="schedule-block__more"
      >
        <span><?= $viewAll ? 'Thu gọn' : 'Xem tất cả' ?></span>
        <i class="fa-solid fa-arrow-right"></i>
      </a>
    </div>

    <div class="schedule-grid">
      <?php foreach ($featuredSchedules as $i => $tour): ?>
        <?php
          $tourId = (int) ($tour['id'] ?? 0);
          $isFav = $tourId > 0 && isset($favoriteIdMap[$tourId]);
          $imgName = trim($tour['image'] ?? '');
          $imgSrc = $imgName !== ''
            ? 'public/images/tours/' . rawurlencode($imgName)
            : 'public/images/tours/halong.jpg';
          $badge = $featuredBadges[$i % count($featuredBadges)];
          $rating = $ratings[$i % count($ratings)];
          $desc = trim($tour['description'] ?? '');
          if ($desc === '') {
            $desc = 'Hành trình tham quan và trải nghiệm hấp dẫn cùng DREAMTRIP.';
          }
        ?>
        <article class="schedule-card">
          <div class="schedule-card__media">
            <span class="schedule-card__badge"><?= htmlspecialchars($badge) ?></span>
            <form
              method="POST"
              action="index.php?controller=Tour&action=toggleFavorite"
              class="schedule-fav-form"
              style="display:inline;"
            >
              <input type="hidden" name="tour_id" value="<?= $tourId ?>">
              <input type="hidden" name="return_url" value="<?= htmlspecialchars($currentRequestUri, ENT_QUOTES, 'UTF-8') ?>">
              <button
                type="submit"
                class="schedule-card__fav js-fav-btn <?= $isFav ? 'is-liked is-active' : '' ?>"
                aria-label="Lưu lịch trình"
                onclick="this.classList.toggle('is-liked'); this.classList.toggle('is-active');"
              >
                <i class="<?= $isFav ? 'fa-solid' : 'fa-regular' ?> fa-heart"></i>
              </button>
            </form>
            <img
              src="<?= htmlspecialchars($imgSrc) ?>"
              alt="<?= htmlspecialchars($tour['title'] ?? '') ?>"
              loading="lazy"
            >
          </div>

          <div class="schedule-card__body">
            <h3 class="schedule-card__title">
              <?= htmlspecialchars($tour['title'] ?? '') ?>
            </h3>

            <div class="schedule-card__meta">
              <span><i class="fa-regular fa-calendar"></i> <?= htmlspecialchars(scheduleShortDuration($tour['duration'] ?? '')) ?></span>
              <span><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($tour['departure_location'] ?? 'Việt Nam') ?></span>
              <span class="schedule-card__rating"><i class="fa-solid fa-star"></i> <?= htmlspecialchars($rating) ?></span>
            </div>

            <p class="schedule-card__desc">
              <?= htmlspecialchars($desc) ?>
            </p>

            <div class="schedule-card__footer">
              <div class="schedule-card__price-wrap">
                <span class="schedule-card__price-label">Từ</span>
                <span class="schedule-card__price">
                  <?= number_format((float) ($tour['price'] ?? 0), 0, ',', '.') . 'đ' ?>
                </span>
              </div>

              <a
                href="index.php?controller=Tour&action=detail&id=<?= $tourId ?>"
                class="schedule-card__btn"
              >
                <span>Xem lịch trình</span>
                <i class="fa-solid fa-arrow-right"></i>
              </a>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </section>
  <?php
};

$renderFavoriteBlock = static function () use (
  $viewAll,
  $isLoggedIn,
  $favoriteSchedules,
  $favoriteIdMap,
  $favoriteBadges,
  $ratings,
  $currentRequestUri
): void {
  if ($viewAll || !$isLoggedIn) {
    return;
  }
  ?>
  <section class="schedule-block" id="favoriteSchedules">
    <div class="schedule-block__header">
      <h2 class="schedule-block__title">
        <i class="fa-solid fa-crown"></i>
        <span>Lịch trình được yêu thích</span>
      </h2>
    </div>

    <?php if (empty($favoriteSchedules)): ?>
      <div class="schedule-empty-fav" style="background:#ffffff;border:1px solid #e7eef7;border-radius:16px;padding:28px 20px;text-align:center;color:#475569;box-shadow:0 8px 20px rgba(15,23,42,0.04);">
        <i class="fa-regular fa-heart" style="font-size:26px;color:#94a3b8;margin-bottom:8px;display:block;"></i>
        <p style="margin:0;font-size:14.5px;font-weight:600;color:#334155;">Bạn chưa có tour yêu thích nào</p>
      </div>
    <?php else: ?>
      <div class="schedule-grid">
        <?php foreach ($favoriteSchedules as $i => $tour): ?>
          <?php
            $tourId = (int) ($tour['id'] ?? 0);
            $isFav = $tourId > 0 && isset($favoriteIdMap[$tourId]);
            $imgName = trim($tour['image'] ?? '');
            $imgSrc = $imgName !== ''
              ? 'public/images/tours/' . rawurlencode($imgName)
              : 'public/images/tours/halong.jpg';
            $badge = $favoriteBadges[$i % count($favoriteBadges)];
            $rating = $ratings[($i + 3) % count($ratings)];
            $desc = trim($tour['description'] ?? '');
            if ($desc === '') {
              $desc = 'Lịch trình tối ưu trải nghiệm, phù hợp nghỉ dưỡng và khám phá.';
            }
          ?>
          <article class="schedule-card">
            <div class="schedule-card__media">
              <span class="schedule-card__badge"><?= htmlspecialchars($badge) ?></span>
              <form
                method="POST"
                action="index.php?controller=Tour&action=toggleFavorite"
                class="schedule-fav-form"
                style="display:inline;"
              >
                <input type="hidden" name="tour_id" value="<?= $tourId ?>">
                <input type="hidden" name="return_url" value="<?= htmlspecialchars($currentRequestUri, ENT_QUOTES, 'UTF-8') ?>">
                <button
                  type="submit"
                  class="schedule-card__fav js-fav-btn <?= $isFav ? 'is-liked is-active' : '' ?>"
                  aria-label="Lưu lịch trình"
                  onclick="this.classList.toggle('is-liked'); this.classList.toggle('is-active');"
                >
                  <i class="<?= $isFav ? 'fa-solid' : 'fa-regular' ?> fa-heart"></i>
                </button>
              </form>
              <img
                src="<?= htmlspecialchars($imgSrc) ?>"
                alt="<?= htmlspecialchars($tour['title'] ?? '') ?>"
                loading="lazy"
              >
            </div>

            <div class="schedule-card__body">
              <h3 class="schedule-card__title">
                <?= htmlspecialchars($tour['title'] ?? '') ?>
              </h3>

              <div class="schedule-card__meta">
                <span><i class="fa-regular fa-calendar"></i> <?= htmlspecialchars(scheduleShortDuration($tour['duration'] ?? '')) ?></span>
                <span><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($tour['departure_location'] ?? 'Việt Nam') ?></span>
                <span class="schedule-card__rating"><i class="fa-solid fa-star"></i> <?= htmlspecialchars($rating) ?></span>
              </div>

              <p class="schedule-card__desc">
                <?= htmlspecialchars($desc) ?>
              </p>

              <div class="schedule-card__footer">
                <div class="schedule-card__price-wrap">
                  <span class="schedule-card__price-label">Từ</span>
                  <span class="schedule-card__price">
                    <?= number_format((float) ($tour['price'] ?? 0), 0, ',', '.') . 'đ' ?>
                  </span>
                </div>

                <a
                  href="index.php?controller=Tour&action=detail&id=<?= $tourId ?>"
                  class="schedule-card__btn"
                >
                  <span>Xem lịch trình</span>
                  <i class="fa-solid fa-arrow-right"></i>
                </a>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
  <?php
};
?>

<?php
$curDestination = $_GET['destination'] ?? '';
$curTimeRange   = $_GET['duration'] ?? 'all';
$curGuests      = $_GET['guests'] ?? '1';
$curBudget      = $_GET['price'] ?? 'all';
?>

<section class="hero-slide">
  <div class="hero-overlay"></div>

  <div class="hero-content">
    <h1 class="hero-title">
      Khám phá thế giới<br>
      <span>Cùng DREAMTRIP</span>
    </h1>
    <p class="hero-subtitle">Những hành trình tuyệt vời đang chờ bạn!</p>

    <!-- Thanh tìm kiếm tour -->
    <form class="search-bar" action="index.php" method="GET">
      <input type="hidden" name="controller" value="Explore">
      <input type="hidden" name="action" value="index">

      <div class="search-field custom-select" data-name="departure">
        <label><i class="fa-solid fa-location-dot"></i> Điểm khởi hành</label>
        <input type="hidden" name="departure" value="">

        <button type="button" class="custom-select-trigger">
          <span class="selected-text">Chọn nơi đi</span>
          <i class="fa-solid fa-chevron-down"></i>
        </button>

        <ul class="custom-select-dropdown"></ul>
      </div>

      <div class="search-divider"></div>

      <div class="search-field custom-select" data-name="destination">
        <label><i class="fa-solid fa-location-dot"></i> Điểm đến</label>
        <input type="hidden" name="destination" value="">

        <button type="button" class="custom-select-trigger">
          <span class="selected-text">Chọn điểm đến</span>
          <i class="fa-solid fa-chevron-down"></i>
        </button>

        <ul class="custom-select-dropdown"></ul>
      </div>

      <div class="search-divider"></div>

      <div class="search-field custom-datepicker" id="departDatePicker">
        <label><i class="fa-regular fa-calendar"></i> Ngày khởi hành</label>
        <input type="hidden" name="depart_date" id="departDateValue" value="">

        <button type="button" class="datepicker-trigger">
          <span class="datepicker-display">Chọn ngày</span>
          <i class="fa-solid fa-chevron-down"></i>
        </button>

        <div class="datepicker-popup">
          <div class="datepicker-header">
            <button type="button" class="dp-nav dp-prev" aria-label="Tháng trước">
              <i class="fa-solid fa-chevron-left"></i>
            </button>
            <div class="dp-month-pill">
              <span class="dp-month-label"></span>
            </div>
            <button type="button" class="dp-nav dp-next" aria-label="Tháng sau">
              <i class="fa-solid fa-chevron-right"></i>
            </button>
          </div>

          <div class="dp-weekdays">
            <span>Th 2</span>
            <span>Th 3</span>
            <span>Th 4</span>
            <span>Th 5</span>
            <span>Th 6</span>
            <span>Th 7</span>
            <span class="is-sunday">CN</span>
          </div>

          <div class="dp-days"></div>
        </div>
      </div>

      <div class="search-divider"></div>

      <div class="search-field custom-select" data-name="guests">
        <label><i class="fa-solid fa-user-group"></i> Số lượng khách</label>
        <input type="hidden" name="guests" value="1">

        <button type="button" class="custom-select-trigger">
          <span class="selected-text">1 người</span>
          <i class="fa-solid fa-chevron-down"></i>
        </button>

        <ul class="custom-select-dropdown"></ul>
      </div>

      <button type="submit" class="btn-search-tour">
        <i class="fa-solid fa-magnifying-glass"></i>
        <span>Tìm kiếm tour</span>
      </button>
    </form>
  </div>
</section>

<div class="schedule-page">
  <div class="schedule-page__inner">
    <!-- CỘT TRÁI -->
    <div class="schedule-main">
      <?php if ($swapFavFirst): ?>
        <?php $renderFavoriteBlock(); ?>
        <?php $renderFeaturedBlock(); ?>
      <?php else: ?>
        <?php $renderFeaturedBlock(); ?>
        <?php $renderFavoriteBlock(); ?>
      <?php endif; ?>
    </div>

    <!-- CỘT PHẢI: BỘ LỌC NHANH -->
    <aside class="schedule-sidebar">
      <div class="quick-filter-card">
        <h3 class="quick-filter__title">
          <i class="fa-solid fa-filter"></i>
          <span>Bộ lọc nhanh</span>
        </h3>

        <div class="quick-filter__group">
          <div class="quick-filter__label">Thời gian</div>
          <div class="quick-filter__chips">
            <?php
              $durations = [
                'all' => 'Tất cả',
                '1-3' => '1-3 ngày',
                '4-7' => '4-7 ngày',
                '>7'  => '> 7 ngày',
              ];
              foreach ($durations as $k => $lbl):
            ?>
              <a
                href="<?= htmlspecialchars(scheduleBuildUrl(['duration' => $k])) ?>"
                class="filter-chip <?= $curDuration === $k ? 'is-active' : '' ?>"
              >
                <?= htmlspecialchars($lbl) ?>
              </a>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="quick-filter__group">
          <div class="quick-filter__label">Mức giá</div>
          <div class="quick-filter__chips">
            <?php
              $prices = [
                'all'      => 'Tất cả',
                'under-5m' => 'Dưới 5tr',
                '5m-10m'   => '5tr - 10tr',
                'over-10m' => 'Trên 10tr',
              ];
              foreach ($prices as $k => $lbl):
            ?>
              <a
                href="<?= htmlspecialchars(scheduleBuildUrl(['price' => $k])) ?>"
                class="filter-chip <?= $curPrice === $k ? 'is-active' : '' ?>"
              >
                <?= htmlspecialchars($lbl) ?>
              </a>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="quick-filter__group">
          <div class="quick-filter__label">Loại tour</div>
          <div class="quick-filter__types">
            <?php
              $types = [
                ['key' => 'domestic', 'label' => 'Trong nước',     'img' => 'public/images/tours/halong.jpg'],
                ['key' => 'family',   'label' => 'Tour gia đình',  'img' => 'public/images/tours/phuquoc.jpg'],
                ['key' => 'resort',   'label' => 'Tour nghỉ dưỡng','img' => 'public/images/tours/nhatrang.jpg'],
              ];
              foreach ($types as $t):
                $activeType = ($curType === $t['key']);
                $nextType = $activeType ? '' : $t['key'];
            ?>
              <a
                href="<?= htmlspecialchars(scheduleBuildUrl(['type' => $nextType])) ?>"
                class="filter-type-card <?= $activeType ? 'is-active' : '' ?>"
              >
                <img src="<?= htmlspecialchars($t['img']) ?>" alt="<?= htmlspecialchars($t['label']) ?>" loading="lazy">
                <span><?= htmlspecialchars($t['label']) ?></span>
              </a>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </aside>
  </div>
</div>

<script>
(() => {
  const SCROLL_KEY = 'dt_schedule_quick_filter_scroll_y';

  const navEntry = performance.getEntriesByType && performance.getEntriesByType('navigation')[0];
  const isBrowserReload = navEntry
    ? navEntry.type === 'reload'
    : (performance.navigation && performance.navigation.type === 1);

  if (isBrowserReload) {
    sessionStorage.removeItem(SCROLL_KEY);
    if ('scrollRestoration' in history) {
      history.scrollRestoration = 'manual';
    }
    window.scrollTo(0, 0);
    return;
  }

  const savedY = sessionStorage.getItem(SCROLL_KEY);
  if (savedY !== null) {
    sessionStorage.removeItem(SCROLL_KEY);
    const targetY = parseInt(savedY, 10);
    if (!Number.isNaN(targetY) && targetY > 0) {
      if ('scrollRestoration' in history) {
        history.scrollRestoration = 'manual';
      }
      const restore = () => window.scrollTo({ top: targetY, left: 0, behavior: 'instant' });
      restore();
      requestAnimationFrame(restore);
      window.addEventListener('load', restore, { once: true });
    }
  }

  document.addEventListener('click', (e) => {
    const filterLink = e.target.closest('.quick-filter-card a, .filter-chip, .filter-type-card');
    if (!filterLink) return;
    const currentY = Math.round(window.scrollY || window.pageYOffset || document.documentElement.scrollTop || 0);
    sessionStorage.setItem(SCROLL_KEY, String(currentY));
  }, true);
})();
</script>
<?php
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

$favIds = $userFavoriteIds ?? [];
if (empty($favIds)) {
  $favUid = (int) ($_SESSION['user']['id'] ?? $_SESSION['user_id'] ?? 0);
  if ($favUid > 0) {
    if (!class_exists('FavoriteModel') && is_file(__DIR__ . '/../../model/FavoriteModel.php')) {
      require_once __DIR__ . '/../../model/FavoriteModel.php';
    }
    if (class_exists('FavoriteModel')) {
      $favIds = (new FavoriteModel())->getFavoriteTourIdsByUser($favUid);
    }
  }
}
$favMap = [];
foreach ($favIds as $fid) {
  $favMap[(int) $fid] = true;
}

$currentUrl = $_SERVER['REQUEST_URI'] ?? 'index.php?controller=Explore&action=index';
if (!is_string($currentUrl) || $currentUrl === '' || preg_match('#^(https?:)?//#i', $currentUrl)) {
  $currentUrl = 'index.php?controller=Explore&action=index';
}

// Gom dữ liệu tour cho trang index
$rawTourPool = [];
if (!empty($allToursList) && is_array($allToursList)) {
  $rawTourPool = $allToursList;
} elseif (!empty($tours) && is_array($tours)) {
  $rawTourPool = $tours;
} else {
  foreach ([$featuredTours ?? [], $popularTours ?? [], $suggestedTours ?? []] as $bucket) {
    if (is_array($bucket)) {
      foreach ($bucket as $item) {
        if (is_array($item)) {
          $rawTourPool[] = $item;
        }
      }
    }
  }
}

// Khử trùng theo id và chuẩn hóa vùng miền
$uniqueTours = [];
$seenIds = [];
foreach ($rawTourPool as $t) {
  if (!is_array($t)) continue;
  $tid = (int) ($t['id'] ?? 0);
  if ($tid > 0) {
    if (isset($seenIds[$tid])) continue;
    $seenIds[$tid] = true;
  }
  $uniqueTours[] = $t;
}

$detectRegionKey = function (array $tour): string {
  $rawRegion = mb_strtolower(trim((string) ($tour['region'] ?? $tour['area'] ?? '')), 'UTF-8');
  if (in_array($rawRegion, ['north', 'mien-bac', 'mien_bac', 'bac', 'miền bắc'], true)) {
    return 'north';
  }
  if (in_array($rawRegion, ['central', 'mien-trung', 'mien_trung', 'trung', 'miền trung'], true)) {
    return 'central';
  }
  if (in_array($rawRegion, ['south', 'mien-nam', 'mien_nam', 'nam', 'miền nam'], true)) {
    return 'south';
  }

  $text = mb_strtolower(
    (string) ($tour['title'] ?? '') . ' ' .
    (string) ($tour['destination'] ?? '') . ' ' .
    (string) ($tour['departure_location'] ?? '') . ' ' .
    (string) ($tour['description'] ?? ''),
    'UTF-8'
  );

  foreach (['hà nội', 'hạ long', 'sapa', 'ninh bình', 'hà giang', 'mộc châu', 'cao bằng', 'mai châu', 'yên bái', 'hải phòng', 'miền bắc'] as $kw) {
    if (mb_strpos($text, $kw, 0, 'UTF-8') !== false) return 'north';
  }
  foreach (['đà nẵng', 'hội an', 'huế', 'nha trang', 'đà lạt', 'quy nhơn', 'phú yên', 'quảng bình', 'phong nha', 'miền trung'] as $kw) {
    if (mb_strpos($text, $kw, 0, 'UTF-8') !== false) return 'central';
  }
  foreach (['phú quốc', 'hồ chí minh', 'sài gòn', 'cần thơ', 'vũng tàu', 'đồng bằng sông cửu long', 'miền tây', 'côn đảo', 'tây ninh', 'miền nam'] as $kw) {
    if (mb_strpos($text, $kw, 0, 'UTF-8') !== false) return 'south';
  }

  return 'central';
};

// Đếm số lượng theo từng miền trên toàn bộ danh sách gốc
$regionCounts = [
  'all'     => count($uniqueTours),
  'north'   => 0,
  'central' => 0,
  'south'   => 0,
];
$destinationsList = [];
foreach ($uniqueTours as &$tRef) {
  $rk = $detectRegionKey($tRef);
  $tRef['_region_key'] = $rk;
  $regionCounts[$rk] = ($regionCounts[$rk] ?? 0) + 1;

  $dest = trim((string) ($tRef['destination'] ?? $tRef['location'] ?? ''));
  if ($dest !== '' && !in_array($dest, $destinationsList, true)) {
    $destinationsList[] = $dest;
  }
}
unset($tRef);

// Đọc tham số lọc từ GET
$qKeyword  = trim((string) ($_GET['q'] ?? $_GET['keyword'] ?? ''));
$qRegion   = trim((string) ($_GET['region'] ?? 'all'));
$qDest     = trim((string) ($_GET['destination'] ?? ''));
$qPrice    = trim((string) ($_GET['price'] ?? 'all'));
$qDuration = trim((string) ($_GET['duration'] ?? 'all'));
$qSort     = trim((string) ($_GET['sort'] ?? 'popular'));
$perPage   = 8;
$curPage   = max(1, (int) ($_GET['page'] ?? 1));

$regionAliasMap = [
  'all'        => 'all',
  'north'      => 'north',
  'mien-bac'   => 'north',
  'mien_bac'   => 'north',
  'central'    => 'central',
  'mien-trung' => 'central',
  'mien_trung' => 'central',
  'south'      => 'south',
  'mien-nam'   => 'south',
  'mien_nam'   => 'south',
];
$activeRegion = $regionAliasMap[mb_strtolower($qRegion, 'UTF-8')] ?? 'all';

$filteredTours = array_values(array_filter($uniqueTours, function (array $tour) use ($qKeyword, $activeRegion, $qDest, $qPrice, $qDuration): bool {
  if ($activeRegion !== 'all' && ($tour['_region_key'] ?? '') !== $activeRegion) {
    return false;
  }

  if ($qKeyword !== '') {
    $kwLower = mb_strtolower($qKeyword, 'UTF-8');
    $haystack = mb_strtolower(
      (string) ($tour['title'] ?? '') . ' ' .
      (string) ($tour['destination'] ?? '') . ' ' .
      (string) ($tour['departure_location'] ?? '') . ' ' .
      (string) ($tour['description'] ?? ''),
      'UTF-8'
    );
    if (mb_strpos($haystack, $kwLower, 0, 'UTF-8') === false) {
      return false;
    }
  }

  if ($qDest !== '') {
    $destLower = mb_strtolower($qDest, 'UTF-8');
    $tDestLower = mb_strtolower(
      (string) ($tour['title'] ?? '') . ' ' .
      (string) ($tour['destination'] ?? '') . ' ' .
      (string) ($tour['location'] ?? ''),
      'UTF-8'
    );
    if (mb_strpos($tDestLower, $destLower, 0, 'UTF-8') === false) {
      return false;
    }
  }

  $priceNum = is_numeric($tour['price'] ?? null) ? (float) $tour['price'] : 0.0;
  if ($qPrice === 'under-3m' && ($priceNum <= 0 || $priceNum >= 3000000)) {
    return false;
  }
  if ($qPrice === '3m-6m' && ($priceNum < 3000000 || $priceNum > 6000000)) {
    return false;
  }
  if ($qPrice === 'over-6m' && $priceNum <= 6000000) {
    return false;
  }

  if ($qDuration !== 'all') {
    $durStr = mb_strtolower((string) ($tour['duration'] ?? ''), 'UTF-8');
    preg_match('/(\d+)\s*ngày/u', $durStr, $dm);
    $days = isset($dm[1]) ? (int) $dm[1] : 0;
    if ($qDuration === '2d1n' && $days !== 2) return false;
    if ($qDuration === '3d2n' && $days !== 3) return false;
    if ($qDuration === '4d3n' && $days < 4) return false;
  }

  return true;
}));

if ($qSort === 'price-asc') {
  usort($filteredTours, fn($a, $b) => ((float) ($a['price'] ?? 0)) <=> ((float) ($b['price'] ?? 0)));
} elseif ($qSort === 'price-desc') {
  usort($filteredTours, fn($a, $b) => ((float) ($b['price'] ?? 0)) <=> ((float) ($a['price'] ?? 0)));
} elseif ($qSort === 'rating') {
  usort($filteredTours, fn($a, $b) => ((float) ($b['rating'] ?? 4.8)) <=> ((float) ($a['rating'] ?? 4.8)));
}

$totalFiltered = count($filteredTours);
$totalPages = max(1, (int) ceil($totalFiltered / $perPage));
if ($curPage > $totalPages) {
  $curPage = $totalPages;
}
$pagedTours = array_slice($filteredTours, ($curPage - 1) * $perPage, $perPage);

$heroBg = is_file(__DIR__ . '/../../public/images/slide/slide.jpg')
  ? 'public/images/slide/slide.jpg'
  : (is_file(__DIR__ . '/../../public/images/slide/slide_2.jpg')
    ? 'public/images/slide/slide_2.jpg'
    : 'public/images/tours/halong.jpg');

$badgeCycle = ['Hot', 'Khuyến mãi', 'Mới'];
?>

<section class="dt-explore-page">
  <div class="dt-exp-hero" style="background-image: url('<?= htmlspecialchars($heroBg) ?>');">
    <div class="dt-exp-hero__overlay"></div>
    <div class="dt-exp-container dt-exp-hero__inner">
      <h1>Khám phá tất cả tour du lịch</h1>
      <p>Cùng <strong>DREAMTRIP</strong> trải nghiệm những hành trình tuyệt vời nhất!</p>
    </div>
  </div>

  <div class="dt-exp-container dt-exp-body">
    <form method="GET" action="index.php" class="dt-exp-panel" id="dtExploreFilterForm">
      <input type="hidden" name="controller" value="Explore">
      <input type="hidden" name="action" value="index">
      <input type="hidden" name="region" id="dtExploreRegionInput" value="<?= htmlspecialchars($activeRegion) ?>">

      <div class="dt-exp-search-row">
        <div class="dt-exp-search-box">
          <i class="fa-solid fa-magnifying-glass"></i>
          <input
            type="text"
            name="q"
            id="dtExploreSearchInput"
            value="<?= htmlspecialchars($qKeyword) ?>"
            placeholder="Bạn muốn đi đâu?"
            autocomplete="off"
          >
        </div>
        <button type="submit" class="dt-exp-search-btn">
          <span>Tìm kiếm</span>
          <i class="fa-solid fa-arrow-right"></i>
        </button>
      </div>

      <div class="dt-exp-filters">
        <div class="dt-exp-filter">
          <i class="fa-solid fa-location-dot"></i>
          <div class="dt-exp-filter__col">
            <small>Miền</small>
            <select id="dtExploreRegionSelect" aria-label="Miền">
              <option value="all" <?= $activeRegion === 'all' ? 'selected' : '' ?>>Tất cả miền</option>
              <option value="north" <?= $activeRegion === 'north' ? 'selected' : '' ?>>Miền Bắc</option>
              <option value="central" <?= $activeRegion === 'central' ? 'selected' : '' ?>>Miền Trung</option>
              <option value="south" <?= $activeRegion === 'south' ? 'selected' : '' ?>>Miền Nam</option>
            </select>
          </div>
        </div>

        <div class="dt-exp-filter">
          <i class="fa-solid fa-location-dot"></i>
          <div class="dt-exp-filter__col">
            <small>Điểm đến</small>
            <select name="destination" aria-label="Điểm đến">
              <option value="" <?= $qDest === '' ? 'selected' : '' ?>>Tất cả địa điểm</option>
              <?php if (!empty($destinationsList)): ?>
                <?php foreach ($destinationsList as $destOption): ?>
                  <option value="<?= htmlspecialchars($destOption) ?>" <?= $qDest === $destOption ? 'selected' : '' ?>>
                    <?= htmlspecialchars($destOption) ?>
                  </option>
                <?php endforeach; ?>
              <?php else: ?>
                <option value="Đà Nẵng" <?= $qDest === 'Đà Nẵng' ? 'selected' : '' ?>>Đà Nẵng - Hội An</option>
                <option value="Hạ Long" <?= $qDest === 'Hạ Long' ? 'selected' : '' ?>>Vịnh Hạ Long</option>
                <option value="Phú Quốc" <?= $qDest === 'Phú Quốc' ? 'selected' : '' ?>>Phú Quốc</option>
                <option value="Sapa" <?= $qDest === 'Sapa' ? 'selected' : '' ?>>Sapa</option>
                <option value="Nha Trang" <?= $qDest === 'Nha Trang' ? 'selected' : '' ?>>Nha Trang</option>
              <?php endif; ?>
            </select>
          </div>
        </div>

        <div class="dt-exp-filter">
          <i class="fa-solid fa-tag"></i>
          <div class="dt-exp-filter__col">
            <small>Giá tiền</small>
            <select name="price" aria-label="Giá tiền">
              <option value="all" <?= $qPrice === 'all' ? 'selected' : '' ?>>Tất cả mức giá</option>
              <option value="under-3m" <?= $qPrice === 'under-3m' ? 'selected' : '' ?>>Dưới 3.000.000đ</option>
              <option value="3m-6m" <?= $qPrice === '3m-6m' ? 'selected' : '' ?>>3.000.000đ - 6.000.000đ</option>
              <option value="over-6m" <?= $qPrice === 'over-6m' ? 'selected' : '' ?>>Trên 6.000.000đ</option>
            </select>
          </div>
        </div>

        <div class="dt-exp-filter">
          <i class="fa-regular fa-calendar"></i>
          <div class="dt-exp-filter__col">
            <small>Thời gian</small>
            <select name="duration" aria-label="Thời gian">
              <option value="all" <?= $qDuration === 'all' ? 'selected' : '' ?>>Tất cả thời gian</option>
              <option value="2d1n" <?= $qDuration === '2d1n' ? 'selected' : '' ?>>2 ngày 1 đêm</option>
              <option value="3d2n" <?= $qDuration === '3d2n' ? 'selected' : '' ?>>3 ngày 2 đêm</option>
              <option value="4d3n" <?= $qDuration === '4d3n' ? 'selected' : '' ?>>4 ngày 3 đêm+</option>
            </select>
          </div>
        </div>

        <div class="dt-exp-filter">
          <i class="fa-solid fa-sliders"></i>
          <div class="dt-exp-filter__col">
            <small>Sắp xếp</small>
            <select name="sort" aria-label="Sắp xếp">
              <option value="popular" <?= $qSort === 'popular' ? 'selected' : '' ?>>Phổ biến nhất</option>
              <option value="price-asc" <?= $qSort === 'price-asc' ? 'selected' : '' ?>>Giá thấp đến cao</option>
              <option value="price-desc" <?= $qSort === 'price-desc' ? 'selected' : '' ?>>Giá cao đến thấp</option>
              <option value="rating" <?= $qSort === 'rating' ? 'selected' : '' ?>>Đánh giá cao nhất</option>
            </select>
          </div>
        </div>
      </div>
    </form>

    <div class="dt-exp-tabs">
      <?php
        $tabDefs = [
          'all'     => ['icon' => 'fa-compass',        'label' => 'Tất cả tour', 'count' => $regionCounts['all']],
          'north'   => ['icon' => 'fa-mountain-sun',   'label' => 'Miền Bắc',    'count' => $regionCounts['north']],
          'central' => ['icon' => 'fa-landmark-dome',  'label' => 'Miền Trung',  'count' => $regionCounts['central']],
          'south'   => ['icon' => 'fa-umbrella-beach', 'label' => 'Miền Nam',    'count' => $regionCounts['south']],
        ];
        foreach ($tabDefs as $rk => $tb):
          $isTabActive = ($activeRegion === $rk);
      ?>
        <button
          type="button"
          class="dt-exp-tab <?= $isTabActive ? 'is-active' : '' ?>"
          data-region="<?= htmlspecialchars($rk) ?>"
        >
          <i class="fa-solid <?= $tb['icon'] ?>"></i>
          <span><?= htmlspecialchars($tb['label']) ?></span>
          <small>(<?= (int) $tb['count'] ?>)</small>
        </button>
      <?php endforeach; ?>
    </div>

    <?php if (empty($pagedTours)): ?>
      <div class="dt-exp-empty">
        <i class="fa-solid fa-map-location-dot"></i>
        <p>Không tìm thấy tour phù hợp với tiêu chí lọc hiện tại.</p>
        <a href="index.php?controller=Explore&action=index" class="dt-exp-reset">Đặt lại bộ lọc</a>
      </div>
    <?php else: ?>
      <div class="dt-exp-grid">
        <?php foreach ($pagedTours as $idx => $tour): ?>
          <?php
            $tourId = (int) ($tour['id'] ?? 0);
            $isFav = $tourId > 0 && isset($favMap[$tourId]);
            $title = (string) ($tour['title'] ?? $tour['name'] ?? 'Tour du lịch');

            $rawImg = trim((string) ($tour['image'] ?? $tour['image_url'] ?? ''));
            if ($rawImg === '') {
              $imgSrc = 'public/images/tours/halong.jpg';
            } elseif (preg_match('#^(https?://|public/)#i', $rawImg)) {
              $imgSrc = $rawImg;
            } else {
              $candidate = 'public/images/tours/' . $rawImg;
              $imgSrc = is_file(__DIR__ . '/../../' . $candidate)
                ? $candidate
                : 'public/images/tours/halong.jpg';
            }

            $badge = trim((string) ($tour['badge'] ?? '')) ?: $badgeCycle[$idx % count($badgeCycle)];
            $badgeCls = match (mb_strtolower($badge, 'UTF-8')) {
              'khuyến mãi', 'ưu đãi' => 'is-promo',
              'mới' => 'is-new',
              default => 'is-hot',
            };

            $duration = (string) ($tour['duration'] ?? '3 ngày 2 đêm');
            $vehicle  = (string) ($tour['vehicle'] ?? $tour['transport'] ?? 'Xe du lịch');
            $rating   = number_format((float) ($tour['rating'] ?? 4.8), 1);
            $reviews  = number_format((int) ($tour['reviews_count'] ?? 680), 0, ',', '.');
            $priceNum = is_numeric($tour['price'] ?? null) ? (float) $tour['price'] : 0.0;
            $priceTxt = $priceNum > 0
              ? number_format($priceNum, 0, ',', '.') . 'đ'
              : (string) ($tour['price'] ?? 'Liên hệ');
            $detailUrl = 'index.php?controller=Tour&action=detail&id=' . $tourId;
          ?>
          <article class="dt-exp-card">
            <div class="dt-exp-card__thumb">
              <a href="<?= htmlspecialchars($detailUrl) ?>">
                <img src="<?= htmlspecialchars($imgSrc) ?>" alt="<?= htmlspecialchars($title) ?>" loading="lazy">
              </a>
              <span class="dt-exp-card__badge <?= $badgeCls ?>"><?= htmlspecialchars($badge) ?></span>

              <form method="POST" action="index.php?controller=Tour&action=toggleFavorite" class="dt-exp-card__fav-form">
                <input type="hidden" name="tour_id" value="<?= $tourId ?>">
                <input type="hidden" name="return_url" value="<?= htmlspecialchars($currentUrl, ENT_QUOTES, 'UTF-8') ?>">
                <button
                  type="submit"
                  class="dt-exp-card__fav js-fav-btn <?= $isFav ? 'is-active' : '' ?>"
                  aria-label="Yêu thích <?= htmlspecialchars($title) ?>"
                  title="<?= $isFav ? 'Bỏ yêu thích' : 'Yêu thích' ?>"
                >
                  <i class="<?= $isFav ? 'fa-solid' : 'fa-regular' ?> fa-heart"></i>
                </button>
              </form>
            </div>

            <div class="dt-exp-card__body">
              <h3 class="dt-exp-card__title">
                <a href="<?= htmlspecialchars($detailUrl) ?>"><?= htmlspecialchars($title) ?></a>
              </h3>

              <div class="dt-exp-card__meta">
                <span><i class="fa-regular fa-clock"></i> <?= htmlspecialchars($duration) ?></span>
                <span>|</span>
                <span><i class="fa-solid fa-bus"></i> <?= htmlspecialchars($vehicle) ?></span>
              </div>

              <div class="dt-exp-card__rating">
                <i class="fa-solid fa-star"></i>
                <strong><?= $rating ?></strong>
                <span>(<?= $reviews ?> đánh giá)</span>
              </div>

              <div class="dt-exp-card__foot">
                <strong class="dt-exp-card__price"><?= htmlspecialchars($priceTxt) ?></strong>
                <a href="<?= htmlspecialchars($detailUrl) ?>" class="dt-exp-card__cta">
                  <span>Đặt ngay</span>
                  <i class="fa-solid fa-arrow-right"></i>
                </a>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if ($totalPages > 1): ?>
      <nav class="dt-exp-pagination" aria-label="Phân trang">
        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
          <?php
            $qs = array_filter([
              'controller'  => 'Explore',
              'action'      => 'index',
              'q'           => $qKeyword !== '' ? $qKeyword : null,
              'region'      => $activeRegion !== 'all' ? $activeRegion : null,
              'destination' => $qDest !== '' ? $qDest : null,
              'price'       => $qPrice !== 'all' ? $qPrice : null,
              'duration'    => $qDuration !== 'all' ? $qDuration : null,
              'sort'        => $qSort !== 'popular' ? $qSort : null,
              'page'        => $p,
            ], fn($v) => $v !== null);
            $href = 'index.php?' . http_build_query($qs);
          ?>
          <a href="<?= htmlspecialchars($href) ?>" class="dt-exp-page <?= $p === $curPage ? 'is-active' : '' ?>">
            <?= $p ?>
          </a>
        <?php endfor; ?>
      </nav>
    <?php endif; ?>
  </div>
</section>

<script>
(() => {
  const form = document.getElementById('dtExploreFilterForm');
  const regionInput = document.getElementById('dtExploreRegionInput');
  const regionSelect = document.getElementById('dtExploreRegionSelect');
  const tabs = document.querySelectorAll('.dt-exp-tab');

  if (form) {
    const resetPageAndSubmit = () => {
      let pageInput = form.querySelector('input[name="page"]');
      if (!pageInput) {
        pageInput = document.createElement('input');
        pageInput.type = 'hidden';
        pageInput.name = 'page';
        form.appendChild(pageInput);
      }
      pageInput.value = '1';
      form.submit();
    };

    tabs.forEach((tab) => {
      tab.addEventListener('click', () => {
        const reg = tab.dataset.region || 'all';
        if (regionInput) regionInput.value = reg;
        if (regionSelect) regionSelect.value = reg;
        resetPageAndSubmit();
      });
    });

    if (regionSelect) {
      regionSelect.addEventListener('change', () => {
        if (regionInput) regionInput.value = regionSelect.value;
        resetPageAndSubmit();
      });
    }

    form.querySelectorAll('select:not(#dtExploreRegionSelect)').forEach((sel) => {
      sel.addEventListener('change', resetPageAndSubmit);
    });
  }

  document.querySelectorAll('.dt-exp-card__fav').forEach((btn) => {
    btn.addEventListener('click', () => {
      const next = !btn.classList.contains('is-active');
      btn.classList.toggle('is-active', next);
      const icon = btn.querySelector('i');
      if (icon) {
        icon.classList.toggle('fa-solid', next);
        icon.classList.toggle('fa-regular', !next);
      }
    });
  });
})();
</script>
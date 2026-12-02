<?php
$badgeCycle = ['Hot', 'Khuyến mãi', 'Mới'];

$priceLabel = match ($qPrice) {
  'under-3m' => 'Dưới 3.000.000đ',
  '3m-6m'    => '3.000.000đ - 6.000.000đ',
  'over-6m'  => 'Trên 6.000.000đ',
  default    => 'Tất cả mức giá',
};

$durationLabel = match ($qDuration) {
  '2d1n'  => '2 ngày 1 đêm',
  '3d2n'  => '3 ngày 2 đêm',
  '4d3n'  => '4 ngày 3 đêm+',
  default => 'Tất cả thời gian',
};

$sortLabel = match ($qSort) {
  'price-asc'  => 'Giá thấp đến cao',
  'price-desc' => 'Giá cao đến thấp',
  'rating'     => 'Đánh giá cao nhất',
  default      => 'Phổ biến nhất',
};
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
      <input type="hidden" name="destination" id="dtExploreDestInput" value="<?= htmlspecialchars($qDest) ?>">
      <input type="hidden" name="price" id="dtExplorePriceInput" value="<?= htmlspecialchars($qPrice) ?>">
      <input type="hidden" name="duration" id="dtExploreDurationInput" value="<?= htmlspecialchars($qDuration) ?>">
      <input type="hidden" name="sort" id="dtExploreSortInput" value="<?= htmlspecialchars($qSort) ?>">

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
        <!-- 1. Miền -->
        <div class="dt-exp-filter dt-exp-dd" data-dd="region">
          <i class="fa-solid fa-location-dot"></i>
          <button type="button" class="dt-exp-dd__trigger" id="dtRegionTrigger" aria-expanded="false">
            <span class="dt-exp-filter__col">
              <small>Miền</small>
              <strong id="dtRegionLabel">
                <?php
                  echo match ($activeRegion) {
                    'north'   => 'Miền Bắc',
                    'central' => 'Miền Trung',
                    'south'   => 'Miền Nam',
                    default   => 'Tất cả miền',
                  };
                ?>
              </strong>
            </span>
            <i class="fa-solid fa-chevron-down dt-exp-dd__arrow"></i>
          </button>

          <div class="dt-exp-dd__menu" id="dtRegionMenu" role="listbox">
            <?php
              $regionOptions = [
                'all'     => 'Tất cả miền',
                'north'   => 'Miền Bắc',
                'central' => 'Miền Trung',
                'south'   => 'Miền Nam',
              ];
              foreach ($regionOptions as $rVal => $rText):
                $selected = ($activeRegion === $rVal);
            ?>
              <button
                type="button"
                class="dt-exp-dd__item <?= $selected ? 'is-selected' : '' ?>"
                data-value="<?= htmlspecialchars($rVal) ?>"
                data-label="<?= htmlspecialchars($rText) ?>"
              >
                <span class="dt-exp-dd__radio"></span>
                <span><?= htmlspecialchars($rText) ?></span>
              </button>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- 2. Điểm đến -->
        <div class="dt-exp-filter dt-exp-dd" data-dd="destination">
          <i class="fa-solid fa-location-dot"></i>
          <button type="button" class="dt-exp-dd__trigger" id="dtDestTrigger" aria-expanded="false">
            <span class="dt-exp-filter__col">
              <small>Điểm đến</small>
              <strong id="dtDestLabel"><?= $qDest !== '' ? htmlspecialchars($qDest) : 'Tất cả địa điểm' ?></strong>
            </span>
            <i class="fa-solid fa-chevron-down dt-exp-dd__arrow"></i>
          </button>

          <div class="dt-exp-dd__menu" id="dtDestMenu" role="listbox">
            <button
              type="button"
              class="dt-exp-dd__item <?= $qDest === '' ? 'is-selected' : '' ?>"
              data-value=""
              data-label="Tất cả địa điểm"
            >
              <span class="dt-exp-dd__radio"></span>
              <span>Tất cả địa điểm</span>
            </button>
            <?php foreach ($currentDestinations as $destOpt): ?>
              <button
                type="button"
                class="dt-exp-dd__item <?= $qDest === $destOpt ? 'is-selected' : '' ?>"
                data-value="<?= htmlspecialchars($destOpt) ?>"
                data-label="<?= htmlspecialchars($destOpt) ?>"
              >
                <span class="dt-exp-dd__radio"></span>
                <span><?= htmlspecialchars($destOpt) ?></span>
              </button>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- 3. Giá tiền -->
        <div class="dt-exp-filter dt-exp-dd" data-dd="price">
          <i class="fa-solid fa-tag"></i>
          <button type="button" class="dt-exp-dd__trigger" id="dtPriceTrigger" aria-expanded="false">
            <span class="dt-exp-filter__col">
              <small>Giá tiền</small>
              <strong id="dtPriceLabel"><?= htmlspecialchars($priceLabel) ?></strong>
            </span>
            <i class="fa-solid fa-chevron-down dt-exp-dd__arrow"></i>
          </button>

          <div class="dt-exp-dd__menu" id="dtPriceMenu" role="listbox">
            <?php
              $priceOptions = [
                'all'      => 'Tất cả mức giá',
                'under-3m' => 'Dưới 3.000.000đ',
                '3m-6m'    => '3.000.000đ - 6.000.000đ',
                'over-6m'  => 'Trên 6.000.000đ',
              ];
              foreach ($priceOptions as $pVal => $pText):
            ?>
              <button
                type="button"
                class="dt-exp-dd__item <?= $qPrice === $pVal ? 'is-selected' : '' ?>"
                data-value="<?= htmlspecialchars($pVal) ?>"
                data-label="<?= htmlspecialchars($pText) ?>"
              >
                <span class="dt-exp-dd__radio"></span>
                <span><?= htmlspecialchars($pText) ?></span>
              </button>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- 4. Thời gian -->
        <div class="dt-exp-filter dt-exp-dd" data-dd="duration">
          <i class="fa-regular fa-calendar"></i>
          <button type="button" class="dt-exp-dd__trigger" id="dtDurationTrigger" aria-expanded="false">
            <span class="dt-exp-filter__col">
              <small>Thời gian</small>
              <strong id="dtDurationLabel"><?= htmlspecialchars($durationLabel) ?></strong>
            </span>
            <i class="fa-solid fa-chevron-down dt-exp-dd__arrow"></i>
          </button>

          <div class="dt-exp-dd__menu" id="dtDurationMenu" role="listbox">
            <?php
              $durationOptions = [
                'all'  => 'Tất cả thời gian',
                '2d1n' => '2 ngày 1 đêm',
                '3d2n' => '3 ngày 2 đêm',
                '4d3n' => '4 ngày 3 đêm+',
              ];
              foreach ($durationOptions as $dVal => $dText):
            ?>
              <button
                type="button"
                class="dt-exp-dd__item <?= $qDuration === $dVal ? 'is-selected' : '' ?>"
                data-value="<?= htmlspecialchars($dVal) ?>"
                data-label="<?= htmlspecialchars($dText) ?>"
              >
                <span class="dt-exp-dd__radio"></span>
                <span><?= htmlspecialchars($dText) ?></span>
              </button>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- 5. Sắp xếp -->
        <div class="dt-exp-filter dt-exp-dd" data-dd="sort">
          <i class="fa-solid fa-sliders"></i>
          <button type="button" class="dt-exp-dd__trigger" id="dtSortTrigger" aria-expanded="false">
            <span class="dt-exp-filter__col">
              <small>Sắp xếp</small>
              <strong id="dtSortLabel"><?= htmlspecialchars($sortLabel) ?></strong>
            </span>
            <i class="fa-solid fa-chevron-down dt-exp-dd__arrow"></i>
          </button>

          <div class="dt-exp-dd__menu" id="dtSortMenu" role="listbox">
            <?php
              $sortOptions = [
                'popular'    => 'Phổ biến nhất',
                'price-asc'  => 'Giá thấp đến cao',
                'price-desc' => 'Giá cao đến thấp',
                'rating'     => 'Đánh giá cao nhất',
              ];
              foreach ($sortOptions as $sVal => $sText):
            ?>
              <button
                type="button"
                class="dt-exp-dd__item <?= $qSort === $sVal ? 'is-selected' : '' ?>"
                data-value="<?= htmlspecialchars($sVal) ?>"
                data-label="<?= htmlspecialchars($sText) ?>"
              >
                <span class="dt-exp-dd__radio"></span>
                <span><?= htmlspecialchars($sText) ?></span>
              </button>
            <?php endforeach; ?>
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
            $isFav  = $tourId > 0 && isset($favMap[$tourId]);
            $title  = (string) ($tour['title'] ?? $tour['name'] ?? 'Tour du lịch');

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
<?php
$an = $analytics ?? [];
$curPeriod = (string) ($an['period'] ?? '7d');
$bars = (array) ($an['revenue_bars'] ?? []);
$topTours = (array) ($an['top_tours'] ?? []);

$maxBarRev = 0.0;
foreach ($bars as $b) {
  $val = (float) ($b['revenue'] ?? 0);
  if ($val > $maxBarRev) $maxBarRev = $val;
}

$totalTopBookings = 0;
foreach ($topTours as $tt) {
  $totalTopBookings += max(0, (int) ($tt['bookings'] ?? 0));
}

$pieColors = ['#2563eb', '#10b981', '#f59e0b', '#8b5cf6', '#ec4899', '#06b6d4'];
?>

<div class="adm-kpis">
  <div class="adm-kpi">
    <div class="adm-kpi__label">Tổng người dùng (DB trực tiếp)</div>
    <div class="adm-kpi__val" id="kpiTotalUsers"><?= (int) ($stats['total_users'] ?? 0) ?></div>
  </div>
  <div class="adm-kpi">
    <div class="adm-kpi__label">Tổng tour du lịch</div>
    <div class="adm-kpi__val"><?= (int) ($stats['total_tours'] ?? 0) ?></div>
  </div>
  <div class="adm-kpi">
    <div class="adm-kpi__label">Tổng bài đánh giá (TB <?= number_format((float) ($stats['avg_rating'] ?? 0), 1) ?>★)</div>
    <div class="adm-kpi__val"><?= (int) ($stats['total_reviews'] ?? 0) ?></div>
  </div>
  <div class="adm-kpi">
    <div class="adm-kpi__label">Đơn đặt tour (Đã TT: <?= (int) ($stats['paid_bookings'] ?? 0) ?>)</div>
    <div class="adm-kpi__val"><?= (int) ($stats['total_bookings'] ?? 0) ?></div>
  </div>
  <div class="adm-kpi">
    <div class="adm-kpi__label">Tổng doanh thu ghi nhận</div>
    <div class="adm-kpi__val"><?= number_format((float) ($stats['total_revenue'] ?? 0), 0, ',', '.') . 'đ' ?></div>
  </div>
</div>

<!-- KHỐI NÚT CHỌN MỐC THỜI GIAN: NGƯỜI DÙNG TĂNG & LÃI SUẤT / LỖI -->
<div class="adm-analytics-grid">
  <div class="adm-card">
    <div class="adm-card__head-row">
      <h3 class="adm-card__title" style="margin:0;">Tăng trưởng người dùng theo DB</h3>
      <div class="adm-period-btns" data-group="users">
        <button type="button" class="adm-period-btn <?= $curPeriod === '7d' ? 'is-active' : '' ?>" data-period="7d">1 tuần</button>
        <button type="button" class="adm-period-btn <?= $curPeriod === '30d' ? 'is-active' : '' ?>" data-period="30d">1 tháng</button>
        <button type="button" class="adm-period-btn <?= $curPeriod === '365d' ? 'is-active' : '' ?>" data-period="365d">1 năm</button>
      </div>
    </div>

    <div class="adm-stat-highlight">
      <div class="adm-stat-highlight__num" id="anNewUsers">+<?= (int) ($an['new_users'] ?? 0) ?></div>
      <div class="adm-stat-highlight__sub">
        Kỳ: <strong id="anPeriodLabelUsers"><?= htmlspecialchars((string) ($an['period_label'] ?? '1 tuần')) ?></strong>
        • Tổng DB hiện tại: <strong id="anTotalUsersDb"><?= (int) ($an['total_users_db'] ?? 0) ?></strong>
      </div>
    </div>
  </div>

  <div class="adm-card">
    <div class="adm-card__head-row">
      <h3 class="adm-card__title" style="margin:0;">Lãi suất & Tỷ lệ lỗi đơn</h3>
      <div class="adm-period-btns" data-group="rate">
        <button type="button" class="adm-period-btn <?= $curPeriod === '7d' ? 'is-active' : '' ?>" data-period="7d">1 tuần</button>
        <button type="button" class="adm-period-btn <?= $curPeriod === '30d' ? 'is-active' : '' ?>" data-period="30d">1 tháng</button>
        <button type="button" class="adm-period-btn <?= $curPeriod === '365d' ? 'is-active' : '' ?>" data-period="365d">1 năm</button>
      </div>
    </div>

    <div class="adm-rate-row">
      <div class="adm-rate-box adm-rate-box--ok">
        <span>Lãi suất ước tính</span>
        <strong id="anInterestRate"><?= number_format((float) ($an['interest_rate_pct'] ?? 0), 2) ?>%</strong>
        <small id="anPeriodProfit">Lãi: <?= number_format((float) ($an['period_profit'] ?? 0), 0, ',', '.') . 'đ' ?></small>
      </div>
      <div class="adm-rate-box adm-rate-box--err">
        <span>Tỷ lệ lỗi / hủy</span>
        <strong id="anErrorRate"><?= number_format((float) ($an['error_rate_pct'] ?? 0), 2) ?>%</strong>
        <small id="anErrorBookings">Đơn lỗi/hủy: <?= (int) ($an['error_bookings'] ?? 0) ?> / <?= (int) ($an['total_period_bookings'] ?? 0) ?></small>
      </div>
    </div>
  </div>
</div>

<!-- BIỂU ĐỒ CỘT DOANH THU & BIỂU ĐỒ TRÒN TOUR ĐẶT NHIỀU NHẤT -->
<div class="adm-charts-grid">
  <div class="adm-card">
    <div class="adm-card__head-row">
      <h3 class="adm-card__title" style="margin:0;">Biểu đồ cột doanh thu (<span id="barPeriodLabel"><?= htmlspecialchars((string) ($an['period_label'] ?? '1 tuần')) ?></span>)</h3>
      <strong id="barTotalRevenue"><?= number_format((float) ($an['period_revenue'] ?? 0), 0, ',', '.') . 'đ' ?></strong>
    </div>

    <div class="adm-chart-box" id="revenueBarChartWrap">
      <?php if (empty($bars)): ?>
        <p class="adm-card__meta">Chưa có dữ liệu đơn đặt tour trong cơ sở dữ liệu.</p>
      <?php else: ?>
        <?php
          $svgW = 560;
          $svgH = 220;
          $padL = 12;
          $padR = 12;
          $padT = 22;
          $padB = 30;
          $plotW = $svgW - $padL - $padR;
          $plotH = $svgH - $padT - $padB;
          $countBars = count($bars);
          $slotW = $plotW / max(1, $countBars);
          $barW = min(44, max(14, $slotW * 0.56));
        ?>
        <svg viewBox="0 0 <?= $svgW ?> <?= $svgH ?>" class="adm-svg-chart" role="img" aria-label="Biểu đồ cột doanh thu">
          <line x1="<?= $padL ?>" y1="<?= $padT + $plotH ?>" x2="<?= $svgW - $padR ?>" y2="<?= $padT + $plotH ?>" stroke="#cbd5e1" stroke-width="1.5" />
          <?php foreach ($bars as $idx => $b): ?>
            <?php
              $rev = (float) ($b['revenue'] ?? 0);
              $ratio = $maxBarRev > 0 ? ($rev / $maxBarRev) : 0;
              $bh = max(2, round($ratio * $plotH));
              $cx = $padL + ($idx + 0.5) * $slotW;
              $bx = round($cx - ($barW / 2));
              $by = round($padT + $plotH - $bh);
            ?>
            <g>
              <rect x="<?= $bx ?>" y="<?= $by ?>" width="<?= $barW ?>" height="<?= $bh ?>" rx="6" fill="#2563eb">
                <title><?= htmlspecialchars((string) $b['label']) ?>: <?= number_format($rev, 0, ',', '.') . 'đ' ?></title>
              </rect>
              <text x="<?= $cx ?>" y="<?= $svgH - 8 ?>" text-anchor="middle" font-size="11" fill="#475569">
                <?= htmlspecialchars((string) $b['label']) ?>
              </text>
            </g>
          <?php endforeach; ?>
        </svg>
      <?php endif; ?>
    </div>
  </div>

  <div class="adm-card">
    <div class="adm-card__head-row">
      <h3 class="adm-card__title" style="margin:0;">Tour được đặt nhiều nhất</h3>
      <small style="color:#64748b;">Theo DB thực tế</small>
    </div>

    <?php if (empty($topTours) || $totalTopBookings <= 0): ?>
      <p class="adm-card__meta">Chưa có lượt đặt tour nào trong cơ sở dữ liệu.</p>
    <?php else: ?>
      <?php
        $r = 68;
        $cx = 90;
        $cy = 90;
        $circ = 2 * M_PI * $r;
        $offset = 0.0;
      ?>
      <div class="adm-pie-wrap">
        <svg viewBox="0 0 180 180" class="adm-svg-pie" role="img" aria-label="Biểu đồ tròn tour được đặt nhiều nhất">
          <circle cx="<?= $cx ?>" cy="<?= $cy ?>" r="<?= $r ?>" fill="none" stroke="#e2e8f0" stroke-width="24" />
          <?php foreach ($topTours as $i => $tt): ?>
            <?php
              $cnt = max(0, (int) ($tt['bookings'] ?? 0));
              $pct = $totalTopBookings > 0 ? ($cnt / $totalTopBookings) : 0;
              $segLen = $pct * $circ;
              $color = $pieColors[$i % count($pieColors)];
            ?>
            <circle
              cx="<?= $cx ?>"
              cy="<?= $cy ?>"
              r="<?= $r ?>"
              fill="none"
              stroke="<?= $color ?>"
              stroke-width="24"
              stroke-dasharray="<?= round($segLen, 2) ?> <?= round($circ, 2) ?>"
              stroke-dashoffset="<?= round(-$offset, 2) ?>"
              transform="rotate(-90 <?= $cx ?> <?= $cy ?>)"
            >
              <title><?= htmlspecialchars((string) $tt['name']) ?>: <?= $cnt ?> lượt (<?= round($pct * 100, 1) ?>%)</title>
            </circle>
            <?php $offset += $segLen; ?>
          <?php endforeach; ?>
        </svg>

        <ul class="adm-pie-legend">
          <?php foreach ($topTours as $i => $tt): ?>
            <?php
              $cnt = max(0, (int) ($tt['bookings'] ?? 0));
              $pct = $totalTopBookings > 0 ? round(($cnt / $totalTopBookings) * 100, 1) : 0;
              $color = $pieColors[$i % count($pieColors)];
            ?>
            <li>
              <span class="adm-pie-swatch" style="background:<?= $color ?>;"></span>
              <span class="adm-pie-name"><?= htmlspecialchars((string) $tt['name']) ?></span>
              <strong><?= $cnt ?> đơn (<?= $pct ?>%)</strong>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>
  </div>
</div>

<script>
(() => {
  let currentPeriod = <?= json_encode($curPeriod) ?>;

  function fmtVnd(n) {
    return Math.round(Number(n || 0)).toLocaleString('vi-VN') + 'đ';
  }

  function renderBarSvg(bars) {
    const wrap = document.getElementById('revenueBarChartWrap');
    if (!wrap) return;
    if (!Array.isArray(bars) || bars.length === 0) {
      wrap.innerHTML = '<p class="adm-card__meta">Chưa có dữ liệu đơn đặt tour trong cơ sở dữ liệu.</p>';
      return;
    }
    const maxVal = Math.max(0, ...bars.map(b => Number(b.revenue || 0)));
    const svgW = 560, svgH = 220, padL = 12, padR = 12, padT = 22, padB = 30;
    const plotW = svgW - padL - padR;
    const plotH = svgH - padT - padB;
    const slotW = plotW / Math.max(1, bars.length);
    const barW = Math.min(44, Math.max(14, slotW * 0.56));

    const parts = [`<svg viewBox="0 0 ${svgW} ${svgH}" class="adm-svg-chart" role="img" aria-label="Biểu đồ cột doanh thu">`];
    parts.push(`<line x1="${padL}" y1="${padT + plotH}" x2="${svgW - padR}" y2="${padT + plotH}" stroke="#cbd5e1" stroke-width="1.5" />`);

    bars.forEach((b, idx) => {
      const rev = Number(b.revenue || 0);
      const ratio = maxVal > 0 ? (rev / maxVal) : 0;
      const bh = Math.max(2, Math.round(ratio * plotH));
      const cx = padL + (idx + 0.5) * slotW;
      const bx = Math.round(cx - barW / 2);
      const by = Math.round(padT + plotH - bh);
      parts.push(`<g>
        <rect x="${bx}" y="${by}" width="${barW}" height="${bh}" rx="6" fill="#2563eb">
          <title>${b.label}: ${fmtVnd(rev)}</title>
        </rect>
        <text x="${cx}" y="${svgH - 8}" text-anchor="middle" font-size="11" fill="#475569">${b.label}</text>
      </g>`);
    });

    parts.push('</svg>');
    wrap.innerHTML = parts.join('');
  }

  function applyAnalytics(an) {
    if (!an) return;
    const newUsersEl = document.getElementById('anNewUsers');
    const pLabelU    = document.getElementById('anPeriodLabelUsers');
    const totalUdb   = document.getElementById('anTotalUsersDb');
    const intRateEl  = document.getElementById('anInterestRate');
    const profitEl   = document.getElementById('anPeriodProfit');
    const errRateEl  = document.getElementById('anErrorRate');
    const errBookEl  = document.getElementById('anErrorBookings');
    const barLblEl   = document.getElementById('barPeriodLabel');
    const barRevEl   = document.getElementById('barTotalRevenue');

    if (newUsersEl) newUsersEl.textContent = '+' + (an.new_users ?? 0);
    if (pLabelU)    pLabelU.textContent    = an.period_label ?? '';
    if (totalUdb)   totalUdb.textContent   = an.total_users_db ?? 0;
    if (intRateEl)  intRateEl.textContent  = Number(an.interest_rate_pct ?? 0).toFixed(2) + '%';
    if (profitEl)   profitEl.textContent   = 'Lãi: ' + fmtVnd(an.period_profit ?? 0);
    if (errRateEl)  errRateEl.textContent  = Number(an.error_rate_pct ?? 0).toFixed(2) + '%';
    if (errBookEl)  errBookEl.textContent  = `Đơn lỗi/hủy: ${an.error_bookings ?? 0} / ${an.total_period_bookings ?? 0}`;
    if (barLblEl)   barLblEl.textContent   = an.period_label ?? '';
    if (barRevEl)   barRevEl.textContent   = fmtVnd(an.period_revenue ?? 0);

    renderBarSvg(an.revenue_bars || []);
  }

  async function pullStats() {
    try {
      const res = await fetch(`index.php?controller=Admin&action=statsJson&period=${encodeURIComponent(currentPeriod)}`, { cache: 'no-store' });
      if (!res.ok) return;
      const data = await res.json();
      if (!data.ok || !data.stats) return;
      if (data.stats.analytics) {
        applyAnalytics(data.stats.analytics);
      }
    } catch (_) {}
  }

  document.querySelectorAll('.adm-period-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
      const p = btn.getAttribute('data-period') || '7d';
      currentPeriod = p;
      document.querySelectorAll('.adm-period-btn').forEach((b) => {
        b.classList.toggle('is-active', b.getAttribute('data-period') === p);
      });
      pullStats();
    });
  });

  setInterval(pullStats, 5000);
})();
</script>
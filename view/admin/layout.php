<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>DREAMTRIP Admin — Quản trị hệ thống</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link rel="stylesheet" href="public/css/admin-dashboard.css">
</head>
<body class="adm-body">
  <div class="adm-wrap">
    <aside class="adm-side">
      <div class="adm-brand">
        <i class="fa-solid fa-shield-halved"></i>
        <span>DREAMTRIP ADMIN</span>
      </div>

      <a href="index.php?controller=Admin&action=index&tab=overview" class="adm-nav-link <?= $activeTab === 'overview' ? 'is-active' : '' ?>">
        <span><i class="fa-solid fa-gauge-high"></i> Tổng quan</span>
      </a>

      <a href="index.php?controller=Admin&action=index&tab=users" class="adm-nav-link <?= $activeTab === 'users' ? 'is-active' : '' ?>">
        <span><i class="fa-solid fa-users"></i> Người dùng</span>
        <span class="adm-badge" id="sideUserCount"><?= (int) ($stats['total_users'] ?? 0) ?></span>
      </a>

      <a href="index.php?controller=Admin&action=index&tab=tours" class="adm-nav-link <?= $activeTab === 'tours' ? 'is-active' : '' ?>">
        <span><i class="fa-solid fa-map-location-dot"></i> Tour du lịch</span>
        <span class="adm-badge"><?= (int) ($stats['total_tours'] ?? 0) ?></span>
      </a>

      <a href="index.php?controller=Admin&action=index&tab=reviews" class="adm-nav-link <?= $activeTab === 'reviews' ? 'is-active' : '' ?>">
        <span><i class="fa-solid fa-star"></i> Đánh giá</span>
        <span class="adm-badge"><?= (int) ($stats['total_reviews'] ?? 0) ?></span>
      </a>

      <a href="index.php?controller=Admin&action=index&tab=bookings" class="adm-nav-link <?= $activeTab === 'bookings' ? 'is-active' : '' ?>">
        <span><i class="fa-solid fa-receipt"></i> Đơn đặt tour</span>
        <span class="adm-badge"><?= (int) ($stats['total_bookings'] ?? 0) ?></span>
      </a>

      <a href="index.php?controller=Admin&action=index&tab=contact" class="adm-nav-link <?= $activeTab === 'contact' ? 'is-active' : '' ?>">
        <span><i class="fa-solid fa-envelope"></i> Liên hệ</span>
      </a>

      <a href="index.php?controller=Admin&action=index&tab=notifications" class="adm-nav-link <?= $activeTab === 'notifications' ? 'is-active' : '' ?>">
        <span><i class="fa-solid fa-bell"></i> Thông báo</span>
      </a>

      <div class="adm-side__footer">
        <a href="index.php" class="adm-nav-link">
          <span><i class="fa-solid fa-arrow-left"></i> Về trang chủ</span>
        </a>
      </div>
    </aside>

    <main class="adm-main">
      <div class="adm-top">
        <div class="adm-live-pill">
          <span class="adm-dot"></span>
          <span>DB Real-time • Người dùng: <strong id="liveUserCount"><?= (int) ($stats['total_users'] ?? 0) ?></strong></span>
          <small id="liveSyncTime">(<?= htmlspecialchars((string) ($stats['synced_at'] ?? '')) ?>)</small>
        </div>

        <form method="GET" action="index.php" class="adm-search">
          <input type="hidden" name="controller" value="Admin">
          <input type="hidden" name="action" value="index">
          <input type="hidden" name="tab" value="<?= htmlspecialchars($activeTab) ?>">
          <input
            type="text"
            name="q"
            value="<?= htmlspecialchars($search ?? '') ?>"
            placeholder="Tìm ID (vd: 1 hoặc #1), tên, email..."
          >
          <button type="submit" class="adm-btn adm-btn--primary">
            <i class="fa-solid fa-search"></i>
            <span>Lọc</span>
          </button>
          <?php if (!empty($search)): ?>
            <a href="index.php?controller=Admin&action=index&tab=<?= urlencode($activeTab) ?>" class="adm-btn adm-btn--muted">Xóa lọc</a>
          <?php endif; ?>
        </form>
      </div>

      <?php if (!empty($flashMsg)): ?>
        <div class="adm-alert adm-alert--ok"><?= htmlspecialchars($flashMsg) ?></div>
      <?php endif; ?>

      <?php if (!empty($flashErr)): ?>
        <div class="adm-alert adm-alert--err"><?= htmlspecialchars($flashErr) ?></div>
      <?php endif; ?>

      <?php require __DIR__ . '/router.php'; ?>
    </main>
  </div>

  <script>
  (() => {
    async function refreshRealtimeStats() {
      try {
        const res = await fetch('index.php?controller=Admin&action=statsJson', { cache: 'no-store' });
        if (!res.ok) return;
        const data = await res.json();
        if (!data.ok || !data.stats) return;
        const st = data.stats;

        const liveUserEl = document.getElementById('liveUserCount');
        const sideUserEl = document.getElementById('sideUserCount');
        const kpiUserEl  = document.getElementById('kpiTotalUsers');
        const syncEl     = document.getElementById('liveSyncTime');

        if (liveUserEl) liveUserEl.textContent = st.total_users;
        if (sideUserEl) sideUserEl.textContent = st.total_users;
        if (kpiUserEl)  kpiUserEl.textContent  = st.total_users;
        if (syncEl)     syncEl.textContent     = '(' + st.synced_at + ')';
      } catch (_) {}
    }
    setInterval(refreshRealtimeStats, 5000);
  })();
  </script>
</body>
</html>
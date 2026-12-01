<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<?php
$currentController = $_GET['controller'] ?? 'Home';
$currentAction     = $_GET['action'] ?? 'index';

if (!function_exists('isActiveNav')) {
  function isActiveNav(string $ctrl, string $act = 'index'): string {
    global $currentController, $currentAction;
    return (strcasecmp($currentController, $ctrl) === 0 && strcasecmp($currentAction, $act) === 0)
      ? 'active'
      : '';
  }
}

$navItems = [
  ['ctrl' => 'Home',     'act' => 'index', 'label' => 'Trang chủ',  'icon' => 'fa-solid fa-house'],
  ['ctrl' => 'Explore',  'act' => 'index', 'label' => 'Khám phá',   'icon' => 'fa-solid fa-compass'],
  ['ctrl' => 'Schedule', 'act' => 'index', 'label' => 'Lịch trình', 'icon' => 'fa-regular fa-calendar'],
  ['ctrl' => 'News',     'act' => 'index', 'label' => 'Tin tức',    'icon' => 'fa-regular fa-newspaper'],
  ['ctrl' => 'Review',   'act' => 'index', 'label' => 'Đánh giá',   'icon' => 'fa-regular fa-star'],
  ['ctrl' => 'Contact',  'act' => 'index', 'label' => 'Liên hệ',    'icon' => 'fa-solid fa-phone'],
];

$sessionUser = is_array($_SESSION['user'] ?? null) ? $_SESSION['user'] : [];
$currentUserName = trim((string) (
  $sessionUser['fullname']
  ?? $sessionUser['name']
  ?? $_SESSION['user_name']
  ?? ''
));
$nameParts = $currentUserName !== '' ? preg_split('/\s+/', $currentUserName) : [];
$shortUserName = !empty($nameParts) ? (string) end($nameParts) : $currentUserName;
$rawAvatar = trim((string) ($sessionUser['avatar'] ?? $_SESSION['user_avatar'] ?? ''));
$avatarUrl = ($rawAvatar !== '' && is_file(__DIR__ . '/../../' . ltrim($rawAvatar, '/')))
  ? ltrim($rawAvatar, '/')
  : '';
?>

<header class="site-header">
  <div class="header-inner">
    <!-- Logo -->
    <a class="brand-logo" href="index.php?controller=Home&action=index">
      <i class="fa-solid fa-paper-plane"></i>
      <span>DREAMTRIP</span>
    </a>

    <!-- Menu giữa (icon trên + chữ dưới + gạch chân active) -->
    <nav class="nav-menu">
      <?php foreach ($navItems as $item): ?>
        <?php $activeClass = isActiveNav($item['ctrl'], $item['act']); ?>
        <a
          class="nav-link <?= $activeClass ?>"
          href="index.php?controller=<?= urlencode($item['ctrl']) ?>&action=<?= urlencode($item['act']) ?>"
        >
          <i class="<?= htmlspecialchars($item['icon']) ?>"></i>
          <span><?= htmlspecialchars($item['label']) ?></span>
        </a>
      <?php endforeach; ?>
    </nav>

    <!-- Khu vực tài khoản bên phải -->
    <div class="nav-auth">
      <?php if ($currentUserName !== ''): ?>
        <div class="user-pill-wrap" id="headerUserWrap">
          <a
            href="index.php?controller=User&action=index"
            class="header-user-pill <?= strcasecmp($currentController, 'User') === 0 ? 'is-active' : '' ?>"
            title="Xem trang cá nhân"
          >
            <span class="header-user-pill__avatar">
              <?php if ($avatarUrl !== ''): ?>
                <img src="<?= htmlspecialchars($avatarUrl) ?>" alt="<?= htmlspecialchars($currentUserName) ?>">
              <?php else: ?>
                <i class="fa-solid fa-user"></i>
              <?php endif; ?>
            </span>
            <span class="header-user-pill__text">Xin chào, <?= htmlspecialchars($shortUserName) ?></span>
            <button
              type="button"
              class="header-user-pill__toggle"
              id="headerUserMenuBtn"
              aria-label="Mở menu tài khoản"
              aria-expanded="false"
            >
              <i class="fa-solid fa-chevron-down"></i>
            </button>
          </a>

          <div class="header-user-dropdown" id="headerUserDropdown">
            <a href="index.php?controller=User&action=index" class="header-user-dropdown__item">
              <i class="fa-solid fa-address-card"></i>
              <span>Trang cá nhân</span>
            </a>
            <a href="index.php?controller=Schedule&action=index" class="header-user-dropdown__item">
              <i class="fa-regular fa-calendar-check"></i>
              <span>Đơn đặt tour</span>
            </a>
            <a href="index.php?controller=Auth&action=logout" class="header-user-dropdown__item header-user-dropdown__item--danger">
              <i class="fa-solid fa-right-from-bracket"></i>
              <span>Đăng xuất</span>
            </a>
          </div>
        </div>
      <?php else: ?>
        <a class="auth-btn btn-ghost" href="index.php?controller=Auth&action=login">
          Đăng nhập
        </a>
        <a class="auth-btn btn-primary" href="index.php?controller=Auth&action=register">
          Đăng ký
        </a>
      <?php endif; ?>
    </div>
  </div>
</header>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const wrap = document.getElementById('headerUserWrap');
  const toggleBtn = document.getElementById('headerUserMenuBtn');
  const dropdown = document.getElementById('headerUserDropdown');
  if (!wrap || !toggleBtn || !dropdown) return;

  toggleBtn.addEventListener('click', (e) => {
    e.preventDefault();
    e.stopPropagation();
    const isOpen = dropdown.classList.toggle('is-open');
    toggleBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
  });

  document.addEventListener('click', (e) => {
    if (!wrap.contains(e.target)) {
      dropdown.classList.remove('is-open');
      toggleBtn.setAttribute('aria-expanded', 'false');
    }
  });
});
</script>
<?php
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

$fullname = (string) ($user['fullname'] ?? 'Người dùng');
$email    = (string) ($user['email'] ?? '');
$phone    = (string) ($user['phone'] ?? 'Chưa cập nhật');
$district = trim((string) ($user['district'] ?? ''));
$province = trim((string) ($user['province'] ?? ''));

// Ghép địa chỉ từ district + province trong DB
$addressParts = array_filter([$district, $province], fn($v) => $v !== '');
$address = !empty($addressParts) ? implode(', ', $addressParts) : 'Chưa cập nhật';

// Định dạng ngày sinh (xử lý cả trường hợp '0000-00-00' trong DB)
$rawBirthday = trim((string) ($user['birthday'] ?? ''));
if ($rawBirthday !== '' && $rawBirthday !== '0000-00-00') {
  $ts = strtotime($rawBirthday);
  $birthdayFormatted = $ts ? date('d/m/Y', $ts) : $rawBirthday;
  $birthdayInput = $ts ? date('Y-m-d', $ts) : '';
} else {
  $birthdayFormatted = 'Chưa cập nhật';
  $birthdayInput = '';
}

$bannerBg = is_file(__DIR__ . '/../../public/images/slide/slide_2.jpg')
  ? 'public/images/slide/slide_2.jpg'
  : (is_file(__DIR__ . '/../../public/images/slide/slide.jpg')
    ? 'public/images/slide/slide.jpg'
    : 'public/images/tours/halong.jpg');
?>

<link rel="stylesheet" href="public/css/user-index.css">

<section class="user-dashboard">
  <div class="user-dashboard__container">
    <!-- SIDEBAR TRÁI -->
    <aside class="user-sidebar">
      <div class="user-sidebar__profile">
        <div class="user-sidebar__avatar-wrap">
          <div class="user-sidebar__avatar">
            <i class="fa-solid fa-user"></i>
          </div>
          <span class="user-sidebar__cam" title="Ảnh đại diện">
            <i class="fa-solid fa-camera"></i>
          </span>
        </div>
        <h2 class="user-sidebar__name"><?= htmlspecialchars($fullname) ?></h2>
        <p class="user-sidebar__email"><?= htmlspecialchars($email) ?></p>
      </div>

      <nav class="user-sidebar__menu">
        <a href="#profileSection" class="user-sidebar__link is-active" data-tab="profile">
          <i class="fa-solid fa-address-card"></i>
          <span>Trang cá nhân</span>
        </a>
        <a href="index.php?controller=Schedule&action=index" class="user-sidebar__link">
          <i class="fa-regular fa-calendar-check"></i>
          <span>Đơn đặt tour</span>
        </a>
        <a href="index.php?controller=Explore&action=index" class="user-sidebar__link">
          <i class="fa-regular fa-heart"></i>
          <span>Tour yêu thích</span>
        </a>
        <a href="index.php?controller=Review&action=index" class="user-sidebar__link">
          <i class="fa-solid fa-star"></i>
          <span>Đánh giá của tôi</span>
        </a>
        <a href="#walletSection" class="user-sidebar__link" data-tab="wallet">
          <i class="fa-solid fa-wallet"></i>
          <span>Ví của tôi</span>
        </a>
        <a href="#notiSection" class="user-sidebar__link" data-tab="noti">
          <i class="fa-regular fa-bell"></i>
          <span>Thông báo</span>
          <span class="user-sidebar__badge">2</span>
        </a>
        <a href="#editProfileModal" class="user-sidebar__link" id="openEditProfileSidebar">
          <i class="fa-solid fa-gear"></i>
          <span>Cài đặt tài khoản</span>
        </a>
        <a href="index.php?controller=Auth&action=logout" class="user-sidebar__link user-sidebar__link--logout">
          <i class="fa-solid fa-right-from-bracket"></i>
          <span>Đăng xuất</span>
        </a>
      </nav>
    </aside>

    <!-- NỘI DUNG PHẢI -->
    <div class="user-main">
      <!-- Banner đầu trang -->
      <div class="user-banner" style="background-image: url('<?= htmlspecialchars($bannerBg) ?>');">
        <div class="user-banner__text">
          <span>Khám phá thế giới<br>cùng DREAMTRIP!</span>
        </div>
      </div>

      <?php if ($successMsg !== ''): ?>
        <div class="user-alert user-alert--success">
          <i class="fa-solid fa-circle-check"></i>
          <span><?= htmlspecialchars($successMsg) ?></span>
        </div>
      <?php elseif ($errorMsg !== ''): ?>
        <div class="user-alert user-alert--error">
          <i class="fa-solid fa-circle-exclamation"></i>
          <span><?= htmlspecialchars($errorMsg) ?></span>
        </div>
      <?php endif; ?>

      <!-- Hàng 1: Thông tin cá nhân (Trái) & Thống kê của bạn (Phải) -->
      <div class="user-grid-top" id="profileSection">
        <div class="user-card">
          <div class="user-card__head">
            <h3>
              <i class="fa-solid fa-user"></i>
              <span>Thông tin cá nhân</span>
            </h3>
            <button type="button" class="user-edit-btn" id="toggleEditProfileBtn">
              <i class="fa-solid fa-pen"></i>
              <span>Chỉnh sửa</span>
            </button>
          </div>

          <!-- Chế độ xem từ Database -->
          <div class="user-info-grid" id="userInfoView">
            <div class="user-info-item">
              <span class="user-info-item__icon"><i class="fa-regular fa-user"></i></span>
              <div>
                <small>Họ và tên</small>
                <strong><?= htmlspecialchars($fullname) ?></strong>
              </div>
            </div>

            <div class="user-info-item">
              <span class="user-info-item__icon"><i class="fa-regular fa-calendar"></i></span>
              <div>
                <small>Ngày sinh</small>
                <strong><?= htmlspecialchars($birthdayFormatted) ?></strong>
              </div>
            </div>

            <div class="user-info-item">
              <span class="user-info-item__icon"><i class="fa-regular fa-envelope"></i></span>
              <div>
                <small>Email</small>
                <strong><?= htmlspecialchars($email) ?></strong>
              </div>
            </div>

            <div class="user-info-item">
              <span class="user-info-item__icon"><i class="fa-solid fa-location-dot"></i></span>
              <div>
                <small>Địa chỉ (Quận/Huyện, Tỉnh/TP)</small>
                <strong><?= htmlspecialchars($address) ?></strong>
              </div>
            </div>

            <div class="user-info-item">
              <span class="user-info-item__icon"><i class="fa-solid fa-phone"></i></span>
              <div>
                <small>Số điện thoại</small>
                <strong><?= htmlspecialchars($phone !== '' ? $phone : 'Chưa cập nhật') ?></strong>
              </div>
            </div>

            <div class="user-info-item">
              <span class="user-info-item__icon"><i class="fa-regular fa-clock"></i></span>
              <div>
                <small>Ngày tham gia</small>
                <strong><?= htmlspecialchars((string) ($user['created_at'] ?? '')) ?></strong>
              </div>
            </div>
          </div>

          <!-- Form chỉnh sửa lưu xuống Database -->
          <form action="index.php?controller=User&action=index" method="POST" class="user-edit-form is-hidden" id="userEditForm">
            <input type="hidden" name="form_action" value="update_profile">
            <div class="user-edit-form__grid">
              <label>
                <span>Họ và tên</span>
                <input type="text" name="fullname" value="<?= htmlspecialchars($fullname) ?>" required>
              </label>
              <label>
                <span>Ngày sinh</span>
                <input type="date" name="birthday" value="<?= htmlspecialchars($birthdayInput) ?>">
              </label>
              <label>
                <span>Số điện thoại</span>
                <input type="text" name="phone" value="<?= htmlspecialchars((string) ($user['phone'] ?? '')) ?>">
              </label>
              <label>
                <span>Quận / Huyện</span>
                <input type="text" name="district" value="<?= htmlspecialchars($district) ?>">
              </label>
              <label>
                <span>Tỉnh / Thành phố</span>
                <input type="text" name="province" value="<?= htmlspecialchars($province) ?>">
              </label>
              <label>
                <span>Email (không đổi)</span>
                <input type="email" value="<?= htmlspecialchars($email) ?>" disabled>
              </label>
            </div>
            <div class="user-edit-form__actions">
              <button type="button" class="user-btn-cancel" id="cancelEditProfileBtn">Hủy</button>
              <button type="submit" class="user-btn-save">Lưu thay đổi</button>
            </div>
          </form>
        </div>

        <!-- Thống kê của bạn -->
        <div class="user-card">
          <div class="user-card__head">
            <h3>
              <i class="fa-solid fa-chart-simple"></i>
              <span>Thống kê của bạn</span>
            </h3>
          </div>

          <div class="user-stats-list">
            <div class="user-stat-item">
              <span class="user-stat-item__icon user-stat-item__icon--blue">
                <i class="fa-solid fa-plane-departure"></i>
              </span>
              <div>
                <strong><?= (int) $stats['bookings'] ?></strong>
                <small>Đơn đặt tour</small>
              </div>
            </div>

            <div class="user-stat-item">
              <span class="user-stat-item__icon user-stat-item__icon--pink">
                <i class="fa-solid fa-heart"></i>
              </span>
              <div>
                <strong><?= (int) $stats['favorites'] ?></strong>
                <small>Tour yêu thích</small>
              </div>
            </div>

            <div class="user-stat-item">
              <span class="user-stat-item__icon user-stat-item__icon--amber">
                <i class="fa-solid fa-star"></i>
              </span>
              <div>
                <strong><?= (int) $stats['reviews'] ?></strong>
                <small>Đánh giá</small>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Hàng 2: Đơn đặt tour gần đây & Tour yêu thích -->
      <div class="user-grid-bottom">
        <div class="user-card">
          <div class="user-card__head">
            <h3>
              <i class="fa-regular fa-calendar-check"></i>
              <span>Đơn đặt tour gần đây</span>
            </h3>
            <a href="index.php?controller=Schedule&action=index" class="user-card__more">Xem tất cả →</a>
          </div>

          <div class="user-mini-tour">
            <img src="public/images/tours/halong.jpg" alt="Tour Hạ Long 2 ngày 1 đêm">
            <div class="user-mini-tour__info">
              <h4>Tour Hạ Long 2 ngày 1 đêm</h4>
              <p><i class="fa-regular fa-calendar"></i> 20/04/2025</p>
              <span class="user-status-badge">Đã hoàn thành</span>
            </div>
            <a href="index.php?controller=Explore&action=index" class="user-mini-tour__btn">Xem chi tiết</a>
          </div>
        </div>

        <div class="user-card">
          <div class="user-card__head">
            <h3>
              <i class="fa-solid fa-heart"></i>
              <span>Tour yêu thích</span>
            </h3>
            <a href="index.php?controller=Explore&action=index" class="user-card__more">Xem tất cả →</a>
          </div>

          <div class="user-mini-tour">
            <img src="public/images/tours/hoian.jpg" alt="Tour Hội An - Đà Nẵng" onerror="this.src='public/images/tours/halong.jpg'">
            <div class="user-mini-tour__info">
              <h4>Tour Hội An - Đà Nẵng</h4>
              <p class="user-mini-tour__rating"><i class="fa-solid fa-star"></i> 5.0 <span>(1.245 đánh giá)</span></p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const toggleBtn = document.getElementById('toggleEditProfileBtn');
  const sidebarEditBtn = document.getElementById('openEditProfileSidebar');
  const cancelBtn = document.getElementById('cancelEditProfileBtn');
  const viewBox = document.getElementById('userInfoView');
  const editForm = document.getElementById('userEditForm');

  const openEdit = () => {
    if (!viewBox || !editForm) return;
    viewBox.classList.add('is-hidden');
    editForm.classList.remove('is-hidden');
  };

  const closeEdit = () => {
    if (!viewBox || !editForm) return;
    editForm.classList.add('is-hidden');
    viewBox.classList.remove('is-hidden');
  };

  if (toggleBtn) toggleBtn.addEventListener('click', openEdit);
  if (sidebarEditBtn) {
    sidebarEditBtn.addEventListener('click', (e) => {
      e.preventDefault();
      openEdit();
      editForm?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });
  }
  if (cancelBtn) cancelBtn.addEventListener('click', closeEdit);
});
</script>
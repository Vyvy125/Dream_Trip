<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$bgContactImg = is_file(__DIR__ . '/../../public/images/slide/slide_2.jpg')
  ? 'public/images/slide/slide_2.jpg'
  : (is_file(__DIR__ . '/../../public/images/slide/slide.jpg')
    ? 'public/images/slide/slide.jpg'
    : 'public/images/tours/halong.jpg');

$officeImg = is_file(__DIR__ . '/../../public/images/banners/office.jpg')
  ? 'public/images/banners/office.jpg'
  : (is_file(__DIR__ . '/../../public/images/tours/halong.jpg')
    ? 'public/images/tours/halong.jpg'
    : $bgContactImg);

$faqs = [
  [
    'q' => 'Làm thế nào để đặt tour du lịch tại DREAMTRIP?',
    'a' => 'Bạn có thể vào mục Khám phá hoặc Lịch trình, chọn tour mong muốn, xem chi tiết hành trình và gửi yêu cầu đặt tour hoặc liên hệ trực tiếp hotline 1900 1234 để được tư vấn nhanh.',
  ],
  [
    'q' => 'Tôi có thể hủy tour sau khi đặt không?',
    'a' => 'Bạn có thể hủy hoặc đổi lịch tour theo chính sách từng hành trình. Vui lòng liên hệ sớm với đội ngũ hỗ trợ của DREAMTRIP để được hướng dẫn chi tiết mức phí áp dụng (nếu có).',
  ],
  [
    'q' => 'Phương thức thanh toán tại DREAMTRIP là gì?',
    'a' => 'DREAMTRIP hỗ trợ thanh toán linh hoạt qua chuyển khoản ngân hàng, ví điện tử phổ biến hoặc thanh toán trực tiếp tại văn phòng.',
  ],
];
?>

<link rel="stylesheet" href="public/css/contact-index.css">

<!-- 1. BANNER LIÊN HỆ -->
<section
  class="contact-hero"
  style="background-image: url('<?= htmlspecialchars($bgContactImg, ENT_QUOTES, 'UTF-8') ?>');"
>
  <div class="contact-hero__inner">
    <div class="contact-hero__content">
      <h1 class="contact-hero__title">Liên hệ với chúng tôi</h1>
      <p class="contact-hero__subtitle">
        DREAMTRIP luôn sẵn sàng lắng nghe<br>
        và hỗ trợ bạn!
      </p>
      <span class="contact-hero__underline" aria-hidden="true"></span>
    </div>
  </div>
</section>

<div class="contact-page-wrap">
  <div class="contact-page__container">

    <!-- 2. THÔNG TIN LIÊN HỆ (TRÁI) & GỬI TIN NHẮN (PHẢI) -->
    <div class="contact-top-grid">
      <aside class="contact-box contact-info-panel">
        <h2 class="contact-box__heading">
          <i class="fa-solid fa-headset"></i>
          <span>Thông tin liên hệ</span>
        </h2>

        <div class="contact-info-list">
          <div class="contact-info-item">
            <span class="contact-info-item__icon">
              <i class="fa-solid fa-phone"></i>
            </span>
            <div>
              <div class="contact-info-item__label">Hotline</div>
              <div class="contact-info-item__value contact-info-item__value--bold">1900 1234</div>
              <div class="contact-info-item__note">(8:00 - 22:00, tất cả các ngày)</div>
            </div>
          </div>

          <div class="contact-info-item">
            <span class="contact-info-item__icon">
              <i class="fa-solid fa-envelope"></i>
            </span>
            <div>
              <div class="contact-info-item__label">Email</div>
              <div class="contact-info-item__value">support@dreamtrip.vn</div>
            </div>
          </div>

          <div class="contact-info-item">
            <span class="contact-info-item__icon">
              <i class="fa-solid fa-location-dot"></i>
            </span>
            <div>
              <div class="contact-info-item__label">Địa chỉ</div>
              <div class="contact-info-item__value">123 Nguyễn Văn Cừ, Quận 1, TP.HCM</div>
            </div>
          </div>

          <div class="contact-info-item">
            <span class="contact-info-item__icon">
              <i class="fa-solid fa-share-nodes"></i>
            </span>
            <div>
              <div class="contact-info-item__label">Theo dõi chúng tôi</div>
              <div class="contact-socials">
                <a href="#" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
                <a href="#" aria-label="YouTube"><i class="fa-brands fa-youtube"></i></a>
                <a href="#" aria-label="TikTok"><i class="fa-brands fa-tiktok"></i></a>
                <a href="#" aria-label="Zalo"><span>Zalo</span></a>
              </div>
            </div>
          </div>
        </div>

        <div class="contact-info-slogan">
          <span>Cùng DREAMTRIP,<br>khám phá thế giới!</span>
          <span class="contact-info-slogan__heart" aria-hidden="true">♡</span>
        </div>
      </aside>

      <div class="contact-box contact-msg-panel">
        <h2 class="contact-box__heading">
          <i class="fa-solid fa-paper-plane"></i>
          <span>Gửi tin nhắn cho chúng tôi</span>
        </h2>
        <p class="contact-msg-panel__desc">
          Hãy để lại thông tin và câu hỏi của bạn, chúng tôi sẽ phản hồi sớm nhất!
        </p>

        <?php if (!empty($submitted)): ?>
          <div class="contact-alert contact-alert--success" id="contactSuccessAlert">
            <i class="fa-solid fa-circle-check"></i>
            <span>Cảm ơn bạn đã gửi tin nhắn! DREAMTRIP sẽ liên hệ phản hồi sớm nhất.</span>
          </div>
        <?php elseif (!empty($errorMsg)): ?>
          <div class="contact-alert contact-alert--error">
            <i class="fa-solid fa-circle-exclamation"></i>
            <span><?= htmlspecialchars($errorMsg) ?></span>
          </div>
        <?php endif; ?>

        <form action="index.php?controller=Contact&action=index" method="POST" class="contact-msg-form">
          <div class="contact-msg-form__row">
            <div class="contact-field">
              <label for="fullname">
                <i class="fa-regular fa-user"></i>
                <span>Họ và tên *</span>
              </label>
              <input
                type="text"
                id="fullname"
                name="fullname"
                value="<?= htmlspecialchars($formData['fullname'] ?? '') ?>"
                placeholder="Họ và tên *"
                required
              >
            </div>

            <div class="contact-field">
              <label for="email">
                <i class="fa-regular fa-envelope"></i>
                <span>Email của bạn *</span>
              </label>
              <input
                type="email"
                id="email"
                name="email"
                value="<?= htmlspecialchars($formData['email'] ?? '') ?>"
                placeholder="Email của bạn *"
                required
              >
            </div>
          </div>

          <div class="contact-field">
            <label for="subject">
              <i class="fa-solid fa-border-all"></i>
              <span>Chủ đề</span>
            </label>
            <select id="subject" name="subject">
              <?php
                $subjects = [
                  'Chọn chủ đề' => '',
                  'Tư vấn tour du lịch' => 'Tư vấn tour du lịch',
                  'Đặt chỗ & lịch trình' => 'Đặt chỗ & lịch trình',
                  'Hỗ trợ thanh toán / hủy tour' => 'Hỗ trợ thanh toán / hủy tour',
                  'Góp ý dịch vụ' => 'Góp ý dịch vụ',
                ];
                $curSub = $formData['subject'] ?? '';
              ?>
              <?php foreach ($subjects as $label => $val): ?>
                <option value="<?= htmlspecialchars($val) ?>" <?= $curSub === $val ? 'selected' : '' ?>>
                  <?= htmlspecialchars($label) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="contact-field">
            <label for="message">
              <i class="fa-regular fa-message"></i>
              <span>Nội dung tin nhắn *</span>
            </label>
            <textarea
              id="message"
              name="message"
              rows="4"
              placeholder="Nhập nội dung tại đây..."
              required
            ><?= htmlspecialchars($formData['message'] ?? '') ?></textarea>
          </div>

          <div class="contact-msg-form__submit-wrap">
            <button type="submit" class="contact-msg-form__btn">
              <i class="fa-solid fa-paper-plane"></i>
              <span>Gửi tin nhắn</span>
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- 3. BẢN ĐỒ VỊ TRÍ (TRÁI) & VĂN PHÒNG DREAMTRIP (PHẢI) -->
    <div class="contact-mid-grid">
      <div class="contact-box contact-map-box">
        <h2 class="contact-box__heading">
          <i class="fa-solid fa-location-dot"></i>
          <span>Bản đồ vị trí</span>
        </h2>

        <div class="contact-map-canvas" id="contactMapCanvas" data-zoom="1">
          <div class="contact-map-road contact-map-road--h1">Công viên Lê Văn Tám</div>
          <div class="contact-map-road contact-map-road--h2">Đường Nguyễn Văn Cừ</div>
          <div class="contact-map-road contact-map-road--v1">Đường Cách Mạng Tháng 8</div>
          <div class="contact-map-poi contact-map-poi--church">
            <i class="fa-solid fa-church"></i>
            <span>Nhà thờ Tân Định</span>
          </div>
          <div class="contact-map-pin" title="DREAMTRIP - 123 Nguyễn Văn Cừ, Quận 1, TP.HCM">
            <span class="contact-map-pin__dot"></span>
            <span class="contact-map-pin__label">DREAMTRIP</span>
          </div>

          <div class="contact-map-zoom">
            <button type="button" id="mapZoomIn" aria-label="Phóng to bản đồ">+</button>
            <button type="button" id="mapZoomOut" aria-label="Thu nhỏ bản đồ">−</button>
          </div>
        </div>
      </div>

      <div class="contact-box contact-office-box">
        <h2 class="contact-box__heading">
          <i class="fa-solid fa-building"></i>
          <span>Văn phòng DREAMTRIP</span>
        </h2>
        <p class="contact-office-box__addr">123 Nguyễn Văn Cừ, Quận 1, TPHCM</p>

        <div class="contact-office-box__content">
          <div class="contact-office-box__photo">
            <img src="<?= htmlspecialchars($officeImg, ENT_QUOTES, 'UTF-8') ?>" alt="Văn phòng DREAMTRIP" loading="lazy">
            <span class="contact-office-box__brand">
              <i class="fa-solid fa-paper-plane"></i> DREAMTRIP
            </span>
          </div>

          <div class="contact-hours">
            <div class="contact-hours__title">
              <i class="fa-regular fa-clock"></i>
              <span>Giờ làm việc</span>
            </div>
            <div class="contact-hours__row">
              <strong>Thứ 2 - Thứ 6</strong>
              <span>: 8:00 - 22:00</span>
            </div>
            <div class="contact-hours__row">
              <strong>Thứ 7 - Chủ nhật</strong>
              <span>: 8:00 - 20:00</span>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- 4. CÂU HỎI THƯỜNG GẶP -->
    <section class="contact-box contact-faq-box">
      <div class="contact-faq-box__head">
        <h2 class="contact-box__heading">
          <i class="fa-solid fa-circle-question"></i>
          <span>Câu hỏi thường gặp</span>
        </h2>
        <a href="index.php?controller=Contact&action=moreQ" class="contact-faq-box__more">
          <span>Xem thêm</span>
          <i class="fa-solid fa-arrow-right"></i>
        </a>
      </div>

      <div class="contact-faq-list">
        <?php foreach ($faqs as $idx => $faq): ?>
          <div class="contact-faq-item">
            <button
              type="button"
              class="contact-faq-item__btn"
              aria-expanded="false"
              id="faqBtn<?= $idx ?>"
            >
              <span><?= htmlspecialchars($faq['q']) ?></span>
              <i class="fa-solid fa-chevron-down"></i>
            </button>
            <div class="contact-faq-item__panel">
              <p><?= htmlspecialchars($faq['a']) ?></p>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </section>

  </div>
</div>
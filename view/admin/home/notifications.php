<div class="adm-card">
  <h3 class="adm-card__title">Gửi Thông báo</h3>
  <form method="POST" action="index.php?controller=Admin&action=index&tab=notifications" class="adm-grid-form">
    <input type="hidden" name="crud_action" value="send_notification">
    <input type="hidden" name="target_tab" value="notifications">

    <select name="target_user_id">
      <option value="0">Tất cả người dùng</option>
      <?php foreach ($users as $u): ?>
        <option value="<?= (int) ($u['id'] ?? 0) ?>">
          #<?= (int) ($u['id'] ?? 0) ?> — <?= htmlspecialchars((string) ($u['fullname'] ?? $u['name'] ?? $u['email'] ?? '')) ?>
        </option>
      <?php endforeach; ?>
    </select>

    <select name="category">
      <option value="system">system</option>
      <option value="promo">promo</option>
      <option value="booking">booking</option>
    </select>

    <input type="text" name="title" placeholder="Tiêu đề thông báo *" required>
    <input type="text" name="message" placeholder="Nội dung thông báo *" required class="adm-form__span-2">

    <button type="submit" class="adm-btn adm-btn--primary">
      <i class="fa-solid fa-paper-plane"></i>
      <span>Gửi ngay</span>
    </button>
  </form>
</div>

<div class="adm-card">
  <h3 class="adm-card__title">Thông báo đã gửi (<?= count($notifications) ?>)</h3>
  <table class="adm-table">
    <thead>
      <tr>
        <th>ID</th>
        <th>User ID</th>
        <th>Tiêu đề</th>
        <th>Nội dung</th>
        <th>Thao tác</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($notifications as $n): ?>
        <tr>
          <td>#<?= (int) ($n['id'] ?? 0) ?></td>
          <td>#<?= (int) ($n['user_id'] ?? 0) ?></td>
          <td><strong><?= htmlspecialchars((string) ($n['title'] ?? '')) ?></strong></td>
          <td><?= htmlspecialchars((string) ($n['message'] ?? '')) ?></td>
          <td>
            <form method="POST" action="index.php?controller=Admin&action=index&tab=notifications" class="adm-inline-form" onsubmit="return confirm('Xóa thông báo này?');">
              <input type="hidden" name="crud_action" value="delete_notification">
              <input type="hidden" name="id" value="<?= (int) ($n['id'] ?? 0) ?>">
              <button type="submit" class="adm-btn adm-btn--danger">Xóa</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
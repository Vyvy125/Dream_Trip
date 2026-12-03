<div class="adm-card">
  <h3 class="adm-card__title">Danh sách Đơn đặt tour (<?= count($bookings) ?>)</h3>
  <table class="adm-table">
    <thead>
      <tr>
        <th>Mã đơn</th>
        <th>User ID</th>
        <th>Ngày khởi hành</th>
        <th>Khách</th>
        <th>Tổng tiền</th>
        <th>Trạng thái</th>
        <th>Thao tác</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($bookings as $b): ?>
        <?php
          $bookingId = (int) ($b['id'] ?? 0);
          $st = strtolower(trim((string) ($b['status'] ?? 'pending')));
          $totalAmt = (float) ($b['total_price'] ?? $b['price'] ?? 0);
          $isPaid = in_array($st, ['paid', 'confirmed', 'completed', 'success'], true);
          $isCancelled = in_array($st, ['cancelled', 'canceled', 'refunded'], true);
          $codeText = (string) ($b['booking_code'] ?? ('#' . $bookingId));
        ?>
        <tr>
          <td>
            <strong><?= htmlspecialchars($codeText) ?></strong>
            <?php if ($isCancelled && $totalAmt > 0): ?>
              <div style="font-size:12px;color:#047857;margin-top:3px;">
                Đã hoàn: <?= number_format($totalAmt, 0, ',', '.') . 'đ' ?>
              </div>
            <?php endif; ?>
          </td>
          <td>#<?= (int) ($b['user_id'] ?? 0) ?></td>
          <td><?= htmlspecialchars((string) ($b['departure_date'] ?? '')) ?></td>
          <td><?= (int) ($b['guests'] ?? 1) ?></td>
          <td><strong><?= number_format($totalAmt, 0, ',', '.') . 'đ' ?></strong></td>
          <td>
            <form method="POST" action="index.php?controller=Admin&action=index&tab=bookings" class="adm-inline-flex">
              <input type="hidden" name="crud_action" value="update_booking_status">
              <input type="hidden" name="id" value="<?= $bookingId ?>">
              <select name="status">
                <option value="pending" <?= $st === 'pending' ? 'selected' : '' ?>>pending</option>
                <option value="paid" <?= $st === 'paid' ? 'selected' : '' ?>>paid</option>
                <option value="cancelled" <?= $st === 'cancelled' ? 'selected' : '' ?>>cancelled</option>
              </select>
              <button type="submit" class="adm-btn adm-btn--muted">Lưu</button>
            </form>
          </td>
          <td class="adm-table__actions">
            <?php if ($isPaid): ?>
              <form
                method="POST"
                action="index.php?controller=Admin&action=index&tab=bookings"
                class="adm-inline-form"
                onsubmit="return confirm('Hủy đơn <?= htmlspecialchars($codeText, ENT_QUOTES, 'UTF-8') ?> và hoàn <?= number_format($totalAmt, 0, ',', '.') . 'đ' ?> vào ví người dùng?');"
              >
                <input type="hidden" name="crud_action" value="update_booking_status">
                <input type="hidden" name="id" value="<?= $bookingId ?>">
                <input type="hidden" name="status" value="cancelled">
                <button type="submit" class="adm-btn adm-btn--primary">Hủy & Hoàn tiền</button>
              </form>
            <?php endif; ?>

            <form
              method="POST"
              action="index.php?controller=Admin&action=index&tab=bookings"
              class="adm-inline-form"
              onsubmit="return confirm('Xóa đơn <?= htmlspecialchars($codeText, ENT_QUOTES, 'UTF-8') ?>?');"
            >
              <input type="hidden" name="crud_action" value="delete_booking">
              <input type="hidden" name="id" value="<?= $bookingId ?>">
              <button type="submit" class="adm-btn adm-btn--danger">Xóa</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
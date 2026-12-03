<div class="adm-card">
  <h3 class="adm-card__title">Thêm / Sửa Tour du lịch</h3>
  <form method="POST" action="index.php?controller=Admin&action=index&tab=tours" class="adm-grid-form" id="tourForm">
    <input type="hidden" name="crud_action" value="save_tour">
    <input type="hidden" name="target_tab" value="tours">
    <input type="hidden" name="id" id="tourId" value="0">

    <input type="text" name="title" id="tourTitle" placeholder="Tên tour *" required>
    <input type="text" name="destination" id="tourDest" placeholder="Điểm đến">
    <input type="text" name="departure_location" id="tourDepart" placeholder="Điểm khởi hành" value="Đà Nẵng">
    <input type="text" name="duration" id="tourDuration" placeholder="Thời gian (VD: 3 ngày 2 đêm)" value="3 ngày 2 đêm">
    <input type="number" step="1000" name="price" id="tourPrice" placeholder="Giá (VNĐ)" value="3500000">
    <input type="text" name="image" id="tourImage" placeholder="Tên ảnh (VD: halong.jpg)" value="halong.jpg">
    <input type="text" name="description" id="tourDesc" placeholder="Mô tả ngắn" class="adm-form__span-2">

    <div class="adm-form__actions">
      <button type="submit" class="adm-btn adm-btn--primary">
        <i class="fa-solid fa-save"></i>
        <span>Lưu tour</span>
      </button>
      <button type="button" class="adm-btn adm-btn--muted" onclick="resetTourForm()">Mới</button>
    </div>
  </form>
</div>

<div class="adm-card">
  <h3 class="adm-card__title">Danh sách Tour (<?= count($tours) ?>)</h3>
  <table class="adm-table">
    <thead>
      <tr>
        <th>ID</th>
        <th>Tên tour</th>
        <th>Điểm đến / Khởi hành</th>
        <th>Thời gian</th>
        <th>Giá</th>
        <th>Thao tác</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($tours as $t): ?>
        <tr>
          <td>#<?= (int) ($t['id'] ?? 0) ?></td>
          <td><strong><?= htmlspecialchars((string) ($t['title'] ?? '')) ?></strong></td>
          <td><?= htmlspecialchars((string) ($t['destination'] ?? '')) ?> (<?= htmlspecialchars((string) ($t['departure_location'] ?? '')) ?>)</td>
          <td><?= htmlspecialchars((string) ($t['duration'] ?? '')) ?></td>
          <td><?= number_format((float) ($t['price'] ?? 0), 0, ',', '.') . 'đ' ?></td>
          <td class="adm-table__actions">
            <button type="button" class="adm-btn adm-btn--muted" onclick='editTour(<?= json_encode($t, JSON_HEX_APOS | JSON_HEX_TAG) ?>)'>Sửa</button>
            <form method="POST" action="index.php?controller=Admin&action=index&tab=tours" class="adm-inline-form" onsubmit="return confirm('Xóa tour này?');">
              <input type="hidden" name="crud_action" value="delete_tour">
              <input type="hidden" name="id" value="<?= (int) ($t['id'] ?? 0) ?>">
              <button type="submit" class="adm-btn adm-btn--danger">Xóa</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<script>
function editTour(t) {
  document.getElementById('tourId').value = t.id || 0;
  document.getElementById('tourTitle').value = t.title || '';
  document.getElementById('tourDest').value = t.destination || '';
  document.getElementById('tourDepart').value = t.departure_location || 'Đà Nẵng';
  document.getElementById('tourDuration').value = t.duration || '3 ngày 2 đêm';
  document.getElementById('tourPrice').value = t.price || 0;
  document.getElementById('tourImage').value = t.image || 'halong.jpg';
  document.getElementById('tourDesc').value = t.description || '';
  window.scrollTo({ top: 0, behavior: 'smooth' });
}
function resetTourForm() {
  document.getElementById('tourForm').reset();
  document.getElementById('tourId').value = 0;
}
</script>
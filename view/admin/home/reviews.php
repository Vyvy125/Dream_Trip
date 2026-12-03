<div class="adm-card">
  <h3 class="adm-card__title">Thêm / Sửa Bài đánh giá</h3>
  <form method="POST" action="index.php?controller=Admin&action=index&tab=reviews" class="adm-grid-form" id="reviewForm">
    <input type="hidden" name="crud_action" value="save_review">
    <input type="hidden" name="target_tab" value="reviews">
    <input type="hidden" name="id" id="reviewId" value="0">

    <input type="text" name="author_name" id="reviewAuthor" placeholder="Người đánh giá *" required>
    <input type="text" name="tour_name" id="reviewTour" placeholder="Tên tour">
    <select name="rating" id="reviewRating">
      <option value="5">5 sao</option>
      <option value="4">4 sao</option>
      <option value="3">3 sao</option>
      <option value="2">2 sao</option>
      <option value="1">1 sao</option>
    </select>
    <input type="text" name="comment" id="reviewComment" placeholder="Nội dung đánh giá *" required class="adm-form__span-2">

    <div class="adm-form__actions">
      <button type="submit" class="adm-btn adm-btn--primary">
        <i class="fa-solid fa-save"></i>
        <span>Lưu đánh giá</span>
      </button>
      <button type="button" class="adm-btn adm-btn--muted" onclick="resetReviewForm()">Mới</button>
    </div>
  </form>
</div>

<div class="adm-card">
  <h3 class="adm-card__title">Danh sách Đánh giá (<?= count($reviews) ?>)</h3>
  <table class="adm-table">
    <thead>
      <tr>
        <th>ID</th>
        <th>Người đánh giá</th>
        <th>Tour</th>
        <th>Sao</th>
        <th>Nội dung</th>
        <th>Thao tác</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($reviews as $r): ?>
        <tr>
          <td>#<?= (int) ($r['id'] ?? 0) ?></td>
          <td><strong><?= htmlspecialchars((string) ($r['author_name'] ?? '')) ?></strong></td>
          <td><?= htmlspecialchars((string) ($r['tour_name'] ?? '')) ?></td>
          <td><?= (int) ($r['rating'] ?? 5) ?>★</td>
          <td><?= htmlspecialchars((string) ($r['comment'] ?? '')) ?></td>
          <td class="adm-table__actions">
            <button type="button" class="adm-btn adm-btn--muted" onclick='editReview(<?= json_encode($r, JSON_HEX_APOS | JSON_HEX_TAG) ?>)'>Sửa</button>
            <form method="POST" action="index.php?controller=Admin&action=index&tab=reviews" class="adm-inline-form" onsubmit="return confirm('Xóa đánh giá này?');">
              <input type="hidden" name="crud_action" value="delete_review">
              <input type="hidden" name="id" value="<?= (int) ($r['id'] ?? 0) ?>">
              <button type="submit" class="adm-btn adm-btn--danger">Xóa</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<script>
function editReview(r) {
  document.getElementById('reviewId').value = r.id || 0;
  document.getElementById('reviewAuthor').value = r.author_name || '';
  document.getElementById('reviewTour').value = r.tour_name || '';
  document.getElementById('reviewRating').value = r.rating || 5;
  document.getElementById('reviewComment').value = r.comment || '';
  window.scrollTo({ top: 0, behavior: 'smooth' });
}
function resetReviewForm() {
  document.getElementById('reviewForm').reset();
  document.getElementById('reviewId').value = 0;
}
</script>
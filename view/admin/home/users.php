<div class="adm-card">
  <h3 class="adm-card__title">Thêm / Sửa Người dùng (Tổng thực tế: <?= (int) ($stats['total_users'] ?? 0) ?>)</h3>
  <form method="POST" action="index.php?controller=Admin&action=index&tab=users" class="adm-grid-form" id="userForm">
    <input type="hidden" name="crud_action" value="save_user">
    <input type="hidden" name="target_tab" value="users">
    <input type="hidden" name="id" id="userId" value="0">

    <input type="text" name="fullname" id="userFullname" placeholder="Họ và tên *" required>
    <input type="email" name="email" id="userEmail" placeholder="Email *" required>
    <input type="text" name="phone" id="userPhone" placeholder="Số điện thoại">
    <input type="text" name="address" id="userAddress" placeholder="Địa chỉ">
    <select name="role" id="userRole">
      <option value="user">user</option>
      <option value="admin">admin</option>
    </select>
    <input type="password" name="password" id="userPassword" placeholder="Mật khẩu (để trống nếu giữ cũ)">

    <div class="adm-form__actions">
      <button type="submit" class="adm-btn adm-btn--primary">
        <i class="fa-solid fa-save"></i>
        <span>Lưu người dùng</span>
      </button>
      <button type="button" class="adm-btn adm-btn--muted" onclick="resetUserForm()">Mới</button>
    </div>
  </form>
</div>

<div class="adm-card">
  <h3 class="adm-card__title">Danh sách Người dùng (<?= count($users) ?>)</h3>
  <table class="adm-table">
    <thead>
      <tr>
        <th>ID</th>
        <th>Họ tên</th>
        <th>Email</th>
        <th>SĐT</th>
        <th>Quyền</th>
        <th>Thao tác</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($users as $u): ?>
        <?php $uName = (string) ($u['fullname'] ?? $u['name'] ?? ''); ?>
        <tr>
          <td>#<?= (int) ($u['id'] ?? 0) ?></td>
          <td><strong><?= htmlspecialchars($uName) ?></strong></td>
          <td><?= htmlspecialchars((string) ($u['email'] ?? '')) ?></td>
          <td><?= htmlspecialchars((string) ($u['phone'] ?? '')) ?></td>
          <td><?= htmlspecialchars((string) ($u['role'] ?? 'user')) ?></td>
          <td class="adm-table__actions">
            <button type="button" class="adm-btn adm-btn--muted" onclick='editUser(<?= json_encode($u, JSON_HEX_APOS | JSON_HEX_TAG) ?>)'>Sửa</button>
            <form method="POST" action="index.php?controller=Admin&action=index&tab=users" class="adm-inline-form" onsubmit="return confirm('Xóa người dùng này?');">
              <input type="hidden" name="crud_action" value="delete_user">
              <input type="hidden" name="id" value="<?= (int) ($u['id'] ?? 0) ?>">
              <button type="submit" class="adm-btn adm-btn--danger">Xóa</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<script>
function editUser(u) {
  document.getElementById('userId').value = u.id || 0;
  document.getElementById('userFullname').value = u.fullname || u.name || '';
  document.getElementById('userEmail').value = u.email || '';
  document.getElementById('userPhone').value = u.phone || '';
  document.getElementById('userAddress').value = u.address || '';
  document.getElementById('userRole').value = u.role || 'user';
  document.getElementById('userPassword').value = '';
  window.scrollTo({ top: 0, behavior: 'smooth' });
}
function resetUserForm() {
  document.getElementById('userForm').reset();
  document.getElementById('userId').value = 0;
}
</script>
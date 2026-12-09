<?php
$contactsList = is_array($contacts ?? null) ? $contacts : [];
$stFilter     = (string) ($contactStatusFilter ?? ($_GET['contact_status'] ?? 'all'));
if (!in_array($stFilter, ['all', 'new', 'read', 'replied'], true)) {
  $stFilter = 'all';
}
$counts = is_array($contactCounts ?? null)
  ? $contactCounts
  : ['all' => count($contactsList), 'new' => 0, 'read' => 0, 'replied' => 0];

$statusTabs = [
  'all'     => 'Tất cả',
  'new'     => 'Mới',
  'read'    => 'Đã xem',
  'replied' => 'Đã phản hồi',
];

$baseActionUrl = 'index.php?controller=Admin&action=index&tab=contact&contact_status=' . urlencode($stFilter);
?>

<div class="adm-card" style="background:#fff;border-radius:14px;padding:20px;box-shadow:0 2px 10px rgba(15,23,42,.05);border:1px solid #e2e8f0;">
  <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;margin-bottom:16px;">
    <div>
      <h2 style="margin:0;font-size:18px;font-weight:700;color:#0f172a;">Quản lý liên hệ người dùng</h2>
      <p style="margin:4px 0 0;font-size:13px;color:#64748b;">
        Tổng: <strong><?= (int) ($counts['all'] ?? 0) ?></strong> ·
        Mới: <strong><?= (int) ($counts['new'] ?? 0) ?></strong> ·
        Đã xem: <strong><?= (int) ($counts['read'] ?? 0) ?></strong> ·
        Đã phản hồi: <strong><?= (int) ($counts['replied'] ?? 0) ?></strong>
      </p>
    </div>

    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <?php foreach ($statusTabs as $stKey => $stLabel): ?>
        <?php $isAct = ($stFilter === $stKey); ?>
        <a
          href="index.php?controller=Admin&action=index&tab=contact&contact_status=<?= urlencode($stKey) ?>"
          style="padding:7px 12px;border-radius:8px;text-decoration:none;font-size:13px;font-weight:600;border:1px solid <?= $isAct ? '#2563eb' : '#cbd5e1' ?>;background:<?= $isAct ? '#2563eb' : '#f8fafc' ?>;color:<?= $isAct ? '#fff' : '#334155' ?>;"
        >
          <?= htmlspecialchars($stLabel, ENT_QUOTES, 'UTF-8') ?>
        </a>
      <?php endforeach; ?>
    </div>
  </div>

  <div style="overflow-x:auto;">
    <table style="width:100%;border-collapse:collapse;font-size:13.5px;">
      <thead>
        <tr style="background:#f1f5f9;color:#334155;text-align:left;">
          <th style="padding:10px 12px;">ID</th>
          <th style="padding:10px 12px;">Người gửi</th>
          <th style="padding:10px 12px;">Tài khoản</th>
          <th style="padding:10px 12px;">Chủ đề</th>
          <th style="padding:10px 12px;">Nội dung & phản hồi</th>
          <th style="padding:10px 12px;">Trạng thái</th>
          <th style="padding:10px 12px;">Thời gian</th>
          <th style="padding:10px 12px;">Thao tác</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($contactsList)): ?>
          <tr>
            <td colspan="8" style="padding:24px;text-align:center;color:#64748b;">
              Không có tin nhắn liên hệ nào trong mục này.
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($contactsList as $row): ?>
            <?php
              $cid = (int) ($row['id'] ?? 0);
              $uid = (int) ($row['user_id'] ?? 0);
              $st  = (string) ($row['status'] ?? 'new');
              $stLabel = match ($st) {
                'replied' => 'Đã phản hồi',
                'read'    => 'Đã xem',
                default   => 'Mới',
              };
              $badgeBg = match ($st) {
                'replied' => '#dcfce7',
                'read'    => '#e0f2fe',
                default   => '#fef3c7',
              };
              $badgeColor = match ($st) {
                'replied' => '#166534',
                'read'    => '#0369a1',
                default   => '#92400e',
              };
            ?>
            <tr style="border-bottom:1px solid #e2e8f0;vertical-align:top;">
              <td style="padding:10px 12px;font-weight:600;color:#475569;">#<?= $cid ?></td>

              <td style="padding:10px 12px;">
                <div style="font-weight:700;color:#0f172a;">
                  <?= htmlspecialchars((string) ($row['fullname'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                </div>
                <div style="font-size:12.5px;color:#475569;">
                  <?= htmlspecialchars((string) ($row['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                </div>
              </td>

              <td style="padding:10px 12px;font-size:12.5px;">
                <?php if ($uid > 0): ?>
                  <span style="display:inline-block;padding:2px 7px;border-radius:6px;background:#eff6ff;color:#1d4ed8;font-weight:600;">
                    User #<?= $uid ?>
                  </span>
                  <?php if (!empty($row['account_fullname']) || !empty($row['account_email'])): ?>
                    <div style="margin-top:4px;color:#334155;">
                      <?= htmlspecialchars((string) ($row['account_fullname'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                    </div>
                    <div style="color:#64748b;font-size:12px;">
                      <?= htmlspecialchars((string) ($row['account_email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                    </div>
                  <?php endif; ?>
                <?php else: ?>
                  <span style="color:#64748b;font-style:italic;">Khách vãng lai</span>
                <?php endif; ?>
              </td>

              <td style="padding:10px 12px;color:#1e293b;">
                <?= htmlspecialchars((string) ($row['subject'] ?? 'Hỗ trợ chung'), ENT_QUOTES, 'UTF-8') ?>
              </td>

              <td style="padding:10px 12px;max-width:300px;color:#1e293b;">
                <div><?= nl2br(htmlspecialchars((string) ($row['message'] ?? ''), ENT_QUOTES, 'UTF-8')) ?></div>
                <?php if (!empty($row['admin_reply'])): ?>
                  <div style="margin-top:8px;padding:7px 10px;border-radius:8px;background:#f0fdf4;border-left:3px solid #16a34a;font-size:12.5px;color:#166534;">
                    <strong>Phản hồi:</strong> <?= htmlspecialchars((string) $row['admin_reply'], ENT_QUOTES, 'UTF-8') ?>
                  </div>
                <?php endif; ?>
              </td>

              <td style="padding:10px 12px;white-space:nowrap;">
                <span style="display:inline-block;padding:4px 9px;border-radius:999px;font-size:12px;font-weight:600;background:<?= $badgeBg ?>;color:<?= $badgeColor ?>;">
                  <?= htmlspecialchars($stLabel, ENT_QUOTES, 'UTF-8') ?>
                </span>
              </td>

              <td style="padding:10px 12px;font-size:12.5px;color:#475569;white-space:nowrap;">
                <?= htmlspecialchars((string) ($row['created_at'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
              </td>

              <td style="padding:10px 12px;min-width:215px;">
                <form method="POST" action="<?= htmlspecialchars($baseActionUrl, ENT_QUOTES, 'UTF-8') ?>" style="display:flex;flex-direction:column;gap:6px;">
                  <input type="hidden" name="crud_action" value="update_contact">
                  <input type="hidden" name="target_tab" value="contact">
                  <input type="hidden" name="id" value="<?= $cid ?>">

                  <select name="status" style="padding:6px 8px;border:1px solid #cbd5e1;border-radius:7px;font-size:12.5px;background:#fff;">
                    <option value="new" <?= $st === 'new' ? 'selected' : '' ?>>Mới</option>
                    <option value="read" <?= $st === 'read' ? 'selected' : '' ?>>Đã xem</option>
                    <option value="replied" <?= $st === 'replied' ? 'selected' : '' ?>>Đã phản hồi</option>
                  </select>

                  <input
                    type="text"
                    name="admin_reply"
                    value="<?= htmlspecialchars((string) ($row['admin_reply'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="Nhập phản hồi / ghi chú..."
                    style="padding:6px 8px;border:1px solid #cbd5e1;border-radius:7px;font-size:12.5px;"
                  >

                  <button type="submit" style="padding:6px 10px;border:none;border-radius:7px;background:#2563eb;color:#fff;font-size:12.5px;font-weight:600;cursor:pointer;">
                    Lưu cập nhật
                  </button>
                </form>

                <form method="POST" action="<?= htmlspecialchars($baseActionUrl, ENT_QUOTES, 'UTF-8') ?>" style="margin-top:6px;" onsubmit="return confirm('Xóa liên hệ #<?= $cid ?>?');">
                  <input type="hidden" name="crud_action" value="delete_contact">
                  <input type="hidden" name="target_tab" value="contact">
                  <input type="hidden" name="id" value="<?= $cid ?>">
                  <button type="submit" style="width:100%;padding:5px 10px;border:1px solid #fecaca;border-radius:7px;background:#fef2f2;color:#dc2626;font-size:12px;font-weight:600;cursor:pointer;">
                    Xóa
                  </button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
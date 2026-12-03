<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/helpers.php';
$user = requireRole('resident');
$uid = (int) $user['id'];

$status = (string) ($_GET['status'] ?? '');
$sql = 'SELECT r.*, COALESCE(c.name, "Other") AS category
        FROM reports r
        LEFT JOIN categories c ON c.id = r.category_id
        WHERE r.resident_id = ?';
$params = [$uid];
if ($status !== '') {
    $sql .= ' AND r.status = ?';
    $params[] = $status;
}
$sql .= ' ORDER BY r.id DESC';
$stmt = pdo()->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$totalAllCnt = count($rows);
if ($status !== '') {
    $cStmt = pdo()->prepare('SELECT COUNT(*) FROM reports WHERE resident_id = ?');
    $cStmt->execute([$uid]);
    $totalAllCnt = (int) $cStmt->fetchColumn();
}

$title = 'My reports';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <div class="page-head-copy">
    <h1>My reports</h1>
    <p class="page-head-sub"><?= count($rows) ?> report<?= count($rows) === 1 ? '' : 's' ?> <?= $status ? 'matching filter' : 'filed' ?></p>
  </div>
  <div class="page-actions">
    <a class="btn" href="report.php"><?= icon('plus', 17) ?> Report an incident</a>
  </div>
</div>
<form class="filters filters-compact" method="get">
  <div class="filter-field">
    <select name="status" onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.submit()" aria-label="Filter by status">
      <option value="">All statuses</option>
      <?php foreach (['pending','assigned','in_progress','resolved','rejected'] as $s): ?>
        <option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= e(statusLabel($s)) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <?php if ($status): ?><a class="btn ghost" href="my_reports.php">Reset</a><?php endif; ?>
  <div class="filters-end">
    <span class="filters-count"><?= count($rows) ?> of <?= $totalAllCnt ?> shown</span>
    <div class="view-switch" role="group" aria-label="Layout view" data-dir-switch="my_reports">
      <button type="button" class="view-switch-btn is-active" data-view-mode="table" aria-pressed="true"><?= icon('list', 14) ?><span>Table</span></button>
      <button type="button" class="view-switch-btn" data-view-mode="grid" aria-pressed="false"><?= icon('grid', 14) ?><span>Cards</span></button>
    </div>
  </div>
</form>
<div class="card tablewrap<?= $rows ? ' has-mobile-cards' : '' ?>" data-dir-view="my_reports">
<?php if (!$rows): ?><p class="empty">No reports found.</p><?php else: ?>
<table class="dir-table reports-table">
  <thead><tr><th>Ref</th><th>Title</th><th>Category</th><th>Filed</th><th>Status</th><th class="act">Action</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
  <tr>
    <td data-label="Reference"><span class="ref-cell"><?= refNo($r['id']) ?></span></td>
    <td data-label="Title"><span class="title-cell"><span class="row-title"><?= e($r['title']) ?></span><?php if (!empty($r['is_sos'])): ?><span class="badge sos">SOS</span><?php endif; ?></span></td>
    <td data-label="Category"><?= e($r['category']) ?></td>
    <td data-label="Filed"><?= e(fmtDate($r['created_at'])) ?></td>
    <td data-label="Status"><?= badge($r['status']) ?></td>
    <td class="act" data-label="Action"><a href="report_details.php?id=<?= (int) $r['id'] ?>">View</a></td>
  </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>

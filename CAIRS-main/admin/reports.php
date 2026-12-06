<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/helpers.php';
$user = requireRole('admin');

$status = (string) ($_GET['status'] ?? '');
$cat = (int) ($_GET['category'] ?? 0);
$q = trim((string) ($_GET['q'] ?? ''));
$sosOnly = isset($_GET['sos']) && $_GET['sos'] === '1';
$exporting = isset($_GET['export']);

$where = ' WHERE 1=1';
$params = [];

if ($sosOnly) {
    $where .= " AND r.is_sos = 1 AND r.status IN ('pending','assigned','in_progress')";
}
if ($status !== '') {
    $where .= ' AND r.status = ?';
    $params[] = $status;
}
if ($cat > 0) {
    $where .= ' AND r.category_id = ?';
    $params[] = $cat;
}
if ($q !== '') {
    $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
    $where .= " AND (r.title LIKE ? OR r.location LIKE ? OR res.full_name LIKE ? OR CONCAT('CAIRS-', LPAD(r.id, 5, '0')) LIKE ?)";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$perPage = 50;
$page = 1;
$pages = 1;
$totalRows = 0;
if (!$exporting) {
    $countStmt = pdo()->prepare(
        'SELECT COUNT(*) FROM reports r LEFT JOIN users res ON res.id = r.resident_id' . $where
    );
    $countStmt->execute($params);
    $totalRows = (int) $countStmt->fetchColumn();
    $pages = max(1, (int) ceil($totalRows / $perPage));
    $page = min(max(1, (int) ($_GET['page'] ?? 1)), $pages);
}

$sql = 'SELECT r.*, COALESCE(c.name, "Other") AS category,
               COALESCE(res.full_name, "Unknown") AS resident_name,
               vol.full_name AS volunteer_name
        FROM reports r
        LEFT JOIN categories c ON c.id = r.category_id
        LEFT JOIN users res ON res.id = r.resident_id
        LEFT JOIN users vol ON vol.id = r.volunteer_id'
        . $where . ' ORDER BY r.id DESC';
if (!$exporting) {
    $sql .= ' LIMIT ' . (($page - 1) * $perPage) . ', ' . $perPage;
}

$stmt = pdo()->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

if ($exporting) {
    $today = date('Y-m-d');
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="cairs-reports-' . $today . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, [
        'Reference',
        'Title',
        'Category',
        'Resident',
        'Volunteer',
        'Location',
        'Latitude',
        'Longitude',
        'Priority',
        'Status',
        'Filed',
        'Last updated',
    ]);
    foreach ($rows as $r) {
        fputcsv($out, array_map('csvSafe', [
            refNo($r['id']),
            $r['title'],
            $r['category'],
            $r['resident_name'],
            $r['volunteer_name'] ?? '',
            $r['location'],
            $r['latitude'] ?? '',
            $r['longitude'] ?? '',
            ucfirst((string) $r['priority']),
            statusLabel($r['status']),
            $r['created_at'],
            $r['updated_at'],
        ]));
    }
    fclose($out);
    exit;
}

$qCounts = pdo()->query(
    "SELECT COUNT(*) AS total_cnt,
            COALESCE(SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END), 0) AS pend_cnt,
            COALESCE(SUM(CASE WHEN is_sos = 1 AND status IN ('pending','assigned','in_progress') THEN 1 ELSE 0 END), 0) AS sos_cnt
     FROM reports"
)->fetch();
$totalAllCnt = (int) ($qCounts['total_cnt'] ?? 0);
$pendingAllCnt = (int) ($qCounts['pend_cnt'] ?? 0);
$sosAllCnt = (int) ($qCounts['sos_cnt'] ?? 0);

$cats = pdo()->query('SELECT * FROM categories ORDER BY name ASC')->fetchAll();
$exportParams = [];
if ($q !== '') $exportParams['q'] = $q;
if ($status !== '') $exportParams['status'] = $status;
if ($cat > 0) $exportParams['category'] = $cat;
if ($sosOnly) $exportParams['sos'] = '1';
$exportParams['export'] = '1';
$exportQuery = http_build_query($exportParams);

$title = 'Reports';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <div class="page-head-copy">
    <h1>Reports</h1>
    <p class="page-head-sub"><?= $totalRows ?> matching report<?= $totalRows === 1 ? '' : 's' ?></p>
  </div>
  <div class="page-actions noprint">
    <a class="btn ghost small" href="?<?= e($exportQuery) ?>">Download Excel (CSV)</a>
    <button type="button" class="btn ghost small" data-print>Print / Save as PDF</button>
  </div>
</div>
<div class="queue-tabs noprint" role="navigation" aria-label="Quick queue filters">
  <a class="queue-tab<?= (!$sosOnly && $status === '' && $cat === 0 && $q === '') ? ' is-active' : '' ?>" href="reports.php">
    <span>All reports</span>
    <span class="queue-tab-count"><?= $totalAllCnt ?></span>
  </a>
  <a class="queue-tab<?= (!$sosOnly && $status === 'pending') ? ' is-active' : '' ?>" href="reports.php?status=pending">
    <?php if ($pendingAllCnt > 0): ?><i class="row-dot is-pending" aria-hidden="true"></i><?php endif; ?>
    <span>Pending review</span>
    <span class="queue-tab-count"><?= $pendingAllCnt ?></span>
  </a>
  <a class="queue-tab is-sos<?= $sosAllCnt > 0 ? ' has-items' : '' ?><?= $sosOnly ? ' is-active' : '' ?>" href="reports.php?sos=1">
    <?php if ($sosAllCnt > 0): ?><i class="row-dot is-sos" aria-hidden="true"></i><?php endif; ?>
    <span>Active SOS</span>
    <span class="queue-tab-count"><?= $sosAllCnt ?></span>
  </a>
</div>
<form class="filters" method="get">
  <?php if ($sosOnly): ?><input type="hidden" name="sos" value="1"><?php endif; ?>
  <input class="filter-search" name="q" placeholder="Search ref, title, or resident" value="<?= e($q) ?>">
  <div class="filter-field">
    <select name="status" aria-label="Status">
      <option value="">All statuses</option>
      <?php foreach (['pending', 'assigned', 'in_progress', 'resolved', 'rejected'] as $s): ?>
        <option value="<?= e($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= e(statusLabel($s)) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="filter-field">
    <select name="category" aria-label="Category">
      <option value="0">All categories</option>
      <?php foreach ($cats as $c): ?><option value="<?= (int) $c['id'] ?>" <?= $cat === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
    </select>
  </div>
  <button class="btn" type="submit">Filter</button>
  <?php if ($q !== '' || $status !== '' || $cat > 0 || $sosOnly): ?><a class="btn ghost" href="reports.php">Reset</a><?php endif; ?>
  <div class="filters-end">
    <span class="filters-count">Showing <?= count($rows) ?> of <?= $totalRows ?></span>
    <div class="view-switch" role="group" aria-label="Layout view" data-dir-switch="reports">
      <button type="button" class="view-switch-btn is-active" data-view-mode="table" aria-pressed="true"><?= icon('list', 14) ?><span>Table</span></button>
      <button type="button" class="view-switch-btn" data-view-mode="grid" aria-pressed="false"><?= icon('grid', 14) ?><span>Cards</span></button>
    </div>
  </div>
</form>
<div class="card tablewrap reports-wrap<?= $rows ? ' has-mobile-cards' : '' ?>" data-dir-view="reports">
<?php if (!$rows): ?><p class="empty">No reports match these filters.</p><?php else: ?>
<table class="dir-table reports-table">
  <thead><tr><th>Ref</th><th>Title</th><th>Category</th><th>Reported by</th><th>Volunteer</th><th>Priority</th><th>Status</th><th class="noprint act"></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r):
      $isActiveSos = !empty($r['is_sos']) && in_array($r['status'], ['pending', 'assigned', 'in_progress'], true);
      $isPend = $r['status'] === 'pending';
      $rowCls = $isActiveSos ? 'row-sos' : ($isPend ? 'row-pending' : '');
      $dotCls = $isActiveSos ? 'is-sos' : ($isPend ? 'is-pending' : '');
      $dotLabel = $isActiveSos ? 'Active SOS emergency' : ($isPend ? 'Pending review' : '');
  ?>
  <tr class="<?= $rowCls ?>">
    <td data-label="Reference"><span class="ref-cell"><?php if ($dotCls): ?><i class="row-dot <?= $dotCls ?>" title="<?= e($dotLabel) ?>" aria-label="<?= e($dotLabel) ?>"></i><?php endif; ?><?= refNo($r['id']) ?></span></td>
    <td data-label="Title"><span class="title-cell"><span class="row-title"><?= e($r['title']) ?></span><?php if (!empty($r['is_sos'])): ?><span class="badge sos">SOS</span><?php endif; ?></span></td>
    <td data-label="Category"><?= e($r['category']) ?></td>
    <td data-label="Reported by"><?= e($r['resident_name']) ?></td>
    <td data-label="Volunteer"><?= e($r['volunteer_name'] ?: '-') ?></td>
    <td data-label="Priority"><?= prio($r['priority']) ?></td>
    <td data-label="Status"><?= badge($r['status']) ?></td>
    <td class="noprint act" data-label="Action"><a href="report_details.php?id=<?= (int) $r['id'] ?>">Open</a></td>
  </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
<?php if ($pages > 1): ?>
  <?php
    $pageParams = $_GET;
    unset($pageParams['page'], $pageParams['export']);
    $pageUrl = static function (int $p) use ($pageParams): string {
        $pageParams['page'] = $p;
        return '?' . http_build_query($pageParams);
    };
  ?>
  <nav class="pager noprint" aria-label="Report results pages">
    <?php if ($page > 1): ?>
      <a class="btn ghost small" href="<?= e($pageUrl($page - 1)) ?>" rel="prev"><?= icon('arrow-left', 14) ?> Prev</a>
    <?php else: ?>
      <span class="btn ghost small is-disabled" aria-disabled="true"><?= icon('arrow-left', 14) ?> Prev</span>
    <?php endif; ?>
    <span class="pager-info">Page <?= $page ?> of <?= $pages ?></span>
    <?php if ($page < $pages): ?>
      <a class="btn ghost small" href="<?= e($pageUrl($page + 1)) ?>" rel="next">Next <?= icon('arrow-right', 14) ?></a>
    <?php else: ?>
      <span class="btn ghost small is-disabled" aria-disabled="true">Next <?= icon('arrow-right', 14) ?></span>
    <?php endif; ?>
  </nav>
<?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>

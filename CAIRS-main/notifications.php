<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';
$user = syncActiveUser();
if (!$user) {
    redirectTo('login.php');
}
$uid = (int) $user['id'];

$filter = (string) ($_GET['f'] ?? 'all');
if (!in_array($filter, ['all', 'unread', 'sos', 'reports'], true)) {
    $filter = 'all';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheckOrDie();
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'mark_all') {
        $stmt = pdo()->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?');
        $stmt->execute([$uid]);
        setFlash('All notifications marked as read.');
    } elseif ($action === 'clear_read') {
        $stmt = pdo()->prepare('DELETE FROM notifications WHERE user_id = ? AND is_read = 1');
        $stmt->execute([$uid]);
        setFlash('Read notifications cleared.');
    } elseif ($action === 'clear_all') {
        $stmt = pdo()->prepare('DELETE FROM notifications WHERE user_id = ?');
        $stmt->execute([$uid]);
        setFlash('All notifications cleared.');
    } elseif ($action === 'read') {
        $nid = (int) ($_POST['id'] ?? 0);
        if ($nid > 0) {
            $stmt = pdo()->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?');
            $stmt->execute([$nid, $uid]);
        }
    }
    redirectTo('notifications.php' . ($filter !== 'all' ? '?f=' . urlencode($filter) : ''));
}

$where = 'n.user_id = ?';
$params = [$uid];
if ($filter === 'unread') {
    $where .= ' AND n.is_read = 0';
} elseif ($filter === 'sos') {
    $where .= " AND (r.is_sos = 1 OR n.message LIKE 'SOS%')";
} elseif ($filter === 'reports') {
    $where .= ' AND n.report_id IS NOT NULL';
}

$countStmt = pdo()->prepare("SELECT COUNT(*) FROM notifications n LEFT JOIN reports r ON r.id = n.report_id WHERE $where");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();

$perPage = 40;
$pages = max(1, (int) ceil($total / $perPage));
$page = max(1, min($pages, (int) ($_GET['page'] ?? 1)));
$offset = ($page - 1) * $perPage;

$stmt = pdo()->prepare(
    "SELECT n.*, r.title AS report_title, r.is_sos AS report_is_sos
     FROM notifications n
     LEFT JOIN reports r ON r.id = n.report_id
     WHERE $where
     ORDER BY n.id DESC
     LIMIT " . (int) $perPage . ' OFFSET ' . (int) $offset
);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$pageUrl = static function (int $p) use ($filter): string {
    $qs = [];
    if ($filter !== 'all') $qs['f'] = $filter;
    if ($p > 1) $qs['page'] = $p;
    return 'notifications.php' . ($qs ? '?' . http_build_query($qs) : '');
};

$title = 'Notifications';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div class="page-head-copy">
    <h1>Notifications</h1>
    <p class="page-head-sub">Full alert history for your account &middot; <?= $total ?> match<?= $total === 1 ? '' : 'es' ?></p>
  </div>
  <div class="page-actions">
    <form method="post">
      <?= csrfField() ?>
      <button class="btn ghost small" type="submit" name="action" value="mark_all"><?= icon('check-double', 14) ?> Mark all read</button>
    </form>
    <form method="post" data-confirm="Clear every read notification?" data-confirm-cta="Clear read">
      <?= csrfField() ?>
      <button class="btn ghost small" type="submit" name="action" value="clear_read">Clear read</button>
    </form>
    <form method="post" data-confirm="Clear all notifications? This cannot be undone." data-confirm-cta="Clear all" data-confirm-tone="danger">
      <?= csrfField() ?>
      <button class="btn ghost small" type="submit" name="action" value="clear_all"><?= icon('trash', 14) ?> Clear all</button>
    </form>
  </div>
</div>

<form class="filters filters-compact" method="get">
  <div class="filter-field">
    <select name="f" data-auto-submit aria-label="Filter notifications">
      <option value="all" <?= $filter === 'all' ? 'selected' : '' ?>>All notifications</option>
      <option value="unread" <?= $filter === 'unread' ? 'selected' : '' ?>>Unread only</option>
      <option value="sos" <?= $filter === 'sos' ? 'selected' : '' ?>>SOS alerts</option>
      <option value="reports" <?= $filter === 'reports' ? 'selected' : '' ?>>Report updates</option>
    </select>
  </div>
  <?php if ($filter !== 'all'): ?><a class="btn ghost" href="notifications.php">Reset</a><?php endif; ?>
  <div class="filters-end">
    <span class="filters-count"><?= $total ?> notification<?= $total === 1 ? '' : 's' ?></span>
  </div>
</form>

<div class="notif-arc-list">
<?php if (!$rows): ?>
  <div class="card"><p class="empty">No notifications found.</p></div>
<?php else: ?>
  <?php foreach ($rows as $n):
    $rid = $n['report_id'] ? (int) $n['report_id'] : null;
    $isSos = ((int) ($n['report_is_sos'] ?? 0) === 1) || (bool) preg_match('/^SOS\b/i', (string) $n['message']);
    $ref = $rid ? refNo($rid) : '';
    $nTitle = 'Incident Update';
    if ($isSos) {
        $nTitle = 'Emergency SOS Alert';
    } elseif (!empty($n['report_title'])) {
        $nTitle = $ref . ' · ' . $n['report_title'];
    } elseif ($ref !== '') {
        $nTitle = $ref . ' Update';
    }
    $nUrl = $rid ? BASE_URL . '/' . $user['role'] . '/report_details.php?id=' . $rid : '';
    $isUnread = (int) $n['is_read'] === 0;
  ?>
  <article class="notif-item<?= $isUnread ? ' unread' : '' ?><?= $isSos ? ' is-sos' : '' ?>">
    <div class="notif-item-ic"><?= icon($isSos ? 'siren' : 'bell', 18) ?></div>
    <div class="notif-item-main">
      <div class="notif-item-top">
        <h2 class="notif-item-title"><?= e($nTitle) ?></h2>
        <div class="notif-item-meta">
          <?php if ($isUnread): ?><span class="notif-dot" aria-hidden="true"></span><span><?= $isSos ? 'SOS' : 'New' ?></span><?php endif; ?>
        </div>
      </div>
      <p class="notif-item-msg"><?= e($n['message']) ?></p>
      <div class="notif-item-foot">
        <span class="notif-item-time"><?= e(fmtDate($n['created_at'])) ?></span>
        <div class="notif-item-actions">
          <?php if ($isUnread): ?>
          <form method="post" class="notif-inline-form">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="read">
            <input type="hidden" name="id" value="<?= (int) $n['id'] ?>">
            <button class="btn ghost small" type="submit">Mark read</button>
          </form>
          <?php endif; ?>
          <?php if ($nUrl !== ''): ?>
            <a class="notif-cta" href="<?= e($nUrl) ?>"<?= $isUnread ? ' data-notif-read="' . (int) $n['id'] . '"' : '' ?>>View <?= e($ref) ?> <?= icon('arrow', 13) ?></a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </article>
  <?php endforeach; ?>
<?php endif; ?>
</div>

<?php if ($pages > 1): ?>
<nav class="pager" aria-label="Notification pages">
  <a class="btn ghost small<?= $page <= 1 ? ' is-disabled' : '' ?>" href="<?= e($pageUrl($page - 1)) ?>"<?= $page <= 1 ? ' aria-disabled="true" tabindex="-1"' : '' ?>>Previous</a>
  <span class="pager-info">Page <?= $page ?> of <?= $pages ?></span>
  <a class="btn ghost small<?= $page >= $pages ? ' is-disabled' : '' ?>" href="<?= e($pageUrl($page + 1)) ?>"<?= $page >= $pages ? ' aria-disabled="true" tabindex="-1"' : '' ?>>Next</a>
</nav>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>

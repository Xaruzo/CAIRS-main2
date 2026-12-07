<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/helpers.php';
$user = requireRole('resident');

$r = fetchReport((int) ($_GET['id'] ?? 0));
if (!$r || (int) $r['resident_id'] !== (int) $user['id']) {
    setFlash('Report not found.', 'error');
    redirectTo('resident/my_reports.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheckOrDie();
    if ((string) ($_POST['action'] ?? '') === 'comment') {
        $comment = trim((string) ($_POST['comment'] ?? ''));
        $len = mb_strlen($comment);
        if ($len < 2) {
            setFlash('Write a short follow-up before posting.', 'error');
        } elseif ($len > 1000) {
            setFlash('Follow-ups must be 1,000 characters or fewer.', 'error');
        } else {
            logUpdate((int) $r['id'], (int) $user['id'], 'comment', $comment);
            $snippet = mb_substr($comment, 0, 140) . ($len > 140 ? '...' : '');
            if (!empty($r['volunteer_id'])) {
                notify((int) $r['volunteer_id'], (int) $r['id'], 'Resident follow-up on ' . refNo($r['id']) . ': ' . $snippet);
            }
            $admins = pdo()->query("SELECT id FROM users WHERE role = 'admin' AND status = 'active'")->fetchAll();
            foreach ($admins as $a) {
                notify((int) $a['id'], (int) $r['id'], 'Resident follow-up on ' . refNo($r['id']) . ': ' . $snippet);
            }
            setFlash('Follow-up added to ' . refNo($r['id']) . '.');
            redirectTo('resident/report_details.php?id=' . (int) $r['id']);
        }
    }
}

$title = refNo($r['id']);
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <div class="page-head-copy">
    <h1><?= e($r['title']) ?></h1>
    <p class="page-head-sub"><?= refNo($r['id']) ?> &middot; Filed <?= e(fmtDate($r['created_at'])) ?></p>
  </div>
  <div class="page-actions">
    <?= badge($r['status']) ?>
    <a class="btn ghost small noprint" href="my_reports.php"><?= icon('arrow-left', 15) ?> Back to reports</a>
    <button type="button" class="btn ghost small noprint" data-print>Print / Save as PDF</button>
  </div>
</div>
<div class="two">
  <div class="card">
    <dl class="info">
      <dt>Reference</dt><dd><?= refNo($r['id']) ?></dd>
      <dt>Category</dt><dd><?= e($r['category']) ?></dd>
      <dt>Location</dt><dd><?= e($r['location']) ?> <?= locationBadge($r['location_source'] ?? null) ?></dd>
      <dt>Priority</dt><dd><?= prio($r['priority']) ?></dd>
      <dt>Assigned to</dt><dd><?= !empty($r['volunteer_name']) ? e($r['volunteer_name']) : '<span class="muted">Not assigned yet</span>' ?></dd>
      <dt>Filed</dt><dd><?= e(fmtDate($r['created_at'])) ?></dd>
    </dl>
    <h3 style="margin-top:20px">Description</h3>
    <p><?= nl2br_safe($r['description']) ?></p>
    <?php if (!empty($r['photo'])): ?><img class="photo" src="<?= BASE_URL ?>/assets/uploads/<?= e($r['photo']) ?>" alt="Photo attached to the report"><?php endif; ?>
    <?= renderMapView($r) ?>
  </div>
  <div>
    <div class="card"><h2>Progress</h2><?= renderTimeline((int) $r['id']) ?></div>
    <div class="card">
      <h2>Add a follow-up</h2>
      <p class="muted">Share new details or ask for an update. Responders and the barangay admin will see it.</p>
      <form method="post">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="comment">
        <label for="followup">Your follow-up</label>
        <textarea id="followup" name="comment" maxlength="1000" required style="min-height:100px" placeholder="e.g. The situation worsened after the rain..."></textarea>
        <p style="margin-top:14px"><button class="btn" type="submit"><?= icon('bell', 15) ?> Post follow-up</button></p>
      </form>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>

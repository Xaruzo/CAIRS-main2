<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/helpers.php';
$user = requireRole('volunteer');
$uid = (int) $user['id'];

$id = (int) ($_GET['id'] ?? 0);
$r = fetchReport($id);
$isMine = $r && (int) $r['volunteer_id'] === $uid;
$isOpenSos = $r && !empty($r['is_sos']) && in_array($r['status'], ['pending', 'assigned', 'in_progress'], true);
if (!$r || (!$isMine && !$isOpenSos)) {
    setFlash('Report not found.', 'error');
    redirectTo('volunteer/assigned_reports.php');
}

$open = $isMine && in_array($r['status'], ['assigned', 'in_progress'], true);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $open) {
    csrfCheckOrDie();
    $action = (string) ($_POST['action'] ?? 'update');
    $remark = trim((string) ($_POST['remark'] ?? ''));

    if ($action === 'decline') {
        if ($r['status'] !== 'assigned') {
            $errors[] = 'A report that is already in progress cannot be declined.';
        } else {
            $reason = mb_substr($remark, 0, 500);
            $upd = pdo()->prepare("UPDATE reports SET status = 'pending', volunteer_id = NULL, updated_at = NOW() WHERE id = ?");
            $upd->execute([$id]);
            $note = 'Declined the assignment.';
            if ($reason !== '') {
                $note .= ' ' . $reason;
            }
            logUpdate($id, $uid, 'pending', $note);
            notify((int) $r['resident_id'], $id, refNo($id) . ' is awaiting reassignment.');
            $admins = pdo()->query("SELECT id FROM users WHERE role = 'admin' AND status = 'active'")->fetchAll();
            foreach ($admins as $a) {
                notify((int) $a['id'], $id, $user['full_name'] . ' declined ' . refNo($id) . '. Reassignment needed.');
            }
            setFlash('You declined the assignment. The admin has been notified.');
            redirectTo('volunteer/assigned_reports.php');
        }
    } else {
        $status = (string) ($_POST['status'] ?? '');
        if (!in_array($status, ['in_progress', 'resolved'], true)) {
            $errors[] = 'Choose In progress or Resolved.';
        }
        if ($status === 'resolved' && $remark === '') {
            $errors[] = 'Describe what was done before marking it resolved.';
        }
        if (!$errors) {
            $upd = pdo()->prepare('UPDATE reports SET status = ?, updated_at = NOW() WHERE id = ?');
            $upd->execute([$status, $id]);
            logUpdate($id, $uid, $status, $remark);
            notify((int) $r['resident_id'], $id, refNo($id) . ' is now ' . statusLabel($status) . '.');
            $admins = pdo()->query("SELECT id FROM users WHERE role = 'admin' AND status = 'active'")->fetchAll();
            foreach ($admins as $a) {
                notify((int) $a['id'], $id, $user['full_name'] . ' set ' . refNo($id) . ' to ' . statusLabel($status) . '.');
            }
            setFlash('Report updated.');
            redirectTo('volunteer/report_details.php?id=' . $id);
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
    <a class="btn ghost small noprint" href="assigned_reports.php"><?= icon('arrow-left', 15) ?> Back to assignments</a>
    <button type="button" class="btn ghost small noprint" data-print>Print / Save as PDF</button>
  </div>
</div>
<div class="two">
  <div>
    <div class="card">
      <dl class="info">
        <dt>Reference</dt><dd><?= refNo($r['id']) ?></dd>
        <dt>Category</dt><dd><?= e($r['category']) ?></dd>
        <dt>Location</dt><dd><?= e($r['location']) ?> <?= locationBadge($r['location_source'] ?? null) ?></dd>
        <dt>Priority</dt><dd><?= prio($r['priority']) ?></dd>
        <dt>Reported by</dt><dd><?= e($r['resident_name']) ?><?php if (!empty($r['resident_phone'])): ?> <a class="tel-link" href="tel:<?= e(phTelHref((string) $r['resident_phone'])) ?>"><?= icon('phone', 14) ?> <?= e(fmtPhDisplay((string) $r['resident_phone'])) ?></a><?php endif; ?></dd>
      </dl>
      <h3 style="margin-top:20px">Description</h3>
      <p><?= nl2br_safe($r['description']) ?></p>
      <?php if (!empty($r['photo'])): ?><img class="photo" src="<?= BASE_URL ?>/assets/uploads/<?= e($r['photo']) ?>" alt="Photo attached to the report"><?php endif; ?>
      <?= renderMapView($r) ?>
    </div>
    <div class="card"><h2>History</h2><?= renderTimeline($id) ?></div>
  </div>
  <div class="card">
    <h2>Update progress</h2>
    <?php if (!$open): ?>
      <?php if ($isMine): ?>
      <p class="muted">This report is <?= e(statusLabel($r['status'])) ?> and can no longer be changed.</p>
      <?php else: ?>
        <p class="muted">This SOS is not assigned to you yet. Wait for the admin to assign a responder, or coordinate with the barangay hotline.</p>
      <?php endif; ?>
      <?php else: ?>
      <?php foreach ($errors as $er): ?><div class="flash error"><?= e($er) ?></div><?php endforeach; ?>
      <?php if ($r['status'] === 'assigned'): ?>
      <form method="post" style="margin-bottom:14px">
        <?= csrfField() ?>
        <input type="hidden" name="status" value="in_progress">
        <button class="btn" type="submit"><?= icon('check', 15) ?> Accept &amp; start</button>
      </form>
      <?php endif; ?>
      <form method="post">
        <?= csrfField() ?>
        <label for="status">New status</label>
        <select id="status" name="status">
          <option value="in_progress">In progress</option>
          <option value="resolved">Resolved</option>
        </select>
        <label for="remark">What did you do?</label>
        <textarea id="remark" name="remark" style="min-height:90px"></textarea>
        <p style="margin-top:16px"><button class="btn" type="submit">Post update</button></p>
      </form>
      <?php if ($r['status'] === 'assigned'): ?>
      <div class="decline-box">
        <h3>Can't take this one?</h3>
        <p class="muted">Declining returns the report to the admin for reassignment.</p>
        <form method="post" data-confirm="Decline this assignment and return it to the admin?" data-confirm-cta="Decline assignment" data-confirm-tone="danger">
          <?= csrfField() ?>
          <input type="hidden" name="action" value="decline">
          <label for="decline-reason">Reason (optional)</label>
          <textarea id="decline-reason" name="remark" maxlength="500" style="min-height:70px" placeholder="e.g. I am already on another emergency..."></textarea>
          <p style="margin-top:12px"><button class="btn ghost" type="submit">Decline assignment</button></p>
        </form>
      </div>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>

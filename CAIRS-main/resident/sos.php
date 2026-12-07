<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/helpers.php';
$user = requireRole('resident');
$uid = (int) $user['id'];

$types = [
    'fire' => ['Fire', 'Fire', 'flame'],
    'medical' => ['Medical emergency', 'Medical emergency', 'plus'],
    'crime' => ['Crime / Police', 'Theft / Crime', 'shield'],
    'flood' => ['Flood', 'Flood', 'radar'],
    'accident' => ['Road accident', 'Road accident', 'siren'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheckOrDie();
    $key = (string) ($_POST['type'] ?? '');
    if (!isset($types[$key])) {
        setFlash('Choose the kind of emergency.', 'error');
        redirectTo('resident/sos.php');
    }

    $cats = pdo()->query('SELECT * FROM categories')->fetchAll();
    if (!$cats) {
        setFlash('No categories are set up yet. Please call the barangay hotline.', 'error');
        redirectTo('resident/sos.php');
    }

    [$label, $catName] = $types[$key];
    $dupeStmt = pdo()->prepare(
        'SELECT id FROM reports WHERE resident_id = ? AND is_sos = 1 AND title = ? AND created_at > (NOW() - INTERVAL 2 MINUTE) ORDER BY id DESC LIMIT 1'
    );
    $dupeStmt->execute([$uid, "SOS: {$label}"]);
    if ($dupeId = $dupeStmt->fetchColumn()) {
        setFlash('Your SOS was already sent a moment ago. Help is on the way.');
        redirectTo('resident/report_details.php?id=' . (int) $dupeId);
    }

    $rawLat = $_POST['latitude'] ?? '';
    $rawLng = $_POST['longitude'] ?? '';
    $lat = ($rawLat !== '' && is_numeric($rawLat)) ? (float) $rawLat : null;
    $lng = ($rawLng !== '' && is_numeric($rawLng)) ? (float) $rawLng : null;
    if (($lat === null) !== ($lng === null) || ($lat !== null && (abs($lat) > 90 || abs($lng) > 180))) {
        $lat = null;
        $lng = null;
    }

    $source = strtolower(trim((string) ($_POST['location_source'] ?? '')));
    if (!in_array($source, ['gps', 'map', 'home'], true)) {
        $source = $lat !== null ? 'map' : 'home';
    }
    if ($lat === null) {
        $source = 'home';
    }
    $accuracy = null;
    $rawAcc = $_POST['location_accuracy'] ?? '';
    if ($source === 'gps' && $rawAcc !== '' && is_numeric($rawAcc)) {
        $accuracy = max(0, min(100000, (int) round((float) $rawAcc)));
    }
    $landmark = trim((string) ($_POST['landmark'] ?? ''));
    if ($landmark !== '') {
        $landmark = mb_substr($landmark, 0, 120);
    }

    [$label, $catName] = $types[$key];
    $catId = 0;
    $otherId = 0;
    foreach ($cats as $c) {
        $cName = strtolower((string) $c['name']);
        if ($cName === strtolower($catName)) {
            $catId = (int) $c['id'];
            break;
        }
        if ($cName === 'other') {
            $otherId = (int) $c['id'];
        }
    }
    if ($catId === 0) {
        $catId = $otherId;
    }
    if ($catId === 0) {
        try {
            $ins = pdo()->prepare('INSERT INTO categories (name) VALUES (?)');
            $ins->execute(['Other']);
            $catId = (int) pdo()->lastInsertId();
        } catch (Throwable $e) {
            $catId = (int) $cats[0]['id'];
        }
    }

    $home = $user['address'] ?: 'not provided';
    if ($source === 'gps') {
        $location = 'Live GPS location' . ($accuracy !== null ? ' (±' . $accuracy . ' m)' : '') . ' - home: ' . $home;
    } elseif ($source === 'map') {
        $location = 'Map pin (' . number_format((float) $lat, 5) . ', ' . number_format((float) $lng, 5) . ') - home: ' . $home;
    } else {
        $location = 'Approximate - home address: ' . $home;
    }
    if ($landmark !== '') {
        $location .= ' - Landmark: ' . $landmark;
    }
    $location = mb_substr($location, 0, 255);
    $titleText = "SOS: {$label}";
    $desc = 'EMERGENCY SOS sent by ' . ($user['full_name'] ?: 'Resident') . ". Type: {$label}. Contact number: " . (fmtPhDisplay($user['phone'] ?? '') ?: 'not provided') . '.';

    $stmt = pdo()->prepare(
        'INSERT INTO reports (resident_id, category_id, title, description, location, latitude, longitude, location_source, location_accuracy, priority, status, is_sos)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, "high", "pending", 1)'
    );
    $stmt->execute([$uid, $catId, $titleText, $desc, $location, $lat, $lng, $source, $accuracy]);
    $rid = (int) pdo()->lastInsertId();

    logUpdate($rid, $uid, 'pending', 'SOS alert sent by the resident.');
    $msg = 'SOS ' . refNo($rid) . " ({$label}) from " . ($user['full_name'] ?: 'Resident') . '. Respond now.';
    $team = pdo()->query("SELECT id FROM users WHERE role IN ('admin','volunteer') AND status = 'active'")->fetchAll();
    foreach ($team as $t) {
        notify((int) $t['id'], $rid, $msg);
    }

    setFlash('SOS sent as ' . refNo($rid) . '. The barangay has been alerted. Stay safe.');
    redirectTo('resident/report_details.php?id=' . $rid);
}

$title = 'SOS emergency';
require __DIR__ . '/../includes/header.php';
?>
<section class="sos-hero">
  <div class="sos-pulse"><span></span><span></span><span></span><?= icon('siren', 44) ?></div>
  <div>
    <h1>Emergency SOS</h1>
    <p class="muted">Tap the kind of emergency. You get 5 seconds to cancel, then the barangay admin and volunteers are alerted with the best location available.</p>
    <p class="gps" id="gps" data-state="wait" aria-live="polite"><i></i><span id="gps-text">Finding your location...</span></p>
  </div>
</section>

<form method="post" id="sos-form">
  <?= csrfField() ?>
  <input type="hidden" name="type" id="sos-type" value="">
  <div class="sos-grid">
    <?php foreach ($types as $key => [$label, $catName, $ic]): ?>
      <button type="button" class="sos-tile" data-type="<?= e($key) ?>" data-label="<?= e($label) ?>" data-modal-open="sos-modal">
        <?= icon($ic, 34) ?><span><?= e($label) ?></span>
      </button>
    <?php endforeach; ?>
  </div>
  <details class="sos-loc" id="sos-loc-details">
    <summary>
      <span class="sos-loc-copy">
        <span class="sos-loc-title">Location to send</span>
        <span class="sos-loc-note" id="sos-loc-note" aria-live="polite">Using your saved home address (approximate).</span>
      </span>
      <span class="sos-loc-action" aria-hidden="true">Adjust location</span>
    </summary>
    <div class="sos-loc-body">
      <p class="muted">GPS is used automatically. If it is not available, tap the map to mark where you are - otherwise your saved home address is sent as an approximate location.</p>
      <?= renderMapPicker('', '', [
          'heading' => 'Adjust the spot (optional)',
          'hint' => 'Tap the map or drag the pin',
          'foot' => 'No pin or GPS? Your home address is sent as approximate.',
      ]) ?>
      <label for="sos-landmark">Nearest landmark or note (optional)</label>
      <input id="sos-landmark" name="landmark" maxlength="120" placeholder="e.g. Near the covered court, Purok Pinya" autocomplete="off">
    </div>
    <input type="hidden" id="location-source" name="location_source" value="home">
    <input type="hidden" id="location-accuracy" name="location_accuracy" value="">
  </details>
</form>

<section class="card sos-call">
  <div class="card-head">
    <h2>Or call for help directly</h2>
    <span class="muted">For a life-threatening emergency, call right away.</span>
  </div>
  <?= renderHotlines() ?>
</section>

<div class="modal" id="sos-modal">
  <div class="modal-backdrop" data-modal-close></div>
  <div class="modal-dialog sos-dialog" role="alertdialog" aria-modal="true" aria-labelledby="sos-title">
    <div class="sos-count">
      <svg viewBox="0 0 100 100" aria-hidden="true"><circle cx="50" cy="50" r="44"/><circle class="arc" id="sos-arc" cx="50" cy="50" r="44"/></svg>
      <b id="sos-secs">5</b>
    </div>
    <h3 id="sos-title">Sending SOS: <span id="sos-what"></span></h3>
    <p class="muted">Your alert goes out when the timer ends. Tap Cancel if this was a mistake.</p>
    <p class="muted sos-send-loc" id="sos-send-loc" aria-live="polite"></p>
    <div class="modal-actions">
      <button type="button" class="btn ghost" data-modal-close>Cancel</button>
      <button type="button" class="btn danger" id="sos-now" data-autofocus>Send now</button>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

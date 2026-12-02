<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/helpers.php';

header('Cache-Control: no-store');
header('Content-Type: application/json; charset=utf-8');

$u = syncActiveUser();
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}
if (!$u) {
    http_response_code(401);
    echo json_encode(['error' => 'login']);
    exit;
}

$stmt = pdo()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
$stmt->execute([(int) $u['id']]);
$out = ['unread' => (int) $stmt->fetchColumn()];

if ($u['role'] === 'admin') {
    $sosRows = pdo()->query(
        "SELECT id, title FROM reports WHERE is_sos = 1 AND status IN ('pending','assigned','in_progress') ORDER BY id DESC"
    )->fetchAll();
    $out['sos'] = count($sosRows);
    $last = $sosRows[0] ?? null;
    $out['sos_last'] = $last ? (int) $last['id'] : 0;
    $out['sos_title'] = $last ? refNo($last['id']) . ' ' . $last['title'] : '';
    $out['sos_url'] = $last ? BASE_URL . '/admin/report_details.php?id=' . (int) $last['id'] : '';
    $out['nav_count'] = (int) pdo()->query(
        "SELECT COUNT(*) FROM reports WHERE status = 'pending' OR (is_sos = 1 AND status IN ('assigned','in_progress'))"
    )->fetchColumn();
} elseif ($u['role'] === 'volunteer') {
    $vStmt = pdo()->prepare(
        "SELECT id, title, is_sos FROM reports WHERE volunteer_id = ? AND status IN ('assigned','in_progress') ORDER BY id DESC"
    );
    $vStmt->execute([(int) $u['id']]);
    $vRows = $vStmt->fetchAll();
    $vSos = 0;
    foreach ($vRows as $vr) {
        if ((int) ($vr['is_sos'] ?? 0) === 1) {
            $vSos++;
        }
    }
    $vLast = $vRows[0] ?? null;
    $out['nav_count'] = count($vRows);
    $out['sos'] = $vSos;
    $out['assign_last'] = $vLast ? (int) $vLast['id'] : 0;
    $out['assign_is_sos'] = $vLast ? ((int) ($vLast['is_sos'] ?? 0) === 1) : false;
    $out['assign_title'] = $vLast ? refNo($vLast['id']) . ' ' . $vLast['title'] : '';
    $out['assign_url'] = $vLast ? BASE_URL . '/volunteer/report_details.php?id=' . (int) $vLast['id'] : '';
}

echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);

<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/helpers.php';

header('Cache-Control: no-store');
header('Content-Type: application/json; charset=utf-8');

$u = syncActiveUser();
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

$barangay = setting('barangay_name', 'Barangay Victoria, Tago, Surigao del Sur');
$lat = (float) setting('map_lat', '9.0349');
$lng = (float) setting('map_lng', '126.2105');

$places = [];
$seen = [];

$addPlace = static function (string $label, string $sub, string $kind, ?float $pLat = null, ?float $pLng = null) use (&$places, &$seen): void {
    $clean = trim(preg_replace('/\s+/', ' ', $label) ?? '');
    if ($clean === '' || stripos($clean, 'approximate area:') === 0) {
        return;
    }
    $key = mb_strtolower($clean);
    if (isset($seen[$key])) {
        if ($pLat !== null && $pLng !== null && $places[$seen[$key]]['lat'] === null) {
            $places[$seen[$key]]['lat'] = $pLat;
            $places[$seen[$key]]['lng'] = $pLng;
        }
        return;
    }
    $seen[$key] = count($places);
    $places[] = [
        'label' => $clean,
        'sub' => $sub,
        'kind' => $kind,
        'lat' => $pLat,
        'lng' => $pLng,
    ];
};

$addPlace($barangay, 'Configured barangay center', 'barangay', $lat, $lng);

try {
    $isStaff = $u && in_array($u['role'], ['admin', 'volunteer'], true);
    if ($isStaff) {
        $rRows = pdo()->query(
            "SELECT location, latitude, longitude
             FROM reports
             WHERE location IS NOT NULL AND TRIM(location) <> ''
             ORDER BY id DESC
             LIMIT 60"
        )->fetchAll();
    } elseif ($u) {
        $rStmt = pdo()->prepare(
            "SELECT location, latitude, longitude
             FROM reports
             WHERE resident_id = ? AND location IS NOT NULL AND TRIM(location) <> ''
             ORDER BY id DESC
             LIMIT 60"
        );
        $rStmt->execute([(int) $u['id']]);
        $rRows = $rStmt->fetchAll();
    } else {
        $rRows = [];
    }

    foreach ($rRows as $row) {
        $pLat = $row['latitude'] !== null ? (float) $row['latitude'] : null;
        $pLng = $row['longitude'] !== null ? (float) $row['longitude'] : null;
        $addPlace((string) $row['location'], $isStaff ? 'Barangay area' : 'Your saved location', 'local', $pLat, $pLng);
    }

    if ($isStaff) {
        $uRows = pdo()->query(
            "SELECT DISTINCT address
             FROM users
             WHERE status <> 'deleted' AND address IS NOT NULL AND TRIM(address) <> ''
             ORDER BY address ASC
             LIMIT 60"
        )->fetchAll();
        foreach ($uRows as $ur) {
            $addPlace((string) $ur['address'], 'Saved barangay address', 'local', null, null);
        }
    }
} catch (Throwable $e) {
    // Gracefully return configured barangay center if query fails
}

echo json_encode([
    'barangay' => $barangay,
    'lat' => $lat,
    'lng' => $lng,
    'places' => array_slice($places, 0, 80),
], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);

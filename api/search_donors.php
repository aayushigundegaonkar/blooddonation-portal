<?php
/**
 * JSON API: Search Donors
 * Query parameters:
 *   - blood_group: e.g. "O+" or empty for all
 *   - city: partial city match
 *   - available: "1" (available only), "0" (unavailable only), or "all"
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

header('Content-Type: application/json; charset=utf-8');

$bloodGroup = trim($_GET['blood_group'] ?? '');
$city = trim($_GET['city'] ?? '');
$available = $_GET['available'] ?? '1';

$conn = get_db_connection();

$sql = 'SELECT id, full_name, email, phone, blood_group, age, gender, city, state, last_donation_date, is_available
        FROM donors
        WHERE 1=1';
$types = '';
$params = [];

if ($bloodGroup !== '' && in_array($bloodGroup, VALID_BLOOD_GROUPS, true)) {
    $sql .= ' AND blood_group = ?';
    $types .= 's';
    $params[] = $bloodGroup;
}

if ($city !== '') {
    $sql .= ' AND city LIKE ?';
    $types .= 's';
    $params[] = '%' . $city . '%';
}

if ($available === '1' || $available === '0') {
    $sql .= ' AND is_available = ?';
    $types .= 'i';
    $params[] = (int)$available;
}

$sql .= ' ORDER BY is_available DESC, created_at DESC LIMIT 60';

$stmt = $conn->prepare($sql);
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

$donors = [];
while ($row = $result->fetch_assoc()) {
    $elig = get_donation_eligibility($row['last_donation_date']);
    $row['eligible'] = $elig['eligible'];
    $row['days_remaining'] = $elig['days_remaining'];
    $donors[] = $row;
}

echo json_encode([
    'count' => count($donors),
    'donors' => $donors,
], JSON_UNESCAPED_UNICODE);

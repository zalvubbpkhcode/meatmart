<?php
include '../config/database.php';
header('Content-Type: application/json');

if (empty($_SESSION['is_admin'])) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Forbidden']);
    exit;
}

$checkCol = $conn->query("SHOW COLUMNS FROM transaksi LIKE 'is_seen_admin'");
if (!$checkCol || $checkCol->num_rows === 0) {
    $conn->query("ALTER TABLE transaksi ADD COLUMN is_seen_admin TINYINT(1) NOT NULL DEFAULT 0");
}

$stmt = $conn->prepare("SELECT COUNT(*) AS jumlah FROM transaksi WHERE is_seen_admin = 0");
$stmt->execute();
$res = $stmt->get_result()->fetch_assoc();
$count = isset($res['jumlah']) ? (int)$res['jumlah'] : 0;

echo json_encode([
    'status' => 'success',
    'count' => $count
]);


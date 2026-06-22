<?php
include '../config/database.php';
header('Content-Type: application/json');

$checkCol = $conn->query("SHOW COLUMNS FROM transaksi LIKE 'is_seen_admin'");
if (!$checkCol || $checkCol->num_rows === 0) {
    $alterResult = $conn->query("ALTER TABLE transaksi ADD COLUMN is_seen_admin TINYINT(1) NOT NULL DEFAULT 0");
    if (!$alterResult) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Gagal menambahkan kolom is_seen_admin: ' . $conn->error]);
        exit;
    }
}

$stmt = $conn->prepare("SELECT COUNT(*) AS jumlah FROM transaksi WHERE is_seen_admin = 0");
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Gagal menyiapkan query: ' . $conn->error]);
    exit;
}

if (!$stmt->execute()) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Gagal mengeksekusi query: ' . $stmt->error]);
    exit;
}

$result = $stmt->get_result();
if (!$result) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Gagal mengambil hasil query']);
    exit;
}

$res = $result->fetch_assoc();
$count = isset($res['jumlah']) ? (int)$res['jumlah'] : 0;

echo json_encode([
    'status' => 'success',
    'count' => $count
]);


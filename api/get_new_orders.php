<?php
include '../config/database.php';
include '../includes/db_helpers.php';

ensure_column($conn, 'transaksi', 'is_seen_admin', 'TINYINT(1) NOT NULL DEFAULT 0');

$stmt = $conn->prepare("SELECT COUNT(*) AS jumlah FROM transaksi WHERE is_seen_admin = 0");
$stmt->execute();
$res = $stmt->get_result()->fetch_assoc();
$count = isset($res['jumlah']) ? (int)$res['jumlah'] : 0;

json_response([
    'status' => 'success',
    'count' => $count
]);


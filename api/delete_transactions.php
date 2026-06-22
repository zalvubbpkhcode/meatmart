<?php
include '../config/database.php';

header('Content-Type: application/json');

if (empty($_SESSION['is_admin'])) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Forbidden']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid method']);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!$data || !isset($data['ids']) || !is_array($data['ids']) || count($data['ids']) === 0) {
    echo json_encode(['status' => 'error', 'message' => 'No IDs']);
    exit;
}

$ids = array_filter(array_map('intval', $data['ids']));
if (empty($ids)) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid IDs']);
    exit;
}

$placeholders = implode(',', array_fill(0, count($ids), '?'));

try {
    $conn->begin_transaction();

    $sqlDetail = "DELETE FROM transaksi_detail WHERE transaksi_id IN ($placeholders)";
    $stmtDetail = $conn->prepare($sqlDetail);
    $types = str_repeat('i', count($ids));
    $stmtDetail->bind_param($types, ...$ids);
    $stmtDetail->execute();

    $sqlTrans = "DELETE FROM transaksi WHERE id IN ($placeholders)";
    $stmtTrans = $conn->prepare($sqlTrans);
    $stmtTrans->bind_param($types, ...$ids);
    $stmtTrans->execute();

    $conn->commit();

    echo json_encode(['status' => 'success']);
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['status' => 'error', 'message' => 'DB error']);
}


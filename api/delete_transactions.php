<?php
include '../config/database.php';

header('Content-Type: application/json');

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
    if (!$stmtDetail) {
        throw new Exception('Gagal menyiapkan query hapus detail: ' . $conn->error);
    }
    $types = str_repeat('i', count($ids));
    $stmtDetail->bind_param($types, ...$ids);
    if (!$stmtDetail->execute()) {
        throw new Exception('Gagal menghapus detail transaksi: ' . $stmtDetail->error);
    }

    $sqlTrans = "DELETE FROM transaksi WHERE id IN ($placeholders)";
    $stmtTrans = $conn->prepare($sqlTrans);
    if (!$stmtTrans) {
        throw new Exception('Gagal menyiapkan query hapus transaksi: ' . $conn->error);
    }
    $stmtTrans->bind_param($types, ...$ids);
    if (!$stmtTrans->execute()) {
        throw new Exception('Gagal menghapus transaksi: ' . $stmtTrans->error);
    }

    $conn->commit();

    echo json_encode(['status' => 'success', 'deleted' => $stmtTrans->affected_rows]);
} catch (Exception $e) {
    $conn->rollback();
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}


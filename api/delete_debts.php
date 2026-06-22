<?php
include '../config/database.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid method']);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!isset($data['ids']) || !is_array($data['ids']) || empty($data['ids'])) {
    echo json_encode(['status' => 'error', 'message' => 'No IDs provided']);
    exit;
}

$ids = array_map('intval', $data['ids']);
$ids = array_filter($ids, function($v) { return $v > 0; });

if (empty($ids)) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid IDs']);
    exit;
}

$placeholders = implode(',', array_fill(0, count($ids), '?'));
$types = str_repeat('i', count($ids));

try {
    $conn->begin_transaction();

    // Delete related detail records first
    $sqlDetail = "DELETE FROM transaksi_detail WHERE transaksi_id IN (SELECT id FROM transaksi WHERE status_lunas = 0 AND id IN ($placeholders))";
    $stmtDetail = $conn->prepare($sqlDetail);
    if (!$stmtDetail) {
        throw new Exception('Gagal menyiapkan query hapus detail: ' . $conn->error);
    }
    $stmtDetail->bind_param($types, ...$ids);
    if (!$stmtDetail->execute()) {
        throw new Exception('Gagal menghapus detail hutang: ' . $stmtDetail->error);
    }

    // Delete debt transactions
    $sql = "DELETE FROM transaksi WHERE status_lunas = 0 AND id IN ($placeholders)";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception('Gagal menyiapkan query hapus hutang: ' . $conn->error);
    }
    $stmt->bind_param($types, ...$ids);
    if (!$stmt->execute()) {
        throw new Exception('Gagal menghapus hutang: ' . $stmt->error);
    }

    $conn->commit();
    echo json_encode(['status' => 'success', 'deleted' => $stmt->affected_rows]);
} catch (Exception $e) {
    $conn->rollback();
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}

?>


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

$idList = implode(',', $ids);

// Hanya hapus transaksi yang masih hutang (status_lunas = 0)
$sql = "DELETE FROM transaksi WHERE status_lunas = 0 AND id IN ($idList)";

if ($conn->query($sql) === true) {
    echo json_encode(['status' => 'success']);
} else {
    echo json_encode(['status' => 'error', 'message' => $conn->error]);
}

?>


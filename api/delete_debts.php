<?php
include '../config/database.php';
include '../includes/db_helpers.php';

require_post_method();

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!isset($data['ids']) || !is_array($data['ids']) || empty($data['ids'])) {
    json_response(['status' => 'error', 'message' => 'No IDs provided']);
}

$ids = array_map('intval', $data['ids']);
$ids = array_filter($ids, function($v) { return $v > 0; });

if (empty($ids)) {
    json_response(['status' => 'error', 'message' => 'Invalid IDs']);
}

$idList = implode(',', $ids);

// Hanya hapus transaksi yang masih hutang (status_lunas = 0)
$sql = "DELETE FROM transaksi WHERE status_lunas = 0 AND id IN ($idList)";

if ($conn->query($sql) === true) {
    json_response(['status' => 'success']);
} else {
    json_response(['status' => 'error', 'message' => $conn->error]);
}



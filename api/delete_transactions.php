<?php
include '../config/database.php';
include '../includes/db_helpers.php';

require_post_method();

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!$data || !isset($data['ids']) || !is_array($data['ids']) || count($data['ids']) === 0) {
    json_response(['status' => 'error', 'message' => 'No IDs']);
}

$ids = array_filter(array_map('intval', $data['ids']));
if (empty($ids)) {
    json_response(['status' => 'error', 'message' => 'Invalid IDs']);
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

    json_response(['status' => 'success']);
} catch (Exception $e) {
    $conn->rollback();
    json_response(['status' => 'error', 'message' => 'DB error']);
}


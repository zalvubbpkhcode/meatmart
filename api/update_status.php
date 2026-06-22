<?php
include '../config/database.php';
include '../includes/db_helpers.php';

require_post_method();

$id = $_POST['id'];
$status = $_POST['status']; // 1 = Lunas

$stmt = $conn->prepare("UPDATE transaksi SET status_lunas = ? WHERE id = ?");
$stmt->bind_param("ii", $status, $id);

if ($stmt->execute()) {
    json_response(['status' => 'success']);
} else {
    json_response(['status' => 'error']);
}


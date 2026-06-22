<?php
include '../config/database.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit;
}

if (!isset($_POST['id']) || !isset($_POST['status'])) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Parameter id dan status diperlukan']);
    exit;
}

$id = (int) $_POST['id'];
$status = (int) $_POST['status'];

$stmt = $conn->prepare("UPDATE transaksi SET status_lunas = ? WHERE id = ?");
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Gagal menyiapkan query: ' . $conn->error]);
    exit;
}

$stmt->bind_param("ii", $status, $id);

if (!$stmt->execute()) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Gagal mengupdate status: ' . $stmt->error]);
    exit;
}

if ($stmt->affected_rows === 0) {
    echo json_encode(['status' => 'error', 'message' => 'Transaksi tidak ditemukan atau status sudah sama']);
    exit;
}

echo json_encode(['status' => 'success']);
?>

<?php
include '../config/database.php';
header('Content-Type: application/json');

// Webhook Handler for Xendit Callback
// This endpoint will be called by Xendit when invoice status changes

// 1. Get incoming JSON
$json_input = file_get_contents('php://input');
$data = json_decode($json_input, true);

if ($data === null) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid JSON payload']);
    exit;
}

// --- SIMULASI ---
// Jika dipanggil dari payment_simulation.php
if (isset($data['id']) && strpos($data['id'], 'xnd_sim_') === 0) {
    if (!isset($data['external_id']) || empty($data['external_id'])) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Missing external_id']);
        exit;
    }
    $external_id = $data['external_id'];
    $stmt = $conn->prepare("UPDATE transaksi SET status_lunas = 1, bayar = total_belanja WHERE no_invoice = ?");
    if (!$stmt) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Gagal menyiapkan query: ' . $conn->error]);
        exit;
    }
    $stmt->bind_param("s", $external_id);
    if ($stmt->execute()) {
        if ($stmt->affected_rows === 0) {
            http_response_code(404);
            echo json_encode(['status' => 'error', 'message' => 'Invoice tidak ditemukan: ' . $external_id]);
        } else {
            echo json_encode(['status' => 'success']);
        }
    } else {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Database update failed: ' . $stmt->error]);
    }
    exit;
}
// ----------------
// $xendit_callback_token = 'YOUR_CALLBACK_TOKEN';
// if ($_SERVER['HTTP_X_CALLBACK_TOKEN'] !== $xendit_callback_token) {
//     http_response_code(403);
//     exit();
// }

// 3. Process Status
if (isset($data['status']) && $data['status'] === 'PAID') {
    if (!isset($data['external_id']) || empty($data['external_id'])) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Missing external_id in callback']);
        exit;
    }
    $external_id = $data['external_id'];
    
    // Update database
    $stmt = $conn->prepare("UPDATE transaksi SET status_lunas = 1, bayar = total_belanja WHERE no_invoice = ?");
    if (!$stmt) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Gagal menyiapkan query: ' . $conn->error]);
        exit;
    }
    $stmt->bind_param("s", $external_id);
    
    if ($stmt->execute()) {
        if ($stmt->affected_rows === 0) {
            http_response_code(404);
            echo json_encode(['status' => 'error', 'message' => 'Invoice tidak ditemukan: ' . $external_id]);
        } else {
            echo json_encode(['status' => 'success']);
        }
    } else {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Database update failed: ' . $stmt->error]);
    }
} else {
    echo json_encode(['status' => 'ignored', 'received_status' => $data['status'] ?? null]);
}
?>
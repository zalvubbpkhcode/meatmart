<?php
include '../config/database.php';

// Webhook Handler for Xendit Callback
// This endpoint will be called by Xendit when invoice status changes

// 1. Get incoming JSON
$json_input = file_get_contents('php://input');
$data = json_decode($json_input, true);

// --- SIMULASI ---
// Jika dipanggil dari payment_simulation.php
if (isset($data['id']) && strpos($data['id'], 'xnd_sim_') === 0) {
    $external_id = $data['external_id'];
    $stmt = $conn->prepare("UPDATE transaksi SET status_lunas = 1, bayar = total_belanja WHERE no_invoice = ?");
    $stmt->bind_param("s", $external_id);
    if ($stmt->execute()) {
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error']);
    }
    exit;
}
// ----------------
$xendit_callback_token = getenv('XENDIT_CALLBACK_TOKEN');
if ($xendit_callback_token && (!isset($_SERVER['HTTP_X_CALLBACK_TOKEN']) || !hash_equals($xendit_callback_token, $_SERVER['HTTP_X_CALLBACK_TOKEN']))) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Invalid callback token']);
    exit();
}

// 3. Process Status
if (isset($data['status']) && $data['status'] === 'PAID') {
    $external_id = $data['external_id']; // This is our no_invoice
    
    // Update database
    $stmt = $conn->prepare("UPDATE transaksi SET status_lunas = 1, bayar = total_belanja WHERE no_invoice = ?");
    $stmt->bind_param("s", $external_id);
    
    if ($stmt->execute()) {
        echo json_encode(['status' => 'success']);
    } else {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Database update failed']);
    }
} else {
    // Other statuses (EXPIRED, PENDING) - just ignore or log
    echo json_encode(['status' => 'ignored']);
}
?>
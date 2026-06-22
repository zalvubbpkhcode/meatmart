<?php
// Xendit API Helper

function createXenditInvoice($external_id, $amount, $payer_email = 'customer@meatmart.com', $description = 'MeatMart Payment') {
    // API KEY PLACEHOLDER - Replace with your own Secret Key
    // Example: xnd_development_...
    $api_key = 'xnd_development_...'; 

    // --- MODE SIMULASI (LOCALHOST) ---
    // Jika API Key masih default, gunakan halaman simulasi lokal
    if ($api_key === 'xnd_development_...') {
        return [
            'id' => 'xnd_sim_' . time(),
            'external_id' => $external_id,
            'status' => 'PENDING',
            'invoice_url' => 'http://localhost:8000/payment_simulation.php?id=' . $external_id . '&amount=' . $amount
        ];
    }
    // ---------------------------------

    $params = [
        'external_id' => $external_id,
        'amount' => $amount,
        'payer_email' => $payer_email,
        'description' => $description,
        'invoice_duration' => 86400 // 24 hours
    ];

    $ch = curl_init();

    curl_setopt($ch, CURLOPT_URL, 'https://api.xendit.co/v2/invoices');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($params));
    curl_setopt($ch, CURLOPT_USERPWD, $api_key . ':');
    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));

    $result = curl_exec($ch);
    
    if (curl_errno($ch)) {
        $error = curl_error($ch);
        curl_close($ch);
        return ['status' => 'error', 'message' => 'Curl error: ' . $error];
    }
    
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    $decoded = json_decode($result, true);
    if ($decoded === null) {
        return ['status' => 'error', 'message' => 'Invalid JSON response from Xendit API (HTTP ' . $httpCode . ')'];
    }
    
    if ($httpCode >= 400) {
        return ['status' => 'error', 'message' => $decoded['message'] ?? 'Xendit API error (HTTP ' . $httpCode . ')'];
    }
    
    return $decoded;
}
?>
<?php
// Xendit API Helper

function createXenditInvoice($external_id, $amount, $payer_email = 'customer@meatmart.com', $description = 'MeatMart Payment') {
    $api_key = getenv('XENDIT_SECRET_KEY') ?: '';

    // --- MODE SIMULASI (LOCALHOST) ---
    // Jika API Key belum dikonfigurasi, gunakan halaman simulasi lokal
    if (empty($api_key)) {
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
        return ['status' => 'error', 'message' => curl_error($ch)];
    }
    
    curl_close($ch);
    
    return json_decode($result, true);
}
?>
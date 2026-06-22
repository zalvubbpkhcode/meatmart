<?php

namespace MeatMart;

class XenditHelper
{
    private string $apiKey;
    private string $baseUrl;

    public function __construct(string $apiKey = 'xnd_development_...', string $baseUrl = 'http://localhost:8000')
    {
        $this->apiKey = $apiKey;
        $this->baseUrl = $baseUrl;
    }

    /**
     * Create a Xendit invoice or return a simulation response for local dev.
     */
    public function createInvoice(
        string $externalId,
        float $amount,
        string $payerEmail = 'customer@meatmart.com',
        string $description = 'MeatMart Payment'
    ): array {
        if ($this->isSimulationMode()) {
            return $this->createSimulationInvoice($externalId, $amount);
        }

        return $this->callXenditApi($externalId, $amount, $payerEmail, $description);
    }

    /**
     * Check if we're in simulation mode (default/placeholder API key).
     */
    public function isSimulationMode(): bool
    {
        return $this->apiKey === 'xnd_development_...';
    }

    /**
     * Generate a simulation invoice response for local development.
     */
    public function createSimulationInvoice(string $externalId, float $amount): array
    {
        return [
            'id' => 'xnd_sim_' . time(),
            'external_id' => $externalId,
            'status' => 'PENDING',
            'invoice_url' => $this->baseUrl . '/payment_simulation.php?id=' . $externalId . '&amount=' . $amount
        ];
    }

    /**
     * Make the actual Xendit API call (requires curl).
     */
    public function callXenditApi(
        string $externalId,
        float $amount,
        string $payerEmail,
        string $description
    ): array {
        $params = [
            'external_id' => $externalId,
            'amount' => $amount,
            'payer_email' => $payerEmail,
            'description' => $description,
            'invoice_duration' => 86400
        ];

        $ch = curl_init();

        curl_setopt($ch, CURLOPT_URL, 'https://api.xendit.co/v2/invoices');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($params));
        curl_setopt($ch, CURLOPT_USERPWD, $this->apiKey . ':');
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);

        $result = curl_exec($ch);

        if (curl_errno($ch)) {
            $error = curl_error($ch);
            curl_close($ch);
            return ['status' => 'error', 'message' => $error];
        }

        curl_close($ch);

        return json_decode($result, true) ?: ['status' => 'error', 'message' => 'Invalid response'];
    }
}

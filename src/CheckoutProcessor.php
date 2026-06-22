<?php

namespace MeatMart;

class CheckoutProcessor
{
    private PricingCalculator $pricing;
    private InputValidator $validator;
    private InvoiceGenerator $invoiceGenerator;

    public function __construct(
        ?PricingCalculator $pricing = null,
        ?InputValidator $validator = null,
        ?InvoiceGenerator $invoiceGenerator = null
    ) {
        $this->pricing = $pricing ?? new PricingCalculator();
        $this->validator = $validator ?? new InputValidator();
        $this->invoiceGenerator = $invoiceGenerator ?? new InvoiceGenerator();
    }

    /**
     * Validate checkout input and return errors or null if valid.
     */
    public function validateCheckoutInput(array $cart, string $paymentType, float $cashAmount = 0): ?string
    {
        if (!$this->validator->validateCart($cart)) {
            return 'Keranjang kosong';
        }

        if (!$this->validator->validatePaymentType($paymentType)) {
            return 'Tipe pembayaran tidak valid';
        }

        if ($paymentType === 'tunai') {
            $total = $this->pricing->calculateCartTotal($cart);
            if ($cashAmount < $total) {
                return 'Uang tunai kurang!';
            }
        }

        return null;
    }

    /**
     * Calculate the payment details for a checkout.
     *
     * @return array ['total' => float, 'bayar' => float, 'kembalian' => float, 'status_lunas' => int]
     */
    public function calculatePayment(array $cart, string $paymentType, float $cashAmount = 0): array
    {
        $total = $this->pricing->calculateCartTotal($cart);

        switch ($paymentType) {
            case 'hutang':
                return [
                    'total' => $total,
                    'bayar' => 0.0,
                    'kembalian' => 0.0,
                    'status_lunas' => 0
                ];

            case 'transfer':
                return [
                    'total' => $total,
                    'bayar' => $total,
                    'kembalian' => 0.0,
                    'status_lunas' => 1
                ];

            case 'xendit':
                return [
                    'total' => $total,
                    'bayar' => 0.0,
                    'kembalian' => 0.0,
                    'status_lunas' => 0
                ];

            case 'tunai':
            default:
                $kembalian = $cashAmount - $total;
                return [
                    'total' => $total,
                    'bayar' => $cashAmount,
                    'kembalian' => max(0, $kembalian),
                    'status_lunas' => 1
                ];
        }
    }

    /**
     * Check stock availability for cart items.
     * Returns null if all ok, or an error message.
     *
     * @param array $cart Cart items with 'id', 'qty', 'name'
     * @param array $stockLevels Associative array of product_id => stock_quantity
     */
    public function checkStockAvailability(array $cart, array $stockLevels): ?string
    {
        foreach ($cart as $item) {
            $productId = $item['id'];
            $requestedQty = (int) $item['qty'];
            $productName = $item['name'] ?? 'Unknown';

            if (!isset($stockLevels[$productId])) {
                return "Produk dengan ID {$productId} tidak ditemukan.";
            }

            $availableStock = (int) $stockLevels[$productId];
            if ($availableStock < $requestedQty) {
                return "Stok untuk produk {$productName} tidak mencukupi. Sisa: {$availableStock}";
            }
        }

        return null;
    }
}

<?php

namespace MeatMart;

class PricingCalculator
{
    /**
     * Calculate the discount percentage from original price and discounted price.
     *
     * @return int Discount percentage (0-100), or 0 if invalid
     */
    public function calculateDiscountPercent(float $originalPrice, float $discountedPrice): int
    {
        if ($originalPrice <= 0) {
            return 0;
        }

        if ($discountedPrice <= 0 || $discountedPrice >= $originalPrice) {
            return 0;
        }

        return (int) round((($originalPrice - $discountedPrice) / $originalPrice) * 100);
    }

    /**
     * Determine the effective selling price considering discount.
     */
    public function getEffectivePrice(float $normalPrice, ?float $discountPrice): float
    {
        if ($discountPrice !== null && $discountPrice > 0 && $discountPrice < $normalPrice) {
            return $discountPrice;
        }

        return $normalPrice;
    }

    /**
     * Calculate cart total from an array of cart items.
     * Each item must have 'price' and 'qty' keys.
     */
    public function calculateCartTotal(array $cartItems): float
    {
        $total = 0.0;

        foreach ($cartItems as $item) {
            $price = isset($item['price']) ? (float) $item['price'] : 0.0;
            $qty = isset($item['qty']) ? (int) $item['qty'] : 0;
            $total += $price * $qty;
        }

        return $total;
    }

    /**
     * Calculate change from a cash payment.
     *
     * @return float Change amount, or -1 if insufficient funds
     */
    public function calculateChange(float $totalAmount, float $cashPaid): float
    {
        if ($cashPaid < $totalAmount) {
            return -1.0;
        }

        return $cashPaid - $totalAmount;
    }

    /**
     * Validate that the discounted price is valid relative to the original.
     * Returns null if valid, or an error message if invalid.
     */
    public function validateDiscountPrice(float $originalPrice, float $discountedPrice): ?string
    {
        if ($originalPrice <= 0) {
            return 'Original price must be positive';
        }

        if ($discountedPrice < 0) {
            return 'Discounted price cannot be negative';
        }

        if ($discountedPrice >= $originalPrice) {
            return 'Discounted price must be less than original price';
        }

        return null;
    }
}

<?php

namespace MeatMart;

class InputValidator
{
    /**
     * Validate and sanitize an array of integer IDs.
     * Returns only positive integers, or an empty array if invalid.
     */
    public function validateIds(array $ids): array
    {
        $sanitized = array_map('intval', $ids);
        return array_values(array_filter($sanitized, function ($v) {
            return $v > 0;
        }));
    }

    /**
     * Validate that the HTTP method matches the expected method.
     */
    public function isValidMethod(string $actual, string $expected): bool
    {
        return strtoupper($actual) === strtoupper($expected);
    }

    /**
     * Validate a customer name (non-empty after trim).
     */
    public function validateCustomerName(string $name): ?string
    {
        $trimmed = trim($name);
        if ($trimmed === '') {
            return null;
        }
        return $trimmed;
    }

    /**
     * Validate cart data (decoded JSON array).
     * Returns true if the cart is non-empty and each item has required keys.
     */
    public function validateCart(array $cart): bool
    {
        if (empty($cart)) {
            return false;
        }

        foreach ($cart as $item) {
            if (!isset($item['id']) || !isset($item['price']) || !isset($item['qty'])) {
                return false;
            }
            if ((int) $item['qty'] <= 0) {
                return false;
            }
            if ((float) $item['price'] < 0) {
                return false;
            }
        }

        return true;
    }

    /**
     * Validate payment type is one of the allowed types.
     */
    public function validatePaymentType(string $type): bool
    {
        $allowed = ['tunai', 'transfer', 'hutang', 'xendit'];
        return in_array($type, $allowed, true);
    }

    /**
     * Validate file extension against allowed extensions.
     */
    public function validateFileExtension(string $filename, array $allowedExtensions): bool
    {
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        return in_array($ext, $allowedExtensions, true);
    }

    /**
     * Validate debt creation input.
     * Returns null if valid, or an error message.
     */
    public function validateDebtInput(string $customerName, array $productIds, array $quantities): ?string
    {
        if (trim($customerName) === '') {
            return 'Customer name is required';
        }

        if (empty($productIds)) {
            return 'At least one product is required';
        }

        if (empty($quantities)) {
            return 'Quantities are required';
        }

        if (count($productIds) !== count($quantities)) {
            return 'Product IDs and quantities must match';
        }

        foreach ($quantities as $qty) {
            if ((int) $qty <= 0) {
                return 'All quantities must be positive';
            }
        }

        foreach ($productIds as $pid) {
            if ((int) $pid <= 0) {
                return 'All product IDs must be positive';
            }
        }

        return null;
    }
}

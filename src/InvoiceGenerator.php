<?php

namespace MeatMart;

class InvoiceGenerator
{
    /**
     * Generate a standard invoice number.
     */
    public function generateInvoiceNumber(?string $timestamp = null): string
    {
        $date = $timestamp ?? date('YmdHis');
        $rand = rand(100, 999);
        return 'INV-' . $date . '-' . $rand;
    }

    /**
     * Generate a debt-specific invoice number.
     */
    public function generateDebtInvoiceNumber(?string $timestamp = null): string
    {
        $date = $timestamp ?? date('YmdHis');
        $rand = rand(100, 999);
        return 'INV-HUT-' . $date . '-' . $rand;
    }

    /**
     * Validate an invoice number format.
     */
    public function isValidInvoiceFormat(string $invoice): bool
    {
        return (bool) preg_match('/^INV-(HUT-)?\d{14}-\d{3}$/', $invoice);
    }

    /**
     * Extract the date portion from an invoice number.
     */
    public function extractDateFromInvoice(string $invoice): ?string
    {
        if (preg_match('/^INV-(?:HUT-)?(\d{14})-\d{3}$/', $invoice, $matches)) {
            $dateStr = $matches[1];
            $year = substr($dateStr, 0, 4);
            $month = substr($dateStr, 4, 2);
            $day = substr($dateStr, 6, 2);
            $hour = substr($dateStr, 8, 2);
            $minute = substr($dateStr, 10, 2);
            $second = substr($dateStr, 12, 2);
            return "$year-$month-$day $hour:$minute:$second";
        }

        return null;
    }

    /**
     * Check if an invoice is a debt invoice.
     */
    public function isDebtInvoice(string $invoice): bool
    {
        return str_starts_with($invoice, 'INV-HUT-');
    }
}

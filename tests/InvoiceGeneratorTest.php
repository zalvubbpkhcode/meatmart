<?php

namespace MeatMart\Tests;

use PHPUnit\Framework\TestCase;
use MeatMart\InvoiceGenerator;

class InvoiceGeneratorTest extends TestCase
{
    private InvoiceGenerator $generator;

    protected function setUp(): void
    {
        $this->generator = new InvoiceGenerator();
    }

    // --- generateInvoiceNumber ---

    public function testGenerateInvoiceNumberFormat(): void
    {
        $invoice = $this->generator->generateInvoiceNumber('20260101120000');
        $this->assertMatchesRegularExpression('/^INV-20260101120000-\d{3}$/', $invoice);
    }

    public function testGenerateInvoiceNumberStartsWithINV(): void
    {
        $invoice = $this->generator->generateInvoiceNumber();
        $this->assertStringStartsWith('INV-', $invoice);
    }

    public function testGenerateInvoiceNumberUniqueness(): void
    {
        $invoices = [];
        for ($i = 0; $i < 100; $i++) {
            $invoices[] = $this->generator->generateInvoiceNumber();
        }
        // At least some should differ (random suffix)
        $unique = array_unique($invoices);
        $this->assertGreaterThan(1, count($unique));
    }

    // --- generateDebtInvoiceNumber ---

    public function testGenerateDebtInvoiceNumberFormat(): void
    {
        $invoice = $this->generator->generateDebtInvoiceNumber('20260101120000');
        $this->assertMatchesRegularExpression('/^INV-HUT-20260101120000-\d{3}$/', $invoice);
    }

    public function testGenerateDebtInvoiceNumberStartsWithINVHUT(): void
    {
        $invoice = $this->generator->generateDebtInvoiceNumber();
        $this->assertStringStartsWith('INV-HUT-', $invoice);
    }

    // --- isValidInvoiceFormat ---

    public function testIsValidInvoiceFormatStandard(): void
    {
        $this->assertTrue($this->generator->isValidInvoiceFormat('INV-20260101120000-123'));
    }

    public function testIsValidInvoiceFormatDebt(): void
    {
        $this->assertTrue($this->generator->isValidInvoiceFormat('INV-HUT-20260101120000-456'));
    }

    public function testIsValidInvoiceFormatInvalidPrefix(): void
    {
        $this->assertFalse($this->generator->isValidInvoiceFormat('INVOICE-20260101120000-123'));
    }

    public function testIsValidInvoiceFormatTooFewDigits(): void
    {
        $this->assertFalse($this->generator->isValidInvoiceFormat('INV-2026010112-123'));
    }

    public function testIsValidInvoiceFormatNoSuffix(): void
    {
        $this->assertFalse($this->generator->isValidInvoiceFormat('INV-20260101120000'));
    }

    public function testIsValidInvoiceFormatEmpty(): void
    {
        $this->assertFalse($this->generator->isValidInvoiceFormat(''));
    }

    // --- extractDateFromInvoice ---

    public function testExtractDateFromInvoiceStandard(): void
    {
        $date = $this->generator->extractDateFromInvoice('INV-20260115143022-789');
        $this->assertEquals('2026-01-15 14:30:22', $date);
    }

    public function testExtractDateFromInvoiceDebt(): void
    {
        $date = $this->generator->extractDateFromInvoice('INV-HUT-20260622073000-456');
        $this->assertEquals('2026-06-22 07:30:00', $date);
    }

    public function testExtractDateFromInvoiceInvalid(): void
    {
        $this->assertNull($this->generator->extractDateFromInvoice('INVALID'));
    }

    // --- isDebtInvoice ---

    public function testIsDebtInvoiceTrue(): void
    {
        $this->assertTrue($this->generator->isDebtInvoice('INV-HUT-20260101120000-123'));
    }

    public function testIsDebtInvoiceFalse(): void
    {
        $this->assertFalse($this->generator->isDebtInvoice('INV-20260101120000-123'));
    }
}

<?php

namespace MeatMart\Tests;

use PHPUnit\Framework\TestCase;
use MeatMart\XenditHelper;

class XenditHelperTest extends TestCase
{
    public function testIsSimulationModeWithDefaultKey(): void
    {
        $helper = new XenditHelper();
        $this->assertTrue($helper->isSimulationMode());
    }

    public function testIsSimulationModeWithRealKey(): void
    {
        $helper = new XenditHelper('xnd_production_abc123');
        $this->assertFalse($helper->isSimulationMode());
    }

    public function testCreateSimulationInvoiceReturnsCorrectStructure(): void
    {
        $helper = new XenditHelper();
        $result = $helper->createSimulationInvoice('INV-001', 50000);

        $this->assertArrayHasKey('id', $result);
        $this->assertArrayHasKey('external_id', $result);
        $this->assertArrayHasKey('status', $result);
        $this->assertArrayHasKey('invoice_url', $result);
    }

    public function testCreateSimulationInvoiceHasCorrectExternalId(): void
    {
        $helper = new XenditHelper();
        $result = $helper->createSimulationInvoice('INV-TEST-123', 75000);

        $this->assertEquals('INV-TEST-123', $result['external_id']);
    }

    public function testCreateSimulationInvoiceHasPendingStatus(): void
    {
        $helper = new XenditHelper();
        $result = $helper->createSimulationInvoice('INV-001', 50000);

        $this->assertEquals('PENDING', $result['status']);
    }

    public function testCreateSimulationInvoiceIdStartsWithXndSim(): void
    {
        $helper = new XenditHelper();
        $result = $helper->createSimulationInvoice('INV-001', 50000);

        $this->assertStringStartsWith('xnd_sim_', $result['id']);
    }

    public function testCreateSimulationInvoiceUrlContainsIdAndAmount(): void
    {
        $helper = new XenditHelper('xnd_development_...', 'http://localhost:8000');
        $result = $helper->createSimulationInvoice('INV-001', 50000);

        $this->assertStringContainsString('id=INV-001', $result['invoice_url']);
        $this->assertStringContainsString('amount=50000', $result['invoice_url']);
        $this->assertStringContainsString('payment_simulation.php', $result['invoice_url']);
    }

    public function testCreateInvoiceUsesSimulationWithDefaultKey(): void
    {
        $helper = new XenditHelper();
        $result = $helper->createInvoice('INV-002', 100000);

        $this->assertEquals('PENDING', $result['status']);
        $this->assertStringStartsWith('xnd_sim_', $result['id']);
    }

    public function testCreateSimulationInvoiceWithCustomBaseUrl(): void
    {
        $helper = new XenditHelper('xnd_development_...', 'https://mystore.com');
        $result = $helper->createSimulationInvoice('INV-003', 25000);

        $this->assertStringStartsWith('https://mystore.com/', $result['invoice_url']);
    }

    public function testCreateSimulationInvoiceWithZeroAmount(): void
    {
        $helper = new XenditHelper();
        $result = $helper->createSimulationInvoice('INV-ZERO', 0);

        $this->assertStringContainsString('amount=0', $result['invoice_url']);
        $this->assertEquals('PENDING', $result['status']);
    }

    public function testCreateSimulationInvoiceWithLargeAmount(): void
    {
        $helper = new XenditHelper();
        $result = $helper->createSimulationInvoice('INV-LARGE', 999999999);

        $this->assertStringContainsString('amount=999999999', $result['invoice_url']);
    }
}

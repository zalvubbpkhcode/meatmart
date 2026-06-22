<?php

namespace MeatMart\Tests;

use PHPUnit\Framework\TestCase;
use MeatMart\CheckoutProcessor;

class CheckoutProcessorTest extends TestCase
{
    private CheckoutProcessor $processor;

    protected function setUp(): void
    {
        $this->processor = new CheckoutProcessor();
    }

    // --- validateCheckoutInput ---

    public function testValidateCheckoutInputValidCash(): void
    {
        $cart = [['id' => 1, 'price' => 50000, 'qty' => 2]];
        $this->assertNull($this->processor->validateCheckoutInput($cart, 'tunai', 100000));
    }

    public function testValidateCheckoutInputEmptyCart(): void
    {
        $this->assertEquals('Keranjang kosong', $this->processor->validateCheckoutInput([], 'tunai', 50000));
    }

    public function testValidateCheckoutInputInvalidPaymentType(): void
    {
        $cart = [['id' => 1, 'price' => 50000, 'qty' => 1]];
        $this->assertEquals('Tipe pembayaran tidak valid', $this->processor->validateCheckoutInput($cart, 'bitcoin'));
    }

    public function testValidateCheckoutInputInsufficientCash(): void
    {
        $cart = [['id' => 1, 'price' => 50000, 'qty' => 2]]; // total = 100000
        $this->assertEquals('Uang tunai kurang!', $this->processor->validateCheckoutInput($cart, 'tunai', 50000));
    }

    public function testValidateCheckoutInputHutangNoAmountNeeded(): void
    {
        $cart = [['id' => 1, 'price' => 50000, 'qty' => 2]];
        $this->assertNull($this->processor->validateCheckoutInput($cart, 'hutang', 0));
    }

    public function testValidateCheckoutInputTransferNoAmountNeeded(): void
    {
        $cart = [['id' => 1, 'price' => 50000, 'qty' => 2]];
        $this->assertNull($this->processor->validateCheckoutInput($cart, 'transfer', 0));
    }

    // --- calculatePayment ---

    public function testCalculatePaymentCash(): void
    {
        $cart = [['id' => 1, 'price' => 50000, 'qty' => 2]]; // total = 100000
        $result = $this->processor->calculatePayment($cart, 'tunai', 150000);

        $this->assertEquals(100000.0, $result['total']);
        $this->assertEquals(150000.0, $result['bayar']);
        $this->assertEquals(50000.0, $result['kembalian']);
        $this->assertEquals(1, $result['status_lunas']);
    }

    public function testCalculatePaymentCashExact(): void
    {
        $cart = [['id' => 1, 'price' => 50000, 'qty' => 2]];
        $result = $this->processor->calculatePayment($cart, 'tunai', 100000);

        $this->assertEquals(0.0, $result['kembalian']);
        $this->assertEquals(1, $result['status_lunas']);
    }

    public function testCalculatePaymentHutang(): void
    {
        $cart = [['id' => 1, 'price' => 75000, 'qty' => 3]]; // total = 225000
        $result = $this->processor->calculatePayment($cart, 'hutang');

        $this->assertEquals(225000.0, $result['total']);
        $this->assertEquals(0.0, $result['bayar']);
        $this->assertEquals(0.0, $result['kembalian']);
        $this->assertEquals(0, $result['status_lunas']);
    }

    public function testCalculatePaymentTransfer(): void
    {
        $cart = [['id' => 1, 'price' => 60000, 'qty' => 2]]; // total = 120000
        $result = $this->processor->calculatePayment($cart, 'transfer');

        $this->assertEquals(120000.0, $result['total']);
        $this->assertEquals(120000.0, $result['bayar']);
        $this->assertEquals(0.0, $result['kembalian']);
        $this->assertEquals(1, $result['status_lunas']);
    }

    public function testCalculatePaymentXendit(): void
    {
        $cart = [['id' => 1, 'price' => 80000, 'qty' => 1]];
        $result = $this->processor->calculatePayment($cart, 'xendit');

        $this->assertEquals(80000.0, $result['total']);
        $this->assertEquals(0.0, $result['bayar']);
        $this->assertEquals(0.0, $result['kembalian']);
        $this->assertEquals(0, $result['status_lunas']);
    }

    public function testCalculatePaymentMultipleItems(): void
    {
        $cart = [
            ['id' => 1, 'price' => 25000, 'qty' => 2],
            ['id' => 2, 'price' => 50000, 'qty' => 1],
            ['id' => 3, 'price' => 15000, 'qty' => 4],
        ]; // total = 50000 + 50000 + 60000 = 160000
        $result = $this->processor->calculatePayment($cart, 'tunai', 200000);

        $this->assertEquals(160000.0, $result['total']);
        $this->assertEquals(200000.0, $result['bayar']);
        $this->assertEquals(40000.0, $result['kembalian']);
    }

    // --- checkStockAvailability ---

    public function testCheckStockAvailabilitySufficient(): void
    {
        $cart = [
            ['id' => 1, 'name' => 'Daging Sapi', 'qty' => 5],
            ['id' => 2, 'name' => 'Ayam', 'qty' => 3],
        ];
        $stock = [1 => 10, 2 => 5];
        $this->assertNull($this->processor->checkStockAvailability($cart, $stock));
    }

    public function testCheckStockAvailabilityInsufficient(): void
    {
        $cart = [
            ['id' => 1, 'name' => 'Daging Sapi', 'qty' => 15],
        ];
        $stock = [1 => 10];
        $result = $this->processor->checkStockAvailability($cart, $stock);
        $this->assertStringContainsString('Daging Sapi', $result);
        $this->assertStringContainsString('10', $result);
    }

    public function testCheckStockAvailabilityProductNotFound(): void
    {
        $cart = [
            ['id' => 99, 'name' => 'Unknown', 'qty' => 1],
        ];
        $stock = [1 => 10];
        $result = $this->processor->checkStockAvailability($cart, $stock);
        $this->assertStringContainsString('99', $result);
    }

    public function testCheckStockAvailabilityExactMatch(): void
    {
        $cart = [['id' => 1, 'name' => 'Daging', 'qty' => 10]];
        $stock = [1 => 10];
        $this->assertNull($this->processor->checkStockAvailability($cart, $stock));
    }

    public function testCheckStockAvailabilityZeroStock(): void
    {
        $cart = [['id' => 1, 'name' => 'Daging', 'qty' => 1]];
        $stock = [1 => 0];
        $this->assertNotNull($this->processor->checkStockAvailability($cart, $stock));
    }
}

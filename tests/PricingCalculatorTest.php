<?php

namespace MeatMart\Tests;

use PHPUnit\Framework\TestCase;
use MeatMart\PricingCalculator;

class PricingCalculatorTest extends TestCase
{
    private PricingCalculator $calculator;

    protected function setUp(): void
    {
        $this->calculator = new PricingCalculator();
    }

    // --- calculateDiscountPercent ---

    public function testCalculateDiscountPercentBasicCase(): void
    {
        // 100000 -> 80000 = 20% discount
        $this->assertEquals(20, $this->calculator->calculateDiscountPercent(100000, 80000));
    }

    public function testCalculateDiscountPercentHalfPrice(): void
    {
        $this->assertEquals(50, $this->calculator->calculateDiscountPercent(100000, 50000));
    }

    public function testCalculateDiscountPercentSmallDiscount(): void
    {
        // 200000 -> 190000 = 5%
        $this->assertEquals(5, $this->calculator->calculateDiscountPercent(200000, 190000));
    }

    public function testCalculateDiscountPercentRounding(): void
    {
        // 30000 -> 19999 = 33.337% -> rounds to 33
        $this->assertEquals(33, $this->calculator->calculateDiscountPercent(30000, 19999));
    }

    public function testCalculateDiscountPercentZeroOriginalPrice(): void
    {
        $this->assertEquals(0, $this->calculator->calculateDiscountPercent(0, 50));
    }

    public function testCalculateDiscountPercentNegativeOriginalPrice(): void
    {
        $this->assertEquals(0, $this->calculator->calculateDiscountPercent(-100, 50));
    }

    public function testCalculateDiscountPercentDiscountHigherThanOriginal(): void
    {
        $this->assertEquals(0, $this->calculator->calculateDiscountPercent(100, 150));
    }

    public function testCalculateDiscountPercentDiscountEqualsOriginal(): void
    {
        $this->assertEquals(0, $this->calculator->calculateDiscountPercent(100, 100));
    }

    public function testCalculateDiscountPercentZeroDiscount(): void
    {
        $this->assertEquals(0, $this->calculator->calculateDiscountPercent(100, 0));
    }

    public function testCalculateDiscountPercentNegativeDiscount(): void
    {
        $this->assertEquals(0, $this->calculator->calculateDiscountPercent(100, -10));
    }

    // --- getEffectivePrice ---

    public function testGetEffectivePriceWithValidDiscount(): void
    {
        $this->assertEquals(80000.0, $this->calculator->getEffectivePrice(100000, 80000));
    }

    public function testGetEffectivePriceWithNullDiscount(): void
    {
        $this->assertEquals(100000.0, $this->calculator->getEffectivePrice(100000, null));
    }

    public function testGetEffectivePriceWithZeroDiscount(): void
    {
        $this->assertEquals(100000.0, $this->calculator->getEffectivePrice(100000, 0));
    }

    public function testGetEffectivePriceWithDiscountHigherThanNormal(): void
    {
        $this->assertEquals(100000.0, $this->calculator->getEffectivePrice(100000, 120000));
    }

    public function testGetEffectivePriceWithDiscountEqualToNormal(): void
    {
        $this->assertEquals(100000.0, $this->calculator->getEffectivePrice(100000, 100000));
    }

    // --- calculateCartTotal ---

    public function testCalculateCartTotalSingleItem(): void
    {
        $cart = [['price' => 50000, 'qty' => 2]];
        $this->assertEquals(100000.0, $this->calculator->calculateCartTotal($cart));
    }

    public function testCalculateCartTotalMultipleItems(): void
    {
        $cart = [
            ['price' => 50000, 'qty' => 2],
            ['price' => 30000, 'qty' => 3],
            ['price' => 10000, 'qty' => 1],
        ];
        $this->assertEquals(200000.0, $this->calculator->calculateCartTotal($cart));
    }

    public function testCalculateCartTotalEmptyCart(): void
    {
        $this->assertEquals(0.0, $this->calculator->calculateCartTotal([]));
    }

    public function testCalculateCartTotalWithMissingKeys(): void
    {
        $cart = [['foo' => 'bar']];
        $this->assertEquals(0.0, $this->calculator->calculateCartTotal($cart));
    }

    // --- calculateChange ---

    public function testCalculateChangeExactPayment(): void
    {
        $this->assertEquals(0.0, $this->calculator->calculateChange(50000, 50000));
    }

    public function testCalculateChangeOverpayment(): void
    {
        $this->assertEquals(50000.0, $this->calculator->calculateChange(50000, 100000));
    }

    public function testCalculateChangeInsufficientFunds(): void
    {
        $this->assertEquals(-1.0, $this->calculator->calculateChange(100000, 50000));
    }

    // --- validateDiscountPrice ---

    public function testValidateDiscountPriceValid(): void
    {
        $this->assertNull($this->calculator->validateDiscountPrice(100000, 80000));
    }

    public function testValidateDiscountPriceZeroOriginal(): void
    {
        $this->assertNotNull($this->calculator->validateDiscountPrice(0, 50));
    }

    public function testValidateDiscountPriceNegativeDiscount(): void
    {
        $this->assertNotNull($this->calculator->validateDiscountPrice(100, -10));
    }

    public function testValidateDiscountPriceHigherThanOriginal(): void
    {
        $this->assertNotNull($this->calculator->validateDiscountPrice(100, 150));
    }

    public function testValidateDiscountPriceEqualToOriginal(): void
    {
        $this->assertNotNull($this->calculator->validateDiscountPrice(100, 100));
    }
}

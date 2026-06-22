<?php

namespace MeatMart\Tests;

use PHPUnit\Framework\TestCase;
use MeatMart\InputValidator;

class InputValidatorTest extends TestCase
{
    private InputValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new InputValidator();
    }

    // --- validateIds ---

    public function testValidateIdsWithValidIntegers(): void
    {
        $this->assertEquals([1, 2, 3], $this->validator->validateIds([1, 2, 3]));
    }

    public function testValidateIdsWithStringIntegers(): void
    {
        $this->assertEquals([1, 2, 3], $this->validator->validateIds(['1', '2', '3']));
    }

    public function testValidateIdsFiltersZeros(): void
    {
        $this->assertEquals([1, 3], $this->validator->validateIds([1, 0, 3]));
    }

    public function testValidateIdsFiltersNegatives(): void
    {
        $this->assertEquals([1, 3], $this->validator->validateIds([1, -5, 3]));
    }

    public function testValidateIdsEmptyArray(): void
    {
        $this->assertEquals([], $this->validator->validateIds([]));
    }

    public function testValidateIdsAllInvalid(): void
    {
        $this->assertEquals([], $this->validator->validateIds([0, -1, -2]));
    }

    public function testValidateIdsWithNonNumericStrings(): void
    {
        $this->assertEquals([], $this->validator->validateIds(['abc', 'def']));
    }

    // --- isValidMethod ---

    public function testIsValidMethodPost(): void
    {
        $this->assertTrue($this->validator->isValidMethod('POST', 'POST'));
    }

    public function testIsValidMethodCaseInsensitive(): void
    {
        $this->assertTrue($this->validator->isValidMethod('post', 'POST'));
    }

    public function testIsValidMethodMismatch(): void
    {
        $this->assertFalse($this->validator->isValidMethod('GET', 'POST'));
    }

    // --- validateCustomerName ---

    public function testValidateCustomerNameValid(): void
    {
        $this->assertEquals('John Doe', $this->validator->validateCustomerName('John Doe'));
    }

    public function testValidateCustomerNameTrimmed(): void
    {
        $this->assertEquals('John', $this->validator->validateCustomerName('  John  '));
    }

    public function testValidateCustomerNameEmpty(): void
    {
        $this->assertNull($this->validator->validateCustomerName(''));
    }

    public function testValidateCustomerNameWhitespaceOnly(): void
    {
        $this->assertNull($this->validator->validateCustomerName('   '));
    }

    // --- validateCart ---

    public function testValidateCartValid(): void
    {
        $cart = [
            ['id' => 1, 'price' => 50000, 'qty' => 2],
            ['id' => 2, 'price' => 30000, 'qty' => 1],
        ];
        $this->assertTrue($this->validator->validateCart($cart));
    }

    public function testValidateCartEmpty(): void
    {
        $this->assertFalse($this->validator->validateCart([]));
    }

    public function testValidateCartMissingId(): void
    {
        $cart = [['price' => 50000, 'qty' => 2]];
        $this->assertFalse($this->validator->validateCart($cart));
    }

    public function testValidateCartMissingPrice(): void
    {
        $cart = [['id' => 1, 'qty' => 2]];
        $this->assertFalse($this->validator->validateCart($cart));
    }

    public function testValidateCartMissingQty(): void
    {
        $cart = [['id' => 1, 'price' => 50000]];
        $this->assertFalse($this->validator->validateCart($cart));
    }

    public function testValidateCartZeroQty(): void
    {
        $cart = [['id' => 1, 'price' => 50000, 'qty' => 0]];
        $this->assertFalse($this->validator->validateCart($cart));
    }

    public function testValidateCartNegativePrice(): void
    {
        $cart = [['id' => 1, 'price' => -100, 'qty' => 1]];
        $this->assertFalse($this->validator->validateCart($cart));
    }

    // --- validatePaymentType ---

    public function testValidatePaymentTypeTunai(): void
    {
        $this->assertTrue($this->validator->validatePaymentType('tunai'));
    }

    public function testValidatePaymentTypeTransfer(): void
    {
        $this->assertTrue($this->validator->validatePaymentType('transfer'));
    }

    public function testValidatePaymentTypeHutang(): void
    {
        $this->assertTrue($this->validator->validatePaymentType('hutang'));
    }

    public function testValidatePaymentTypeXendit(): void
    {
        $this->assertTrue($this->validator->validatePaymentType('xendit'));
    }

    public function testValidatePaymentTypeInvalid(): void
    {
        $this->assertFalse($this->validator->validatePaymentType('bitcoin'));
    }

    public function testValidatePaymentTypeEmpty(): void
    {
        $this->assertFalse($this->validator->validatePaymentType(''));
    }

    // --- validateFileExtension ---

    public function testValidateFileExtensionJpg(): void
    {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $this->assertTrue($this->validator->validateFileExtension('photo.jpg', $allowed));
    }

    public function testValidateFileExtensionUpperCase(): void
    {
        $allowed = ['jpg', 'jpeg', 'png'];
        $this->assertTrue($this->validator->validateFileExtension('photo.JPG', $allowed));
    }

    public function testValidateFileExtensionNotAllowed(): void
    {
        $allowed = ['jpg', 'jpeg', 'png'];
        $this->assertFalse($this->validator->validateFileExtension('virus.exe', $allowed));
    }

    public function testValidateFileExtensionNoExtension(): void
    {
        $allowed = ['jpg', 'png'];
        $this->assertFalse($this->validator->validateFileExtension('noextension', $allowed));
    }

    // --- validateDebtInput ---

    public function testValidateDebtInputValid(): void
    {
        $this->assertNull($this->validator->validateDebtInput('Customer', [1, 2], [3, 4]));
    }

    public function testValidateDebtInputEmptyName(): void
    {
        $this->assertNotNull($this->validator->validateDebtInput('', [1], [2]));
    }

    public function testValidateDebtInputEmptyProducts(): void
    {
        $this->assertNotNull($this->validator->validateDebtInput('Customer', [], [1]));
    }

    public function testValidateDebtInputEmptyQuantities(): void
    {
        $this->assertNotNull($this->validator->validateDebtInput('Customer', [1], []));
    }

    public function testValidateDebtInputMismatchedArrays(): void
    {
        $this->assertNotNull($this->validator->validateDebtInput('Customer', [1, 2], [1]));
    }

    public function testValidateDebtInputZeroQuantity(): void
    {
        $this->assertNotNull($this->validator->validateDebtInput('Customer', [1], [0]));
    }

    public function testValidateDebtInputNegativeProductId(): void
    {
        $this->assertNotNull($this->validator->validateDebtInput('Customer', [-1], [1]));
    }
}

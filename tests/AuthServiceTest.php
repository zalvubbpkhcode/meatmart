<?php

namespace MeatMart\Tests;

use PHPUnit\Framework\TestCase;
use MeatMart\AuthService;

class AuthServiceTest extends TestCase
{
    private AuthService $auth;

    protected function setUp(): void
    {
        $this->auth = new AuthService([
            'admin' => 'secret123',
            'user1' => 'password1',
        ]);
    }

    // --- authenticate ---

    public function testAuthenticateWithValidCredentials(): void
    {
        $this->assertTrue($this->auth->authenticate('admin', 'secret123'));
    }

    public function testAuthenticateWithWrongPassword(): void
    {
        $this->assertFalse($this->auth->authenticate('admin', 'wrongpassword'));
    }

    public function testAuthenticateWithNonExistentUser(): void
    {
        $this->assertFalse($this->auth->authenticate('unknown', 'secret123'));
    }

    public function testAuthenticateWithEmptyUsername(): void
    {
        $this->assertFalse($this->auth->authenticate('', 'secret123'));
    }

    public function testAuthenticateWithEmptyPassword(): void
    {
        $this->assertFalse($this->auth->authenticate('admin', ''));
    }

    public function testAuthenticateIsCaseSensitive(): void
    {
        $this->assertFalse($this->auth->authenticate('Admin', 'secret123'));
    }

    // --- userExists ---

    public function testUserExistsTrue(): void
    {
        $this->assertTrue($this->auth->userExists('admin'));
    }

    public function testUserExistsFalse(): void
    {
        $this->assertFalse($this->auth->userExists('nonexistent'));
    }

    // --- validateInput ---

    public function testValidateInputValid(): void
    {
        $this->assertNull($this->auth->validateInput('admin', 'password'));
    }

    public function testValidateInputEmptyUsername(): void
    {
        $this->assertEquals('Username is required', $this->auth->validateInput('', 'password'));
    }

    public function testValidateInputWhitespaceUsername(): void
    {
        $this->assertEquals('Username is required', $this->auth->validateInput('   ', 'password'));
    }

    public function testValidateInputEmptyPassword(): void
    {
        $this->assertEquals('Password is required', $this->auth->validateInput('admin', ''));
    }

    // --- Default credentials ---

    public function testDefaultCredentials(): void
    {
        $defaultAuth = new AuthService();
        $this->assertTrue($defaultAuth->authenticate('Asenk', 'LoveLan99'));
    }

    public function testDefaultCredentialsWrongPassword(): void
    {
        $defaultAuth = new AuthService();
        $this->assertFalse($defaultAuth->authenticate('Asenk', 'wrong'));
    }
}

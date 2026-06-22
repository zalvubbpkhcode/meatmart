<?php

namespace MeatMart;

class AuthService
{
    private array $credentials;

    /**
     * @param array $credentials Associative array of username => password pairs
     */
    public function __construct(array $credentials = [])
    {
        if (empty($credentials)) {
            $this->credentials = [
                'Asenk' => 'LoveLan99'
            ];
        } else {
            $this->credentials = $credentials;
        }
    }

    /**
     * Attempt to authenticate a user.
     *
     * @return bool True if credentials are valid
     */
    public function authenticate(string $username, string $password): bool
    {
        if (!isset($this->credentials[$username])) {
            return false;
        }

        return $this->credentials[$username] === $password;
    }

    /**
     * Check if a username exists in the system.
     */
    public function userExists(string $username): bool
    {
        return isset($this->credentials[$username]);
    }

    /**
     * Validate that username and password are non-empty.
     */
    public function validateInput(string $username, string $password): ?string
    {
        if (trim($username) === '') {
            return 'Username is required';
        }

        if ($password === '') {
            return 'Password is required';
        }

        return null;
    }
}

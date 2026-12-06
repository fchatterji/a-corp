<?php

namespace Tests;

use AuthService;

final class AuthServiceTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // keep the PHPAuth session hash in $_SESSION instead of a cookie
        $_SESSION = [];
    }

    private function auth(): AuthService
    {
        return new AuthService($this->db, ['uses_session' => true, 'site_key' => 'test-site-key']);
    }

    public function testRegisterThenLogin(): void
    {
        $register = $this->auth()->register('Alice@Example.com', 'correct-horse', 'correct-horse');
        self::assertFalse($register['error'], $register['message']);

        $login = $this->auth()->login('alice@example.com', 'correct-horse', false);
        self::assertFalse($login['error'], $login['message']);
        self::assertStringNotContainsString('&', $login['message']);

        $auth = $this->auth();
        self::assertTrue($auth->isLogged());
        self::assertGreaterThan(0, $auth->getUserId());
        self::assertSame(['username' => 'alice@example.com'], $auth->getUserName());

        self::assertTrue($auth->logout());
        self::assertFalse($this->auth()->isLogged());
    }

    public function testNobodyLoggedIn(): void
    {
        $auth = $this->auth();

        self::assertFalse($auth->isLogged());
        self::assertSame(0, $auth->getUserId());
        self::assertSame(['username' => ''], $auth->getUserName());
    }

    public function testWrongPasswordIsRejected(): void
    {
        $this->auth()->register('alice@example.com', 'correct-horse', 'correct-horse');

        $login = $this->auth()->login('alice@example.com', 'wrong-password', false);

        self::assertTrue($login['error']);
        self::assertFalse($this->auth()->isLogged());
    }

    public function testRegisterValidatesPasswords(): void
    {
        self::assertTrue($this->auth()->register('alice@example.com', 'correct-horse', 'other-horse')['error']);
        self::assertTrue($this->auth()->register('alice@example.com', 'short', 'short')['error']);
        self::assertSame(0, $this->countRows('users'));
    }

    public function testEmailCanOnlyBeRegisteredOnce(): void
    {
        $this->auth()->register('alice@example.com', 'correct-horse', 'correct-horse');

        self::assertTrue($this->auth()->register('alice@example.com', 'correct-horse', 'correct-horse')['error']);
        self::assertSame(1, $this->countRows('users'));
    }
}

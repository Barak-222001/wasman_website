<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AdminLoginSecurityTest extends TestCase
{
    private function throttleKey(string $email): string
    {
        return 'wasman-login:' . hash(
            'sha256',
            strtolower(trim($email)) . '|127.0.0.1'
        );
    }

    public function test_sixth_login_attempt_is_blocked(): void
    {
        $email = 'login-security-test@example.com';
        $key = $this->throttleKey($email);

        RateLimiter::clear($key);

        Auth::shouldReceive('attempt')
            ->times(5)
            ->andReturn(false);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => $email,
                'password' => 'incorrect-password',
            ])->assertSessionHasErrors('email');
        }

        $this->assertSame(5, RateLimiter::attempts($key));

        // The sixth request must be blocked before
        // Laravel attempts to authenticate again.
        $response = $this->post('/login', [
            'email' => $email,
            'password' => 'incorrect-password',
        ]);

        $response->assertSessionHasErrors('email');

        $this->assertTrue(
            RateLimiter::tooManyAttempts($key, 5)
        );

        $this->assertSame(5, RateLimiter::attempts($key));

        RateLimiter::clear($key);
    }

    public function test_successful_login_clears_failed_attempts(): void
    {
        $email = 'successful-login-test@example.com';
        $key = $this->throttleKey($email);

        RateLimiter::clear($key);

        // Simulate two previous failed attempts.
        RateLimiter::hit($key, 60);
        RateLimiter::hit($key, 60);

        $this->assertSame(2, RateLimiter::attempts($key));

        // Simulate successful authentication.
        Auth::shouldReceive('attempt')
            ->once()
            ->andReturn(true);

        $response = $this->post('/login', [
            'email' => $email,
            'password' => 'simulated-correct-password',
        ]);

        $response->assertRedirect(
            route('admin.dashboard')
        );

        $this->assertSame(0, RateLimiter::attempts($key));

        RateLimiter::clear($key);
    }


public function test_login_requires_administrator_status(): void
{
    $email = 'non-admin-test@example.com';
    $key = $this->throttleKey($email);

    RateLimiter::clear($key);

    // Verify that the login controller requires is_admin = 1.
    Auth::shouldReceive('attempt')
        ->once()
        ->with(\Mockery::on(function ($credentials) use ($email) {
            return $credentials['email'] === $email
                && $credentials['password'] === 'test-password'
                && ($credentials['is_admin'] ?? null) === 1;
        }))
        ->andReturn(false);

    $response = $this->post('/login', [
        'email' => $email,
        'password' => 'test-password',
    ]);

    $response->assertSessionHasErrors('email');

    RateLimiter::clear($key);
}

}

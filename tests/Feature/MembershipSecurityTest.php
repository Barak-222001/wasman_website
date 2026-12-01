<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MembershipSecurityTest extends TestCase
{
    public function test_membership_submissions_are_suspended(): void
    {
        Mail::fake();

        $response = $this->post(
            route('membership.store'),
            [
                'full_name' => 'Security Test Applicant',
                'email' => 'security-test@example.com',
            ]
        );

        $response->assertStatus(503);

        $response->assertJson([
            'message' => 'Membership applications are temporarily suspended for maintenance.',
        ]);

        Mail::assertNothingOutgoing();
    }

    public function test_repeated_requests_are_rate_limited(): void
    {
        Mail::fake();

        // The first three requests reach the suspended controller.
        for ($i = 0; $i < 3; $i++) {
            $this->post(route('membership.store'))
                ->assertStatus(503);
        }

        // The fourth request should be blocked by Laravel.
        $this->post(route('membership.store'))
            ->assertStatus(429);

        Mail::assertNothingOutgoing();
    }



public function test_membership_rejects_missing_turnstile_token(): void
{
    config()->set('wasman_security.test_membership_enabled', true);

    Mail::fake();
    Http::fake();

    $this->withoutMiddleware(
        \Illuminate\Routing\Middleware\ThrottleRequests::class
    );

    $response = $this->post(route('membership.store'), [
        'full_name' => 'Security Test Applicant',
        'email' => 'security-test@example.com',
    ]);

    $response->assertSessionHasErrors('cf-turnstile-response');

    Http::assertNothingSent();
    Mail::assertNothingOutgoing();
}

public function test_membership_rejects_invalid_turnstile_token(): void
{
    config()->set('wasman_security.test_membership_enabled', true);

    Mail::fake();

    Http::fake([
        'challenges.cloudflare.com/turnstile/v0/siteverify' =>
            Http::response([
                'success' => false,
                'error-codes' => ['invalid-input-response'],
            ], 200),
    ]);

    $this->withoutMiddleware(
        \Illuminate\Routing\Middleware\ThrottleRequests::class
    );

    $response = $this->post(route('membership.store'), [
        'full_name' => 'Security Test Applicant',
        'email' => 'security-test@example.com',
        'cf-turnstile-response' => 'invalid-test-token',
    ]);

    $response->assertSessionHasErrors('cf-turnstile-response');

    Mail::assertNothingOutgoing();

    Http::assertSentCount(1);
}



public function test_valid_turnstile_token_reaches_application_validation(): void
{
    config()->set('wasman_security.test_membership_enabled', true);

    Mail::fake();

    Http::fake([
        'challenges.cloudflare.com/turnstile/v0/siteverify' =>
            Http::response([
                'success' => true,
                'hostname' => 'example.com',
                'error-codes' => [],
            ], 200),
    ]);

    $this->withoutMiddleware(
        \Illuminate\Routing\Middleware\ThrottleRequests::class
    );

    $response = $this->post(route('membership.store'), [
        'full_name' => 'Security Test Applicant',
        'email' => 'security-test@example.com',
        'cf-turnstile-response' => 'valid-test-token',
    ]);

    // Valid Turnstile verification should pass.
    $response->assertSessionDoesntHaveErrors([
        'cf-turnstile-response',
    ]);

    // Other required fields are intentionally absent,
    // so normal membership validation must reject the form.
    $response->assertSessionHasErrors([
        'date_of_birth',
        'phone',
        'address',
    ]);

    Http::assertSentCount(1);
    Mail::assertNothingOutgoing();
}




public function test_membership_suspension_remains_active_in_production(): void
{
    config()->set('wasman_security.test_membership_enabled', true);

    // Save the original testing environment.
    $originalEnvironment = app()->environment();

    // Disable CSRF middleware for this simulated production test.
    // Other middleware remains enabled.
    $this->withoutMiddleware(
        \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class
    );

    try {
        // Simulate the production environment.
        app()->detectEnvironment(fn () => 'production');

        $response = $this->post(
            route('membership.store'),
            [
                'full_name' => 'Security Test Applicant',
                'email' => 'security-test@example.com',
            ]
        );

        $response->assertStatus(503);

        $response->assertJson([
            'message' => 'Membership applications are temporarily suspended for maintenance.',
        ]);

    } finally {
        // Restore the original testing environment.
        app()->detectEnvironment(
            fn () => $originalEnvironment
        );
    }
}


}

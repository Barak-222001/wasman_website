<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;


class MembershipApplicationValidationTest extends TestCase
{

    protected function setUp(): void
    {
        parent::setUp();

        // Allow submissions ONLY inside the testing environment.
        config()->set('wasman_security.test_membership_enabled', true);

// Create only the membership applications table in the
// isolated SQLite in-memory testing database.
Artisan::call('migrate', [
    '--path' => 'database/migrations/2026_10_01_000001_create_membership_applications_table.php',
    '--force' => true,
]);


        // Avoid rate limits interfering with validation tests.
        $this->withoutMiddleware(ThrottleRequests::class);



        // Never send real emails or contact Cloudflare.
        Mail::fake();

        Http::fake([
            'challenges.cloudflare.com/turnstile/v0/siteverify' =>
                Http::response([
                    'success' => true,
                    'hostname' => 'example.com',
                    'error-codes' => [],
                ], 200),
        ]);
    }

    private function validApplication(): array
    {
        return [
            'full_name' => 'WASMaN Test Applicant',
            'date_of_birth' => '1995-05-15',
            'gender' => 'Female',
            'phone_country' => 'GH',
            'phone' => '0241234567',
            'email' => 'test-applicant@example.com',
            'address' => 'Cape Coast, Ghana',
            'occupation' => 'Researcher',
            'institution' => 'University of Cape Coast',
            'expertise' => 'Aquatic Science',
            'education' => 'Masters',
            'join_as' => 'Student',
            'interest' => 'Aquatic science and conservation',
            'declaration' => '1',
            'cf-turnstile-response' => 'valid-test-token',
        ];
    }

    public function test_valid_phone_is_stored_in_international_format(): void
    {
        $response = $this->post(
            route('membership.store'),
            $this->validApplication()
        );

        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('membership_applications', [
            'email' => 'test-applicant@example.com',
            'phone' => '+233241234567',
            'status' => 'Pending',
        ]);

        $this->assertDatabaseCount('membership_applications', 1);
    }

    public function test_invalid_phone_number_is_rejected(): void
    {
        $data = $this->validApplication();
        $data['phone'] = '123';

        $response = $this->post(
            route('membership.store'),
            $data
        );

        $response->assertSessionHasErrors('phone');

        $this->assertDatabaseCount('membership_applications', 0);

        Mail::assertNothingOutgoing();
    }

    public function test_duplicate_pending_application_is_rejected(): void
    {
        $data = $this->validApplication();

        // First application is accepted.
        $first = $this->post(route('membership.store'), $data);

        $first->assertSessionHasNoErrors();

        $this->assertDatabaseCount('membership_applications', 1);

        // Clear the fake mail history before the duplicate attempt.
        Mail::fake();

        // Second application has the same email and category.
        $second = $this->post(route('membership.store'), $data);

        $second->assertSessionHasErrors('email');

        // Duplicate must not create a second record.
        $this->assertDatabaseCount('membership_applications', 1);

        // Duplicate must not generate additional emails.
        Mail::assertNothingOutgoing();
    }
}

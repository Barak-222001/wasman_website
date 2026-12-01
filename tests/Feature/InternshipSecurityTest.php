<?php

namespace Tests\Feature;

use App\Models\InternApplication;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InternshipSecurityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Only use the isolated in-memory testing database.
        $this->assertSame('testing', app()->environment());
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));

        Schema::create('intern_applications', function (Blueprint $table) {
            $table->id();
            $table->string('full_name');
            $table->string('email');
            $table->string('phone_number');
            $table->string('institution');
            $table->string('program');
            $table->string('area');
            $table->text('reason');
            $table->string('document');
            $table->timestamps();
        });

        Storage::fake('public');

        config()->set('services.turnstile.secret_key', 'test-secret');
    }

    private function applicationData(
        string $email = 'intern@example.com'
    ): array {
        return [
            'fullName' => 'Test Internship Applicant',
            'email' => $email,
            'phoneNumber' => '0241234567',
            'institution' => 'University of Cape Coast',
            'program' => 'Marine Science',
            'area' => 'Aquatic Research',
            'reason' => 'I want to develop my research skills.',
            'document' => UploadedFile::fake()->create(
                'cv.pdf', 20, 'application/pdf'
            ),
            'cf-turnstile-response' => 'valid-test-token',
        ];
    }

    private function fakeValidTurnstile(): void
    {
        Http::fake([
            'challenges.cloudflare.com/turnstile/v0/siteverify' =>
                Http::response([
                    'success' => true,
                    'hostname' => 'wasman.org',
                ], 200),
        ]);
    }

    public function test_missing_turnstile_token_is_rejected(): void
    {
        Http::fake();

        $data = $this->applicationData();
        unset($data['cf-turnstile-response']);

        $this->post('/intern', $data)
            ->assertSessionHasErrors('cf-turnstile-response');

        $this->assertDatabaseCount('intern_applications', 0);
        Storage::disk('public')->assertDirectoryEmpty('intern_documents');
        Http::assertNothingSent();
    }

    public function test_invalid_turnstile_token_is_rejected(): void
    {
        Http::fake([
            'challenges.cloudflare.com/turnstile/v0/siteverify' =>
                Http::response(['success' => false], 200),
        ]);

        $this->post('/intern', $this->applicationData())
            ->assertSessionHasErrors('cf-turnstile-response');

        $this->assertDatabaseCount('intern_applications', 0);
        Storage::disk('public')->assertDirectoryEmpty('intern_documents');
        Http::assertSentCount(1);
    }

    public function test_valid_application_is_saved(): void
    {
        $this->fakeValidTurnstile();

        $this->post('/intern', $this->applicationData())
            ->assertRedirect('/intern#application-form')
            ->assertSessionHas('success');

        $this->assertDatabaseCount('intern_applications', 1);

        $application = InternApplication::firstOrFail();

        $this->assertSame('intern@example.com', $application->email);

        Storage::disk('public')->assertExists($application->document);
        Http::assertSentCount(1);
    }

    public function test_duplicate_email_within_24_hours_is_rejected(): void
    {
        $this->fakeValidTurnstile();

        $this->post('/intern', $this->applicationData())
            ->assertSessionHas('success');

        // Same email, different letter case.
        $this->post(
            '/intern',
            $this->applicationData('INTERN@example.com')
        )->assertSessionHasErrors('email');

        $this->assertDatabaseCount('intern_applications', 1);

        $application = InternApplication::firstOrFail();

        $this->assertCount(
            1,
            Storage::disk('public')->allFiles('intern_documents')
        );

        Storage::disk('public')->assertExists($application->document);
    }

    public function test_excessive_requests_are_rate_limited(): void
    {
        // Requests without tokens should be rejected before reaching Cloudflare.
        Http::fake();

        for ($i = 0; $i < 3; $i++) {
            $this->post('/intern', [])
                ->assertSessionHasErrors('cf-turnstile-response');
        }

        $this->post('/intern', [])
            ->assertStatus(429);

        $this->assertDatabaseCount('intern_applications', 0);
        Http::assertNothingSent();
    }
}

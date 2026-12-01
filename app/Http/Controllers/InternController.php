<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\InternApplication;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;


class InternController extends Controller
{

    /**
     * Use Laravel Cloud object storage in production
     * and the public disk during local development.
     */
    private function storageDisk(): string
    {
        return app()->environment('production')
            ? 'private'
            : 'public';
    }

    public function create()
    {
        return view('intern');
    }


public function store(Request $request)
{
    // 1. Require a Cloudflare Turnstile response.
    $request->validate([
        'cf-turnstile-response' => 'required|string|max:2048',
    ]);

    // 2. Retrieve the existing WASMaN Turnstile secret.
    $secret = config('services.turnstile.secret_key');

    if (empty($secret)) {
        Log::error('WASMaN internship Turnstile secret is missing.');

        return back()->withErrors([
            'cf-turnstile-response' =>
                'Security verification is temporarily unavailable.',
        ])->withInput(
            $request->except(['cf-turnstile-response', 'document'])
        );
    }

    // 3. Verify the token with Cloudflare.
    try {
        $response = Http::timeout(8)->asForm()->post(
            'https://challenges.cloudflare.com/turnstile/v0/siteverify',
            [
                'secret' => $secret,
                'response' => $request->input('cf-turnstile-response'),
                'remoteip' => $request->ip(),
            ]
        );

        $verified = $response->successful()
            && $response->json('success') === true;

        // 4. Restrict successful verification to WASMaN domains.
        if (app()->environment('production')) {
            $verified = $verified && in_array(
                $response->json('hostname'),
                ['wasman.org', 'www.wasman.org'],
                true
            );
        }
    } catch (\Throwable $e) {
        Log::warning('WASMaN internship Turnstile verification failed.', [
            'error_type' => get_class($e),
        ]);

        $verified = false;
    }

    // 5. Reject unsuccessful security verification.
    if (!$verified) {
        return back()->withErrors([
            'cf-turnstile-response' =>
                'Security verification failed. Please refresh the page and try again.',
        ])->withInput(
            $request->except(['cf-turnstile-response', 'document'])
        );
    }

    // Existing internship application validation continues below.
    $validated = $request->validate([

        'fullName' => 'required|string|max:255',
        'email' => 'required|email|max:255',
        'phoneNumber' => 'required|string|max:20',
        'institution' => 'required|string|max:255',
        'program' => 'required|string',
        'area' => 'required|string',
        'reason' => 'required|string|max:1000',

        'document' => 'required|file|mimes:pdf,doc,docx|max:5120',
    ]);


    // Prevent repeated internship applications within 24 hours.
    $normalizedEmail = mb_strtolower(trim($validated['email']));

    $duplicateExists = InternApplication::query()
        ->whereRaw('LOWER(email) = ?', [$normalizedEmail])
        ->where('created_at', '>=', now()->subHours(24))
        ->exists();

    if ($duplicateExists) {
        return back()
            ->withErrors([
                'email' => 'An internship application with this email address has already been submitted within the past 24 hours. Please do not submit another application yet.',
            ])
            ->withInput(
                $request->except(['cf-turnstile-response', 'document'])
            );
    }

    // Store a consistent email address.
    $validated['email'] = $normalizedEmail;



$documentPath = $request
    ->file('document')
    ->store('intern_documents', $this->storageDisk());

// map table names with the name values provided by html
InternApplication::create([
        'full_name' => $validated['fullName'],
        'email' => $validated['email'],
        'phone_number' => $validated['phoneNumber'],
        'institution' => $validated['institution'],
        'program' => $validated['program'],
        'area' => $validated['area'],
        'reason' => $validated['reason'],
        'document' => $documentPath,
    ]);

    return redirect('/intern#application-form')
    ->with('success', 'Application submitted successfully.');

}
}
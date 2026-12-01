<?php

namespace App\Http\Controllers;

use App\Models\MembershipApplication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use libphonenumber\PhoneNumberUtil;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\NumberParseException;

class MembershipController extends Controller
{
    public function store(Request $request)
    {
        // EMERGENCY SUSPENSION
        // Keep membership applications disabled until security testing is complete.

      if (!app()->environment('testing') || !config('wasman_security.test_membership_enabled', false)) {
    return response()->json([
        'message' => 'Membership applications are temporarily suspended for maintenance.',
    ], 503);
}

        // CLOUDFLARE TURNSTILE VERIFICATION
        // This code will execute only after the emergency suspension is removed.

        $request->validate([
            'cf-turnstile-response' => 'required|string|max:2048',
        ]);

        $secret = config('services.turnstile.secret_key');

        if (empty($secret)) {
            Log::error('WASMaN Turnstile secret key is missing.');

            return back()->withErrors([
                'cf-turnstile-response' =>
                    'Security verification is temporarily unavailable.',
            ]);
        }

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

            // Verify the allowed hostname in production.
            if (app()->environment('production')) {
                $verified = $verified && in_array(
                    $response->json('hostname'),
                    ['wasman.org', 'www.wasman.org'],
                    true
                );
            }

        } catch (\Throwable $e) {
            Log::warning('WASMaN Turnstile verification failed.', [
                'error_type' => get_class($e),
            ]);

            $verified = false;
        }

        if (!$verified) {
            return back()->withErrors([
                'cf-turnstile-response' =>
                    'Security verification failed. Please refresh the page and try again.',
            ])->withInput(
                $request->except('cf-turnstile-response')
            );
        }

        // EXISTING MEMBERSHIP APPLICATION VALIDATION

        $validated = $request->validate([
            'full_name' => 'required|string|max:255',
            'date_of_birth' => 'required|date|before:today',
            'gender' => 'required|string|max:50',
	    'phone_country' => 'required|in:GH,NG,GM,LR,SL,CI,SN,KE,ZA,GB,US,CA,DE',
            'phone' => 'required|string|max:30',
            'email' => 'required|email|max:255',
            'address' => 'required|string|max:500',
            'occupation' => 'required|string|max:255',
            'institution' => 'required|string|max:255',
            'expertise' => 'required|string|max:255',
            'education' => 'required|string|max:100',
            'join_as' => 'required|in:Student,Staff,Volunteer,Other',
            'join_as_other' => 'nullable|required_if:join_as,Other|string|max:255',
            'membership_type' => 'nullable|string|max:255',
            'interest' => 'required|string|max:3000',
            'contribution' => 'nullable|array',
            'contribution.*' => 'string|max:255',
            'contribution_other' => 'nullable|string|max:500',
            'declaration' => 'accepted',
        ]);


// INTERNATIONAL TELEPHONE NUMBER VALIDATION

$phoneUtil = PhoneNumberUtil::getInstance();

try {
    $parsedPhone = $phoneUtil->parse(
        $validated['phone'],
        $validated['phone_country']
    );

    if (!$phoneUtil->isValidNumberForRegion(
        $parsedPhone,
        $validated['phone_country']
    )) {
        throw \Illuminate\Validation\ValidationException::withMessages([
            'phone' => 'Enter a valid telephone number for the selected country.',
        ]);
    }

    // Store every telephone number in international E.164 format.
    $validated['phone'] = $phoneUtil->format(
        $parsedPhone,
        PhoneNumberFormat::E164
    );

} catch (NumberParseException $e) {
    throw \Illuminate\Validation\ValidationException::withMessages([
        'phone' => 'Enter a valid telephone number, including the correct digits.',
    ]);
}

// The database stores the complete international phone number.
// The separate country selector is not stored.
unset($validated['phone_country']);



$validated['status'] = 'Pending';

// Normalize the email address before checking for duplicates.
$validated['email'] = strtolower(trim($validated['email']));

// Check for a recent pending application from the same
// email address in the same application category.
$duplicateExists = MembershipApplication::query()
    ->whereRaw('LOWER(email) = ?', [$validated['email']])
    ->where('join_as', $validated['join_as'])
    ->where('status', 'Pending')
    ->where('created_at', '>=', now()->subHours(24))
    ->exists();

if ($duplicateExists) {
    return back()
        ->withErrors([
            'email' => 'An application with this email address and category is already pending. Please do not submit another application within 24 hours.',
        ])
        ->withInput($request->except('cf-turnstile-response'));
}

// No recent duplicate found: save the application.
$application = MembershipApplication::create($validated);


        // ADMINISTRATOR EMAIL NOTIFICATION

        try {
            $adminEmail = env(
                'WASMAN_ADMIN_EMAIL',
                'acme222001@gmail.com'
            );

            Mail::send(
                'emails.membership-admin-notification',
                ['application' => $application],
                function ($message) use ($application, $adminEmail) {
                    $message->to($adminEmail)
                        ->subject(
                            'New WASMaN Membership Application - ' .
                            $application->full_name
                        );
                }
            );
        } catch (\Throwable $e) {
            Log::error(
                'WASMaN membership administrator notification failed',
                [
                    'application_id' => $application->id,
                    'error' => $e->getMessage(),
                ]
            );
        }

        // APPLICANT CONFIRMATION EMAIL

        try {
            Mail::send(
                'emails.membership-applicant-confirmation',
                ['application' => $application],
                function ($message) use ($application) {
                    $message->to(
                        $application->email,
                        $application->full_name
                    )->subject(
                        'WASMaN Membership Application Received'
                    );
                }
            );
        } catch (\Throwable $e) {
            Log::error(
                'WASMaN membership applicant confirmation failed',
                [
                    'application_id' => $application->id,
                    'applicant_email' => $application->email,
                    'error' => $e->getMessage(),
                ]
            );
        }

        // SUCCESSFUL SUBMISSION

        return redirect('/become_member#membership-application')
            ->with(
                'success',
                'Thank you. Your WASMaN membership application has been submitted successfully.'
            );
    }
}

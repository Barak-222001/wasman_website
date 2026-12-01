<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('admin-login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $email = strtolower(trim($credentials['email']));

        // Use a distinct limit for each email and IP combination.
        $throttleKey = 'wasman-login:' . hash(
            'sha256',
            $email . '|' . $request->ip()
        );

        // Block login attempts temporarily after five failures.
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->withErrors([
                'email' => "Too many login attempts. Please try again in {$seconds} seconds.",
            ]);
        }

        $credentials['email'] = $email;

// Only WASMaN administrators may log in here.
$credentials['is_admin'] = 1;

if (Auth::attempt($credentials)) {
            // Reset failed attempts after successful login.
            RateLimiter::clear($throttleKey);

            // Prevent session fixation.
            $request->session()->regenerate();

            return redirect()->route('admin.dashboard');
        }

        // Record a failed login attempt.
        RateLimiter::hit($throttleKey, 60);

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ]);
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/login');
    }
}

<?php
namespace App\Http\Controllers;

use App\Http\Requests\OrganizerLoginRequest;
use App\Services\OrganizerCredentials;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class OrganizerSessionController extends Controller
{
    public function __construct(private OrganizerCredentials $credentials) {}
    public function create()
    {
        return view('auth.login', ['reviewerMode' => !config('organizer.enabled')]);
    }
    public function store(OrganizerLoginRequest $request)
    {
        if (!config('organizer.enabled')) { return redirect()->route('events.index'); }
        $key = 'organizer-login:'.hash('sha256', (string) $request->ip());
        if (RateLimiter::tooManyAttempts($key, 10)) {
            $message = 'Too many sign-in attempts. Please try again later.';
            $response = $request->expectsJson()
                ? response()->json(['message' => $message], 429)
                : response()->view('auth.login', ['reviewerMode' => false, 'username' => $request->validated('username'), 'loginError' => $message], 429);
            return $response->header('Retry-After', (string) RateLimiter::availableIn($key));
        }
        $credentials = $this->credentials->read();
        abort_if($credentials === null, 503, 'Organizer sign-in is unavailable.');
        $validPassword = password_verify($request->validated('password'), $credentials['password_hash']);
        if (!hash_equals($credentials['username'], $request->validated('username')) || !$validPassword) {
            RateLimiter::hit($key, 60);
            $message = 'The username or password is incorrect.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $message, 'errors' => ['credentials' => [$message]]], 422);
            }
            return redirect()->route('login')->withErrors(['credentials' => $message])
                ->withInput(['username' => $request->validated('username')]);
        }
        RateLimiter::clear($key);
        $request->session()->regenerate(true);
        $request->session()->put('organizer_auth', $this->credentials->fingerprint($credentials));
        // Ignore client return URLs, Referer and session url.intended.
        return redirect()->route('events.index');
    }
    public function destroy(Request $request)
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route(config('organizer.enabled') ? 'login' : 'events.index');
    }
}
